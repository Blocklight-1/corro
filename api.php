<?php
// Guarda la partida compartida. Cada guardado sube la versión; si alguien guarda partiendo de una versión
// que ya no es la última (porque el otro jugador guardó antes), se rechaza con 409 y el navegador carga la del servidor.
//   GET  api.php          -> {"v":N,"state":{...}|null}
//   GET  api.php?v        -> {"v":N}
//   POST api.php?base=N   (cuerpo: el estado en JSON) -> {"v":N+1} o 409 {"v":actual}
declare(strict_types=1);
require __DIR__ . '/datos/comun.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function salir(int $codigo, string $json): never
{
    http_response_code($codigo);
    echo $json;
    exit;
}

if (!autenticado()) salir(401, '{"error":"auth"}');
// cabecera propia: obliga a que la petición venga de la propia página (otra web no puede añadirla sin permiso CORS)
if (($_SERVER['HTTP_X_CORRO'] ?? '') !== '1') salir(400, '{"error":"cabecera"}');

const PARTIDA = DIR_DATOS . '/partida.php';

// formato de partida.php: CABECERA, una línea {"v":N,"t":fecha} y el estado en JSON
function version(): int
{
    $h = @fopen(PARTIDA, 'r');
    if (!$h) return 0;
    fgets($h);
    $m = json_decode((string)fgets($h), true);
    fclose($h);
    return (int)($m['v'] ?? 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['v'])) salir(200, '{"v":' . version() . '}');
    $h = @fopen(PARTIDA, 'r');
    if (!$h) salir(200, '{"v":0,"state":null}');
    flock($h, LOCK_SH);
    fgets($h);
    $m = json_decode((string)fgets($h), true);
    $estado = stream_get_contents($h);
    fclose($h);
    salir(200, '{"v":' . (int)($m['v'] ?? 0) . ',"state":' . ($estado !== '' ? $estado : 'null') . '}');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') salir(405, '{"error":"metodo"}');

$cuerpo = file_get_contents('php://input');
if ($cuerpo === false || strlen($cuerpo) > 40_000_000) salir(413, '{"error":"grande"}');
$valido = $cuerpo !== '' && $cuerpo[0] === '{'
    && (function_exists('json_validate') ? json_validate($cuerpo, 512) : json_decode($cuerpo, null, 512) !== null);
if (!$valido) salir(400, '{"error":"json"}');
$base = (int)($_GET['base'] ?? -1);

// el cerrojo evita que dos guardados simultáneos se pisen
$cerrojo = fopen(DIR_DATOS . '/partida.lock', 'c');
flock($cerrojo, LOCK_EX);
$actual = version();
if ($base !== $actual) salir(409, '{"v":' . $actual . '}');
$nueva = $actual + 1;
$tmp = PARTIDA . '.tmp';
if (file_put_contents($tmp, CABECERA . json_encode(['v' => $nueva, 't' => time()]) . "\n" . str_replace("\n", '', $cuerpo)) === false
    || !rename($tmp, PARTIDA)) salir(500, '{"error":"escritura"}');
salir(200, '{"v":' . $nueva . '}');
