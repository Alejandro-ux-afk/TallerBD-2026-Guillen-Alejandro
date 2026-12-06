<?php
// Control de sesión y perfiles (Administrador / Consulta). Se usa en todas las páginas.
ini_set('session.gc_probability', '0');
session_start();

function requiere_login(): void
{
    if (empty($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit;
    }
}

function es_admin(): bool
{
    return ($_SESSION['rol'] ?? '') === 'ADMINISTRADOR';
}

// Las acciones que modifican datos solo las puede hacer un administrador
function requiere_admin(): void
{
    requiere_login();
    if (!es_admin()) {
        http_response_code(403);
        exit('Acceso denegado: tu perfil es de solo consulta.');
    }
}

// Convierte el error técnico de MariaDB en un mensaje entendible
function mensaje_error(PDOException $exception): string
{
    $codigo = $exception->errorInfo[1] ?? 0;
    if ($codigo == 1451) {
        return 'No se puede eliminar: el registro tiene historial de préstamos.';
    }
    if ($codigo == 1062) {
        return 'Ya existe un registro con ese dato único (inventario o número institucional).';
    }
    if ($exception->getCode() === '45000') {
        return $exception->errorInfo[2] ?? 'Operación no permitida.';
    }
    return 'No se pudo completar la operación. Revisa los datos e inténtalo de nuevo.';
}
