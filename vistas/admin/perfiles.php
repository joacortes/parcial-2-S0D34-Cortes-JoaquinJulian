<?php
// vistas/admin/perfiles.php — solo presentación (sin SQL ni lógica).
// Variables del controlador: $filas, $seccionesTodas, $seccionesPorPerfil,
// $seccionesFormIds, $errores, $mensaje, $tipo, $editarId, $nombreForm,
// $activoForm, $csrfToken, $base_url.

$titulo = 'Perfiles';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../admin/inc/header.php';
require_once __DIR__ . '/../../admin/inc/sidebar.php';
?>

<h1>Perfiles</h1>

<?php require __DIR__ . '/../../alert.php'; ?>

<h2><?php echo $editarId !== null ? 'Modificar perfil' : 'Alta de perfil'; ?></h2>

<form method="post" action="perfiles.php">
    <input type="hidden" name="accion" value="<?php echo $editarId !== null ? 'modificar' : 'crear'; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">
    <?php if ($editarId !== null): ?>
        <input type="hidden" name="id" value="<?php echo (int) $editarId; ?>">
    <?php endif; ?>

    <label for="nombre">Nombre del perfil</label>
    <input type="text" id="nombre" name="nombre" maxlength="100" required value="<?php echo $e($nombreForm); ?>">

    <label for="activo">Estado</label>
    <select id="activo" name="activo">
        <option value="1"<?php echo $activoForm === 1 ? ' selected' : ''; ?>>Activo</option>
        <option value="0"<?php echo $activoForm === 0 ? ' selected' : ''; ?>>Inactivo</option>
    </select>

    <h3>Permisos</h3>
    <?php foreach ($seccionesTodas as $s): ?>
        <label><input type="checkbox" name="secciones[]" value="<?php echo (int) $s['id']; ?>"<?php echo in_array((int) $s['id'], $seccionesFormIds, true) ? ' checked' : ''; ?>> <?php echo $e($s['nombre']); ?></label>
    <?php endforeach; ?>

    <button type="submit">Guardar</button>
    <?php if ($editarId !== null): ?>
        <a href="perfiles.php">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Perfiles existentes</h2>
<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Nombre del perfil</th>
            <th>Estado</th>
            <th>Secciones permitidas</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($filas)): ?>
            <tr><td colspan="4">No hay perfiles para mostrar.</td></tr>
        <?php else: foreach ($filas as $p): ?>
            <tr>
                <td><?php echo $e($p['nombre']); ?></td>
                <td><?php echo (int) $p['activo'] === 1 ? 'Activo' : 'Inactivo'; ?></td>
                <td><?php $claves = $seccionesPorPerfil[(int) $p['id']] ?? []; echo $claves !== [] ? $e(implode(', ', $claves)) : 'Sin secciones'; ?></td>
                <td>
                    <a href="perfiles.php?editar=<?php echo (int) $p['id']; ?>">Modificar</a>
                    <form method="post" action="perfiles.php" style="display:inline">
                        <input type="hidden" name="accion" value="cambiar_estado">
                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                        <input type="hidden" name="activo" value="<?php echo (int) $p['activo'] === 1 ? '0' : '1'; ?>">
                        <button type="submit"><?php echo (int) $p['activo'] === 1 ? 'Inactivar' : 'Activar'; ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/../../admin/inc/footer.php'; ?>
