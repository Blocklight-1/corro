<?php
// Corro, hecho por Blocklight. Contacto: pepelacor847 (arroba) gmail.com
// API de la partida compartida. Todas las peticiones llevan la cookie de sesión y la cabecera X-Corro: 1.
//   GET  ?a=estado                 partida (semilla, reloj y órdenes), sala y quién soy
//   GET  ?a=pulso&vel=N&desde=N&cf=JSON    "sigo aquí", mi voto de velocidad (vacío si aún no he votado) y el patrimonio de cada cartera; devuelve el reloj, las órdenes nuevas, quién está y lo demás
//   POST ?a=evento                 una orden de una cartera (la mía o la común); el servidor fija en qué tick se aplica
//   POST ?a=paneles                tamaño de mis paneles (es de la cuenta: vale para todas sus partidas)
//   POST ?a=fijar                  el admin fija la velocidad de la partida (v) o la suelta (sin v)
//   POST ?a=nueva                  empieza otra partida (semilla y escenario)
//   GET  ?a=diario | ?a=mensajes | ?a=personas | ?a=copias
//   POST ?a=mensaje | ?a=persona | ?a=permisos | ?a=vetar | ?a=clave | ?a=restaurar   (cuerpo JSON)
//   GET  ?a=votos | ?a=registro | ?a=union    POST ?a=ajustes | ?a=nota | ?a=proponer | ?a=votar | ?a=cumplida | ?a=union | ?a=amigo | ?a=temporada    GET ?a=temporadas
//   chat privado: GET ?a=pclave | ?a=pconv | ?a=pmsgs&con=ID&desde=N    POST ?a=pclave | ?a=penviar | ?a=psol
declare(strict_types=1);
require __DIR__ . '/datos/comun.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function salir(int $codigo, array|string $r): never
{
    http_response_code($codigo);
    echo is_string($r) ? $r : json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

$ses = sesion();
// el chat privado es de la cuenta: también funciona sin partida elegida (desde «Mis partidas»)
if (!$ses && in_array($_GET['a'] ?? '', ['pclave', 'pconv', 'pmsgs', 'penviar', 'psol'], true) && ($cu = sesion_cuenta()))
    $ses = ['-', $cu[1], ['personas' => []], ['nombre' => nick($cu[2])]];
if (!$ses) salir(401, ['error' => 'auth']);
// cabecera propia: obliga a que la petición venga de la propia página (otra web no puede añadirla sin permiso CORS)
if (($_SERVER['HTTP_X_CORRO'] ?? '') !== '1') salir(400, ['error' => 'cabecera']);
[$sid, $uid, $sala, $yo] = $ses;
$dir = dir_sala($sid);
$a = (string)($_GET['a'] ?? '');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$cuerpo = $post ? (string)file_get_contents('php://input') : '';
$json = $post ? (json_decode($cuerpo, true) ?: []) : [];
$s = fn($v): string => is_string($v) ? $v : '';                  // texto que llega en el JSON; cualquier otro tipo cuenta como vacío

function exige(bool $ok): void { if (!$ok) salir(403, ['error' => 'permiso']); }
function yo_publico(array $sala, string $uid): array
{
    $p = $sala['personas'][$uid];
    return ['id' => $uid, 'nombre' => $p['nombre'], 'admin' => es_admin($sala, $uid),
            'permisos' => es_admin($sala, $uid) ? PERMISOS : $p['permisos']];
}
function nombre_de(array $sala, string $uid): string { return $sala['personas'][$uid]['nombre'] ?? '?'; }
// quién está en la partida (sin vetados), con sus permisos y nicks anteriores: menciones, votos y carteras
function gente(array $sala): array
{
    $g = [];
    foreach ($sala['personas'] as $k => $p) if (!$p['vetado']) $g[] = ['id' => (string)$k, 'n' => $p['nombre'], 'p' => es_admin($sala, (string)$k) ? PERMISOS : $p['permisos'], 'antes' => $p['antes'] ?? []];
    return $g;
}
function sala_publica(array $sala): array { return ['nombre' => $sala['nombre'], 'tema' => $sala['tema'], 'desc' => $sala['desc'], 'ajustes' => ajustes($sala)]; }
// propuestas que siguen abiertas: caducan a las 24 horas
const VOTO_SEG = 86400;
function votos_vivos(array $v): array
{
    foreach ($v as &$x) if ($x['e'] === 'pend' && time() - $x['t'] > VOTO_SEG) $x['e'] = 'cad';
    return $v;
}

// ---------- partida: semilla, reloj común y registro de órdenes ----------
// El mercado sale entero de la semilla y no depende de lo que hagan los jugadores, así que cada navegador lo calcula igual.
// El servidor solo guarda el reloj (en qué tick va y a qué velocidad) y las órdenes de cada cartera con el tick en que se aplican.
// Las órdenes y los cambios de velocidad se fijan RETRASO ms en el futuro: llegan a todos antes de que nadie pase ese tick.
const RETRASO = 2000;
const VELOCIDADES = [0, 1, 10, 60, 390, 3900, 19500];     // ticks por segundo, como los botones del juego
function ms(): int { return (int)floor(microtime(true) * 1000); }
function tick_en(array $reloj, int $ms): float
{
    $r = $reloj[0];
    foreach ($reloj as $x) if ($x['t'] <= $ms) $r = $x;
    return $r['k'] + max(0, $ms - $r['t']) / 1000 * $r['v'];
}
function partida_nueva(string $scn, string $seed, int $gen): array
{
    return ['gen' => $gen, 'scn' => $scn, 'seed' => $seed, 'creada' => time(), 'n' => 0, 'reloj' => [['t' => ms(), 'k' => 0, 'v' => 0]], 'log' => [], 'inmK' => 0, 'inm3K' => 0];
}
// Si la sala se quedó vacía, el reloj se paró EN_LINEA s después del último pulso (nadie pudo calcular más allá).
// Con gente, la velocidad es la que haya fijado el admin o, si no, la mediana de los votos de los conectados que pueden jugar;
// si empatan, la más rápida o la más lenta según Ajustes. No cuenta quien aún no ha votado, ni un pulso suelto: los navegadores
// dejan las pestañas ocultas en un pulso por minuto, y ese voto aceleraba la partida unos segundos cada vez.
// $quien: la persona cuyo pulso provoca el cambio, para decir a los demás quién lo ha hecho.
function ajustar_reloj(array &$p, array $antes, array $ahora, array $sala, string $quien = ''): void
{
    $fin = end($p['reloj']);
    // el mercado inmobiliario abre en un tick fijo, el mismo para todos (unos segundos por delante, como las órdenes)
    if (!isset($p['inmK'])) $p['inmK'] = (int)ceil(tick_en($p['reloj'], ms() + 3000)) + 1;
    // la fase 3 de inmuebles (solares, eventos y ofertas) empieza cuando la pide la primera página que la conoce; las antiguas recargan antes
    if (!isset($p['inm3K']) && ($_GET['f'] ?? '') === '3') $p['inm3K'] = (int)ceil(tick_en($p['reloj'], ms() + 3000)) + 1;
    // qué familias de eventos ocurren: si el admin las cambia en Ajustes, va al registro como una orden, para que todos cambien en el mismo tick
    $aj = ajustes($sala); $k = (int)ceil(tick_en($p['reloj'], ms() + RETRASO));
    $fam = ['urb' => (int)$aj['inmUrb'], 'nor' => (int)$aj['inmNor'], 'cic' => (int)$aj['inmCic'], 'suc' => (int)$aj['inmSuc']];
    if (isset($p['inm3K']) && $k >= $p['inm3K'] && $fam !== ($p['fam'] ?? ['urb' => 1, 'nor' => 1, 'cic' => 1, 'suc' => 1])) {
        $p['fam'] = $fam;
        $p['log'][] = ['n' => ++$p['n'], 'k' => $k, 'u' => '', 'nick' => '', 'c' => '*', 'a' => 'inmFam', 'd' => $fam];
    }
    $ultimo = $antes ? max(array_column($antes, 't')) : 0;
    if ($fin['v'] > 0 && time() - $ultimo > EN_LINEA) {
        $t = ($ultimo + EN_LINEA) * 1000;
        $p['reloj'] = [['t' => $t, 'k' => tick_en($p['reloj'], $t), 'v' => 0]];
        $fin = $p['reloj'][0];
    }
    // temporada con fecha real: al pasar el día, se fija el tick final (el mismo para todos) y el reloj queda parado
    if (!isset($p['kFin']) && $aj['temporada'] === 'fecha' && ($tf = strtotime($aj['tempFecha'] . ' +1 day')) && $tf > ($p['creada'] ?? 0) && ms() >= $tf * 1000)
        $p['kFin'] = (int)floor(tick_en($p['reloj'], min(ms(), $tf * 1000)));
    if (isset($p['kFin'])) { if ($fin['v'] > 0) $p['reloj'][] = ['t' => ms(), 'k' => tick_en($p['reloj'], ms()), 'v' => 0]; return; }
    $votos = []; $gente = false;
    foreach ($ahora as $k => $x)
        if (time() - $x['t'] <= EN_LINEA && ($x['ini'] ?? 0) < $x['t'] && puede($sala, (string)$k, 'jugar') && !($sala['personas'][$k]['vetado'] ?? true)) {
            $gente = true;
            if (isset($x['vel'])) $votos[] = (int)$x['vel'];
        }
    sort($votos);
    if (isset($p['fija'])) $v = $gente ? min($p['fija']['v'], $aj['velMax']) : 0;
    else $v = $votos ? $votos[intdiv(count($votos) - ($aj['velEmpate'] === 'lenta' ? 1 : 0), 2)] : 0;   // mediana; con número par, la de arriba o la de abajo
    while (count($p['reloj']) > 1 && $p['reloj'][1]['t'] <= ms()) array_shift($p['reloj']);   // tramos ya pasados
    if ($v === $fin['v']) return;
    $t = ms() + RETRASO;
    $p['reloj'][] = ['t' => $t, 'k' => tick_en($p['reloj'], $t), 'v' => $v];
    $p['vq'] = ['u' => $quien, 'v' => $v, 't' => $t];
}

// copias: CABECERA, metadatos y la partida comprimida con gzip al máximo
// versión del juego: si cambia, los navegadores recargan para que todos calculen con el mismo código
function version(): int { return (int)@filemtime(__DIR__ . '/datos/juego.php'); }
// la foto desde la que empezar: la última cuya huella nadie contradice (si juegas solo, la tuya vale) y anterior a un desfase sin resolver
function foto_buena(string $dir, int $gen): ?array
{
    $hv = leer("$dir/huellas.php"); $mal = $hv['mal'] ?? PHP_INT_MAX; $ok = null;
    foreach (leer("$dir/fotos.php") as $f)
        if ($f['g'] === $gen && $f['d'] < $mal && !chocan([...($hv['d'][$f['d']] ?? []), "{$f['n']}:{$f['h']}"])) $ok = $f;
    return $ok;
}
// cada huella lleva delante la última orden aplicada: en pausa, una orden cambia el estado sin que pase el tiempo,
// así que solo se comparan las de navegadores que han aplicado las mismas
function chocan(array $huellas): bool
{
    $v = [];
    foreach ($huellas as $x) { $n = strstr($x, ':', true); if ($n === false) continue; if (($v[$n] ??= $x) !== $x) return true; }
    return false;
}
function huella(string $dir, string $sid, array $sala, string $uid, int $gen, int $d, int $n, string $h): void
{
    $h = "$n:$h";
    $mal = editar("$dir/huellas.php", function (array &$hv) use ($uid, $gen, $d, $h) {
        if (($hv['g'] ?? 0) !== $gen) $hv = ['g' => $gen, 'd' => []];
        $hv['d'][$d][$uid] = $h;
        if (count($hv['d']) > 60) $hv['d'] = array_slice($hv['d'], -60, null, true);
        $dia = $hv['d'][$d];
        if (!chocan($dia)) {                                // coinciden: un día bueno después del desfase lo da por resuelto
            if (count(array_unique($dia)) < count($dia) && $d > ($hv['mal'] ?? PHP_INT_MAX)) unset($hv['mal']);
            return null;
        }
        $nuevo = !isset($hv['avisado'][$d]);
        $hv['avisado'][$d] = 1;
        if ($nuevo) { $hv['mal'] = min($hv['mal'] ?? PHP_INT_MAX, $d); $hv['volver'] = time(); }   // la primera vez se vuelve atrás; si se repite, solo se avisa
        return [$nuevo ? 'vuelta' : 'repetido', $dia];
    });
    if ($mal) editar("$dir/desfases.php", function (array &$l) use ($d, $mal, $sala) {
        $l[] = ['t' => time(), 'd' => $d, 'a' => $mal[0], 'q' => implode(', ', array_map(fn($u, $h) => nombre_de($sala, (string)$u) . " $h", array_keys($mal[1]), $mal[1]))];
        if (count($l) > 100) array_shift($l);
    });
}
function copiar(string $dir, string $nombre, array $p): void
{
    $meta = ['t' => ms(), 'seed' => $p['seed'], 'ev' => count($p['log'])];
    escribir_atomico("$dir/copias/$nombre.php", CABECERA . json_encode($meta) . "\n" . gzencode(json_encode($p, JSON_UNESCAPED_UNICODE), 9));
    foreach (['dia-' => 7, 'antes-' => 5] as $tipo => $guardar) {                 // 7 días y las 5 últimas antes de reiniciar
        $l = glob("$dir/copias/$tipo*.php") ?: [];
        rsort($l);
        foreach (array_slice($l, $guardar) as $viejo) @unlink($viejo);
    }
}
function leer_copia(string $f): ?array
{
    $txt = @file_get_contents($f);
    if ($txt === false) return null;
    $txt = substr($txt, strlen(CABECERA));
    $n = strpos($txt, "\n");
    $p = json_decode((string)@gzdecode(substr($txt, $n + 1)), true);
    return is_array($p) && isset($p['log']) ? [json_decode(substr($txt, 0, $n), true) ?: [], $p] : null;
}
// datos de una orden, comprobados (también los usan las votaciones)
// apuesta: a quién se reta (gente de la partida), cuántos días de juego, cuánto pone cada uno y cómo se reparte el bote
function datos_apuesta(array $d, array $sala, string $uid): ?array
{
    $con = array_values(array_unique(array_filter((array)($d['con'] ?? []), fn($x) => is_string($x) && $x !== $uid && isset($sala['personas'][$x]))));
    $dias = (int)($d['dias'] ?? 0); $v = round((float)($d['v'] ?? -1), 2);
    if (!$con || count($con) > 10 || $dias < 1 || $dias > 250 || $v < 0 || $v > 1e6 || !in_array($d['modo'] ?? '', ['todo', 'prop'], true)) return null;
    return ['con' => $con, 'dias' => $dias, 'v' => $v, 'modo' => $d['modo']];
}
// inmuebles: comprar, poner a la venta (precio 0 quita el anuncio), vender ya con descuento, pedir alquiler (0 deja de buscar inquilino),
// reformar, construir o rehabilitar, y ofertas entre jugadores (ofrecer por un inmueble; contestar, aceptar o rechazar una oferta por su id)
// con hipoteca: h = 1, a = años (5 a 30) y v = 1 si el tipo es variable
function datos_inm(string $ac, array $d): ?array
{
    $id = max(0, min(99999, (int)($d['id'] ?? 0))); $p = max(0, min(1e9, (int)($d['p'] ?? 0)));
    return match ($ac) {
        'inmCompra' => ['id' => $id, 'h' => (int)!empty($d['h']), 'a' => max(5, min(30, (int)($d['a'] ?? 25))), 'v' => (int)!empty($d['v'])],
        'inmUrgente', 'inmAlDia', 'inmConstruir', 'inmAcepta', 'inmRechaza' => ['id' => $id],
        'inmVenta', 'inmAlq', 'inmPrestamo', 'inmAmortizar' => ['id' => $id, 'p' => $p],
        'inmOferta', 'inmContra' => $p > 0 ? ['id' => $id, 'p' => $p] : null,
        'inmReforma' => ['id' => $id, 'n' => max(1, min(3, (int)($d['n'] ?? 1)))],
        default => null,
    };
}
function datos_orden(array $d): ?array
{
    $o = ['side' => $d['side'] ?? '', 'sym' => is_string($d['sym'] ?? null) ? $d['sym'] : '', 'q' => (int)($d['q'] ?? 0), 'type' => $d['type'] ?? '',
          'px' => round((float)($d['px'] ?? 0), 2), 'tif' => ($d['tif'] ?? '') === 'day' ? 'day' : 'gtc', 'v' => round((float)($d['v'] ?? 0), 2)];
    return in_array($o['side'], ['buy', 'sell'], true) && preg_match('/^[A-Z0-9]{2,6}$/', $o['sym']) && $o['q'] >= 1 && $o['q'] <= 1e9
        && in_array($o['type'], ['mkt', 'lim', 'stop', 'moo', 'moc'], true) ? $o : null;
}

switch ($a) {
case 'estado':
    // una partida guardada con la versión por turnos no se puede seguir: se aparta (no se borra) y la sala empieza otra
    if (is_file("$dir/partida.php") && !isset(leer("$dir/partida.php", null)['reloj'])) rename("$dir/partida.php", "$dir/partida-por-turnos-" . date('Ymd-His') . '.php');
    // «visto»: la última vez que esta persona tuvo la partida delante, para el resumen de lo que ha pasado desde entonces
    $pres = leer("$dir/presencia.php");
    $p = is_file("$dir/partida.php") ? editar("$dir/partida.php", function (array &$p) use ($pres, $sala) { ajustar_reloj($p, $pres, $pres, $sala); return $p; }) : null;
    salir(200, ['partida' => $p, 'ahora' => ms(), 'sala' => sala_publica($sala), 'yo' => yo_publico($sala, $uid), 'gente' => gente($sala),
                'visto' => (int)($pres[$uid]['vis'] ?? 0), 'foto' => $p ? foto_buena($dir, $p['gen']) : null, 'ver' => version(), 'pan' => leer(F_PANELES)[$uid] ?? null]);

case 'paneles':
    exige($post);
    $v = [];
    foreach (PANELES as $k) if (is_numeric($json[$k] ?? null)) $v[$k] = max(60, min(4000, (int)$json[$k]));
    editar(F_PANELES, function (array &$d) use ($uid, $v) { if ($v) $d[$uid] = $v; else unset($d[$uid]); });
    salir(200, ['ok' => 1]);

// foto comprimida del estado (la sube un navegador cada minuto, al cerrar un día): solo vale si su huella es la de ese navegador
case 'foto':
    if (!$post) {
        $f = foto_buena($dir, (int)($_GET['g'] ?? 0));
        if (!$f || (int)($_GET['d'] ?? -1) !== $f['d']) salir(404, ['error' => 'foto']);
        header('Content-Type: application/octet-stream');
        readfile("$dir/fotos/{$f['g']}-{$f['d']}.gz");
        exit;
    }
    $g = (int)($json['g'] ?? 0); $d = (int)($json['d'] ?? 0); $z = base64_decode($s($json['z'] ?? ''), true);
    $h = $s($json['h'] ?? '');
    if ($z === false || strlen($z) > 12e6 || !preg_match('/^[0-9a-f]{1,8}$/', $h) || $g !== (leer("$dir/partida.php")['gen'] ?? -1)) salir(400, ['error' => 'datos']);
    huella($dir, $sid, $sala, $uid, $g, $d, (int)($json['n'] ?? 0), $h);         // la foto cuenta como la huella de quien la sube: solo vale cuando otro navegador la confirma
    @mkdir("$dir/fotos", 0755, true);
    file_put_contents("$dir/fotos/$g-$d.gz", $z);
    editar("$dir/fotos.php", function (array &$l) use ($g, $d, $json, $dir) {
        $l = array_values(array_filter($l, fn($x) => $x['g'] === $g && $x['d'] !== $d));
        $l[] = ['g' => $g, 'd' => $d, 'k' => (int)($json['k'] ?? 0), 'n' => (int)($json['n'] ?? 0), 'h' => $json['h'], 't' => time()];
        foreach (array_splice($l, 0, max(0, count($l) - 6)) as $x) @unlink("$dir/fotos/{$x['g']}-{$x['d']}.gz");   // se guardan las 6 últimas
    });
    salir(200, ['ok' => 1]);


case 'pulso':
    $vel = is_numeric($_GET['vel'] ?? '') ? (int)$_GET['vel'] : null;    // null: todavía no ha votado
    if (!in_array($vel, VELOCIDADES, true) || !puede($sala, $uid, 'jugar')) $vel = null;
    if ($vel !== null) $vel = min($vel, ajustes($sala)['velMax']);       // la velocidad máxima la pone el admin
    $delante = ($_GET['vis'] ?? '0') === '1';
    [$antes, $pres] = editar("$dir/presencia.php", function (array &$p) use ($uid, $vel, $delante) {
        $antes = $p;                                    // las entradas viejas se quedan: el panel Dev las usa como última conexión
        $sigue = time() - ($p[$uid]['t'] ?? 0) <= EN_LINEA;                 // ini: desde cuándo está conectado sin cortes
        $p[$uid] = ['t' => time(), 'ini' => $sigue ? $p[$uid]['ini'] ?? 0 : time(), 'vel' => $vel, 'vis' => $delante ? time() : ($p[$uid]['vis'] ?? 0)];
        return [$antes, $p];
    });
    $desde = (int)($_GET['desde'] ?? 0);
    // el cambio es mío si he cambiado el voto o si con este pulso vuelve a contar; si no, es que alguien se ha ido
    $mio = ($antes[$uid]['vel'] ?? null) !== $vel || ($antes[$uid]['ini'] ?? 0) === ($antes[$uid]['t'] ?? 0);
    $part = is_file("$dir/partida.php") ? editar("$dir/partida.php", function (array &$p) use ($antes, $pres, $sala, $desde, $mio, $uid) {
        ajustar_reloj($p, $antes, $pres, $sala, $mio ? $uid : '');
        return ['gen' => $p['gen'], 'reloj' => $p['reloj'], 'fija' => $p['fija'] ?? null, 'vq' => $p['vq'] ?? null, 'kFin' => $p['kFin'] ?? null, 'inmK' => $p['inmK'], 'inm3K' => $p['inm3K'] ?? null, 'log' => array_values(array_filter($p['log'], fn($e) => $e['n'] > $desde))];
    }) : null;
    // diario: cada minuto como mucho, la fecha del juego y el patrimonio de mi cartera; con menos de 30 min entre pulsos es la misma sesión
    $e = $_GET['e'] ?? null; $d = $_GET['d'] ?? null;
    if (is_numeric($e) && is_numeric($d)) editar("$dir/diario.php", function (array &$di) use ($uid, $sala, $e, $d) {
        for ($i = count($di) - 1; $i >= 0 && $di[$i]['uid'] !== $uid; $i--);      // mi última sesión: con varios jugando, la última fila suele ser de otro
        if ($i >= 0 && time() - $di[$i]['t1'] < 1800) {
            if (time() - $di[$i]['t1'] >= 60) { $di[$i]['t1'] = time(); $di[$i]['d1'] = +$d; $di[$i]['e1'] = round(+$e, 2); }
            return;
        }
        $di[] = ['uid' => $uid, 'n' => nombre_de($sala, $uid), 't0' => time(), 't1' => time(), 'r' => 0, 'd0' => +$d, 'e0' => round(+$e, 2), 'd1' => +$d, 'e1' => round(+$e, 2)];
        if (count($di) > 300) array_splice($di, 0, count($di) - 300);
    });
    // patrimonio de todas las carteras al cierre del último día: con dos cuentas que coincidan, queda confirmado
    $cf = json_decode((string)($_GET['cf'] ?? ''), true);
    if (is_array($cf) && is_int($cf['g'] ?? null) && is_numeric($cf['t'] ?? null) && is_array($cf['c'] ?? null) && count($cf['c']) <= 200)
        apuntar_resultados($sid, $sala, $uid, $cf['g'], +$cf['t'], $cf['c']);
    // huella del último día cerrado: si dos navegadores no coinciden, todos vuelven a la última foto buena y se avisa al Dev
    $hu = json_decode((string)($_GET['hu'] ?? ''), true);
    if (is_array($hu) && is_int($hu['g'] ?? null) && is_int($hu['d'] ?? null) && is_string($hu['h'] ?? null) && strlen($hu['h']) <= 16 && $hu['g'] === ($part['gen'] ?? -1))
        huella($dir, $sid, $sala, $uid, $hu['g'], $hu['d'], (int)($hu['n'] ?? 0), $hu['h']);
    $hv = leer("$dir/huellas.php");
    $fotos = leer("$dir/fotos.php");
    $aj = ajustes($sala);
    $pend = 0; $aprobadas = 0;                         // propuestas que puedo votar y propuestas mías ya aprobadas
    if ($aj['votos'] && puede($sala, $uid, 'operar'))
        foreach (votos_vivos(leer("$dir/votos.php")) as $x) {
            if ($x['e'] === 'pend' && $x['uid'] !== $uid && (!isset($x['elig']) || in_array($uid, $x['elig'], true) && !in_array($uid, [...$x['si'], ...$x['no']], true))) $pend++;
            if ($x['e'] === 'ok' && $x['uid'] === $uid) $aprobadas++;
        }
    $msgs = leer("$dir/mensajes.php");
    $men = 0;                                           // menciones a mí en los mensajes que aún no he leído
    if ($aj['menciones']) {
        $visto = (int)($_GET['m'] ?? 0);
        foreach ($msgs as $x) if ($x['id'] > $visto && $x['uid'] !== $uid && preg_match('/@' . preg_quote($yo['nombre'], '/') . '(?![\p{L}\p{N}])/iu', $x['x'])) $men++;
    }
    $conectados = [];                                   // quién más está y qué velocidad vota
    foreach ($pres as $k => $x) if ($k !== $uid && time() - $x['t'] <= EN_LINEA && !($sala['personas'][$k]['vetado'] ?? true))
        $conectados[] = ['id' => (string)$k, 'n' => nombre_de($sala, (string)$k), 'vel' => $x['vel'] ?? null];
    salir(200, ['partida' => $part, 'ahora' => ms(), 'conectados' => $conectados, 'msg' => $msgs ? end($msgs)['id'] : 0, 'yo' => yo_publico($sala, $uid),
                'aj' => $aj, 'gente' => gente($sala), 'votos' => $pend, 'votosOk' => $aprobadas, 'men' => $men, 'notas' => $aj['notas'] ? leer("$dir/notas.php") : [],
                'amigos' => amigos_de($uid), 'priv' => leer(DIR_PRIVADO . '/indice.php')[$uid] ?? [], 'reac' => leer("$dir/reacciones.php"),
                'volver' => $hv['volver'] ?? 0, 'fotoT' => $fotos ? end($fotos)['t'] : 0, 'fotoK' => $fotos ? end($fotos)['d'] : null, 'ver' => version()]);

// el admin fija la velocidad de la partida (los votos dejan de contar) o la suelta
case 'fijar':
    exige($post && es_admin($sala, $uid));
    $v = $json['v'] ?? null;
    if ($v !== null && !in_array($v, VELOCIDADES, true)) salir(400, ['error' => 'datos']);
    if (!is_file("$dir/partida.php")) salir(409, ['error' => 'partida']);
    $pres = leer("$dir/presencia.php");
    editar("$dir/partida.php", function (array &$p) use ($v, $uid, $pres, $sala) {
        if ($v === null) unset($p['fija']); else $p['fija'] = ['v' => $v, 'u' => $uid];
        ajustar_reloj($p, $pres, $pres, $sala, $uid);
    });
    registrar($sid, $sala, $yo['nombre'], $v === null ? 'velSuelta' : 'velFija', $v === null ? '' : (string)$v);
    salir(200, ['ok' => 1]);

// una orden sobre una cartera: la propia o la común. Se aplica en el tick que fija el servidor, igual en todos los navegadores
case 'evento':
    exige($post);
    $c = $s($json['c'] ?? ''); $ac = $s($json['a'] ?? ''); $d = is_array($json['d'] ?? null) ? $json['d'] : [];
    if ($ac === 'alta') { exige(puede($sala, $uid, 'jugar') || puede($sala, $uid, 'operar')); $c = $uid; $datos = []; }
    else {
        exige(puede($sala, $uid, 'operar') && ($c === '*' || $c === $uid));
        $datos = match ($ac) {
            'orden' => datos_orden($d),
            'cancelar' => ['id' => (int)($d['id'] ?? 0)],
            'lev' => in_array((int)($d['l'] ?? 0), [1, 2, 3, 5], true) ? ['l' => (int)$d['l']] : null,
            'apuesta' => datos_apuesta($d, $sala, $uid),
            'apuestaSi', 'apuestaNo' => ['id' => (int)($d['id'] ?? 0)],
            default => datos_inm($ac, $d),
        };
        if (str_starts_with($ac, 'apuesta')) { exige(ajustes($sala)['apuestas']); $c = $uid; }   // siempre con la cartera personal
        if ($datos === null) salir(400, ['error' => 'datos']);
    }
    if (!is_file("$dir/partida.php")) salir(409, ['error' => 'partida']);
    $r = editar("$dir/partida.php", function (array &$p) use ($uid, $yo, $c, $ac, $datos) {
        if ($ac === 'alta') foreach ($p['log'] as $e) if ($e['a'] === 'alta' && $e['u'] === $uid) return $e;   // la cartera ya existe
        $e = ['n' => ++$p['n'], 'k' => (int)ceil(tick_en($p['reloj'], ms() + RETRASO)), 'u' => $uid, 'nick' => $yo['nombre'], 'c' => $c, 'a' => $ac, 'd' => $datos];
        $p['log'][] = $e;                               // shortcut: el registro crece sin límite; con miles de órdenes, guardar una foto de las carteras y recortarlo
        return $e;
    });
    $p = leer("$dir/partida.php");
    if (!is_file("$dir/copias/dia-" . date('Y-m-d') . '.php')) copiar($dir, 'dia-' . date('Y-m-d'), $p);
    salir(200, $r);

// temporada terminada: quien puede reiniciar la cierra; la clasificación la hace el servidor con los patrimonios confirmados
case 'temporada':
    exige($post && puede($sala, $uid, 'reiniciar'));
    $res = [];
    foreach (resultados($sid)['acc'] ?? [] as $u => $x)
        if (isset($x['ok'], $sala['personas'][$u])) $res[] = ['u' => (string)$u, 'n' => nombre_de($sala, (string)$u), 'r' => round($x['ok']['e'] / 10000 - 1, 4)];
    usort($res, fn($a, $b) => $b['r'] <=> $a['r']);
    editar("$dir/temporadas.php", function (array &$t) use ($res) { $t[] = ['t' => time(), 'res' => array_slice($res, 0, 50)]; if (count($t) > 50) array_shift($t); });
    salir(200, ['ok' => 1]);
case 'temporadas':
    salir(200, array_reverse(leer("$dir/temporadas.php")));

case 'nueva':
    exige($post);
    $existe = is_file("$dir/partida.php");
    // la primera partida de la sala la puede empezar cualquiera que juegue; cambiarla hace falta poder reiniciar
    exige($existe ? puede($sala, $uid, 'reiniciar') : puede($sala, $uid, 'jugar') || puede($sala, $uid, 'operar'));
    $scn = in_array($json['scn'] ?? '', ESCENARIOS, true) ? $json['scn'] : 'normal';
    $seed = $s($json['seed'] ?? '');
    if (!preg_match('/^[A-Z0-9-]{1,20}$/', $seed)) salir(400, ['error' => 'datos']);
    editar("$dir/partida.php", function (array &$p) use ($dir, $scn, $seed) {
        if ($p) copiar($dir, 'antes-' . date('Ymd-His'), $p);
        $p = partida_nueva($scn, $seed, ($p['gen'] ?? 0) + 1);
    });
    if ($existe) registrar($sid, $sala, $yo['nombre'], 'reinicio');
    salir(200, ['ok' => 1]);

case 'diario':
    salir(200, array_reverse(leer("$dir/diario.php")));

case 'mensajes':
    salir(200, leer("$dir/mensajes.php"));

case 'mensaje':
    exige($post);
    $x = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s($json['texto'] ?? '')) ?? '');
    if ($x === '' || mb_strlen($x) > 500) salir(400, ['error' => 'texto']);
    $aj = ajustes($sala);
    $lento = $aj['chatLento'] && !puede($sala, $uid, 'gestionar') ? $aj['chatSeg'] : 0;   // modo lento: quien gestiona no espera
    $espera = editar("$dir/mensajes.php", function (array &$m) use ($uid, $sala, $x, $lento) {
        foreach (array_reverse($m) as $y) if ($y['uid'] === $uid) { if (time() - $y['t'] < $lento) return $lento - (time() - $y['t']); break; }
        $m[] = ['id' => ($m ? end($m)['id'] : 0) + 1, 'uid' => $uid, 'n' => nombre_de($sala, $uid), 't' => time(), 'x' => $x];
        if (count($m) > 200) array_splice($m, 0, count($m) - 200);
        return 0;
    });
    $espera ? salir(429, ['error' => 'lento', 'espera' => $espera]) : salir(200, ['ok' => 1]);

