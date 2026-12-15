<?php
// Se ejecuta en cada arranque: importa el esquema si falta y siembra el menú si está vacío.
try {
    $c = new PDO(
        "mysql:host=" . getenv("MYSQLHOST") . ";port=" . getenv("MYSQLPORT") . ";dbname=" . getenv("MYSQLDATABASE") . ";charset=utf8mb4",
        getenv("MYSQLUSER"), getenv("MYSQLPASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    if (!$c->query("SHOW TABLES LIKE 'mesas'")->fetch()) {
        $c->exec(file_get_contents("/opt/softrestaurant.sql"));
        echo "IMPORT-OK\n";
    }

    if ((int) $c->query("SELECT COUNT(*) FROM menu")->fetchColumn() === 0) {
        $categorias = [
            'Entradas' => 'Para empezar a compartir',
            'Platos fuertes' => 'Los favoritos de la casa',
            'Postres' => 'Para cerrar con algo dulce',
            'Bebidas' => 'Frescas y calientes',
        ];
        $platillos = [
            'Entradas' => [
                ['Guacamole con totopos', 'Aguacate fresco, cebolla, cilantro y limón.', 95],
                ['Sopa de tortilla', 'Caldo de jitomate con tira de tortilla, aguacate y queso.', 85],
                ['Queso fundido con chorizo', 'Queso Oaxaca gratinado con chorizo artesanal.', 120],
                ['Tostadas de tinga', 'Tres tostadas de pollo deshebrado en salsa de chipotle.', 90],
            ],
            'Platos fuertes' => [
                ['Tacos al pastor', 'Cinco tacos con piña, cebolla y cilantro.', 130],
                ['Enchiladas verdes', 'Pollo, salsa verde, crema y queso fresco.', 145],
                ['Arrachera a la parrilla', '300 g de arrachera con frijoles y guacamole.', 260],
                ['Pozole rojo', 'Maíz cacahuazintle y cerdo con tostadas y rábano.', 150],
                ['Hamburguesa de la casa', 'Carne de res, queso cheddar y papas a la francesa.', 155],
            ],
            'Postres' => [
                ['Flan napolitano', 'Clásico con caramelo casero.', 70],
                ['Pastel de chocolate', 'Tres capas de chocolate con ganache.', 85],
                ['Churros con chocolate', 'Cinco churros con azúcar y canela.', 75],
            ],
            'Bebidas' => [
                ['Agua fresca de jamaica', 'Jarra individual, 500 ml.', 35],
                ['Limonada mineral', 'Limón natural con agua mineral.', 40],
                ['Café americano', 'Café de olla recién hecho.', 38],
                ['Cerveza artesanal', 'Botella de 355 ml.', 65],
            ],
        ];
        $c->beginTransaction();
        $insCat = $c->prepare("INSERT INTO categorias (nombre_categoria, descripcion) VALUES (?, ?)");
        $insPla = $c->prepare("INSERT INTO menu (id_categoria, nombre, descripcion, precio, disponible) VALUES (?, ?, ?, ?, 1)");
        foreach ($categorias as $nombre => $descripcion) {
            $existe = $c->prepare("SELECT id_categoria FROM categorias WHERE nombre_categoria = ? LIMIT 1");
            $existe->execute([$nombre]);
            $idCat = $existe->fetchColumn();
            if (!$idCat) {
                $insCat->execute([$nombre, $descripcion]);
                $idCat = $c->lastInsertId();
            }
            foreach ($platillos[$nombre] as [$n, $d, $p]) $insPla->execute([$idCat, $n, $d, $p]);
        }
        $c->commit();
        echo "SEED-OK\n";
    }

    // Limpieza única: deja el sistema sin órdenes, pagos ni reservaciones (se ejecuta una sola vez).
    $c->exec("CREATE TABLE IF NOT EXISTS migraciones (nombre VARCHAR(100) PRIMARY KEY, fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    $hecha = $c->prepare("SELECT 1 FROM migraciones WHERE nombre = ?");
    $hecha->execute(['limpieza-inicial-2026-12']);
    if (!$hecha->fetchColumn()) {
        $c->exec("SET FOREIGN_KEY_CHECKS = 0");
        foreach (['detalle_orden', 'pagos', 'ordenes', 'reservaciones'] as $tabla) $c->exec("TRUNCATE TABLE `$tabla`");
        $c->exec("SET FOREIGN_KEY_CHECKS = 1");
        $c->exec("UPDATE mesas SET estado = 'Disponible'");
        $c->prepare("INSERT INTO migraciones (nombre) VALUES (?)")->execute(['limpieza-inicial-2026-12']);
        echo "CLEAN-OK\n";
    }
} catch (Throwable $e) {
    echo "INIT-FAIL " . $e->getMessage() . "\n";
}
