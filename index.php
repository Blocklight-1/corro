<?php
// Puerta de entrada. Cada persona tiene una cuenta (se registra con una invitación de un solo uso que da el Dev),
// entra con su usuario y contraseña y elige una de sus partidas, se une a otra con un código o crea una si la cuenta puede.
// Con una partida elegida sirve el juego (datos/juego.php).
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
    'entrar' => 'Sign in', 'pEntrar' => 'Use your Corro account.', 'registro' => 'Create an account', 'pRegistro' => 'You need an invitation code from the Dev. Each code works once.',
    'usuario' => 'User', 'clave' => 'Password', 'clave2' => 'Repeat the password', 'invitacion' => 'Invitation code', 'bEntrar' => 'Sign in', 'bRegistro' => 'Create account',
    'aRegistro' => 'I have an invitation', 'aEntrar' => 'I already have an account', 'salir' => 'Sign out',
    'mis' => 'My games', 'pMis' => 'Choose a game to play.', 'ninguna' => 'You aren’t in any game yet. Ask an admin to add you, or join with a game code.',
    'unirse' => 'Join with a code', 'codigo' => 'Game code', 'bUnirse' => 'Join', 'crear' => 'Create a game', 'pCrear' => 'You will be the game’s admin.',
    'partida' => 'Game name', 'tema' => 'Theme', 'desc' => 'Description (optional)', 'descPh' => 'e.g. Only banks, long term', 'bCrear' => 'Create game', 'admin' => 'admin',
    'mal' => 'Wrong user or password.', 'bloqueo' => 'Too many attempts. Try again in 15 minutes.', 'invitacionMal' => 'That invitation code is not valid or has been used.',
    'conf' => 'The server is not configured yet: fill in datos/config.php.', 'nomPartida' => 'The game name must be 3 to 40 letters, numbers or spaces.',
    'nomUsuario' => 'The user name must be 2 to 24 letters, numbers or spaces.', 'corta' => 'The password must be at least 8 characters.',
    'distintas' => 'The passwords don’t match.', 'existe' => 'There is already a game with that name.', 'cuentaExiste' => 'That user name is taken.',
    'codigoMal' => 'That game code is not valid.', 'vetado' => 'You were banned from that game.', 'noCrear' => 'Your account can’t create games.',
    'scn' => ['normal' => 'Normal market', 'crash87' => 'Black Monday', 'crisis08' => 'Financial crisis', 'bubble' => 'Tech bubble'],
] : [
    'entrar' => 'Entrar', 'pEntrar' => 'Con tu cuenta de Corro.', 'registro' => 'Crear una cuenta', 'pRegistro' => 'Necesitas un código de invitación que da el Dev. Cada código sirve una sola vez.',
    'usuario' => 'Usuario', 'clave' => 'Contraseña', 'clave2' => 'Repite la contraseña', 'invitacion' => 'Código de invitación', 'bEntrar' => 'Entrar', 'bRegistro' => 'Crear cuenta',
    'aRegistro' => 'Tengo una invitación', 'aEntrar' => 'Ya tengo cuenta', 'salir' => 'Salir',
    'mis' => 'Mis partidas', 'pMis' => 'Elige una partida para jugar.', 'ninguna' => 'Todavía no estás en ninguna partida. Pide a su admin que te añada o únete con el código de una partida.',
    'unirse' => 'Unirse con un código', 'codigo' => 'Código de la partida', 'bUnirse' => 'Unirse', 'crear' => 'Crear una partida', 'pCrear' => 'Serás su admin.',
    'partida' => 'Nombre de la partida', 'tema' => 'Temática', 'desc' => 'Descripción (opcional)', 'descPh' => 'Por ejemplo: solo bancos, a largo plazo', 'bCrear' => 'Crear partida', 'admin' => 'admin',
    'mal' => 'El usuario o la contraseña no son correctos.', 'bloqueo' => 'Demasiados intentos. Vuelve a probar dentro de 15 minutos.',
    'invitacionMal' => 'Ese código de invitación no vale o ya se ha usado.', 'conf' => 'Falta configurar el servidor: rellena datos/config.php.',
    'nomPartida' => 'El nombre de la partida debe tener de 3 a 40 letras, números o espacios.',
    'nomUsuario' => 'El usuario debe tener de 2 a 24 letras, números o espacios.', 'corta' => 'La contraseña debe tener al menos 8 caracteres.',
    'distintas' => 'Las dos contraseñas no coinciden.', 'existe' => 'Ya hay una partida con ese nombre.', 'cuentaExiste' => 'Ese usuario ya existe.',
    'codigoMal' => 'Ese código de partida no vale.', 'vetado' => 'Te han vetado en esa partida.', 'noCrear' => 'Tu cuenta no puede crear partidas.',
    'scn' => ['normal' => 'Mercado normal', 'crash87' => 'Lunes negro', 'crisis08' => 'Crisis financiera', 'bubble' => 'Burbuja tecnológica'],
];

