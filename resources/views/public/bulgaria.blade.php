@extends('public.layout')
@section('title','Bulgária à Mesa · O Cantinho da Mariana')
@section('description','Bulgária à Mesa: de onde vêm alguns sabores d’O Cantinho da Mariana, em Condeixa-a-Nova.')
@section('content')
@php $focal=fn($m)=>'object-position:'.(($m->focal_x??.5)*100).'% '.(($m->focal_y??.5)*100).'%'; @endphp
<section class="section tight"><div class="wrap">
 <p class="eyebrow">Bulgária à Mesa</p>
 <h1 class="page-title narrow">Sabores que vieram de longe</h1>
 <p class="lead">O branco, o verde e o vermelho que vê na sala e na carta são as cores da bandeira búlgara. Aqui contamos de onde vêm alguns sabores da casa.</p>
</div></section>
<section class="section tight" style="padding-top:0"><div class="wrap">
@if($feature)
 <article class="bg-feature">
  @if($feature->media)<img src="{{ $feature->media->publicUrl('web') }}" alt="{{ $feature->media->alt_text ?: $feature->title }}" style="{{ $focal($feature->media) }}">@endif
  <div class="stack">
   @if($feature->eyebrow)<p class="eyebrow">{{ $feature->eyebrow }}</p>@endif
   <h2>{{ $feature->title }}</h2>
   @if($feature->body)<p class="muted" style="white-space:pre-line">{{ $feature->body }}</p>@endif
   @if($feature->cta_url && $feature->cta_label)<a class="link-red" href="{{ $feature->cta_url }}" rel="noopener">{{ $feature->cta_label }} <span aria-hidden="true">→</span></a>@endif
  </div>
 </article>
 @if($stories->isNotEmpty())
 <div class="story-grid">@foreach($stories as $s)<article class="story-tile">@if($s->media)<img src="{{ $s->media->publicUrl('web') }}" alt="{{ $s->media->alt_text ?? '' }}" loading="lazy" style="{{ $focal($s->media) }}">@endif<div>@if($s->eyebrow)<p class="eyebrow">{{ $s->eyebrow }}</p>@endif<h3>{{ $s->title }}</h3>@if($s->body)<p class="muted">{{ $s->body }}</p>@endif</div></article>@endforeach</div>
 @endif
@else
 <div class="loyalty-placeholder"><p>Em breve, histórias e sabores da Bulgária. Entretanto, pergunte-nos pelo que há hoje na cozinha.</p><div class="actions" style="margin-top:var(--s-4)"><a class="btn primary" href="/">Ver pratos de hoje</a></div></div>
@endif
</div></section>
@endsection
