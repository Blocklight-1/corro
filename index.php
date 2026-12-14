<?php
// Corro, hecho por Blocklight. Contacto: pepelacor847 (arroba) gmail.com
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
    'amigos' => 'Friends', 'pAmigos' => 'Your friends can see when you are online and add you to their games.', 'solic' => 'Want to be your friend',
    'bAceptar' => 'Accept', 'bRechazar' => 'Decline', 'enviadas' => 'Requests you sent', 'bAnular' => 'Cancel', 'bQuitar' => 'Remove',
    'conEn' => 'Online in “%s”', 'con' => 'Online', 'descon' => 'Offline', 'anadirA' => 'Add to “%s”', 'pedirAmigo' => 'Add a friend by nick',
    'bPedir' => 'Send request', 'okPedida' => 'Request sent.', 'okAmigo' => 'Done.', 'okAnadido' => 'Your friend is now in the game.',
    'noNick' => 'Nobody has that nick.', 'sinAmigos' => 'No friends yet. Add them here by nick, or from the player list inside a game.',
    'lleno' => 'That person has too many pending requests.', 'yaEsta' => 'Your friend is already in that game.',
    'abandonar' => 'Leave a game', 'pAbandonar' => 'You stop seeing it in your list. To come back, someone has to add you again or you join with a code. Your portfolio stays as it was.',
    'bAbandonar' => 'Leave game', 'confAbandonar' => 'Leave this game?', 'okAbandona' => 'You left the game.', 'adminNo' => 'You are the admin: hand over the admin role before leaving.',
    'tuNick' => 'That nick is yours.', 'yaAmigos' => 'You are already friends.', 'amigoMal' => 'That couldn’t be done. Reload the page and try again.',
    'mis' => 'My games', 'pMis' => 'Choose a game to play.', 'ninguna' => 'You aren’t in any game yet. Ask an admin to add you, or join with a game code.',
    'unirse' => 'Join with a code', 'codigo' => 'Game code', 'bUnirse' => 'Join', 'crear' => 'Create a game', 'pCrear' => 'You will be the game’s admin.',
    'partida' => 'Game name', 'tema' => 'Theme', 'desc' => 'Description (optional)', 'descPh' => 'e.g. Only banks, long term', 'bCrear' => 'Create game', 'admin' => 'admin',
    'mal' => 'Wrong user or password.', 'bloqueo' => 'Too many attempts. Try again in 15 minutes.', 'invitacionMal' => 'That invitation code is not valid or has been used.',
    'conf' => 'The server is not configured yet: fill in datos/config.php.', 'nomPartida' => 'The game name must be 3 to 40 letters, numbers or spaces.',
    'nomUsuario' => 'The user name must be 2 to 24 letters, numbers or spaces.', 'corta' => 'The password must be at least 8 characters.',
    'distintas' => 'The passwords don’t match.', 'existe' => 'There is already a game with that name.', 'cuentaExiste' => 'That user name is taken.',
    'codigoMal' => 'That game code is not valid.', 'vetado' => 'You were banned from that game.', 'noCrear' => 'Your account can’t create games.',
    'nick' => 'Nick (what others see)', 'nickMal' => 'The nick must be 2 to 24 letters, numbers or spaces.', 'nickExiste' => 'That nick is taken.',
    'hola' => 'Hi, %s', 'tuUsuario' => 'You sign in as <b>%s</b> (only you see this). Account since %s.', 'cuenta' => 'My account',
    'cNick' => 'Change nick', 'bNick' => 'Change nick', 'claveActual' => 'Current password', 'cClave' => 'Change password', 'nueva' => 'New password (min. 8)',
    'nueva2' => 'Repeat the new password', 'bClave' => 'Change password', 'todo' => 'Sign out everywhere',
    'pTodo' => 'Closes your account on every browser where it is open, except this one.', 'bTodo' => 'Sign out on other devices',
    'actualMal' => 'The current password is not correct.', 'okNick' => 'Nick changed in all your games.', 'okClave' => 'Password changed. Your other sessions have been closed.',
    'okTodo' => 'Done: your other sessions have been closed.', 'token' => 'The form expired. Try again.',
    'sinJugar' => 'No results yet', 'confirmado' => 'confirmed', 'pendiente' => 'waiting for confirmation',
    'desde' => 'playing since %s', 'editar' => 'Edit profile', 'color' => 'Colour', 'frase' => 'About you', 'fav' => 'Favourite stock', 'estilo' => 'Investor style',
    'ciudad' => 'Country or city', 'privT' => 'Who sees each part', 'privPres' => 'Introduction', 'privRes' => 'Games and results', 'privCartera' => 'Portfolio inside the game', 'privTrofeos' => 'Achievements and trophies', 'privAct' => 'Recent activity in the game',
    'niv' => ['todos' => 'Everyone', 'comp' => 'Game mates and friends', 'amigos' => 'Friends only', 'nadie' => 'Nobody'],
    'bGuardar' => 'Save profile', 'okPerfil' => 'Profile saved.', 'buscar' => 'Find players', 'bBuscar' => 'Search', 'buscaNada' => 'Nobody has a nick like that.',
    'buscaCorto' => 'Type at least 2 letters.', 'volver' => 'Back to my profile', 'privado' => 'This part of the profile is private.', 'conAhora' => 'Online now',
    'susPartidas' => 'Games', 'noExiste' => 'That account doesn’t exist.', 'bPedirAm' => 'Add as friend', 'sonAmigos' => 'You are friends', 'solEnviada' => 'Request sent',
    'sinPartidas' => 'Not in any game yet.', 'logros' => ['campeon' => ['Champion', 'Seasons won'], 'rentable' => ['Profitable', 'Best return in a game'], 'indice' => ['Beat the index', 'Games of at least a year beating the index'],
      'veterano' => ['Veteran', 'Game years'], 'viajero' => ['Traveller', 'Games played'], 'sociable' => ['Sociable', 'Friends']],
    'nivel' => ['Not yet', 'Bronze', 'Silver', 'Gold'], 'logrosT' => 'Achievements', 'sig' => 'next level: %s', 'anios' => '%s years',
    'historial' => 'Games played: %d. Best return: %s. Seasons won: %d. Game years: %s.', 'emblema' => 'Profile picture', 'monograma' => 'Monogram',
    'vitrinaT' => 'Showcase (up to 3 achievements)', 'clasif' => 'Rankings', 'cTabs' => ['logros' => 'Achievements', 'dinero' => 'Money', 'temporadas' => 'Seasons', 'indice' => 'Beat the index'],
    'cPer' => ['siempre' => 'All time', 'mes' => 'This month'], 'cDesc' => ['logros' => 'Points for achievements: bronze 1, silver 3, gold 10.', 'dinero' => 'Best confirmed return in a game.',
      'temporadas' => 'Seasons won; ties go to second and third places.', 'indice' => 'Average yearly return above the index, with at least 3 game years.'],
    'cTu' => 'Your rank: %d.', 'cFuera' => 'You are not in this table because your “%s” part is not visible to everyone. Change it in “Edit profile”.', 'cVacia' => 'Nobody in this table yet.',
    'cH' => ['Rank', 'Player', 'Value'], 'colores' => ['laton' => 'Brass', 'sube' => 'Green', 'baja' => 'Coral', 'cielo' => 'Blue', 'lila' => 'Lilac', 'tiza' => 'Chalk'], 'misBtn' => 'My profile',
    'estilos' => ['' => '', 'largo' => 'Long term', 'especula' => 'Speculator', 'dividendos' => 'Dividends', 'indice' => 'Index investor', 'cortos' => 'Shorts and leverage'],
    'scn' => ['normal' => 'Normal market', 'crash87' => 'Black Monday', 'crisis08' => 'Financial crisis', 'bubble' => 'Tech bubble'],
] : [
    'entrar' => 'Entrar', 'pEntrar' => 'Con tu cuenta de Corro.', 'registro' => 'Crear una cuenta', 'pRegistro' => 'Necesitas un código de invitación que da el Dev. Cada código sirve una sola vez.',
    'usuario' => 'Usuario', 'clave' => 'Contraseña', 'clave2' => 'Repite la contraseña', 'invitacion' => 'Código de invitación', 'bEntrar' => 'Entrar', 'bRegistro' => 'Crear cuenta',
    'aRegistro' => 'Tengo una invitación', 'aEntrar' => 'Ya tengo cuenta', 'salir' => 'Salir',
    'amigos' => 'Amigos', 'pAmigos' => 'Tus amigos ven si estás conectado y pueden añadirte a sus partidas.', 'solic' => 'Quieren ser tus amigos',
    'bAceptar' => 'Aceptar', 'bRechazar' => 'Rechazar', 'enviadas' => 'Solicitudes enviadas', 'bAnular' => 'Anular', 'bQuitar' => 'Quitar',
    'conEn' => 'Conectado en «%s»', 'con' => 'Conectado', 'descon' => 'Sin conexión', 'anadirA' => 'Añadir a «%s»', 'pedirAmigo' => 'Añadir un amigo por su nick',
    'bPedir' => 'Enviar solicitud', 'okPedida' => 'Solicitud enviada.', 'okAmigo' => 'Hecho.', 'okAnadido' => 'Tu amigo ya está en la partida.',
    'noNick' => 'No hay nadie con ese nick.', 'sinAmigos' => 'Todavía no tienes amigos. Añádelos aquí por su nick o desde la lista de jugadores de una partida.',
    'lleno' => 'Esa persona tiene demasiadas solicitudes pendientes.', 'yaEsta' => 'Tu amigo ya está en esa partida.',
    'abandonar' => 'Abandonar una partida', 'pAbandonar' => 'Deja de salir en tu lista. Para volver, alguien tiene que añadirte otra vez o te unes con un código. Tu cartera se queda como estaba.',
    'bAbandonar' => 'Abandonar partida', 'confAbandonar' => '¿Abandonar esta partida?', 'okAbandona' => 'Has abandonado la partida.', 'adminNo' => 'Eres el admin: pasa la administración a otra persona antes de irte.',
    'tuNick' => 'Ese nick es el tuyo.', 'yaAmigos' => 'Ya sois amigos.', 'amigoMal' => 'No se ha podido hacer. Recarga la página y prueba otra vez.',
    'mis' => 'Mis partidas', 'pMis' => 'Elige una partida para jugar.', 'ninguna' => 'Todavía no estás en ninguna partida. Pide a su admin que te añada o únete con el código de una partida.',
    'unirse' => 'Unirse con un código', 'codigo' => 'Código de la partida', 'bUnirse' => 'Unirse', 'crear' => 'Crear una partida', 'pCrear' => 'Serás su admin.',
    'partida' => 'Nombre de la partida', 'tema' => 'Temática', 'desc' => 'Descripción (opcional)', 'descPh' => 'Por ejemplo: solo bancos, a largo plazo', 'bCrear' => 'Crear partida', 'admin' => 'admin',
    'mal' => 'El usuario o la contraseña no son correctos.', 'bloqueo' => 'Demasiados intentos. Vuelve a probar dentro de 15 minutos.',
    'invitacionMal' => 'Ese código de invitación no vale o ya se ha usado.', 'conf' => 'Falta configurar el servidor: rellena datos/config.php.',
    'nomPartida' => 'El nombre de la partida debe tener de 3 a 40 letras, números o espacios.',
    'nomUsuario' => 'El usuario debe tener de 2 a 24 letras, números o espacios.', 'corta' => 'La contraseña debe tener al menos 8 caracteres.',
    'distintas' => 'Las dos contraseñas no coinciden.', 'existe' => 'Ya hay una partida con ese nombre.', 'cuentaExiste' => 'Ese usuario ya existe.',
    'codigoMal' => 'Ese código de partida no vale.', 'vetado' => 'Te han vetado en esa partida.', 'noCrear' => 'Tu cuenta no puede crear partidas.',
    'nick' => 'Nick (lo que ven los demás)', 'nickMal' => 'El nick debe tener de 2 a 24 letras, números o espacios.', 'nickExiste' => 'Ese nick ya lo usa otra persona.',
    'hola' => 'Hola, %s', 'tuUsuario' => 'Entras como <b>%s</b> (solo lo ves tú). Cuenta desde el %s.', 'cuenta' => 'Mi cuenta',
    'cNick' => 'Cambiar nick', 'bNick' => 'Cambiar nick', 'claveActual' => 'Contraseña actual', 'cClave' => 'Cambiar contraseña', 'nueva' => 'Contraseña nueva (mín. 8)',
    'nueva2' => 'Repite la contraseña nueva', 'bClave' => 'Cambiar contraseña', 'todo' => 'Cerrar sesión en todo',
    'pTodo' => 'Cierra tu cuenta en todos los navegadores donde esté abierta, menos en este.', 'bTodo' => 'Cerrar en los demás dispositivos',
    'actualMal' => 'La contraseña actual no es correcta.', 'okNick' => 'Nick cambiado en todas tus partidas.', 'okClave' => 'Contraseña cambiada. Tus otras sesiones se han cerrado.',
    'okTodo' => 'Hecho: tus otras sesiones se han cerrado.', 'token' => 'El formulario ha caducado. Prueba otra vez.',
    'sinJugar' => 'Sin resultados todavía', 'confirmado' => 'confirmado', 'pendiente' => 'pendiente de confirmar',
    'desde' => 'juega desde %s', 'editar' => 'Editar perfil', 'color' => 'Color', 'frase' => 'Frase de presentación', 'fav' => 'Valor favorito', 'estilo' => 'Estilo inversor',
    'ciudad' => 'País o ciudad', 'privT' => 'Quién ve cada apartado', 'privPres' => 'Presentación', 'privRes' => 'Partidas y resultados', 'privCartera' => 'Cartera dentro de la partida', 'privTrofeos' => 'Logros y trofeos', 'privAct' => 'Actividad reciente en la partida',
    'niv' => ['todos' => 'Todo el mundo', 'comp' => 'Compañeros de partida y amigos', 'amigos' => 'Solo amigos', 'nadie' => 'Nadie'],
    'bGuardar' => 'Guardar perfil', 'okPerfil' => 'Perfil guardado.', 'buscar' => 'Buscar jugadores', 'bBuscar' => 'Buscar', 'buscaNada' => 'No hay nadie con un nick parecido.',
    'buscaCorto' => 'Escribe al menos 2 letras.', 'volver' => 'Volver a mi perfil', 'privado' => 'Esta parte del perfil es privada.', 'conAhora' => 'Conectado ahora',
    'susPartidas' => 'Partidas', 'noExiste' => 'Esa cuenta no existe.', 'bPedirAm' => 'Pedir amistad', 'sonAmigos' => 'Sois amigos', 'solEnviada' => 'Solicitud enviada',
    'sinPartidas' => 'Todavía no está en ninguna partida.', 'logros' => ['campeon' => ['Campeón', 'Temporadas ganadas'], 'rentable' => ['Rentable', 'Mejor rentabilidad en una partida'], 'indice' => ['Mejor que el índice', 'Partidas de al menos un año ganando al índice'],
      'veterano' => ['Veterano', 'Años de juego'], 'viajero' => ['Viajero', 'Partidas jugadas'], 'sociable' => ['Sociable', 'Amigos']],
    'nivel' => ['Sin conseguir', 'Bronce', 'Plata', 'Oro'], 'logrosT' => 'Logros', 'sig' => 'siguiente nivel: %s', 'anios' => '%s años',
    'historial' => 'Partidas jugadas: %d. Mejor rentabilidad: %s. Temporadas ganadas: %d. Años de juego: %s.', 'emblema' => 'Imagen del perfil', 'monograma' => 'Monograma',
    'vitrinaT' => 'Vitrina (hasta 3 logros)', 'clasif' => 'Clasificación', 'cTabs' => ['logros' => 'Logros', 'dinero' => 'Dinero', 'temporadas' => 'Temporadas', 'indice' => 'Ganar al índice'],
    'cPer' => ['siempre' => 'Siempre', 'mes' => 'Este mes'], 'cDesc' => ['logros' => 'Puntos por logros: bronce 1, plata 3, oro 10.', 'dinero' => 'Mejor rentabilidad confirmada en una partida.',
      'temporadas' => 'Temporadas ganadas; si hay empate, cuentan los segundos y terceros puestos.', 'indice' => 'Rentabilidad media al año por encima del índice, con al menos 3 años de juego.'],
    'cTu' => 'Tu puesto: %d.', 'cFuera' => 'No sales en esta tabla porque tu apartado «%s» no es visible para todo el mundo. Cámbialo en «Editar perfil».', 'cVacia' => 'Todavía no hay nadie en esta tabla.',
    'cH' => ['Puesto', 'Jugador', 'Valor'], 'colores' => ['laton' => 'Latón', 'sube' => 'Verde', 'baja' => 'Coral', 'cielo' => 'Azul', 'lila' => 'Lila', 'tiza' => 'Tiza'], 'misBtn' => 'Mi perfil',
    'estilos' => ['' => '', 'largo' => 'Largo plazo', 'especula' => 'Especulador', 'dividendos' => 'Dividendos', 'indice' => 'Indexado', 'cortos' => 'Cortos y apalancamiento'],
    'scn' => ['normal' => 'Mercado normal', 'crash87' => 'Lunes negro', 'crisis08' => 'Crisis financiera', 'bubble' => 'Burbuja tecnológica'],
];