// ---------- chat privado ----------
// llaves: la pública en claro y la privada cifrada en el navegador con la clave del chat, que nunca llega aquí
case 'pclave':
    if (!$post) salir(200, ['mia' => leer(DIR_PRIVADO . '/claves.php')[$uid] ?? null]);
    $k = [];
    foreach (['pub' => 300, 'priv' => 400, 'sal' => 40, 'iv' => 40] as $c => $max) {
        $v = $s($json[$c] ?? '');
        if ($v === '' || strlen($v) > $max || !preg_match('/^[A-Za-z0-9+\/=_-]+$/', $v)) salir(400, ['error' => 'datos']);
        $k[$c] = $v;
    }
    @mkdir(DIR_PRIVADO, 0755, true);
    editar(DIR_PRIVADO . '/claves.php', function (array &$d) use ($uid, $k) { $d[$uid] = $k; });
    salir(200, ['ok' => 1]);

// mis conversaciones y con quién puedo empezar una (amigos y gente de esta partida), con su llave pública
case 'pconv':
    $cl = leer(DIR_PRIVADO . '/claves.php'); $cs = cuentas();
    $ids = array_unique([...amigos_de($uid)['a'], ...array_merge(...array_map(fn($x) => array_map('strval', array_keys($x['personas'])), array_values(salas_de($uid)))), ...array_map('strval', array_keys(leer(DIR_PRIVADO . '/indice.php')[$uid] ?? []))]);
    $l = [];
    foreach ($ids as $id) if ($id !== $uid && isset($cs[$id])) $l[] = ['id' => $id, 'n' => nick($cs[$id]), 'pub' => $cl[$id]['pub'] ?? null];
    salir(200, ['gente' => $l, 'conv' => leer(DIR_PRIVADO . '/indice.php')[$uid] ?? []]);

