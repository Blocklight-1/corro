// Corro: mensajes privados. Lo usan el juego (Sala > Mi cuenta) y «Mis partidas».
// Llaves ECDH P-256 por cuenta; la privada viaja cifrada con una llave sacada de la clave del chat (PBKDF2), así que el
// servidor guarda la cuenta de cada uno sin poder leer nada. Cada mensaje es iv (12 bytes) + AES-GCM, en base64.
const TX = {
  es: {
    pvT: 'Mensajes privados', pvNota: 'Se cifran en tu navegador con tu clave del chat: ni el servidor ni el Dev pueden leerlos.',
    pvCrear: 'Crea tu clave del chat (mínimo 8 caracteres). No es tu contraseña y nunca sale del navegador. Si la olvidas, pierdes los mensajes.',
    pvClave: 'Clave del chat', pvClave2: 'Repite la clave', pvBtnCrear: 'Crear clave', pvAbrir: 'Escribe tu clave del chat para leer tus mensajes.', pvBtnAbrir: 'Abrir',
    pvRecordar: 'Recordar en este navegador', pvOlvido: 'He olvidado la clave', pvOlvidoConf: 'Se crearán llaves nuevas y no podrás leer los mensajes anteriores. ¿Seguir?',
    pvMal: 'La clave no es correcta.', pvCorta: 'La clave debe tener al menos 8 caracteres.', pvDistintas: 'Las dos claves no coinciden.', pvNueva: 'Escribir a', pvSinClave: 'sin chat privado',
    pvVacio: 'Aún no tienes conversaciones.', pvElige: 'Elige una conversación o escribe a alguien.', pvQuiere: 'quiere escribirte', pvEspera: 'esperando respuesta', pvRechazada: 'rechazada',
    pvAceptar: 'Aceptar', pvRechazar: 'Rechazar', pvEsperaNota: 'Le has enviado una solicitud. Podrás seguir escribiendo cuando la acepte.', pvRechNota: 'Ha rechazado tu solicitud.',
    pvSolNota: 'No sois amigos: tu primer mensaje le llega como solicitud.', pvIlegible: 'No se puede leer: una de las dos cuentas cambió de llaves.', pvPh: 'Escribe un mensaje',
    pvErrSinClave: 'Esa persona aún no ha creado su clave del chat.', pvOlvidar: 'Cerrar en este navegador', ntPv: a => `Mensaje privado de ${a}`, enviar: 'Enviar',
    err: 'No se ha podido hacer. Prueba otra vez.', ver: 'Mostrar clave', ocultar: 'Ocultar clave',
  },
  en: {
    pvT: 'Private messages', pvNota: 'They are encrypted in your browser with your chat key: neither the server nor the Dev can read them.',
    pvCrear: 'Create your chat key (at least 8 characters). It is not your password and never leaves the browser. If you forget it, you lose your messages.',
    pvClave: 'Chat key', pvClave2: 'Repeat the key', pvBtnCrear: 'Create key', pvAbrir: 'Enter your chat key to read your messages.', pvBtnAbrir: 'Open',
    pvRecordar: 'Remember on this browser', pvOlvido: 'I forgot my key', pvOlvidoConf: 'New keys will be created and you won’t be able to read earlier messages. Continue?',
    pvMal: 'The key is not correct.', pvCorta: 'The key must be at least 8 characters.', pvDistintas: 'The keys don’t match.', pvNueva: 'Write to', pvSinClave: 'no private chat',
    pvVacio: 'No conversations yet.', pvElige: 'Pick a conversation or write to someone.', pvQuiere: 'wants to write to you', pvEspera: 'waiting for an answer', pvRechazada: 'declined',
    pvAceptar: 'Accept', pvRechazar: 'Decline', pvEsperaNota: 'You sent a request. You can keep writing once they accept it.', pvRechNota: 'They declined your request.',
    pvSolNota: 'You are not friends: your first message reaches them as a request.', pvIlegible: 'Can’t be read: one of the two accounts changed its keys.', pvPh: 'Write a message',
    pvErrSinClave: 'That person hasn’t created their chat key yet.', pvOlvidar: 'Lock on this browser', ntPv: a => `Private message from ${a}`, enviar: 'Send',
    err: 'That couldn’t be done. Try again.', ver: 'Show key', ocultar: 'Hide key',
  },
};
// papel claro, igual en la Sala del juego y en «Mis partidas»
const CSS = `
.pvBox{background:#E9E6DA;color:#0A1A15;border-radius:6px;padding:14px 16px;font:14px/1.45 "Barlow","Segoe UI",sans-serif}
.pvBox h4{font:700 19px/1.1 "Barlow Condensed",sans-serif;margin:0 0 4px}.pvBox .mu2{color:#5E7168;font-size:12px;margin:4px 0}
.pvBox .fila2{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:8px}
.pvBox input:not([type=checkbox]),.pvBox select{flex:1;min-width:120px;width:auto;margin:0;background:#fff;color:#0A1A15;border:1px solid #B9B5A6;border-radius:3px;padding:6px 10px;font:500 14px "Barlow",sans-serif}
.pvBox input:focus,.pvBox select:focus{outline:2px solid #8A6A1E;outline-offset:1px}
.pvBox button{width:auto;margin:0;border-radius:3px;padding:6px 12px;font:600 14px "Barlow",sans-serif;cursor:pointer;transition:transform .12s ease,background-color .15s}
.pvBox button:active{transform:scale(.95)}.pvBox .prim{background:#10261F;color:#E9E6DA;border:1px solid #10261F}
.pvBox .txt{background:transparent;color:#3E5249;border:1px solid transparent}.pvBox .txt:hover{border-color:#B9B5A6}
.pvBox .chk2{display:flex;align-items:center;gap:4px;font-size:13px;margin:0;font-weight:400}.pvBox input[type=checkbox]{width:auto;padding:0;margin:0}.pvBox .chk2 input{accent-color:#10261F}
.pvBox .ojo{position:relative;display:flex;flex:1;min-width:150px}.pvBox .ojo input{padding-right:40px}
.pvBox .ojoBtn{position:absolute;right:2px;top:2px;bottom:2px;width:36px;padding:0;background:transparent;border:0;color:#5E7168;display:grid;place-items:center}
.pvBox .ojoBtn[aria-pressed="false"] .tacha{display:none}
/* con una conversación, la caja tiene un alto fijo y solo se desplazan la lista y los mensajes: el campo para escribir siempre se ve */
.pvBox:has(.pvMain){display:flex;flex-direction:column;height:min(640px,calc(100vh - 320px));min-height:360px}.pvBox>*{flex:none}
.pvBox>.pvMain{flex:1}.pvMain{display:grid;grid-template-columns:minmax(150px,28%) minmax(0,1fr);grid-template-rows:minmax(0,1fr);min-height:0;border:1px solid #CFCABA;border-radius:4px;overflow:hidden;margin-top:8px;background:#F3F0E5}
.pvList{border-right:1px solid #CFCABA;overflow:auto;background:#E2DECF}
.pvBox .pvItem{display:block;width:100%;text-align:left;border:0;border-bottom:1px solid #CFCABA;border-radius:0;background:transparent;color:#0A1A15;padding:8px 10px;font-weight:500}
.pvBox .pvItem.on{background:#F3F0E5}.pvBox .pvItem small{display:block;color:#5E7168;font-size:12px;font-weight:400}
.pvItem .n{float:right;min-width:18px;padding:0 5px;border-radius:9px;background:#C8A24A;color:#0A1A15;font:600 12px/18px "Barlow Condensed",sans-serif;text-align:center}
.pvChat{display:flex;flex-direction:column;min-width:0;min-height:0}.pvHead{padding:8px 10px;border-bottom:1px solid #CFCABA;font:600 17px "Barlow Condensed",sans-serif}
.pvMsgs{flex:1;min-height:0;overflow:auto;padding:10px;display:flex;flex-direction:column;gap:6px}
.pvB{max-width:80%;padding:6px 10px 4px;border-radius:8px;background:#fff;border:1px solid #E0DCCE;overflow-wrap:anywhere;align-self:flex-start;white-space:pre-wrap}
.pvB.yo{align-self:flex-end;background:#EADFB8;border-color:#D8C68C}.pvB time{display:block;font-size:11px;color:#5E7168;text-align:right;margin-top:2px}
.pvChat form{margin:0;padding:8px;border-top:1px solid #CFCABA}.pvSol{padding:8px 10px;font-size:13px;border-bottom:1px solid #CFCABA;background:#F6EFD6}
.pvBox .dn{color:#B0452C}.pvBox .up{color:#2B7A4B}
@media (max-width:760px){.pvMain{grid-template-columns:1fr;grid-template-rows:auto minmax(0,1fr)}.pvList{max-height:110px;border-right:0;border-bottom:1px solid #CFCABA}.pvBox button,.pvBox input{min-height:42px}}
@media (prefers-reduced-motion:reduce){.pvBox button{transition:none}.pvBox button:active{transform:none}}`;