$error = configurado() ? '' : 'conf';
$campo = fn(string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
$entrar = function (string $sid, string $uid, int $ver) {     // deja la sesión abierta, con partida elegida o «-»
    poner_cookie(token_nuevo($sid, $uid, $ver), time() + DURACION);
    header('Location: ' . ($sid === '-' ? './' : './?jugar'), true, 303);
    exit;
};
$yo = sesion_cuenta();
$accion = $_SERVER['REQUEST_METHOD'] === 'POST' && $error === '' ? $campo('accion') : '';
// con sesión, cada formulario lleva un token ligado a la cookie: otra web no puede enviarlos en tu nombre
$conToken = function () use (&$csrf, &$token) {
    $csrf = firma('csrf.' . $_COOKIE[COOKIE]);
    $token = '<input type="hidden" name="csrf" value="' . h($csrf) . '">';
};
$csrf = $token = '';
if ($yo) $conToken();
if ($yo && $accion !== '' && !hash_equals($csrf, $campo('csrf'))) { $error = 'token'; $accion = ''; }
$ok = '';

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
    elseif (!nombre_valido($campo('nick'), 2, 24)) $error = 'nickMal';
    elseif (strlen($clave) < 8) $error = 'corta';
    elseif ($clave !== ($_POST['clave2'] ?? null)) $error = 'distintas';
    else {
        $r = registrar_cuenta(strtoupper($campo('invitacion')), $campo('usuario'), $campo('nick'), $clave);
        if ($r === 'invitacion') { registrar_fallo(); $error = 'invitacionMal'; }
        elseif ($r === 'existe') $error = 'cuentaExiste';
        elseif ($r === 'nickExiste') $error = 'nickExiste';
        else { limpiar_fallos(); $entrar('-', (string)id_cuenta($campo('usuario')), 1); }
    }
} elseif ($yo && in_array($accion, ['nick', 'clave', 'todo'], true)) {
    // lo que cambia la cuenta pide la contraseña actual
    if (bloqueado()) $error = 'bloqueo';
    elseif ($accion !== 'todo' && !password_verify($clave, $yo[2]['hash'])) { registrar_fallo(); $error = 'actualMal'; }
    elseif ($accion === 'nick') {
        if (!nombre_valido($campo('nick'), 2, 24)) $error = 'nickMal';
        elseif (!cambiar_nick($yo[1], $campo('nick'))) $error = 'nickExiste';
        else $ok = 'okNick';
    } else {
        $nueva = is_string($_POST['nueva'] ?? null) ? $_POST['nueva'] : '';
        if ($accion === 'clave' && strlen($nueva) < 8) $error = 'corta';
        elseif ($accion === 'clave' && $nueva !== ($_POST['nueva2'] ?? null)) $error = 'distintas';
        else {
            // subir la versión cierra las demás sesiones; esta recibe una cookie nueva
            $ver = editar_cuenta($yo[1], function (array &$c) use ($accion, $nueva) {
                if ($accion === 'clave') $c['hash'] = password_hash($nueva, PASSWORD_DEFAULT);
                return ++$c['ver'];
            });
            $_COOKIE[COOKIE] = token_nuevo('-', $yo[1], $ver);
            poner_cookie($_COOKIE[COOKIE], time() + DURACION);
            $ok = $accion === 'clave' ? 'okClave' : 'okTodo';
        }
    }
    if ($ok) { limpiar_fallos(); $yo = sesion_cuenta(); $conToken(); }
} elseif ($yo && $accion === 'perfil') {
    guardar_perfil($yo[1], $_POST);
    $ok = 'okPerfil';
} elseif ($yo && in_array($accion, ['amigo', 'amigoNick'], true)) {
    // amigos: por su nick o con un botón (aceptar, rechazar, quitar)
    $otro = $accion === 'amigoNick' ? id_nick($campo('nick')) : $campo('otro');
    $op = $accion === 'amigoNick' ? 'pedir' : $campo('op');
    $r = $otro === null ? 'noNick' : ($otro === $yo[1] ? 'tuNick' : amistad($yo[1], (string)$otro, $op));
    if ($r === 'ya') $ok = 'yaAmigos';
    elseif ($r === '') $ok = $op === 'pedir' && !in_array((string)$otro, amigos_de($yo[1])['a'], true) ? 'okPedida' : 'okAmigo';
    else $error = in_array($r, ['noNick', 'tuNick', 'lleno'], true) ? $r : 'amigoMal';
} elseif ($yo && $accion === 'amigoSala') {
    // añadir a un amigo a una partida que gestiono, con permiso para jugar y operar
    $otro = $campo('otro'); $sid = $campo('sala');
    $s = salas_de($yo[1])[$sid] ?? null;
    $c = cuentas()[$otro] ?? null;
    if ($s && $c && !$c['bloqueada'] && puede($s, $yo[1], 'gestionar') && in_array($otro, amigos_de($yo[1])['a'], true)) {
        $nuevo = editar_sala($sid, function (array &$x) use ($otro, $c) {
            if (isset($x['personas'][$otro])) return false;        // ya está, o está vetado: no se toca
            $x['personas'][$otro] = persona_nueva(nick($c), ['jugar', 'operar']);
            return true;
        });
        if ($nuevo) { registrar($sid, $s, nick($yo[2]), 'alta', nick($c)); $ok = 'okAnadido'; } else $error = 'yaEsta';
    } else $error = 'amigoMal';
} elseif ($yo && $accion === 'abandonar') {
    // dejar una partida: el admin no puede (antes tiene que pasar la administración); la cartera queda como estaba
    $sid = $campo('sala'); $s = salas_de($yo[1])[$sid] ?? null;
    if (!$s) $error = 'amigoMal';
    elseif (es_admin($s, $yo[1])) $error = 'adminNo';
    else {
        editar_sala($sid, function (array &$x) use ($yo) { unset($x['personas'][$yo[1]]); });
        registrar($sid, $s, nick($yo[2]), 'abandona');
        $ok = 'okAbandona';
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
                $s['personas'][$yo[1]] = persona_nueva(nick($yo[2]), $s['union']['permisos']);
                return 'nueva';
            });
            if ($r === 'vetado') $error = 'vetado';
            else {
                if ($r === 'nueva') registrar($sid, sala($sid), nick($yo[2]), 'unido');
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
        $sid = crear_sala($campo('partida'), $tema, $desc, $yo[1], nick($yo[2]));
        if (!$sid) $error = 'existe';
        else $entrar($sid, $yo[1], $yo[2]['ver']);
    }
}

