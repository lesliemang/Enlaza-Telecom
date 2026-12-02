/* ENLAZA Telecom | Portal PICE - monitoreo en vivo (sin librerías externas) */
(function () {
  'use strict';

  // Reloj de la barra superior
  const reloj = document.getElementById('reloj');
  if (reloj) {
    setInterval(() => {
      reloj.textContent = new Date().toLocaleString('es-EC', { dateStyle: 'short', timeStyle: 'medium' });
    }, 1000);
  }

  // Confirmación de eliminaciones
  document.querySelectorAll('form[data-confirmar]').forEach((f) => {
    f.addEventListener('submit', (ev) => {
      if (!confirm(f.dataset.confirmar)) ev.preventDefault();
    });
  });

  const contenedor = document.querySelector('[data-monitor]');
  if (!contenedor) return;

  const quiereCentrales = !!document.querySelector('[data-lista="centrales"]');
  const url = contenedor.dataset.monitor + (quiereCentrales ? '?centrales=1' : '');
  const historial = { cpu: [], ram: [] };
  const MAX = 60; // 60 muestras x 3 s = 3 min
  let redPrevia = null;

  const fmtBytes = (b) => {
    const u = ['B', 'KB', 'MB', 'GB', 'TB'];
    let i = 0;
    while (b >= 1024 && i < 4) { b /= 1024; i++; }
    return b.toFixed(1) + ' ' + u[i];
  };
  const set = (clave, texto) => document.querySelectorAll(`[data-m="${clave}"]`).forEach((el) => { el.textContent = texto; });
  const barra = (clave, pct) => document.querySelectorAll(`[data-b="${clave}"]`).forEach((el) => {
    el.style.width = Math.min(100, pct) + '%';
    el.className = pct >= 85 ? 'alto' : pct >= 60 ? 'medio' : '';
  });

  function pintarLista(nombre, items) {
    const ul = document.querySelector(`[data-lista="${nombre}"]`);
    if (!ul) return;
    ul.innerHTML = '';
    items.forEach((it) => {
      const li = document.createElement('li');
      const ok = it.ok;
      li.className = ok ? 'ok' : (it.desconocido ? 'gris' : 'error');
      const nom = document.createElement('span');
      nom.textContent = it.nombre;
      const est = document.createElement('b');
      est.textContent = it.estado;
      li.append(nom, est);
      if (it.detalle) {
        const sm = document.createElement('small');
        sm.textContent = it.detalle;
        li.append(sm);
      }
      ul.append(li);
    });
  }

  function graficar() {
    const cv = document.getElementById('grafico');
    if (!cv) return;
    const dpr = window.devicePixelRatio || 1;
    if (!cv.dataset.h) cv.dataset.h = cv.getAttribute('height') || '200';
    const h = +cv.dataset.h;
    cv.style.height = h + 'px';
    const w = cv.clientWidth;
    cv.width = w * dpr; cv.height = h * dpr;
    const c = cv.getContext('2d');
    c.scale(dpr, dpr);
    c.clearRect(0, 0, w, h);
    // rejilla
    c.strokeStyle = '#e3e8ef'; c.fillStyle = '#7a8799'; c.font = '11px system-ui'; c.lineWidth = 1;
    [0, 25, 50, 75, 100].forEach((v) => {
      const y = h - 18 - (h - 28) * v / 100;
      c.beginPath(); c.moveTo(32, y); c.lineTo(w, y); c.stroke();
      c.fillText(v + '%', 0, y + 4);
    });
    const linea = (datos, color) => {
      if (datos.length < 2) return;
      c.strokeStyle = color; c.lineWidth = 2.2; c.beginPath();
      datos.forEach((v, i) => {
        const x = 32 + (w - 34) * i / (MAX - 1);
        const y = h - 18 - (h - 28) * v / 100;
        i ? c.lineTo(x, y) : c.moveTo(x, y);
      });
      c.stroke();
    };
    linea(historial.ram, '#12B5A6');
    linea(historial.cpu, '#F5A524');
  }

  async function actualizar() {
    try {
      const r = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
      if (r.status === 401) { location.href = '/portal/index.php?expirada=1'; return; }
      const d = await r.json();

      set('cpu', d.cpu.toFixed(1) + ' %'); barra('cpu', d.cpu);
      set('ram', d.memoria.pct.toFixed(1) + ' %'); barra('ram', d.memoria.pct);
      set('ram_detalle', fmtBytes(d.memoria.usada) + ' de ' + fmtBytes(d.memoria.total));
      set('disco', d.disco.pct.toFixed(1) + ' %'); barra('disco', d.disco.pct);
      set('disco_detalle', fmtBytes(d.disco.usado) + ' de ' + fmtBytes(d.disco.total));
      set('uptime', d.uptime.texto);
      set('carga', `${d.carga.l1} / ${d.carga.l5} / ${d.carga.l15}`);
      set('procesos', d.carga.procesos + ' procesos');
      set('servicios_resumen', `${d.resumen.operativos} de ${d.resumen.total}`);
      set('iface', d.red.iface);

      const ahora = Date.now();
      if (redPrevia) {
        const seg = (ahora - redPrevia.t) / 1000;
        const rx = Math.max(0, (d.red.rx - redPrevia.rx) / seg);
        const tx = Math.max(0, (d.red.tx - redPrevia.tx) / seg);
        set('red', `${fmtBytes(rx)}/s ↓  ${fmtBytes(tx)}/s ↑`);
      }
      redPrevia = { t: ahora, rx: d.red.rx, tx: d.red.tx };

      pintarLista('servicios', d.servicios.map((s) => ({
        nombre: s.nombre + (s.critico ? '' : ' (no crítico)'),
        estado: s.estado,
        ok: s.estado === 'Operativo',
        desconocido: s.estado === 'Desconocido',
        detalle: s.fuente ? 'fuente: ' + s.fuente : '',
      })));

      if (d.centrales) {
        pintarLista('centrales', Object.entries(d.centrales).map(([id, c]) => ({
          nombre: `${c.nombre} (${c.ip})`,
          estado: c.en_linea ? 'En línea' : 'Sin respuesta',
          ok: c.en_linea,
          detalle: 'extensiones ' + c.rango,
        })));
      }

      historial.cpu.push(d.cpu); historial.ram.push(d.memoria.pct);
      if (historial.cpu.length > MAX) { historial.cpu.shift(); historial.ram.shift(); }
      graficar();
    } catch (err) {
      set('servicios_resumen', 'sin conexión');
    }
  }

  actualizar();
  setInterval(actualizar, 3000);
  window.addEventListener('resize', graficar);
})();
