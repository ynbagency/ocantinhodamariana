<?php
namespace App\Domain\Social;

use App\Models\PublicationAttempt;
use Illuminate\Support\Sleep;

/**
 * Two steps: create a media container, then publish it. The container id is stored on the
 * attempt before publishing, and a container can only be published once, so a retry
 * re-uses it and can never create a second post.
 */
class InstagramPublisher implements SocialPublisher
{
    private const POLLS = 4;
    private const POLL_SECONDS = 3;

    public function __construct(private MetaGraph $graph) {}

    public function publish(SocialPost $post, PublicationAttempt $attempt): string
    {
        $user = config('services.meta.instagram_business_id');

        if ($attempt->container_id) {
            $status = $this->status($attempt->container_id);
            if ($status === 'PUBLISHED') return $attempt->container_id; // published by an earlier run whose response was lost
            if (in_array($status, ['ERROR', 'EXPIRED'], true)) $attempt->update(['container_id' => null]);
        }

        if (!$attempt->container_id) {
            $created = $this->graph->post("{$user}/media", [
                'image_url' => $post->imageUrl,
                'caption' => $post->caption,
            ], createsPost: false); // an unpublished container is never visible
            $id = $created['id'] ?? throw new SocialPublishException(SocialPublishException::TRANSIENT, 'O Instagram não devolveu o contentor da imagem.');
            $attempt->update(['container_id' => (string) $id]);
        }

        for ($i = 0; ($status = $this->status($attempt->container_id)) === 'IN_PROGRESS' && $i < self::POLLS; $i++) {
            Sleep::sleep(self::POLL_SECONDS);
        }
        if ($status === 'PUBLISHED') return $attempt->container_id;
        if ($status === 'ERROR' || $status === 'EXPIRED') {
            $attempt->update(['container_id' => null]);
            throw new SocialPublishException(SocialPublishException::TRANSIENT, "O Instagram rejeitou a imagem ({$status}).");
        }
        if ($status !== 'FINISHED') {
            throw new SocialPublishException(SocialPublishException::TRANSIENT, 'O Instagram ainda está a processar a imagem.');
        }

        $published = $this->graph->post("{$user}/media_publish", ['creation_id' => $attempt->container_id], createsPost: false);
        return (string) ($published['id'] ?? $attempt->container_id);
    }

    private function status(string $container): string
    {
        return (string) ($this->graph->get($container, ['fields' => 'status_code'])['status_code'] ?? '');
    }
}
