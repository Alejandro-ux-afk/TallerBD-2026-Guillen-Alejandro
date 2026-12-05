<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/sesion.php';
requiere_login();

$mensaje = '';
$error = '';

// ---- INSERT / UPDATE / DELETE (solo administrador) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requiere_admin();
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear') {
            $insertar = $conexion->prepare(
                'INSERT INTO solicitantes (numero_institucional, nombre_completo, departamento, telefono, correo)
                 VALUES (:numero, :nombre, :departamento, :telefono, :correo)'
            );
            $insertar->execute([
                ':numero' => trim($_POST['numero_institucional'] ?? ''),
                ':nombre' => trim($_POST['nombre_completo'] ?? ''),
                ':departamento' => trim($_POST['departamento'] ?? ''),
                ':telefono' => trim($_POST['telefono'] ?? '') ?: null,
                ':correo' => trim($_POST['correo'] ?? '') ?: null
            ]);
            $mensaje = 'Solicitante registrado correctamente.';

        } elseif ($accion === 'editar') {
            $actualizar = $conexion->prepare(
                'UPDATE solicitantes
                 SET numero_institucional = :numero, nombre_completo = :nombre, departamento = :departamento,
                     telefono = :telefono, correo = :correo, activo = :activo
                 WHERE solicitante_id = :id'
            );
            $actualizar->execute([
                ':numero' => trim($_POST['numero_institucional'] ?? ''),
                ':nombre' => trim($_POST['nombre_completo'] ?? ''),
                ':departamento' => trim($_POST['departamento'] ?? ''),
                ':telefono' => trim($_POST['telefono'] ?? '') ?: null,
                ':correo' => trim($_POST['correo'] ?? '') ?: null,
                ':activo' => isset($_POST['activo']) ? 1 : 0,
                ':id' => (int) ($_POST['solicitante_id'] ?? 0)
            ]);
            $mensaje = 'Solicitante actualizado correctamente.';

        } elseif ($accion === 'eliminar') {
            // Si tiene préstamos, la llave foránea lo impide y se conserva el historial
            $eliminar = $conexion->prepare('DELETE FROM solicitantes WHERE solicitante_id = :id');
            $eliminar->execute([':id' => (int) ($_POST['solicitante_id'] ?? 0)]);
            $mensaje = 'Solicitante eliminado.';
        }
    } catch (PDOException $exception) {
        $error = mensaje_error($exception);
    }
}

// ---- SELECT ----
$editar = null;
if (isset($_GET['editar'])) {
    $buscar = $conexion->prepare('SELECT * FROM solicitantes WHERE solicitante_id = :id');
    $buscar->execute([':id' => (int) $_GET['editar']]);
    $editar = $buscar->fetch() ?: null;
}

