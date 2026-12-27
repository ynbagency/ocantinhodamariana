@extends('public.layout')
@section('title','Encomenda '.$order->number().' · O Cantinho da Mariana')
@section('private','1')
@section('content')
@php
 $tel=!empty($restaurantFacts['phone'])?preg_replace('/\s+/','',$restaurantFacts['phone']):null;
 $times=$order->events->keyBy('status');
 [$title,$text]=match($order->status){
  'pending'=>['À espera de resposta','Enviámos a encomenda ao restaurante. Responde até às '.$order->expires_at->format('H:i').'.'],
  'accepted'=>['Encomenda aceite','Levante hoje às '.$order->pickup_at->format('H:i').' no balcão.'],
  'preparing'=>['Em preparação','Levante hoje às '.$order->pickup_at->format('H:i').' no balcão.'],
  'ready'=>['Pronta para levantar','A sua encomenda está à espera no balcão.'],
  'collected'=>['Encomenda levantada','Obrigado e bom apetite.'],
  'rejected'=>['Encomenda recusada','O restaurante não pode aceitar esta encomenda. Motivo: '.mb_strtolower(\App\Models\Order::REJECT_REASONS[$order->reject_reason]??'não indicado').'.'],
  'cancelled'=>['Encomenda cancelada','Esta encomenda não será preparada.'],
  default=>['Sem resposta do restaurante','A encomenda não foi feita. Ligue-nos, por favor.'],
 };
@endphp
<section class="section tight"><div class="wrap narrow">
<p class="muted">Encomenda {{ $order->number() }}</p>
<h1 class="page-title">{{ $title }}</h1>
<p class="lead" role="status">{{ $text }}</p>
@if($order->reject_message)<p class="notice">{{ $order->reject_message }}</p>@endif
@if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@if(session('error'))<p class="notice order-error" role="alert">{{ session('error') }}</p>@endif
@if($order->isOpen())<p class="muted">Esta página atualiza sozinha. Guarde-a para acompanhar a encomenda.</p>
<ol class="order-steps">@foreach(['pending'=>'Recebida','accepted'=>'Aceite','preparing'=>'Em preparação','ready'=>'Pronta'] as $step=>$label)<li @class(['done'=>isset($times[$step])])>{{ $label }}@if(isset($times[$step]))<time>{{ $times[$step]->created_at->format('H:i') }}</time>@else<span class="skip"> (por fazer)</span>@endif</li>@endforeach</ol>@endif
<ul class="carta-list order-lines">@foreach($order->items as $item)<li class="carta-item"><span class="carta-text">{{ $item->quantity }} × {{ $item->name }}</span><span class="carta-price">{{ \App\Models\Order::euros($item->quantity*$item->unit_price_cents) }}</span></li>@endforeach
<li class="carta-item"><strong class="carta-text">Total, a pagar no balcão</strong><strong class="carta-price">{{ \App\Models\Order::euros($order->total_cents) }}</strong></li></ul>
<div class="actions order-actions">@if($tel)<a class="btn outline" href="tel:{{ $tel }}">Ligar {{ $restaurantFacts['phone'] }}</a>@endif
@if($order->status==='pending')<form method="post" action="{{ route('order.cancel',$order->public_token) }}">@csrf<button class="btn outline">Cancelar encomenda</button></form>@endif
@if(!$order->isOpen())<a class="btn primary" href="{{ route('order.create') }}">Nova encomenda</a>@endif</div>
</div></section>
@endsection
