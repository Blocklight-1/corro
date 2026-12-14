<?php
// Panel Dev (index.php?dev): invitaciones, cuentas y todas las partidas, para dar soporte.
// Para entrar hacen falta los dos códigos del panel (DEV_ACCESO y DEV_PANEL); la sesión dura 2 horas.
// Las contraseñas no se pueden ver (se guardan cifradas sin vuelta atrás): el Dev las restablece.
declare(strict_types=1);

date_default_timezone_set('Europe/Madrid');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$campo = fn(string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
// pestañas del panel; tras cada acción se vuelve a la pestaña donde se hizo
const PESTANAS = ['invitaciones' => 'Invitaciones', 'cuentas' => 'Cuentas', 'partidas' => 'Partidas'];
$volver = function (string $msg = '', string $sid = '') {
    $p = ['invitar' => 'invitaciones', 'anular' => 'invitaciones', 'cclave' => 'cuentas', 'bloquear' => 'cuentas', 'crear' => 'cuentas', '' => 'cuentas'][$_POST['accion'] ?? ''] ?? 'partidas';
    header('Location: ./?dev&p=' . $p . ($msg ? '&m=' . $msg : '') . ($sid ? '#s-' . $sid : ''), true, 303);
    exit;
};
$error = dev_configurado() ? '' : 'Faltan DEV_ACCESO y DEV_PANEL en datos/config.php.';

if (isset($_GET['salir'])) { cookie_dev('', 1); $volver(); }

// ---------- entrada con los dos códigos ----------
if (!es_dev()) {
    if ($error === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (bloqueado()) $error = 'Demasiados intentos. Vuelve a probar dentro de 15 minutos.';
        elseif (hash_equals(DEV_ACCESO, $campo('acceso')) && hash_equals(DEV_PANEL, $campo('panel'))) {
            limpiar_fallos();
            cookie_dev(dev_token(), time() + DURACION_DEV);
            $volver();
        } else { registrar_fallo(); $error = 'Algún código no es correcto.'; }
    }
    $off = dev_configurado() ? '' : ' disabled';
    cabeza(false); ?>
  <h2>Panel Dev</h2>
  <p>Para entrar hacen falta los dos códigos. La sesión dura 2 horas.</p>
  <form method="post" action="./?dev">
    <label for="acceso">Código de acceso</label>
    <?= campo_clave('acceso', 'acceso', 'required inputmode="numeric" autocomplete="off" autofocus' . $off, false) ?>
    <label for="panel">Código del panel</label>
    <?= campo_clave('panel', 'panel', 'required autocomplete="off"' . $off, false) ?>
    <button type="submit"<?= $off ?>>Entrar</button>
    <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif ?>
  </form>
  <a class="cambio" href="./">Volver al juego</a>
<?php pie(false);
    return;
}

// ---------- acciones (cada formulario lleva un token ligado a la sesión Dev) ----------
$csrf = firma('csrf.' . $_COOKIE[COOKIE_DEV]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $campo('csrf'))) $volver('token');
    // invitaciones y cuentas
    $cid = $campo('cuenta');
    switch ($campo('accion')) {
    case 'invitar':
        editar(F_INVITACIONES, function (array &$i) { $i[codigo_nuevo()] = ['t' => time(), 'usada' => null]; });
        $volver('invitacion');
    case 'anular':
        editar(F_INVITACIONES, function (array &$i) use ($campo) { if (!($i[$campo('codigo')]['usada'] ?? true)) unset($i[$campo('codigo')]); });
        $volver('anulada');
    case 'cclave':
        if (strlen($_POST['clave'] ?? '') < 8) $volver('corta');
        editar_cuenta($cid, function (array &$c) { $c['hash'] = password_hash((string)$_POST['clave'], PASSWORD_DEFAULT); $c['ver']++; });   // cierra sus sesiones
        $volver('clave');
    case 'bloquear':
        editar_cuenta($cid, function (array &$c) { $c['bloqueada'] = !$c['bloqueada']; $c['ver']++; });
        $volver('bloqueo');
    case 'crear':
        editar_cuenta($cid, function (array &$c) { $c['crear'] = !$c['crear']; });
        $volver('crear');
    }
    $sid = $campo('sala'); $uid = $campo('persona'); $s = sala($sid);
    if (!$s) $volver('nosala');
    $existe = isset($s['personas'][$uid]);
    $quien = $existe ? $s['personas'][$uid]['nombre'] : '';
    switch ($campo('accion')) {
    case 'descargar':                   // la partida tal cual: semilla, reloj y órdenes (se puede recuperar a mano en datos/)
        $p = leer(dir_sala($sid) . '/partida.php', null);
        if (!$p) $volver('vacia', $sid);
        registrar($sid, $s, 'Dev', 'descarga', '', true);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="corro-' . preg_replace('/[^a-z0-9]+/', '-', minus($s['nombre'])) . '-' . date('Ymd-His') . '.json"');
        echo json_encode($p, JSON_UNESCAPED_UNICODE);
        exit;
    case 'vetar':
        if (!$existe) $volver('nopersona', $sid);
        editar_sala($sid, function (array &$x) use ($uid) { $x['personas'][$uid]['vetado'] = !$x['personas'][$uid]['vetado']; });
        registrar($sid, $s, 'Dev', $s['personas'][$uid]['vetado'] ? 'readmision' : 'veto', $quien, true);
        $volver('veto', $sid);
    case 'admin':
        if (!$existe) $volver('nopersona', $sid);
        editar_sala($sid, function (array &$x) use ($uid) { $x['admin'] = $uid; });
        registrar($sid, $s, 'Dev', 'admin', $quien, true);
        $volver('admin', $sid);
    case 'borrar':
        if (minus($campo('confirmar')) !== minus($s['nombre'])) $volver('confirmar', $sid);
        editar(DIR_SALAS . '/indice.php', function (array &$ind) use ($sid) { foreach ($ind as $k => $v) if ($v === $sid) unset($ind[$k]); });
        borrar_carpeta(dir_sala($sid));
        $volver('borrada');
    }
    $volver();
}