case 'pmsgs':
    $otro = $s($_GET['con'] ?? '');
    if (!isset((leer(DIR_PRIVADO . '/indice.php')[$uid] ?? [])[$otro])) salir(200, []);
    $desde = (int)($_GET['desde'] ?? 0);
    salir(200, array_values(array_slice(array_filter(leer(conv_archivo($uid, $otro)), fn($m) => $m['id'] > $desde), -200)));

// enviar: entre amigos, directo; si no, el primer mensaje es una solicitud y hasta que la acepten no se puede escribir más
case 'penviar':
    exige($post);
    $otro = $s($json['a'] ?? ''); $c = $s($json['c'] ?? '');
    if ($otro === $uid || !isset(cuentas()[$otro]) || $c === '' || strlen($c) > 6000 || !preg_match('/^[A-Za-z0-9+\/=]+$/', $c)) salir(400, ['error' => 'datos']);
    if (!isset(leer(DIR_PRIVADO . '/claves.php')[$otro])) salir(409, ['error' => 'sinClave']);
    $amigos = in_array($otro, amigos_de($uid)['a'], true);
    @mkdir(DIR_PRIVADO, 0755, true);
    $r = editar(DIR_PRIVADO . '/indice.php', function (array &$ix) use ($uid, $otro, $c, $amigos) {
        $e = $ix[$uid][$otro] ?? null;
        if (!$e) $st = $amigos ? 'ok' : 'pend';
        elseif ($amigos || $e['st'] === 'ok') $st = 'ok';
        elseif ($e['st'] === 'pend') { if ($e['i'] === $uid) return 'espera'; $st = 'ok'; }      // contestar una solicitud es aceptarla
        else { if ($e['por'] !== $uid) return 'rechazada'; $st = 'ok'; }                       // quien rechazó puede reabrirla escribiendo
        $id = editar(conv_archivo($uid, $otro), function (array &$m) use ($uid, $c) {
            $id = ($m ? end($m)['id'] : 0) + 1;
            $m[] = ['id' => $id, 'de' => $uid, 't' => time(), 'c' => $c];
            if (count($m) > 500) array_splice($m, 0, count($m) - 500);
            return $id;
        });
        $i = $e['i'] ?? $uid;
        $ix[$uid][$otro] = $ix[$otro][$uid] = ['u' => $id, 'st' => $st, 'i' => $i, 't' => time()];
        return '';
    });
    $r === '' ? salir(200, ['ok' => 1]) : salir(409, ['error' => $r]);

