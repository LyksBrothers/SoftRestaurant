<?php
// Lógica de órdenes: se incluye desde index.php. Nunca confía en precios del navegador.

const ESTADOS_ABIERTOS = ['Pendiente', 'En preparación', 'Servida'];
const SIGUIENTE_ESTADO = ['Pendiente' => 'En preparación', 'En preparación' => 'Servida'];

function redirigir(string $vista, string $texto, string $tipo = 'success'): void {
    header('Location: index.php?vista=' . urlencode($vista) . '&mensaje=' . urlencode($texto) . '&tipo=' . urlencode($tipo));
    exit;
}

function idUsuarioPredeterminado(PDO $db): int {
    $id = $db->query('SELECT id_usuario FROM usuarios ORDER BY id_usuario LIMIT 1')->fetchColumn();
    if ($id) return (int) $id;
    $db->prepare("INSERT INTO usuarios (nombre, usuario, password, rol) VALUES ('Administración', 'admin', ?, 'Administrador')")
       ->execute([password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
    return (int) $db->lastInsertId();
}

function liberarMesaSiNoHayOrdenes(PDO $db, int $idMesa): void {
    $abiertas = $db->prepare("SELECT COUNT(*) FROM ordenes WHERE id_mesa = ? AND estado IN ('Pendiente','En preparación','Servida')");
    $abiertas->execute([$idMesa]);
    if ((int) $abiertas->fetchColumn() === 0) {
        $db->prepare("UPDATE mesas SET estado = 'Disponible' WHERE id_mesa = ? AND estado = 'Ocupada'")->execute([$idMesa]);
    }
}

function crearOrden(PDO $db): void {
    $idMesa = filter_input(INPUT_POST, 'id_mesa', FILTER_VALIDATE_INT);
    $cantidades = $_POST['cant'] ?? [];
    if (!$idMesa) redirigir('menu', 'Elige una mesa para la orden.', 'error');
    if (!is_array($cantidades)) $cantidades = [];

    $lineas = [];
    foreach ($cantidades as $idPlatillo => $cantidad) {
        $idPlatillo = filter_var($idPlatillo, FILTER_VALIDATE_INT);
        $cantidad = filter_var($cantidad, FILTER_VALIDATE_INT);
        if ($idPlatillo && $cantidad && $cantidad > 0) $lineas[$idPlatillo] = min($cantidad, 20);
    }
    if (!$lineas) redirigir('menu', 'Agrega al menos un platillo a la orden.', 'error');
    if (count($lineas) > 30) redirigir('menu', 'Una orden admite hasta 30 platillos distintos.', 'error');

    $mesa = $db->prepare('SELECT id_mesa FROM mesas WHERE id_mesa = ?');
    $mesa->execute([$idMesa]);
    if (!$mesa->fetchColumn()) redirigir('menu', 'La mesa elegida no existe.', 'error');

    $marcas = implode(',', array_fill(0, count($lineas), '?'));
    $consulta = $db->prepare("SELECT id_platillo, precio FROM menu WHERE disponible = 1 AND id_platillo IN ($marcas)");
    $consulta->execute(array_keys($lineas));
    $precios = $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
    if (count($precios) !== count($lineas)) redirigir('menu', 'Algún platillo ya no está disponible. Revisa tu orden.', 'error');

    try {
        $db->beginTransaction();
        $db->prepare("INSERT INTO ordenes (id_mesa, id_usuario, estado) VALUES (?, ?, 'Pendiente')")->execute([$idMesa, idUsuarioPredeterminado($db)]);
        $idOrden = (int) $db->lastInsertId();
        $detalle = $db->prepare('INSERT INTO detalle_orden (id_orden, id_platillo, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)');
        foreach ($lineas as $idPlatillo => $cantidad) {
            $precio = (float) $precios[$idPlatillo];
            $detalle->execute([$idOrden, $idPlatillo, $cantidad, $precio, round($precio * $cantidad, 2)]);
        }
        $db->prepare("UPDATE mesas SET estado = 'Ocupada' WHERE id_mesa = ?")->execute([$idMesa]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        redirigir('menu', 'No se pudo guardar la orden. Inténtalo de nuevo.', 'error');
    }
    redirigir('ordenes', "Orden #$idOrden creada y enviada a cocina.");
}

function cambiarEstadoOrden(PDO $db): void {
    $idOrden = filter_input(INPUT_POST, 'id_orden', FILTER_VALIDATE_INT);
    $accion = $_POST['accion'] ?? '';
    $consulta = $db->prepare('SELECT id_orden, id_mesa, estado FROM ordenes WHERE id_orden = ?');
    $consulta->execute([$idOrden ?: 0]);
    $orden = $consulta->fetch();
    if (!$orden) redirigir('ordenes', 'La orden no existe.', 'error');
    $estado = $orden['estado'];

    try {
        if ($accion === 'avanzar' && isset(SIGUIENTE_ESTADO[$estado])) {
            $db->prepare('UPDATE ordenes SET estado = ? WHERE id_orden = ?')->execute([SIGUIENTE_ESTADO[$estado], $idOrden]);
            redirigir('ordenes', "Orden #$idOrden: " . SIGUIENTE_ESTADO[$estado] . '.');
        }
        if ($accion === 'cancelar' && in_array($estado, ESTADOS_ABIERTOS, true)) {
            $db->prepare("UPDATE ordenes SET estado = 'Cancelada' WHERE id_orden = ?")->execute([$idOrden]);
            liberarMesaSiNoHayOrdenes($db, (int) $orden['id_mesa']);
            redirigir('ordenes', "Orden #$idOrden cancelada.");
        }
        if ($accion === 'cobrar' && $estado === 'Servida') {
            $metodo = $_POST['metodo_pago'] ?? '';
            if (!in_array($metodo, ['Efectivo', 'Tarjeta', 'Transferencia'], true)) redirigir('ordenes', 'Elige un método de pago.', 'error');
            $total = $db->prepare('SELECT COALESCE(SUM(subtotal), 0) FROM detalle_orden WHERE id_orden = ?');
            $total->execute([$idOrden]);
            $db->beginTransaction();
            $db->prepare('INSERT INTO pagos (id_orden, metodo_pago, total) VALUES (?, ?, ?)')->execute([$idOrden, $metodo, $total->fetchColumn()]);
            $db->prepare("UPDATE ordenes SET estado = 'Pagada' WHERE id_orden = ?")->execute([$idOrden]);
            liberarMesaSiNoHayOrdenes($db, (int) $orden['id_mesa']);
            $db->commit();
            redirigir('ordenes', "Orden #$idOrden cobrada ($metodo).");
        }
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        redirigir('ordenes', 'No se pudo actualizar la orden.', 'error');
    }
    redirigir('ordenes', 'Esa acción no es válida para el estado actual de la orden.', 'error');
}

function emojiCategoria(?string $categoria): string {
    $mapa = ['Entradas' => '🥑', 'Platos fuertes' => '🍽️', 'Postres' => '🍮', 'Bebidas' => '🥤'];
    return $mapa[$categoria ?? ''] ?? '🍴';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionOrden = $_POST['accion'] ?? '';
    if ($vista === 'menu' && $accionOrden === 'crear_orden') crearOrden($conexion);
    if ($vista === 'ordenes') cambiarEstadoOrden($conexion);
}

$mesasOrden = [];
$categoriasMenu = [];
$ordenes = [];
if ($vista === 'menu') {
    $mesasOrden = $conexion->query('SELECT id_mesa, numero_mesa, capacidad, estado FROM mesas ORDER BY numero_mesa')->fetchAll();
    foreach ($platillos as $platillo) {
        $categoriasMenu[$platillo['nombre_categoria'] ?: 'Otros'][] = $platillo;
    }
}
if ($vista === 'ordenes') {
    $ordenes = $conexion->query('SELECT o.id_orden, o.estado, o.fecha_orden, m.numero_mesa FROM ordenes o INNER JOIN mesas m ON m.id_mesa = o.id_mesa ORDER BY (o.estado IN (\'Pendiente\',\'En preparación\',\'Servida\')) DESC, o.id_orden DESC LIMIT 40')->fetchAll();
    if ($ordenes) {
        $ids = array_column($ordenes, 'id_orden');
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $detalle = $conexion->prepare("SELECT d.id_orden, d.cantidad, d.subtotal, p.nombre FROM detalle_orden d INNER JOIN menu p ON p.id_platillo = d.id_platillo WHERE d.id_orden IN ($marcas) ORDER BY d.id_detalle");
        $detalle->execute($ids);
        $lineasPorOrden = [];
        foreach ($detalle->fetchAll() as $linea) $lineasPorOrden[$linea['id_orden']][] = $linea;
    }
}
