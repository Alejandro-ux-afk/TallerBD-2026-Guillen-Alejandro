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
                'INSERT INTO equipos
                    (numero_inventario, descripcion, marca, modelo, categoria_id, condicion, fecha_registro)
                 VALUES (:inventario, :descripcion, :marca, :modelo, :categoria, :condicion, CURDATE())'
            );
            $insertar->execute([
                ':inventario' => trim($_POST['numero_inventario'] ?? ''),
                ':descripcion' => trim($_POST['descripcion'] ?? ''),
                ':marca' => trim($_POST['marca'] ?? '') ?: null,
                ':modelo' => trim($_POST['modelo'] ?? '') ?: null,
                ':categoria' => (int) ($_POST['categoria_id'] ?? 0),
                ':condicion' => $_POST['condicion'] ?? 'BUENA'
            ]);
            $mensaje = 'Equipo registrado correctamente.';

        } elseif ($accion === 'editar') {
            $actualizar = $conexion->prepare(
                'UPDATE equipos
                 SET numero_inventario = :inventario, descripcion = :descripcion, marca = :marca,
                     modelo = :modelo, categoria_id = :categoria, condicion = :condicion, estado = :estado
                 WHERE equipo_id = :id'
            );
            $actualizar->execute([
                ':inventario' => trim($_POST['numero_inventario'] ?? ''),
                ':descripcion' => trim($_POST['descripcion'] ?? ''),
                ':marca' => trim($_POST['marca'] ?? '') ?: null,
                ':modelo' => trim($_POST['modelo'] ?? '') ?: null,
                ':categoria' => (int) ($_POST['categoria_id'] ?? 0),
                ':condicion' => $_POST['condicion'] ?? 'BUENA',
                ':estado' => $_POST['estado'] ?? 'DISPONIBLE',
                ':id' => (int) ($_POST['equipo_id'] ?? 0)
            ]);
            $mensaje = 'Equipo actualizado correctamente.';

        } elseif ($accion === 'eliminar') {
            // Si el equipo tiene préstamos, la llave foránea (ON DELETE RESTRICT) lo impide
            $eliminar = $conexion->prepare('DELETE FROM equipos WHERE equipo_id = :id');
            $eliminar->execute([':id' => (int) ($_POST['equipo_id'] ?? 0)]);
            $mensaje = 'Equipo eliminado.';
        }
    } catch (PDOException $exception) {
        $error = mensaje_error($exception);
    }
}

// ---- SELECT ----
$categorias = $conexion->query('SELECT categoria_id, nombre FROM categorias WHERE activo = 1 ORDER BY nombre')->fetchAll();

$editar = null;
if (isset($_GET['editar'])) {
    $buscar = $conexion->prepare('SELECT * FROM equipos WHERE equipo_id = :id');
    $buscar->execute([':id' => (int) $_GET['editar']]);
    $editar = $buscar->fetch() ?: null;
}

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
<?php inicio_pagina('Equipos', 'equipos', 'Inventario', 'Equipos registrados'); ?>
<?php mostrar_mensajes($mensaje, $error); ?>

<div class="page-intro">
    <div>
        <p class="eyebrow">Tabla equipos</p>
        <h2>Control individual del inventario</h2>
        <p>Cada unidad tiene un <code>numero_inventario</code> único y conserva su historial.</p>
    </div>
</div>

<?php if (es_admin()): ?>
<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow"><?= $editar ? 'Edición' : 'Alta' ?></p>
            <h3><?= $editar ? 'Editar equipo' : 'Registrar equipo' ?></h3>
        </div>
    </div>
    <form method="post" action="equipos.php" class="form-grid">
        <input type="hidden" name="accion" value="<?= $editar ? 'editar' : 'crear' ?>">
        <?php if ($editar): ?><input type="hidden" name="equipo_id" value="<?= (int) $editar['equipo_id'] ?>"><?php endif; ?>

        <label>Número de inventario
            <input type="text" name="numero_inventario" maxlength="40" required placeholder="EQ-LAP-006" value="<?= htmlspecialchars($editar['numero_inventario'] ?? '') ?>">
        </label>
        <label>Descripción
            <input type="text" name="descripcion" maxlength="150" required placeholder="Descripción del equipo" value="<?= htmlspecialchars($editar['descripcion'] ?? '') ?>">
        </label>
        <label>Categoría
            <select name="categoria_id" required>
                <option value="">Seleccione</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= (int) $categoria['categoria_id'] ?>" <?= ($editar && $editar['categoria_id'] == $categoria['categoria_id']) ? 'selected' : '' ?>><?= htmlspecialchars($categoria['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Marca
            <input type="text" name="marca" maxlength="80" placeholder="Marca" value="<?= htmlspecialchars($editar['marca'] ?? '') ?>">
        </label>
        <label>Modelo
            <input type="text" name="modelo" maxlength="80" placeholder="Modelo" value="<?= htmlspecialchars($editar['modelo'] ?? '') ?>">
        </label>
        <label>Condición
            <select name="condicion">
                <?php foreach (['BUENA', 'REGULAR', 'DANADA'] as $c): ?>
                    <option value="<?= $c ?>" <?= ($editar && $editar['condicion'] === $c) ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if ($editar): ?>
        <label>Estado
            <?php if ($editar['estado'] === 'PRESTADO'): ?>
                <input type="text" value="PRESTADO (cambia al devolver)" disabled>
                <input type="hidden" name="estado" value="PRESTADO">
            <?php else: ?>
                <select name="estado">
                    <?php foreach (['DISPONIBLE', 'MANTENIMIENTO', 'BAJA'] as $s): ?>
                        <option value="<?= $s ?>" <?= $editar['estado'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </label>
        <?php endif; ?>

        <div class="field-wide form-actions">
            <button class="button button-primary" type="submit"><?= $editar ? 'Guardar cambios' : 'Registrar equipo' ?></button>
            <?php if ($editar): ?><a class="button button-secondary" href="equipos.php">Cancelar</a><?php endif; ?>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">Inventario general</p>
            <h3>Situación actual de los equipos</h3>
        </div>
        <input class="table-search" data-table-search="equiposTable" placeholder="Buscar equipo..." aria-label="Buscar equipo">
    </div>
    <div class="table-wrap">
        <table id="equiposTable">
            <thead>
                <tr>
                    <th>Inventario</th><th>Descripción</th><th>Categoría</th><th>Marca / modelo</th><th>Estado</th><th>Condición</th>
                    <?php if (es_admin()): ?><th>Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($equipos as $equipo): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($equipo['numero_inventario']) ?></strong></td>
                    <td><?= htmlspecialchars($equipo['descripcion']) ?></td>
                    <td><?= htmlspecialchars($equipo['categoria']) ?></td>
                    <td><?= htmlspecialchars(trim(($equipo['marca'] ?? '') . ' · ' . ($equipo['modelo'] ?? ''), ' ·')) ?></td>
                    <td><span class="status <?= clase_estado($equipo['estado']) ?>"><?= htmlspecialchars($equipo['estado']) ?></span></td>
                    <td><?= htmlspecialchars($equipo['condicion']) ?></td>
                    <?php if (es_admin()): ?>
                    <td>
                        <a class="link-button" href="equipos.php?editar=<?= (int) $equipo['equipo_id'] ?>">Editar</a>
                        <form method="post" action="equipos.php" style="display:inline" onsubmit="return confirm('¿Eliminar este equipo?');">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="equipo_id" value="<?= (int) $equipo['equipo_id'] ?>">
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
