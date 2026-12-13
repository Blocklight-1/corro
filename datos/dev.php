<?php
// Panel Dev (index.php?dev): todas las partidas y sus personas, para dar soporte.
// Para entrar hacen falta los dos códigos del panel (DEV_ACCESO y DEV_PANEL); la sesión dura 2 horas.
// Las contraseñas no se pueden ver (se guardan cifradas sin vuelta atrás): el Dev las restablece.
declare(strict_types=1);

date_default_timezone_set('Europe/Madrid');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$campo = fn(string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$volver = function (string $msg = '', string $sid = '') {
    header('Location: ./?dev' . ($msg ? '&m=' . $msg : '') . ($sid ? '#s-' . $sid : ''), true, 303);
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
    $sid = $campo('sala'); $uid = $campo('persona'); $s = sala($sid);
    if (!$s) $volver('nosala');
    $existe = isset($s['personas'][$uid]);
    $quien = $existe ? $s['personas'][$uid]['nombre'] : '';
    switch ($campo('accion')) {
    case 'descargar':                   // la partida, en el mismo formato que «Descargar» del juego (se puede cargar con «Cargar»)
        $txt = @file_get_contents(dir_sala($sid) . '/partida.php');
        if ($txt === false) $volver('vacia', $sid);
        $txt = substr($txt, strlen(CABECERA));
        $estado = substr($txt, strpos($txt, "\n") + 1);
        registrar($sid, $s, 'Dev', 'descarga', '', true);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="corro-' . preg_replace('/[^a-z0-9]+/', '-', minus($s['nombre'])) . '-' . date('Ymd-His') . '.json"');
        echo '{"app":"corro","v":1,"saved":"' . date('c') . '","state":' . $estado . '}';
        exit;
    case 'clave':
        if (!$existe) $volver('nopersona', $sid);
        if (strlen($_POST['clave'] ?? '') < 8) $volver('corta', $sid);
        editar_sala($sid, function (array &$x) use ($uid) {
            $x['personas'][$uid]['hash'] = password_hash((string)$_POST['clave'], PASSWORD_DEFAULT);
            $x['personas'][$uid]['ver']++;                       // cierra sus sesiones abiertas
        });
        registrar($sid, $s, 'Dev', 'restablecer', $quien, true);
        $volver('clave', $sid);
    case 'vetar':
        if (!$existe) $volver('nopersona', $sid);
        editar_sala($sid, function (array &$x) use ($uid) {
            $x['personas'][$uid]['vetado'] = !$x['personas'][$uid]['vetado'];
            $x['personas'][$uid]['ver']++;
        });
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
$MSG = ['clave' => ['ok', 'Contraseña restablecida. Sus sesiones abiertas se han cerrado.'], 'veto' => ['ok', 'Hecho: vetado o readmitido.'],
        'admin' => ['ok', 'Admin cambiado.'], 'borrada' => ['ok', 'Partida borrada.'], 'corta' => ['error', 'La contraseña debe tener al menos 8 caracteres.'],
        'confirmar' => ['error', 'Para borrar, escribe el nombre exacto de la partida.'], 'token' => ['error', 'El formulario ha caducado. Prueba otra vez.'],
        'nosala' => ['error', 'Esa partida ya no existe.'], 'nopersona' => ['error', 'Esa persona ya no existe.'],
        'vacia' => ['error', 'Esa partida todavía no tiene nada guardado.']];
$ACCION = ['alta' => 'Da de alta a', 'permisos' => 'Cambia los permisos de', 'veto' => 'Veta a', 'readmision' => 'Readmite a', 'restablecer' => 'Pone contraseña nueva a',
           'restaurar' => 'Recupera la copia', 'reinicio' => 'Empieza otra partida', 'ajustes' => 'Cambia los ajustes:', 'admin' => 'Hace admin a', 'descarga' => 'Descarga la partida'];
$AJN = ['resumen' => 'resumen al entrar', 'votos' => 'votaciones', 'votoMin' => 'importe de las votaciones', 'votoLev' => 'votar el apalancamiento', 'avisos' => 'avisos de precio',
        'notas' => 'notas', 'carteras' => 'carteras individuales', 'retos' => 'retos', 'listaRetos' => 'lista de retos', 'registro' => 'registro', 'pestana' => 'aviso en la pestaña', 'menciones' => 'menciones'];
$fecha = fn($t) => $t ? date('d/m/Y H:i', (int)$t) : '—';
$euros = fn($e) => $e === null ? '—' : number_format((float)$e, 2, ',', '.') . ' €';
$TEMAS = ['normal' => 'Mercado normal', 'crash87' => 'Lunes negro', 'crisis08' => 'Crisis financiera', 'bubble' => 'Burbuja tecnológica'];
$PERM = ['jugar' => 'Jugar', 'operar' => 'Operar', 'reiniciar' => 'Reiniciar', 'gestionar' => 'Gestionar'];

$salas = [];
foreach (leer(DIR_SALAS . '/indice.php') as $sid) {
    $s = sala((string)$sid);
    if (!$s) continue;
    $d = dir_sala((string)$sid);
    $h = @fopen("$d/partida.php", 'r');
    $meta = [];
    if ($h) { fgets($h); $meta = json_decode((string)fgets($h), true) ?: []; fclose($h); }
    $copias = glob("$d/copias/*.php") ?: [];
    $kb = 0; foreach (array_merge(glob("$d/*.php") ?: [], $copias) as $f) $kb += filesize($f);
    $salas[] = ['id' => (string)$sid, 's' => $s, 'meta' => $meta, 'visto' => leer("$d/presencia.php"), 'msgs' => count(leer("$d/mensajes.php")), 'reg' => array_slice(array_reverse(leer("$d/registro.php")), 0, 10),
                'copias' => count($copias), 'kb' => round($kb / 1024)];
}
usort($salas, fn($a, $b) => ($b['meta']['t'] ?? $b['s']['creada']) <=> ($a['meta']['t'] ?? $a['s']['creada']));
$personas = array_sum(array_map(fn($x) => count($x['s']['personas']), $salas));
$token = '<input type="hidden" name="csrf" value="' . h($csrf) . '">';
$m = $MSG[(string)($_GET['m'] ?? '')] ?? null;

cabeza(false, '1100px', 'Corro · Panel Dev'); ?>
  <div class="arriba">
    <h2>Panel Dev</h2>
    <form method="get" action="./"><input type="hidden" name="dev" value=""><input type="hidden" name="salir" value=""><button class="peq sec">Salir del panel</button></form>
  </div>
  <?php if ($m): ?><p class="<?= $m[0] ?>" role="status"><?= h($m[1]) ?></p><?php endif ?>
  <div class="cifras"><span><b><?= count($salas) ?></b> partidas</span><span><b><?= $personas ?></b> personas</span>
    <span>Las contraseñas no se pueden ver: están cifradas sin vuelta atrás. Si alguien la olvida, ponle una nueva y dísela.</span></div>

<?php foreach ($salas as $x): $s = $x['s']; $sid = $x['id']; ?>
  <details id="s-<?= h($sid) ?>"<?= count($salas) === 1 ? ' open' : '' ?>>
    <summary>
      <b><?= h($s['nombre']) ?></b>
      <span><?= h($TEMAS[$s['tema']] ?? $s['tema']) ?><?= $s['desc'] ? '. ' . h($s['desc']) : '' ?></span>
      <span>Admin: <?= h($s['personas'][$s['admin']]['nombre'] ?? '?') ?></span>
      <span><?= count($s['personas']) ?> personas</span>
      <span>Última partida guardada: <?= $fecha($x['meta']['t'] ?? null) ?></span>
    </summary>
    <div class="cifras">
      <span>Creada: <?= $fecha($s['creada']) ?></span>
      <span>Fecha en el juego: <?= isset($x['meta']['d']) ? date('d/m/Y', (int)($x['meta']['d'] / 1000)) : '—' ?></span>
      <span>Patrimonio: <?= $euros($x['meta']['e'] ?? null) ?></span>
      <span>Guardados: <?= (int)($x['meta']['v'] ?? 0) ?></span>
      <span>Mensajes: <?= $x['msgs'] ?></span>
      <span>Copias: <?= $x['copias'] ?></span>
      <span>Ocupa: <?= $x['kb'] ?> kB</span>
    </div>
    <table>
      <thead><tr><th>Persona</th><th>Permisos</th><th>Alta</th><th>Última conexión</th><th>Nueva contraseña</th><th>Acciones</th></tr></thead>
      <tbody>
<?php foreach ($s['personas'] as $uid => $p): $uid = (string)$uid; $adm = $s['admin'] === $uid; ?>
        <tr>
          <td><b><?= h($p['nombre']) ?></b><?= $adm ? ' <span class="wa">admin</span>' : '' ?><?= $p['vetado'] ? ' <span class="dn">vetado</span>' : '' ?></td>
          <td class="mu"><?= $adm ? 'Todos' : (implode(', ', array_map(fn($k) => $PERM[$k], $p['permisos'])) ?: 'Ninguno (solo mirar)') ?></td>
          <td class="mu"><?= $fecha($p['alta']) ?></td>
          <td class="mu"><?= $fecha($x['visto'][$uid]['t'] ?? null) ?></td>
          <td>
            <form method="post" action="./?dev" class="linea"><?= $token ?><input type="hidden" name="accion" value="clave">
              <input type="hidden" name="sala" value="<?= h($sid) ?>"><input type="hidden" name="persona" value="<?= h($uid) ?>">
              <?= campo_clave('c-' . $uid, 'clave', 'minlength="8" required autocomplete="new-password" aria-label="Nueva contraseña para ' . h($p['nombre']) . '" placeholder="Mín. 8"', false) ?>
              <button class="peq">Poner</button></form>
          </td>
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
<?php pie(false);
