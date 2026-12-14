<?php
// Corro, hecho por Blocklight. Contacto: pepelacor847 (arroba) gmail.com
// Código compartido por index.php y api.php. La carpeta datos/ no se sirve por web (ver datos/.htaccess) y,
// por si el servidor ignorase .htaccess, todos los archivos de datos empiezan por CABECERA y no muestran nada.
//
// datos/cuentas.php                cuentas: usuario para entrar (no cambia), nick que ven los demás, contraseña cifrada, si crea partidas, si está bloqueada
// datos/amigos.php                 amistades (mutuas) y solicitudes pendientes de cada cuenta
// datos/privado/claves.php        llave pública de cada cuenta y su llave privada cifrada con la clave del chat (el servidor no puede abrirla)
// datos/privado/indice.php        conversaciones privadas de cada cuenta: último mensaje, estado de la solicitud y quién la abrió
// datos/privado/<a>-<b>.php       mensajes privados entre dos cuentas, cifrados en el navegador
// datos/perfiles.php              perfil de cada cuenta: color, frase, valor favorito, estilo, ciudad y quién ve cada apartado
// datos/invitaciones.php           códigos de un solo uso para registrarse (los crea el Dev)
// datos/salas/indice.php           nombre de partida en minúsculas -> id
// datos/salas/<id>/sala.php        nombre, temática, código de unión, personas (cuenta -> permisos y veto)
// datos/salas/<id>/partida.php     la partida: semilla, escenario, reloj común y registro de órdenes
// datos/salas/<id>/diario.php      quién jugó, cuándo y con qué resultado
// datos/salas/<id>/resultados.php  patrimonio de cada cartera al cierre de cada día, confirmado por dos cuentas
// datos/salas/<id>/mensajes.php    notas entre jugadores
// datos/salas/<id>/presencia.php   quién tiene la partida abierta y qué velocidad vota
// datos/salas/<id>/notas.php       una nota por valor
// datos/salas/<id>/votos.php       propuestas de operaciones grandes y sus votos
// datos/salas/<id>/registro.php    lo que han hecho el admin, los gestores y el Dev
// datos/salas/<id>/copias/         copias de seguridad comprimidas
declare(strict_types=1);
ini_set('display_errors', '0');        // los errores van al registro del servidor, nunca a la página (enseñarían rutas)

const DIR_DATOS = __DIR__;
const DIR_SALAS = __DIR__ . '/salas';
const COOKIE = 'corro_sesion';
const DURACION = 365 * 86400;          // la sesión dura un año en cada navegador
const CABECERA = "<?php exit; ?>\n";
const PERMISOS = ['jugar', 'operar', 'reiniciar', 'gestionar'];
const ESCENARIOS = ['normal', 'crash87', 'crisis08', 'bubble'];
// ajustes de cada partida, que cambia su admin (o quien tenga «gestionar») en Sala > Ajustes
const AJUSTES = ['resumen' => true, 'votos' => false, 'votoMin' => 5000, 'votoLev' => true, 'avisos' => true, 'notas' => true,
                 'retos' => true, 'listaRetos' => [], 'registro' => true, 'pestana' => true, 'menciones' => true,
                 'chatLento' => false, 'chatSeg' => 30, 'chat' => true, 'actividad' => true, 'sistema' => true, 'apuestas' => true,
                 'temporada' => 'no', 'tempAnios' => 1, 'tempFecha' => '', 'velEmpate' => 'rapida', 'votoModo' => 'mayoria'];
const TIPOS_RETO = ['indice', 'objetivo', 'suelo', 'diversificar'];

if (is_file(__DIR__ . '/config.php')) require __DIR__ . '/config.php';

function configurado(): bool
{
    return defined('SECRETO') && strlen(SECRETO) >= 32;
}

// ---------- archivos de datos (JSON tras CABECERA), siempre con cerrojo ----------
function leer(string $f, mixed $porDefecto = []): mixed
{
    $h = @fopen($f, 'r');
    if (!$h) return $porDefecto;
    flock($h, LOCK_SH);
    $txt = stream_get_contents($h);
    fclose($h);
    $d = json_decode(substr((string)$txt, strlen(CABECERA)), true);
    return $d ?? $porDefecto;
}

