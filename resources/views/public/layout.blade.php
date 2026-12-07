@php
 $f=$restaurantFacts??[];
 $nav=['/'=>'Hoje','/menu'=>'Carta','/takeaway'=>'Takeaway','/o-cantinho'=>'O Cantinho','/bulgaria-a-mesa'=>'Bulgária à Mesa','/contactos'=>'Contactos'];
 $current='/'.ltrim(request()->path(),'/');
 if($current==='/hoje')$current='/';
 if(str_starts_with($current,'/menu/'))$current='/menu';
 $tel=!empty($f['phone'])?preg_replace('/\s+/','',$f['phone']):null;
@endphp
<!doctype html><html lang="pt-PT"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#A61E3D">
<meta name="description" content="Grelhados em {{ $f['locality']??'Condeixa-a-Nova' }}. {{ $f['claim']??'Uma casa daqui. Com sabores que vieram de longe.' }}">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/icons/icon-192.png" type="image/png" sizes="192x192"><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
<link rel="stylesheet" href="/brand.css">
<title>@yield('title','O Cantinho da Mariana')</title></head>
<body class="public-body">
<a class="skip" href="#conteudo">Saltar para o conteúdo</a>
<div class="flag-bar" aria-hidden="true"></div>
<header class="site-head"><div class="wrap"><a class="brand-logo" href="/"><img src="/assets/logo-ink.png" alt="O Cantinho da Mariana" width="76" height="52"></a><nav class="site-nav" aria-label="Principal">@foreach($nav as $href=>$label)<a href="{{ $href }}" @if($current===$href) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav></div></header>
<main id="conteudo">@yield('content')</main>
<footer class="site-foot"><div class="wrap">
<div><a class="brand-logo" href="/"><img src="/assets/logo-white.png" alt="O Cantinho da Mariana" width="132" height="90"></a>@if(!empty($f['opening_hours']))<p style="margin-top:16px;white-space:pre-line">{{ $f['opening_hours'] }}</p>@endif</div>
<div><h2>Morada</h2><p>@if(!empty($f['address'])){{ $f['address'] }}<br>@endif @if(!empty($f['postal_code'])){{ $f['postal_code'] }} @endif{{ $f['locality']??'Condeixa-a-Nova' }}</p>@if(!empty($f['maps_url']))<p style="margin-top:8px"><a href="{{ $f['maps_url'] }}" rel="noopener">Ver no mapa →</a></p>@endif @if($tel)<p style="margin-top:8px"><a href="tel:{{ $tel }}">{{ $f['phone'] }}</a></p>@endif</div>
<nav aria-label="Rodapé"><h2>Páginas</h2>@foreach($nav as $href=>$label)<a href="{{ $href }}">{{ $label }}</a>@endforeach</nav>
<nav class="legal" aria-label="Informação legal"><a href="/privacidade">Política de privacidade</a><a href="https://www.livroreclamacoes.pt/" rel="noopener" target="_blank">Livro de Reclamações</a></nav>
</div></footer>
<nav class="pwa-tabs" aria-label="Atalhos">@foreach(['/'=>'Hoje','/menu'=>'Carta','/takeaway'=>'Takeaway','/contactos'=>'Contactos'] as $href=>$label)<a href="{{ $href }}" @if($current===$href) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
<script src="/site.js" defer></script>
<script>if("serviceWorker"in navigator){addEventListener("load",()=>navigator.serviceWorker.register("/service-worker.js"))}</script></body></html>