case 'psol':
    exige($post);
    $otro = $s($json['a'] ?? ''); $op = $s($json['op'] ?? '');
    if (!in_array($op, ['aceptar', 'rechazar'], true)) salir(400, ['error' => 'datos']);
    $r = editar(DIR_PRIVADO . '/indice.php', function (array &$ix) use ($uid, $otro, $op) {
        $e = $ix[$uid][$otro] ?? null;
        if (!$e || $e['st'] !== 'pend' || $e['i'] === $uid) return false;
        $n = $op === 'aceptar' ? ['st' => 'ok'] : ['st' => 'no', 'por' => $uid];
        $ix[$uid][$otro] = $n + $e; $ix[$otro][$uid] = $n + $e;
        return true;
    });
    $r ? salir(200, ['ok' => 1]) : salir(409, ['error' => 'datos']);

// reacciones al teletipo: cada noticia tiene una clave (la calcula el navegador) y cinco símbolos; pulsar otra vez quita la tuya
case 'reaccion':
    exige($post && (puede($sala, $uid, 'jugar') || puede($sala, $uid, 'operar')));
    $k = $s($json['k'] ?? ''); $r = (int)($json['r'] ?? -1);
    if (!preg_match('/^[a-z0-9]{1,12}$/', $k) || $r < 0 || $r > 4) salir(400, ['error' => 'datos']);
    editar("$dir/reacciones.php", function (array &$d) use ($k, $r, $uid) {
        $l = $d[$k][$r] ?? [];
        $d[$k][$r] = in_array($uid, $l, true) ? array_values(array_diff($l, [$uid])) : [...$l, $uid];
        if (count($d) > 300) $d = array_slice($d, -300, null, true);
    });
    salir(200, ['ok' => 1]);

