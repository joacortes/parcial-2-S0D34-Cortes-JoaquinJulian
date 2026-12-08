<?php
// vistas/admin/registro.php — solo presentación (sin SQL, sin POST, sin lógica de negocio).
// Layout de usuario no autenticado (sin sidebar del panel).
// Variables: $errores, $mensaje, $tipo, $nombreForm, $emailForm, $csrfToken, $base_url.
// Las contraseñas NUNCA se repueblan.

$titulo = 'Registro';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="es">

<?php require_once __DIR__ . '/../../admin/inc/head.php'; ?>

<body>
    <main class="login">
        <h1>Registro</h1>

        <?php require __DIR__ . '/../../alert.php'; ?>

        <form action="registro.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">

            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" required value="<?php echo $e($nombreForm); ?>">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo $e($emailForm); ?>">

            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required>

            <label for="confirmacion">Confirmar contraseña</label>
            <input type="password" id="confirmacion" name="confirmacion" required>

            <button type="submit">Registrarse</button>
        </form>

        <p><a href="login.php">Volver a iniciar sesión</a></p>
    </main>
</body>
</html>
