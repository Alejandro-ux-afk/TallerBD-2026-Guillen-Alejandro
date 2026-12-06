<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/sesion.php';
require_once __DIR__ . '/config/plantilla.php';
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
                ':activo' => (int) ($_POST['activo'] ?? 1),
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
<?php inicio_pagina('Solicitantes', 'solicitantes', 'Personal', 'Solicitantes registrados'); ?>
<?php mostrar_mensajes($mensaje, $error); ?>

<div class="page-intro">
    <div>
        <p class="eyebrow">Tabla solicitantes</p>
        <h2>Personas que piden equipo</h2>
        <p>Cada persona conserva la relación con todos los préstamos que ha realizado.</p>
    </div>
</div>

<?php if (es_admin()): ?>
<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow"><?= $editar ? 'Edición' : 'Alta' ?></p>
            <h3><?= $editar ? 'Editar solicitante' : 'Registrar solicitante' ?></h3>
        </div>
    </div>
    <form method="post" action="solicitantes.php" class="form-grid">
        <input type="hidden" name="accion" value="<?= $editar ? 'editar' : 'crear' ?>">
        <?php if ($editar): ?><input type="hidden" name="solicitante_id" value="<?= (int) $editar['solicitante_id'] ?>"><?php endif; ?>

        <label>Número institucional / de empleado
            <input type="text" name="numero_institucional" maxlength="30" required value="<?= htmlspecialchars($editar['numero_institucional'] ?? '') ?>">
        </label>
        <label>Nombre completo
            <input type="text" name="nombre_completo" maxlength="150" required value="<?= htmlspecialchars($editar['nombre_completo'] ?? '') ?>">
        </label>
        <label>Departamento / área
            <input type="text" name="departamento" maxlength="100" required value="<?= htmlspecialchars($editar['departamento'] ?? '') ?>">
        </label>
        <label>Teléfono
            <input type="text" name="telefono" maxlength="25" value="<?= htmlspecialchars($editar['telefono'] ?? '') ?>">
        </label>
        <label>Correo
            <input type="email" name="correo" maxlength="120" value="<?= htmlspecialchars($editar['correo'] ?? '') ?>">
        </label>
        <?php if ($editar): ?>
        <label>Activo
            <select name="activo">
                <option value="1" <?= $editar['activo'] ? 'selected' : '' ?>>Sí</option>
                <option value="0" <?= !$editar['activo'] ? 'selected' : '' ?>>No</option>
            </select>
        </label>
        <?php endif; ?>

        <div class="field-wide form-actions">
            <button class="button button-primary" type="submit"><?= $editar ? 'Guardar cambios' : 'Registrar solicitante' ?></button>
            <?php if ($editar): ?><a class="button button-secondary" href="solicitantes.php">Cancelar</a><?php endif; ?>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">Directorio</p>
            <h3>Solicitantes registrados</h3>
        </div>
        <input class="table-search" data-table-search="solicitantesTable" placeholder="Buscar solicitante..." aria-label="Buscar solicitante">
    </div>
    <div class="table-wrap">
        <table id="solicitantesTable">
            <thead>
                <tr>
                    <th>Número</th><th>Nombre</th><th>Departamento</th><th>Teléfono</th><th>Correo</th><th>Activo</th><th>Préstamos</th>
                    <?php if (es_admin()): ?><th>Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($solicitantes as $solicitante): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($solicitante['numero_institucional']) ?></strong></td>
                    <td><?= htmlspecialchars($solicitante['nombre_completo']) ?></td>
                    <td><?= htmlspecialchars($solicitante['departamento']) ?></td>
                    <td><?= htmlspecialchars($solicitante['telefono'] ?? '') ?></td>
                    <td><?= htmlspecialchars($solicitante['correo'] ?? '') ?></td>
                    <td><span class="status <?= $solicitante['activo'] ? 'status-success' : 'status-neutral' ?>"><?= $solicitante['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td><?= (int) $solicitante['total_prestamos'] ?></td>
                    <?php if (es_admin()): ?>
                    <td>
                        <a class="link-button" href="solicitantes.php?editar=<?= (int) $solicitante['solicitante_id'] ?>">Editar</a>
                        <form method="post" action="solicitantes.php" style="display:inline" onsubmit="return confirm('¿Eliminar este solicitante?');">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="solicitante_id" value="<?= (int) $solicitante['solicitante_id'] ?>">
                            <button type="submit" class="link-button danger">Eliminar</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php fin_pagina(); ?>
