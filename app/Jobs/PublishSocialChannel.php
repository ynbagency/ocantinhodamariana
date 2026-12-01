<?php
namespace App\Jobs;

use App\Domain\Operations\RaiseOperationalEvent;
use App\Domain\Social\FacebookPublisher;
use App\Domain\Social\InstagramPublisher;
use App\Domain\Social\MetaConfig;
use App\Domain\Social\SocialPost;
use App\Domain\Social\SocialPublishException;
use App\Models\OperationalEvent;
use App\Models\Publication;
use App\Models\PublicationAttempt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one publication to one social channel. Never posts twice on its own:
 * - only clearly transient errors are retried (the post was certainly not created);
 * - an ambiguous outcome on Facebook (request sent, answer lost, or a run killed mid-send)
 *   becomes «Por confirmar» and waits for the operator;
 * - Instagram retries re-use the stored media container, which can only be published once.
 */
class PublishSocialChannel implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;
    public array $backoff = [60, 300, 900, 3600];
    public int $timeout = 120;

    public function __construct(public int $publicationId, public string $channel) {}

    public function handle(): void
    {
        $attempt = $this->attempt();
        if (!$attempt || !in_array($attempt->status, ['queued', 'publishing'], true)) return;

        if ($attempt->status === 'publishing' && $this->channel === 'facebook') {
            $this->unconfirmed($attempt, 'O envio anterior foi interrompido antes de o Facebook responder.');
            return;
        }
        if (!MetaConfig::ready($this->channel)) {
            $this->failedPermanently($attempt, 'Canal não configurado: '.implode(', ', MetaConfig::problems($this->channel)).'.');
            return;
        }

        $post = SocialPost::for(Publication::findOrFail($this->publicationId)); // render before anything is sent
        $attempt->update(['status' => 'publishing', 'started_at' => now(), 'error' => null]);

        try {
            $externalId = $this->publisher()->publish($post, $attempt);
        } catch (SocialPublishException $e) {
            match ($e->kind) {
                SocialPublishException::AMBIGUOUS => $this->unconfirmed($attempt, $e->getMessage()),
                SocialPublishException::PERMANENT => $this->failedPermanently($attempt, $e->getMessage()),
                default => $attempt->update(['status' => 'queued', 'error' => $e->getMessage()]),
            };
            if ($e->kind === SocialPublishException::TRANSIENT) throw $e;
            return;
        }

        $attempt->update(['status' => 'published', 'external_id' => $externalId, 'error' => null, 'completed_at' => now()]);
        OperationalEvent::whereNull('resolved_at')->where('dedupe_key', $this->eventKey())->update(['resolved_at' => now()]);
    }

    /** Retries exhausted, or an unexpected error. */
    public function failed(Throwable $e): void
    {
        $attempt = $this->attempt();
        if (!$attempt || in_array($attempt->status, ['published', 'unconfirmed', 'failed'], true)) return;
        $attempt->status === 'publishing' && $this->channel === 'facebook'
            ? $this->unconfirmed($attempt, 'O envio foi interrompido antes de o Facebook responder.')
            : $this->failedPermanently($attempt, $e->getMessage());
    }

    private function publisher()
    {
        return app($this->channel === 'instagram' ? InstagramPublisher::class : FacebookPublisher::class);
    }

    private function attempt(): ?PublicationAttempt
    {
        return PublicationAttempt::where('publication_id', $this->publicationId)->where('channel', $this->channel)->first();
    }

    private function failedPermanently(PublicationAttempt $attempt, string $error): void
    {
        $attempt->update(['status' => 'failed', 'error' => mb_substr($error, 0, 500)]);
        app(RaiseOperationalEvent::class)->execute('social_publish_failed', 'warning', $this->eventKey(),
            ucfirst($this->channel).' não publicou o menu do dia.', ['error' => $attempt->error]);
    }

    private function unconfirmed(PublicationAttempt $attempt, string $error): void
    {
        $attempt->update(['status' => 'unconfirmed', 'error' => mb_substr($error, 0, 500)]);
        app(RaiseOperationalEvent::class)->execute('social_publish_unconfirmed', 'warning', $this->eventKey(),
            'Confirme na página do '.ucfirst($this->channel).' se o menu do dia foi publicado.', ['error' => $attempt->error]);
    }

    private function eventKey(): string
    {
        return "social:{$this->channel}:{$this->publicationId}";
    }
}