if (isset($_GET['jugar']) && sesion()) {
    // juego.php es index.html con CABECERA delante, para que no se pueda abrir directamente aunque el servidor ignore .htaccess
    $html = substr((string)file_get_contents(__DIR__ . '/datos/juego.php'), strlen(CABECERA));
    echo str_replace('</head>', "<script>window.CORRO_SRV=1</script>\n</head>", $html);
    exit;
}
$val = fn(string $k) => h($campo($k));
$off = $error === 'conf' ? ' disabled' : '';
$err = $error ? '<p class="error" role="alert">' . $T[$error] . '</p>' : '';
cabeza($en, $yo ? '1060px' : '380px');
if ($yo):
    $mias = salas_de($yo[1]);
    $abierto = fn(string $a) => $accion === $a ? ' open' : '';
    $am = amigos_de($yo[1]); $cs = cuentas();
    $eur = fn(float $x) => number_format($x, 2, $en ? '.' : ',', $en ? ',' : '.') . ' €';
    $mes = fn(int $t) => $en ? date('M Y', $t) : [1 => 'ene.', 'feb.', 'mar.', 'abr.', 'may.', 'jun.', 'jul.', 'ago.', 'sept.', 'oct.', 'nov.', 'dic.'][(int)date('n', $t)] . ' ' . date('Y', $t);
    // patrimonio de una cartera en una partida: el confirmado por dos cuentas o, si aún no lo hay, el último pendiente
    $cifras = function (string $sid, string $uid) use ($T, $eur, $en): string {
        $r = resultados($sid)['acc'][$uid] ?? [];
        $x = $r['ok'] ?? $r['p'] ?? null;
        if (!$x) return '<span class="estado">' . $T['sinJugar'] . '</span>';
        $rent = $x['e'] / 10000 - 1;                     // todas las carteras empiezan con 10.000 €
        return '<b>' . $eur($x['e']) . '</b><b class="' . ($rent > 0 ? 'sube' : ($rent < 0 ? 'baja' : '')) . '">' . ($rent > 0 ? '+' : '')
            . number_format($rent * 100, 2, $en ? '.' : ',', '') . ' %</b><span class="estado">' . (isset($r['ok']) ? $T['confirmado'] : $T['pendiente']) . '</span>';
    };
    $iniciales = fn(string $n) => mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim($n)) ?: [], 0, 2))));
    $enlace = fn(string $id) => '<a class="nickA" href="?perfil=' . h($id) . '">' . (isset($cs[$id]) ? h(nick($cs[$id])) : '?') . '</a>';
    $pc = fn(float $r) => ($r > 0 ? '+' : '') . number_format($r * 100, 2, $en ? '.' : ',', '') . ' %';
    $num = fn(float $x) => number_format($x, 1, $en ? '.' : ',', '');
    $emb = fn(string $k) => '<svg viewBox="0 0 24 24" aria-hidden="true"><use href="iconos/emblemas.svg#' . h($k) . '"/></svg>';
    $monoDe = fn(string $id, array $pf) => '<span class="mono ' . h($pf['color']) . '" aria-hidden="true">' . ($pf['emblema'] ? $emb($pf['emblema']) : h($iniciales(nick($cs[$id])))) . '</span>';
    $valor = fn(string $k, float $v) => $k === 'rentable' ? $pc($v) : ($k === 'veterano' ? sprintf($T['anios'], $num($v)) : (string)(int)$v);
    // vitrina (lo que el dueño ha elegido) y lista de logros con su nivel y lo que falta para el siguiente
    $vitrina = function (string $uid, array $pf) use ($T, $emb): string {
        $L = logros_de($uid); $h = '';
        foreach ($pf['vitrina'] as $k) if (($L[$k]['n'] ?? 0) > 0) $h .= '<span class="trofeo n' . $L[$k]['n'] . '">' . $emb($k) . '<b>' . $T['logros'][$k][0] . '</b><small>' . $T['nivel'][$L[$k]['n']] . '</small></span>';
        return $h ? '<div class="vitrina">' . $h . '</div>' : '';
    };
    $logros = function (string $uid) use ($T, $emb, $valor): string {
        $h = '<div class="logros">';
        foreach (logros_de($uid) as $k => $x) $h .= '<div class="logro n' . $x['n'] . '">' . $emb($k) . '<span><b>' . $T['logros'][$k][0] . '</b> <small>' . $T['nivel'][$x['n']] . '</small><br><span class="meta">'
            . $T['logros'][$k][1] . ': ' . $valor($k, $x['v']) . ($x['n'] < 3 ? ', ' . sprintf($T['sig'], $valor($k, LOGROS[$k][$x['n']])) : '') . '</span></span></div>';
        return $h . '</div>';
    };
    $historial = function (string $uid) use ($T, $pc, $num): string {
        $hs = array_values(leer(F_HISTORIAL)[$uid] ?? []);
        return '<p class="meta">' . sprintf($T['historial'], count($hs), $hs ? $pc(max(array_map(fn($x) => $x['e'] / 10000 - 1, $hs))) : '—',
            count(array_filter(temporadas_de($uid), fn($x) => $x['puesto'] === 1)), $num(array_sum(array_map('anios', $hs)))) . '</p>';
    };
    // cabecera de un perfil: monograma y nick siempre; el resto, si la privacidad deja verlo
    $cabecera = function (string $id, bool $pres, string $extra = '') use ($cs, $T, $mes, $monoDe, $mias, $yo): string {
        $c = $cs[$id]; $pf = perfil_de($id);
        $h = '<header class="ficha">' . $monoDe($id, $pf) . '<div><h2>' . h(nick($c)) . '</h2>';
        if ($pres) {
            if ($pf['frase'] !== '') $h .= '<p class="frase">' . h($pf['frase']) . '</p>';
            $m = array_filter([$T['estilos'][$pf['estilo']] ?? '', $pf['fav'], $pf['ciudad'], sprintf($T['desde'], $mes((int)$c['alta']))]);
            $m = implode(', ', $m);
            $h .= '<p class="meta">' . h(mb_strtoupper(mb_substr($m, 0, 1)) . mb_substr($m, 1)) . '</p>';
            $donde = $id === $yo[1] ? [] : conectado_en($id);
            if ($donde) { $comun = array_values(array_filter($donde, fn($x) => isset($mias[$x])));
                $h .= '<p class="on">' . ($comun ? sprintf($T['conEn'], h($mias[$comun[0]]['nombre'])) : $T['conAhora']) . '</p>'; }
        } else $h .= '<p class="meta">' . $T['privado'] . '</p>';
        return $h . $extra . '</div></header>';
    };
    $verId = is_string($_GET['perfil'] ?? null) ? $_GET['perfil'] : null;
    $busca = is_string($_GET['buscar'] ?? null) ? trim($_GET['buscar']) : null;
    $clas = isset($_GET['clasificacion']);
    if ($verId !== null && $verId !== $yo[1] || $busca !== null || $clas): ?>
  <p class="arriba"><a class="volver" href="./"><?= $T['volver'] ?></a><a class="salir" href="?salir"><?= $T['salir'] ?></a></p>
  <?= $ok ? '<p class="ok" role="status">' . $T[$ok] . '</p>' : '' ?><?= $error ? $err : '' ?>
