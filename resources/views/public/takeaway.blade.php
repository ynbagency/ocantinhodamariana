@extends('public.layout') @section('title','Takeaway · O Cantinho da Mariana') @section('content')
@php $tel=!empty($restaurantFacts['phone'])?preg_replace('/\s+/','',$restaurantFacts['phone']):null; @endphp
<section class="section tight"><div class="wrap narrow">
<h1 class="page-title">Grelhados e acompanhamentos ao quilo, para levar</h1>
<p class="lead">{{$restaurantFacts['takeaway_note']??'Encomende por telefone e levante no restaurante.'}}</p>
<div class="actions" style="margin-top:var(--s-5)">@if($tel)<a class="btn primary" href="tel:{{ $tel }}">Ligar para encomendar · {{$restaurantFacts['phone']}}</a>@else<p class="notice">O telefone para encomendas ainda não foi confirmado.</p>@endif</div>
@if($publication && collect($publication->payload['items']??[])->contains(fn($item)=>$item['available']??true))
<h2 style="font-size:var(--t-xl);margin-top:var(--s-7)">Disponível hoje</h2>
@foreach(($publication->payload['items']??[]) as $i)
@if($i['available']??true) @include('public.daily-item',['item'=>$i]) @endif
@endforeach
@elseif($publication)
<p class="muted" style="margin-top:var(--s-5)">Pergunte-nos pelas opções disponíveis para takeaway.</p>
@endif
</div></section>
@if($takeaway && $takeaway->items->isNotEmpty())
<div class="section paper"><div class="wrap carta single">@include('public.menu-category',['category'=>$takeaway])</div></div>
@endif
@endsection
