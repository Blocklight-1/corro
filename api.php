<?php
// API de la partida compartida. Todas las peticiones llevan la cookie de sesión y la cabecera X-Corro: 1.
//   GET  ?a=estado                 partida, sala y quién soy
//   GET  ?a=pulso&j=0|1            "sigo aquí" (j=1: estoy jugando); devuelve versión, turno, conectados y último mensaje
//   POST ?a=guardar&base=N         guarda el estado (cuerpo JSON). 409 si otro guardó antes, 423 si otro tiene el turno
//   GET  ?a=diario | ?a=mensajes | ?a=personas | ?a=copias
//   POST ?a=mensaje | ?a=persona | ?a=permisos | ?a=vetar | ?a=clave | ?a=restaurar   (cuerpo JSON)
//   GET  ?a=votos | ?a=registro | ?a=union    POST ?a=ajustes | ?a=nota | ?a=proponer | ?a=votar | ?a=cumplida | ?a=union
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
if (!$ses) salir(401, ['error' => 'auth']);
// cabecera propia: obliga a que la petición venga de la propia página (otra web no puede añadirla sin permiso CORS)
if (($_SERVER['HTTP_X_CORRO'] ?? '') !== '1') salir(400, ['error' => 'cabecera']);
[$sid, $uid, $sala, $yo] = $ses;
$dir = dir_sala($sid);
$a = (string)($_GET['a'] ?? '');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$cuerpo = $post ? (string)file_get_contents('php://input') : '';
$json = $post && $a !== 'guardar' ? (json_decode($cuerpo, true) ?: []) : [];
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
    foreach ($sala['personas'] as $k => $p) if (!$p['vetado']) $g[] = ['n' => $p['nombre'], 'p' => es_admin($sala, (string)$k) ? PERMISOS : $p['permisos'], 'antes' => $p['antes'] ?? []];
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

// ---------- partida: CABECERA, metadatos {v,t,u,d,e} en una línea y el estado ----------
const META_VACIA = ['v' => 0];
function meta_partida(string $f): array
{
    $h = @fopen($f, 'r');
    if (!$h) return META_VACIA;
    flock($h, LOCK_SH);
    fgets($h);
    $m = json_decode((string)fgets($h), true);
    fclose($h);
    return is_array($m) ? $m : META_VACIA;
}

// copias: CABECERA, metadatos y el estado comprimido con gzip al máximo (unas 6 veces menos que el original)
function copiar(string $dir, string $nombre, array $meta, string $estado): void
{
    $f = "$dir/copias/$nombre.php";
    escribir_atomico($f, CABECERA . json_encode($meta, JSON_UNESCAPED_UNICODE) . "\n" . gzencode($estado, 9));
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
    $estado = @gzdecode(substr($txt, $n + 1));
    return $estado === false ? null : [json_decode(substr($txt, 0, $n), true) ?: [], $estado];
}

// escribe una versión nueva de la partida: diario, copia del día y copia previa si se reinicia
function guardar_partida(string $dir, array $sala, string $uid, int $base, string $estado, array $meta, bool $reinicio): array
{
    $f = "$dir/partida.php";
    $cerrojo = fopen("$f.lock", 'c');
    flock($cerrojo, LOCK_EX);
    $previa = meta_partida($f);
    $actual = (int)$previa['v'];
    if ($base !== $actual) salir(409, ['v' => $actual]);
    if ($reinicio && $actual > 0) {
        $txt = (string)file_get_contents($f);
        copiar($dir, 'antes-' . date('Ymd-His'), $previa, substr($txt, strpos($txt, "\n", strlen(CABECERA)) + 1));
    }
    $nueva = ['v' => $actual + 1, 't' => time(), 'u' => $uid, 'd' => $meta['d'] ?? null, 'e' => $meta['e'] ?? null];
    if (!escribir_atomico($f, CABECERA . json_encode($nueva) . "\n" . $estado)) salir(500, ['error' => 'escritura']);
    if (!is_file("$dir/copias/dia-" . date('Y-m-d') . '.php')) copiar($dir, 'dia-' . date('Y-m-d'), $nueva, $estado);
    flock($cerrojo, LOCK_UN);
    fclose($cerrojo);

    // diario: los guardados seguidos de la misma persona (con menos de 30 min entre uno y otro) son una sola sesión
    editar("$dir/diario.php", function (array &$d) use ($uid, $sala, $previa, $nueva, $reinicio) {
        $i = count($d) - 1;
        if (!$reinicio && $i >= 0 && $d[$i]['uid'] === $uid && time() - $d[$i]['t1'] < 1800 && empty($d[$i]['r'])) {
            $d[$i]['t1'] = time(); $d[$i]['d1'] = $nueva['d']; $d[$i]['e1'] = $nueva['e'];
        } else {
            $d[] = ['uid' => $uid, 'n' => nombre_de($sala, $uid), 't0' => time(), 't1' => time(), 'r' => $reinicio ? 1 : 0,
                    'd0' => $reinicio ? $nueva['d'] : ($previa['d'] ?? $nueva['d']), 'e0' => $reinicio ? $nueva['e'] : ($previa['e'] ?? $nueva['e']),
                    'd1' => $nueva['d'], 'e1' => $nueva['e']];
            if (count($d) > 300) array_splice($d, 0, count($d) - 300);
        }
    });
    return $nueva;
}

