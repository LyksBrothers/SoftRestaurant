<?php

$host = $_ENV['MYSQLHOST'];
$dbname = $_ENV['MYSQLDATABASE'];
$user = $_ENV['MYSQLUSER'];
$password = $_ENV['MYSQLPASSWORD'];
$port = $_ENV['MYSQLPORT'];

try {

    $conexion = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8",
        $user,
        $password
    );

    $conexion->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch(PDOException $e){

    die("Error de conexión: " . $e->getMessage());

}
?>
