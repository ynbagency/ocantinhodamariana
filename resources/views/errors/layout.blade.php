{{-- Branded error page. Self-contained: no navigation queries, no scripts, so it renders even when the app is failing. --}}
@php
 $f=$restaurantFacts??[];
 $phone=$f['phone']??null;
 $tel=$phone?preg_replace('/\s+/','',$phone):null;
@endphp
<!doctype html><html lang="pt-PT"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#A61E3D"><meta name="robots" content="noindex">
<link rel="icon" href="/assets/icons/icon-192.png" type="image/png" sizes="192x192"><link rel="stylesheet" href="/brand.css">
<title>@yield('title') · O Cantinho da Mariana</title></head>
<body class="public-body">
<div class="flag-bar" aria-hidden="true"></div>
<header class="site-head"><div class="wrap"><a class="brand-logo" href="/"><img src="/assets/logo-ink.png" alt="O Cantinho da Mariana" width="76" height="52"></a>@if($tel)<a class="btn primary err-call" href="tel:{{ $tel }}">Ligar</a>@endif</div></header>
<main id="conteudo" class="err-wrap"><div class="err-card">
 <img class="err-icon" src="/assets/@yield('icon','rapidos').svg" alt="" width="56" height="56">
 <p class="err-code">@yield('code')</p>
 <h1>@yield('heading')</h1>
 <p class="lead">@yield('message')</p>
 <div class="actions">@yield('actions')</div>
 @if($phone)<p class="err-phone muted">Encomendas e reservas: <a href="tel:{{ $tel }}">{{ $phone }}</a></p>@endif
</div></main>
</body></html>
