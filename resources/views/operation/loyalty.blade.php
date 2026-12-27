@extends('operation.layout')
@section('title','Clientes')
@section('shell','app-shell')
@section('content')
@php($isAdmin=auth()->user()->isAdmin())
<header class="topbar"><div><small>OPERAÇÃO</small><h1>Fidelização</h1></div><a class="btn secondary" href="{{ route('operation.dashboard') }}">Voltar</a></header>
@if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<section class="card"><h2>Novo cliente</h2>
<form method="post" action="{{ route('operation.loyalty.customer') }}" class="form-grid">@csrf
<label>Nome<input name="name" value="{{ old('name') }}" required maxlength="120"></label>
<label>Telefone<input name="phone" value="{{ old('phone') }}" inputmode="tel" maxlength="40"></label>
<label>Email<input name="email" type="email" value="{{ old('email') }}" maxlength="255"></label>
<label class="span-2 consent"><input type="checkbox" name="consent" value="1" required> {{ $consentText }}</label>
<div><button class="btn primary">Criar cliente</button></div></form></section>
<section class="card"><h2>Clientes</h2>
@forelse($customers as $c)
@php($account=$c->loyaltyAccount)
@php($balance=(int)($account?->balance_units??0))
<article class="content-row"><div><strong>{{ $c->name }}</strong><p class="muted">{{ $c->phone }} {{ $c->email }}</p><b>{{ $balance }} {{ $balance===1?'visita':'visitas' }}</b></div>
@if($account)
<div class="row-actions">
<form method="post" action="{{ route('operation.loyalty.earn',$account) }}">@csrf<input type="hidden" name="units" value="1"><button class="btn primary">+ 1 visita</button></form>
@foreach($rewards->where('active',true) as $reward)
@if($balance>=$reward->cost_units)
<form method="post" action="{{ route('operation.loyalty.redeem',$account) }}">@csrf<input type="hidden" name="reward_id" value="{{ $reward->id }}"><button class="btn secondary">Entregar: {{ $reward->name }} (−{{ $reward->cost_units }})</button></form>
@endif
@endforeach
@if($isAdmin)
<form method="post" action="{{ route('operation.loyalty.adjust',$account) }}" class="inline-form">@csrf<label>Corrigir<input type="number" name="units" min="-50" max="50" required></label><label>Motivo<input name="reason" maxlength="120" required></label><button class="btn secondary">Aplicar</button></form>
@endif
</div>
@endif
</article>
@empty<p>Ainda não existem clientes.</p>@endforelse
{{ $customers->links() }}</section>
<section class="card"><h2>Recompensas</h2>
@forelse($rewards as $reward)
<article class="content-row"><div><strong>{{ $reward->name }}</strong><p class="muted">{{ $reward->cost_units }} {{ $reward->cost_units===1?'visita':'visitas' }} · {{ $reward->active?'Ativa':'Inativa' }}</p></div>
@if($isAdmin)<form method="post" action="{{ route('operation.loyalty.reward.toggle',$reward) }}">@csrf<button class="btn secondary">{{ $reward->active?'Desativar':'Ativar' }}</button></form>@endif
</article>
@empty<p class="muted">Ainda não existem recompensas.</p>@endforelse
@if($isAdmin)
<p class="muted">Criar uma recompensa não ativa automaticamente uma regra comercial.</p>
<form method="post" action="{{ route('operation.loyalty.reward') }}" class="form-grid">@csrf<label>Nome<input name="name" required maxlength="120"></label><label>Custo em visitas<input name="cost_units" type="number" min="1" max="1000" required></label><label class="check"><input type="checkbox" name="active" value="1"> Ativar</label><div><button class="btn secondary">Criar recompensa</button></div></form>
@endif
</section>
@endsection
