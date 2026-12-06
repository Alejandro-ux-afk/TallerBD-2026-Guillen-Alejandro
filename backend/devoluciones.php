<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/sesion.php';
require_once __DIR__ . '/config/plantilla.php';
requiere_login();

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requiere_admin();
    $condicion = $_POST['condicion_regreso'] ?? '';

    try {
        if (!in_array($condicion, ['BUENA', 'REGULAR', 'DANADA'], true)) {
            throw new RuntimeException('Condición de regreso no válida.');
        }

        // Transacción: o se guarda todo o no se guarda nada
        $conexion->beginTransaction();

        // Bloquea el préstamo mientras se procesa la devolución
        $bloqueo = $conexion->prepare("SELECT prestamo_id FROM prestamos WHERE prestamo_id = :prestamo AND estado = 'ACTIVO' FOR UPDATE");
        $bloqueo->execute([':prestamo' => (int) ($_POST['prestamo_id'] ?? 0)]);
        if (!$bloqueo->fetch()) {
            throw new RuntimeException('El préstamo no existe o ya fue devuelto.');
        }

        // Los triggers pasan el préstamo a DEVUELTO y actualizan el equipo
        $insertar = $conexion->prepare(
            'INSERT INTO devoluciones
                (prestamo_id, usuario_devolucion_id, condicion_regreso, observaciones)
             VALUES (:prestamo, :usuario, :condicion, :observaciones)'
        );
        $insertar->execute([
            ':prestamo' => (int) $_POST['prestamo_id'],
            ':usuario' => (int) $_SESSION['usuario_id'],
            ':condicion' => $condicion,
            ':observaciones' => trim($_POST['observaciones'] ?? '') ?: null
        ]);

        $conexion->commit();
        $mensaje = 'Devolución registrada correctamente.';
    } catch (RuntimeException $exception) {
        if ($conexion->inTransaction()) { $conexion->rollBack(); }
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($conexion->inTransaction()) { $conexion->rollBack(); }
        $error = mensaje_error($exception);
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
$historial = $conexion->query(
    'SELECT d.devolucion_id, p.prestamo_id, e.numero_inventario, s.nombre_completo AS solicitante,
            u.nombre_completo AS recibio, d.fecha_devolucion, d.condicion_regreso
     FROM devoluciones d
     INNER JOIN prestamos p ON p.prestamo_id = d.prestamo_id
     INNER JOIN equipos e ON e.equipo_id = p.equipo_id
     INNER JOIN solicitantes s ON s.solicitante_id = p.solicitante_id
     INNER JOIN usuarios_sistema u ON u.usuario_id = d.usuario_devolucion_id
     ORDER BY d.devolucion_id DESC'
)->fetchAll();
?>
<?php inicio_pagina('Devoluciones', 'devoluciones', 'Operación diaria', 'Devoluciones'); ?>
<?php mostrar_mensajes($mensaje, $error); ?>

<div class="page-intro">
    <div>
        <p class="eyebrow">Registro de recepciones</p>
        <h2>Control de devoluciones</h2>
        <p>Al devolver, el equipo vuelve a estar disponible, salvo que regrese dañado.</p>
    </div>
</div>

<?php if (es_admin()): ?>
<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">Nueva recepción</p>
            <h3>Registrar devolución</h3>
        </div>
        <span class="tag">Recibe: <?= htmlspecialchars($_SESSION['nombre_usuario']) ?></span>
    </div>
    <form method="post" class="form-grid">
        <label>Préstamo activo
            <select name="prestamo_id" required>
                <option value="">Seleccione</option>
                <?php foreach ($activos as $activo): ?>
                    <option value="<?= (int) $activo['prestamo_id'] ?>">#<?= (int) $activo['prestamo_id'] ?> - <?= htmlspecialchars($activo['numero_inventario']) ?> - <?= htmlspecialchars($activo['nombre_completo']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Condición de regreso
            <select name="condicion_regreso" required>
                <option value="BUENA">BUENA</option>
                <option value="REGULAR">REGULAR</option>
                <option value="DANADA">DANADA (pasa a mantenimiento)</option>
            </select>
        </label>
        <label class="field-wide">Observaciones
            <textarea name="observaciones" rows="2" maxlength="255" placeholder="Notas de la devolución"></textarea>
        </label>
        <div class="field-wide form-actions">
            <button class="button button-primary" type="submit">Registrar devolución</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">Historial</p>
            <h3>Devoluciones registradas</h3>
        </div>
        <input class="table-search" data-table-search="devolucionesTable" placeholder="Buscar devolución..." aria-label="Buscar devolución">
    </div>
    <div class="table-wrap">
        <table id="devolucionesTable">
            <thead>
                <tr><th>ID</th><th>Préstamo</th><th>Equipo</th><th>Solicitante</th><th>Recibió</th><th>Fecha</th><th>Condición</th></tr>
            </thead>
            <tbody>
            <?php foreach ($historial as $devolucion): ?>
                <tr>
                    <td><?= (int) $devolucion['devolucion_id'] ?></td>
                    <td>#<?= (int) $devolucion['prestamo_id'] ?></td>
                    <td><strong><?= htmlspecialchars($devolucion['numero_inventario']) ?></strong></td>
                    <td><?= htmlspecialchars($devolucion['solicitante']) ?></td>
                    <td><?= htmlspecialchars($devolucion['recibio']) ?></td>
                    <td><?= htmlspecialchars($devolucion['fecha_devolucion']) ?></td>
                    <td><span class="status <?= $devolucion['condicion_regreso'] === 'DANADA' ? 'status-danger' : 'status-success' ?>"><?= htmlspecialchars($devolucion['condicion_regreso']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php fin_pagina(); ?>
