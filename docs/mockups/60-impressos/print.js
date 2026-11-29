// ?guias=1 mostra a margem de segurança (5 mm). As guias não imprimem.
if(/[?&]guias=1/.test(location.search))document.documentElement.classList.add('show-safe');
// QR ilustrativo (não codifica nada): padrões de posição + módulos pseudo-aleatórios, como em 01-anchors/pwa-loyalty.html.
// <canvas class="qr" width="29" height="29" data-seed="…"> — o tamanho visível define-se em CSS.
function drawQR(c,seed){
  var n=c.width,g=c.getContext('2d'),x=seed||1234567;
  g.fillStyle='#fff';g.fillRect(0,0,n,n);g.fillStyle='#000';
  function r(){x=(x*1103515245+12345)&0x7fffffff;return x/0x7fffffff}
  for(var i=0;i<n;i++)for(var j=0;j<n;j++)if(r()>.52)g.fillRect(i,j,1,1);
  function f(a,b){g.fillStyle='#fff';g.fillRect(a-1,b-1,9,9);g.fillStyle='#000';g.fillRect(a,b,7,7);g.fillStyle='#fff';g.fillRect(a+1,b+1,5,5);g.fillStyle='#000';g.fillRect(a+2,b+2,3,3)}
  f(0,0);f(n-7,0);f(0,n-7);
}
document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('canvas.qr').forEach(function(c){drawQR(c,+c.dataset.seed||1234567)});
});
