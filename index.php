<?php
// Puerta de entrada: para jugar hay que saber el nombre de la partida y tener usuario en ella.
// Para crear una partida hace falta el código Dev (datos/config.php). Con sesión, sirve el juego (datos/juego.php).
declare(strict_types=1);
require __DIR__ . '/datos/comun.php';
require __DIR__ . '/datos/vista.php';

if (isset($_GET['dev'])) { require __DIR__ . '/datos/dev.php'; exit; }   // panel Dev

header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

if (isset($_GET['salir'])) {
    poner_cookie('', 1);
    header('Location: ./', true, 303);
    exit;
}

$en = !preg_match('/^es\b/i', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'es');
$T = $en ? [
    'entrar' => 'Join a game', 'pEntrar' => 'Enter the game name and the user the game’s admin gave you.',
    'crear' => 'Create a game', 'pCrear' => 'You need the Dev code. You will be the game’s admin: you add the players and decide what each one can do.',
    'partida' => 'Game name', 'usuario' => 'User', 'clave' => 'Password', 'clave2' => 'Repeat the password', 'dev' => 'Dev code',
    'tema' => 'Theme', 'desc' => 'Description (optional)', 'descPh' => 'e.g. Only banks, long term', 'bEntrar' => 'Enter', 'bCrear' => 'Create game',
    'aCrear' => 'Create a new game', 'aEntrar' => 'I already have a game',
    'mal' => 'Wrong game, user or password.', 'bloqueo' => 'Too many attempts. Try again in 15 minutes.', 'devMal' => 'The Dev code is not correct.',
    'conf' => 'The server is not configured yet: fill in datos/config.php.', 'nomPartida' => 'The game name must be 3 to 40 letters, numbers or spaces.',
    'nomUsuario' => 'The user name must be 2 to 24 letters, numbers or spaces.', 'corta' => 'The password must be at least 8 characters.',
    'distintas' => 'The passwords don’t match.', 'existe' => 'There is already a game with that name.',
    'scn' => ['normal' => 'Normal market', 'crash87' => 'Black Monday', 'crisis08' => 'Financial crisis', 'bubble' => 'Tech bubble'],
] : [
    'entrar' => 'Entrar en una partida', 'pEntrar' => 'Escribe el nombre de la partida y el usuario que te ha dado su admin.',
    'crear' => 'Crear una partida', 'pCrear' => 'Necesitas el código Dev. Serás el admin de la partida: añades a los jugadores y decides qué puede hacer cada uno.',
    'partida' => 'Nombre de la partida', 'usuario' => 'Usuario', 'clave' => 'Contraseña', 'clave2' => 'Repite la contraseña', 'dev' => 'Código Dev',
    'tema' => 'Temática', 'desc' => 'Descripción (opcional)', 'descPh' => 'Por ejemplo: solo bancos, a largo plazo', 'bEntrar' => 'Entrar', 'bCrear' => 'Crear partida',
    'aCrear' => 'Crear una partida nueva', 'aEntrar' => 'Ya tengo partida',
    'mal' => 'La partida, el usuario o la contraseña no son correctos.', 'bloqueo' => 'Demasiados intentos. Vuelve a probar dentro de 15 minutos.',
    'devMal' => 'El código Dev no es correcto.', 'conf' => 'Falta configurar el servidor: rellena datos/config.php.',
    'nomPartida' => 'El nombre de la partida debe tener de 3 a 40 letras, números o espacios.',
    'nomUsuario' => 'El usuario debe tener de 2 a 24 letras, números o espacios.', 'corta' => 'La contraseña debe tener al menos 8 caracteres.',
    'distintas' => 'Las dos contraseñas no coinciden.', 'existe' => 'Ya hay una partida con ese nombre.',
    'scn' => ['normal' => 'Mercado normal', 'crash87' => 'Lunes negro', 'crisis08' => 'Crisis financiera', 'bubble' => 'Burbuja tecnológica'],
];