switch ($a) {
case 'estado':
    $h = @fopen("$dir/partida.php", 'r');
    $v = 0; $estado = 'null';
    if ($h) { flock($h, LOCK_SH); fgets($h); $v = (int)(json_decode((string)fgets($h), true)['v'] ?? 0); $estado = stream_get_contents($h) ?: 'null'; fclose($h); }
    // «visto»: la última vez que esta persona tuvo la partida delante, para el resumen de lo que ha pasado desde entonces
    $info = json_encode(['v' => $v, 'sala' => sala_publica($sala), 'yo' => yo_publico($sala, $uid), 'gente' => gente($sala),
                         'visto' => (int)(leer("$dir/presencia.php")[$uid]['vis'] ?? 0)], JSON_UNESCAPED_UNICODE);
    salir(200, substr($info, 0, -1) . ',"state":' . $estado . '}');

case 'pulso':
    $quiere = ($_GET['j'] ?? '0') === '1' && (puede($sala, $uid, 'jugar'));
    $delante = ($_GET['vis'] ?? '0') === '1';
    $turno = editar("$dir/presencia.php", function (array &$p) use ($uid, $quiere, $delante) {
        $otro = turno_de($p, $uid);                     // las entradas viejas se quedan: el panel Dev las usa como última conexión
        $p[$uid] = ['t' => time(), 'j' => $quiere && !$otro, 'vis' => $delante ? time() : ($p[$uid]['vis'] ?? 0)];
        return $otro;
    });
    $aj = ajustes($sala);
    $pend = 0; $aprobadas = 0;                         // propuestas que puedo votar y propuestas mías ya aprobadas
    if ($aj['votos'] && !$aj['carteras'] && puede($sala, $uid, 'operar'))
        foreach (votos_vivos(leer("$dir/votos.php")) as $x) {
            if ($x['e'] === 'pend' && $x['uid'] !== $uid) $pend++;
            if ($x['e'] === 'ok' && $x['uid'] === $uid) $aprobadas++;
        }
    $msgs = leer("$dir/mensajes.php");
    $men = 0;                                           // menciones a mí en los mensajes que aún no he leído
    if ($aj['menciones']) {
        $visto = (int)($_GET['m'] ?? 0);
        foreach ($msgs as $x) if ($x['id'] > $visto && $x['uid'] !== $uid && preg_match('/@' . preg_quote($yo['nombre'], '/') . '(?![\p{L}\p{N}])/iu', $x['x'])) $men++;
    }
    $conectados = [];
    foreach (presencia($sid) as $k => $v) if ($k !== $uid && time() - $v['t'] <= 45 && !($sala['personas'][$k]['vetado'] ?? true)) $conectados[] = nombre_de($sala, (string)$k);
    salir(200, ['v' => (int)meta_partida("$dir/partida.php")['v'], 'turno' => $turno ? nombre_de($sala, $turno) : null,
                'conectados' => $conectados, 'msg' => $msgs ? end($msgs)['id'] : 0, 'yo' => yo_publico($sala, $uid),
                'aj' => $aj, 'gente' => gente($sala), 'votos' => $pend, 'votosOk' => $aprobadas, 'men' => $men, 'notas' => $aj['notas'] ? leer("$dir/notas.php") : []]);

case 'guardar':
    exige($post);
    exige(puede($sala, $uid, 'jugar') || puede($sala, $uid, 'operar') || puede($sala, $uid, 'reiniciar'));
    if (strlen($cuerpo) > 40_000_000) salir(413, ['error' => 'grande']);
    if ($cuerpo === '' || $cuerpo[0] !== '{' || !(function_exists('json_validate') ? json_validate($cuerpo, 512) : json_decode($cuerpo, null, 512) !== null))
        salir(400, ['error' => 'json']);
    // el juego no abre partidas con estos caracteres (podrían colarse como HTML): si se guardasen, nadie podría jugarla
    if (preg_match('/[<>`&\']|\\\\"|\\\\u00(?:22|26|27|3c|3e|60)/i', $cuerpo)) salir(400, ['error' => 'json']);
    $otro = turno_de(presencia($sid), $uid);
    if ($otro) salir(423, ['turno' => nombre_de($sala, $otro)]);
    // reiniciar = partida nueva, archivo cargado o semilla distinta: hace falta permiso y antes se guarda una copia
    $semilla = fn(string $j) => preg_match('/"seed":"([^"]*)"/', $j, $m) ? $m[1] : '';
    $reinicio = ($_SERVER['HTTP_X_CORRO_RESET'] ?? '') === '1';
    if (!$reinicio && is_file("$dir/partida.php")) {
        $h = fopen("$dir/partida.php", 'r'); fgets($h); fgets($h); $ini = (string)fread($h, 2_000_000); fclose($h);
        $s0 = $semilla($ini);
        $reinicio = $s0 !== '' && $s0 !== $semilla($cuerpo);
    }
    exige(!$reinicio || puede($sala, $uid, 'reiniciar') || !is_file("$dir/partida.php"));
    $meta = json_decode((string)($_SERVER['HTTP_X_CORRO_META'] ?? ''), true);
    $meta = ['d' => is_numeric($meta['d'] ?? null) ? +$meta['d'] : null, 'e' => is_numeric($meta['e'] ?? null) ? round(+$meta['e'], 2) : null];
    $n = guardar_partida($dir, $sala, $uid, (int)($_GET['base'] ?? -1), str_replace("\n", '', $cuerpo), $meta, $reinicio);
    if ($reinicio && $n['v'] > 1) registrar($sid, $sala, $yo['nombre'], 'reinicio');
    salir(200, ['v' => $n['v']]);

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
        $l[] = ['id' => basename($f, '.php'), 't' => filemtime($f), 'kb' => round(filesize($f) / 1024), 'd' => $m['d'] ?? null, 'e' => $m['e'] ?? null,
                'n' => isset($m['u']) ? nombre_de($sala, (string)$m['u']) : null];
    }
    usort($l, fn($x, $y) => $y['t'] <=> $x['t']);
    salir(200, $l);

