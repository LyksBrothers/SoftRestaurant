#!/bin/sh
# Un solo MPM de Apache (mod_php requiere prefork)
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1
# Importa el esquema solo si la tabla 'mesas' no existe
php /opt/init-db.php
exec apache2-foreground
