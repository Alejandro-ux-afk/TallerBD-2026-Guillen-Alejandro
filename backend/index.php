<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/sesion.php';
require_once __DIR__ . '/config/plantilla.php';
requiere_login();

$totalEquipos  = (int) $conexion->query('SELECT COUNT(*) FROM equipos')->fetchColumn();
$disponibles   = (int) $conexion->query("SELECT COUNT(*) FROM equipos WHERE estado = 'DISPONIBLE'")->fetchColumn();
$mantenimiento = (int) $conexion->query("SELECT COUNT(*) FROM equipos WHERE estado = 'MANTENIMIENTO'")->fetchColumn();
$vencidos      = (int) $conexion->query("SELECT COUNT(*) FROM prestamos WHERE estado = 'ACTIVO' AND fecha_devolucion_prevista < CURDATE()")->fetchColumn();
?>
<?php inicio_pagina('Resumen', 'index', 'Operación diaria', 'Resumen del sistema'); ?>

<section class="hero">
    <div>
        <p class="eyebrow">Vista general</p>
        <h2>Información lista para decidir.</h2>
        <p>Consulta el inventario y controla las entregas sin perder el historial de cada equipo.</p>
    </div>
    <?php if (es_admin()): ?><a class="button button-primary" href="prestamos.php">Registrar préstamo</a><?php endif; ?>
</section>

<div class="metric-grid">
    <article class="metric-card">
        <span class="metric-label">Equipos registrados</span>
        <strong><?= $totalEquipos ?></strong>
        <span class="metric-detail">Inventario total</span>
    </article>
    <article class="metric-card metric-green">
        <span class="metric-label">Disponibles</span>
        <strong><?= $disponibles ?></strong>
        <span class="metric-detail">Listos para entregar</span>
    </article>
    <article class="metric-card metric-amber">
        <span class="metric-label">En mantenimiento</span>
        <strong><?= $mantenimiento ?></strong>
        <span class="metric-detail">No se pueden prestar</span>
    </article>
    <article class="metric-card metric-red">
        <span class="metric-label">Préstamos vencidos</span>
        <strong><?= $vencidos ?></strong>
        <span class="metric-detail">Requieren seguimiento</span>
    </article>
</div>
<?php fin_pagina(); ?>
