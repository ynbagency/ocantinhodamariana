<?php
namespace App\Http\Controllers;
use App\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;
class PublicMediaController {
 public function __invoke(MediaAsset $asset,string $variant){
  abort_unless(in_array($variant,MediaAsset::VARIANTS,true),404);
  // Only photos attached to published or active content are public; drafts stay private.
  abort_unless($asset->isPubliclyReferenced(),404);
  $path=$asset->preferredPath($variant);$disk=Storage::disk($asset->disk);abort_unless($path && $disk->exists($path),404);
  return response($disk->get($path),200,['Content-Type'=>'image/jpeg','Cache-Control'=>'public, max-age=86400','X-Content-Type-Options'=>'nosniff']);
 }
}
