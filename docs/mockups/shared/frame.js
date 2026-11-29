// Lê ?p=site|spec e ?d=a|b|c e aplica ao <html>. Aceita também mensagens da galeria para trocar de paleta sem recarregar.
(function(){
  var q=new URLSearchParams(location.search), h=document.documentElement;
  var p=q.get('p'), d=q.get('d');
  if(p==='site'||p==='spec') h.dataset.palette=p; else if(!h.dataset.palette) h.dataset.palette='site';
  if(d==='a'||d==='b'||d==='c') h.dataset.dir=d; else if(!h.dataset.dir) h.dataset.dir='a';
  window.addEventListener('message',function(e){
    var m=e.data||{};
    if(m.palette==='site'||m.palette==='spec') h.dataset.palette=m.palette;
  });
})();
