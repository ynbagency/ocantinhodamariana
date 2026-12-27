@extends('public.layout')
@section('title','Encomendar · O Cantinho da Mariana')
@section('description','Encomende online para levar e pague ao levantar no restaurante.')
@section('content')
@php $tel=!empty($restaurantFacts['phone'])?preg_replace('/\s+/','',$restaurantFacts['phone']):null; @endphp
<section class="section tight"><div class="wrap narrow">
<h1 class="page-title">Encomendar para levar</h1>
@if($closed)
<p class="lead">{{ ['paused'=>'Hoje já não aceitamos mais encomendas online.','full'=>'Já não há horas de recolha disponíveis para hoje.'][$closed] ?? 'Neste momento não estamos a aceitar encomendas online.' }}</p>
<div class="actions order-actions">@if($tel)<a class="btn primary" href="tel:{{ $tel }}">Ligar {{ $restaurantFacts['phone'] }}</a>@endif<a class="link-red" href="/takeaway">Ver os preços para levar</a></div>
@else
<p class="lead">Escolha, indique a hora e levante no balcão. Paga ao levantar.</p>
@if($errors->any())<p class="notice order-error" role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('order.store') }}" class="order-form" data-order-form>@csrf
<input type="hidden" name="request_key" value="{{ $requestKey }}">
@foreach($groups as $items)
<section class="carta-section"><header class="carta-head"><h2>{{ $items->first()->category->name }}</h2></header>
@if($items->first()->category->note)<p class="carta-note">{{ $items->first()->category->note }}</p>@endif
<ul class="carta-list">@foreach($items as $item)
@php($soldOut=\App\Domain\Ordering\OrderAvailability::soldOut($item))
<li class="carta-item"><div class="carta-text"><p class="carta-line"><label class="carta-name" for="i{{ $item->id }}">{{ $item->name }}</label><span class="carta-price">{{ \App\Models\Order::euros($item->price_cents) }}</span></p>
@if($item->description)<p class="carta-desc">{{ $item->description }}</p>@endif
@if($item->allergens)<p class="carta-allergens">Alergénios: {{ implode(', ',\App\Domain\Restaurant\Allergens::labels($item->allergens)) }}.</p>@endif</div>
@if($soldOut)<strong class="order-soldout">Esgotado</strong>@else
<input type="hidden" name="prices[{{ $item->id }}]" value="{{ $item->price_cents }}">
<span class="order-qty"><input id="i{{ $item->id }}" type="number" inputmode="numeric" min="0" max="20" step="1" name="items[{{ $item->id }}]" value="{{ (int) old('items.'.$item->id,0) }}" data-price="{{ $item->price_cents }}" data-name="{{ $item->name }}"></span>@endif</li>
@endforeach</ul></section>
@endforeach
<fieldset class="order-slots"><legend>Hora de recolha, hoje</legend>@if($lead)<p class="muted">Precisamos de pelo menos {{ $lead }} minutos para preparar.</p>@endif
<div>@foreach($slots as $slot)@if($slot['state']!=='past')<label @class(['off'=>$slot['state']==='full'])><input type="radio" name="time" value="{{ $slot['time'] }}" required @checked(old('time')===$slot['time']) @disabled($slot['state']==='full')><span>{{ $slot['time'] }}@if($slot['state']==='full')<small>cheio</small>@endif</span></label>@endif @endforeach</div></fieldset>
<div class="order-fields">
<label>Nome<input name="name" autocomplete="name" maxlength="80" required value="{{ old('name') }}"></label>
<label>Telefone<input name="phone" type="tel" autocomplete="tel" maxlength="20" required value="{{ old('phone') }}"></label>
<label>Acompanhamentos e nota para a cozinha <small>opcional</small><textarea name="note" rows="3" maxlength="300">{{ old('note') }}</textarea></label>
<p class="muted">Tem alergias? Ligue-nos para confirmar antes de encomendar.</p>
</div>
<p class="order-total" data-order-total hidden aria-live="polite">Total <strong></strong></p>
<p class="notice">O restaurante tem de aceitar a encomenda. Se não responder em {{ $timeout }} minutos, fica sem efeito e pode ligar-nos.</p>
<button class="btn primary order-send">Enviar encomenda</button>
<p class="muted">Usamos o nome e o telefone só para esta encomenda e apagamo-los ao fim de {{ \App\Console\Commands\PurgeOrderData::RETENTION_DAYS }} dias. <a href="/privacidade">Política de privacidade</a>.</p>
</form>
@endif
</div></section>
@endsection
