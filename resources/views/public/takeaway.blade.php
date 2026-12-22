@extends('public.layout') @section('title','Takeaway · O Cantinho da Mariana') @section('content')
@php $tel=!empty($restaurantFacts['phone'])?preg_replace('/\s+/','',$restaurantFacts['phone']):null; @endphp
<section class="section tight"><div class="wrap narrow">
<h1 class="page-title">Grelhados e acompanhamentos ao quilo, para levar</h1>
<p class="lead">{{$restaurantFacts['takeaway_note']??'Encomende por telefone e levante no restaurante.'}}</p>
<p class="order-hint" data-order-hint hidden>Use + e − na lista abaixo para montar o pedido: vê o total estimado e pode copiá-lo antes de ligar.</p>
<div class="actions" style="margin-top:var(--s-5)">@if(app(\App\Domain\Ordering\OrderSettings::class)->enabled())<a class="btn primary" href="{{ route('order.create') }}">Encomendar online</a>@endif @if($tel)<a class="btn primary" href="tel:{{ $tel }}">Ligar para encomendar · {{$restaurantFacts['phone']}}</a>@else<p class="notice">O telefone para encomendas ainda não foi confirmado.</p>@endif</div>
@if($publication && collect($publication->payload['items']??[])->contains(fn($item)=>$item['available']??true))
<h2 style="font-size:var(--t-xl);margin-top:var(--s-7)">Disponível hoje</h2>
@foreach(($publication->payload['items']??[]) as $i)
@if($i['available']??true) @include('public.daily-item',['item'=>$i]) @endif
@endforeach
@elseif($publication)
<p class="muted" style="margin-top:var(--s-5)">Pergunte-nos pelas opções disponíveis para takeaway.</p>
@endif
</div></section>
@php $takeawaySections=collect([$takeaway??null,$takeawayMenus??null])->filter(fn($c)=>$c&&$c->items->isNotEmpty()); @endphp
@if($takeawaySections->isNotEmpty())
<div class="section patterned"><div class="wrap carta" data-takeaway>@foreach($takeawaySections as $category) @include('public.menu-category',['category'=>$category]) @endforeach</div></div>
{{-- Simulador de encomenda: o JavaScript acrescenta +/− a cada artigo e mostra esta barra quando há escolhas. --}}
<div class="order-bar" data-encomenda hidden><div class="wrap">
<p class="order-sum" aria-live="polite"><strong data-order-total>0,00 €</strong> <span data-order-count></span><small>Estimativa — o preço final é o da balança.</small></p>
<div class="actions"><button type="button" class="btn outline" data-order-copy>Copiar pedido</button>@if($tel)<a class="btn red" href="tel:{{ $tel }}" aria-label="Ligar para {{ $restaurantFacts['phone'] }}">Ligar</a>@endif</div>
</div></div>
@endif
@endsection
