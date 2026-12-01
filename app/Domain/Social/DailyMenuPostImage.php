<?php
namespace App\Domain\Social;

use App\Models\Publication;
use Illuminate\Support\Facades\Storage;

/**
 * The post image of a publication, rendered once and kept on the private disk. Publications
 * are immutable, so the image is too: what Meta downloads is what the operator previewed.
 */
class DailyMenuPostImage
{
    public function __construct(private RenderDailyMenuPost $renderer) {}

    public function path(Publication $publication): string
    {
        return "social/daily-menu-{$publication->id}-v{$publication->version}.jpg";
    }

    public function ensure(Publication $publication): string
    {
        $disk = Storage::disk('local');
        $path = $this->path($publication);
        if (!$disk->exists($path)) $disk->put($path, $this->renderer->execute($publication));
        return $disk->get($path);
    }
}
