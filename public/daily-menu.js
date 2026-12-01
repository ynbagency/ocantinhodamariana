document.querySelectorAll('[data-catalogue-slot]').forEach(select=>{
 const key=select.dataset.catalogueSlot;
 const name=document.querySelector(`[data-slot-name="${key}"]`);
 const photo=document.querySelector(`[data-slot-photo="${key}"]`);
 select.addEventListener('change',()=>{const option=select.selectedOptions[0];if(select.value){name.value=option.dataset.name;photo.value=option.dataset.photo||'';}});
 name.addEventListener('input',()=>{select.value='';});
});
// «Copiar texto» for manual social posting; falls back to selecting the text.
document.querySelectorAll('[data-copy-caption]').forEach(button=>{
 const text=document.querySelector('[data-social-caption]');
 button.addEventListener('click',async()=>{
  try{await navigator.clipboard.writeText(text.value);button.textContent='Texto copiado';}
  catch{text.focus();text.select();button.textContent='Selecionado: copie com Ctrl+C';}
  setTimeout(()=>{button.textContent='Copiar texto';},2500);
 });
});
