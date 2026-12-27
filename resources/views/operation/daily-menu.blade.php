@extends('operation.layout')
@section('title',$date->isToday()?'Pratos de hoje':'Preparar dia')
@section('shell','shell')
@section('content')

<a href="{{ route('operation.dashboard') }}">← Início</a>
<div class="brand" style="margin-top:24px">O CANTINHO DA MARIANA</div>
@php($isToday=$date->isToday())
<h1>{{ $isToday?'Pratos de hoje':'Preparar '.$date->translatedFormat('l') }}</h1><p class="muted">{{ $date->translatedFormat('l, d F Y') }}</p>
<form method="get" action="{{ route('operation.edit') }}" class="day-picker"><label>Dia<input type="date" name="data" value="{{ $date->toDateString() }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays(\App\Http\Controllers\DailyMenuController::PREPARE_DAYS)->toDateString() }}"></label><button class="btn soft">Abrir</button>@unless($isToday)<a class="btn" href="{{ route('operation.edit') }}">Voltar a hoje</a>@endunless</form>
@if($upcoming->isNotEmpty())<p class="muted">Dias já preparados: @foreach($upcoming as $u)<a href="{{ route('operation.edit',['data'=>$u->service_date->toDateString()]) }}">{{ $u->service_date->translatedFormat('D d/m') }}{{ $u->scheduled_at?' · agendado '.$u->scheduled_at->format('H:i'):'' }}</a>@if(!$loop->last) · @endif @endforeach</p>@endif
@if(session('success'))<p class="alert" role="status">{{ session('success') }}</p>@endif
@if(session('error'))<div class="alert error" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert">{{ implode(' ', $errors->all()) }}</div>@endif
@php($soup=$menu->items->firstWhere('category','sopa'))
@php($dishes=$menu->items->where('category','prato')->values())
@if(!$menu->items->count())
<form method="post" action="{{ route('operation.copy-yesterday') }}">@csrf @unless($isToday)<input type="hidden" name="data" value="{{ $date->toDateString() }}">@endunless<button class="btn soft full">{{ $isToday?'Usar os de ontem':'Usar os do dia anterior' }}</button></form>
@endif
<section class="card"><h2>Preparar menu</h2>
<form method="post" action="{{ route('operation.store') }}">@csrf @unless($isToday)<input type="hidden" name="data" value="{{ $date->toDateString() }}">@endunless
@include('operation.daily-slot',['key'=>'soup','label'=>'Sopa','current'=>$soup])
@include('operation.daily-slot',['key'=>'dish1','label'=>'Prato 1','current'=>$dishes->get(0)])
@include('operation.daily-slot',['key'=>'dish2','label'=>'Prato 2','current'=>$dishes->get(1)])
<label>Preço (€)<input type="number" inputmode="decimal" step="0.01" min="0" name="price" value="{{ old('price',$menu->price_cents===null?'':number_format($menu->price_cents/100,2,'.','')) }}" placeholder="0,00"></label>
@if($isToday)<div class="grid grid2"><button class="btn soft" name="intent" value="draft">Guardar rascunho</button><button class="btn primary" name="intent" value="publish">Publicar agora</button></div>
@else<button class="btn primary full" name="intent" value="draft">Guardar rascunho</button>@endif
</form>
<p class="muted" style="margin-top:12px">@if($isToday)Publicar guarda os campos acima e atualiza o site e o conteúdo da TV. Guardar rascunho mantém a versão pública anterior.@else Um dia futuro é publicado por agendamento: guarde o rascunho e escolha a hora abaixo.@endif</p>
@if($isToday)<div class="grid grid2"><a class="btn" href="{{ route('operation.preview',['channel'=>'tv']) }}">Pré-visualizar TV</a><a class="btn" href="{{ route('operation.preview',['channel'=>'site']) }}">Pré-visualizar site</a></div>
<p class="muted" style="margin-top:12px">As pré-visualizações usam o último rascunho guardado.</p>@endif
</section>
@php($foldSchedule=$isToday && !$menu->scheduled_at && !$errors->has('scheduled_at'))
<section class="card">@if($foldSchedule)<details class="fold"><summary>Agendar para mais tarde</summary>@else<h2>{{ $isToday?'Agendar para hoje':'Agendar publicação' }}</h2>@endif
@if($menu->scheduled_at)
<p role="status">Publicação agendada para as <strong>{{ $menu->scheduled_at->format('H:i') }}</strong>.</p>
<form method="post" action="{{ route('operation.cancel-schedule') }}">@csrf @unless($isToday)<input type="hidden" name="data" value="{{ $date->toDateString() }}">@endunless<button class="btn">Cancelar agendamento</button></form>
@else
<form method="post" action="{{ route('operation.schedule') }}">@csrf @unless($isToday)<input type="hidden" name="data" value="{{ $date->toDateString() }}">@endunless
<label>Hora de publicação<input type="datetime-local" name="scheduled_at" min="{{ ($isToday?now()->addMinute():$date->copy()->startOfDay())->format('Y-m-d\TH:i') }}" max="{{ $date->copy()->endOfDay()->format('Y-m-d\TH:i') }}" required></label>
<button class="btn soft full">Agendar rascunho guardado</button></form>
@endif
<p class="muted" style="margin-top:12px">Guarde primeiro os pratos. Guardar novas alterações cancela o agendamento anterior.</p>
@if($foldSchedule)</details>@endif</section>
@if($isToday)<section class="card"><h2>Menu publicado</h2>
@if($publication)
<p class="muted">Versão {{ $publication->version }} · {{ $publication->created_at->format('H:i') }}</p>
@foreach($publication->payload['items'] as $item)
<div class="statusrow"><div><strong>{{ $item['name'] }}</strong><div class="muted">{{ $item['available']?'Disponível':'Indisponível' }}</div></div>
<form method="post" action="{{ route('operation.availability') }}">@csrf
<input type="hidden" name="version" value="{{ $publication->version }}"><input type="hidden" name="position" value="{{ $item['position'] }}"><input type="hidden" name="available" value="{{ $item['available']?0:1 }}">
<button class="btn {{ $item['available']?'soft':'primary' }}">{{ $item['available']?'Esgotou':'Voltar a disponibilizar' }}</button></form></div>
@endforeach
<p class="muted" style="margin-top:12px">A disponibilidade altera apenas o menu publicado. O rascunho em preparação mantém-se separado.</p>
@foreach($publication->attempts->whereIn('channel',['website','signage']) as $attempt)
<div class="statusrow"><span>{{ $attempt->channel==='website'?'Site':'Conteúdo da TV' }}</span><span class="badge {{ $attempt->tone() }}"><span class="dot"></span>{{ $attempt->label() }}</span></div>
@endforeach
@else<p class="muted">Ainda não existe uma publicação para hoje.</p>@endif
</section>
@if($publication)@include('operation.partials.social')@endif
@endif
<script src="/daily-menu.js" defer></script>
@endsection
