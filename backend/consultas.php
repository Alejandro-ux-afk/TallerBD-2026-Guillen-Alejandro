<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/sesion.php';
requiere_login();

// 1. Listado general de equipos y su situación actual
$todos = $conexion->query(
    'SELECT e.numero_inventario, e.descripcion, c.nombre AS categoria, e.estado, e.condicion
     FROM equipos e INNER JOIN categorias c ON c.categoria_id = e.categoria_id
     ORDER BY e.numero_inventario'
)->fetchAll();

// 2. Equipos disponibles
$disponibles = $conexion->query(
    "SELECT e.numero_inventario, e.descripcion, c.nombre AS categoria
     FROM equipos e INNER JOIN categorias c ON c.categoria_id = e.categoria_id
     WHERE e.estado = 'DISPONIBLE' ORDER BY e.numero_inventario"
)->fetchAll();

// 3. Préstamos activos (quién tiene cada equipo)
$activos = $conexion->query(
    "SELECT e.numero_inventario, e.descripcion, s.nombre_completo AS solicitante, s.departamento,
            p.fecha_prestamo, p.fecha_devolucion_prevista
     FROM prestamos p
     INNER JOIN equipos e ON e.equipo_id = p.equipo_id
     INNER JOIN solicitantes s ON s.solicitante_id = p.solicitante_id
     WHERE p.estado = 'ACTIVO' ORDER BY p.fecha_devolucion_prevista"
)->fetchAll();

// 4. Préstamos vencidos
$vencidos = $conexion->query(
    "SELECT e.numero_inventario, e.descripcion, s.nombre_completo AS solicitante,
            p.fecha_devolucion_prevista, DATEDIFF(CURDATE(), p.fecha_devolucion_prevista) AS dias_retraso
     FROM prestamos p
     INNER JOIN equipos e ON e.equipo_id = p.equipo_id
     INNER JOIN solicitantes s ON s.solicitante_id = p.solicitante_id
     WHERE p.estado = 'ACTIVO' AND p.fecha_devolucion_prevista < CURDATE()
     ORDER BY dias_retraso DESC"
)->fetchAll();

// 5. Historial por solicitante o por equipo
$listaSolicitantes = $conexion->query('SELECT solicitante_id, nombre_completo FROM solicitantes ORDER BY nombre_completo')->fetchAll();
$listaEquipos = $conexion->query('SELECT equipo_id, numero_inventario FROM equipos ORDER BY numero_inventario')->fetchAll();

$filtroSolicitante = (int) ($_GET['solicitante_id'] ?? 0);
$filtroEquipo = (int) ($_GET['equipo_id'] ?? 0);
$historial = [];
if ($filtroSolicitante > 0 || $filtroEquipo > 0) {
    $consulta = $conexion->prepare(
        'SELECT e.numero_inventario, s.nombre_completo AS solicitante, p.fecha_prestamo,
                p.fecha_devolucion_prevista, d.fecha_devolucion, d.condicion_regreso, p.estado
         FROM prestamos p
         INNER JOIN equipos e ON e.equipo_id = p.equipo_id
         INNER JOIN solicitantes s ON s.solicitante_id = p.solicitante_id
         LEFT JOIN devoluciones d ON d.prestamo_id = p.prestamo_id
         WHERE (:sol = 0 OR p.solicitante_id = :sol2) AND (:eq = 0 OR p.equipo_id = :eq2)
         ORDER BY p.fecha_prestamo DESC'
    );
    $consulta->execute([':sol' => $filtroSolicitante, ':sol2' => $filtroSolicitante, ':eq' => $filtroEquipo, ':eq2' => $filtroEquipo]);
    $historial = $consulta->fetchAll();
}