function escribir_atomico(string $f, string $contenido): bool
{
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $contenido) === false) return false;
    if (!rename($tmp, $f)) { @unlink($tmp); return false; }
    return true;
}

// lee, modifica y guarda un archivo de datos sin que otra petición lo pise a la vez
function editar(string $f, callable $cambio, mixed $porDefecto = []): mixed
{
    $cerrojo = fopen($f . '.lock', 'c');
    flock($cerrojo, LOCK_EX);
    $d = leer($f, $porDefecto);
    $r = $cambio($d);
    escribir_atomico($f, CABECERA . json_encode($d, JSON_UNESCAPED_UNICODE));
    flock($cerrojo, LOCK_UN);
    fclose($cerrojo);
    return $r;
}

// ---------- nombres ----------
function minus(string $s): string { return mb_strtolower(trim($s), 'UTF-8'); }
// letras, números, espacios y - _ . : nada que pueda colarse como HTML
function nombre_valido(string $s, int $min, int $max): bool
{
    $s = trim($s);
    return (bool)preg_match('/^[\p{L}\p{N}][\p{L}\p{N} _.\-]*$/u', $s) && mb_strlen($s) >= $min && mb_strlen($s) <= $max;
}

// ---------- salas ----------
function dir_sala(string $id): string { return DIR_SALAS . '/' . $id; }
function sala(string $id): ?array
{
    if (!preg_match('/^[a-f0-9]{16}$/', $id)) return null;
    $s = leer(dir_sala($id) . '/sala.php', null);
    return is_array($s) ? $s : null;
}
function id_sala(string $nombre): ?string { return leer(DIR_SALAS . '/indice.php')[minus($nombre)] ?? null; }

function crear_sala(string $nombre, string $tema, string $desc, string $uid, string $admin): ?string
{
    @mkdir(DIR_SALAS, 0755, true);
    $id = bin2hex(random_bytes(8));
    $libre = editar(DIR_SALAS . '/indice.php', function (array &$ind) use ($nombre, $id) {
        if (isset($ind[minus($nombre)])) return false;
        $ind[minus($nombre)] = $id;
        return true;
    });
    if (!$libre) return null;
    mkdir(dir_sala($id) . '/copias', 0755, true);
    escribir_atomico(dir_sala($id) . '/sala.php', CABECERA . json_encode([
        'nombre' => trim($nombre), 'tema' => $tema, 'desc' => $desc, 'creada' => time(), 'admin' => $uid,
        'personas' => [$uid => persona_nueva($admin, PERMISOS)],
    ], JSON_UNESCAPED_UNICODE));
    return $id;
}

// una persona de una partida es una cuenta con sus permisos en ella; el nombre se copia porque no cambia
function persona_nueva(string $nombre, array $permisos): array
{
    return ['nombre' => $nombre, 'permisos' => array_values(array_intersect(PERMISOS, $permisos)), 'vetado' => false, 'alta' => time()];
}