<?php if ($clas):
        $tab = in_array($_GET['t'] ?? '', ['logros', 'dinero', 'temporadas', 'indice'], true) ? $_GET['t'] : 'logros';
        $per = ($_GET['p'] ?? '') === 'mes' ? 'mes' : 'siempre';
        $ap = in_array($tab, ['logros', 'temporadas'], true) ? 'trofeos' : 'res';
        $filas = clasificacion($tab, $per === 'mes' ? strtotime(date('Y-m-01')) : 0);
        $pub = array_values(array_filter($filas, fn($f) => perfil_de($f['u'])['priv'][$ap] === 'todos'));
        $mio = array_search($yo[1], array_column($pub, 'u'), true);
        $ver = fn(array $f) => $tab === 'dinero' ? $pc($f['v']) . ' <small>' . h($f['extra']) . '</small>' : ($tab === 'indice' ? $pc($f['v']) : (string)$f['v']); ?>
  <h2><?= $T['clasif'] ?></h2>
  <nav class="pestanas"><?php foreach ($T['cTabs'] as $k => $n): ?><a href="?clasificacion&t=<?= $k ?>&p=<?= $per ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endforeach ?></nav>
  <p><?= $T['cDesc'][$tab] ?> <?php foreach ($T['cPer'] as $k => $n): ?><a class="<?= $k === $per ? 'on' : 'volver' ?>" href="?clasificacion&t=<?= $tab ?>&p=<?= $k ?>"><?= $n ?></a> <?php endforeach ?></p>
  <?php if ($mio === false && in_array($yo[1], array_column($filas, 'u'), true)): ?><p class="error"><?= sprintf($T['cFuera'], $T[$ap === 'res' ? 'privRes' : 'privTrofeos']) ?></p><?php elseif ($mio !== false): ?><p class="ok"><?= sprintf($T['cTu'], $mio + 1) ?></p><?php endif ?>
  <?php if (!$pub): ?><p><?= $T['cVacia'] ?></p><?php else: ?>
  <div class="tablero"><?php foreach ($pub as $n => $f) if ($n < 50 || $f['u'] === $yo[1]): ?>
    <div class="fila<?= $f['u'] === $yo[1] ? ' yo' : '' ?>"><span class="nom"><?= $n + 1 ?>. <?= $enlace($f['u']) ?></span><span class="cif"><b><?= $ver($f) ?></b></span></div>
  <?php endif ?></div><?php endif ?>
