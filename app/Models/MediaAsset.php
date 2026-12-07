<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * `disk` holds the public derivatives; the untouched original (`path`) lives on the
 * private `local` disk and is never served over HTTP.
 */
class MediaAsset extends Model
{
    public const ORIGINALS_DISK = 'local';
    public const VARIANTS = ['thumb', 'web', 'signage'];

    protected $fillable = [
        'title','alt_text','disk','path','thumb_path','web_path','signage_path','mime_type',
        'width','height','size_bytes','sha256','focal_x','focal_y','created_by',
    ];

    protected function casts(): array
    {
        return ['focal_x'=>'float','focal_y'=>'float','width'=>'integer','height'=>'integer'];
    }

    /** Derivative path for a variant. Never falls back to the original. */
    public function preferredPath(string $target): ?string
    {
        return match ($target) {
            'thumb' => $this->thumb_path ?: $this->web_path,
            'web' => $this->web_path,
            'signage' => $this->signage_path ?: $this->web_path,
            default => null,
        };
    }

    /** True when the asset is visible to the public through published or active content. */
    public function isPubliclyReferenced(): bool
    {
        return MenuItem::where('media_asset_id', $this->id)->where('active', true)->exists()
            || EditorialContent::where('media_asset_id', $this->id)->where('active', true)->exists()
            || DailyMenuItem::where('media_asset_id', $this->id)->whereHas('menu', fn ($q) => $q->whereNotNull('published_at'))->exists();
    }

    public function isReferenced(): bool
    {
        return MenuItem::where('media_asset_id', $this->id)->exists()
            || EditorialContent::where('media_asset_id', $this->id)->exists()
            || DailyMenuItem::where('media_asset_id', $this->id)->exists();
    }

    public function publicUrl(string $variant='web'): string
    {
        return route('media.public', ['asset'=>$this->id, 'variant'=>$variant], false);
    }

    /** Authenticated URL for the backoffice, which may show unpublished photos. */
    public function operatorUrl(string $variant='thumb'): string
    {
        return route('operation.media.show', ['asset'=>$this->id, 'variant'=>$variant], false);
    }
}
