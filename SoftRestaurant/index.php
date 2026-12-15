<?php
require_once __DIR__ . '/Config/conexion.php';

$vistasPermitidas = ['inicio', 'reservaciones', 'mesas', 'menu', 'caja', 'ordenes', 'resumen', 'actividad'];
$vista = $_GET['vista'] ?? 'inicio';
if (!in_array($vista, $vistasPermitidas, true)) $vista = 'inicio';
$mensaje = '';
$tipoMensaje = 'success';
if (isset($_GET['mensaje'])) {
    $mensaje = (string) $_GET['mensaje'];
    $tipoMensaje = ($_GET['tipo'] ?? '') === 'error' ? 'error' : 'success';
}
$mesaElegida = filter_input(INPUT_GET, 'mesa', FILTER_VALIDATE_INT) ?: 0;
$edicion = ['id_reservacion' => '', 'nombre_cliente' => '', 'telefono' => '', 'fecha_reservacion' => '', 'hora_reservacion' => '', 'personas' => 1, 'id_mesa' => ''];

function volverConMensaje(string $texto, string $tipo = 'success'): void {
    header('Location: index.php?vista=reservaciones&mensaje=' . urlencode($texto) . '&tipo=' . urlencode($tipo));
    exit;
}

if ($vista === 'reservaciones') {
    if (isset($_GET['mensaje'])) {
        $mensaje = (string) $_GET['mensaje'];
        $tipoMensaje = ($_GET['tipo'] ?? '') === 'error' ? 'error' : 'success';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        $id = filter_input(INPUT_POST, 'id_reservacion', FILTER_VALIDATE_INT);
        if ($accion === 'eliminar' && $id) {
            $conexion->prepare('DELETE FROM reservaciones WHERE id_reservacion = ?')->execute([$id]);
            volverConMensaje('Reservación eliminada.');
        }
        if ($accion === 'cancelar' && $id) {
            $conexion->prepare("UPDATE reservaciones SET estado = 'Cancelada' WHERE id_reservacion = ?")->execute([$id]);
            volverConMensaje('Reservación cancelada.');
        }
        if (in_array($accion, ['crear', 'actualizar'], true)) {
            $nombre = trim($_POST['nombre_cliente'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $fecha = $_POST['fecha_reservacion'] ?? '';
            $hora = $_POST['hora_reservacion'] ?? '';
            $personas = filter_input(INPUT_POST, 'personas', FILTER_VALIDATE_INT);
            $mesa = filter_input(INPUT_POST, 'id_mesa', FILTER_VALIDATE_INT);
            if ($nombre === '' || !$fecha || !$hora || !$personas || !$mesa) volverConMensaje('Completa los datos obligatorios.', 'error');
            $duplicada = $conexion->prepare("SELECT COUNT(*) FROM reservaciones WHERE id_mesa = ? AND fecha_reservacion = ? AND hora_reservacion = ? AND estado = 'Activa' AND id_reservacion <> ?");
            $duplicada->execute([$mesa, $fecha, $hora, $id ?: 0]);
            if ((int) $duplicada->fetchColumn() > 0) volverConMensaje('Esa mesa ya tiene una reservación en ese horario.', 'error');
            if ($accion === 'crear') {
                $conexion->prepare('INSERT INTO reservaciones (nombre_cliente, telefono, fecha_reservacion, hora_reservacion, personas, id_mesa) VALUES (?, ?, ?, ?, ?, ?)')->execute([$nombre, $telefono ?: null, $fecha, $hora, $personas, $mesa]);
                volverConMensaje('Reservación creada correctamente.');
            }
            if ($id) {
                $conexion->prepare('UPDATE reservaciones SET nombre_cliente = ?, telefono = ?, fecha_reservacion = ?, hora_reservacion = ?, personas = ?, id_mesa = ? WHERE id_reservacion = ?')->execute([$nombre, $telefono ?: null, $fecha, $hora, $personas, $mesa, $id]);
                volverConMensaje('Reservación actualizada.');
            }
        }
    }
    if (isset($_GET['editar']) && ($idEditar = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT))) {
        $consulta = $conexion->prepare('SELECT * FROM reservaciones WHERE id_reservacion = ?');
        $consulta->execute([$idEditar]);
        $edicion = $consulta->fetch() ?: $edicion;
    }
    $mesas = $conexion->query('SELECT id_mesa, numero_mesa, capacidad FROM mesas ORDER BY numero_mesa')->fetchAll();
    $reservaciones = $conexion->query('SELECT r.*, m.numero_mesa FROM reservaciones r INNER JOIN mesas m ON m.id_mesa = r.id_mesa ORDER BY r.fecha_reservacion DESC, r.hora_reservacion DESC')->fetchAll();
}

if ($vista === 'mesas') {
    $mesasVista = $conexion->query('SELECT * FROM mesas ORDER BY numero_mesa')->fetchAll();
}
if ($vista === 'menu') {
    $platillos = $conexion->query('SELECT m.*, c.nombre_categoria FROM menu m LEFT JOIN categorias c ON c.id_categoria = m.id_categoria ORDER BY c.id_categoria, m.nombre')->fetchAll();
}
if ($vista === 'caja') {
    $caja = $conexion->query("SELECT COUNT(*) AS pagos, COALESCE(SUM(total), 0) AS total FROM pagos WHERE DATE(fecha_pago) = CURDATE()")->fetch();
}
if ($vista === 'resumen') {
    $resumen = $conexion->query("SELECT COUNT(*) AS ordenes, COALESCE(SUM(p.total), 0) AS ventas FROM ordenes o LEFT JOIN pagos p ON p.id_orden = o.id_orden WHERE DATE(o.fecha_orden) = CURDATE()")->fetch();
    $reservasHoy = $conexion->query("SELECT COUNT(*) FROM reservaciones WHERE fecha_reservacion = CURDATE() AND estado = 'Activa'")->fetchColumn();
}
if ($vista === 'actividad') {
    $actividadReservas = $conexion->query("SELECT nombre_cliente, fecha_creacion, estado FROM reservaciones ORDER BY fecha_creacion DESC LIMIT 5")->fetchAll();
}
require_once __DIR__ . '/Config/ordenes.php';
require_once __DIR__ . '/Config/inicio.php';
?>
<!doctype html>
<html lang="es-MX">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SoftRestaurant | <?= ucfirst($vista) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="styles.css">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">S</span><span>Soft<span>Restaurant</span></span></a>
    <nav class="main-nav"><a class="<?= $vista === 'inicio' ? 'active' : '' ?>" href="index.php">Inicio</a><a class="<?= $vista === 'reservaciones' ? 'active' : '' ?>" href="index.php?vista=reservaciones">Reservaciones</a><a class="<?= $vista === 'mesas' ? 'active' : '' ?>" href="index.php?vista=mesas">Mesas</a><a class="<?= $vista === 'menu' ? 'active' : '' ?>" href="index.php?vista=menu">Menú</a><a class="<?= $vista === 'ordenes' ? 'active' : '' ?>" href="index.php?vista=ordenes">Órdenes</a><a class="<?= $vista === 'caja' ? 'active' : '' ?>" href="index.php?vista=caja">Caja</a></nav>
    <a class="profile-button" href="index.php"><span class="avatar">A</span><span class="profile-name">Administración</span></a>
  </header>
  <?php if ($vista === 'reservaciones'): ?>
    <main class="page-content reservations-page">
      <section class="welcome-row"><div><p class="eyebrow">ADMINISTRACIÓN</p><h1>Reservaciones</h1><p class="welcome-copy">Crea, edita, cancela o elimina una reservación.</p></div></section>
      <?php if ($mensaje): ?><p class="notice <?= htmlspecialchars($tipoMensaje) ?>"><?= htmlspecialchars($mensaje) ?></p><?php endif; ?>
      <section class="reservation-layout">
        <form class="reservation-form" method="post">
          <input type="hidden" name="accion" value="<?= $edicion['id_reservacion'] ? 'actualizar' : 'crear' ?>"><input type="hidden" name="id_reservacion" value="<?= htmlspecialchars((string) $edicion['id_reservacion']) ?>">
          <div class="section-heading"><div><p class="eyebrow">FORMULARIO</p><h2><?= $edicion['id_reservacion'] ? 'Editar reservación' : 'Nueva reservación' ?></h2></div></div>
          <label>Nombre del cliente<input name="nombre_cliente" required value="<?= htmlspecialchars($edicion['nombre_cliente']) ?>"></label>
          <label>Teléfono<input name="telefono" type="tel" value="<?= htmlspecialchars((string) $edicion['telefono']) ?>"></label>
          <div class="form-row"><label>Fecha<input name="fecha_reservacion" type="date" required min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars((string) $edicion['fecha_reservacion']) ?>"></label><label>Hora<input name="hora_reservacion" type="time" required value="<?= htmlspecialchars(substr((string) $edicion['hora_reservacion'], 0, 5)) ?>"></label></div>
          <div class="form-row"><label>Personas<input name="personas" type="number" min="1" required value="<?= htmlspecialchars((string) $edicion['personas']) ?>"></label><label>Mesa<select name="id_mesa" required><?php if (!$mesas): ?><option value="" selected disabled>No hay mesas registradas</option><?php else: ?><option value="" disabled <?= $edicion['id_mesa'] ? '' : 'selected' ?>>Elige una mesa</option><?php foreach ($mesas as $mesa): ?><option value="<?= $mesa['id_mesa'] ?>" <?= (string) $edicion['id_mesa'] === (string) $mesa['id_mesa'] ? 'selected' : '' ?>>Mesa <?= $mesa['numero_mesa'] ?> (<?= $mesa['capacidad'] ?> pers.)</option><?php endforeach; ?><?php endif; ?></select></label></div>
          <div class="form-actions"><button class="primary-button" type="submit"><?= $edicion['id_reservacion'] ? 'Guardar cambios' : 'Guardar reservación' ?></button><a class="secondary-button" href="index.php?vista=reservaciones">Limpiar</a></div>
        </form>
        <section class="reservation-list"><div class="section-heading"><div><p class="eyebrow">REGISTROS</p><h2>Reservaciones registradas</h2></div></div>
          <?php if (!$reservaciones): ?><p class="empty-state">Aún no hay reservaciones. Crea la primera desde el formulario.</p><?php endif; ?>
          <?php foreach ($reservaciones as $reserva): ?><article class="reservation-item <?= $reserva['estado'] === 'Cancelada' ? 'is-cancelled' : '' ?>"><div><strong><?= htmlspecialchars($reserva['nombre_cliente']) ?></strong><p>Mesa <?= htmlspecialchars((string) $reserva['numero_mesa']) ?> · <?= htmlspecialchars($reserva['fecha_reservacion']) ?> · <?= htmlspecialchars(substr($reserva['hora_reservacion'], 0, 5)) ?> · <?= htmlspecialchars((string) $reserva['personas']) ?> personas</p><small><?= htmlspecialchars($reserva['estado']) ?></small></div><div class="reservation-actions"><a href="index.php?vista=reservaciones&editar=<?= $reserva['id_reservacion'] ?>">Editar</a><?php if ($reserva['estado'] === 'Activa'): ?><form method="post"><input type="hidden" name="accion" value="cancelar"><input type="hidden" name="id_reservacion" value="<?= $reserva['id_reservacion'] ?>"><button type="submit">Cancelar</button></form><?php endif; ?><form method="post" onsubmit="return confirm('¿Eliminar esta reservación?');"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id_reservacion" value="<?= $reserva['id_reservacion'] ?>"><button class="danger" type="submit">Borrar</button></form></div></article><?php endforeach; ?>
        </section>
      </section>
    </main>
  <?php elseif ($vista === 'mesas'): ?>
    <main class="page-content simple-page"><p class="eyebrow">OPERACIÓN</p><h1>Mesas</h1><p class="welcome-copy">Consulta el estado actual de las mesas.</p><section class="simple-panel"><?php if (!$mesasVista): ?><p class="empty-state">Aún no hay mesas registradas. Agrega mesas desde tu base de datos para poder asignarlas a reservaciones.</p><?php else: ?><?php foreach ($mesasVista as $mesa): ?><article class="simple-item"><strong>Mesa <?= htmlspecialchars((string) $mesa['numero_mesa']) ?></strong><span><?= htmlspecialchars($mesa['capacidad']) ?> personas</span><small class="status <?= strtolower($mesa['estado']) ?>"><?= htmlspecialchars($mesa['estado']) ?></small><a class="secondary-button" href="index.php?vista=menu&mesa=<?= (int) $mesa['id_mesa'] ?>">Pedir platillos</a></article><?php endforeach; ?><?php endif; ?></section>
    </main>
  <?php elseif ($vista === 'menu'): ?>
    <?php include __DIR__ . '/vistas/menu.php'; ?>
  <?php elseif ($vista === 'ordenes'): ?>
    <?php include __DIR__ . '/vistas/ordenes.php'; ?>
  <?php elseif ($vista === 'caja'): ?>
    <main class="page-content simple-page"><p class="eyebrow">RESUMEN</p><h1>Caja</h1><p class="welcome-copy">Corte correspondiente al día de hoy.</p><section class="cash-summary"><span>Pagos de hoy<strong><?= htmlspecialchars((string) $caja['pagos']) ?></strong></span><span>Total de hoy<strong>$<?= number_format((float) $caja['total'], 2) ?></strong></span></section></main>
  <?php elseif ($vista === 'resumen'): ?>
    <main class="page-content simple-page"><p class="eyebrow">RESUMEN DEL DÍA</p><h1>Destacadas del restaurante</h1><p class="welcome-copy">Los números principales de hoy, en un solo vistazo.</p><section class="highlight-grid"><article><span>Ventas de hoy</span><strong>$<?= number_format((float) $resumen['ventas'], 2) ?></strong></article><article><span>Órdenes registradas</span><strong><?= htmlspecialchars((string) $resumen['ordenes']) ?></strong></article><article><span>Reservaciones activas</span><strong><?= htmlspecialchars((string) $reservasHoy) ?></strong></article></section><a class="secondary-button back-link" href="index.php">← Volver al inicio</a></main>
  <?php elseif ($vista === 'actividad'): ?>
    <main class="page-content simple-page"><p class="eyebrow">EN TIEMPO REAL</p><h1>Actividad reciente</h1><p class="welcome-copy">Últimos movimientos registrados en el restaurante.</p><section class="simple-panel"><?php if (!$actividadReservas): ?><p class="empty-state">Aún no hay actividad registrada.</p><?php else: ?><?php foreach ($actividadReservas as $actividad): ?><article class="simple-item"><div><strong>Reservación de <?= htmlspecialchars($actividad['nombre_cliente']) ?></strong><p><?= htmlspecialchars($actividad['estado']) ?></p></div><small><?= htmlspecialchars($actividad['fecha_creacion']) ?></small></article><?php endforeach; ?><?php endif; ?></section><a class="secondary-button back-link" href="index.php">← Volver al inicio</a></main>
  <?php else: ?>
    <main id="inicio" class="page-content">
      <section class="welcome-row"><div><p class="eyebrow">PANEL PRINCIPAL</p><h1>Buenas noches, <span>Campos</span></h1><p class="welcome-copy">Aquí tienes un vistazo de lo que está pasando hoy.</p></div><p class="date" id="current-date">Cargando fecha…</p></section>
      <section class="hero-card"><div class="hero-copy"><p class="eyebrow light">RESUMEN DEL DÍA</p><h2>Todo bajo control.</h2><p>Revisa tus ventas, órdenes y mesas activas de un solo vistazo.</p><a class="outline-button" href="index.php?vista=resumen">Ver resumen completo →</a></div><div class="hero-decoration"><div class="plate"><span class="steam steam-one"></span><span class="steam steam-two"></span><span class="cloche">⌒</span></div></div></section>
      <?php $variacion = $inicio['ventasAyer'] > 0 ? round(($inicio['ventas'] - $inicio['ventasAyer']) / $inicio['ventasAyer'] * 100) : null; ?>
      <section class="stats-grid"><article class="stat-card"><div class="stat-icon orange">▣</div><div><p>Ventas de hoy</p><strong>$<?= number_format($inicio['ventas'], 2) ?></strong><?php if ($variacion === null): ?><small>Sin ventas ayer para comparar</small><?php else: ?><small class="<?= $variacion >= 0 ? 'up' : '' ?>"><?= $variacion >= 0 ? '↗' : '↘' ?> <?= abs($variacion) ?>% <span>vs. ayer</span></small><?php endif; ?></div></article><article class="stat-card"><div class="stat-icon peach">⌁</div><div><p>Órdenes activas</p><strong><?= $inicio['activas'] ?></strong><small><?= $inicio['pendientes'] ?> por preparar</small></div></article><article class="stat-card"><div class="stat-icon dark">◉</div><div><p>Mesas ocupadas</p><strong><?= $inicio['ocupadas'] ?> <span>/ <?= $inicio['mesas'] ?></span></strong><small><?= max(0, $inicio['mesas'] - $inicio['ocupadas']) ?> sin ocupar</small></div></article></section>
      <section class="actions-section"><div class="section-heading"><div><p class="eyebrow">OPERACIÓN RÁPIDA</p><h2>¿Qué quieres hacer?</h2></div><span class="heading-accent"></span></div><div class="action-grid"><a class="action-card featured" href="index.php?vista=reservaciones"><span class="action-icon">+</span><span><strong>Reservaciones</strong><small>Registra y administra citas</small></span><span class="arrow">→</span></a><a class="action-card" href="index.php?vista=mesas"><span class="action-icon">⌘</span><span><strong>Ver mesas</strong><small>Consulta la disponibilidad</small></span><span class="arrow">→</span></a><a class="action-card" href="index.php?vista=menu"><span class="action-icon">≡</span><span><strong>Consultar menú</strong><small>Platillos y categorías</small></span><span class="arrow">→</span></a><a class="action-card" href="index.php?vista=caja"><span class="action-icon">$</span><span><strong>Abrir caja</strong><small>Revisa el corte del día</small></span><span class="arrow">→</span></a></div></section>
      <section class="activity-section"><div class="section-heading activity-heading"><div><p class="eyebrow">EN TIEMPO REAL</p><h2>Actividad reciente</h2></div><a class="text-button" href="index.php?vista=actividad">Ver todo →</a></div><div class="activity-card">
        <?php if (!$inicio['eventos']): ?><p class="empty-state activity-empty">Aún no hay órdenes. Crea la primera desde el <a href="index.php?vista=menu">menú</a>.</p><?php endif; ?>
        <?php foreach ($inicio['eventos'] as $ev): $icono = $ev['estado'] === 'Pagada' ? ['cash', '$'] : ($ev['estado'] === 'Servida' ? ['done', '✓'] : ['order', '+']); ?><div class="activity-item"><span class="activity-icon <?= $icono[0] ?>"><?= $icono[1] ?></span><div><strong>Orden #<?= (int) $ev['id_orden'] ?> · <?= htmlspecialchars($ev['estado']) ?></strong><p>Mesa <?= (int) $ev['numero_mesa'] ?> · $<?= number_format((float) $ev['total'], 2) ?></p></div><time><?= htmlspecialchars(tiempoRelativo((int) $ev['minutos'])) ?></time></div><?php endforeach; ?>
      </div></section>
    </main>
    <div class="toast" role="status" aria-live="polite"></div><script src="script.js"></script>
  <?php endif; ?>
  <?php if ($vista === 'inicio'): ?><footer class="site-footer">José Pablo López Donjuan</footer><?php endif; ?>
</body>
</html>