<?php elseif ($busca !== null):
        $hall = mb_strlen($busca) < 2 ? null : array_filter($cs, fn($c) => !$c['bloqueada'] && str_contains(minus(nick($c)), minus($busca))); ?>
  <h2><?= $T['buscar'] ?></h2>
  <form method="get" action="./" class="busca"><label class="oculto" for="buscar"><?= $T['nick'] ?></label><input id="buscar" name="buscar" maxlength="24" value="<?= h($busca) ?>" autocomplete="off"><button><?= $T['bBuscar'] ?></button></form>
  <?php if ($hall === null): ?><p><?= $T['buscaCorto'] ?></p><?php elseif (!$hall): ?><p><?= $T['buscaNada'] ?></p><?php else: ?>
  <ul class="lista"><?php foreach (array_slice($hall, 0, 30, true) as $id => $c): ?><li><?= $enlace((string)$id) ?></li><?php endforeach ?></ul><?php endif ?>
<?php elseif (!isset($cs[$verId])): ?>
  <p class="error"><?= $T['noExiste'] ?></p>
<?php else:
        $pf = perfil_de($verId); $rel = relacion($yo[1], $verId);
        if (es_dev() && $rel !== 'yo') {                   // el Dev ve todos los apartados; si alguno estaba oculto, queda en su registro
            if (array_filter($pf['priv'], fn($n) => !puede_ver($n, $rel)))
                editar(DIR_DATOS . '/vistas_dev.php', function (array &$v) use ($verId) { $v[] = ['t' => time(), 'u' => $verId]; if (count($v) > 200) array_shift($v); });
            $rel = 'yo';
        }
        $accionAm = in_array($verId, $am['a'], true) ? '<p class="on">' . $T['sonAmigos'] . '</p>' : (in_array($verId, $am['e'], true) ? '<p class="meta">' . $T['solEnviada'] . '</p>' :
            '<form method="post" action="./?perfil=' . h($verId) . '">' . $token . '<input type="hidden" name="accion" value="amigo"><input type="hidden" name="op" value="pedir"><input type="hidden" name="otro" value="' . h($verId) . '"><button class="sec">'
            . (in_array($verId, $am['r'], true) ? $T['bAceptar'] : $T['bPedirAm']) . '</button></form>');      // si ya me la pidió, pedir es aceptar
        echo $cabecera($verId, puede_ver($pf['priv']['pres'], $rel), $accionAm);
        if (puede_ver($pf['priv']['trofeos'], $rel)) echo $vitrina($verId, $pf); ?>
  <h2 class="sep"><?= $T['susPartidas'] ?></h2>
