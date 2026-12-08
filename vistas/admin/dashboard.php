<?php
// vistas/admin/dashboard.php — solo presentación.
// Variables: $usuarioActual, $accesos (ya filtrados por permiso en el controlador), $base_url.

$titulo = 'Panel de administración';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../admin/inc/header.php';
require_once __DIR__ . '/../../admin/inc/sidebar.php';
?>

<h1>Panel de administración</h1>
<p>Bienvenido al panel de City Farmac<?php echo !empty($usuarioActual['nombre']) ? ', ' . $e($usuarioActual['nombre']) : ''; ?>.</p>

<section class="accesos-admin">
    <?php foreach ($accesos as $acceso): ?>
        <a href="<?php echo $e($acceso['destino']); ?>"><?php echo $e($acceso['etiqueta']); ?></a>
    <?php endforeach; ?>
</section>

<?php require_once __DIR__ . '/../../admin/inc/footer.php'; ?>
