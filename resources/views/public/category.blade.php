@extends('public.layout')
@section('title',$category->name.' · Carta · O Cantinho da Mariana')
@section('content')
@php
 $f=$restaurantFacts??[];
 $tel=!empty($f['phone'])?preg_replace('/\s+/','',$f['phone']):null;
 $cover=$category->items->first(fn($i)=>$i->media);
@endphp
<section class="section tight"><div class="wrap">
 <nav class="crumbs" aria-label="Caminho"><a href="/menu">Carta</a><span aria-hidden="true">›</span><span aria-current="page">{{ $category->name }}</span></nav>
 <div class="cat-hero @if(!$cover) no-cover @endif">
  @if($cover)<img class="cat-cover" src="{{ $cover->media->publicUrl('web') }}" alt="{{ $cover->media->alt_text ?: $cover->name }}" style="object-position:{{ ($cover->media->focal_x??.5)*100 }}% {{ ($cover->media->focal_y??.5)*100 }}%">@endif
  <div class="stack">
   @if($category->icon)<img class="cat-icon" src="/assets/{{ $category->icon }}.svg" alt="" width="48" height="48">@endif
   <h1 class="page-title">{{ $category->name }}</h1>
   @if($category->note)<p class="lead">{{ $category->note }}</p>@endif
   <div class="actions">@if($tel)<a class="btn primary" href="tel:{{ $tel }}">Ligar para encomendar</a>@endif<a class="link-red" href="/takeaway">Para levar <span aria-hidden="true">→</span></a></div>
  </div>
 </div>
</div></section>
<div class="section tight" style="padding-top:0"><div class="wrap"><div class="carta single">
 @include('public.menu-category',['category'=>$category,'hideNote'=>true,'hideHead'=>true])
 <p class="carta-footnote">Se tiver alguma alergia ou intolerância, fale connosco antes de pedir. Todos os preços incluem IVA.</p>
</div></div></div>
@if($others->isNotEmpty())
<section class="section tight"><div class="wrap">
 <h2 class="sec-title">Outras secções</h2>
 <div class="cat-tiles">@foreach($others as $o)<a class="cat-tile" href="{{ route('public.category',$o->slug) }}">@if($o->icon)<img src="/assets/{{ $o->icon }}.svg" alt="" width="36" height="36">@endif<span>{{ $o->name }}</span><small>{{ $o->items->count() }} {{ $o->items->count()===1?'opção':'opções' }}</small></a>@endforeach</div>
</div></section>
@endif
@endsection