// ---------- datos de todas las partidas ----------
$MSG = ['clave' => ['ok', 'Contraseña restablecida. Sus sesiones abiertas se han cerrado.'], 'invitacion' => ['ok', 'Invitación creada: está arriba en la lista.'],
        'anulada' => ['ok', 'Invitación anulada.'], 'bloqueo' => ['ok', 'Hecho: cuenta bloqueada o desbloqueada.'], 'crear' => ['ok', 'Hecho: ya puede o ya no puede crear partidas.'], 'veto' => ['ok', 'Hecho: vetado o readmitido.'],
        'admin' => ['ok', 'Admin cambiado.'], 'borrada' => ['ok', 'Partida borrada.'], 'corta' => ['error', 'La contraseña debe tener al menos 8 caracteres.'],
        'confirmar' => ['error', 'Para borrar, escribe el nombre exacto de la partida.'], 'token' => ['error', 'El formulario ha caducado. Prueba otra vez.'],
        'nosala' => ['error', 'Esa partida ya no existe.'], 'nopersona' => ['error', 'Esa persona ya no existe.'],
        'vacia' => ['error', 'Esa partida todavía no tiene nada guardado.']];
$ACCION = ['alta' => 'Da de alta a', 'permisos' => 'Cambia los permisos de', 'veto' => 'Veta a', 'readmision' => 'Readmite a', 'restablecer' => 'Pone contraseña nueva a',
           'restaurar' => 'Recupera la copia', 'union' => 'Pone código de unión con permisos:', 'unionNo' => 'Quita el código de unión', 'unido' => 'Se une con el código', 'reinicio' => 'Empieza otra partida', 'ajustes' => 'Cambia los ajustes:', 'admin' => 'Hace admin a', 'descarga' => 'Descarga la partida', 'abandona' => 'Abandona la partida'];
$AJN = ['resumen' => 'resumen al entrar', 'votos' => 'votaciones', 'votoMin' => 'importe de las votaciones', 'votoLev' => 'votar el apalancamiento', 'avisos' => 'avisos de precio',
        'notas' => 'notas', 'carteras' => 'carteras individuales', 'retos' => 'retos', 'listaRetos' => 'lista de retos', 'registro' => 'registro', 'pestana' => 'aviso en la pestaña', 'menciones' => 'menciones', 'chatLento' => 'modo lento del chat', 'chatSeg' => 'segundos del modo lento', 'chat' => 'chat siempre visible', 'actividad' => 'actividad en directo', 'sistema' => 'avisos del sistema', 'apuestas' => 'apuestas', 'temporada' => 'temporadas', 'tempAnios' => 'años de la temporada', 'tempFecha' => 'fecha de fin de la temporada', 'velEmpate' => 'empate en la velocidad', 'votoModo' => 'cómo se aprueban las propuestas'];
