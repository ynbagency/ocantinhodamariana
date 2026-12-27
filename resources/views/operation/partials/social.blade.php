@php($caption=app(\App\Domain\Social\BuildSocialCaption::class)->execute($publication))
<section class="card" aria-labelledby="social-title"><h2 id="social-title">Redes sociais</h2>
@foreach(\App\Domain\Social\MetaConfig::CHANNELS as $channel)
@php($attempt=$social[$channel]??null)
@php($ready=\App\Domain\Social\MetaConfig::ready($channel))
<div class="statusrow"><div><strong>{{ ucfirst($channel) }}</strong>
@if($attempt && $attempt->status!=='skipped' && $attempt->publication->version!==$publication->version)<div class="muted">Enviada a versão {{ $attempt->publication->version }}.</div>@endif
@if($attempt?->status==='skipped')<div class="muted">Alteração posterior: não foi enviada automaticamente.</div>@endif
@if($attempt?->status==='unconfirmed')<div class="muted">Veja na página se o post saiu antes de enviar outra vez.</div>@endif
@if($attempt?->error && in_array($attempt->status,['failed','unconfirmed','queued'],true))<div class="muted">{{ $attempt->error }}</div>@endif
</div><span class="badge {{ $attempt?->tone() }}"><span class="dot"></span>{{ $attempt?->label() ?? 'Não configurado' }}</span></div>
@if($attempt && $ready && in_array($attempt->status,\App\Models\PublicationAttempt::RETRYABLE,true))
<div class="row-actions">
<form method="post" action="{{ route('operation.social.retry',[$attempt->publication,$channel]) }}" class="inline-form">@csrf<button class="btn soft">{{ $attempt->status==='unconfirmed'?'Não saiu, enviar outra vez':'Tentar novamente' }}</button></form>
@if($attempt->status==='unconfirmed')<form method="post" action="{{ route('operation.social.confirm',[$attempt->publication,$channel]) }}" class="inline-form">@csrf<button class="btn">Já está publicado</button></form>@endif
</div>
@endif
@endforeach
@if($canSendVersion)<form method="post" action="{{ route('operation.social.publish',$publication) }}" style="margin-top:12px">@csrf<button class="btn soft full">Enviar a versão {{ $publication->version }} para as redes</button></form>@endif

<details class="fold"><summary>Publicar à mão</summary>
<p class="muted">Para quando as redes não estão configuradas ou um envio falha.</p>
<img class="social-preview" src="{{ route('social.image',$publication) }}" alt="Imagem do post com os pratos do dia" width="1080" height="1350" loading="lazy">
<label>Texto do post<textarea readonly rows="9" data-social-caption>{{ $caption }}</textarea></label>
<div class="row-actions"><button type="button" class="btn soft" data-copy-caption>Copiar texto</button><a class="btn" href="{{ route('social.image',[$publication,'download'=>1]) }}" download>Descarregar imagem</a></div></details>
</section>