// ---------- perfiles de la gente de esta partida (solo lectura; se editan en la página de perfil) ----------
case 'perfiles':
    $l = [];
    foreach (array_keys($sala['personas']) as $id) $l[(string)$id] = perfil_de((string)$id);
    salir(200, $l);

// amigos: pedir, aceptar, rechazar o quitar. Solo se pide amistad a alguien de esta partida
case 'amigo':
    exige($post);
    $otro = $s($json['id'] ?? ''); $op = $s($json['op'] ?? '');
    if ($op === 'pedir' && !isset($sala['personas'][$otro])) salir(404, ['error' => 'cuenta']);
    $r = amistad($uid, $otro, $op);
    $r === '' || $r === 'ya' ? salir(200, ['ok' => 1, 'amigos' => amigos_de($uid)]) : salir(400, ['error' => $r]);

case 'personas':
    exige(puede($sala, $uid, 'gestionar'));
    $l = [];
    foreach ($sala['personas'] as $k => $p) $l[] = ['id' => (string)$k, 'nombre' => $p['nombre'], 'admin' => es_admin($sala, (string)$k),
        'permisos' => es_admin($sala, (string)$k) ? PERMISOS : $p['permisos'], 'vetado' => $p['vetado'], 'alta' => $p['alta']];
    salir(200, $l);