const b64 = u => btoa(String.fromCharCode(...new Uint8Array(u))), unb64 = x => Uint8Array.from(atob(x), c => c.charCodeAt(0));
const SUB = crypto.subtle, TE = new TextEncoder(), TD = new TextDecoder();
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
const kek = async (pass, sal) => SUB.deriveKey({ name: 'PBKDF2', salt: sal, iterations: 250000, hash: 'SHA-256' },
  await SUB.importKey('raw', TE.encode(pass), 'PBKDF2', false, ['deriveKey']), { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']);
const impPriv = pk => SUB.importKey('pkcs8', pk, { name: 'ECDH', namedCurve: 'P-256' }, false, ['deriveKey']);
// la llave abierta puede quedarse en este navegador (IndexedDB, sin poder exportarla)
function idb(modo, fn) {
  return new Promise((ok, ko) => {
    const r = indexedDB.open('corro', 1); r.onupgradeneeded = () => r.result.createObjectStore('k');
    r.onerror = () => ko(r.error);
    r.onsuccess = () => { const tx = r.result.transaction('k', modo), q = fn(tx.objectStore('k')); tx.oncomplete = () => ok(q.result); tx.onerror = () => ko(tx.error); };
  });
}

/** env: el() contenedor, me() mi id, lang() 'es'|'en', get(q), post(a,o), say(clase,texto), notify(texto,tag), amigos() ids, nombre(id), cambio() al leer */
export function crearPrivado(env) {
  if (!document.getElementById('pvCss')) { const st = document.createElement('style'); st.id = 'pvCss'; st.textContent = CSS; document.head.append(st); }
  const t = (k, a) => { const v = (TX[env.lang()] || TX.es)[k]; return typeof v === 'function' ? v(a) : v; };
  const PV = { mia: undefined, priv: null, gente: [], conv: {}, con: null, msgs: {}, keys: {} };
  const $ = id => document.getElementById(id);
  const ojo = (id, ph, ac) => `<span class="ojo"><input id="${id}" type="password" minlength="8" autocomplete="${ac}" aria-label="${esc(ph)}" placeholder="${esc(ph)}">` +
    `<button type="button" class="ojoBtn" aria-pressed="false" aria-label="${esc(t('ver'))}"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">` +
    `<path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/>` +
    `<path class="tacha" d="M4 4l16 16" stroke="currentColor" stroke-width="1.8"/></svg></button></span>`;
  const when = s => new Date(s * 1000).toLocaleString(env.lang() === 'en' ? 'en-GB' : 'es-ES', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
  const say = (c, k) => env.say(c, k ? t(k) : '');
  const read = o => { try { return +localStorage.getItem('corro.pv.' + env.me() + '.' + o) || 0; } catch (_) { return 0; } };
  const seen = (o, n) => { try { localStorage.setItem('corro.pv.' + env.me() + '.' + o, n); } catch (_) {} };
  const name = o => PV.gente.find(g => g.id === o)?.n || env.nombre(o) || '?';
  const unread = () => Object.entries(PV.conv).reduce((n, [o, c]) => n + Math.max(0, c.u - read(o)), 0);

  async function convKey(o) {
    if (PV.keys[o]) return PV.keys[o]; const g = PV.gente.find(x => x.id === o); if (!g?.pub) return null;
    const pub = await SUB.importKey('raw', unb64(g.pub), { name: 'ECDH', namedCurve: 'P-256' }, false, []);
    return PV.keys[o] = await SUB.deriveKey({ name: 'ECDH', public: pub }, PV.priv, { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']);
  }
  async function dec(o, m) { try { const b = unb64(m.c); return TD.decode(await SUB.decrypt({ name: 'AES-GCM', iv: b.slice(0, 12) }, await convKey(o), b.slice(12))); } catch (_) { return null; } }
  async function load() {
    const [k, g] = await Promise.all([env.get('pclave'), env.get('pconv')]); PV.mia = k.mia; PV.gente = g.gente; PV.conv = g.conv;
    if (PV.mia && !PV.priv) try { const x = await idb('readonly', st => st.get(env.me())); if (x && x.pub === PV.mia.pub) PV.priv = x.k; } catch (_) {}
  }
  // llaves nuevas: la privada se cifra aquí con la clave del chat antes de enviarla
  async function nuevas(pass) {
    try {
      const par = await SUB.generateKey({ name: 'ECDH', namedCurve: 'P-256' }, true, ['deriveKey']), sal = crypto.getRandomValues(new Uint8Array(16)), iv = crypto.getRandomValues(new Uint8Array(12));
      const pk = await SUB.exportKey('pkcs8', par.privateKey),
        o = { pub: b64(await SUB.exportKey('raw', par.publicKey)), priv: b64(await SUB.encrypt({ name: 'AES-GCM', iv }, await kek(pass, sal), pk)), sal: b64(sal), iv: b64(iv) };
      const r = await env.post('pclave', o); if (!r.ok) return say('dn', 'err');
      PV.mia = o; PV.priv = await impPriv(pk); PV.keys = {}; PV.msgs = {};
      await idb('readwrite', st => st.put({ k: PV.priv, pub: o.pub }, env.me())).catch(() => {});
      say(); render(true);
    } catch (_) { say('dn', 'err'); }
  }
  // el ojo de los campos de clave
  document.addEventListener('click', e => {
    const b = e.target.closest('.pvBox .ojoBtn'); if (!b) return; const i = b.previousElementSibling, v = i.type === 'password';
    i.type = v ? 'text' : 'password'; b.setAttribute('aria-pressed', v); b.ariaLabel = t(v ? 'ocultar' : 'ver');
  }, true);

  async function render(soloDatos) {
    const el = env.el(); if (!el) return; el.classList.add('pvBox');
    try { if (PV.mia === undefined || soloDatos) await load(); } catch (_) { el.innerHTML = `<p class="dn">${t('err')}</p>`; return; }
    if (!env.el()) return;
    let h = `<h4>${t('pvT')}</h4><p class="mu2">${t('pvNota')}</p>`;
    if (!PV.mia) {
      el.innerHTML = h + `<p class="mu2">${t('pvCrear')}</p><form id="pvF" class="fila2">${ojo('pvA', t('pvClave'), 'new-password')}${ojo('pvB', t('pvClave2'), 'new-password')}<button class="prim">${t('pvBtnCrear')}</button></form>`;
      $('pvF').onsubmit = async e => { e.preventDefault(); const a = $('pvA').value;
        if (a.length < 8) return say('dn', 'pvCorta'); if (a !== $('pvB').value) return say('dn', 'pvDistintas'); await nuevas(a); };
      return;
    }
    if (!PV.priv) {
      el.innerHTML = h + `<p class="mu2">${t('pvAbrir')}</p><form id="pvF" class="fila2">${ojo('pvA', t('pvClave'), 'current-password')}<button class="prim">${t('pvBtnAbrir')}</button>` +
        `<label class="chk2"><input type="checkbox" id="pvR" checked> ${t('pvRecordar')}</label></form><p><button class="txt" id="pvOlv">${t('pvOlvido')}</button></p>`;
      $('pvF').onsubmit = async e => { e.preventDefault();
        try { const k = await kek($('pvA').value, unb64(PV.mia.sal)), pk = await SUB.decrypt({ name: 'AES-GCM', iv: unb64(PV.mia.iv) }, k, unb64(PV.mia.priv));
          PV.priv = await impPriv(pk); if ($('pvR').checked) await idb('readwrite', st => st.put({ k: PV.priv, pub: PV.mia.pub }, env.me())).catch(() => {}); say(); render(); }
        catch (_) { say('dn', 'pvMal'); } };
      $('pvOlv').onclick = () => { if (confirm(t('pvOlvidoConf'))) { PV.mia = null; render(); } };
      return;
    }
    const L = Object.entries(PV.conv).sort((a, b) => b[1].t - a[1].t), con = PV.con, c = PV.conv[con], me = env.me();
    if (c && !document.hidden) seen(con, c.u);                      // la conversación abierta queda leída
    const est = x => x.st === 'pend' ? (x.i === me ? t('pvEspera') : t('pvQuiere')) : x.st === 'no' ? t('pvRechazada') : '';
    h += `<div class="fila2"><select id="pvNew" aria-label="${esc(t('pvNueva'))}"><option value="">${t('pvNueva')}…</option>` +
      PV.gente.filter(g => !PV.conv[g.id]).map(g => `<option value="${esc(g.id)}"${g.pub ? '' : ' disabled'}>${esc(g.n)}${g.pub ? '' : ' (' + t('pvSinClave') + ')'}</option>`).join('') +
      `</select><button class="txt" id="pvLock">${t('pvOlvidar')}</button></div>` +
      `<div class="pvMain"><div class="pvList">${L.length ? L.map(([o, x]) => { const u = Math.max(0, x.u - read(o));
        return `<button class="pvItem${o === con ? ' on' : ''}" data-pv="${esc(o)}">${u ? `<span class="n">${u}</span>` : ''}${esc(name(o))}${est(x) ? `<small>${est(x)}</small>` : ''}</button>`; }).join('') : `<p class="mu2" style="padding:8px">${t('pvVacio')}</p>`}</div>` +
      `<div class="pvChat">`;
    if (!con) h += `<div class="pvMsgs"><p class="mu2">${t('pvElige')}</p></div>`;
    else {
      const M = PV.msgs[con] ||= [], desde = M.length ? M[M.length - 1].id : 0;
      if (c && c.u > desde) try { for (const m of await env.get(`pmsgs&con=${encodeURIComponent(con)}&desde=${desde}`)) { const x = await dec(con, m); if (!M.some(y => y.id === m.id)) M.push({ ...m, x }); } } catch (_) {}
      if (!env.el()) return;
      const fin = c?.st === 'pend' && c.i === me ? 'pvEsperaNota' : c?.st === 'no' && c.por !== me ? 'pvRechNota' : '';
      h += `<div class="pvHead">${esc(name(con))}</div>` +
        (c?.st === 'pend' && c.i !== me ? `<div class="pvSol">${t('pvQuiere')}. <button class="txt" data-ps="aceptar">${t('pvAceptar')}</button><button class="txt" data-ps="rechazar">${t('pvRechazar')}</button></div>` : '') +
        `<div class="pvMsgs" id="pvMsgs">${M.map(m => `<div class="pvB${m.de === me ? ' yo' : ''}">${m.x === null ? `<i>${t('pvIlegible')}</i>` : esc(m.x)}<time>${when(m.t)}</time></div>`).join('')}` +
        (!c && !env.amigos().includes(con) ? `<p class="mu2">${t('pvSolNota')}</p>` : '') + `</div>` +
        (fin ? `<p class="mu2" style="padding:8px">${t(fin)}</p>` : `<form id="pvSend" class="fila2"><input id="pvTxt" maxlength="1000" autocomplete="off" aria-label="${esc(t('pvPh'))}" placeholder="${esc(t('pvPh'))}"><button class="prim">${t('enviar')}</button></form>`);
    }
    // al repintar se conserva lo que estás escribiendo, el cursor y, si has subido a leer, el punto por el que ibas
    const v = $('pvTxt'), foco = document.activeElement === v, txt = v?.value || '', cur = [v?.selectionStart, v?.selectionEnd], a = $('pvMsgs'),
      sube = a && PV.pint === con && a.scrollTop + a.clientHeight < a.scrollHeight - 8 ? a.scrollTop : 1e9;
    el.innerHTML = h + `</div></div>`; PV.pint = con; env.cambio();
    if ($('pvMsgs')) $('pvMsgs').scrollTop = sube;
    if ($('pvTxt')) { $('pvTxt').value = txt; if (foco) { $('pvTxt').focus(); $('pvTxt').setSelectionRange(...cur); } }
    el.querySelectorAll('[data-pv]').forEach(b => b.onclick = () => { PV.con = b.dataset.pv; render(); });
    $('pvNew').onchange = e => { if (e.target.value) { PV.con = e.target.value; render(); } };
    $('pvLock').onclick = async () => { PV.priv = null; PV.keys = {}; PV.msgs = {}; await idb('readwrite', st => st.delete(me)).catch(() => {}); render(); };
    el.querySelectorAll('[data-ps]').forEach(b => b.onclick = async () => { const r = await env.post('psol', { a: con, op: b.dataset.ps }); r.ok ? render(true) : say('dn', 'err'); });
    if ($('pvSend')) $('pvSend').onsubmit = async e => { e.preventDefault(); const x = $('pvTxt').value.trim(); if (!x) return;
      try { const k = await convKey(con); if (!k) return say('dn', 'pvErrSinClave');
        const iv = crypto.getRandomValues(new Uint8Array(12)), ct = new Uint8Array(await SUB.encrypt({ name: 'AES-GCM', iv }, k, TE.encode(x))), b = new Uint8Array(12 + ct.length); b.set(iv); b.set(ct, 12);
        const r = await env.post('penviar', { a: con, c: b64(b) });
        if (r.ok) { $('pvTxt').value = ''; say(); render(true); } else say('dn', r.error === 'sinClave' ? 'pvErrSinClave' : r.error === 'espera' ? 'pvEsperaNota' : r.error === 'rechazada' ? 'pvRechNota' : 'err'); }
      catch (_) { say('dn', 'err'); } };
  }
  // conversaciones que trae el pulso (o una consulta periódica): avisa de lo nuevo y repinta si está a la vista
  function pulse(c) {
    const antes = PV.conv; PV.conv = c; if (JSON.stringify(antes) === JSON.stringify(c)) return;
    for (const [o, x] of Object.entries(c)) if (x.u > (antes[o]?.u || 0) && x.u > read(o)) env.notify(t('ntPv', name(o)), 'pv' + o);
    if (env.el()) render(true); else env.cambio();
  }
  return { render, pulse, unread, abrir: o => { PV.con = o; } };
}