// ---------- cuentas ----------
const F_CUENTAS = DIR_DATOS . '/cuentas.php';
const F_INVITACIONES = DIR_DATOS . '/invitaciones.php';
function cuentas(): array { return leer(F_CUENTAS); }
function nick(array $c): string { return $c['nick'] ?? $c['nombre']; }      // las cuentas de antes del nick usan su usuario
function nick_libre(array $cuentas, string $nick, string $salvo = ''): bool
{
    foreach ($cuentas as $id => $c) if ((string)$id !== $salvo && minus(nick($c)) === minus($nick)) return false;
    return true;
}
function id_nick(string $nick): ?string
{
    foreach (cuentas() as $id => $c) if (minus(nick($c)) === minus($nick)) return (string)$id;
    return null;
}
function id_cuenta(string $nombre): ?string
{
    foreach (cuentas() as $id => $c) if (minus($c['nombre']) === minus($nombre)) return (string)$id;
    return null;
}
// registro con un código de invitación de un solo uso: se gasta y se crea la cuenta a la vez
function registrar_cuenta(string $codigo, string $nombre, string $nick, string $clave): string
{
    $uid = 'u' . bin2hex(random_bytes(4));   // con letra delante: PHP convertiría a número una clave solo de cifras
    return editar(F_INVITACIONES, function (array &$inv) use ($codigo, $nombre, $nick, $clave, $uid) {
        if (!isset($inv[$codigo]) || $inv[$codigo]['usada']) return 'invitacion';
        $hecho = editar(F_CUENTAS, function (array &$c) use ($nombre, $nick, $clave, $uid) {
            foreach ($c as $x) if (minus($x['nombre']) === minus($nombre)) return 'existe';
            if (!nick_libre($c, $nick)) return 'nickExiste';
            $c[$uid] = ['nombre' => trim($nombre), 'nick' => trim($nick), 'hash' => password_hash($clave, PASSWORD_DEFAULT), 'ver' => 1, 'alta' => time(),
                        'crear' => false, 'bloqueada' => false];
            return '';
        });
        if ($hecho !== '') return $hecho;
        $inv[$codigo]['usada'] = $uid;
        $inv[$codigo]['tu'] = time();
        return '';
    });
}
function editar_cuenta(string $uid, callable $cambio): mixed
{
    return editar(F_CUENTAS, function (array &$c) use ($uid, $cambio) { return isset($c[$uid]) ? $cambio($c[$uid]) : null; });
}
// partidas en las que está una cuenta (sin vetar)
// shortcut: recorre todas las salas en cada consulta, vale para decenas de partidas; si hubiera cientos, guardar un índice por cuenta
function salas_de(string $uid): array
{
    $l = [];
    foreach (leer(DIR_SALAS . '/indice.php') as $sid) {
        $s = sala((string)$sid);
        if ($s && isset($s['personas'][$uid]) && !$s['personas'][$uid]['vetado']) $l[(string)$sid] = $s;
    }
    return $l;
}
// ---------- amigos: la amistad es mutua; una solicitud espera a que la otra persona la acepte ----------
const F_AMIGOS = DIR_DATOS . '/amigos.php';
const EN_LINEA = 8;                    // segundos sin pulso: ya no cuenta como conectado
const F_PERFILES = DIR_DATOS . '/perfiles.php';
const COLORES = ['laton', 'sube', 'baja', 'cielo', 'lila', 'tiza'];
const ESTILOS = ['largo', 'especula', 'dividendos', 'indice', 'cortos'];
// privacidad del perfil: cada apartado lo ve todo el mundo, quien comparte partida o es amigo, solo los amigos o nadie
const NIVELES = ['todos', 'comp', 'amigos', 'nadie'];
const PRIV_DEFECTO = ['pres' => 'todos', 'res' => 'comp', 'cartera' => 'amigos'];
// el perfil de una cuenta con todos sus campos; los de antes guardaban la cartera como sí o no (sí era «la ve la partida»)
function perfil_de(string $uid): array
{
    $p = (leer(F_PERFILES)[$uid] ?? []) + ['color' => 'laton', 'frase' => '', 'fav' => '', 'estilo' => '', 'ciudad' => '', 'priv' => []];
    if (isset($p['cartera']) && !isset($p['priv']['cartera'])) $p['priv']['cartera'] = $p['cartera'] ? 'comp' : 'nadie';
    unset($p['cartera']);
    $p['priv'] += PRIV_DEFECTO;
    return $p;
}
// guarda lo que llega de un formulario; lo que no es válido se queda como estaba
function guardar_perfil(string $uid, array $in): array
{
    $t = fn(string $k, int $max) => mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', is_string($in[$k] ?? null) ? $in[$k] : '') ?? ''), 0, $max);
    $p = perfil_de($uid);
    $fav = strtoupper($t('fav', 8));
    $p = ['color' => in_array($in['color'] ?? '', COLORES, true) ? $in['color'] : $p['color'], 'frase' => $t('frase', 140),
          'fav' => preg_match('/^[A-Z0-9]{0,8}$/', $fav) ? $fav : $p['fav'], 'estilo' => in_array($in['estilo'] ?? '', ESTILOS, true) ? $in['estilo'] : '',
          'ciudad' => $t('ciudad', 40), 'priv' => $p['priv']];
    foreach (PRIV_DEFECTO as $k => $_) if (in_array($in['priv_' . $k] ?? '', NIVELES, true)) $p['priv'][$k] = $in['priv_' . $k];
    editar(F_PERFILES, function (array &$d) use ($uid, $p) { $d[$uid] = $p; });
    return $p;
}
// qué relación tiene quien mira con el dueño del perfil: 'yo', 'amigos', 'comp' (comparten partida) o 'todos'
function relacion(string $quien, string $de): string
{
    if ($quien === $de) return 'yo';
    if (in_array($quien, amigos_de($de)['a'], true)) return 'amigos';
    return array_intersect_key(salas_de($quien), salas_de($de)) ? 'comp' : 'todos';
}
function puede_ver(string $nivel, string $rel): bool
{
    return $rel === 'yo' || $nivel === 'todos' || $nivel === 'comp' && $rel !== 'todos' || $nivel === 'amigos' && $rel === 'amigos';
}
// resultados de cada partida: un patrimonio vale cuando lo mandan dos cuentas distintas con la misma cifra para el mismo día de juego
// (cada navegador calcula las carteras de todos, así que nadie puede inventarse el suyo)
function resultados(string $sid): array { return leer(dir_sala($sid) . '/resultados.php'); }
function apuntar_resultados(string $sid, array $sala, string $quien, int $gen, float $t, array $carteras): void
{
    editar(dir_sala($sid) . '/resultados.php', function (array &$r) use ($sala, $quien, $gen, $t, $carteras) {
        if (($r['gen'] ?? 0) !== $gen) {
            if (($r['gen'] ?? 0) > $gen) return;           // llega de una partida anterior
            $r = ['gen' => $gen, 'acc' => []];             // partida nueva: se empieza de cero
        }
        foreach ($carteras as $uid => $e) {
            if (!isset($sala['personas'][$uid]) || !is_numeric($e) || !is_finite(+$e) || +$e < 0 || +$e > 1e12) continue;
            $a = &$r['acc'][$uid];
            $a['p'] = ['t' => $t, 'e' => round(+$e, 2)];  // el último que ha llegado, pendiente de confirmar
            $k = $t . '|' . number_format(+$e, 2, '.', '');
            $a['r'][$k][$quien] = 1;
            if (count($a['r'][$k]) >= 2 && $t >= ($a['ok']['t'] ?? 0)) $a['ok'] = ['t' => $t, 'e' => round(+$e, 2)];
            if (count($a['r']) > 40) $a['r'] = array_slice($a['r'], -40, null, true);
            unset($a);
        }
    });
}
/** @return array{a:string[],r:string[],e:string[]}  amigos, solicitudes recibidas y enviadas */
function amigos_de(string $uid): array
{
    $d = leer(F_AMIGOS);
    $e = [];
    foreach ($d as $k => $x) if (isset($x['r'][$uid])) $e[] = (string)$k;
    return ['a' => array_map('strval', array_keys($d[$uid]['a'] ?? [])), 'r' => array_map('strval', array_keys($d[$uid]['r'] ?? [])), 'e' => $e];
}
// pedir (si el otro ya me lo pidió, es aceptar), aceptar, rechazar o quitar. Devuelve '' si ha cambiado algo
function amistad(string $uid, string $otro, string $op): string
{
    $c = cuentas();
    if ($otro === $uid || !isset($c[$otro]) || !in_array($op, ['pedir', 'aceptar', 'rechazar', 'quitar'], true)) return 'datos';
    return editar(F_AMIGOS, function (array &$d) use ($uid, $otro, $op) {
        if ($op === 'pedir' && isset($d[$uid]['r'][$otro])) $op = 'aceptar';
        if ($op === 'pedir') {
            if (isset($d[$uid]['a'][$otro])) return 'ya';
            if (isset($d[$otro]['r'][$uid])) return '';      // ya estaba pedida
            if (count($d[$otro]['r'] ?? []) >= 50) return 'lleno';
            $d[$otro]['r'][$uid] = time();
        } elseif ($op === 'aceptar') {
            if (!isset($d[$uid]['r'][$otro])) return 'datos';
            unset($d[$uid]['r'][$otro]);
            $d[$uid]['a'][$otro] = $d[$otro]['a'][$uid] = time();
        } elseif ($op === 'rechazar') {
            unset($d[$uid]['r'][$otro]);
        } else {                                      // quitar: también anula una solicitud que yo envié
            unset($d[$uid]['a'][$otro], $d[$otro]['a'][$uid], $d[$otro]['r'][$uid]);
        }
        return '';
    });
}
// ---------- chat privado: los mensajes llegan ya cifrados; aquí solo se guardan y se controla quién puede escribir a quién ----------
const DIR_PRIVADO = DIR_DATOS . '/privado';
function conv_archivo(string $a, string $b): string { $x = [$a, $b]; sort($x); return DIR_PRIVADO . '/' . implode('-', $x) . '.php'; }