case 'persona':                                          // añade a la partida una cuenta que ya existe, por su nick
    exige($post && puede($sala, $uid, 'gestionar'));
    $permisos = array_values(array_intersect(PERMISOS, (array)($json['permisos'] ?? [])));
    if (in_array('gestionar', $permisos, true) && !es_admin($sala, $uid)) salir(403, ['error' => 'permiso']);
    $id = id_nick(trim($s($json['nombre'] ?? '')));
    $c = $id ? cuentas()[$id] : null;
    if (!$c || $c['bloqueada']) salir(404, ['error' => 'cuenta']);
    $ok = editar_sala($sid, function (array &$s) use ($id, $c, $permisos) {
        if (isset($s['personas'][$id])) return false;
        $s['personas'][$id] = persona_nueva(nick($c), $permisos);
        return true;
    });
    if ($ok) registrar($sid, $sala, $yo['nombre'], 'alta', nick($c));
    $ok ? salir(200, ['ok' => 1]) : salir(409, ['error' => 'existe']);

// código para unirse a la partida sin que el admin te añada; entra con los permisos fijados aquí (nunca «gestionar»)
case 'union':
    exige(puede($sala, $uid, 'gestionar'));
    if (!$post) salir(200, ['union' => $sala['union'] ?? null]);
    $u = empty($json['quitar']) ? ['codigo' => empty($json['nuevo']) && isset($sala['union']) ? $sala['union']['codigo'] : codigo_nuevo(),
        'permisos' => array_values(array_intersect(['jugar', 'operar', 'reiniciar'], (array)($json['permisos'] ?? [])))] : null;
    editar_sala($sid, function (array &$s) use ($u) { $s['union'] = $u; });
    registrar($sid, $sala, $yo['nombre'], $u ? 'union' : 'unionNo', $u ? implode(', ', $u['permisos']) : '');
    salir(200, ['union' => $u]);

