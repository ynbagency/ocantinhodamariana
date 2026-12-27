@extends('public.layout') @section('title','Contactos · O Cantinho da Mariana')
@section('description',collect(['Morada, telefone e horário d’O Cantinho da Mariana',$restaurantFacts['address']??null,$restaurantFacts['locality']??null])->filter()->join(', ').'.')
@section('content')
@php $f=$restaurantFacts; $tel=!empty($f['phone'])?preg_replace('/\s+/','',$f['phone']):null; @endphp
<section class="section"><div class="wrap narrow">
<h1 class="page-title">{{ $f['address']??'Condeixa-a-Nova' }}</h1>
<p class="lead">@if(!empty($f['postal_code'])){{ $f['postal_code'] }} @endif{{ $f['locality']??'Condeixa-a-Nova' }} · sala com 16 lugares sentados</p>
@if($tel||!empty($f['maps_url']))<div class="actions" style="margin-top:var(--s-6)">@if($tel)<a class="btn primary" href="tel:{{ $tel }}">Ligar <span class="nowrap">{{$f['phone']}}</span></a>@endif
@if(!empty($f['maps_url']))<a class="link" href="{{$f['maps_url']}}" rel="noopener">Abrir no mapa <span class="arrow" aria-hidden="true">→</span></a>@endif</div>@endif
@if(!empty($f['opening_hours']))<h2 style="font-size:var(--t-xl);margin-top:var(--s-7)">Horário</h2><p style="white-space:pre-line;margin-top:var(--s-3)">{{$f['opening_hours']}}</p>@endif
@if(empty($f['address'])||empty($f['phone'])||empty($f['opening_hours']))<p class="muted" style="margin-top:var(--s-7)">Telefone e horário em breve.</p>@endif
</div></section>@endsection
