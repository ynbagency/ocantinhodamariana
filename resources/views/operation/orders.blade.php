@extends('operation.layout')
@section('title','Encomendas')
@section('shell','shell')
@section('content')
<header class="topbar"><div><p class="brand">OPERAÇÃO</p><h1>Encomendas</h1></div><a class="btn" href="{{ route('operation.orders.settings') }}">Horários e esgotados</a></header>
<div id="order-messages">
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
</div>
@if(!$settings->enabled())<div class="notice">As encomendas online estão desligadas. Um administrador pode ligá-las em «Horários e esgotados».</div>
@else
<section class="card order-listen" data-order-listen data-presence="{{ route('operation.orders.presence') }}">
 <div><strong data-listen-title>Alertas desligados neste dispositivo</strong><p class="muted" data-listen-text>O site só aceita encomendas enquanto um dispositivo do restaurante tiver os alertas ligados, com esta página aberta e o som ativo.</p></div>
 <button type="button" class="btn primary" data-listen-toggle>Ligar alertas</button>
</section>
@if($settings->paused())<div class="alert" role="status">Encomendas em pausa até ao fim do dia.</div>@endif
@endif
<div id="order-queue" data-queue="{{ route('operation.orders',['parcial'=>1]) }}" data-signature="{{ $signature }}">@include('operation.partials.order-queue')</div>
@endsection
