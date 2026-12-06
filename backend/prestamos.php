<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/sesion.php';
require_once __DIR__ . '/config/plantilla.php';
requiere_login();

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requiere_admin();
    $equipoId = (int) ($_POST['equipo_id'] ?? 0);
    $solicitanteId = (int) ($_POST['solicitante_id'] ?? 0);
    $usuarioId = (int) $_SESSION['usuario_id'];   // quien registra = quien inició sesión
    $fechaPrevista = $_POST['fecha_devolucion_prevista'] ?? '';

    if ($fechaPrevista < date('Y-m-d')) {
        $error = 'La fecha prevista de devolución no puede ser anterior a hoy.';
    } else {
        try {
            // El procedimiento almacenado hace la transacción completa
            // (START TRANSACTION, bloqueo FOR UPDATE, validación, INSERT y COMMIT/ROLLBACK)
            $insertar = $conexion->prepare(
                'CALL sp_registrar_prestamo(:equipo, :solicitante, :usuario, :fecha, :observaciones)'
            );
            $insertar->execute([
                ':equipo' => $equipoId,
                ':solicitante' => $solicitanteId,
                ':usuario' => $usuarioId,
                ':fecha' => $fechaPrevista,
                ':observaciones' => trim($_POST['observaciones'] ?? '') ?: null
            ]);
            $insertar->closeCursor();
            $mensaje = 'Préstamo registrado correctamente.';
        } catch (PDOException $exception) {
            $error = mensaje_error($exception);
        }
    }
}

$equipos = $conexion->query("SELECT equipo_id, numero_inventario, descripcion FROM equipos WHERE estado = 'DISPONIBLE' ORDER BY numero_inventario")->fetchAll();
$solicitantes = $conexion->query('SELECT solicitante_id, nombre_completo, numero_institucional FROM solicitantes WHERE activo = 1 ORDER BY nombre_completo')->fetchAll();

$prestamos = $conexion->query(
    'SELECT p.prestamo_id, e.numero_inventario, e.descripcion, s.nombre_completo AS solicitante,
            u.nombre_completo AS registro, p.fecha_prestamo, p.fecha_devolucion_prevista, p.estado
     FROM prestamos p
     INNER JOIN equipos e ON e.equipo_id = p.equipo_id
     INNER JOIN solicitantes s ON s.solicitante_id = p.solicitante_id
     INNER JOIN usuarios_sistema u ON u.usuario_id = p.usuario_prestamo_id
     ORDER BY p.prestamo_id DESC'
)->fetchAll();
?>
<?php inicio_pagina('Préstamos', 'prestamos', 'Operación diaria', 'Préstamos'); ?>
<?php mostrar_mensajes($mensaje, $error); ?>

<div class="page-intro">
    <div>
        <p class="eyebrow">Registro de entregas</p>
        <h2>Control de préstamos</h2>
        <p>Un equipo prestado o en mantenimiento no puede entregarse de nuevo.</p>
    </div>
</div>

<?php if (es_admin()): ?>
<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">Nueva entrega</p>
            <h3>Registrar préstamo</h3>
        </div>
        <span class="tag">Registra: <?= htmlspecialchars($_SESSION['nombre_usuario']) ?></span>
    </div>
    <form method="post" class="form-grid">
        <label>Equipo disponible
            <select name="equipo_id" required>
                <option value="">Seleccione</option>
                <?php foreach ($equipos as $equipo): ?>
                    <option value="<?= (int) $equipo['equipo_id'] ?>"><?= htmlspecialchars($equipo['numero_inventario']) ?> - <?= htmlspecialchars($equipo['descripcion']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Solicitante
            <select name="solicitante_id" required>
                <option value="">Seleccione</option>
                <?php foreach ($solicitantes as $solicitante): ?>
                    <option value="<?= (int) $solicitante['solicitante_id'] ?>"><?= htmlspecialchars($solicitante['nombre_completo']) ?> (<?= htmlspecialchars($solicitante['numero_institucional']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Fecha prevista de devolución
            <input type="date" name="fecha_devolucion_prevista" min="<?= date('Y-m-d') ?>" required>
        </label>
        <label>Observaciones
            <input type="text" name="observaciones" maxlength="255" placeholder="Notas de la entrega">
        </label>
        <div class="field-wide form-actions">
            <button class="button button-primary" type="submit">Registrar préstamo</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">Historial</p>
            <h3>Todos los préstamos</h3>
        </div>
        <input class="table-search" data-table-search="prestamosTable" placeholder="Buscar préstamo..." aria-label="Buscar préstamo">
    </div>
    <div class="table-wrap">
        <table id="prestamosTable">
            <thead>
                <tr><th>ID</th><th>Equipo</th><th>Solicitante</th><th>Registró</th><th>Fecha préstamo</th><th>Devolución prevista</th><th>Estado</th></tr>
            </thead>
            <tbody>
            <?php foreach ($prestamos as $prestamo): ?>
                <tr>
                    <td><?= (int) $prestamo['prestamo_id'] ?></td>
                    <td><strong><?= htmlspecialchars($prestamo['numero_inventario']) ?></strong> - <?= htmlspecialchars($prestamo['descripcion']) ?></td>
                    <td><?= htmlspecialchars($prestamo['solicitante']) ?></td>
                    <td><?= htmlspecialchars($prestamo['registro']) ?></td>
                    <td><?= htmlspecialchars($prestamo['fecha_prestamo']) ?></td>
                    <td><?= htmlspecialchars($prestamo['fecha_devolucion_prevista']) ?></td>
                    <td><span class="status <?= clase_estado($prestamo['estado']) ?>"><?= htmlspecialchars($prestamo['estado']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php fin_pagina(); ?>
