<?php
require_once __DIR__ . '/config/conexion.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipoId = (int) ($_POST['equipo_id'] ?? 0);
    $solicitanteId = (int) ($_POST['solicitante_id'] ?? 0);
    $usuarioId = (int) ($_POST['usuario_prestamo_id'] ?? 0);
    $fechaPrevista = $_POST['fecha_devolucion_prevista'] ?? '';

    try {
        $insertar = $conexion->prepare(
            'INSERT INTO prestamos
                (equipo_id, solicitante_id, usuario_prestamo_id, fecha_devolucion_prevista)
             VALUES (:equipo, :solicitante, :usuario, :fecha)'
        );
        $insertar->execute([
            ':equipo' => $equipoId,
            ':solicitante' => $solicitanteId,
            ':usuario' => $usuarioId,
            ':fecha' => $fechaPrevista
        ]);
        $mensaje = 'Préstamo registrado correctamente.';
    } catch (PDOException $exception) {
        $error = 'No se pudo registrar el préstamo: ' . $exception->getMessage();
    }
}

$equipos = $conexion->query("SELECT equipo_id, numero_inventario FROM equipos WHERE estado = 'DISPONIBLE' ORDER BY numero_inventario")->fetchAll();
$solicitantes = $conexion->query('SELECT solicitante_id, nombre_completo FROM solicitantes WHERE activo = 1 ORDER BY nombre_completo')->fetchAll();
$usuarios = $conexion->query('SELECT usuario_id, nombre_completo FROM usuarios_sistema WHERE activo = 1 ORDER BY nombre_completo')->fetchAll();

$prestamos = $conexion->query(
    'SELECT p.prestamo_id, e.numero_inventario, s.nombre_completo AS solicitante,
            p.fecha_prestamo, p.fecha_devolucion_prevista, p.estado
     FROM prestamos p
     INNER JOIN equipos e ON e.equipo_id = p.equipo_id
     INNER JOIN solicitantes s ON s.solicitante_id = p.solicitante_id
     ORDER BY p.prestamo_id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Préstamos</title><style>body{font-family:Arial,sans-serif;margin:30px;color:#172033}form{display:grid;gap:10px;max-width:520px;padding:18px;background:#f1f5fb;border-radius:8px}input,select,button{padding:10px;font:inherit}button{background:#1f4b99;color:white;border:0;border-radius:5px}table{border-collapse:collapse;width:100%;margin-top:24px}th,td{border:1px solid #ccc;padding:9px;text-align:left}th{background:#e8eef8}.ok{color:#126b35}.error{color:#a51d2d}@media(max-width:700px){table{display:block;overflow-x:auto;white-space:nowrap}}</style></head>
<body>
<h1>Préstamos</h1><p><a href="index.php">Volver al inicio</a> | <a href="devoluciones.php">Ir a devoluciones</a></p>
<?php if ($mensaje): ?><p class="ok"><?= htmlspecialchars($mensaje) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<h2>Registrar préstamo</h2>
<form method="post">
<label>Equipo disponible<select name="equipo_id" required><option value="">Seleccione</option><?php foreach ($equipos as $equipo): ?><option value="<?= $equipo['equipo_id'] ?>"><?= htmlspecialchars($equipo['numero_inventario']) ?></option><?php endforeach; ?></select></label>
<label>Solicitante<select name="solicitante_id" required><option value="">Seleccione</option><?php foreach ($solicitantes as $solicitante): ?><option value="<?= $solicitante['solicitante_id'] ?>"><?= htmlspecialchars($solicitante['nombre_completo']) ?></option><?php endforeach; ?></select></label>
<label>Usuario que registra<select name="usuario_prestamo_id" required><option value="">Seleccione</option><?php foreach ($usuarios as $usuario): ?><option value="<?= $usuario['usuario_id'] ?>"><?= htmlspecialchars($usuario['nombre_completo']) ?></option><?php endforeach; ?></select></label>
<label>Fecha prevista de devolución<input type="date" name="fecha_devolucion_prevista" required></label>
<button type="submit">Registrar préstamo</button>
</form>
<h2>Historial de préstamos</h2>
<table><thead><tr><th>ID</th><th>Equipo</th><th>Solicitante</th><th>Fecha préstamo</th><th>Fecha prevista</th><th>Estado</th></tr></thead><tbody><?php foreach ($prestamos as $prestamo): ?><tr><td><?= $prestamo['prestamo_id'] ?></td><td><?= htmlspecialchars($prestamo['numero_inventario']) ?></td><td><?= htmlspecialchars($prestamo['solicitante']) ?></td><td><?= htmlspecialchars($prestamo['fecha_prestamo']) ?></td><td><?= htmlspecialchars($prestamo['fecha_devolucion_prevista']) ?></td><td><?= htmlspecialchars($prestamo['estado']) ?></td></tr><?php endforeach; ?></tbody></table>
</body></html>
