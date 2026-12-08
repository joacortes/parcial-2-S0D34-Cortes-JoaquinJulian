<?php
// vistas/admin/comentarios.php — solo presentación.
// Variables: $filas, $productos, $filtroProducto, $filtroEstado, $mensaje, $tipo, $csrfToken, $base_url.

$titulo = 'Comentarios';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../admin/inc/header.php';
require_once __DIR__ . '/../../admin/inc/sidebar.php';
?>

<h1>Comentarios</h1>

<?php require __DIR__ . '/../../alert.php'; ?>

<?php if ($filtroProducto !== null): ?>
    <p><a href="comentarios.php">Volver al listado de comentarios</a> ·
       <a href="productos.php">Volver al listado de productos</a></p>
<?php endif; ?>

<form method="get" action="comentarios.php">
    <label for="producto">Producto</label>
    <select id="producto" name="producto">
        <option value="">Todos</option>
        <?php foreach ($productos as $p): $sel = ($filtroProducto !== null && (int) $filtroProducto === (int) $p['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $p['id']; ?>"<?php echo $sel; ?>><?php echo $e($p['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="estado">Estado</label>
    <select id="estado" name="estado">
        <option value="todos" <?php echo $filtroEstado === 'todos' ? 'selected' : ''; ?>>Todos</option>
        <option value="aprobados" <?php echo $filtroEstado === 'aprobados' ? 'selected' : ''; ?>>Aprobados</option>
        <option value="no_aprobados" <?php echo $filtroEstado === 'no_aprobados' ? 'selected' : ''; ?>>No aprobados</option>
    </select>

    <button type="submit">Filtrar</button>
    <a href="comentarios.php">Limpiar filtros</a>
</form>

<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Comentario</th>
            <th>Email</th>
            <th>Ranking</th>
            <th>Fecha</th>
            <th>Producto</th>
            <th>Estado</th>
            <th>Acción</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($filas)): ?>
        <tr><td colspan="7">No hay comentarios para mostrar.</td></tr>
    <?php else: foreach ($filas as $c): ?>
        <tr>
            <td><?php echo $e($c['comentario']); ?></td>
            <td><?php echo $e($c['email']); ?></td>
            <td><?php echo (int) $c['ranking']; ?>/5</td>
            <td><?php echo $e($c['fecha_creacion']); ?></td>
            <td><?php echo $e($c['producto_nombre']); ?></td>
            <td><?php echo ((int) $c['aprobado'] === 1) ? 'Aprobado' : 'No aprobado'; ?></td>
            <td>
                <form method="post" action="comentarios.php<?php echo $filtroProducto !== null ? '?producto=' . (int) $filtroProducto . '&estado=' . $e($filtroEstado) : '?estado=' . $e($filtroEstado); ?>" style="display:inline">
                    <input type="hidden" name="accion" value="cambiar_aprobacion">
                    <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
                    <input type="hidden" name="aprobado" value="<?php echo ((int) $c['aprobado'] === 1) ? '0' : '1'; ?>">
                    <input type="hidden" name="filtro_producto" value="<?php echo $filtroProducto !== null ? (int) $filtroProducto : ''; ?>">
                    <input type="hidden" name="filtro_estado" value="<?php echo $e($filtroEstado); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">
                    <button type="submit"><?php echo ((int) $c['aprobado'] === 1) ? 'Desaprobar' : 'Aprobar'; ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/../../admin/inc/footer.php'; ?>
