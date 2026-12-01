<?php
namespace App\Http\Controllers\Api;

use App\Domain\Signage\BuildEditorialPlaylist;
use App\Domain\Signage\SignageRenderer;
use App\Models\DailyMenu;
use App\Models\MediaAsset;
use App\Models\Publication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class SignageController
{
    public function manifest(Request $request, string $deviceId, BuildEditorialPlaylist $playlist, SignageRenderer $renderer): JsonResponse
    {
        $screen=$request->attributes->get('screen');
        abort_unless($screen->device_id === $deviceId,403);
        $publication=$this->currentPublication();

        // Daily dish photos lead the left zone; editorial content follows (§8.2).
        $dailyPhotos=[];
        foreach($publication?->payload['items']??[] as $item){
            if(!($item['available']??true)||empty($item['media_asset_id'])) continue;
            $asset=MediaAsset::find($item['media_asset_id']); if(!$asset)continue;
            $dailyPhotos[]=['type'=>'food','eyebrow'=>'Prato de hoje','title'=>$item['name'],'body'=>$item['description']??'','duration'=>12,'media'=>['id'=>$asset->id,'local_path'=>'media/'.$asset->id.'.'.(strtolower(pathinfo((string)$asset->preferredPath('signage'),PATHINFO_EXTENSION)) ?: 'jpg'),'focal_x'=>$item['photo']['focal_x']??.5,'focal_y'=>$item['photo']['focal_y']??.5]];
        }
        $editorial=array_merge($dailyPhotos,$playlist->build());

        $assets=[];
        foreach($editorial as &$slide){
            if(empty($slide['media']['id'])) continue;
            $asset=MediaAsset::find($slide['media']['id']);
            $path=$asset?->preferredPath('signage');
            if(!$asset || !$path || !Storage::disk($asset->disk)->exists($path)) { $slide['media']=null; continue; }
            $assets[$slide['media']['local_path']]=$this->snapshotAsset(
                $slide['media']['local_path'], Storage::disk($asset->disk)->get($path)
            );
        }
        unset($slide);
        // Fonts, logo and icons travel with every release: the Pi renders the brand with no network.
        foreach(SignageRenderer::STATIC_ASSETS as $bundlePath=>$publicPath){
            $file=public_path($publicPath);
            if(is_file($file)) $assets[$bundlePath]=$this->snapshotAsset($bundlePath,file_get_contents($file));
        }
        $assets['index.html']=$this->snapshotAsset('index.html',$renderer->render($publication?->payload,$editorial));
        ksort($assets);
        $assets=array_values($assets);
        $version='bundle-'.hash('sha256',json_encode($assets,JSON_THROW_ON_ERROR));

        // What this screen should be showing; the backoffice compares it with the heartbeat (conteúdo desatualizado).
        if(($screen->meta['expected_version']??null)!==$version){
            $screen->forceFill(['meta'=>array_merge($screen->meta??[],['expected_version'=>$version,'expected_since'=>now()->toIso8601String()])])->save();
        }

        return response()->json([
            'schema'=>1,'version'=>$version,
            'generated_at'=>now()->toIso8601String(),'layout'=>$publication?'today':'fallback',
            'content'=>$publication
                ? array_merge($publication->payload,['editorial'=>$editorial])
                : ['message'=>'Pergunte-nos pelos pratos de hoje','editorial'=>$editorial],
            'assets'=>$assets,
        ])->header('Cache-Control','no-store');
    }

    private function currentPublication(): ?Publication
    {
        $menu=DailyMenu::whereDate('service_date',today())->first();
        return $menu ? Publication::where('daily_menu_id',$menu->id)->where('status','published')->latest('version')->first() : null;
    }

    private function snapshotAsset(string $path, string $bytes): array
    {
        $digest=hash('sha256',$bytes);
        $disk=Storage::disk('local');
        $stored='signage/blobs/'.$digest;
        if(!$disk->exists($stored)) $disk->put($stored,$bytes);
        else @touch($disk->path($stored)); // still in use: keeps it out of cantinho:prune-signage-blobs
        return ['path'=>$path,'url'=>route('signage.bundle',['digest'=>$digest,'filename'=>basename($path)],false),'sha256'=>$digest];
    }

    public function bundle(string $digest, string $filename): Response
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/D',$digest),404);
        $disk=Storage::disk('local'); $path='signage/blobs/'.$digest;
        abort_unless($disk->exists($path),404);
        $mime=match(strtolower(pathinfo($filename,PATHINFO_EXTENSION))){
            'html'=>'text/html; charset=utf-8','png'=>'image/png','webp'=>'image/webp',default=>'image/jpeg'
        };
        return response($disk->get($path),200,['Content-Type'=>$mime,'Cache-Control'=>'private, no-store']);
    }

    public function release(Request $request, Publication $publication): Response
    {
        // Only the release currently on air; historical snapshots are not a device concern.
        $current=Publication::where('status','published')
            ->whereHas('dailyMenu',fn($q)=>$q->whereDate('service_date',today()))
            ->latest('version')->first();
        abort_unless($current && $current->is($publication),404);
        return response(app(SignageRenderer::class)->render($publication->payload,app(BuildEditorialPlaylist::class)->build(),self::absoluteAssets()),200,[
            'Content-Type'=>'text/html; charset=utf-8','Cache-Control'=>'private, no-store'
        ]);
    }

    public function media(Request $request, MediaAsset $asset, string $variant): Response
    {
        abort_unless(in_array($variant,['signage','web','thumb'],true),404);
        $path=$asset->preferredPath($variant);
        abort_unless($path && Storage::disk($asset->disk)->exists($path),404);
        $bytes=Storage::disk($asset->disk)->get($path);
        $mime=match(strtolower(pathinfo($path,PATHINFO_EXTENSION))){
            'png'=>'image/png','webp'=>'image/webp',default=>'image/jpeg'
        };
        return response($bytes,200,['Content-Type'=>$mime,'Cache-Control'=>'private, max-age=300']);
    }

    public function heartbeat(Request $request, string $deviceId): JsonResponse
    {
        $screen=$request->attributes->get('screen'); abort_unless($screen->device_id===$deviceId,403);
        $data=$request->validate([
            'player_version'=>'nullable|string|max:80','content_version'=>'nullable|string|max:160',
            'last_sync'=>'nullable|integer','last_error'=>'nullable|string|max:1000',
            'pinned_version'=>'nullable|string|max:160',
            // Optional device telemetry (agent ≥ 1.3): shown on the screen detail page only.
            'hostname'=>'nullable|string|max:120','ip'=>'nullable|ip',
            'disk_free_mb'=>'nullable|integer|min:0','disk_total_mb'=>'nullable|integer|min:0',
            'temperature_c'=>'nullable|numeric|between:-40,150','uptime_s'=>'nullable|integer|min:0',
        ]);
        $telemetry=array_filter(\Illuminate\Support\Arr::only($data,['hostname','ip','disk_free_mb','disk_total_mb','temperature_c','uptime_s']),fn($v)=>$v!==null);
        $screen->update([
            'player_version'=>$data['player_version']??null,'content_version'=>$data['content_version']??null,
            'last_seen_at'=>now(),'last_sync_at'=>isset($data['last_sync'])?now()->setTimestamp($data['last_sync']):null,
            'last_error'=>$data['last_error']??null,
            // A support rollback pins the player; surfaced so a stale TV is explained.
            'meta'=>array_merge($screen->meta??[],['pinned_version'=>$data['pinned_version']??null],$telemetry?['telemetry'=>$telemetry+['at'=>now()->toIso8601String()]]:[]),
        ]);
        return response()->json(['ok'=>true,'server_time'=>now()->toIso8601String()]);
    }

    /** Asset URLs for HTML served outside a bundle (release endpoint, operator preview). */
    public static function absoluteAssets(string $mediaRoute='signage.media'): \Closure
    {
        $static=SignageRenderer::STATIC_ASSETS;
        return function(string $path) use ($static,$mediaRoute){
            if(isset($static[$path])) return '/'.$static[$path];
            if(preg_match('#^media/(\d+)\.#',$path,$m)) return route($mediaRoute,['asset'=>$m[1],'variant'=>'signage'],false);
            return $path;
        };
    }
}