// cambios sobre otra persona: nunca sobre el admin; solo el admin da o quita «gestionar»
case 'permisos':
case 'vetar':
    exige($post && puede($sala, $uid, 'gestionar'));
    $id = $s($json['id'] ?? '');
    if (!isset($sala['personas'][$id]) || es_admin($sala, $id) || $id === $uid) salir(403, ['error' => 'permiso']);
    $esAdmin = es_admin($sala, $uid);
    $r = editar_sala($sid, function (array &$s) use ($a, $id, $json, $esAdmin) {
        $p = &$s['personas'][$id];
        if (!$esAdmin && in_array('gestionar', $p['permisos'], true)) return false;   // un gestor no toca a otro gestor
        if ($a === 'permisos') {
            $nuevos = array_values(array_intersect(PERMISOS, (array)($json['permisos'] ?? [])));
            if (!$esAdmin && in_array('gestionar', $nuevos, true)) return false;
            $p['permisos'] = $nuevos;
        } else {
            $p['vetado'] = (bool)($json['vetado'] ?? true);  // el vetado pierde la sesión al momento: sesion() lo comprueba siempre
        }
        return true;
    });
    if ($r) registrar($sid, $sala, $yo['nombre'], $a === 'vetar' ? (($json['vetado'] ?? true) ? 'veto' : 'readmision') : $a, nombre_de($sala, $id)
        . ($a === 'permisos' ? ': ' . implode(', ', array_intersect(PERMISOS, (array)($json['permisos'] ?? []))) : ''));
    $r ? salir(200, ['ok' => 1]) : salir(403, ['error' => 'permiso']);

case 'clave':
    exige($post);
    if (!password_verify($s($json['actual'] ?? ''), $yo['hash'])) { registrar_fallo(); salir(403, ['error' => 'actual']); }
    if (strlen($s($json['nueva'] ?? '')) < 8) salir(400, ['error' => 'clave']);
    $ver = editar_cuenta($uid, function (array &$c) use ($json) {
        $c['hash'] = password_hash($s($json['nueva']), PASSWORD_DEFAULT);
        return ++$c['ver'];
    });
    poner_cookie(token_nuevo($sid, $uid, $ver), time() + DURACION);   // las demás sesiones de esta persona se cierran
    salir(200, ['ok' => 1]);

case 'copias':
    exige(puede($sala, $uid, 'reiniciar'));
    $l = [];
    foreach (glob("$dir/copias/*.php") ?: [] as $f) {
        $h = fopen($f, 'r'); fgets($h); $m = json_decode((string)fgets($h), true) ?: []; fclose($h);
        $l[] = ['id' => basename($f, '.php'), 't' => filemtime($f), 'kb' => round(filesize($f) / 1024, 1), 'seed' => $m['seed'] ?? null, 'ev' => $m['ev'] ?? null];
    }
    usort($l, fn($x, $y) => $y['t'] <=> $x['t']);
    salir(200, $l);

case 'restaurar':
    exige($post && puede($sala, $uid, 'reiniciar'));
    $id = $s($json['copia'] ?? '');
    if (!preg_match('/^(dia|antes)-[0-9-]+$/', $id) || !($c = leer_copia("$dir/copias/$id.php"))) salir(404, ['error' => 'copia']);
    editar("$dir/partida.php", function (array &$p) use ($dir, $c) {
        if ($p) copiar($dir, 'antes-' . date('Ymd-His'), $p);
        $gen = ($p['gen'] ?? 0) + 1;
        $p = $c[1];
        unset($p['fija'], $p['vq']);
        $p['gen'] = $gen;                               // otra generación: todos los navegadores recargan
        $p['reloj'] = [['t' => ms(), 'k' => tick_en($p['reloj'], (int)($c[0]['t'] ?? ms())), 'v' => 0]];   // en pausa, donde estaba al copiarla
    });
    registrar($sid, $sala, $yo['nombre'], 'restaurar', $id);
    salir(200, ['ok' => 1]);

