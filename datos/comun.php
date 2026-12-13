<?php
// Código compartido por index.php y api.php. La carpeta datos/ no se sirve por web (ver datos/.htaccess).
declare(strict_types=1);

const DIR_DATOS = __DIR__;
const COOKIE = 'corro_sesion';
const DURACION = 365 * 86400;          // la sesión dura un año en cada navegador
const CABECERA = "<?php exit; ?>\n";   // los archivos de datos son .php: aunque el servidor ignore .htaccess, no se ven

if (is_file(__DIR__ . '/config.php')) require __DIR__ . '/config.php';

function configurado(): bool
{
    return defined('CLAVE') && defined('SECRETO') && strlen(CLAVE) >= 8 && CLAVE !== 'cambia-esto' && strlen(SECRETO) >= 32;
}

// la cookie lleva su caducidad firmada con una clave que depende de la contraseña: cambiar la contraseña cierra todas las sesiones
function clave_firma(): string
{
    return hash('sha256', SECRETO . "\0" . CLAVE, true);
}

function token_nuevo(): string
{
    $exp = (string)(time() + DURACION);
    return $exp . '.' . hash_hmac('sha256', $exp, clave_firma());
}

function autenticado(): bool
{
    if (!configurado()) return false;
    $t = $_COOKIE[COOKIE] ?? '';
    if (!is_string($t) || !preg_match('/^(\d{1,12})\.([0-9a-f]{64})$/', $t, $m)) return false;
    if ((int)$m[1] < time()) return false;
    return hash_equals(hash_hmac('sha256', $m[1], clave_firma()), $m[2]);
}

function es_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function poner_cookie(string $valor, int $caduca): void
{
    setcookie(COOKIE, $valor, ['expires' => $caduca, 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Lax']);
}

// ---------- límite de intentos: 8 fallos seguidos bloquean esa IP 15 minutos ----------
const INTENTOS = DIR_DATOS . '/intentos.php';

function intentos_editar(callable $f): mixed
{
    $h = fopen(INTENTOS, 'c+');
    if (!$h) return null;
    flock($h, LOCK_EX);
    $txt = stream_get_contents($h);
    $d = json_decode(substr($txt ?: '', strlen(CABECERA)), true) ?: [];
    foreach ($d as $ip => $v) if (time() - $v[1] > 900) unset($d[$ip]);   // se olvidan los fallos viejos
    $r = $f($d);
    ftruncate($h, 0);
    rewind($h);
    fwrite($h, CABECERA . json_encode($d));
    flock($h, LOCK_UN);
    fclose($h);
    return $r;
}

function bloqueado(string $ip): bool
{
    return (bool)intentos_editar(fn(array &$d) => ($d[$ip][0] ?? 0) >= 8);
}

function registrar_fallo(string $ip): void
{
    intentos_editar(function (array &$d) use ($ip) { $d[$ip] = [($d[$ip][0] ?? 0) + 1, time()]; });
}

function limpiar_fallos(string $ip): void
{
    intentos_editar(function (array &$d) use ($ip) { unset($d[$ip]); });
}
