<?php
namespace App\Http\Controllers;

use App\Models\DailyMenu;
use App\Models\Publication;
use App\Models\Screen;
use App\Models\OperationalEvent;
use Illuminate\Http\Request;

class OperationController
{
    public function dashboard(Request $request)
    {
        abort_unless($request->user()->isOperator(), 403);
        $menu = DailyMenu::with('items')->whereDate('service_date', today())->first();
        $publication = $menu ? Publication::with('attempts')->where('daily_menu_id',$menu->id)->where('status','published')->latest('version')->first() : null;
        $screens = Screen::orderBy('name')->get();
        $snapshot=$publication?->payload;
        $alerts=OperationalEvent::whereNull('resolved_at')->whereIn('type',['schedule_expired','schedule_failed','screen_offline','screen_stale','social_publish_failed','social_publish_unconfirmed','order_expired'])->latest()->limit(10)->get();
        return view('operation.dashboard', compact('menu','publication','screens','snapshot','alerts'));
    }

    public function preview(Request $request, string $channel)
    {
        abort_unless($request->user()->isOperator(), 403);
        abort_unless(in_array($channel,['site','tv'],true),404);
        return view('operation.preview', compact('channel'));
    }

    /** Site preview: the real home page with the current draft. */
    public function previewSiteScreen(Request $request, \App\Domain\Publishing\PublishDailyMenu $publisher, PublicSiteController $site)
    {
        abort_unless($request->user()->isOperator(), 403);
        $menu=DailyMenu::whereDate('service_date',today())->first();
        return $site->homeWith($menu?new Publication(['payload'=>$publisher->snapshot($menu,fn($media)=>$media->operatorUrl('web'))]):null);
    }

    /** TV preview from the current draft, rendered by the same SignageRenderer as the Raspberry Pi bundle. */
    public function previewTvScreen(Request $request, \App\Domain\Signage\SignageRenderer $renderer, \App\Domain\Signage\BuildEditorialPlaylist $playlist)
    {
        abort_unless($request->user()->isOperator(), 403);
        $menu=DailyMenu::with('items.media')->whereDate('service_date',today())->first();
        $payload=null; $photos=[];
        if($menu && $menu->items->isNotEmpty()){
            $payload=['date'=>$menu->service_date->toDateString(),'price_cents'=>$menu->price_cents,
                'items'=>$menu->items->sortBy('position')->map(fn($i)=>$i->only(['category','name','description','available']))->values()->all()];
            foreach($menu->items->sortBy('position') as $item){
                if(!$item->available || !$item->media) continue;
                $photos[]=['type'=>'food','eyebrow'=>'Prato de hoje','title'=>$item->name,'body'=>$item->description??'','duration'=>12,
                    'media'=>['id'=>$item->media->id,'local_path'=>'media/'.$item->media->id.'.jpg','focal_x'=>(float)$item->media->focal_x,'focal_y'=>(float)$item->media->focal_y]];
            }
        }
        $html=$renderer->render($payload,array_merge($photos,$playlist->build()),\App\Http\Controllers\Api\SignageController::absoluteAssets('operation.media.show'));
        return response($html,200,['Content-Type'=>'text/html; charset=utf-8','Cache-Control'=>'private, no-store']);
    }
}
