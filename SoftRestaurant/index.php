<?php

require_once __DIR__ . '/Config/conexion.php';

echo "<h1>Conexión OK</h1>";

try {
    $resultado = $conexion->query("SHOW TABLES");
    $tablas = $resultado->fetchAll(PDO::FETCH_COLUMN);

    echo "<pre>";
    print_r($tablas);
    echo "</pre>";

} catch (Exception $e) {
    echo $e->getMessage();
}
