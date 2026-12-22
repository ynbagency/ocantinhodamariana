@extends('operation.layout')
@section('title','Horários e esgotados')
@section('shell','shell')
@section('content')
<header class="topbar"><div><p class="brand">ENCOMENDAS</p><h1>Horários e esgotados</h1></div><a class="btn" href="{{ route('operation.orders') }}">Ver encomendas</a></header>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
@if($settings->enabled())
<section class="card"><h2>Hoje</h2>
<p class="muted">{{ $settings->paused()?'O site não aceita encomendas novas até ao fim do dia.':'Pode parar as encomendas novas até ao fim do dia. As que já entraram continuam na lista.' }}</p>
<form method="post" action="{{ route('operation.orders.pause') }}">@csrf<button class="btn full {{ $settings->paused()?'primary':'danger' }}">{{ $settings->paused()?'Voltar a aceitar encomendas':'Pausar encomendas agora' }}</button></form>
<ul class="slot-list" aria-label="Ocupação de hoje">@foreach($slots as $slot)<li @class(['full'=>$slot['state']==='full','past'=>$slot['state']==='past'])>{{ $slot['time'] }}<small>{{ $slot['state']==='full'?'Cheio':$slot['taken'].'/'.$settings->get('capacity') }}</small></li>@endforeach</ul>
</section>
@endif
<section class="card"><h2>Esgotados hoje</h2>
@forelse($items as $item)
@php($soldOut=\App\Domain\Ordering\OrderAvailability::soldOut($item))
<div class="statusrow"><div><strong>{{ $item->name }}</strong><div class="muted">{{ \App\Models\Order::euros($item->price_cents) }}</div></div><span class="badge {{ $soldOut?'off':'ok' }}">{{ $soldOut?'Esgotado':'Disponível' }}</span>
<form method="post" action="{{ route('operation.orders.sold-out',$item) }}">@csrf<button class="btn sm">{{ $soldOut?'Voltar a disponibilizar':'Esgotou' }}<span class="sr-only"> {{ $item->name }}</span></button></form></div>
@empty<p class="muted">Ainda não há artigos para encomendar. Abra um prato na <a href="{{ route('operation.catalogue') }}">carta</a> e marque «Pode ser encomendado online».</p>@endforelse
</section>
@if(auth()->user()->isAdmin())
<section class="card"><h2>Regras</h2>
<form method="post" action="{{ route('operation.orders.settings.update') }}" class="form-grid">@csrf
<input type="hidden" name="enabled" value="0"><label class="check span-2"><input type="checkbox" name="enabled" value="1" @checked(old('enabled',$settings->get('enabled')))><span>Aceitar encomendas online</span></label>
@foreach([0=>'Almoço',1=>'Jantar'] as $i=>$label)
<label>{{ $label }}, das<input type="time" name="from[{{ $i }}]" value="{{ old('from.'.$i,$settings->get('windows')[$i][0]??'') }}"></label>
<label>até às<input type="time" name="to[{{ $i }}]" value="{{ old('to.'.$i,$settings->get('windows')[$i][1]??'') }}"></label>
@endforeach
<label>Intervalo entre recolhas<select name="interval">@foreach([10,15,20,30,60] as $m)<option value="{{ $m }}" @selected((int)old('interval',$settings->get('interval'))===$m)>{{ $m }} minutos</option>@endforeach</select></label>
<label>Encomendas por intervalo<input type="number" name="capacity" min="1" max="50" required value="{{ old('capacity',$settings->get('capacity')) }}"></label>
<label>Preparação mínima (minutos)<input type="number" name="lead" min="0" max="240" required value="{{ old('lead',$settings->get('lead')) }}"></label>
<label>Tempo para responder (minutos)<input type="number" name="timeout" min="2" max="30" required value="{{ old('timeout',$settings->get('timeout')) }}"></label>
<button class="btn primary span-2">Guardar regras</button>
</form></section>
@endif
@endsection
