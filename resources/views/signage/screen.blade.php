<!doctype html>
<html lang="pt-PT"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>O Cantinho da Mariana · TV</title>
<style>
/* TV · direção A «Casa portuguesa» — docs/mockups/40-tv. Canvas 1920×1080 escalado à janela (nítido em 4K). */
@font-face{font-family:"Lemon Smash";src:url("{{ $asset('fonts/LemonSmash-Regular.otf') }}") format("opentype");font-display:block}
@font-face{font-family:"Mona Sans";src:url("{{ $asset('fonts/MonaSans-Regular.ttf') }}") format("truetype");font-weight:400;font-display:block}
@font-face{font-family:"Mona Sans";src:url("{{ $asset('fonts/MonaSans-SemiBold.ttf') }}") format("truetype");font-weight:600;font-display:block}
:root{--brand:#A61E3D;--brand-ink:#5E0F22;--accent:#0E7350;--warm:#9C3C26;--paper:#F2F3F5;--surface:#FFFFFF;--cream:#FBF7F2;--ink:#231B17;--ink-2:#4F4540;--rule:#E6DCD4;
 --f-display:"Lemon Smash",Georgia,serif;--f-body:"Mona Sans",system-ui,sans-serif;--fade:700ms}
*{box-sizing:border-box}
html,body{margin:0;height:100%;overflow:hidden;background:var(--paper);cursor:none}
.stage{position:absolute;left:0;top:0;width:1920px;height:1080px;transform-origin:0 0;display:grid;grid-template-columns:34fr 32fr 34fr;gap:24px;padding:48px;background:var(--paper);font:400 16px/1.5 var(--f-body);color:var(--ink);-webkit-font-smoothing:antialiased}
.zone{position:relative;overflow:hidden;border-radius:20px;min-width:0}
.stage.wide .left{grid-column:1/3}.stage.wide .centre{display:none}
.slide{position:absolute;inset:0;opacity:0;transition:opacity var(--fade) ease}
.slide.on{opacity:1}
.photo{position:absolute;inset:0;background-size:cover;background-repeat:no-repeat}
.slide.on .photo{animation:kb var(--dur,14s) linear forwards}
@keyframes kb{from{transform:scale(1)}to{transform:scale(1.06)}}
.cap{position:absolute;z-index:2;left:0;right:0;bottom:0;padding:120px 40px 40px;color:#fff;background:linear-gradient(transparent,color-mix(in srgb,var(--brand-ink) 88%,transparent))}
.eyebrow{font:600 24px/1 var(--f-body);letter-spacing:.14em;text-transform:uppercase}
.cap h2{font:400 60px/1.02 var(--f-display);margin:14px 0 0;text-wrap:balance}
.cap p{font:400 26px/1.35 var(--f-body);margin:12px 0 0;max-width:26ch;opacity:.92}
.slide.brand{background:var(--brand);color:#fff;display:flex;flex-direction:column;justify-content:flex-end;padding:56px 48px}
.centre .slide.brand{background:var(--brand-ink)}
.slide.brand img{position:absolute;left:48px;top:52px;width:150px}
.slide.brand h2{font:400 72px/1.02 var(--f-display);margin:16px 0 0;text-wrap:balance}
.slide.brand p{font:400 32px/1.35 var(--f-body);margin:18px 0 0;opacity:.92}
.slide.text{background:var(--cream);display:flex;flex-direction:column;justify-content:flex-end;padding:56px 48px}
.slide.text .glyph{position:absolute;left:48px;top:52px;width:120px;height:120px;opacity:.9}
.slide.text.t-promotion{background:var(--brand);color:#fff}.slide.text.t-promotion .eyebrow,.slide.text.t-promotion p,.slide.text.t-promotion h2{color:#fff}.slide.text.t-promotion p{opacity:.92}
.slide.text.t-promotion h2{font-size:88px;max-width:16ch}
.slide.text .eyebrow{color:var(--brand)}.slide.text h2{font:400 72px/1.02 var(--f-display);margin:16px 0 0}.slide.text p{font-size:32px;color:var(--ink-2);margin:18px 0 0}
.mark{position:absolute;left:40px;top:36px;width:120px;z-index:3;opacity:.95;filter:drop-shadow(0 2px 10px rgba(0,0,0,.25))}
/* Painel HOJE — âncora persistente (§39). Texto ≥ 40 px. */
.today{background:var(--surface);border-radius:20px;padding:48px 44px 40px;display:flex;flex-direction:column;gap:18px;min-width:0;overflow:hidden;box-shadow:0 1px 0 var(--rule),0 30px 60px -40px rgba(60,20,10,.35)}
.today h1{font:400 104px/1 var(--f-display);color:var(--brand);margin:0}
.today .date{font:400 40px/1.2 var(--f-body);color:var(--ink-2);margin:6px 0 0}
.list{display:flex;flex-direction:column;gap:16px;border-top:2px solid var(--brand);padding-top:26px;flex:none}
.lbl{font:600 40px/1.1 var(--f-body);color:var(--warm);display:block}
.soup .lbl{margin-bottom:4px}
.dish{display:flex;align-items:baseline;gap:16px}
.dish .n{font:600 44px/1.1 var(--f-body);color:var(--ink);min-width:0;overflow-wrap:anywhere;text-wrap:balance}
.dish::after{content:"";flex:1;min-width:24px;border-bottom:3px dotted var(--rule);transform:translateY(-10px)}
.dish.long::after{display:none}
.soup .dish .n{font-weight:400}
.tight .dish .n{font-size:40px}.tight .list{gap:12px}
.pricebox{margin-top:auto;border-top:1px solid var(--rule);padding-top:24px;display:flex;flex-direction:column;gap:12px}
.pr{display:flex;align-items:baseline;justify-content:space-between;gap:16px}
.pr .lbl{color:var(--brand);white-space:nowrap}
.price{font:600 76px/1 var(--f-body);color:var(--brand);font-variant-numeric:tabular-nums;white-space:nowrap}
.price small{font-size:.5em;margin-left:4px}
.note{font:400 40px/1.2 var(--f-body);color:var(--ink-2);margin:0}
.cta{display:flex;align-items:center;gap:18px;font:400 40px/1.2 var(--f-body);color:var(--accent);margin:0}
.cta b{font-weight:600;white-space:nowrap}
.cta img{width:56px;height:56px}
.ask{flex:1;display:flex;flex-direction:column;gap:22px;border-top:2px solid var(--brand);padding-top:30px}
.ask h2{font:400 68px/1.04 var(--f-display);color:var(--brand);margin:0;text-wrap:balance}
.ask p{font:400 40px/1.2 var(--f-body);color:var(--ink-2);margin:0}
.p-none{display:none}
.today.none .p-menu,.today.stale .p-menu{display:none}
.today.none .p-none,.today.stale .p-none{display:flex}
.today.nocta .cta{display:none}
</style></head>
<body>
<main class="stage" id="stage">
  <section class="zone left" id="left" aria-label="Destaques"></section>
  <section class="zone centre" id="centre" aria-label="Bulgária e histórias"></section>
  <section class="today {{ $state === 'menu' ? '' : 'none' }}" id="today" data-date="{{ $date }}" aria-label="Pratos de hoje">
    <header><h1>Hoje</h1><p class="date">{{ $dateLabel }}</p></header>
    @if($state === 'menu')
    <div class="list p-menu" id="list">
      @if($soup)<div class="soup"><span class="lbl">Sopa</span><div class="dish"><span class="n">{{ $soup['name'] }}</span></div></div>@endif
      @foreach($dishes as $dish)<div class="dish"><span class="n">{{ $dish['name'] }}</span></div>@endforeach
    </div>
    <div class="pricebox p-menu">
      @if($price)<div class="pr"><span class="lbl">Menu do dia</span><span class="price">{{ $price }}<small> €</small></span></div>@endif
      @if($note)<p class="note">{{ $note }}</p>@endif
      @if($phone)<p class="cta"><img src="{{ $asset('img/take_away.svg') }}" alt=""><span>Take away<br><b>{{ $phone }}</b></span></p>@endif
    </div>
    @endif
    <div class="ask p-none">
      <h2>{{ $state === 'soldout' ? 'Pergunte-nos pelos pratos disponíveis' : 'Pergunte-nos pelos pratos de hoje' }}</h2>
      @if($hours)<p>{{ $hours }}</p>@endif
      @if($phone)<p class="cta"><img src="{{ $asset('img/take_away.svg') }}" alt=""><span>Take away<br><b>{{ $phone }}</b></span></p>@endif
    </div>
  </section>
</main>
<script>
(function(){
  var stage=document.getElementById('stage');
  function fit(){var s=Math.min(innerWidth/1920,innerHeight/1080);stage.style.transform='translate('+((innerWidth-1920*s)/2)+'px,'+((innerHeight-1080*s)/2)+'px) scale('+s+')'}
  fit();addEventListener('resize',fit);

  // Ementa de ontem nunca aparece como «Hoje»: se o Pi ficar sem rede depois da meia-noite, passa ao fallback.
  var today=document.getElementById('today');
  function checkDate(){var d=new Date(),iso=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');today.classList.toggle('stale',iso!==today.dataset.date)}
  checkDate();setInterval(checkDate,60000);

  // Nomes longos: desce para 40 px (mínimo) e, se ainda não couber, a chamada take away sai primeiro.
  // Mede o painel inteiro (a lista fica no tamanho natural): transborda se o conteúdo passa a margem inferior.
  function over(){return today.scrollHeight>today.clientHeight+1}
  function fitList(){if(!document.getElementById('list'))return;today.classList.remove('tight','nocta');
    if(over())today.classList.add('tight');
    if(over())today.classList.add('nocta');
    // Um nome em duas linhas já enche a largura: sem pontilhado solto no fim.
    today.querySelectorAll('.dish').forEach(function(d){var n=d.querySelector('.n');d.classList.toggle('long',n.offsetHeight>parseFloat(getComputedStyle(n).fontSize)*1.7)})}
  (document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve()).then(fitList);

  var LOGO=@json($asset('img/logo-white.png')),GLYPH=@json($asset('img/grelhados.svg'));
  function el(tag,cls,text){var e=document.createElement(tag);if(cls)e.className=cls;if(text)e.textContent=text;return e}
  function build(s){
    var d=el('div','slide');
    if(s.src){
      var p=el('div','photo');p.style.backgroundImage='url("'+s.src.replace(/"/g,'%22')+'")';p.style.backgroundPosition=(s.fx*100)+'% '+(s.fy*100)+'%';d.appendChild(p);
      d.style.setProperty('--dur',(s.duration+1)+'s');
      var m=el('img','mark');m.src=LOGO;m.alt='';d.appendChild(m);
      var c=el('div','cap');if(s.eyebrow)c.appendChild(el('span','eyebrow',s.eyebrow));c.appendChild(el('h2','',s.title||'O Cantinho da Mariana'));if(s.body)c.appendChild(el('p','',s.body));d.appendChild(c);
      // Uma imagem em falta nunca mostra o ícone partido: o slide passa a cartão de marca.
      var probe=new Image();probe.onerror=function(){p.remove();m.remove();c.className='';d.classList.add('brand')};probe.src=s.src;
    } else {
      d.classList.add(s.type==='brand'?'brand':'text','t-'+s.type);
      if(s.type==='brand'||s.type==='promotion'){var i=el('img');i.src=LOGO;i.alt='';if(s.type==='promotion')i.className='glyph';d.appendChild(i)}
      else{var g=el('img','glyph');g.src=GLYPH;g.alt='';d.appendChild(g)}
      if(s.eyebrow)d.appendChild(el('span','eyebrow',s.eyebrow));d.appendChild(el('h2','',s.title||'O Cantinho da Mariana'));if(s.body)d.appendChild(el('p','',s.body));
    }
    return d;
  }
  // O primeiro slide aparece logo (nunca uma zona vazia); «offset» só desfasa as trocas seguintes.
  function rotate(zone,slides,offset,onShow){
    if(!slides.length)return;var n=0,cur=null;
    function next(first){var s=slides[n++%slides.length],d=build(s);zone.appendChild(d);
      if(onShow)onShow(s);
      requestAnimationFrame(function(){requestAnimationFrame(function(){d.classList.add('on')})});
      if(cur){var old=cur;old.classList.remove('on');setTimeout(function(){old.remove()},800)}
      cur=d;if(slides.length>1)setTimeout(next,s.duration*1000+(first?offset:0))}
    next(true);
  }
  var left=@json($left),centre=@json($centre);
  // Promoção ocupa 66% (esquerda + centro) enquanto está no ar (§39 «Promotion + Today»).
  rotate(document.getElementById('left'),left,0,function(s){stage.classList.toggle('wide',s.type==='promotion')});
  // O centro arranca desfasado para as duas zonas nunca mudarem ao mesmo tempo.
  rotate(document.getElementById('centre'),centre,Math.round((left[0]?left[0].duration:14)*500));
})();
</script>
</body></html>
