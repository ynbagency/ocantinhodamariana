@extends('public.layout') @section('title','O Cantinho da Mariana · Grelhados em Condeixa-a-Nova') @section('content')
@php
 $f=$restaurantFacts??[];
 $claim=$f['claim']??'Uma casa daqui. Com sabores que vieram de longe.';
 $tel=!empty($f['phone'])?preg_replace('/\s+/','',$f['phone']):null;
 $hours=!empty($f['opening_hours'])?preg_replace('/\s*\R\s*/u',', ',trim($f['opening_hours'])):null;
 $heroLine='Grelhados em '.($f['locality']??'Condeixa-a-Nova').($hours?' · '.\Illuminate\Support\Str::lcfirst($hours):'');
 $dishes=collect($publication?->payload['items']??[])->filter(fn($item)=>$item['available']??true)->values();
 $price=$dishes->isNotEmpty()&&isset($publication->payload['price_cents'])?number_format($publication->payload['price_cents']/100,2,',','.').' €':null;
 $hasGrill=$grill&&$grill->items->isNotEmpty();
 // "Frango churrasco a 14,90 €/kg, Grelhada mista e Entrecosto." a partir da categoria Take Away
 $takeawayLine=null;
 if($takeaway&&$takeaway->items->isNotEmpty()){
  $first=$takeaway->items->first();
  $names=$takeaway->items->skip(1)->take(2)->pluck('name')->map(fn($n)=>\Illuminate\Support\Str::lower($n));
  $takeawayLine=$first->name.($first->price_cents!==null?' a '.number_format($first->price_cents/100,2,',','.').' €'.($first->unit?'/'.$first->unit:''):'').($names->isNotEmpty()?', '.$names->join(', ',' e '):'').' e muito mais.';
 }
 $story=$stories->first();
@endphp

<section class="k-hero"><div class="wrap">
 <img class="k-hero-logo" src="/assets/logo-white.png" alt="" width="300" height="204">
 <h1>{{ $claim }}</h1>
 <p class="k-hero-sub">{{ $heroLine }}</p>
</div></section>

<section id="hoje" class="k-today" aria-labelledby="hoje-titulo"><div class="wrap"><div class="k-today-card">
 <div>
  <header class="carta-head"><h2 id="hoje-titulo">Hoje na Mariana</h2><img src="/assets/rapidos.svg" alt="" width="36" height="36"></header>
  <p class="k-today-date muted">{{ \Illuminate\Support\Str::ucfirst(today()->locale('pt_PT')->translatedFormat('l, j \d\e F')) }}</p>
  @if($dishes->isNotEmpty())
   <div class="k-today-dishes">@foreach($dishes as $item) @include('public.daily-item',['item'=>$item]) @endforeach</div>
  @else
   <p class="k-today-empty">Pergunte-nos pelos pratos de hoje.</p>
  @endif
 </div>
 <aside class="k-price">
  @if($price)<span class="k-price-label">Menu do dia</span><span class="k-price-value">{{ $price }}</span>@else<span class="k-price-label">Mesa ou take away</span>@endif
  @if($tel)<a class="btn red" href="tel:{{ $tel }}">Ligar {{ $f['phone'] }}</a>@else<a class="btn red" href="/contactos">Contactos</a>@endif
 </aside>
</div></div></section>

@if($hasGrill || $side->isNotEmpty())
<section class="k-carta" aria-label="Carta"><div class="wrap">
 <div class="carta">
  @if($hasGrill)<div>@include('public.menu-category',['category'=>$grill,'limit'=>6])</div>@endif
  @if($side->isNotEmpty())<div class="k-carta-side">@foreach($side as $category) @include('public.menu-category',['category'=>$category,'limit'=>4]) @endforeach</div>@endif
 </div>
 <p class="k-carta-more"><a class="btn outline" href="/menu">Ver a carta completa</a></p>
</div></section>
@endif

@if($takeawayLine)
<section class="k-takeaway" aria-labelledby="takeaway-titulo"><div class="wrap">
 <div class="k-takeaway-text">
  <img src="/assets/take_away.svg" alt="" width="88" height="88">
  <div><h2 id="takeaway-titulo">Take Away ao quilo</h2><p>{{ $takeawayLine }}</p></div>
 </div>
 <div class="actions">
  <a class="btn outline" href="/takeaway">Ver preços</a>
  @if($tel)<a class="btn red" href="tel:{{ $tel }}">Encomendar</a>@endif
 </div>
</div></section>
@endif

@if($story)
<section class="home-story pattern-bg left" aria-labelledby="historia-titulo"><div class="wrap">
 @if($story->media)<img src="{{ $story->media->publicUrl('web') }}" alt="" loading="lazy">@else<img class="home-story-logo" src="/assets/logo-ink.png" alt="" width="360" height="245">@endif
 <div>
  <h2 id="historia-titulo">Comida boa.<br>Conversas melhores.</h2>
  <p><strong>{{ $story->title }}</strong> — {{ \Illuminate\Support\Str::limit($story->body??'',280) }}</p>
  <a class="link-red" href="/o-cantinho">Conhecer O Cantinho <span aria-hidden="true">→</span></a>
 </div>
</div></section>
@endif
@endsection
