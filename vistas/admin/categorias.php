<?php
// vistas/admin/categorias.php — solo presentación.
// Variables: $filas, $principales, $padre, $padreId, $errores (no usado), $mensaje,
// $tipo, $editarId, $nombreForm, $padreForm, $csrfToken, $base_url.

$titulo = 'Categorías';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../admin/inc/header.php';
require_once __DIR__ . '/../../admin/inc/sidebar.php';

$formAction = 'categorias.php' . ($padreId !== null ? '?padre=' . (int) $padreId : '');
$padreActual = $padreId;
?>

<h1>Categorías</h1>

<?php require __DIR__ . '/../../alert.php'; ?>

<?php if ($padreId !== null && $padre !== null): ?>
    <p>
        Subcategorías de <strong><?php echo $e($padre['nombre']); ?></strong>
        <a href="categorias.php">Volver al listado principal</a>
    </p>
<?php endif; ?>

<h2><?php echo $editarId !== null ? 'Modificar categoría' : 'Alta'; ?></h2>

<form method="post" action="<?php echo $e($formAction); ?>">
    <input type="hidden" name="accion" value="<?php echo $editarId !== null ? 'modificar' : 'crear'; ?>">
    <input type="hidden" name="padre_actual" value="<?php echo $padreActual !== null ? (int) $padreActual : ''; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">

    <?php if ($editarId !== null): ?>
        <input type="hidden" name="id" value="<?php echo (int) $editarId; ?>">
    <?php endif; ?>

    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" maxlength="100" required value="<?php echo $e($nombreForm); ?>">

    <label for="categoria_padre_id">Categoría padre</label>
    <select id="categoria_padre_id" name="categoria_padre_id">
        <option value="">Sin categoría padre (categoría principal)</option>
        <?php foreach ($principales as $p): ?>
            <?php
                if ($editarId !== null && (int) $p['id'] === (int) $editarId) continue;
                $sel = ($padreForm !== null && (int) $padreForm === (int) $p['id']) ? ' selected' : '';
            ?>
            <option value="<?php echo (int) $p['id']; ?>"<?php echo $sel; ?>><?php echo $e($p['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Guardar</button>
    <?php if ($editarId !== null): ?>
        <a href="categorias.php<?php echo $padreId !== null ? '?padre=' . (int) $padreId : ''; ?>">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Listado</h2>
<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Padre</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($filas)): ?>
        <tr><td colspan="4">No hay categorías para mostrar.</td></tr>
    <?php else: foreach ($filas as $fila): ?>
        <tr>
            <td><?php echo $e($fila['nombre']); ?></td>
            <td><?php echo ($padreId !== null && $padre !== null) ? $e($padre['nombre']) : '-'; ?></td>
            <td><?php echo ((int) $fila['activo'] === 1) ? 'Activo' : 'Inactivo'; ?></td>
            <td>
                <?php if ($padreId === null): ?>
                    <a href="categorias.php?padre=<?php echo (int) $fila['id']; ?>">Ver subcategorías</a>
                <?php endif; ?>

                <a href="categorias.php?editar=<?php echo (int) $fila['id']; ?><?php echo $padreId !== null ? '&padre=' . (int) $padreId : ''; ?>">Modificar</a>

                <form method="post" action="categorias.php" style="display:inline">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id" value="<?php echo (int) $fila['id']; ?>">
                    <input type="hidden" name="activo" value="<?php echo ((int) $fila['activo'] === 1) ? '0' : '1'; ?>">
                    <input type="hidden" name="padre_actual" value="<?php echo $padreId !== null ? (int) $padreId : ''; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">
                    <button type="submit"><?php echo ((int) $fila['activo'] === 1) ? 'Inactivar' : 'Activar'; ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/../../admin/inc/footer.php'; ?>
