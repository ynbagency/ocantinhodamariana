<?php
namespace App\Http\Controllers;

use App\Domain\Publishing\PublishDailyMenu;
use App\Models\DailyMenu;
use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyMenuController
{
    /** Days ahead that can be prepared and scheduled. */
    public const PREPARE_DAYS = 14;

    /** Service date being edited: ?data=YYYY-MM-DD within [today, today+PREPARE_DAYS]. */
    private function serviceDate(Request $request): Carbon
    {
        $raw = $request->input('data');
        if (!$raw) return today();
        try { $date = Carbon::createFromFormat('!Y-m-d', (string) $raw, config('app.timezone')); }
        catch (\Throwable) { $date = null; }
        if (!$date || $date->lt(today()) || $date->gt(today()->addDays(self::PREPARE_DAYS))) {
            throw ValidationException::withMessages(['data' => 'Só é possível preparar menus de hoje até '.self::PREPARE_DAYS.' dias à frente.']);
        }
        return $date;
    }

    private function backTo(Carbon $date): RedirectResponse
    {
        return redirect()->route('operation.edit', $date->isToday() ? [] : ['data' => $date->toDateString()]);
    }

    public function edit(Request $request)
    {
        abort_unless($request->user()->isOperator(), 403);
        $date = $this->serviceDate($request);
        $menu = DailyMenu::with('items')->whereDate('service_date', $date)->first() ?? new DailyMenu(['service_date' => $date->toDateString()]);
        $publication = $menu->exists
            ? Publication::with('attempts')->where('daily_menu_id', $menu->id)->orderByDesc('version')->first()
            : null;

        $catalogue=\App\Models\MenuItem::visible()->with('category')->orderBy('name')->get();
        $media=\App\Models\MediaAsset::latest()->get();
        $upcoming=DailyMenu::whereDate('service_date','>',today())->whereDate('service_date','<=',today()->addDays(self::PREPARE_DAYS))->orderBy('service_date')->get();
        // Per social channel, the attempt that matters today: the last one actually sent
        // (any version), falling back to the latest publication's own state.
        $social=collect();
        if($publication){
            $sent=\App\Models\PublicationAttempt::with('publication')->whereIn('channel',\App\Domain\Social\MetaConfig::CHANNELS)
                ->whereHas('publication',fn($q)=>$q->where('daily_menu_id',$menu->id))
                ->whereNotIn('status',['skipped','not_configured'])->orderByDesc('id')->get()->unique('channel')->keyBy('channel');
            foreach(\App\Domain\Social\MetaConfig::CHANNELS as $channel){
                $own=$publication->attempts->firstWhere('channel',$channel);
                if($attempt=$sent[$channel]??$own){$attempt->setRelation('publication',$attempt->publication??$publication);$social[$channel]=$attempt;}
            }
        }
        $canSendVersion=$publication && $date->isToday() && $publication->attempts->where('status','skipped')->isNotEmpty();
        return view('operation.daily-menu', compact('menu','publication','catalogue','media','date','upcoming','social','canSendVersion'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isOperator(), 403);
        $rules=[
            'soup' => 'nullable|string|max:160',
            'dish1' => 'nullable|string|max:160',
            'dish2' => 'nullable|string|max:160',
            'price' => 'nullable|numeric|min:0|max:9999',
            'intent' => 'nullable|in:draft,publish',
            'soup_available' => 'nullable|boolean',
            'dish1_available' => 'nullable|boolean',
            'dish2_available' => 'nullable|boolean',
        ];
        foreach(['soup','dish1','dish2'] as $key){$rules[$key.'_source_id']='nullable|integer|exists:menu_items,id';$rules[$key.'_photo_id']='nullable|integer|exists:media_assets,id';}
        $data=$request->validate($rules);
        $date=$this->serviceDate($request);
        if(($data['intent']??'draft')==='publish' && !$date->isToday()) {
            throw ValidationException::withMessages(['publish'=>'Um dia futuro não pode ser publicado já: guarde e agende a publicação.']);
        }
        $prepared=[];
        foreach(['soup'=>'sopa','dish1'=>'prato','dish2'=>'prato'] as $key=>$category){
            $source=null;
            if(!empty($data[$key.'_source_id'])){
                $source=\App\Models\MenuItem::visible()->with('category')->find($data[$key.'_source_id']);
                if(!$source || $source->category->kind!==($key==='soup'?'soup':'dish')) throw \Illuminate\Validation\ValidationException::withMessages([$key.'_source_id'=>'Este prato não está disponível para esta seleção.']);
            }
            $name=$source?->name??($data[$key]??null);
            if(filled($name)) $prepared[]=['category'=>$category,'name'=>$name,'description'=>$source?->description,'allergens'=>$source?->allergens??[],'menu_item_id'=>$source?->id,'media_asset_id'=>array_key_exists($key.'_photo_id',$data)?$data[$key.'_photo_id']:$source?->media_asset_id,'available'=>(bool)($data[$key.'_available']??true),'position'=>count($prepared)];
        }
        if(($data['intent']??'draft')==='publish' && !collect($prepared)->contains('available',true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['publish'=>'É necessário pelo menos um prato disponível.']);
        }

        DB::transaction(function () use ($data, $request,$prepared,$date) {
            $menu = DailyMenu::whereDate('service_date',$date)->first()
                ?? DailyMenu::create(['service_date' => $date->toDateString(), 'created_by' => $request->user()->id]);
            $menu=DailyMenu::whereKey($menu->id)->lockForUpdate()->firstOrFail();
            // A published snapshot stays immutable and live while the operator edits
            // the next draft. `status=draft` refers to the working copy only.
            $menu->update([
                'status' => 'draft',
                'scheduled_at' => null,
                'price_cents' => isset($data['price']) ? (int) round($data['price'] * 100) : null,
            ]);
            $menu->items()->delete();
            foreach($prepared as $item) $menu->items()->create($item);
            if(($data['intent']??'draft')==='publish') app(PublishDailyMenu::class)->execute($menu);
        });

        if(($data['intent']??'draft')==='publish') return $this->backTo($date)->with('success','Pratos guardados e publicados no site e no conteúdo da TV.');
        return $this->backTo($date)->with('success', 'Rascunho guardado. Qualquer agendamento anterior foi cancelado; a versão pública mantém-se ativa.');
    }

    public function publish(Request $request, PublishDailyMenu $publisher)
    {
        abort_unless($request->user()->isOperator(), 403);
        $menu = DailyMenu::whereDate('service_date', today())->firstOrFail();
        try {
            $publisher->execute($menu);
        } catch (\DomainException $e) {
            return back()->withErrors(['publish' => $e->getMessage()]);
        }

        return redirect()->route('operation.edit')->with('success', 'Publicado no site e na TV.');
    }

    public function copyYesterday(Request $request)
    {
        $date=$this->serviceDate($request);
        DB::transaction(function () use ($request,$date) {
            $source=DailyMenu::whereDate('service_date',$date->copy()->subDay())->first();
            $snapshot=$source ? Publication::where('daily_menu_id',$source->id)->where('status','published')->latest('version')->first()?->payload : null;
            if(!$snapshot) throw \Illuminate\Validation\ValidationException::withMessages(['copy'=>'No dia anterior não foi publicado nenhum menu.']);
            $menu=DailyMenu::whereDate('service_date',$date)->first() ?? DailyMenu::create(['service_date'=>$date->toDateString(),'created_by'=>$request->user()->id]);
            $menu=DailyMenu::whereKey($menu->id)->lockForUpdate()->firstOrFail();
            if($menu->items()->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['copy'=>'O rascunho deste dia já contém pratos. A cópia não o substituiu.']);
            $menu->update(['price_cents'=>$snapshot['price_cents']??null,'status'=>'draft','scheduled_at'=>null]);
            foreach($snapshot['items'] as $item) $menu->items()->create(array_replace($item,['available'=>true]));
            app(\App\Domain\Operations\Audit::class)->write('daily-menu.copied-yesterday',$menu,[], $request);
        });
        return back()->with('success','Menu do dia anterior copiado para o rascunho. Reveja os pratos antes de publicar.');
    }

    public function schedule(Request $request)
    {
        $date=$this->serviceDate($request);
        $data=$request->validate(['scheduled_at'=>'required|date|after:now']);
        $at=Carbon::parse($data['scheduled_at'],config('app.timezone'))->setTimezone(config('app.timezone'));
        if(!$at->isSameDay($date)) throw ValidationException::withMessages(['scheduled_at'=>'A hora tem de ser no próprio dia do menu.']);
        DB::transaction(function () use ($at,$request,$date) {
            $menu=DailyMenu::whereDate('service_date',$date)->lockForUpdate()->firstOrFail();
            if(!$menu->items()->where('available',true)->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['scheduled_at'=>'Guarde pelo menos um prato disponível antes de agendar.']);
            $menu->update(['scheduled_at'=>$at,'status'=>'scheduled']);
            app(\App\Domain\Operations\Audit::class)->write('daily-menu.scheduled',$menu,['scheduled_at'=>$menu->scheduled_at->toIso8601String()],$request);
        });
        return back()->with('success','Publicação agendada. Editar e guardar o rascunho cancela este agendamento.');
    }

    public function cancelSchedule(Request $request)
    {
        $date=$this->serviceDate($request);
        DB::transaction(function() use($request,$date) {
            $menu=DailyMenu::whereDate('service_date',$date)->whereNotNull('scheduled_at')->lockForUpdate()->first();
            if(!$menu) return;
            $menu->update(['scheduled_at'=>null,'status'=>'draft']);
            app(\App\Domain\Operations\Audit::class)->write('daily-menu.schedule-cancelled',$menu,[],$request);
        });
        return back()->with('success','Agendamento cancelado.');
    }

    public function availability(Request $request, \App\Domain\Publishing\SetPublishedAvailability $action)
    {
        $data=$request->validate(['version'=>'required|integer|min:1','position'=>'required|integer|min:0','available'=>'required|boolean']);
        $action->execute($data['version'],$data['position'],(bool)$data['available']);
        return back()->with('success','Disponibilidade atualizada no site e no conteúdo da TV.');
    }
}