// ¿tiene esta cuenta alguna partida abierta ahora? Devuelve los ids de esas salas
function conectado_en(string $uid): array
{
    $l = [];
    foreach (salas_de($uid) as $sid => $s) if (time() - (leer(dir_sala((string)$sid) . '/presencia.php')[$uid]['t'] ?? 0) <= EN_LINEA) $l[] = (string)$sid;
    return $l;
}

// cambia el nick y lo pone en todas sus partidas; el anterior se guarda para que su cartera siga siendo suya
function cambiar_nick(string $uid, string $nuevo): bool
{
    $viejo = editar(F_CUENTAS, function (array &$c) use ($uid, $nuevo) {
        if (!isset($c[$uid]) || !nick_libre($c, $nuevo, $uid)) return null;
        $v = nick($c[$uid]);
        $c[$uid]['nick'] = trim($nuevo);
        return $v;
    });
    if ($viejo === null) return false;
    foreach (leer(DIR_SALAS . '/indice.php') as $sid) editar_sala((string)$sid, function (array &$s) use ($uid, $nuevo, $viejo) {
        if (!isset($s['personas'][$uid])) return;               // también en las que está vetado, por si lo readmiten
        $p = &$s['personas'][$uid];
        $p['nombre'] = trim($nuevo);
        $p['antes'] = array_slice(array_values(array_unique([...($p['antes'] ?? []), $viejo])), -10);
    });
    return true;
}
function codigo_nuevo(): string { return strtoupper(bin2hex(random_bytes(5))); }   // 10 caracteres, fácil de dictar

