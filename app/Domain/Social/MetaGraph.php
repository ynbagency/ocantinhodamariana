<?php
namespace App\Domain\Social;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Minimal Graph API client. The token travels in the Authorization header, never in a URL. */
class MetaGraph
{
    /** Graph error codes Meta documents as "retry later": throttling and temporary service errors. */
    private const TRANSIENT_CODES = [1, 2, 4, 17, 32, 341, 613];

    /**
     * @param bool $createsPost true when a lost response could mean the post was created
     *                          (then timeouts and 5xx are ambiguous instead of transient).
     */
    public function post(string $path, array $params, bool $createsPost): array
    {
        return $this->send(fn () => $this->client()->asForm()->post($this->url($path), $params), $createsPost);
    }

    public function get(string $path, array $query = []): array
    {
        return $this->send(fn () => $this->client()->get($this->url($path), $query), false);
    }

    private function client()
    {
        return Http::withToken((string) config('services.meta.access_token'))
            ->acceptJson()
            ->timeout(max(5, (int) config('services.meta.timeout')))
            ->connectTimeout(10);
    }

    private function url(string $path): string
    {
        return 'https://graph.facebook.com/'.config('services.meta.graph_version').'/'.ltrim($path, '/');
    }

    private function send(callable $request, bool $createsPost): array
    {
        try {
            /** @var Response $response */
            $response = $request();
        } catch (ConnectionException $e) {
            throw new SocialPublishException(
                $createsPost ? SocialPublishException::AMBIGUOUS : SocialPublishException::TRANSIENT,
                $this->clean('Sem resposta do Meta: '.$e->getMessage()), $e);
        }

        if ($response->successful()) return $response->json() ?? [];

        $error = (array) $response->json('error', []);
        $code = (int) ($error['code'] ?? 0);
        $message = $this->clean('Meta '.$response->status().($code ? " (código {$code})" : '').': '.($error['message'] ?? 'erro sem detalhe'));

        if (($error['is_transient'] ?? false) || in_array($code, self::TRANSIENT_CODES, true) || $response->status() === 429) {
            throw new SocialPublishException(SocialPublishException::TRANSIENT, $message);
        }
        if ($response->serverError()) {
            throw new SocialPublishException($createsPost ? SocialPublishException::AMBIGUOUS : SocialPublishException::TRANSIENT, $message);
        }
        throw new SocialPublishException(SocialPublishException::PERMANENT, $message);
    }

    /** Defence in depth: never persist the token in an error message. */
    private function clean(string $message): string
    {
        $token = (string) config('services.meta.access_token');
        return mb_substr($token !== '' ? str_replace($token, '***', $message) : $message, 0, 500);
    }
}
