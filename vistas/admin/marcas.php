<?php
// vistas/admin/marcas.php — solo presentación.
// Variables: $filas, $errores (no usado acá), $mensaje, $tipo, $editarId, $nombreForm, $csrfToken, $base_url.

$titulo = 'Marcas';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../admin/inc/header.php';
require_once __DIR__ . '/../../admin/inc/sidebar.php';
?>

<h1>Marcas</h1>

<?php require __DIR__ . '/../../alert.php'; ?>

<h2><?php echo $editarId !== null ? 'Modificar marca' : 'Alta'; ?></h2>

<form method="post" action="marcas.php">
    <input type="hidden" name="accion" value="<?php echo $editarId !== null ? 'modificar' : 'crear'; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">

    <?php if ($editarId !== null): ?>
        <input type="hidden" name="id" value="<?php echo (int) $editarId; ?>">
    <?php endif; ?>

    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" maxlength="100" required value="<?php echo $e($nombreForm); ?>">

    <button type="submit">Guardar</button>
    <?php if ($editarId !== null): ?>
        <a href="marcas.php">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Listado</h2>
<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Marca</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($filas)): ?>
        <tr><td colspan="3">No hay marcas para mostrar.</td></tr>
    <?php else: foreach ($filas as $fila): ?>
        <tr>
            <td><?php echo $e($fila['nombre']); ?></td>
            <td><?php echo ((int) $fila['activo'] === 1) ? 'Activo' : 'Inactivo'; ?></td>
            <td>
                <a href="marcas.php?editar=<?php echo (int) $fila['id']; ?>">Modificar</a>

                <form method="post" action="marcas.php" style="display:inline">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id" value="<?php echo (int) $fila['id']; ?>">
                    <input type="hidden" name="activo" value="<?php echo ((int) $fila['activo'] === 1) ? '0' : '1'; ?>">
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
