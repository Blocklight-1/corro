<?php
// Aspecto común de las páginas de servidor (entrada, creación de partidas y panel Dev), con los colores de Corro.
declare(strict_types=1);

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// campo de contraseña con botón de ojo para verla u ocultarla
function campo_clave(string $id, string $name, string $attrs, bool $en): string
{
    $ver = $en ? 'Show password' : 'Mostrar contraseña';
    return '<span class="ojo"><input id="' . h($id) . '" name="' . h($name) . '" type="password" ' . $attrs . '>'
        . '<button type="button" class="ojoBtn" aria-pressed="false" aria-label="' . $ver . '" title="' . $ver . '">'
        . '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12z" fill="none" stroke="currentColor" stroke-width="1.8"/>'
        . '<circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/><path class="tacha" d="M4 4l16 16" stroke="currentColor" stroke-width="1.8"/></svg></button></span>';
}

function cabeza(bool $en, string $ancho = '380px', string $titulo = 'Corro'): void
{ ?><!DOCTYPE html>
<html lang="<?= $en ? 'en' : 'es' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?= h($titulo) ?></title>
<meta name="theme-color" content="#10261F">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="iconos/icono-192.png">
<script>navigator.serviceWorker&&navigator.serviceWorker.register('sw.js').catch(()=>{})</script>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%2310261F'/%3E%3Cpath d='M22 10.5a8 8 0 1 0 0 11' fill='none' stroke='%23C8A24A' stroke-width='4' stroke-linecap='round'/%3E%3C/svg%3E">
<style>
@font-face{font-family:"Barlow";font-weight:400;font-display:swap;src:url(fonts/barlow-400.woff2) format("woff2")}
@font-face{font-family:"Barlow";font-weight:500;font-display:swap;src:url(fonts/barlow-500.woff2) format("woff2")}
@font-face{font-family:"Barlow Condensed";font-weight:600;font-display:swap;src:url(fonts/barlow-condensed-600.woff2) format("woff2")}
:root{--tapete:#10261F;--pizarra:#0A1A15;--hondo:#0D211B;--raya:#22433A;--tiza:#E9E6DA;--gris:#8FA79C;--laton:#C8A24A;--sube:#7CC99B;--baja:#E8846F}
*{box-sizing:border-box}
html,body{min-height:100%}
body{margin:0;background:var(--tapete);color:var(--tiza);font:15px/1.5 "Barlow","Segoe UI",sans-serif;display:grid;place-items:center;padding:24px}
main{width:100%;max-width:<?= $ancho ?>;background:var(--pizarra);border:1px solid var(--raya);border-radius:6px;padding:30px 28px 26px}
.marca{display:flex;align-items:center;gap:12px;margin-bottom:20px}
h1{font:600 34px/1 "Barlow Condensed","Arial Narrow",sans-serif;margin:0;letter-spacing:.01em}
h2{font:600 22px/1.2 "Barlow Condensed","Arial Narrow",sans-serif;margin:0 0 6px}
p{margin:0 0 16px;color:var(--gris)}
label{display:block;font-weight:500;margin:12px 0 5px}
input,select,button{font:500 16px "Barlow","Segoe UI",sans-serif;width:100%;border-radius:3px;padding:9px 12px}
input,select{color:var(--tiza);background:var(--hondo);border:1px solid var(--raya)}
input:focus,select:focus{outline:none;border-color:var(--laton)}
button{margin-top:18px;cursor:pointer;background:var(--laton);color:var(--pizarra);border:0;font-weight:600}
button:hover{filter:brightness(1.08)}
button{transition:transform .12s ease,filter .15s,box-shadow .2s}button:active{transform:scale(.97);animation:destello .35s ease-out}
@keyframes destello{from{box-shadow:0 0 0 0 rgba(200,162,74,.55)}to{box-shadow:0 0 0 9px rgba(200,162,74,0)}}
@media (prefers-reduced-motion:reduce){button{transition:none}button:active{transform:none;animation:none}}
:focus-visible{outline:2px solid var(--laton);outline-offset:2px}
.error{color:var(--baja);margin:12px 0 0}
.ok{color:var(--sube);margin:0 0 14px}
.cambio{display:block;text-align:center;margin-top:18px;color:var(--gris)}
.cambio:hover{color:var(--tiza)}
.partidas{margin-bottom:22px}.partidas form{margin:0}.partidas button{margin-top:8px;text-align:left;display:flex;justify-content:space-between;gap:12px}
.partidas small{font-weight:400;opacity:.75}.partidas .linea2{display:block;font-size:13px}
details{border-top:1px solid var(--raya);padding:10px 0}details>summary{cursor:pointer;font:600 18px "Barlow Condensed",sans-serif}details form{margin-top:6px}
h2.sep{margin-top:26px}
/* «Mis partidas»: saludo arriba, a la izquierda tus partidas y tu cuenta, a la derecha los mensajes privados */
.cabeza2{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:1px solid var(--raya);padding-bottom:12px;margin-bottom:18px}
.cabeza2 p{margin:0}.salir{color:var(--gris);white-space:nowrap;padding-top:4px}.salir:hover{color:var(--tiza)}
.dos{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:36px;align-items:start}
.der{position:sticky;top:16px}#pvMsg{margin:8px 0 0;min-height:1.4em}
@media (max-width:860px){.dos{grid-template-columns:1fr}.der{position:static}}
@media (max-width:600px){body{padding:10px}main{padding:22px 16px}details{padding:0}details>summary{padding:12px 0}.amigo button{padding:9px 14px}}
h2 .cuenta{display:inline-block;min-width:22px;padding:0 6px;border-radius:11px;background:var(--baja);color:var(--pizarra);font-size:15px;line-height:22px;text-align:center;vertical-align:2px}
h3{font:600 17px "Barlow Condensed",sans-serif;color:var(--gris);margin:14px 0 2px}
.amigo{display:flex;flex-wrap:wrap;align-items:center;gap:6px 8px;padding:8px 0;border-top:1px solid var(--raya)}
.amigo>span{flex:1;min-width:0}.amigo small{display:block;color:var(--gris);font-size:13px}.amigo small.on{color:var(--sube)}
.amigo form{margin:0}.amigo form.ancho{flex-basis:100%}
.amigo button{width:auto;margin:0;padding:5px 12px;font-size:14px}
button.sec{background:transparent;color:var(--tiza);border:1px solid var(--raya)}
.ojo{position:relative;display:block}
.ojo input{padding-right:44px}
.ojoBtn{position:absolute;right:2px;top:2px;bottom:2px;width:40px;margin:0;padding:0;background:transparent;color:var(--gris);display:grid;place-items:center}
.ojoBtn:hover{color:var(--tiza);filter:none}
.ojoBtn[aria-pressed="false"] .tacha{display:none}
/* perfil: monograma grande y nick; las partidas como filas de la pizarra del juego */
.ficha{display:flex;gap:18px;align-items:center;min-width:0}
.mono{display:inline-grid;place-items:center;border-radius:50%;color:var(--pizarra);font:600 15px/1 "Barlow Condensed",sans-serif;width:34px;height:34px;flex:none}
.ficha>.mono{width:76px;height:76px;font-size:34px}
.mono.laton{background:var(--laton)}.mono.sube{background:var(--sube)}.mono.baja{background:var(--baja)}.mono.cielo{background:#8DB7D6}.mono.lila{background:#B9A3D6}.mono.tiza{background:var(--tiza)}
.ficha h2{font-size:44px;line-height:1;margin:0;overflow-wrap:anywhere}
.ficha p{margin:4px 0 0}.ficha .frase{color:var(--tiza);font-size:16px}.ficha .meta{font-size:14px}.ficha form{margin-top:8px}.ficha form button{width:auto;margin:0;padding:6px 14px}
p.on,.on{color:var(--sube)}
.tablero{margin:8px 0 22px}
.tablero .fila{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 16px;align-items:center;padding:10px 12px;border-top:1px solid var(--raya);text-align:left}
.partidas button.fila{width:100%;margin:6px 0 0;background:var(--hondo);color:var(--tiza);border:1px solid var(--raya);font-weight:400}
.partidas button.fila:hover{border-color:var(--laton);filter:none}
.fila .nom{font:600 20px/1.15 "Barlow Condensed",sans-serif;min-width:0;overflow-wrap:anywhere}.fila .nom small{display:block;font:400 13px "Barlow",sans-serif;color:var(--gris);opacity:1}
.fila .cif{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:2px 14px;align-items:baseline;font-variant-numeric:tabular-nums}
.fila .cif b{font:600 20px "Barlow Condensed",sans-serif}.fila .cif b.sube{color:var(--sube)}.fila .cif b.baja{color:var(--baja)}
.fila .estado{flex-basis:100%;text-align:right;font-size:12px;color:var(--gris)}
.editar{margin-bottom:18px;border-top:0}.colores{border:0;padding:0;margin:12px 0 0;display:flex;flex-wrap:wrap;gap:8px}.colores legend{font-weight:500;margin-bottom:5px;padding:0}
.colores label{margin:0;cursor:pointer}.colores input{position:absolute;opacity:0}
.colores input:checked+.mono{outline:2px solid var(--tiza);outline-offset:3px}.colores input:focus-visible+.mono{outline:2px solid var(--laton);outline-offset:3px}
.tres{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0 12px}
.busca{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:0 8px;align-items:end;margin:12px 0}.busca label{grid-column:1/-1}.busca button{width:auto;margin:0}
.nickA{color:inherit;text-decoration:none;border-bottom:1px solid var(--raya)}.nickA:hover{border-color:var(--laton)}
.lista{list-style:none;padding:0;margin:8px 0}.lista li{padding:8px 0;border-top:1px solid var(--raya);font-size:17px}
.volver{color:var(--gris)}.volver:hover{color:var(--tiza)}
.oculto{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
@media (max-width:600px){.ficha>.mono{width:56px;height:56px;font-size:25px}.ficha h2{font-size:34px}.tres{grid-template-columns:1fr}.tablero .fila{grid-template-columns:1fr}.fila .cif{justify-content:flex-start}.fila .estado{text-align:left}}
.mono svg{width:62%;height:62%}.enlaces{white-space:nowrap}
.vitrina{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 18px}
.trofeo{display:flex;align-items:center;gap:8px;padding:6px 12px 6px 8px;border:1px solid var(--raya);border-radius:20px;color:var(--gris)}
.trofeo svg,.logro svg{width:26px;height:26px;flex:none}.trofeo b{font:600 17px "Barlow Condensed",sans-serif;color:var(--tiza)}.trofeo small{font-size:12px}
.n1 svg{color:#C08A5B}.n2 svg{color:#C9CED1}.n3 svg{color:var(--laton)}.trofeo.n3{border-color:var(--laton)}
.logros{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:4px 16px;margin:8px 0 22px}
.logro{display:flex;gap:10px;align-items:flex-start;padding:8px 0;border-top:1px solid var(--raya)}.logro.n0{opacity:.55}.logro.n0 svg{color:var(--gris)}
.logro b{font:600 17px "Barlow Condensed",sans-serif}.logro small{color:var(--gris)}.logro .meta{font-size:13px;color:var(--gris)}
.vitrinaSel{border:0;padding:0;margin:12px 0 0}.vitrinaSel legend{font-weight:500;padding:0;margin-bottom:4px}.chk{display:inline-flex;gap:6px;align-items:center;margin:0 16px 4px 0;font-weight:400}.chk input{width:auto}
.fila.yo{border-left:3px solid var(--laton)}a.on{color:var(--laton)}
.pestanas{display:flex;flex-wrap:wrap;gap:4px;border-bottom:1px solid var(--raya);margin:8px 0 12px}
.pestanas a{padding:8px 12px;color:var(--gris);text-decoration:none;border-bottom:2px solid transparent;font:600 18px "Barlow Condensed",sans-serif}
.pestanas a[aria-current]{color:var(--tiza);border-bottom-color:var(--laton)}
/* panel Dev */
.dev h2{margin-top:26px}
.dev .cifras{display:flex;flex-wrap:wrap;gap:6px 28px;margin:4px 0 8px;color:var(--gris)}
.dev .cifras b{color:var(--tiza);font:600 20px "Barlow Condensed",sans-serif}
.dev summary{cursor:pointer;display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 18px}
.dev summary b{font:600 20px "Barlow Condensed",sans-serif;color:var(--tiza)}
.dev summary span{color:var(--gris);font-size:14px}
.dev table{width:100%;border-collapse:collapse;margin:10px 0;font-size:14px}
.dev th{color:var(--gris);font-weight:400;text-align:left;font-size:12px;padding:4px 6px}
.dev td{border-top:1px solid var(--raya);padding:6px;vertical-align:middle}
.dev form.linea{display:flex;gap:6px;align-items:center;margin:0}
.dev form.linea input{padding:5px 8px;font-size:14px;min-width:150px}
.dev form.linea .ojo input{padding-right:40px}
.dev button.peq{width:auto;margin:0;padding:5px 10px;font-size:14px;white-space:nowrap}
.dev button.sec{background:transparent;color:var(--tiza);border:1px solid var(--raya)}
.dev button.peligro{background:transparent;color:var(--baja);border:1px solid var(--baja)}
.dev .acciones{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.dev .mu{color:var(--gris)}.dev .dn{color:var(--baja)}.dev .wa{color:var(--laton)}
.dev .borrar{margin-top:0}
.dev h3{font:600 16px "Barlow Condensed",sans-serif;color:var(--gris);margin:14px 0 0}
.dev .pestanas{display:flex;flex-wrap:wrap;gap:4px;border-bottom:1px solid var(--raya);margin:8px 0 14px}
.dev .pestanas a{padding:8px 14px;color:var(--gris);text-decoration:none;border-bottom:2px solid transparent;font:600 18px "Barlow Condensed",sans-serif}
.dev .pestanas a span{font:400 13px "Barlow",sans-serif;opacity:.8}
.dev .pestanas a[aria-current]{color:var(--tiza);border-bottom-color:var(--laton)}
.dev .buscar{margin-bottom:10px;max-width:520px}.dev .buscar a{color:var(--gris);white-space:nowrap}
.arriba{display:flex;justify-content:space-between;align-items:center;gap:12px}
.arriba form{margin:0}
</style>
</head>
<body>
<main<?= str_contains($titulo, 'Dev') ? ' class="dev"' : '' ?>>
  <div class="marca">
    <svg width="40" height="40" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="6" fill="#10261F"/><path d="M22 10.5a8 8 0 1 0 0 11" fill="none" stroke="#C8A24A" stroke-width="4" stroke-linecap="round"/></svg>
    <h1>Corro</h1>
  </div>
<?php }

function pie(bool $en): void
{ ?>
</main>
<script>
// botón de ojo: muestra u oculta la contraseña del campo que tiene al lado
document.addEventListener('click', e => {
  const b = e.target.closest('.ojoBtn'); if (!b || b.closest('.pvBox')) return;
  const i = b.previousElementSibling, ver = i.type === 'password';
  i.type = ver ? 'text' : 'password';
  b.setAttribute('aria-pressed', ver);
  b.title = b.ariaLabel = ver ? <?= json_encode($en ? 'Hide password' : 'Ocultar contraseña') ?> : <?= json_encode($en ? 'Show password' : 'Mostrar contraseña') ?>;
});
// botones de copiar (panel Dev)
document.addEventListener('click', e => {
  const b = e.target.closest('[data-copiar]'); if (!b) return;
  navigator.clipboard.writeText(b.dataset.copiar).then(() => { const t = b.textContent; b.textContent = 'Copiado'; setTimeout(() => b.textContent = t, 1500); });
});
</script>
</body>
</html>
<?php }