<?php if (!puede_ver($pf['priv']['res'], $rel)): ?>
  <p><?= $T['privado'] ?></p>
<?php else: $suyas = salas_de($verId); echo $historial($verId); if (!$suyas): ?><p><?= $T['sinPartidas'] ?></p><?php endif ?>
  <div class="tablero"><?php foreach ($suyas as $sid => $s): ?>
    <div class="fila"><span class="nom"><?= h($s['nombre']) ?><small><?= $T['scn'][$s['tema']] ?? '' ?></small></span><span class="cif"><?= $cifras((string)$sid, $verId) ?></span></div>
  <?php endforeach ?></div>
<?php endif;
        if (puede_ver($pf['priv']['trofeos'], $rel)): ?><h2 class="sep"><?= $T['logrosT'] ?></h2><?= $logros($verId) ?><?php endif;
      endif ?>
<?php else:
    $pf = perfil_de($yo[1]); ?>
  <div class="cabeza2"><?= $cabecera($yo[1], true, '<p class="meta">' . sprintf($T['tuUsuario'], h($yo[2]['nombre']), date('d/m/Y', (int)$yo[2]['alta'])) . '</p>') ?>
    <span class="enlaces"><a class="volver" href="?clasificacion"><?= $T['clasif'] ?></a> <a class="salir" href="?salir"><?= $T['salir'] ?></a></span></div>
  <?= $vitrina($yo[1], $pf) ?>
  <?= $ok ? '<p class="ok" role="status">' . $T[$ok] . '</p>' : '' ?>
  <?= $error && !in_array($accion, ['nick', 'clave', 'todo'], true) ? $err : '' ?>
  <details class="editar"<?= $abierto('perfil') ?>><summary><?= $T['editar'] ?></summary>
  <form method="post" action="./"><?= $token ?>
    <input type="hidden" name="accion" value="perfil">
    <fieldset class="colores"><legend><?= $T['color'] ?></legend>
    <?php foreach (COLORES as $col): ?><label><input type="radio" name="color" value="<?= $col ?>"<?= $pf['color'] === $col ? ' checked' : '' ?>><span class="mono <?= $col ?>"><?= h($iniciales(nick($yo[2]))) ?></span><span class="oculto"><?= $T['colores'][$col] ?></span></label><?php endforeach ?>
    </fieldset>
    <?php $mios = array_filter(logros_de($yo[1]), fn($x) => $x['n'] > 0); ?>
    <fieldset class="colores"><legend><?= $T['emblema'] ?></legend>
    <label><input type="radio" name="emblema" value=""<?= $pf['emblema'] === '' ? ' checked' : '' ?>><span class="mono <?= h($pf['color']) ?>"><?= h($iniciales(nick($yo[2]))) ?></span><span class="oculto"><?= $T['monograma'] ?></span></label>
    <?php foreach ($mios as $k => $_): ?><label><input type="radio" name="emblema" value="<?= $k ?>"<?= $pf['emblema'] === $k ? ' checked' : '' ?>><span class="mono <?= h($pf['color']) ?>"><?= $emb($k) ?></span><span class="oculto"><?= $T['logros'][$k][0] ?></span></label><?php endforeach ?>
    </fieldset>
    <?php if ($mios): ?><fieldset class="vitrinaSel"><legend><?= $T['vitrinaT'] ?></legend><?php foreach ($mios as $k => $x): ?><label class="chk"><input type="checkbox" name="vitrina[]" value="<?= $k ?>"<?= in_array($k, $pf['vitrina'], true) ? ' checked' : '' ?>> <?= $T['logros'][$k][0] ?> (<?= $T['nivel'][$x['n']] ?>)</label><?php endforeach ?></fieldset><?php endif ?>
    <label for="pfFrase"><?= $T['frase'] ?></label><input id="pfFrase" name="frase" maxlength="140" value="<?= h($pf['frase']) ?>">
    <div class="tres"><div><label for="pfEst"><?= $T['estilo'] ?></label><select id="pfEst" name="estilo"><?php foreach ($T['estilos'] as $k => $n): ?><option value="<?= $k ?>"<?= $pf['estilo'] === $k ? ' selected' : '' ?>><?= $n ?: '—' ?></option><?php endforeach ?></select></div>
    <div><label for="pfFav"><?= $T['fav'] ?></label><input id="pfFav" name="fav" maxlength="8" value="<?= h($pf['fav']) ?>" autocomplete="off"></div>
    <div><label for="pfCiu"><?= $T['ciudad'] ?></label><input id="pfCiu" name="ciudad" maxlength="40" value="<?= h($pf['ciudad']) ?>"></div></div>
    <h3><?= $T['privT'] ?></h3>
    <div class="tres"><?php foreach (['pres' => 'privPres', 'trofeos' => 'privTrofeos', 'res' => 'privRes', 'cartera' => 'privCartera', 'act' => 'privAct'] as $k => $l): ?><div><label for="pv_<?= $k ?>"><?= $T[$l] ?></label>
      <select id="pv_<?= $k ?>" name="priv_<?= $k ?>"><?php foreach ($T['niv'] as $n => $x): ?><option value="<?= $n ?>"<?= $pf['priv'][$k] === $n ? ' selected' : '' ?>><?= $x ?></option><?php endforeach ?></select></div><?php endforeach ?></div>
    <button type="submit"><?= $T['bGuardar'] ?></button>
  </form></details>
  <div class="dos"><div class="izq">
  <h2><?= $T['mis'] ?></h2>
  <p><?= $mias ? $T['pMis'] : $T['ninguna'] ?></p>
  <?= $historial($yo[1]) ?>
  <div class="partidas tablero">
