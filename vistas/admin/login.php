<?php
// vistas/admin/login.php — solo presentación (sin SQL, sin POST, sin lógica de negocio).
// Variables de la vista: $errores (array), $mensaje, $tipo, $emailForm, $csrfToken, $base_url.

$titulo = 'Login';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="es">

<?php require_once __DIR__ . '/../../admin/inc/head.php'; ?>

<body>
    <main class="login">
        <h1>Ingresar al panel</h1>

        <?php require __DIR__ . '/../../alert.php'; ?>

        <form action="login.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo $e($emailForm); ?>">

            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Ingresar</button>
        </form>

        <a href="registro.php">Registrarse</a>
    </main>
</body>
</html>
