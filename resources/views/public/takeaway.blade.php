@extends('public.layout') @section('title','Take away · O Cantinho da Mariana')
@section('description','Grelhados e acompanhamentos ao quilo e menus para levar, com preços. Levante no restaurante.')
@section('content')
@php
 $phone=$restaurantFacts['phone']??null; $tel=$phone?preg_replace('/\s+/','',$phone):null;
 $sections=collect([$takeaway??null,$takeawayMenus??null])->filter(fn($c)=>$c&&$c->items->isNotEmpty());
 $sold=fn($c)=>$c->items->contains(fn($i)=>filled($i->unit));
@endphp
<section class="section tight"><div class="wrap narrow">
<h1 class="page-title">Grelhados e acompanhamentos ao quilo, para levar</h1>
<p class="lead">{{ $restaurantFacts['takeaway_note'] ?? ($ordering?'Encomende os menus online ou ligue-nos, e levante no restaurante.':'Encomende por telefone e levante no restaurante.') }}</p>
<div class="actions" style="margin-top:var(--s-5)">@if($ordering)<a class="btn primary" href="{{ route('order.create') }}">Encomendar online</a>@endif
@if($tel)<a class="btn {{ $ordering?'outline':'primary' }}" href="tel:{{ $tel }}">{{ $ordering?'Ligar':'Ligar para encomendar' }} <span class="nowrap">{{ $phone }}</span></a>@else<p class="notice">O telefone para encomendas ainda não foi confirmado.</p>@endif</div>
@if($publication && collect($publication->payload['items']??[])->contains(fn($item)=>$item['available']??true))
<h2 style="font-size:var(--t-xl);margin-top:var(--s-7)">Disponível hoje</h2>
@foreach(($publication->payload['items']??[]) as $i)
@if($i['available']??true) @include('public.daily-item',['item'=>$i]) @endif
@endforeach
@elseif($publication)
<p class="muted" style="margin-top:var(--s-5)">Pergunte-nos pelas opções disponíveis para levar.</p>
@endif
</div></section>
@if($sections->isNotEmpty())
<div class="section patterned"><div class="wrap carta">@foreach($sections as $category) @include('public.menu-category',['category'=>$category,'hint'=>$sold($category)?'O que é vendido ao quilo encomenda-se por telefone: o preço final é o da balança.':null]) @endforeach</div></div>
@endif
@endsection
