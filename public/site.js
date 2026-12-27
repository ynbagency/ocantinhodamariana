/* O Cantinho da Mariana — interações do site público. Sem dependências.
   Tudo é melhoria progressiva: sem JavaScript, as páginas mostram o conteúdo completo. */
(() => {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const euro = cents => (cents / 100).toLocaleString('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
  const fold = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();

  /* 1. Aberto agora / fechado — hora de Lisboa, atualiza a cada minuto */
  const status = $('[data-open-status]');
  if (status) {
    const open = +status.dataset.open, close = +status.dataset.close, text = $('[data-status-text]', status);
    const fmt = new Intl.DateTimeFormat('pt-PT', { timeZone: 'Europe/Lisbon', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' });
    const paint = () => {
      const p = Object.fromEntries(fmt.formatToParts(new Date()).map(x => [x.type, x.value]));
      const h = +p.hour + +p.minute / 60;
      const isOpen = h >= open && h < close;
      status.classList.toggle('is-open', isOpen);
      text.textContent = isOpen ? `Aberto agora · fecha às ${close}h`
        : h < open ? `Fechado · abre hoje às ${open}h` : `Fechado · abre amanhã às ${open}h`;
      status.hidden = false;
    };
    paint(); setInterval(paint, 60000);
  }

  /* 2. Separadores da carta na homepage (padrão WAI-ARIA tabs) */
  const tablist = $('[data-tabs]');
  if (tablist) {
    const tabs = $$('[role="tab"]', tablist);
    const panels = tabs.map(t => document.getElementById(t.getAttribute('aria-controls')));
    const select = (i, focus) => {
      tabs.forEach((t, j) => {
        const on = i === j;
        t.setAttribute('aria-selected', on); t.tabIndex = on ? 0 : -1; panels[j].hidden = !on;
      });
      if (focus) { tabs[i].focus(); tabs[i].scrollIntoView({ block: 'nearest', inline: 'nearest' }); }
    };
    tabs.forEach((t, i) => {
      t.addEventListener('click', () => select(i, false));
      t.addEventListener('keydown', e => {
        const k = { ArrowRight: 1, ArrowLeft: -1, Home: -i, End: tabs.length - 1 - i }[e.key];
        if (k === undefined) return;
        e.preventDefault(); select((i + k + tabs.length) % tabs.length, true);
      });
    });
    tablist.hidden = false; select(0, false);
  }

  /* 3. Página da carta: pesquisa + índice que acompanha a leitura */
  const search = $('[data-carta-search]');
  if (search) {
    const input = $('input', search), status = $('[data-search-status]', search);
    const sections = $$('.carta .carta-section');
    const links = new Map($$('.carta-index a').map(a => [a.hash.slice(1), a]));
    // Os pratos do dia também entram na pesquisa.
    const groups = [...$$('[data-daily]'), ...sections].map(el => ({ el, items: $$('.carta-item, .public-dish', el).map(li => [li, fold(li.textContent)]) }));
    input.addEventListener('input', () => {
      const q = fold(input.value); let found = 0;
      groups.forEach(({ el, items }) => {
        let n = 0;
        items.forEach(([li, text]) => { const hit = text.includes(q); li.hidden = !hit; n += hit; });
        el.hidden = q !== '' && n === 0; found += n;
        const a = links.get(el.id); if (a) a.hidden = el.hidden;
      });
      const what = `“${input.value.trim()}”`;
      status.textContent = !q ? '' : found === 0 ? `Nada encontrado para ${what}.` : `${found} ${found === 1 ? 'resultado' : 'resultados'} para ${what}.`;
      // Leva a pesquisa ao topo, para os resultados ficarem à vista no telemóvel.
      if (q) search.scrollIntoView({ block: 'start', behavior: 'instant' });
    });
    input.addEventListener('keydown', e => { if (e.key === 'Enter') input.blur(); }); // fecha o teclado do telemóvel

    const index = $('.carta-index .wrap');
    if (index && 'IntersectionObserver' in window) {
      const inView = new Set();
      const io = new IntersectionObserver(entries => {
        entries.forEach(e => { e.isIntersecting ? inView.add(e.target.id) : inView.delete(e.target.id); });
        // Em duas colunas há duas secções à mesma altura: vale a escolhida no índice, senão a primeira.
        const id = inView.has(location.hash.slice(1)) ? location.hash.slice(1) : sections.find(s => inView.has(s.id))?.id;
        const a = links.get(id); if (!a) return;
        links.forEach(l => l.removeAttribute('aria-current'));
        a.setAttribute('aria-current', 'location');
        index.scrollTo({ left: a.offsetLeft - index.clientWidth / 2 + a.offsetWidth / 2, behavior: 'smooth' });
      }, { rootMargin: '-35% 0px -60% 0px' });
      sections.forEach(s => io.observe(s));
    }
  }

  /* 4. Telemóvel: o menu «Mais» fecha com Escape ou ao tocar fora */
  const more = $('.pwa-more');
  if (more) {
    addEventListener('keydown', e => { if (e.key === 'Escape' && more.open) { more.open = false; $('summary', more).focus(); } });
    addEventListener('click', e => { if (!more.contains(e.target)) more.open = false; });
  }
})();

/* 5. Encomenda online: botões de quantidade e total. Sem JavaScript, os campos numéricos funcionam na mesma. */
(() => {
  'use strict';
  const form = document.querySelector('[data-order-form]');
  if (!form) return;
  const inputs = [...form.querySelectorAll('input[data-price]')], total = form.querySelector('[data-order-total]');
  const qty = i => Math.min(20, Math.max(0, parseInt(i.value, 10) || 0));
  const paint = () => {
    const cents = inputs.reduce((sum, i) => sum + qty(i) * +i.dataset.price, 0);
    total.hidden = cents === 0;
    total.querySelector('strong').textContent = (cents / 100).toLocaleString('pt-PT', { minimumFractionDigits: 2 }) + ' €';
  };
  inputs.forEach(input => {
    [[-1, '−', 'Menos'], [1, '+', 'Mais']].forEach(([d, sign, word]) => {
      const b = document.createElement('button');
      b.type = 'button'; b.textContent = sign; b.setAttribute('aria-label', `${word} ${input.dataset.name}`);
      b.addEventListener('click', () => { input.value = qty(input) + d; input.value = qty(input); paint(); });
      d < 0 ? input.before(b) : input.after(b);
    });
    input.addEventListener('input', paint);
  });
  form.addEventListener('submit', () => { form.querySelector('.order-send').disabled = true; });
  addEventListener('pageshow', () => { form.querySelector('.order-send').disabled = false; });
  paint();
})();