<?php foreach ($mias as $sid => $s): ?>
    <form method="post" action="./"><?= $token ?><input type="hidden" name="accion" value="elegir"><input type="hidden" name="sala" value="<?= h($sid) ?>">
      <button class="fila"><span class="nom"><?= h($s['nombre']) ?><small><?= $T['scn'][$s['tema']] ?? '' ?><?= $s['admin'] === $yo[1] ? ', ' . $T['admin'] : '' ?></small></span><span class="cif"><?= $cifras((string)$sid, $yo[1]) ?></span></button></form>
<?php endforeach ?>
  </div>
  <h2 class="sep"><?= $T['logrosT'] ?></h2><?= $logros($yo[1]) ?>
<?php $dejables = array_filter($mias, fn($s) => !es_admin($s, $yo[1])); if ($dejables): ?>
  <details<?= $abierto('abandonar') ?>><summary><?= $T['abandonar'] ?></summary>
  <p><?= $T['pAbandonar'] ?></p>
  <form method="post" action="./?partidas" onsubmit="return confirm(<?= h(json_encode($T['confAbandonar'])) ?>)"><?= $token ?>
    <input type="hidden" name="accion" value="abandonar">
    <label for="salaDejar"><?= $T['partida'] ?></label>
    <select id="salaDejar" name="sala"><?php foreach ($dejables as $sid => $s): ?><option value="<?= h((string)$sid) ?>"><?= h($s['nombre']) ?></option><?php endforeach ?></select>
    <button type="submit" class="sec"><?= $T['bAbandonar'] ?></button>
  </form></details>
<?php endif;
    $quien = $enlace;
    $boton = fn(string $op, string $id, string $txt, string $cl = '') => '<form method="post" action="./?partidas">' . $token .
        '<input type="hidden" name="accion" value="amigo"><input type="hidden" name="op" value="' . $op . '"><input type="hidden" name="otro" value="' . h($id) . '">' .
        '<button' . ($cl ? ' class="' . $cl . '"' : '') . '>' . $txt . '</button></form>'; ?>
  <h2 class="sep"><?= $T['amigos'] ?><?= $am['r'] ? ' <span class="cuenta">' . count($am['r']) . '</span>' : '' ?></h2>
  <p><?= $am['a'] || $am['r'] ? $T['pAmigos'] : $T['sinAmigos'] ?></p>
<?php if ($am['r']): ?>
  <h3><?= $T['solic'] ?></h3>
<?php foreach ($am['r'] as $id): ?>
  <div class="amigo"><span><b><?= $quien($id) ?></b></span><?= $boton('aceptar', $id, $T['bAceptar']) ?><?= $boton('rechazar', $id, $T['bRechazar'], 'sec') ?></div>
<?php endforeach; endif ?>
<?php foreach ($am['a'] as $id):
    $donde = conectado_en($id);
    $comun = array_values(array_filter($donde, fn($x) => isset($mias[$x])));
    $estado = $comun ? sprintf($T['conEn'], h($mias[$comun[0]]['nombre'])) : ($donde ? $T['con'] : $T['descon']); ?>
  <div class="amigo"><span><b><?= $quien($id) ?></b><small class="<?= $donde ? 'on' : '' ?>"><?= $estado ?></small></span><?= $boton('quitar', $id, $T['bQuitar'], 'sec') ?>
<?php foreach ($mias as $sid => $s) if (puede($s, $yo[1], 'gestionar') && !isset($s['personas'][$id])): ?>
    <form method="post" action="./?partidas" class="ancho"><?= $token ?><input type="hidden" name="accion" value="amigoSala"><input type="hidden" name="otro" value="<?= h($id) ?>"><input type="hidden" name="sala" value="<?= h((string)$sid) ?>"><button class="sec"><?= sprintf($T['anadirA'], h($s['nombre'])) ?></button></form>
