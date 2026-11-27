# Primera integración PHP + MariaDB

Esta carpeta contiene una versión mínima y funcional para la entrega de backend:

- `index.php`: panel con conteos reales.
- `prueba_conexion.php`: prueba de conexión PHP-MariaDB.
- `equipos.php`: inventario real con `SELECT`, `JOIN` y consultas preparadas.
- `prestamos.php`: formulario real para insertar préstamos.
- `devoluciones.php`: formulario real para insertar devoluciones.
- `config/conexion.php`: configuración local de PDO.

## Transferencia con FileZilla

1. Sube el contenido de esta carpeta a `/var/www/app-inventario/`.
2. En Debian edita únicamente `config/conexion.php` con las credenciales entregadas por el profesor.
3. No subas contraseñas reales a GitHub.
4. Abre `http://IP_DE_LA_VM/index.php`.

## Error `unexpected token "%"`

No copies símbolos `%` dentro de archivos PHP. Ese carácter suele aparecer cuando se copia texto de formato o un comando incorrectamente. Los archivos de esta carpeta ya están escritos con sintaxis PHP válida.

## Pruebas

1. Abre `prueba_conexion.php`.
2. Abre `equipos.php` y verifica el inventario y las categorías.
3. Entra a `prestamos.php` y registra un equipo disponible.
4. Comprueba que el equipo cambie a `PRESTADO`.
5. Entra a `devoluciones.php`, registra la devolución y comprueba el historial.
