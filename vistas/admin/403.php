<?php
// vistas/admin/403.php — página de acceso denegado (HTTP 403 real, lo fija Auth).
// Sin datos de permisos internos: solo un mensaje claro y la vuelta al dashboard.
// Variable: $base_url.

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso denegado - City Farmac</title>
    <link rel="stylesheet" href="<?php echo $e(($base_url ?? '') . '/assets/css/styles.css'); ?>">
</head>
<body>
    <main class="login">
        <span class="form-eyebrow">City Farmac</span>
        <h1>Acceso denegado</h1>
        <p>No tenés permiso para acceder a esta sección del panel.</p>
        <p><a href="<?php echo $e(($base_url ?? '') . '/admin/index.php'); ?>">Volver al panel</a></p>
    </main>
</body>
</html>
