<?php
// Puerta de entrada: pide la contraseña y, si es correcta, sirve el juego (datos/juego.php) en modo partida compartida.
declare(strict_types=1);
require __DIR__ . '/datos/comun.php';

header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

if (isset($_GET['salir'])) {
    poner_cookie('', 1);
    header('Location: ./', true, 303);
    exit;
}

$en = !preg_match('/^es\b/i', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'es');
$tx = $en
    ? ['t' => 'Private game', 'p' => 'This game is shared by invitation. Enter the password to join.', 'c' => 'Password', 'b' => 'Enter',
       'mal' => 'Wrong password.', 'bloqueo' => 'Too many attempts. Try again in 15 minutes.', 'conf' => 'The password is not set yet: edit datos/config.php on the server.']
    : ['t' => 'Partida privada', 'p' => 'Esta partida se comparte por invitación. Escribe la contraseña para entrar.', 'c' => 'Contraseña', 'b' => 'Entrar',
       'mal' => 'La contraseña no es correcta.', 'bloqueo' => 'Demasiados intentos. Vuelve a probar dentro de 15 minutos.', 'conf' => 'Falta poner la contraseña: edita datos/config.php en el servidor.'];

$error = configurado() ? '' : 'conf';
if ($error === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $clave = $_POST['clave'] ?? '';
    if (bloqueado($ip)) {
        $error = 'bloqueo';
    } elseif (is_string($clave) && hash_equals(CLAVE, $clave)) {
        limpiar_fallos($ip);
        poner_cookie(token_nuevo(), time() + DURACION);
        header('Location: ./', true, 303);
        exit;
    } else {
        registrar_fallo($ip);
        sleep(1);
        $error = 'mal';
    }
}

if (autenticado()) {
    // juego.php es index.html con CABECERA delante, para que no se pueda abrir directamente aunque el servidor ignore .htaccess
    $html = substr((string)file_get_contents(__DIR__ . '/datos/juego.php'), strlen(CABECERA));
    echo str_replace('</head>', "<script>window.CORRO_SRV=1</script>\n</head>", $html);
    exit;
}
?><!DOCTYPE html>
<html lang="<?= $en ? 'en' : 'es' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Corro</title>
<meta name="theme-color" content="#10261F">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%2310261F'/%3E%3Cpath d='M22 10.5a8 8 0 1 0 0 11' fill='none' stroke='%23C8A24A' stroke-width='4' stroke-linecap='round'/%3E%3C/svg%3E">
<style>
@font-face{font-family:"Barlow";font-weight:400;font-display:swap;src:url(fonts/barlow-400.woff2) format("woff2")}
@font-face{font-family:"Barlow";font-weight:500;font-display:swap;src:url(fonts/barlow-500.woff2) format("woff2")}
@font-face{font-family:"Barlow Condensed";font-weight:600;font-display:swap;src:url(fonts/barlow-condensed-600.woff2) format("woff2")}
:root{--tapete:#10261F;--pizarra:#0A1A15;--hondo:#0D211B;--raya:#22433A;--tiza:#E9E6DA;--gris:#8FA79C;--laton:#C8A24A;--baja:#E8846F}
*{box-sizing:border-box}
html,body{height:100%}
body{margin:0;background:var(--tapete);color:var(--tiza);font:15px/1.5 "Barlow","Segoe UI",sans-serif;display:grid;place-items:center;padding:24px}
main{width:100%;max-width:360px;background:var(--pizarra);border:1px solid var(--raya);border-radius:6px;padding:32px 28px 28px}
.marca{display:flex;align-items:center;gap:12px;margin-bottom:22px}
h1{font:600 34px/1 "Barlow Condensed","Arial Narrow",sans-serif;margin:0;letter-spacing:.01em}
h2{font:600 20px/1.2 "Barlow Condensed","Arial Narrow",sans-serif;margin:0 0 6px}
p{margin:0 0 20px;color:var(--gris)}
label{display:block;font-weight:500;margin-bottom:6px}
input,button{font:500 16px "Barlow","Segoe UI",sans-serif;width:100%;border-radius:3px;padding:10px 12px}
input{color:var(--tiza);background:var(--hondo);border:1px solid var(--raya)}
input:focus{outline:none;border-color:var(--laton)}
button{margin-top:16px;cursor:pointer;background:var(--laton);color:var(--pizarra);border:0;font-weight:600}
button:hover{filter:brightness(1.08)}
:focus-visible{outline:2px solid var(--laton);outline-offset:2px}
.error{color:var(--baja);margin:12px 0 0}
</style>
</head>
<body>
<main>
  <div class="marca">
    <svg width="40" height="40" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="6" fill="#10261F"/><path d="M22 10.5a8 8 0 1 0 0 11" fill="none" stroke="#C8A24A" stroke-width="4" stroke-linecap="round"/></svg>
    <h1>Corro</h1>
  </div>
  <h2><?= $tx['t'] ?></h2>
  <p><?= $tx['p'] ?></p>
  <form method="post" action="./">
    <label for="clave"><?= $tx['c'] ?></label>
    <input id="clave" name="clave" type="password" autocomplete="current-password" required autofocus<?= $error === 'conf' ? ' disabled' : '' ?>>
    <button type="submit"<?= $error === 'conf' ? ' disabled' : '' ?>><?= $tx['b'] ?></button>
    <?php if ($error): ?><p class="error" role="alert"><?= $tx[$error] ?></p><?php endif ?>
  </form>
</main>
</body>
</html>