function editar_sala(string $id, callable $cambio): mixed
{
    return editar(dir_sala($id) . '/sala.php', $cambio, null);
}

// ---------- sesión: cookie firmada con partida elegida («-» si ninguna), cuenta y versión (cambiar la contraseña la anula) ----------
function firma(string $datos): string { return hash_hmac('sha256', $datos, SECRETO); }

function token_nuevo(string $sid, string $uid, int $ver): string
{
    $d = $sid . '.' . $uid . '.' . $ver . '.' . (time() + DURACION);
    return $d . '.' . firma($d);
}

/** @return array{0:string,1:string,2:array}|null  [id sala o «-», id cuenta, cuenta] */
function sesion_cuenta(): ?array
{
    if (!configurado()) return null;
    $t = $_COOKIE[COOKIE] ?? '';
    if (!is_string($t) || !preg_match('/^([a-f0-9]{16}|-)\.(u[a-f0-9]{8})\.(\d{1,9})\.(\d{1,12})\.([a-f0-9]{64})$/', $t, $m)) return null;
    if ((int)$m[4] < time() || !hash_equals(firma("$m[1].$m[2].$m[3].$m[4]"), $m[5])) return null;
    $c = cuentas()[$m[2]] ?? null;
    if (!$c || $c['bloqueada'] || $c['ver'] !== (int)$m[3]) return null;
    return [$m[1], $m[2], $c];
}

