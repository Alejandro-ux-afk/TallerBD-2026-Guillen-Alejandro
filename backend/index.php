<?php
require_once __DIR__ . '/config/conexion.php';

$totalEquipos = (int) $conexion->query('SELECT COUNT(*) FROM equipos')->fetchColumn();
$totalPrestamos = (int) $conexion->query('SELECT COUNT(*) FROM prestamos')->fetchColumn();
$totalActivos = (int) $conexion->query("SELECT COUNT(*) FROM prestamos WHERE estado = 'ACTIVO'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control de préstamos</title>
    <style>body{font-family:Arial,sans-serif;max-width:1000px;margin:40px auto;padding:0 20px;color:#172033}nav{display:flex;gap:12px;flex-wrap:wrap;margin:24px 0}a{background:#1f4b99;color:white;padding:12px 16px;border-radius:6px;text-decoration:none}.cards{display:flex;gap:16px;flex-wrap:wrap}.card{border:1px solid #ddd;border-radius:8px;padding:18px;min-width:180px}.numero{font-size:2rem;font-weight:bold}</style>
</head>
<body>
    <h1>Sistema de control de préstamos</h1>
    <p>Integración PHP 8 + MariaDB con datos reales.</p>
    <nav>
        <a href="equipos.php">Equipos</a>
        <a href="prestamos.php">Préstamos</a>
        <a href="devoluciones.php">Devoluciones</a>
        <a href="prueba_conexion.php">Prueba de conexión</a>
    </nav>
    <section class="cards">
        <div class="card"><div class="numero"><?= $totalEquipos ?></div><div>Equipos</div></div>
        <div class="card"><div class="numero"><?= $totalPrestamos ?></div><div>Préstamos registrados</div></div>
        <div class="card"><div class="numero"><?= $totalActivos ?></div><div>Préstamos activos</div></div>
    </section>
</body>
</html>
