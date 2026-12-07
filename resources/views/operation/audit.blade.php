@extends('operation.layout')
@section('title','Registo de atividade')
@section('content')
@php $A=\App\Http\Controllers\Operation\AuditController::class; @endphp
<header class="topbar"><div><small>ADMINISTRAÇÃO</small><h1>Registo de atividade</h1></div></header>
<form class="card filters" method="get" action="{{ route('operation.audit') }}" aria-label="Filtrar atividade">
 <label>Área<select name="area"><option value="">Tudo</option>@foreach($A::AREAS as $key=>[$label])<option value="{{ $key }}" @selected($filters['area']===$key)>{{ $label }}</option>@endforeach</select></label>
 <label>Quem<select name="pessoa"><option value="">Todas as pessoas</option>@foreach($people as $id=>$name)<option value="{{ $id }}" @selected((string)$filters['pessoa']===(string)$id)>{{ $name }}</option>@endforeach</select></label>
 <label>Quando<select name="periodo">@foreach($A::PERIODS as $d=>$label)<option value="{{ $d }}" @selected($filters['periodo']===$d)>{{ $label }}</option>@endforeach</select></label>
 <button class="btn">Filtrar</button>
</form>
@forelse($days as $day=>$entries)
 @php($date=\Carbon\CarbonImmutable::parse($day)->locale('pt_PT'))
 <h2 class="day-title">{{ $date->isToday()?'Hoje':($date->isYesterday()?'Ontem':$date->day.' de '.$date->monthName.($date->year!==now()->year?' de '.$date->year:'')) }}</h2>
 <section class="card" style="padding-block:6px">
 @foreach($entries as $log)
  @php($detail=$A::detail($log))
  <div class="ev"><time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('H:i') }}</time><span class="grow"><b>{{ $log->user_id ? ($users[$log->user_id] ?? 'Utilizador removido') : 'Sistema' }}</b> {{ $A::describe($log) }}@if($detail)<small>{{ $detail }}</small>@endif</span></div>
 @endforeach
 </section>
@empty
 <section class="card" style="text-align:center"><p class="muted">Sem atividade neste período.</p></section>
@endforelse
{{ $logs->links() }}
<p class="muted" style="font-size:14px">O registo não pode ser editado nem apagado.</p>
@endsection
