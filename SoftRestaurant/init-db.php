<?php
try {
$c=new PDO("mysql:host=".getenv("MYSQLHOST").";port=".getenv("MYSQLPORT").";dbname=".getenv("MYSQLDATABASE"),getenv("MYSQLUSER"),getenv("MYSQLPASSWORD"),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if(!$c->query("SHOW TABLES LIKE 'mesas'")->fetch()){$c->exec(file_get_contents("/opt/softrestaurant.sql"));echo "IMPORT-OK\n";}else{echo "IMPORT-SKIP exists\n";}
echo "TABLES: ".implode(",",$c->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN))."\n";
} catch(Throwable $e){echo "IMPORT-FAIL ".$e->getMessage()."\n";}