$solicitantes = $conexion->query(
    'SELECT s.solicitante_id, s.numero_institucional, s.nombre_completo, s.departamento,
            s.telefono, s.correo, s.activo, COUNT(p.prestamo_id) AS total_prestamos
     FROM solicitantes s
     LEFT JOIN prestamos p ON p.solicitante_id = s.solicitante_id
     GROUP BY s.solicitante_id, s.numero_institucional, s.nombre_completo, s.departamento,
              s.telefono, s.correo, s.activo
     ORDER BY s.nombre_completo'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitantes</title>
    <style>body{font-family:Arial,sans-serif;margin:30px;color:#172033}form{display:grid;gap:10px;max-width:520px;padding:18px;background:#f1f5fb;border-radius:8px}input,select,textarea,button{padding:10px;font:inherit}button,.boton{background:#1f4b99;color:white;border:0;border-radius:5px;text-decoration:none;padding:8px 12px;display:inline-block;cursor:pointer}.rojo{background:#a51d2d}.gris{background:#6b7585}table{border-collapse:collapse;width:100%;margin-top:24px}th,td{border:1px solid #ccc;padding:9px;text-align:left}th{background:#e8eef8}.ok{color:#126b35}.error{color:#a51d2d}.acciones{display:flex;gap:6px;flex-wrap:wrap}.acciones form{display:inline;padding:0;background:none;max-width:none}.tabla{overflow-x:auto}@media(max-width:700px){table{font-size:.85rem}}</style>
</head>
<body>
    <h1>Solicitantes</h1>
    <p><a href="index.php">Inicio</a> | <a href="equipos.php">Equipos</a> | <a href="solicitantes.php">Solicitantes</a> | <a href="prestamos.php">Préstamos</a> | <a href="devoluciones.php">Devoluciones</a> | <a href="consultas.php">Consultas</a> | <a href="logout.php">Salir (<?= htmlspecialchars($_SESSION['nombre_usuario']) ?>)</a></p>
    <?php if ($mensaje): ?><p class="ok"><?= htmlspecialchars($mensaje) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <?php if (es_admin()): ?>
    <h2><?= $editar ? 'Editar solicitante' : 'Registrar solicitante' ?></h2>
    <form method="post" action="solicitantes.php">
        <input type="hidden" name="accion" value="<?= $editar ? 'editar' : 'crear' ?>">
        <?php if ($editar): ?><input type="hidden" name="solicitante_id" value="<?= (int) $editar['solicitante_id'] ?>"><?php endif; ?>
        <label>Número institucional / de empleado<input type="text" name="numero_institucional" maxlength="30" required value="<?= htmlspecialchars($editar['numero_institucional'] ?? '') ?>"></label>
        <label>Nombre completo<input type="text" name="nombre_completo" maxlength="150" required value="<?= htmlspecialchars($editar['nombre_completo'] ?? '') ?>"></label>
        <label>Departamento / área<input type="text" name="departamento" maxlength="100" required value="<?= htmlspecialchars($editar['departamento'] ?? '') ?>"></label>
        <label>Teléfono<input type="text" name="telefono" maxlength="25" value="<?= htmlspecialchars($editar['telefono'] ?? '') ?>"></label>
        <label>Correo<input type="email" name="correo" maxlength="120" value="<?= htmlspecialchars($editar['correo'] ?? '') ?>"></label>
        <?php if ($editar): ?>
        <label><input type="checkbox" name="activo" value="1" style="width:auto" <?= $editar['activo'] ? 'checked' : '' ?>> Activo</label>
        <?php endif; ?>
        <div class="acciones">
            <button type="submit"><?= $editar ? 'Guardar cambios' : 'Registrar solicitante' ?></button>
            <?php if ($editar): ?><a class="boton gris" href="solicitantes.php">Cancelar</a><?php endif; ?>
        </div>
    </form>
    <?php endif; ?>

    <div class="tabla">
    <table>
        <thead><tr><th>Número</th><th>Nombre</th><th>Departamento</th><th>Teléfono</th><th>Correo</th><th>Activo</th><th>Préstamos</th><?php if (es_admin()): ?><th>Acciones</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($solicitantes as $solicitante): ?>
            <tr>
                <td><?= htmlspecialchars($solicitante['numero_institucional']) ?></td>
                <td><?= htmlspecialchars($solicitante['nombre_completo']) ?></td>
                <td><?= htmlspecialchars($solicitante['departamento']) ?></td>
                <td><?= htmlspecialchars($solicitante['telefono'] ?? '') ?></td>
                <td><?= htmlspecialchars($solicitante['correo'] ?? '') ?></td>
                <td><?= $solicitante['activo'] ? 'Sí' : 'No' ?></td>
                <td><?= (int) $solicitante['total_prestamos'] ?></td>
                <?php if (es_admin()): ?>
                <td><div class="acciones">
                    <a class="boton" href="solicitantes.php?editar=<?= (int) $solicitante['solicitante_id'] ?>">Editar</a>
                    <form method="post" action="solicitantes.php" onsubmit="return confirm('¿Eliminar este solicitante?');">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="solicitante_id" value="<?= (int) $solicitante['solicitante_id'] ?>">
                        <button type="submit" class="rojo">Eliminar</button>
                    </form>
                </div></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</body>
</html>
