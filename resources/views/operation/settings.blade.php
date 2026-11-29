@extends('operation.layout')
@section('title','Dados do restaurante')
@section('shell','app-shell')
@section('content')
<header class="topbar"><div><small>ADMINISTRAÇÃO</small><h1>Dados do restaurante</h1></div><a class="btn secondary" href="{{route('operation.dashboard')}}">Voltar</a></header>
@if(session('status'))<div class="notice">{{session('status')}}</div>@endif @if($errors->any())<div class="alert error">{{$errors->first()}}</div>@endif
@if($missing)<div class="alert">Por confirmar antes do lançamento: {{ implode(', ',array_map(fn($k)=>['phone'=>'telefone','address'=>'morada','opening_hours'=>'horário','legal_name'=>'nome legal','nif'=>'NIF','privacy_email'=>'email de privacidade'][$k]??$k,$missing)) }}.</div>@endif
<section class="card"><p class="muted">Factos canónicos usados pelo site. Campos desconhecidos podem ficar vazios.</p><form method="post" action="{{route('operation.settings.update')}}" class="form-grid">@csrf
<label>Nome<input name="name" value="{{old('name',$facts['name']??'O Cantinho da Mariana')}}" required></label><label>Claim<input name="claim" value="{{old('claim',$facts['claim']??'')}}"></label><label>Telefone<input name="phone" value="{{old('phone',$facts['phone']??'')}}"></label><label>Localidade<input name="locality" value="{{old('locality',$facts['locality']??'Condeixa-a-Nova')}}"></label><label class="span-2">Morada<input name="address" value="{{old('address',$facts['address']??'')}}"></label><label>Código postal<input name="postal_code" value="{{old('postal_code',$facts['postal_code']??'')}}"></label><label>Mapa (https://…)<input name="maps_url" type="url" pattern="https://.*" value="{{old('maps_url',$facts['maps_url']??'')}}"></label><label class="span-2">Horário<textarea name="opening_hours" rows="5">{{old('opening_hours',$facts['opening_hours']??'')}}</textarea></label><label class="span-2">Nota takeaway<textarea name="takeaway_note" rows="3">{{old('takeaway_note',$facts['takeaway_note']??'')}}</textarea></label>
<h2 class="span-2">Dados legais (política de privacidade)</h2>
<label>Nome legal / empresa<input name="legal_name" value="{{old('legal_name',$facts['legal_name']??'')}}" maxlength="160"></label><label>NIF<input name="nif" inputmode="numeric" pattern="\d{9}" value="{{old('nif',$facts['nif']??'')}}"></label><label class="span-2">Email para pedidos de privacidade<input name="privacy_email" type="email" value="{{old('privacy_email',$facts['privacy_email']??'')}}"></label>
<div><button class="btn primary">Guardar dados</button></div></form></section>
@endsection
