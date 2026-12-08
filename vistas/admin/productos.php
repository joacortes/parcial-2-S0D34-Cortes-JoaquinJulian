<?php
// vistas/admin/productos.php — solo presentación.
// Variables del controlador: $filas, $categorias, $marcas, $subcategoriasFiltro,
// $filtroCategoria, $filtroSubcategoria, $errores, $mensaje, $tipo, $editarId,
// $nombreForm, $descripcionForm, $modeloForm, $precioForm, $categoriaForm,
// $subcategoriaForm, $marcaForm, $imagenForm, $destacadoForm, $csrfToken, $base_url.

$titulo = 'Productos';
$esc = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../admin/inc/header.php';
require_once __DIR__ . '/../../admin/inc/sidebar.php';
?>

<h1>Productos</h1>

<?php require __DIR__ . '/../../alert.php'; ?>

<h2><?php echo $editarId !== null ? 'Modificar producto' : 'Alta'; ?></h2>

<form method="post" enctype="multipart/form-data" action="productos.php<?php echo $filtroCategoria !== null ? '?categoria=' . (int) $filtroCategoria . ($filtroSubcategoria !== null ? '&subcategoria=' . (int) $filtroSubcategoria : '') : ''; ?>">
    <input type="hidden" name="accion" value="<?php echo $editarId !== null ? 'modificar' : 'crear'; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $esc($csrfToken); ?>">
    <input type="hidden" name="filtro_categoria" value="<?php echo $filtroCategoria !== null ? (int) $filtroCategoria : ''; ?>">
    <input type="hidden" name="filtro_subcategoria" value="<?php echo $filtroSubcategoria !== null ? (int) $filtroSubcategoria : ''; ?>">
    <?php if ($editarId !== null): ?>
        <input type="hidden" name="id" value="<?php echo (int) $editarId; ?>">
    <?php endif; ?>

    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" maxlength="150" required value="<?php echo $esc($nombreForm); ?>">

    <label for="descripcion">Descripción</label>
    <textarea id="descripcion" name="descripcion" required><?php echo $esc($descripcionForm); ?></textarea>

    <label for="modelo">Modelo (opcional)</label>
    <input type="text" id="modelo" name="modelo" maxlength="100" value="<?php echo $esc($modeloForm); ?>">

    <label for="precio">Precio</label>
    <input type="number" id="precio" name="precio" min="0.01" step="0.01" max="99999999.99" required value="<?php echo $esc($precioForm); ?>">

    <label for="categoria_id">Categoría</label>
    <select id="categoria_id" name="categoria_id" required>
        <option value="">Seleccionar</option>
        <?php foreach ($categorias as $c): if ($c['categoria_padre_id'] !== null) continue;
            $sel = ($categoriaForm !== null && (int) $categoriaForm === (int) $c['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $c['id']; ?>"<?php echo $sel; ?>><?php echo $esc($c['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="subcategoria_id">Subcategoría (opcional)</label>
    <select id="subcategoria_id" name="subcategoria_id">
        <option value="">-- categoría principal --</option>
        <?php foreach ($categorias as $c):
            if ($c['categoria_padre_id'] === null) continue;
            if ($categoriaForm !== null && (int) $c['categoria_padre_id'] !== (int) $categoriaForm) continue;
            $sel = ($subcategoriaForm !== null && (int) $subcategoriaForm === (int) $c['id']) ? ' selected' : '';
        ?>
            <option value="<?php echo (int) $c['id']; ?>"<?php echo $sel; ?>><?php echo $esc($c['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="marca_id">Marca</label>
    <select id="marca_id" name="marca_id" required>
        <option value="">Seleccionar</option>
        <?php foreach ($marcas as $m): $sel = ($marcaForm !== null && (int) $marcaForm === (int) $m['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $m['id']; ?>"<?php echo $sel; ?>><?php echo $esc($m['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="imagen">Imagen (JPEG, PNG o WebP · máx 2 MB)</label>
    <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
    <?php if ($editarId === null): ?>
        <small>La imagen es obligatoria al crear el producto.</small>
    <?php else: ?>
        <small>Si no seleccionás una nueva imagen, se conserva la actual.</small>
    <?php endif; ?>
    <div class="vista-previa-imagen">
        <?php if ($imagenForm !== ''): ?>
            <img id="vista-previa-imagen" src="<?php echo $esc(($base_url ?? '') . '/assets/img/' . $imagenForm); ?>" alt="<?php echo $esc($nombreForm); ?>" style="max-width:120px;height:auto;">
        <?php else: ?>
            <img id="vista-previa-imagen" src="" alt="" style="max-width:120px;height:auto;" hidden>
        <?php endif; ?>
        <p id="sin-imagen" <?php echo $imagenForm !== '' ? 'hidden' : ''; ?>>Sin imagen seleccionada</p>
    </div>

    <label><input type="checkbox" name="destacado" value="1" <?php echo $destacadoForm === 1 ? 'checked' : ''; ?>> Destacado</label>

    <button type="submit">Guardar</button>
    <?php if ($editarId !== null): ?>
        <a href="productos.php<?php echo $filtroCategoria !== null ? '?categoria=' . (int) $filtroCategoria . ($filtroSubcategoria !== null ? '&subcategoria=' . (int) $filtroSubcategoria : '') : ''; ?>">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Listado</h2>

<form method="get" action="productos.php">
    <label for="categoria">Categoría</label>
    <select id="categoria" name="categoria">
        <option value="">Todas</option>
        <?php foreach ($categorias as $c): if ($c['categoria_padre_id'] !== null) continue; $sel = ($filtroCategoria !== null && (int) $filtroCategoria === (int) $c['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $c['id']; ?>"<?php echo $sel; ?>><?php echo $esc($c['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="subcategoria">Subcategoría</label>
    <select id="subcategoria" name="subcategoria">
        <option value="">Todas</option>
        <?php foreach ($subcategoriasFiltro as $s): $sel = ($filtroSubcategoria !== null && (int) $filtroSubcategoria === (int) $s['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $s['id']; ?>"<?php echo $sel; ?>><?php echo $esc($s['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Filtrar</button>
    <a href="productos.php">Limpiar filtros</a>
</form>

<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Imagen</th>
            <th>Nombre</th>
            <th>Marca</th>
            <th>Categoría</th>
            <th>Subcategoría</th>
            <th>Precio</th>
            <th>Destacado</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($filas)): ?>
        <tr><td colspan="9">No hay productos para mostrar.</td></tr>
    <?php else: foreach ($filas as $p): ?>
        <tr>
            <td><img src="<?php echo $esc(($base_url ?? '') . '/assets/img/' . $p['imagen']); ?>" alt="<?php echo $esc($p['nombre']); ?>" style="max-width:60px;height:auto;"></td>
            <td><?php echo $esc($p['nombre']); ?></td>
            <td><?php echo $esc($p['marca_nombre']); ?></td>
            <td><?php echo $esc($p['categoria_nombre']); ?></td>
            <td><?php echo $p['categoria_padre_nombre'] !== null ? $esc($p['categoria_padre_nombre']) : '-'; ?></td>
            <td>$<?php echo $esc($p['precio']); ?></td>
            <td><?php echo ((int) $p['destacado'] === 1) ? 'Sí' : 'No'; ?></td>
            <td><?php echo ((int) $p['activo'] === 1) ? 'Activo' : 'Inactivo'; ?></td>
            <td>
                <a href="productos.php?editar=<?php echo (int) $p['id']; ?><?php echo $filtroCategoria !== null ? '&categoria=' . (int) $filtroCategoria : ''; ?><?php echo $filtroSubcategoria !== null ? '&subcategoria=' . (int) $filtroSubcategoria : ''; ?>">Modificar</a>

                <form method="post" action="productos.php<?php echo $filtroCategoria !== null ? '?categoria=' . (int) $filtroCategoria . ($filtroSubcategoria !== null ? '&subcategoria=' . (int) $filtroSubcategoria : '') : ''; ?>" style="display:inline">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                    <input type="hidden" name="activo" value="<?php echo ((int) $p['activo'] === 1) ? '0' : '1'; ?>">
                    <input type="hidden" name="filtro_categoria" value="<?php echo $filtroCategoria !== null ? (int) $filtroCategoria : ''; ?>">
                    <input type="hidden" name="filtro_subcategoria" value="<?php echo $filtroSubcategoria !== null ? (int) $filtroSubcategoria : ''; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $esc($csrfToken); ?>">
                    <button type="submit"><?php echo ((int) $p['activo'] === 1) ? 'Inactivar' : 'Activar'; ?></button>
                </form>
                <a href="comentarios.php?producto=<?php echo (int) $p['id']; ?>">Ver comentarios</a>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/../../admin/inc/footer.php'; ?>

<?php /* vista previa dinámica de imagen; solo en productos */ ?>
<script src="<?php echo htmlspecialchars(($base_url ?? '') . '/assets/js/productos.js?v=' . filemtime(__DIR__ . '/../../assets/js/productos.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