/** @return array{0:string,1:string,2:array,3:array}|null  [id sala, id cuenta, sala, persona en la sala con los datos de su cuenta] */
function sesion(): ?array
{
    $c = sesion_cuenta();
    if (!$c || $c[0] === '-') return null;
    $s = sala($c[0]);
    $p = $s['personas'][$c[1]] ?? null;
    if (!$p || $p['vetado']) return null;                // vetar echa al momento
    return [$c[0], $c[1], $s, $p + $c[2]];
}

function ajustes(array $s): array { return array_merge(AJUSTES, $s['ajustes'] ?? []); }

// registro de lo que hacen el admin, los gestores y el Dev. Lo del Dev se apunta siempre; lo demás, si la partida lo tiene activado
function registrar(string $sid, array $sala, string $quien, string $accion, string $sobre = '', bool $dev = false): void
{
    if (!$dev && !ajustes($sala)['registro']) return;
    editar(dir_sala($sid) . '/registro.php', function (array &$r) use ($quien, $accion, $sobre, $dev) {
        $r[] = ['t' => time(), 'q' => $quien, 'dev' => $dev ? 1 : 0, 'a' => $accion, 's' => $sobre];
        if (count($r) > 300) array_splice($r, 0, count($r) - 300);
    });
}

function es_admin(array $s, string $uid): bool { return $s['admin'] === $uid; }
function puede(array $s, string $uid, string $permiso): bool
{
    return es_admin($s, $uid) || in_array($permiso, $s['personas'][$uid]['permisos'] ?? [], true);
}

function es_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

// ---------- panel Dev: hacen falta DEV_ACCESO y DEV_PANEL; la sesión dura 2 horas ----------
const COOKIE_DEV = 'corro_dev';
const DURACION_DEV = 7200;
function dev_configurado(): bool { return configurado() && defined('DEV_ACCESO') && strlen(DEV_ACCESO) >= 8 && defined('DEV_PANEL') && strlen(DEV_PANEL) >= 4; }
// cambiar cualquiera de los dos códigos cierra las sesiones del panel
function firma_dev(string $exp): string { return firma('dev.' . DEV_ACCESO . '.' . DEV_PANEL . '.' . $exp); }
function dev_token(): string { $e = (string)(time() + DURACION_DEV); return $e . '.' . firma_dev($e); }
function es_dev(): bool
{
    if (!dev_configurado()) return false;
    $t = $_COOKIE[COOKIE_DEV] ?? '';
    return is_string($t) && preg_match('/^(\d{1,12})\.([a-f0-9]{64})$/', $t, $m) && (int)$m[1] >= time()
        && hash_equals(firma_dev($m[1]), $m[2]);
}
function cookie_dev(string $valor, int $caduca): void
{
    setcookie(COOKIE_DEV, $valor, ['expires' => $caduca, 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Strict']);
}

function borrar_carpeta(string $d): void
{
    foreach (glob($d . '/{,.}*', GLOB_BRACE) ?: [] as $f) {
        if (in_array(basename($f), ['.', '..'], true)) continue;
        is_dir($f) ? borrar_carpeta($f) : @unlink($f);
    }
    @rmdir($d);
}

function poner_cookie(string $valor, int $caduca): void
{
    setcookie(COOKIE, $valor, ['expires' => $caduca, 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Lax']);
}

// ---------- límite de intentos: 8 fallos (contraseña, invitación, código de partida o códigos Dev) bloquean esa IP 15 minutos ----------
function intentos(callable $f): mixed
{
    return editar(DIR_DATOS . '/intentos.php', function (array &$d) use ($f) {
        foreach ($d as $ip => $v) if (time() - $v[1] > 900) unset($d[$ip]);
        return $f($d);
    });
}
function ip(): string { return $_SERVER['REMOTE_ADDR'] ?? ''; }
function bloqueado(): bool { $ip = ip(); return (bool)intentos(fn(array &$d) => ($d[$ip][0] ?? 0) >= 8); }
function registrar_fallo(): void { $ip = ip(); intentos(function (array &$d) use ($ip) { $d[$ip] = [($d[$ip][0] ?? 0) + 1, time()]; }); sleep(1); }
function limpiar_fallos(): void { $ip = ip(); intentos(function (array &$d) use ($ip) { unset($d[$ip]); }); }
