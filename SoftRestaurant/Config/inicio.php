<?php
// Datos reales del panel de inicio. Si algo falla, muestra ceros en lugar de romper la página.
function tiempoRelativo(int $minutos): string {
    if ($minutos < 1) return 'Hace un momento';
    if ($minutos < 60) return "Hace $minutos min";
    if ($minutos < 1440) return 'Hace ' . intdiv($minutos, 60) . ' h';
    return 'Hace ' . intdiv($minutos, 1440) . ' d';
}

$inicio = ['ventas' => 0.0, 'ventasAyer' => 0.0, 'activas' => 0, 'pendientes' => 0, 'ocupadas' => 0, 'mesas' => 0, 'eventos' => []];
if ($vista === 'inicio') {
    try {
        $inicio['ventas'] = (float) $conexion->query("SELECT COALESCE(SUM(total), 0) FROM pagos WHERE DATE(fecha_pago) = CURDATE()")->fetchColumn();
        $inicio['ventasAyer'] = (float) $conexion->query("SELECT COALESCE(SUM(total), 0) FROM pagos WHERE DATE(fecha_pago) = CURDATE() - INTERVAL 1 DAY")->fetchColumn();
        $fila = $conexion->query("SELECT COUNT(*) AS activas, COALESCE(SUM(estado = 'Pendiente'), 0) AS pendientes FROM ordenes WHERE estado IN ('Pendiente','En preparación','Servida')")->fetch();
        $inicio['activas'] = (int) $fila['activas'];
        $inicio['pendientes'] = (int) $fila['pendientes'];
        $fila = $conexion->query("SELECT COUNT(*) AS mesas, COALESCE(SUM(estado = 'Ocupada'), 0) AS ocupadas FROM mesas")->fetch();
        $inicio['mesas'] = (int) $fila['mesas'];
        $inicio['ocupadas'] = (int) $fila['ocupadas'];
        $inicio['eventos'] = $conexion->query("SELECT o.id_orden, o.estado, m.numero_mesa, TIMESTAMPDIFF(MINUTE, o.fecha_orden, NOW()) AS minutos, (SELECT COALESCE(SUM(d.subtotal), 0) FROM detalle_orden d WHERE d.id_orden = o.id_orden) AS total FROM ordenes o INNER JOIN mesas m ON m.id_mesa = o.id_mesa ORDER BY o.id_orden DESC LIMIT 4")->fetchAll();
    } catch (PDOException $e) {
        // Se conservan los valores en cero.
    }
}
