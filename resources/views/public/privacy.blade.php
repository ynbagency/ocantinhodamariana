@extends('public.layout')
@section('title','Política de privacidade · O Cantinho da Mariana')
@section('description','Que dados pessoais O Cantinho da Mariana recolhe, para quê, durante quanto tempo e quais são os seus direitos.')
@section('content')
@php
 $f=$restaurantFacts??[];
 $controller=$f['legal_name']??null; $nif=$f['nif']??null; $email=$f['privacy_email']??null;
@endphp
<article class="legal-page">
<h1>Política de privacidade</h1>
@if(!$controller||!$nif||!$email)<p class="pending">Alguns dados do responsável ainda estão por confirmar pelo restaurante.</p>@endif
<h2>Quem trata os dados</h2>
<p>{{ collect([($controller ?? 'Responsável por confirmar').($nif?', NIF '.$nif:''),'que explora O Cantinho da Mariana',$f['address']??null,$f['locality']??null])->filter()->implode(', ') }}.</p>
<p>Contacto para questões de privacidade: @if($email)<a href="mailto:{{ $email }}">{{ $email }}</a>@else<span>por confirmar</span>@endif.</p>
<h2>Que dados recolhemos</h2>
<p><strong>Visita ao site:</strong> o site não usa cookies de publicidade nem ferramentas de análise de terceiros, e as fontes são servidas pelo próprio site. O servidor guarda registos técnicos (endereço IP, data e página pedida) apenas para segurança e funcionamento, durante um período curto.</p>
<p><strong>Programa de fidelização:</strong> se aderir no restaurante, guardamos o nome, o telefone ou email que indicar e o registo das visitas e recompensas. A base legal é o seu consentimento, dado no momento da adesão.</p>
@php($ordering=app(\App\Domain\Ordering\OrderSettings::class)->enabled())
@if($ordering)<p><strong>Encomendas online:</strong> guardamos o nome, o telefone e a nota que escrever, para preparar e entregar a encomenda que nos pediu. O nome, o telefone e a nota são apagados ao fim de {{ \App\Console\Commands\PurgeOrderData::RETENTION_DAYS }} dias; ficam só os artigos e os valores, sem ligação a si.</p>@endif
<h2>Para que usamos os dados</h2>
<p>Apenas para gerir o programa de fidelização{{ $ordering?' e as encomendas':'' }}. Não vendemos nem cedemos os dados a terceiros e não os usamos para publicidade sem um consentimento separado.</p>
<h2>Durante quanto tempo</h2>
<p>Enquanto for membro do programa. Se pedir a saída, os dados são apagados, exceto o que a lei obrigue a manter.</p>
<h2>Os seus direitos</h2>
<p>Pode pedir o acesso, a correção, a eliminação ou a portabilidade dos seus dados e retirar o consentimento a qualquer momento, através do contacto acima ou no restaurante. Tem ainda o direito de apresentar reclamação à Comissão Nacional de Proteção de Dados (<a href="https://www.cnpd.pt/" rel="noopener">cnpd.pt</a>).</p>
<h2>Livro de Reclamações</h2>
<p>Disponível no restaurante e em formato eletrónico em <a href="https://www.livroreclamacoes.pt/" rel="noopener">livroreclamacoes.pt</a>.</p>
</article>
@endsection
