<?php
require_once __DIR__ . '/config/conexion.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $insertar = $conexion->prepare(
            'INSERT INTO devoluciones
                (prestamo_id, usuario_devolucion_id, condicion_regreso, observaciones)
             VALUES (:prestamo, :usuario, :condicion, :observaciones)'
        );
        $insertar->execute([
            ':prestamo' => (int) ($_POST['prestamo_id'] ?? 0),
            ':usuario' => (int) ($_POST['usuario_devolucion_id'] ?? 0),
            ':condicion' => $_POST['condicion_regreso'] ?? '',
            ':observaciones' => $_POST['observaciones'] ?? null
        ]);
        $mensaje = 'Devolución registrada correctamente.';
    } catch (PDOException $exception) {
        $error = 'No se pudo registrar la devolución: ' . $exception->getMessage();
    }
}

$activos = $conexion->query(
    "SELECT p.prestamo_id, e.numero_inventario, s.nombre_completo
     FROM prestamos p
     INNER JOIN equipos e ON e.equipo_id = p.equipo_id
     INNER JOIN solicitantes s ON s.solicitante_id = p.solicitante_id
     WHERE p.estado = 'ACTIVO'
     ORDER BY p.prestamo_id"
)->fetchAll();
$usuarios = $conexion->query('SELECT usuario_id, nombre_completo FROM usuarios_sistema WHERE activo = 1 ORDER BY nombre_completo')->fetchAll();
$historial = $conexion->query(
    'SELECT d.devolucion_id, p.prestamo_id, e.numero_inventario,
            d.fecha_devolucion, d.condicion_regreso
     FROM devoluciones d
     INNER JOIN prestamos p ON p.prestamo_id = d.prestamo_id
     INNER JOIN equipos e ON e.equipo_id = p.equipo_id
     ORDER BY d.devolucion_id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Devoluciones</title><style>body{font-family:Arial,sans-serif;margin:30px;color:#172033}form{display:grid;gap:10px;max-width:520px;padding:18px;background:#f1f5fb;border-radius:8px}input,select,textarea,button{padding:10px;font:inherit}button{background:#1f4b99;color:white;border:0;border-radius:5px}.ok{color:#126b35}.error{color:#a51d2d}table{border-collapse:collapse;width:100%;margin-top:24px}th,td{border:1px solid #ccc;padding:9px;text-align:left}th{background:#e8eef8}</style></head>
<body><h1>Devoluciones</h1><p><a href="index.php">Volver al inicio</a> | <a href="prestamos.php">Ir a préstamos</a></p>
<?php if ($mensaje): ?><p class="ok"><?= htmlspecialchars($mensaje) ?></p><?php endif; ?><?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<h2>Registrar devolución</h2><form method="post"><label>Préstamo activo<select name="prestamo_id" required><option value="">Seleccione</option><?php foreach ($activos as $activo): ?><option value="<?= $activo['prestamo_id'] ?>">#<?= $activo['prestamo_id'] ?> - <?= htmlspecialchars($activo['numero_inventario']) ?> - <?= htmlspecialchars($activo['nombre_completo']) ?></option><?php endforeach; ?></select></label><label>Usuario que recibe<select name="usuario_devolucion_id" required><option value="">Seleccione</option><?php foreach ($usuarios as $usuario): ?><option value="<?= $usuario['usuario_id'] ?>"><?= htmlspecialchars($usuario['nombre_completo']) ?></option><?php endforeach; ?></select></label><label>Condición de regreso<select name="condicion_regreso" required><option value="BUENA">BUENA</option><option value="REGULAR">REGULAR</option><option value="DANADA">DANADA</option></select></label><label>Observaciones<textarea name="observaciones"></textarea></label><button type="submit">Registrar devolución</button></form>
<h2>Historial de devoluciones</h2><table><thead><tr><th>ID</th><th>Préstamo</th><th>Equipo</th><th>Fecha</th><th>Condición</th></tr></thead><tbody><?php foreach ($historial as $devolucion): ?><tr><td><?= $devolucion['devolucion_id'] ?></td><td><?= $devolucion['prestamo_id'] ?></td><td><?= htmlspecialchars($devolucion['numero_inventario']) ?></td><td><?= htmlspecialchars($devolucion['fecha_devolucion']) ?></td><td><?= htmlspecialchars($devolucion['condicion_regreso']) ?></td></tr><?php endforeach; ?></tbody></table></body></html>