$fecha = fn($t) => $t ? date('d/m/Y H:i', (int)$t) : '—';
$TEMAS = ['normal' => 'Mercado normal', 'crash87' => 'Lunes negro', 'crisis08' => 'Crisis financiera', 'bubble' => 'Burbuja tecnológica'];
$PERM = ['jugar' => 'Jugar', 'operar' => 'Operar', 'reiniciar' => 'Reiniciar', 'gestionar' => 'Gestionar'];

$salas = [];
foreach (leer(DIR_SALAS . '/indice.php') as $sid) {
    $s = sala((string)$sid);
    if (!$s) continue;
    $d = dir_sala((string)$sid);
    $p = leer("$d/partida.php", null);
    $meta = $p ? ['t' => filemtime("$d/partida.php"), 'seed' => $p['seed'] ?? '?', 'scn' => $p['scn'] ?? '', 'ev' => count($p['log'] ?? []),
                  'vel' => end($p['reloj'])['v'] ?? 0] : [];
    $copias = glob("$d/copias/*.php") ?: [];
    $kb = 0; foreach (array_merge(glob("$d/*.php") ?: [], $copias) as $f) $kb += filesize($f);
    $salas[] = ['id' => (string)$sid, 's' => $s, 'meta' => $meta, 'visto' => leer("$d/presencia.php"), 'msgs' => count(leer("$d/mensajes.php")), 'reg' => array_slice(array_reverse(leer("$d/registro.php")), 0, 10),
                'copias' => count($copias), 'kb' => round($kb / 1024)];
}
usort($salas, fn($a, $b) => ($b['meta']['t'] ?? $b['s']['creada']) <=> ($a['meta']['t'] ?? $a['s']['creada']));
$cuentas = cuentas();
$invitaciones = array_reverse(leer(F_INVITACIONES), true);
$enSalas = [];                                           // cuenta -> nombres de sus partidas
foreach ($salas as $x) foreach ($x['s']['personas'] as $k => $p) $enSalas[(string)$k][] = $x['s']['nombre'] . ($p['vetado'] ? ' (vetado)' : '');
$token = '<input type="hidden" name="csrf" value="' . h($csrf) . '">';
$m = $MSG[(string)($_GET['m'] ?? '')] ?? null;
$pest = isset(PESTANAS[$_GET['p'] ?? '']) ? $_GET['p'] : 'cuentas';
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$casa = fn(string ...$t) => $q === '' || array_filter($t, fn($x) => str_contains(minus($x), minus($q)));   // buscador
$libres = count(array_filter($invitaciones, fn($i) => !$i['usada']));
$web = (es_https() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
$cuenta = fn(?string $id) => isset($cuentas[$id]) ? nick($cuentas[$id]) . ' (' . $cuentas[$id]['nombre'] . ')' : '?';

cabeza(false, '1100px', 'Corro · Panel Dev'); ?>
  <div class="arriba">
    <h2>Panel Dev</h2>
    <form method="get" action="./"><input type="hidden" name="dev" value=""><input type="hidden" name="salir" value=""><button class="peq sec">Salir del panel</button></form>
  </div>
  <?php if ($m): ?><p class="<?= $m[0] ?>" role="status"><?= h($m[1]) ?></p><?php endif ?>
  <nav class="pestanas">
<?php foreach (PESTANAS as $k => $n): ?>
    <a href="./?dev&p=<?= $k ?>"<?= $k === $pest ? ' aria-current="page"' : '' ?>><?= $n ?> <span><?= ['invitaciones' => $libres . ' libres', 'cuentas' => count($cuentas), 'partidas' => count($salas)][$k] ?></span></a>
<?php endforeach ?>
  </nav>
<?php if ($pest !== 'invitaciones'): ?>
  <form method="get" action="./" class="linea buscar"><input type="hidden" name="dev" value=""><input type="hidden" name="p" value="<?= $pest ?>">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Buscar por nombre" aria-label="Buscar por nombre"><button class="peq sec">Buscar</button>
    <?php if ($q !== ''): ?><a href="./?dev&p=<?= $pest ?>">Quitar filtro</a><?php endif ?></form>
<?php endif ?>

<?php if ($pest === 'invitaciones'): ?>
  <p class="mu">Cada código sirve para crear una sola cuenta. Lo más cómodo es copiar el enlace y mandarlo: abre el registro con el código ya puesto.</p>
  <form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="invitar"><button class="peq">Crear invitación</button></form>
  <?php if ($invitaciones): ?>
  <table>
    <thead><tr><th>Código</th><th>Creada</th><th>Estado</th><th></th></tr></thead>
    <tbody>
<?php foreach ($invitaciones as $cod => $i): $cod = (string)$cod; ?>
      <tr><td><b><?= h($cod) ?></b></td><td class="mu"><?= $fecha($i['t']) ?></td>
        <td><?= $i['usada'] ? 'Usada por <b>' . h($cuenta($i['usada'])) . '</b> el ' . $fecha($i['tu'] ?? null) : '<span class="wa">Libre</span>' ?></td>
        <td><?php if (!$i['usada']): ?><div class="acciones"><button type="button" class="peq" data-copiar="<?= h($web . '?registro&inv=' . $cod) ?>">Copiar enlace</button>
          <button type="button" class="peq sec" data-copiar="<?= h($cod) ?>">Copiar código</button><form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="anular"><input type="hidden" name="codigo" value="<?= h($cod) ?>"><button class="peq peligro">Anular</button></form></div><?php endif ?></td></tr>
<?php endforeach ?>
    </tbody>
  </table>
  <?php endif ?>

<?php elseif ($pest === 'cuentas'): ?>
  <p class="mu">Las contraseñas no se pueden ver: están cifradas sin vuelta atrás. Si alguien la olvida, ponle una nueva y dísela.</p>
  <?php if ($cuentas): ?>
  <table>
    <thead><tr><th>Nick · usuario</th><th>Alta</th><th>Partidas</th><th>Nueva contraseña</th><th>Acciones</th></tr></thead>
    <tbody>
<?php foreach ($cuentas as $cid => $c): $cid = (string)$cid; if (!$casa(nick($c), $c['nombre'])) continue; ?>
      <tr>
        <td><b><?= h(nick($c)) ?></b> <span class="mu"><?= h($c['nombre']) ?></span><?= $c['crear'] ? ' <span class="wa">crea partidas</span>' : '' ?><?= $c['bloqueada'] ? ' <span class="dn">bloqueada</span>' : '' ?></td>
        <td class="mu"><?= $fecha($c['alta']) ?></td>
        <td class="mu"><?= h(implode(', ', $enSalas[$cid] ?? []) ?: '—') ?></td>
        <td><form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="cclave"><input type="hidden" name="cuenta" value="<?= h($cid) ?>">
          <?= campo_clave('c-' . $cid, 'clave', 'minlength="8" required autocomplete="new-password" aria-label="Nueva contraseña para ' . h($c['nombre']) . '" placeholder="Mín. 8"', false) ?>
          <button class="peq">Poner</button></form></td>
        <td><div class="acciones">
          <a href="./?perfil=<?= h($cid) ?>">Ver perfil</a>
          <form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="crear"><input type="hidden" name="cuenta" value="<?= h($cid) ?>">
            <button class="peq sec"><?= $c['crear'] ? 'Quitar crear partidas' : 'Dejar crear partidas' ?></button></form>
          <form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="bloquear"><input type="hidden" name="cuenta" value="<?= h($cid) ?>">
            <button class="peq <?= $c['bloqueada'] ? 'sec' : 'peligro' ?>"><?= $c['bloqueada'] ? 'Desbloquear' : 'Bloquear' ?></button></form>
        </div></td>
      </tr>
<?php endforeach ?>
    </tbody>
  </table>
  <?php else: ?><p>Todavía no hay cuentas: crea una invitación y regístrate con ella.</p><?php endif ?>
  <?php $vistas = array_reverse(leer(DIR_DATOS . '/vistas_dev.php')); if ($vistas): ?>
  <h3>Perfiles con apartados ocultos que ha visto el Dev</h3>
  <p class="mu"><?php foreach (array_slice($vistas, 0, 30) as $v): ?><?= $fecha($v['t']) ?>: <?= h(isset($cuentas[$v['u']]) ? nick($cuentas[$v['u']]) : '?') ?>. <?php endforeach ?></p>
  <?php endif ?>

<?php else: ?>
<?php foreach ($salas as $x): $s = $x['s']; $sid = $x['id']; if (!$casa($s['nombre'], ...array_column($s['personas'], 'nombre'))) continue; ?>
  <details id="s-<?= h($sid) ?>"<?= count($salas) === 1 || $q !== '' ? ' open' : '' ?>>
    <summary>
      <b><?= h($s['nombre']) ?></b>
      <span><?= h($TEMAS[$s['tema']] ?? $s['tema']) ?><?= $s['desc'] ? '. ' . h($s['desc']) : '' ?></span>
      <span>Admin: <?= h($s['personas'][$s['admin']]['nombre'] ?? '?') ?></span>
      <span><?= count($s['personas']) ?> personas</span>
      <span>Última actividad: <?= $fecha($x['meta']['t'] ?? null) ?></span>
    </summary>
    <div class="cifras">
      <span>Creada: <?= $fecha($s['creada']) ?></span>
      <span>Semilla: <?= h($x['meta']['seed'] ?? '—') ?></span>
      <span>Órdenes: <?= (int)($x['meta']['ev'] ?? 0) ?></span>
      <span>Velocidad: <?= ($x['meta']['vel'] ?? 0) ? (int)$x['meta']['vel'] . ' ticks/s' : 'en pausa' ?></span>
      <span>Mensajes: <?= $x['msgs'] ?></span>
      <span>Copias: <?= $x['copias'] ?></span>
      <span>Ocupa: <?= $x['kb'] ?> kB</span>
    </div>
    <table>
      <thead><tr><th>Persona</th><th>Permisos</th><th>En la partida desde</th><th>Última conexión</th><th>Acciones</th></tr></thead>
      <tbody>
<?php foreach ($s['personas'] as $uid => $p): $uid = (string)$uid; $adm = $s['admin'] === $uid; ?>
        <tr>
          <td><b><?= h($p['nombre']) ?></b><?= $adm ? ' <span class="wa">admin</span>' : '' ?><?= $p['vetado'] ? ' <span class="dn">vetado</span>' : '' ?></td>
          <td class="mu"><?= $adm ? 'Todos' : (implode(', ', array_map(fn($k) => $PERM[$k], $p['permisos'])) ?: 'Ninguno (solo mirar)') ?></td>
          <td class="mu"><?= $fecha($p['alta']) ?></td>
          <td class="mu"><?= $fecha($x['visto'][$uid]['t'] ?? null) ?></td>
          <td><div class="acciones">
            <form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="vetar">
              <input type="hidden" name="sala" value="<?= h($sid) ?>"><input type="hidden" name="persona" value="<?= h($uid) ?>">
              <button class="peq <?= $p['vetado'] ? 'sec' : 'peligro' ?>"><?= $p['vetado'] ? 'Readmitir' : 'Vetar' ?></button></form>
            <?php if (!$adm): ?>
            <form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="admin">
              <input type="hidden" name="sala" value="<?= h($sid) ?>"><input type="hidden" name="persona" value="<?= h($uid) ?>">
              <button class="peq sec">Hacer admin</button></form>
            <?php endif ?>
          </div></td>
        </tr>
<?php endforeach ?>
      </tbody>
    </table>
    <?php $df = array_reverse(leer(dir_sala($sid) . '/desfases.php')); if ($df): ?>
    <h3 class="dn">Desfases: navegadores que calcularon distinto</h3>
    <p class="mu"><?php foreach (array_slice($df, 0, 10) as $f): ?><?= $fecha($f['t']) ?>, día <?= (int)$f['d'] ?> (<?= $f['a'] === 'vuelta' ? 'se volvió a la última foto buena' : 'se repitió' ?>): <?= h($f['q']) ?>. <?php endforeach ?></p>
    <?php endif ?>
    <?php if ($x['reg']): ?>
    <h3>Últimas acciones de admin y Dev</h3>
    <table><tbody>
<?php foreach ($x['reg'] as $r): ?>
      <tr><td class="mu"><?= $fecha($r['t']) ?></td><td><b><?= h($r['q']) ?></b><?= $r['dev'] ? ' <span class="wa">Dev</span>' : '' ?></td><td><?= h(($ACCION[$r['a']] ?? $r['a']) . ($r['s'] === '' ? '' : ' ' . ($r['a'] === 'ajustes' ? implode(', ', array_map(fn($k) => $AJN[$k] ?? $k, explode(', ', $r['s']))) : $r['s']))) ?></td></tr>
<?php endforeach ?>
    </tbody></table>
    <?php endif ?>
    <div class="acciones">
    <form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="descargar"><input type="hidden" name="sala" value="<?= h($sid) ?>">
      <button class="peq sec">Descargar la partida</button></form>
    <form method="post" action="./?dev" class="linea borrar"><?= $token ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="sala" value="<?= h($sid) ?>">
      <input name="confirmar" required autocomplete="off" aria-label="Escribe el nombre de la partida para borrarla" placeholder="Escribe «<?= h($s['nombre']) ?>» para borrarla">
      <button class="peq peligro">Borrar partida</button></form>
    </div>
  </details>
<?php endforeach ?>
<?php if (!$salas): ?><p>Todavía no hay partidas.</p><?php endif ?>
<?php endif ?>
<?php pie(false);
