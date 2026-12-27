@extends('public.layout') @section('title','O Cantinho da Mariana · Grelhados em Condeixa-a-Nova')
{{-- The hero pattern is the largest thing painted on phones: fetch it before the fonts. --}}
@section('preload')<link rel="preload" href="/assets/icon-pattern-white.svg" as="image" type="image/svg+xml" fetchpriority="high">@endsection
@section('content')
@php
 $f=$restaurantFacts??[];
 $claim=$f['claim']??'Uma casa daqui. Com sabores que vieram de longe.';
 $tel=!empty($f['phone'])?preg_replace('/\s+/','',$f['phone']):null;
 $hours=!empty($f['opening_hours'])?preg_replace('/\s*\R\s*/u',', ',trim($f['opening_hours'])):null;
 $heroLine='Grelhados em '.($f['locality']??'Condeixa-a-Nova').($hours?' · '.\Illuminate\Support\Str::lcfirst($hours):'');
 $dishes=collect($publication?->payload['items']??[])->filter(fn($item)=>$item['available']??true)->values();
 $price=$dishes->isNotEmpty()&&isset($publication->payload['price_cents'])?number_format($publication->payload['price_cents']/100,2,',','.').' €':null;
 // "Frango churrasco a 14,90 €/kg, Grelhada mista e Entrecosto." a partir da categoria Take away
 $takeawayLine=null;
 if($takeaway&&$takeaway->items->isNotEmpty()){
  $first=$takeaway->items->first();
  $names=$takeaway->items->skip(1)->take(2)->pluck('name')->map(fn($n)=>\Illuminate\Support\Str::lower($n));
  $takeawayLine=$first->name.($first->price_cents!==null?' a '.number_format($first->price_cents/100,2,',','.').' €'.($first->unit?'/'.$first->unit:''):'').($names->isNotEmpty()?', '.$names->join(', '):'').' e muito mais.';
 }
 $story=$stories->first();
@endphp

<section class="k-hero"><div class="wrap">
 <img class="k-hero-logo" src="/assets/logo-white.png" alt="" width="300" height="204">
 <h1>{{ $claim }}</h1>
 <p class="k-hero-sub">{{ $heroLine }}</p>
 @if($openHours)<p class="open-status" data-open-status data-open="{{ $openHours[0] }}" data-close="{{ $openHours[1] }}" hidden><span class="dot" aria-hidden="true"></span><span data-status-text></span></p>@endif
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
  @if($tel)<a class="btn red" href="tel:{{ $tel }}">Ligar <span class="nowrap">{{ $f['phone'] }}</span></a>@else<a class="btn red" href="/contactos">Contactos</a>@endif
 </aside>
</div></div></section>

@if($tabs->isNotEmpty())
<section class="k-carta" aria-labelledby="carta-titulo"><div class="wrap">
 <h2 id="carta-titulo" class="k-carta-title">A nossa carta</h2>
 {{-- Separadores: o JavaScript mostra-os e esconde os painéis não escolhidos; sem JS vê-se tudo. --}}
 <div class="carta-tabs" role="tablist" aria-label="Secções da carta" data-tabs hidden>
  @foreach($tabs as $i=>$category)
  <button type="button" role="tab" id="tab-{{ $category->slug }}" aria-controls="painel-{{ $category->slug }}" aria-selected="{{ $i===0?'true':'false' }}" tabindex="{{ $i===0?0:-1 }}">@if($category->icon)<img src="/assets/{{ $category->icon }}.svg" alt="" width="30" height="30">@endif<span>{{ $category->name }}</span></button>
  @endforeach
 </div>
 @foreach($tabs as $category)
 <div class="carta-panel" role="tabpanel" id="painel-{{ $category->slug }}" aria-labelledby="tab-{{ $category->slug }}">@include('public.menu-category',['category'=>$category,'limit'=>8])</div>
 @endforeach
 <p class="k-carta-more"><a class="btn outline" href="/menu">Ver a carta completa</a></p>
</div></section>
@endif

@if($takeawayLine)
<section class="k-takeaway" aria-labelledby="takeaway-titulo"><div class="wrap">
 <div class="k-takeaway-text">
  <img src="/assets/take_away.svg" alt="" width="88" height="88">
  <div><h2 id="takeaway-titulo">{{ $ordering?'Take away':'Take away ao quilo' }}</h2><p>{{ $takeawayLine }}@if($ordering) Os menus encomendam-se online; ao quilo, por telefone.@endif</p></div>
 </div>
 <div class="actions">
  <a class="btn outline" href="/takeaway">Ver preços</a>
  @if($ordering)<a class="btn red" href="{{ route('order.create') }}">Encomendar online</a>@elseif($tel)<a class="btn red" href="tel:{{ $tel }}">Ligar para encomendar</a>@endif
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
