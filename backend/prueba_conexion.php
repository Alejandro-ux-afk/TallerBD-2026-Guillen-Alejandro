<?php
require_once __DIR__ . '/config/conexion.php';

$total = (int) $conexion->query('SELECT COUNT(*) FROM equipos')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de conexión</title>
</head>
<body>
    <h1>Conexión exitosa</h1>
    <p>PHP se conectó correctamente con MariaDB.</p>
    <p>Total de equipos registrados: <strong><?= $total ?></strong></p>
    <p><a href="index.php">Volver al inicio</a></p>
</body>
</html>