<?php endif ?>
  </div>
<?php endforeach ?>
<?php if ($am['e']): ?>
  <h3><?= $T['enviadas'] ?></h3>
<?php foreach ($am['e'] as $id): ?>
  <div class="amigo"><span><?= $quien($id) ?></span><?= $boton('quitar', $id, $T['bAnular'], 'sec') ?></div>
<?php endforeach; endif ?>
  <details<?= $abierto('amigoNick') ?>><summary><?= $T['pedirAmigo'] ?></summary>
  <form method="post" action="./?partidas"><?= $token ?>
    <input type="hidden" name="accion" value="amigoNick">
    <label for="nickAmigo"><?= $T['nick'] ?></label>
    <input id="nickAmigo" name="nick" required minlength="2" maxlength="24" autocomplete="off">
    <button type="submit"><?= $T['bPedir'] ?></button>
  </form></details>
  <form method="get" action="./" class="busca"><label for="buscar"><?= $T['buscar'] ?></label><input id="buscar" name="buscar" maxlength="24" autocomplete="off"><button><?= $T['bBuscar'] ?></button></form>
  <details<?= $abierto('unirse') ?>><summary><?= $T['unirse'] ?></summary>
  <form method="post" action="./?partidas"><?= $token ?>
    <input type="hidden" name="accion" value="unirse">
    <label for="codigo"><?= $T['codigo'] ?></label>
    <input id="codigo" name="codigo" required maxlength="20" autocomplete="off" spellcheck="false">
    <button type="submit"><?= $T['bUnirse'] ?></button>
  </form></details>
<?php if ($yo[2]['crear']): ?>
  <details<?= $abierto('crear') ?>><summary><?= $T['crear'] ?></summary>
  <p><?= $T['pCrear'] ?></p>
  <form method="post" action="./?partidas"><?= $token ?>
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
  </form></details>
<?php endif ?>
  <h2 class="sep"><?= $T['cuenta'] ?></h2>
  <details<?= $abierto('nick') ?>><summary><?= $T['cNick'] ?></summary>
  <form method="post" action="./?partidas"><?= $token ?>
    <input type="hidden" name="accion" value="nick">
    <label for="nick"><?= $T['nick'] ?></label>
    <input id="nick" name="nick" required minlength="2" maxlength="24" autocomplete="nickname" value="<?= h($accion === 'nick' ? $campo('nick') : nick($yo[2])) ?>">
    <label for="claveN"><?= $T['claveActual'] ?></label>
    <?= campo_clave('claveN', 'clave', 'required autocomplete="current-password"', $en) ?>
    <button type="submit"><?= $T['bNick'] ?></button>
    <?= $accion === 'nick' ? $err : '' ?>
  </form></details>
  <details<?= $abierto('clave') ?>><summary><?= $T['cClave'] ?></summary>
  <form method="post" action="./?partidas"><?= $token ?>
    <input type="hidden" name="accion" value="clave">
    <label for="claveC"><?= $T['claveActual'] ?></label>
    <?= campo_clave('claveC', 'clave', 'required autocomplete="current-password"', $en) ?>
    <label for="nueva"><?= $T['nueva'] ?></label>
    <?= campo_clave('nueva', 'nueva', 'required minlength="8" autocomplete="new-password"', $en) ?>
    <label for="nueva2"><?= $T['nueva2'] ?></label>
    <?= campo_clave('nueva2', 'nueva2', 'required minlength="8" autocomplete="new-password"', $en) ?>
    <button type="submit"><?= $T['bClave'] ?></button>
    <?= $accion === 'clave' ? $err : '' ?>
  </form></details>
  <details<?= $abierto('todo') ?>><summary><?= $T['todo'] ?></summary>
  <form method="post" action="./?partidas"><?= $token ?>
    <input type="hidden" name="accion" value="todo">
    <p><?= $T['pTodo'] ?></p>
    <button type="submit"><?= $T['bTodo'] ?></button>
    <?= $accion === 'todo' ? $err : '' ?>
  </form></details>
  </div>
  <aside class="der"><div id="pv"></div><p id="pvMsg" role="status"></p></aside></div>
  <script type="module">
  // mensajes privados: el mismo código que en el juego (privado.js), sin necesidad de entrar en una partida
  import { crearPrivado } from './privado.js';
  const H = { 'X-Corro': '1' }, ME = <?= json_encode($yo[1]) ?>, AM = <?= json_encode($am['a'], JSON_HEX_TAG) ?>;
  const get = async q => { const r = await fetch('api.php?a=' + q, { headers: H, cache: 'no-store' }); if (!r.ok) throw 0; return r.json(); };
  const post = async (a, o) => { const r = await fetch('api.php?a=' + a, { method: 'POST', headers: { ...H, 'Content-Type': 'application/json' }, body: JSON.stringify(o) }); return { ...await r.json().catch(() => ({})), ok: r.ok }; };
  const pv = crearPrivado({ el: () => document.getElementById('pv'), me: () => ME, lang: () => <?= json_encode($en ? 'en' : 'es') ?>, get, post,
    say: (c, x) => { const p = document.getElementById('pvMsg'); p.className = c === 'dn' ? 'error' : 'ok'; p.textContent = x; },
    notify: (x, tag) => { try { if (document.hidden && Notification.permission === 'granted' && localStorage.getItem('corro.notif') === '1') navigator.serviceWorker.getRegistration().then(r => r ? r.showNotification('Corro', { body: x, tag, icon: 'iconos/icono-192.png' }) : new Notification('Corro', { body: x, tag })).catch(() => {}); } catch (_) {} },
    amigos: () => AM, nombre: () => null, cambio: () => {} });
  pv.render();
  setInterval(async () => { try { pv.pulse((await get('pconv')).conv); } catch (_) {} }, 5000);
  </script>
<?php endif ?>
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
    <input id="invitacion" name="invitacion" required maxlength="20" autocomplete="off" spellcheck="false" value="<?= h($campo('invitacion') ?: (is_string($_GET['inv'] ?? null) ? $_GET['inv'] : '')) ?>" autofocus<?= $off ?>>
    <label for="usuario"><?= $T['usuario'] ?></label>
    <input id="usuario" name="usuario" required minlength="2" maxlength="24" autocomplete="username" value="<?= $val('usuario') ?>"<?= $off ?>>
    <label for="nick"><?= $T['nick'] ?></label>
    <input id="nick" name="nick" required minlength="2" maxlength="24" autocomplete="nickname" value="<?= $val('nick') ?>"<?= $off ?>>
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
