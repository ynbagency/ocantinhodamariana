@extends('public.layout')
@section('title','Carta · O Cantinho da Mariana')
@section('description','A carta completa, com preços: menus de grelhados com sopa, bebida e café, menus rápidos, sandes, cafetaria, bebidas e sobremesas.')
@section('content')
@php $sections=$categories->filter(fn($category)=>$category->items->isNotEmpty()); @endphp
<section class="section tight"><div class="wrap">
<h1 class="page-title">Grelhados, menus rápidos, cafetaria e bebidas</h1>
<p class="lead">Os menus de grelhados incluem sopa, bebida e café. Preços com IVA.</p>
<div class="carta-search" data-carta-search>
<label for="procurar-carta">Procurar na carta</label>
<input id="procurar-carta" type="search" placeholder="Ex.: picanha, galão, croissant" autocomplete="off" spellcheck="false">
<p class="carta-search-status" role="status" data-search-status></p>
<noscript><style>.carta-search{display:none}</style></noscript>
</div>
@if($publication)
<div class="narrow" data-daily style="margin-top:var(--s-5)"><h2 style="font-size:var(--t-xl)">Pratos do dia</h2>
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
<div class="carta-footnote">
<p><strong>Substâncias alergénicas.</strong> Caro cliente, caso seja alérgico a algum dos seguintes alimentos (ou derivados), por favor contacte um dos nossos funcionários antes de consumir os nossos produtos: cereais, glúten, crustáceos, ovos, peixes, amendoins, soja, leite (incluindo lactose), frutos de casca rija, aipos, mostarda, sementes de sésamo, dióxido de enxofre e sulfitos, tremoço, moluscos.</p>
<p><strong>Observação.</strong> Nenhum prato, produto ou bebida, incluindo o couvert, pode ser cobrado se não for solicitado pelo cliente ou por este inutilizado.</p>
<p><strong>Todos os preços incluem o IVA à taxa legal em vigor.</strong> Para levar, veja o <a class="link-red" href="/takeaway">take away ao quilo e os menus para levar</a>.</p>
</div>
</div></div>
@else<div class="section"><p class="wrap muted">A carta permanente ainda não foi disponibilizada.</p></div>@endif
@endsection
