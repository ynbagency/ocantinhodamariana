<?php
namespace App\Domain\Social;

use App\Models\PublicationAttempt;

interface SocialPublisher
{
    /**
     * Publishes the post and returns the provider's id for it.
     *
     * @throws SocialPublishException
     */
    public function publish(SocialPost $post, PublicationAttempt $attempt): string;
}
