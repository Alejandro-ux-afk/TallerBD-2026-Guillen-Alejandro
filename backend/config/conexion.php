<?php

$host = 'localhost';
$baseDatos = 'control_prestamos';
$usuario = 'usrdb-01';
$contrasena = 'contra_de_ejemplo';

try {
    $conexion = new PDO(
        "mysql:host={$host};dbname={$baseDatos};charset=utf8mb4",
        $usuario,
        $contrasena,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $error) {
    http_response_code(500);
    exit('No fue posible conectar con la base de datos. Revisa config/conexion.php.');
}
