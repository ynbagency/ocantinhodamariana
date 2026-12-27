const CACHE='cantinho-public-v8';
const PAGES=['/','/hoje','/menu','/o-cantinho','/bulgaria-a-mesa','/takeaway','/contactos','/fidelizacao','/privacidade'];
const FILES=['/brand.css','/site.js','/manifest.webmanifest','/assets/logo-ink.png','/assets/logo-white.png','/assets/icon-pattern.svg','/assets/icon-pattern-white.svg','/assets/icons/icon-192.png',
 ...['LemonSmash-Regular','MonaSans-Regular','MonaSans-SemiBold'].map(f=>`/assets/Fonts/${f}.woff`),
 ...['cafetaria','cerveja','espirituosas','grelhados','pastelaria','rapidos','sobremesas','take_away','vinho','water'].map(i=>`/assets/${i}.svg`)];
const SHELL=[...PAGES,...FILES];
// Secções e pratos: guardados quando visitados; sem rede e sem cópia, abre a carta completa.
const isMenuPage=path=>/^\/menu\/[a-z0-9-]+(\/\d+)?$/.test(path);
self.addEventListener('install',e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(SHELL)).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('cantinho-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{
 const url=new URL(e.request.url),menuPage=isMenuPage(url.pathname);
 if(e.request.method!=='GET'||url.origin!==self.location.origin||url.search||!(menuPage||SHELL.includes(url.pathname)))return;
 e.respondWith(fetch(e.request).then(r=>{if(r.ok&&!r.redirected&&!/no-store|private/.test(r.headers.get('Cache-Control')||'')){const copy=r.clone();e.waitUntil(caches.open(CACHE).then(c=>c.put(e.request,copy)));}return r;}).catch(()=>caches.match(e.request).then(r=>r||(e.request.mode==='navigate'?caches.match(menuPage?'/menu':'/'):Response.error()))));
});