case 'restaurar':
    exige($post && puede($sala, $uid, 'reiniciar'));
    $id = $s($json['copia'] ?? '');
    if (!preg_match('/^(dia|antes)-[0-9-]+$/', $id) || !($c = leer_copia("$dir/copias/$id.php"))) salir(404, ['error' => 'copia']);
    if ($otro = turno_de(presencia($sid), $uid)) salir(423, ['turno' => nombre_de($sala, $otro)]);
    $n = guardar_partida($dir, $sala, $uid, (int)meta_partida("$dir/partida.php")['v'], $c[1], ['d' => $c[0]['d'] ?? null, 'e' => $c[0]['e'] ?? null], true);
    registrar($sid, $sala, $yo['nombre'], 'restaurar', $id);
    salir(200, ['v' => $n['v']]);

// ---------- ajustes de la partida ----------
case 'ajustes':
    exige($post && puede($sala, $uid, 'gestionar'));
    $n = AJUSTES;
    foreach ($n as $k => $v) if (is_bool($v)) $n[$k] = (bool)($json[$k] ?? $v);
    $n['votoMin'] = max(0, min(1e9, (int)($json['votoMin'] ?? AJUSTES['votoMin'])));
    $n['chatSeg'] = max(3, min(3600, (int)($json['chatSeg'] ?? AJUSTES['chatSeg'])));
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
    } else {
        $datos = ['side' => $d['side'] ?? '', 'sym' => $s($d['sym'] ?? ''), 'q' => (int)($d['q'] ?? 0), 'type' => $d['type'] ?? '',
                  'px' => round((float)($d['px'] ?? 0), 2), 'tif' => ($d['tif'] ?? '') === 'day' ? 'day' : 'gtc', 'v' => round((float)($d['v'] ?? 0), 2)];
        if (!in_array($datos['side'], ['buy', 'sell'], true) || !preg_match('/^[A-Z0-9]{2,6}$/', $datos['sym']) || $datos['q'] < 1 || $datos['q'] > 1e9
            || !in_array($datos['type'], ['mkt', 'lim', 'stop', 'moo', 'moc'], true)) salir(400, ['error' => 'datos']);
        $tipo = 'orden';
    }
    $id = editar("$dir/votos.php", function (array &$v) use ($uid, $yo, $tipo, $datos) {
        $id = ($v ? end($v)['id'] : 0) + 1;
        $v[] = ['id' => $id, 'uid' => $uid, 'n' => $yo['nombre'], 't' => time(), 'tipo' => $tipo, 'd' => $datos, 'e' => 'pend', 'por' => null];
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
                $x['e'] = $si ? 'ok' : 'no'; $x['por'] = $yo['nombre']; $x['tv'] = time();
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
