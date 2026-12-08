<?php
// vistas/publico/index.php — home (solo presentación).
// Variables del controlador: $productos, $errorBD, $menuCategorias, $subcategoriasPorCategoria, $base_url.

require_once __DIR__ . '/../../inc/header.php';
?>

<section class="hero">
    <div class="hero-inner">
        <span class="hero-eyebrow">Farmacia y bienestar</span>
        <h1 class="hero-title">Cuidá tu salud con productos de confianza</h1>
        <p class="hero-descripcion">Productos farmacéuticos, cuidado personal y bienestar en un solo lugar, con precios claros y atención cercana.</p>
        <a class="hero-cta" href="<?php echo $base_url; ?>/productos.php">Explorar productos</a>
    </div>
</section>

<section class="seccion-productos" aria-labelledby="productos-destacados">
    <header class="seccion-encabezado">
        <h2 id="productos-destacados">Productos destacados</h2>
        <p>Selección de productos visibles y bien ranqueados para vos.</p>
    </header>
    <div class="productos">
        <?php if ($errorBD): ?>
            <p>Ocurrió un error al cargar los productos. Intentá nuevamente más tarde.</p>
        <?php elseif (empty($productos)): ?>
            <p>No hay productos para mostrar.</p>
        <?php else: foreach ($productos as $producto): ?>
            <?php require __DIR__ . '/../../inc/producto-card.php'; ?>
        <?php endforeach; endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
