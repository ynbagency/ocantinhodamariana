<?php
namespace App\Domain\Social;

use App\Models\PublicationAttempt;

/** Page photo post: POST /{page-id}/photos with url + caption (one request, no idempotency key). */
class FacebookPublisher implements SocialPublisher
{
    public function __construct(private MetaGraph $graph) {}

    public function publish(SocialPost $post, PublicationAttempt $attempt): string
    {
        $response = $this->graph->post(config('services.meta.page_id').'/photos', [
            'url' => $post->imageUrl,
            'caption' => $post->caption,
        ], createsPost: true);

        $id = $response['post_id'] ?? $response['id'] ?? null;
        if (!$id) throw new SocialPublishException(SocialPublishException::AMBIGUOUS, 'O Facebook respondeu sem identificador da publicação.');
        return (string) $id;
    }
}
