<?php
// vistas/publico/404.php — solo presentación (el código HTTP 404 lo fija el entrypoint).
// Variables: $menuCategorias, $subcategoriasPorCategoria, $base_url.

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../inc/header.php';
?>

<section class="estado-error">
    <span class="estado-codigo">404</span>
    <h2>Página no encontrada</h2>
    <p>La página que estás buscando no existe o no está disponible.</p>
    <div class="estado-acciones">
        <a class="estado-boton" href="<?php echo $e($base_url); ?>/index.php">Volver al inicio</a>
        <a class="estado-boton estado-boton-secundario" href="<?php echo $e($base_url); ?>/productos.php">Ver catálogo</a>
    </div>
</section>

<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
