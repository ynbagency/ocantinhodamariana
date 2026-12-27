@extends('public.layout') @section('title','O Cantinho · O Cantinho da Mariana')
@section('description','Uma casa de grelhados em Condeixa-a-Nova, com raízes na Bulgária.')
@section('content')
<section class="section"><div class="wrap">
<h1 class="page-title narrow">Uma casa de grelhados em Condeixa, com raízes na Bulgária</h1>
<p class="lead">O branco, o verde e o vermelho que vê na sala e na carta são as cores da bandeira búlgara.</p>
@if($stories->isNotEmpty())<div class="story-grid">@foreach($stories as $s)<article class="story-tile">@if($s->media)<img src="{{ $s->media->publicUrl('web') }}" alt="" loading="lazy">@endif<div><h3>{{ $s->title }}</h3><p>{{ $s->body }}</p></div></article>@endforeach</div>@endif
</div></section>@endsection
