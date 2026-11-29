// ?guias=1 mostra zonas seguras / sangria. As guias não fazem parte da imagem final.
if(/[?&]guias=1/.test(location.search))document.documentElement.classList.add('show-safe');
