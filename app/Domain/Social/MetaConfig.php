<?php
namespace App\Domain\Social;

/** Which social channels can actually publish with the current configuration. */
final class MetaConfig
{
    public const CHANNELS = ['facebook', 'instagram'];

    public static function ready(string $channel): bool
    {
        return self::problems($channel) === [];
    }

    /** Human-readable reasons a channel cannot publish (empty when ready). */
    public static function problems(string $channel): array
    {
        $c = config('services.meta');
        if (!$c['enabled']) return ['META_ENABLED está desligado'];
        $p = [];
        if (blank($c['access_token'])) $p[] = 'falta META_ACCESS_TOKEN';
        if (blank($channel === 'facebook' ? $c['page_id'] : $c['instagram_business_id'])) {
            $p[] = $channel === 'facebook' ? 'falta META_PAGE_ID' : 'falta META_INSTAGRAM_BUSINESS_ID';
        }
        // Meta downloads the post image from our server: it must be public HTTPS.
        if (!str_starts_with((string) config('app.url'), 'https://')) $p[] = 'APP_URL tem de ser https://';
        return $p;
    }
}