// ---------- ajustes de la partida ----------
case 'ajustes':
    exige($post && puede($sala, $uid, 'gestionar'));
    $n = AJUSTES;
    foreach ($n as $k => $v) if (is_bool($v)) $n[$k] = (bool)($json[$k] ?? $v);
    $n['votoMin'] = max(0, min(1e9, (int)($json['votoMin'] ?? AJUSTES['votoMin'])));
    $n['chatSeg'] = max(3, min(3600, (int)($json['chatSeg'] ?? AJUSTES['chatSeg'])));
    $n['temporada'] = in_array($json['temporada'] ?? '', ['no', 'anios', 'fecha'], true) ? $json['temporada'] : 'no';
    $n['tempAnios'] = max(1, min(10, (int)($json['tempAnios'] ?? 1)));
    $n['tempFecha'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($json['tempFecha'] ?? '')) ? $json['tempFecha'] : '';
    if ($n['temporada'] === 'fecha' && $n['tempFecha'] === '') $n['temporada'] = 'no';
    $n['velEmpate'] = ($json['velEmpate'] ?? '') === 'rapida' ? 'rapida' : 'lenta';
    $n['velMax'] = in_array((int)($json['velMax'] ?? 0), array_slice(VELOCIDADES, 1), true) ? (int)$json['velMax'] : AJUSTES['velMax'];
    $n['votoModo'] = in_array($json['votoModo'] ?? '', ['uno', 'mayoria', 'conectados'], true) ? $json['votoModo'] : 'mayoria';
    $n['listaRetos'] = [];
    foreach (array_slice((array)($json['listaRetos'] ?? []), 0, 10) as $r) {
        if (!is_array($r) || !in_array($r['tipo'] ?? '', TIPOS_RETO, true) || !is_numeric($r['v'] ?? null)) continue;
        $id = preg_match('/^[a-z0-9]{1,12}$/', (string)($r['id'] ?? '')) ? (string)$r['id'] : bin2hex(random_bytes(4));
        $v = max(0, min(1e9, round(+$r['v'], 2)));
        $n['listaRetos'][] = ['id' => $id, 'tipo' => $r['tipo'], 'v' => $v == floor($v) ? (int)$v : $v];   // 11000, no 11000.0: así se ve si ha cambiado
    }
    editar_sala($sid, function (array &$s) use ($n) { $s['ajustes'] = $n; });
    $cambios = [];
    foreach ($n as $k => $v) if ($v !== ajustes($sala)[$k]) $cambios[] = $k;
    if ($cambios) registrar($sid, ['ajustes' => $n] + $sala, $yo['nombre'], 'ajustes', implode(', ', $cambios));
    salir(200, ['ok' => 1, 'aj' => $n]);

case 'registro':
    exige(puede($sala, $uid, 'gestionar'));
    salir(200, array_reverse(leer("$dir/registro.php")));

// ---------- notas en los valores ----------
case 'nota':
    exige($post && ajustes($sala)['notas'] && (puede($sala, $uid, 'jugar') || puede($sala, $uid, 'operar')));
    $sym = $s($json['sym'] ?? '');
    $x = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s($json['texto'] ?? '')) ?? '');
    if (!preg_match('/^[A-Z0-9]{2,6}$/', $sym) || mb_strlen($x) > 200) salir(400, ['error' => 'texto']);
    editar("$dir/notas.php", function (array &$n) use ($sym, $x, $yo) {
        if ($x === '') unset($n[$sym]); else $n[$sym] = ['x' => $x, 'n' => $yo['nombre'], 't' => time()];
        if (count($n) > 200) array_splice($n, 0, count($n) - 200);
    });
    salir(200, ['ok' => 1]);

// ---------- votaciones: una operación grande o subir el apalancamiento necesita el visto bueno de otra persona ----------
case 'votos':
    salir(200, array_reverse(votos_vivos(leer("$dir/votos.php"))));

case 'proponer':
    exige($post && ajustes($sala)['votos'] && puede($sala, $uid, 'operar'));
    $d = (array)($json['datos'] ?? []);
    if (($json['tipo'] ?? '') === 'lev') {
        $datos = ['l' => (float)($d['l'] ?? 0)];
        if ($datos['l'] < 1 || $datos['l'] > 10) salir(400, ['error' => 'datos']);
        $tipo = 'lev';
    } elseif (($json['tipo'] ?? '') === 'inm') {
        $ac = $s($d['a'] ?? ''); $x = datos_inm($ac, (array)($d['d'] ?? []));
        if (!$x) salir(400, ['error' => 'datos']);
        $datos = ['a' => $ac, 'd' => $x, 'v' => round((float)($d['v'] ?? 0), 2)];
        $tipo = 'inm';
    } else {
        $datos = datos_orden($d);
        if (!$datos) salir(400, ['error' => 'datos']);
        $tipo = 'orden';
    }
    // quién puede votar: los demás con permiso para operar (en modo «conectados», solo los que están ahora)
    $modo = ajustes($sala)['votoModo']; $pres = leer("$dir/presencia.php"); $elig = [];
    foreach ($sala['personas'] as $k => $p) if ((string)$k !== $uid && !$p['vetado'] && puede($sala, (string)$k, 'operar')
        && ($modo !== 'conectados' || time() - ($pres[$k]['t'] ?? 0) <= EN_LINEA)) $elig[] = (string)$k;
    $need = $modo === 'uno' ? 1 : intdiv(count($elig), 2) + 1;
    $id = editar("$dir/votos.php", function (array &$v) use ($uid, $yo, $tipo, $datos, $elig, $need) {
        $id = ($v ? end($v)['id'] : 0) + 1;
        $v[] = ['id' => $id, 'uid' => $uid, 'n' => $yo['nombre'], 't' => time(), 'tipo' => $tipo, 'd' => $datos, 'e' => $elig ? 'pend' : 'ok', 'por' => null,
                'elig' => $elig, 'need' => $need, 'si' => [], 'no' => []];
        if (count($v) > 100) array_splice($v, 0, count($v) - 100);
        return $id;
    });
    salir(200, ['ok' => 1, 'id' => $id]);

case 'votar':
case 'cumplida':
    exige($post && puede($sala, $uid, 'operar'));
    $id = (int)($json['id'] ?? 0); $si = (bool)($json['si'] ?? false);
    $r = editar("$dir/votos.php", function (array &$v) use ($a, $id, $si, $uid, $yo) {
        $v = votos_vivos($v);
        foreach ($v as &$x) {
            if ($x['id'] !== $id) continue;
            if ($a === 'votar') {                           // vota otra persona, y solo mientras está abierta
                if ($x['uid'] === $uid || $x['e'] !== 'pend') return false;
                if (isset($x['elig'])) {                    // por mayoría: cada uno vota una vez; decide en cuanto se alcanza o ya no se puede alcanzar
                    if (!in_array($uid, $x['elig'], true) || in_array($uid, [...$x['si'], ...$x['no']], true)) return false;
                    $x[$si ? 'si' : 'no'][] = $uid; $x['por'] = $yo['nombre']; $x['tv'] = time();
                    if (count($x['si']) >= $x['need']) $x['e'] = 'ok';
                    elseif (count($x['elig']) - count($x['no']) < $x['need']) $x['e'] = 'no';
                } else { $x['e'] = $si ? 'ok' : 'no'; $x['por'] = $yo['nombre']; $x['tv'] = time(); }   // propuestas de antes
            } else {                                        // quien la propuso avisa de que ya la ha hecho
                if ($x['uid'] !== $uid || $x['e'] !== 'ok') return false;
                $x['e'] = 'hecha';
            }
            return true;
        }
        return false;
    });
    $r ? salir(200, ['ok' => 1]) : salir(409, ['error' => 'voto']);
}
salir(404, ['error' => 'accion']);
