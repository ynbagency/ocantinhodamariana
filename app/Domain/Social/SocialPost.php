<?php
namespace App\Domain\Social;

use App\Models\Publication;

/** What a social channel receives: a caption and a publicly reachable JPEG. */
final class SocialPost
{
    public function __construct(public readonly string $caption, public readonly string $imageUrl) {}

    public static function for(Publication $publication): self
    {
        app(DailyMenuPostImage::class)->ensure($publication);
        return new self(
            app(BuildSocialCaption::class)->execute($publication),
            rtrim((string) config('app.url'), '/').route('social.image', $publication, false),
        );
    }
}
