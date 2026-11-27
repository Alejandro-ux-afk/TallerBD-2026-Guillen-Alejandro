<?php
require_once __DIR__ . '/config/conexion.php';

$consulta = $conexion->prepare(
    'SELECT e.equipo_id, e.numero_inventario, e.descripcion, e.marca,
            e.modelo, e.estado, e.condicion, c.nombre AS categoria
     FROM equipos e
     INNER JOIN categorias c ON c.categoria_id = e.categoria_id
     ORDER BY e.equipo_id'
);
$consulta->execute();
$equipos = $consulta->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario</title>
    <style>body{font-family:Arial,sans-serif;margin:30px;color:#172033}table{border-collapse:collapse;width:100%;margin-top:20px}th,td{border:1px solid #ccc;padding:9px;text-align:left}th{background:#e8eef8}@media(max-width:700px){table{font-size:.85rem;display:block;overflow-x:auto;white-space:nowrap}}</style>
</head>
<body>
    <h1>Inventario de equipos</h1>
    <p><a href="index.php">Volver al inicio</a></p>
    <table>
        <thead><tr><th>Inventario</th><th>Descripción</th><th>Categoría</th><th>Marca</th><th>Modelo</th><th>Estado</th><th>Condición</th></tr></thead>
        <tbody>
        <?php foreach ($equipos as $equipo): ?>
            <tr>
                <td><?= htmlspecialchars($equipo['numero_inventario']) ?></td>
                <td><?= htmlspecialchars($equipo['descripcion']) ?></td>
                <td><?= htmlspecialchars($equipo['categoria']) ?></td>
                <td><?= htmlspecialchars($equipo['marca'] ?? '') ?></td>
                <td><?= htmlspecialchars($equipo['modelo'] ?? '') ?></td>
                <td><?= htmlspecialchars($equipo['estado']) ?></td>
                <td><?= htmlspecialchars($equipo['condicion']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