function tabla(array $filas, array $columnas): void
{
    echo '<div class="tabla"><table><thead><tr>';
    foreach ($columnas as $titulo) { echo '<th>' . htmlspecialchars($titulo) . '</th>'; }
    echo '</tr></thead><tbody>';
    if (!$filas) { echo '<tr><td colspan="' . count($columnas) . '">Sin resultados</td></tr>'; }
    foreach ($filas as $fila) {
        echo '<tr>';
        foreach (array_keys($columnas) as $campo) { echo '<td>' . htmlspecialchars((string) ($fila[$campo] ?? '')) . '</td>'; }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Consultas</title><style>body{font-family:Arial,sans-serif;margin:30px;color:#172033}form{display:grid;gap:10px;max-width:520px;padding:18px;background:#f1f5fb;border-radius:8px}input,select,textarea,button{padding:10px;font:inherit}button,.boton{background:#1f4b99;color:white;border:0;border-radius:5px;text-decoration:none;padding:8px 12px;display:inline-block;cursor:pointer}.rojo{background:#a51d2d}.gris{background:#6b7585}table{border-collapse:collapse;width:100%;margin-top:24px}th,td{border:1px solid #ccc;padding:9px;text-align:left}th{background:#e8eef8}.ok{color:#126b35}.error{color:#a51d2d}.acciones{display:flex;gap:6px;flex-wrap:wrap}.acciones form{display:inline;padding:0;background:none;max-width:none}.tabla{overflow-x:auto}@media(max-width:700px){table{font-size:.85rem}}</style></head>
<body>
<h1>Consultas</h1>
<p><a href="index.php">Inicio</a> | <a href="equipos.php">Equipos</a> | <a href="solicitantes.php">Solicitantes</a> | <a href="prestamos.php">Préstamos</a> | <a href="devoluciones.php">Devoluciones</a> | <a href="consultas.php">Consultas</a> | <a href="logout.php">Salir (<?= htmlspecialchars($_SESSION['nombre_usuario']) ?>)</a></p>
<h2>1. Todos los equipos</h2>
<?php tabla($todos, ['numero_inventario' => 'Inventario', 'descripcion' => 'Descripción', 'categoria' => 'Categoría', 'estado' => 'Estado', 'condicion' => 'Condición']); ?>
<h2>2. Equipos disponibles</h2>
<?php tabla($disponibles, ['numero_inventario' => 'Inventario', 'descripcion' => 'Descripción', 'categoria' => 'Categoría']); ?>
<h2>3. Préstamos activos</h2>
<?php tabla($activos, ['numero_inventario' => 'Inventario', 'descripcion' => 'Equipo', 'solicitante' => 'Lo tiene', 'departamento' => 'Departamento', 'fecha_prestamo' => 'Prestado', 'fecha_devolucion_prevista' => 'Devolución prevista']); ?>
<h2>4. Préstamos vencidos</h2>
<?php tabla($vencidos, ['numero_inventario' => 'Inventario', 'descripcion' => 'Equipo', 'solicitante' => 'Solicitante', 'fecha_devolucion_prevista' => 'Debía devolver', 'dias_retraso' => 'Días de retraso']); ?>
<h2>5. Historial por solicitante o equipo</h2>
<form method="get">
<label>Solicitante<select name="solicitante_id"><option value="0">Todos</option><?php foreach ($listaSolicitantes as $s): ?><option value="<?= (int) $s['solicitante_id'] ?>" <?= $filtroSolicitante === (int) $s['solicitante_id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['nombre_completo']) ?></option><?php endforeach; ?></select></label>
<label>Equipo<select name="equipo_id"><option value="0">Todos</option><?php foreach ($listaEquipos as $eq): ?><option value="<?= (int) $eq['equipo_id'] ?>" <?= $filtroEquipo === (int) $eq['equipo_id'] ? 'selected' : '' ?>><?= htmlspecialchars($eq['numero_inventario']) ?></option><?php endforeach; ?></select></label>
<button type="submit">Buscar historial</button>
</form>
<?php if ($filtroSolicitante > 0 || $filtroEquipo > 0) { tabla($historial, ['numero_inventario' => 'Inventario', 'solicitante' => 'Solicitante', 'fecha_prestamo' => 'Prestado', 'fecha_devolucion_prevista' => 'Prevista', 'fecha_devolucion' => 'Devuelto', 'condicion_regreso' => 'Condición', 'estado' => 'Estado']); } ?>
</body></html>
