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
    const input = $('input', search), empty = $('[data-search-empty]', search);
    const sections = $$('.carta .carta-section');
    const links = new Map($$('.carta-index a').map(a => [a.hash.slice(1), a]));
    sections.forEach(s => $$('.carta-item', s).forEach(li => { li.dataset.text = fold(li.textContent); }));
    input.addEventListener('input', () => {
      const q = fold(input.value); let found = 0;
      sections.forEach(s => {
        let n = 0;
        $$('.carta-item', s).forEach(li => { const hit = !q || li.dataset.text.includes(q); li.hidden = !hit; n += hit; });
        s.hidden = n === 0; found += n;
        const a = links.get(s.id); if (a) a.hidden = n === 0;
      });
      empty.hidden = found > 0;
      $('span', empty).textContent = input.value.trim();
    });
    search.hidden = false;

    const index = $('.carta-index .wrap');
    if (index && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
          if (!e.isIntersecting) return;
          links.forEach(a => a.removeAttribute('aria-current'));
          const a = links.get(e.target.id); if (!a) return;
          a.setAttribute('aria-current', 'location');
          index.scrollTo({ left: a.offsetLeft - index.clientWidth / 2 + a.offsetWidth / 2, behavior: 'smooth' });
        });
      }, { rootMargin: '-35% 0px -60% 0px' });
      sections.forEach(s => io.observe(s));
    }
  }

  /* 4. Take away: simulador de encomenda (estimativa; o preço final é o da balança) */
  const bar = $('[data-encomenda]');
  if (bar) {
    const order = new Map();
    $('[data-order-hint]')?.removeAttribute('hidden');
    const total = $('[data-order-total]', bar), count = $('[data-order-count]', bar), copy = $('[data-order-copy]', bar);
    const qtyLabel = (q, unit) => unit === 'kg' ? q.toLocaleString('pt-PT') + ' kg' : String(q);
    const render = () => {
      let cents = 0, n = 0;
      order.forEach(o => { if (o.q > 0) { cents += Math.round(o.price * o.q); n++; } });
      total.textContent = euro(cents);
      count.textContent = n === 1 ? '1 artigo' : `${n} artigos`;
      bar.hidden = n === 0; document.body.classList.toggle('has-order-bar', n > 0);
    };
    $$('[data-takeaway] .carta-item[data-price]').forEach((li, i) => {
      const o = { name: li.dataset.name, price: +li.dataset.price, unit: li.dataset.unit || '', q: 0 };
      const step = o.unit === 'kg' ? 0.5 : 1;
      order.set(i, o);
      const box = document.createElement('div');
      box.className = 'qty';
      box.innerHTML = `<button type="button" data-d="-1"></button><output aria-live="polite">0</output><button type="button" data-d="1"></button>`;
      const [minus, out, plus] = box.children;
      minus.textContent = '−'; plus.textContent = '+';
      minus.setAttribute('aria-label', `Menos ${o.name}`); plus.setAttribute('aria-label', `Mais ${o.name}`);
      const set = q => {
        o.q = Math.max(0, Math.round(q * 2) / 2);
        out.textContent = qtyLabel(o.q, o.unit); minus.disabled = o.q === 0; li.classList.toggle('is-picked', o.q > 0); render();
      };
      box.addEventListener('click', e => { const d = e.target.closest('button')?.dataset.d; if (d) set(o.q + step * d); });
      li.append(box); set(0);
    });
    copy.addEventListener('click', async () => {
      const lines = [...order.values()].filter(o => o.q > 0).map(o => `- ${qtyLabel(o.q, o.unit)} ${o.name}`);
      const msg = `Olá! Queria encomendar para levar:\n${lines.join('\n')}`;
      try { await navigator.clipboard.writeText(msg); copy.textContent = 'Copiado!'; }
      catch { copy.textContent = 'Não foi possível copiar'; }
      setTimeout(() => { copy.textContent = 'Copiar pedido'; }, 2000);
    });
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
