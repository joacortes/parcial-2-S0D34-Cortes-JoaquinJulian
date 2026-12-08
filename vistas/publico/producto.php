<?php
// vistas/publico/producto.php — detalle de producto + comentarios (solo presentación).
// Variables del controlador: $producto, $comentarios, $errorBD, $errorComentarios,
// $errores, $mensaje, $tipo, $emailForm, $comentarioForm, $rankingForm, $csrfToken, $base_url.
// El formulario de comentario es funcional (POST + CSRF); todo dato se escapa.

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../inc/header.php';
?>

<?php if ($errorBD): ?>

    <h2>No se pudo cargar el producto.</h2>
    <p>Ocurrió un error al acceder a los datos. Intentá nuevamente más tarde.</p>
    <a href="<?php echo $e($base_url . '/productos.php'); ?>">Volver al catálogo</a>

<?php else: ?>

<article class="detalle-producto">
    <div class="detalle-media">
        <?php if (((int) ($producto['destacado'] ?? 0)) === 1): ?>
            <span class="producto-etiqueta">Destacado</span>
        <?php endif; ?>
        <img class="detalle-imagen" src="<?php echo $e($base_url . '/assets/img/' . $producto['imagen']); ?>" alt="<?php echo $e($producto['nombre']); ?>">
    </div>

    <div class="detalle-info">
        <p class="producto-marca">Marca: <?php echo $e($producto['marca_nombre']); ?></p>
        <h2 class="producto-nombre"><?php echo $e($producto['nombre']); ?></h2>

        <p class="detalle-precio">Precio: $<?php echo $e($producto['precio']); ?></p>

        <?php
            $rankingNum = max(0.0, min(5.0, (float) $producto['ranking_promedio']));
            $starsFull = max(0, min(5, (int) floor($rankingNum)));
            $starsEmpty = 5 - $starsFull;
            $rankingTexto = number_format($rankingNum, 1);
        ?>
        <div class="producto-ranking" role="img" aria-label="Ranking <?php echo $e($rankingTexto); ?> de 5">
            <span class="producto-estrellas" aria-hidden="true"><?php
                echo str_repeat('<span class="star star-full">&#9733;</span>', $starsFull);
                echo str_repeat('<span class="star star-empty">&#9734;</span>', $starsEmpty);
            ?></span>
            <span class="producto-ranking-num"><?php echo $e($rankingTexto); ?>/5</span>
            (<?php echo (int) $producto['comentarios_aprobados']; ?> comentarios aprobados)
        </div>

        <div class="detalle-descripcion">
            <h3>Descripción</h3>
            <p><?php echo $e($producto['descripcion']); ?></p>
        </div>

        <dl class="producto-caracteristicas">
            <?php if ($producto['modelo'] !== null && $producto['modelo'] !== ''): ?>
                <dt>Modelo</dt><dd><?php echo $e($producto['modelo']); ?></dd>
            <?php endif; ?>
            <dt>Marca</dt><dd><?php echo $e($producto['marca_nombre']); ?></dd>
            <dt>Categoría</dt><dd><?php echo $e($producto['categoria_padre_nombre'] ?? $producto['categoria_nombre']); ?></dd>
            <?php if ($producto['categoria_padre_nombre'] !== null): ?>
                <dt>Subcategoría</dt><dd><?php echo $e($producto['categoria_nombre']); ?></dd>
            <?php endif; ?>
        </dl>

        <a class="estado-boton estado-boton-secundario" href="<?php echo $e($base_url . '/productos.php'); ?>">Volver al catálogo</a>
    </div>
</article>

<section class="comentarios">
    <h3>Comentarios aprobados</h3>
    <?php require __DIR__ . '/../../alert.php'; ?>
    <?php if ($errorComentarios): ?>
        <p class="catalogo-vacio">No se pudieron cargar los comentarios. Intentá nuevamente más tarde.</p>
    <?php elseif (empty($comentarios)): ?>
        <p class="catalogo-vacio">No hay comentarios aprobados.</p>
    <?php else: foreach ($comentarios as $comentario): ?>
        <article class="comentario">
            <p><?php echo $e($comentario['comentario']); ?></p>
            <?php
                $cRank = max(0, min(5, (int) $comentario['ranking']));
                $cFull = $cRank; $cEmpty = 5 - $cRank;
            ?>
            <div class="producto-ranking" role="img" aria-label="Ranking <?php echo (int) $comentario['ranking']; ?> de 5">
                <span class="producto-estrellas" aria-hidden="true"><?php
                    echo str_repeat('<span class="star star-full">&#9733;</span>', $cFull);
                    echo str_repeat('<span class="star star-empty">&#9734;</span>', $cEmpty);
                ?></span>
                <span class="producto-ranking-num"><?php echo (int) $comentario['ranking']; ?>/5</span>
            </div>
            <small><?php echo $e($comentario['fecha_creacion']); ?></small>
            <!-- no se muestra IP ni email en el listado público -->
        </article>
    <?php endforeach; endif; ?>

    <form class="comentario-form form-moderna" method="post" action="producto.php?id=<?php echo (int) $producto['id']; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">
        <h4>Dejá un comentario</h4>
        <div class="filtro-campo">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo $e($emailForm); ?>">
        </div>

        <div class="filtro-campo">
            <label for="comentario">Comentario</label>
            <textarea name="comentario" id="comentario" required><?php echo $e($comentarioForm); ?></textarea>
        </div>

        <div class="filtro-campo">
            <label for="ranking">Valoración</label>
            <input type="number" id="ranking" name="ranking" min="1" max="5" required value="<?php echo $e($rankingForm); ?>">
        </div>
        <button type="submit" class="aplicar-filtros">Enviar comentario</button>
    </form>
</section>

<?php endif; ?>

<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