$error = configurado() ? '' : 'conf';
$campo = fn(string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
$entrar = function (string $sid, string $uid, int $ver) {     // deja la sesión abierta, con partida elegida o «-»
    poner_cookie(token_nuevo($sid, $uid, $ver), time() + DURACION);
    header('Location: ./', true, 303);
    exit;
};
$yo = sesion_cuenta();
$accion = $_SERVER['REQUEST_METHOD'] === 'POST' && $error === '' ? $campo('accion') : '';

if (!$yo && in_array($accion, ['entrar', 'registro'], true)) {
    if (bloqueado()) $error = 'bloqueo';
    elseif ($accion === 'entrar') {
        // el mismo mensaje si no existe el usuario o la contraseña no vale, para no revelar qué cuentas hay
        $id = id_cuenta($campo('usuario'));
        $c = $id ? cuentas()[$id] : null;
        if ($c && !$c['bloqueada'] && password_verify($clave, $c['hash'])) { limpiar_fallos(); $entrar('-', $id, $c['ver']); }
        registrar_fallo();                                       // espera 1 s: tarda lo mismo exista o no la cuenta
        $error = 'mal';
    } elseif (!nombre_valido($campo('usuario'), 2, 24)) $error = 'nomUsuario';
    elseif (strlen($clave) < 8) $error = 'corta';
    elseif ($clave !== ($_POST['clave2'] ?? null)) $error = 'distintas';
    else {
        $r = registrar_cuenta(strtoupper($campo('invitacion')), $campo('usuario'), $clave);
        if ($r === 'invitacion') { registrar_fallo(); $error = 'invitacionMal'; }
        elseif ($r === 'existe') $error = 'cuentaExiste';
        else { limpiar_fallos(); $entrar('-', (string)id_cuenta($campo('usuario')), 1); }
    }
} elseif ($yo && $accion === 'elegir') {
    $sid = $campo('sala');
    if (isset(salas_de($yo[1])[$sid])) $entrar($sid, $yo[1], $yo[2]['ver']);
} elseif ($yo && $accion === 'unirse') {
    if (bloqueado()) $error = 'bloqueo';
    else {
        $codigo = strtoupper($campo('codigo'));
        $sid = null;
        foreach (leer(DIR_SALAS . '/indice.php') as $x) {
            $u = sala((string)$x)['union'] ?? null;
            if ($u && $codigo !== '' && hash_equals($u['codigo'], $codigo)) $sid = (string)$x;
        }
        if (!$sid) { registrar_fallo(); $error = 'codigoMal'; }
        else {
            $r = editar_sala($sid, function (array &$s) use ($yo) {
                $p = $s['personas'][$yo[1]] ?? null;
                if ($p) return $p['vetado'] ? 'vetado' : '';     // un vetado no vuelve a entrar con el código
                $s['personas'][$yo[1]] = persona_nueva($yo[2]['nombre'], $s['union']['permisos']);
                return 'nueva';
            });
            if ($r === 'vetado') $error = 'vetado';
            else {
                if ($r === 'nueva') registrar($sid, sala($sid), $yo[2]['nombre'], 'unido');
                $entrar($sid, $yo[1], $yo[2]['ver']);
            }
        }
    }
} elseif ($yo && $accion === 'crear') {
    if (!$yo[2]['crear']) $error = 'noCrear';
    elseif (!nombre_valido($campo('partida'), 3, 40)) $error = 'nomPartida';
    else {
        $tema = in_array($campo('tema'), ESCENARIOS, true) ? $campo('tema') : 'normal';
        $desc = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F<>"\'`&]+/u', ' ', $campo('desc')) ?? ''), 0, 200);
        $sid = crear_sala($campo('partida'), $tema, $desc, $yo[1], $yo[2]['nombre']);
        if (!$sid) $error = 'existe';
        else $entrar($sid, $yo[1], $yo[2]['ver']);
    }
}

if (!isset($_GET['partidas']) && sesion()) {
    // juego.php es index.html con CABECERA delante, para que no se pueda abrir directamente aunque el servidor ignore .htaccess
    $html = substr((string)file_get_contents(__DIR__ . '/datos/juego.php'), strlen(CABECERA));
    echo str_replace('</head>', "<script>window.CORRO_SRV=1</script>\n</head>", $html);
    exit;
}
$val = fn(string $k) => h($campo($k));
$off = $error === 'conf' ? ' disabled' : '';
$err = $error ? '<p class="error" role="alert">' . $T[$error] . '</p>' : '';
cabeza($en);
if ($yo):
    $mias = salas_de($yo[1]); ?>
  <h2><?= $T['mis'] ?></h2>
  <p><?= $mias ? $T['pMis'] : $T['ninguna'] ?></p>
  <div class="partidas">
<?php foreach ($mias as $sid => $s): ?>
    <form method="post" action="./"><input type="hidden" name="accion" value="elegir"><input type="hidden" name="sala" value="<?= h($sid) ?>">
      <button><?= h($s['nombre']) ?><small><?= $T['scn'][$s['tema']] ?? '' ?><?= $s['admin'] === $yo[1] ? ' · ' . $T['admin'] : '' ?></small></button></form>
<?php endforeach ?>
  </div>
  <?= in_array($accion, ['unirse', 'crear'], true) ? $err : '' ?>
  <h2><?= $T['unirse'] ?></h2>
  <form method="post" action="./?partidas">
    <input type="hidden" name="accion" value="unirse">
    <label for="codigo"><?= $T['codigo'] ?></label>
    <input id="codigo" name="codigo" required maxlength="20" autocomplete="off" spellcheck="false">
    <button type="submit"><?= $T['bUnirse'] ?></button>
  </form>
<?php if ($yo[2]['crear']): ?>
  <h2><?= $T['crear'] ?></h2>
  <p><?= $T['pCrear'] ?></p>
  <form method="post" action="./?partidas">
    <input type="hidden" name="accion" value="crear">
    <label for="partida"><?= $T['partida'] ?></label>
    <input id="partida" name="partida" required minlength="3" maxlength="40" autocomplete="off" value="<?= $val('partida') ?>">
    <label for="tema"><?= $T['tema'] ?></label>
    <select id="tema" name="tema">
      <?php foreach ($T['scn'] as $k => $n): ?><option value="<?= $k ?>"<?= $campo('tema') === $k ? ' selected' : '' ?>><?= $n ?></option><?php endforeach ?>
    </select>
    <label for="desc"><?= $T['desc'] ?></label>
    <input id="desc" name="desc" maxlength="200" autocomplete="off" placeholder="<?= $T['descPh'] ?>" value="<?= $val('desc') ?>">
    <button type="submit"><?= $T['bCrear'] ?></button>
  </form>
<?php endif ?>
  <a class="cambio" href="?salir"><?= $T['salir'] ?> (<?= h($yo[2]['nombre']) ?>)</a>
<?php elseif (!isset($_GET['registro'])): ?>
  <h2><?= $T['entrar'] ?></h2>
  <p><?= $T['pEntrar'] ?></p>
  <form method="post" action="./">
    <input type="hidden" name="accion" value="entrar">
    <label for="usuario"><?= $T['usuario'] ?></label>
    <input id="usuario" name="usuario" required maxlength="24" autocomplete="username" value="<?= $val('usuario') ?>" autofocus<?= $off ?>>
    <label for="clave"><?= $T['clave'] ?></label>
    <?= campo_clave('clave', 'clave', 'required autocomplete="current-password"' . $off, $en) ?>
    <button type="submit"<?= $off ?>><?= $T['bEntrar'] ?></button>
    <?= $err ?>
  </form>
  <a class="cambio" href="?registro"><?= $T['aRegistro'] ?></a>
<?php else: ?>
  <h2><?= $T['registro'] ?></h2>
  <p><?= $T['pRegistro'] ?></p>
  <form method="post" action="./?registro">
    <input type="hidden" name="accion" value="registro">
    <label for="invitacion"><?= $T['invitacion'] ?></label>
    <input id="invitacion" name="invitacion" required maxlength="20" autocomplete="off" spellcheck="false" value="<?= $val('invitacion') ?>" autofocus<?= $off ?>>
    <label for="usuario"><?= $T['usuario'] ?></label>
    <input id="usuario" name="usuario" required minlength="2" maxlength="24" autocomplete="username" value="<?= $val('usuario') ?>"<?= $off ?>>
    <label for="clave"><?= $T['clave'] ?></label>
    <?= campo_clave('clave', 'clave', 'required minlength="8" autocomplete="new-password"' . $off, $en) ?>
    <label for="clave2"><?= $T['clave2'] ?></label>
    <?= campo_clave('clave2', 'clave2', 'required minlength="8" autocomplete="new-password"' . $off, $en) ?>
    <button type="submit"<?= $off ?>><?= $T['bRegistro'] ?></button>
    <?= $err ?>
  </form>
  <a class="cambio" href="./"><?= $T['aEntrar'] ?></a>
<?php endif ?>
<?php pie($en);
