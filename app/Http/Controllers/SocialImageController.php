<?php
namespace App\Http\Controllers;

use App\Domain\Social\DailyMenuPostImage;
use App\Models\Publication;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public post image of a published daily menu. Meta downloads it from here, and the operator
 * uses it for manual posting. It holds only what the site already published that day.
 */
class SocialImageController
{
    public function __invoke(Request $request, Publication $publication, DailyMenuPostImage $image): Response
    {
        abort_unless($publication->status === 'published', 404);
        $headers = ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400, immutable'];
        if ($request->boolean('download')) {
            $date = $publication->payload['date'] ?? 'menu';
            $headers['Content-Disposition'] = "attachment; filename=\"pratos-do-dia-{$date}-v{$publication->version}.jpg\"";
        }
        return response($image->ensure($publication), 200, $headers);
    }
}
