/* Encomendas no backoffice: aviso em todas as páginas e alarme sonoro na página das encomendas.
   O site só aceita encomendas enquanto uma página com alertas ligados enviar presença (OrderAvailability). */
(() => {
  'use strict';
  const cfg = document.currentScript.dataset;
  const $ = s => document.querySelector(s);
  const queue = $('#order-queue'), panel = $('[data-order-listen]'), banner = $('#order-banner');
  const title = document.title;
  let audio = null, listening = false, pending = 0, failures = 0, wakeLock = null;

  const beep = (hz, at) => {
    const osc = audio.createOscillator(), gain = audio.createGain(), t = audio.currentTime + at;
    osc.frequency.value = hz; osc.connect(gain); gain.connect(audio.destination);
    gain.gain.setValueAtTime(.0001, t); gain.gain.exponentialRampToValueAtTime(.6, t + .02); gain.gain.exponentialRampToValueAtTime(.0001, t + .28);
    osc.start(t); osc.stop(t + .3);
  };
  const audible = () => listening && audio?.state === 'running';
  const alarm = () => { if (audible()) [880, 1175, 880, 1175].forEach((hz, i) => beep(hz, i * .32)); navigator.vibrate?.([300, 150, 300]); };

  const paint = () => {
    document.title = pending ? `(${pending}) Nova encomenda` : title;
    if (banner) {
      banner.hidden = !pending || !!queue;
      banner.textContent = pending === 1 ? 'Nova encomenda à espera de resposta. Abrir' : `${pending} encomendas à espera de resposta. Abrir`;
    }
    if (!panel) return;
    const lost = failures > 1, on = audible();
    panel.classList.toggle('on', on && !lost); panel.classList.toggle('lost', lost);
    panel.querySelector('[data-listen-title]').textContent = lost ? 'Sem ligação ao servidor' : on ? 'Alertas ligados' : 'Alertas desligados neste dispositivo';
    panel.querySelector('[data-listen-text]').textContent = lost ? 'As encomendas novas não chegam a este ecrã. Verifique a Internet ou volte a entrar.'
      : on ? 'Mantenha esta página aberta, com o som alto e o ecrã ligado. Se a fechar, o site deixa de aceitar encomendas.'
      : 'O site só aceita encomendas enquanto um dispositivo do restaurante tiver os alertas ligados, com esta página aberta e o som ativo.';
    panel.querySelector('[data-listen-toggle]').textContent = on ? 'Desligar alertas' : 'Ligar alertas';
  };

  const swap = html => {
    const open = [...queue.querySelectorAll('details[open]')].map(d => [d.closest('article')?.id, d.className]);
    queue.innerHTML = html;
    open.forEach(([id, cls]) => { const d = id ? document.querySelector(`#${id} details.${cls}`) : null; if (d) d.open = true; });
  };
  const refresh = async signature => {
    if (!queue || queue.dataset.signature === signature) return;
    if (queue.contains(document.activeElement) && document.activeElement.matches('input')) return; // não apagar o que está a ser escrito
    const r = await fetch(queue.dataset.queue, { headers: { Accept: 'text/html' }, redirect: 'error' });
    if (!r.ok) throw Error(r.status);
    swap(await r.text()); queue.dataset.signature = signature;
  };

  const poll = async () => {
    try {
      const r = audible()
        ? await fetch(panel.dataset.presence, { method: 'POST', headers: { 'X-CSRF-TOKEN': cfg.token, Accept: 'application/json' } })
        : await fetch(cfg.poll, { headers: { Accept: 'application/json' } });
      if (!r.ok) throw Error(r.status);
      const s = await r.json();
      failures = 0; pending = s.pending;
      await refresh(s.signature);
    } catch { failures++; }
    paint();
    if (pending) alarm(); else if (failures > 1 && audible()) beep(330, 0);
  };

  const keepAwake = async () => { try { wakeLock = await navigator.wakeLock?.request('screen'); } catch { wakeLock = null; } };
  panel?.querySelector('[data-listen-toggle]').addEventListener('click', async () => {
    if (audible()) { listening = false; await audio.suspend(); await wakeLock?.release?.(); }
    else { audio ??= new AudioContext(); await audio.resume(); listening = true; audio.onstatechange = paint; beep(880, 0); keepAwake(); }
    paint(); poll();
  });
  document.addEventListener('visibilitychange', () => { if (!document.hidden) { if (listening) { audio.resume(); keepAwake(); } poll(); } });

  // As ações são enviadas sem sair da página, para o som não se desligar. Sem JavaScript, os formulários funcionam na mesma.
  queue?.addEventListener('submit', async e => {
    e.preventDefault();
    const form = e.target, data = new FormData(form, e.submitter), buttons = [...form.querySelectorAll('button')];
    buttons.forEach(b => { b.disabled = true; });
    try {
      const r = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'text/html' } });
      const doc = new DOMParser().parseFromString(await r.text(), 'text/html'), next = doc.querySelector('#order-queue');
      if (!r.ok || !next) throw Error(r.status);
      queue.innerHTML = next.innerHTML; queue.dataset.signature = next.dataset.signature;
      $('#order-messages').innerHTML = doc.querySelector('#order-messages').innerHTML;
      poll();
    } catch {
      buttons.forEach(b => { b.disabled = false; });
      $('#order-messages').innerHTML = '<div class="alert error" role="alert">Não foi possível guardar. Verifique a ligação e tente outra vez.</div>';
    }
  });

  setInterval(poll, queue ? 8000 : 20000);
  poll();
})();
