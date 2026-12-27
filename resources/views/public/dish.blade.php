@extends('public.layout')
@section('title',$item->name.' · O Cantinho da Mariana')
@section('description',$item->description ?: $item->name.($item->price_cents!==null?', '.number_format($item->price_cents/100,2,',',' ').' €'.($item->unit?'/'.$item->unit:''):'').'. '.$category->name.' d’O Cantinho da Mariana.')
@if($item->media)@section('image',url($item->media->publicUrl('web')))@endif
@section('content')
@php
 $f=$restaurantFacts??[];
 $tel=!empty($f['phone'])?preg_replace('/\s+/','',$f['phone']):null;
 $menuPrice=$isToday?($publication->payload['price_cents']??null):null;
 $others=$today->reject(fn($t)=>($t['menu_item_id']??null)===$item->id);
@endphp
<section class="section tight"><div class="wrap">
 <nav class="crumbs" aria-label="Caminho"><a href="/menu">Carta</a><span aria-hidden="true">›</span><a href="{{ route('public.category',$category->slug) }}">{{ $category->name }}</a><span aria-hidden="true">›</span><span aria-current="page">{{ $item->name }}</span></nav>
 <div class="dish-page">
  @if($item->media)<img class="dish-photo" src="{{ $item->media->publicUrl('web') }}" alt="{{ $item->media->alt_text ?: $item->name }}" style="object-position:{{ ($item->media->focal_x??.5)*100 }}% {{ ($item->media->focal_y??.5)*100 }}%">
  @else<div class="dish-photo dish-photo-empty" aria-hidden="true">@if($category->icon)<img src="/assets/{{ $category->icon }}.svg" alt="" width="96" height="96">@endif</div>@endif
  <div class="stack">
   <p class="eyebrow">{{ $isToday ? 'Prato do dia · hoje' : $category->name }}</p>
   <h1 class="page-title">{{ $item->name }}</h1>
   @if($item->description)<p class="lead">{{ $item->description }}</p>@endif
   @if($menuPrice!==null)
   <div class="dish-price"><div><strong>Menu do dia</strong>@if(!empty($f['daily_menu_note']))<p class="muted">{{ $f['daily_menu_note'] }}</p>@endif</div><b>{{ number_format($menuPrice/100,2,',',' ') }} €</b></div>
   @elseif($item->price_cents!==null)
   <div class="dish-price"><div><strong>Preço</strong>@if($category->note)<p class="muted">{{ $category->note }}</p>@endif</div><b>{{ number_format($item->price_cents/100,2,',',' ') }} €@if($item->unit)<small>/{{ $item->unit }}</small>@endif</b></div>
   @endif
   <div><p class="label">Alergénios</p><p class="muted">@if($item->allergens){{ implode(', ',\App\Domain\Restaurant\Allergens::labels($item->allergens)) }}.@else Pergunte-nos antes de pedir.@endif</p></div>
   @php($online=$ordering && $item->orderable && !$item->unit && $item->price_cents!==null)
   <div class="actions">@if($online)<a class="btn primary" href="{{ route('order.create') }}">Encomendar online</a>@endif @if($tel)<a class="btn {{ $online?'outline':'primary' }}" href="tel:{{ $tel }}">Ligar para encomendar</a>@endif<a class="link-red" href="{{ route('public.category',$category->slug) }}">Ver toda a secção {{ $category->name }} <span aria-hidden="true">→</span></a></div>
   @if($others->isNotEmpty())
   <div><p class="label">Também hoje</p><ul class="today-list">@foreach($others as $t)<li>{{ $t['name'] }}</li>@endforeach</ul></div>
   @endif
  </div>
 </div>
</div></section>
@endsection
