<?php
// EJECUTAR UNA SOLA VEZ después de importar la base de datos y luego BORRAR este archivo.
// Asigna contraseña (con password_hash) a los dos usuarios de prueba.
require_once __DIR__ . '/config/conexion.php';

$usuarios = ['admin_soporte' => 'Admin2026!', 'consulta_soporte' => 'Consulta2026!'];
$actualizar = $conexion->prepare('UPDATE usuarios_sistema SET password_hash = :hash WHERE nombre_usuario = :usuario AND password_hash IS NULL');
foreach ($usuarios as $nombre => $clave) {
    $actualizar->execute([':hash' => password_hash($clave, PASSWORD_DEFAULT), ':usuario' => $nombre]);
    echo htmlspecialchars($nombre) . ': ' . $actualizar->rowCount() . ' actualizado(s)<br>';
}
echo '<p>Listo. Borra este archivo del servidor.</p>';
