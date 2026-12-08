<?php
// vistas/publico/productos.php — catálogo (solo presentación).
// Variables del controlador: $productos, $categorias, $subcategorias, $marcas,
// $filtroCategoria, $filtroSubcategoria, $filtroMarca, $orden, $errorBD,
// $menuCategorias, $subcategoriasPorCategoria, $base_url.

require_once __DIR__ . '/../../inc/header.php';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<section class="catalogo-encabezado">
    <span class="catalogo-eyebrow">Catálogo City Farmac</span>
    <h2>Productos para tu bienestar</h2>
    <p>Encontrá productos farmacéuticos, cuidado personal y bienestar, con precios claros y filtros sencillos.</p>
</section>

<div class="catalogo-wrapper">
    <button class="filtros-toggle" type="button" aria-expanded="false" aria-controls="filtros-panel">
        Filtros
    </button>

    <form method="get" action="productos.php" class="catalogo-form" id="catalogo-form">
        <aside class="filtros-panel" id="filtros-panel" aria-label="Filtros del catálogo">
            <div class="filtros-encabezado">
                <h3>Filtros</h3>
            </div>

            <div class="filtro-campo">
                <label for="categoria">Categoría</label>
                <select id="categoria" name="categoria">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $c): $sel = ($filtroCategoria !== null && (int) $filtroCategoria === (int) $c['id']) ? ' selected' : ''; ?>
                        <option value="<?php echo $e($c['id']); ?>"<?php echo $sel; ?>><?php echo $e($c['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filtro-campo">
                <label for="subcategoria">Subcategoría</label>
                <select id="subcategoria" name="subcategoria">
                    <option value="">Todas</option>
                    <?php foreach ($subcategorias as $s): $sel = ($filtroSubcategoria !== null && (int) $filtroSubcategoria === (int) $s['id']) ? ' selected' : ''; ?>
                        <option value="<?php echo $e($s['id']); ?>"<?php echo $sel; ?>><?php echo $e($s['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filtro-campo">
                <label for="marca">Marca</label>
                <select id="marca" name="marca">
                    <option value="">Todas</option>
                    <?php foreach ($marcas as $m): $sel = ($filtroMarca !== null && (int) $filtroMarca === (int) $m['id']) ? ' selected' : ''; ?>
                        <option value="<?php echo $e($m['id']); ?>"<?php echo $sel; ?>><?php echo $e($m['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filtros-acciones">
                <button class="aplicar-filtros" type="submit">Aplicar filtros</button>
                <a class="limpiar-filtros" href="<?php echo $e($base_url . '/productos.php'); ?>">Limpiar filtros</a>
            </div>
        </aside>

        <div class="catalogo-resultados">
            <div class="catalogo-toolbar">
                <span class="catalogo-contador"><?php echo count($productos); ?> productos encontrados</span>
                <div class="orden-campo">
                    <label for="orden">Ordenar</label>
                    <select name="orden" id="orden">
                        <option value="destacados" <?php echo $orden === 'destacados' ? 'selected' : ''; ?>>Destacados</option>
                        <option value="ranking" <?php echo $orden === 'ranking' ? 'selected' : ''; ?>>Ranqueados mayor a menor</option>
                        <option value="az" <?php echo $orden === 'az' ? 'selected' : ''; ?>>A-Z</option>
                        <option value="za" <?php echo $orden === 'za' ? 'selected' : ''; ?>>Z-A</option>
                    </select>
                </div>
            </div>

            <div class="productos">
                <?php if ($errorBD): ?>
                    <p class="catalogo-vacio">Ocurrió un error al cargar los productos. Intentá nuevamente más tarde.</p>
                <?php elseif (empty($productos)): ?>
                    <div class="catalogo-vacio" role="status">
                        <h3>No encontramos productos</h3>
                        <p>No hay productos para mostrar con los filtros seleccionados.</p>
                        <a class="limpiar-filtros" href="<?php echo $e($base_url . '/productos.php'); ?>">Limpiar filtros</a>
                    </div>
                <?php else: foreach ($productos as $producto): ?>
                    <?php require __DIR__ . '/../../inc/producto-card.php'; ?>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </form>
</div>

<script src="<?php echo $base_url; ?>/assets/js/filtros.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/filtros.js'); ?>" defer></script>

<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
