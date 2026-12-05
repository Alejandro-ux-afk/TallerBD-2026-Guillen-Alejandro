<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/sesion.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $consulta = $conexion->prepare(
        'SELECT usuario_id, nombre_usuario, rol_aplicacion, password_hash
         FROM usuarios_sistema WHERE nombre_usuario = :usuario AND activo = 1'
    );
    $consulta->execute([':usuario' => trim($_POST['nombre_usuario'] ?? '')]);
    $fila = $consulta->fetch();

    if ($fila && $fila['password_hash'] && password_verify($_POST['password'] ?? '', $fila['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int) $fila['usuario_id'];
        $_SESSION['nombre_usuario'] = $fila['nombre_usuario'];
        $_SESSION['rol'] = $fila['rol_aplicacion'];
        header('Location: index.php');
        exit;
    }
    $error = 'Usuario o contraseña incorrectos.';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Acceso | Control de Préstamos</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>

<body class="login-page">
  <main class="login-shell">
    <section class="login-card" aria-labelledby="login-title">

      <div class="brand-mark">CT</div>
      <p class="eyebrow">Departamento de Soporte</p>
      <h1 id="login-title">Control de préstamos</h1>
      <p class="muted">Gestión y seguimiento de equipo tecnológico</p>

      <form method="post" class="stack-form">
        <label for="nombre_usuario">Usuario</label>
        <input id="nombre_usuario" name="nombre_usuario" type="text" placeholder="Ej. admin_soporte" required>

        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" required>

        <button class="button button-primary button-block" type="submit">Iniciar sesión</button>
        <?php if ($error): ?>
          <p class="form-message"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
      </form>

    </section>
  </main>
</body>
</html>