$modo = isset($_GET['crear']) ? 'crear' : 'entrar';
$error = configurado() ? '' : 'conf';
$campo = fn(string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$entrar = function (string $sid, string $uid, int $ver) {
    limpiar_fallos();
    poner_cookie(token_nuevo($sid, $uid, $ver), time() + DURACION);
    header('Location: ./', true, 303);
    exit;
};

if ($error === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $modo = $campo('accion') === 'crear' ? 'crear' : 'entrar';
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    if (bloqueado()) {
        $error = 'bloqueo';
    } elseif ($modo === 'entrar') {
        // se busca la partida y la persona; el mismo mensaje para todo error, para no revelar qué partidas o usuarios existen
        $sid = id_sala($campo('partida'));
        $s = $sid ? sala($sid) : null;
        $uid = null;
        foreach ($s['personas'] ?? [] as $k => $p) if (minus($p['nombre']) === minus($campo('usuario'))) $uid = (string)$k;
        $p = $uid ? $s['personas'][$uid] : null;
        if ($p && !$p['vetado'] && password_verify($clave, $p['hash'])) $entrar($sid, $uid, $p['ver']);
        registrar_fallo();                                   // espera 1 s: tarda lo mismo exista o no la partida
        $error = 'mal';
    } else {
        if (!hash_equals(DEV_CODIGO, $campo('dev'))) { registrar_fallo(); $error = 'devMal'; }
        elseif (!nombre_valido($campo('partida'), 3, 40)) $error = 'nomPartida';
        elseif (!nombre_valido($campo('usuario'), 2, 24)) $error = 'nomUsuario';
        elseif (strlen($clave) < 8) $error = 'corta';
        elseif ($clave !== ($_POST['clave2'] ?? null)) $error = 'distintas';
        else {
            $tema = in_array($campo('tema'), ESCENARIOS, true) ? $campo('tema') : 'normal';
            $desc = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F<>"\'`&]+/u', ' ', $campo('desc')) ?? ''), 0, 200);
            $sid = crear_sala($campo('partida'), $tema, $desc, $campo('usuario'), $clave);
            if (!$sid) $error = 'existe';
            else $entrar($sid, sala($sid)['admin'], 1);
        }
    }
}

if (sesion()) {
    // juego.php es index.html con CABECERA delante, para que no se pueda abrir directamente aunque el servidor ignore .htaccess
    $html = substr((string)file_get_contents(__DIR__ . '/datos/juego.php'), strlen(CABECERA));
    echo str_replace('</head>', "<script>window.CORRO_SRV=1</script>\n</head>", $html);
    exit;
}
$val = fn(string $k) => h($campo($k));
$off = $error === 'conf' ? ' disabled' : '';
?><?php cabeza($en); ?>
<?php if ($modo === 'entrar'): ?>
  <h2><?= $T['entrar'] ?></h2>
  <p><?= $T['pEntrar'] ?></p>
  <form method="post" action="./">
    <input type="hidden" name="accion" value="entrar">
    <label for="partida"><?= $T['partida'] ?></label>
    <input id="partida" name="partida" required maxlength="40" autocomplete="off" value="<?= $val('partida') ?>" autofocus<?= $off ?>>
    <label for="usuario"><?= $T['usuario'] ?></label>
    <input id="usuario" name="usuario" required maxlength="24" autocomplete="username" value="<?= $val('usuario') ?>"<?= $off ?>>
    <label for="clave"><?= $T['clave'] ?></label>
    <?= campo_clave('clave', 'clave', 'required autocomplete="current-password"' . $off, $en) ?>
    <button type="submit"<?= $off ?>><?= $T['bEntrar'] ?></button>
    <?php if ($error): ?><p class="error" role="alert"><?= $T[$error] ?></p><?php endif ?>
  </form>
  <a class="cambio" href="?crear"><?= $T['aCrear'] ?></a>
<?php else: ?>
  <h2><?= $T['crear'] ?></h2>
  <p><?= $T['pCrear'] ?></p>
  <form method="post" action="./?crear">
    <input type="hidden" name="accion" value="crear">
    <label for="dev"><?= $T['dev'] ?></label>
    <?= campo_clave('dev', 'dev', 'required autocomplete="off" autofocus' . $off, $en) ?>
    <label for="partida"><?= $T['partida'] ?></label>
    <input id="partida" name="partida" required minlength="3" maxlength="40" autocomplete="off" value="<?= $val('partida') ?>"<?= $off ?>>
    <label for="tema"><?= $T['tema'] ?></label>
    <select id="tema" name="tema"<?= $off ?>>
      <?php foreach ($T['scn'] as $k => $n): ?><option value="<?= $k ?>"<?= $campo('tema') === $k ? ' selected' : '' ?>><?= $n ?></option><?php endforeach ?>
    </select>
    <label for="desc"><?= $T['desc'] ?></label>
    <input id="desc" name="desc" maxlength="200" autocomplete="off" placeholder="<?= $T['descPh'] ?>" value="<?= $val('desc') ?>"<?= $off ?>>
    <label for="usuario"><?= $T['usuario'] ?></label>
    <input id="usuario" name="usuario" required minlength="2" maxlength="24" autocomplete="username" value="<?= $val('usuario') ?>"<?= $off ?>>
    <label for="clave"><?= $T['clave'] ?></label>
    <?= campo_clave('clave', 'clave', 'required minlength="8" autocomplete="new-password"' . $off, $en) ?>
    <label for="clave2"><?= $T['clave2'] ?></label>
    <?= campo_clave('clave2', 'clave2', 'required minlength="8" autocomplete="new-password"' . $off, $en) ?>
    <button type="submit"<?= $off ?>><?= $T['bCrear'] ?></button>
    <?php if ($error): ?><p class="error" role="alert"><?= $T[$error] ?></p><?php endif ?>
  </form>
  <a class="cambio" href="./"><?= $T['aEntrar'] ?></a>
<?php endif ?>
<?php pie($en);
