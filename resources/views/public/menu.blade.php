@extends('public.layout')
@section('title','Carta · O Cantinho da Mariana')
@section('content')
@php $sections=$categories->filter(fn($category)=>$category->items->isNotEmpty()); @endphp
<section class="section tight"><div class="wrap">
<h1 class="page-title">Grelhados, menus rápidos, cafetaria e bebidas</h1>
<p class="lead">Os menus de grelhados incluem sopa, bebida e café. Preços com IVA.</p>
@if($publication)
<div class="narrow" style="margin-top:var(--s-6)"><h2 style="font-size:var(--t-xl)">Pratos do dia</h2>
@if(collect($publication->payload['items']??[])->contains(fn($item)=>$item['available']??true))
@foreach(($publication->payload['items']??[]) as $item) @if($item['available']??true) @include('public.daily-item',['item'=>$item]) @endif @endforeach
@else<p class="muted" style="margin-top:var(--s-2)">Pergunte-nos pelos pratos disponíveis.</p>@endif
</div>
@endif
</div></section>
@if($sections->isNotEmpty())
<nav class="carta-index" aria-label="Secções da carta"><div class="wrap">@foreach($sections as $c)<a href="#{{ $c->slug ?? 'categoria-'.$c->id }}">{{ $c->name }}</a>@endforeach</div></nav>
<div class="section patterned"><div class="wrap carta">
@foreach($sections as $category) @include('public.menu-category',['category'=>$category]) @endforeach
<p class="carta-footnote">Informação sobre alergénios disponível no restaurante. Para levar, veja a <a class="link" href="/takeaway">lista de takeaway ao quilo</a>.</p>
</div></div>
@else<div class="section"><p class="wrap muted">A carta permanente ainda não foi disponibilizada.</p></div>@endif
@endsection
