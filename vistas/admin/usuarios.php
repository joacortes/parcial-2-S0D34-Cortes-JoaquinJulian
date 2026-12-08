<?php
// vistas/admin/usuarios.php — solo presentación (sin SQL ni lógica).
// Variables del controlador: $filas, $perfiles, $errores, $mensaje, $tipo,
// $editarId, $nombreForm, $emailForm, $perfilForm, $activoForm, $csrfToken, $base_url.
// Nunca se muestran contraseñas ni hashes.

$titulo = 'Usuarios';
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../admin/inc/header.php';
require_once __DIR__ . '/../../admin/inc/sidebar.php';
?>

<h1>Usuarios</h1>

<?php require __DIR__ . '/../../alert.php'; ?>

<h2><?php echo $editarId !== null ? 'Modificar usuario' : 'Alta de usuario'; ?></h2>

<form method="post" action="usuarios.php">
    <input type="hidden" name="accion" value="<?php echo $editarId !== null ? 'modificar' : 'crear'; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">
    <?php if ($editarId !== null): ?>
        <input type="hidden" name="id" value="<?php echo (int) $editarId; ?>">
    <?php endif; ?>

    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" maxlength="100" required value="<?php echo $e($nombreForm); ?>">

    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="150" required value="<?php echo $e($emailForm); ?>">

    <label for="password">Contraseña<?php echo $editarId !== null ? ' (opcional: dejar vacía para conservar la actual)' : ''; ?></label>
    <input type="password" id="password" name="password" <?php echo $editarId !== null ? '' : 'required'; ?>>

    <label for="confirmacion">Confirmar contraseña</label>
    <input type="password" id="confirmacion" name="confirmacion" <?php echo $editarId !== null ? '' : 'required'; ?>>

    <label for="perfil_id">Perfil</label>
    <select id="perfil_id" name="perfil_id">
        <option value=""<?php echo $perfilForm === null ? ' selected' : ''; ?>>Sin perfil</option>
        <?php foreach ($perfiles as $p): ?>
            <?php
            $pid = (int) $p['id'];
            // Se ofrecen los perfiles activos; el ya asignado (aunque hoy esté
            // inactivo) se conserva como opción para no perder el dato al editar.
            $esActual = $perfilForm !== null && $perfilForm === $pid;
            if ((int) $p['activo'] !== 1 && !$esActual) continue;
            ?>
            <option value="<?php echo $pid; ?>"<?php echo $esActual ? ' selected' : ''; ?>><?php echo $e($p['nombre']); ?><?php echo (int) $p['activo'] !== 1 ? ' (inactivo)' : ''; ?></option>
        <?php endforeach; ?>
    </select>

    <label for="activo">Estado</label>
    <select id="activo" name="activo">
        <option value="1"<?php echo $activoForm === 1 ? ' selected' : ''; ?>>Activo</option>
        <option value="0"<?php echo $activoForm === 0 ? ' selected' : ''; ?>>Inactivo</option>
    </select>

    <button type="submit">Guardar</button>
    <?php if ($editarId !== null): ?>
        <a href="usuarios.php">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Listado de usuarios</h2>
<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Email</th>
            <th>Perfil</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($filas)): ?>
            <tr><td colspan="5">No hay usuarios para mostrar.</td></tr>
        <?php else: foreach ($filas as $u): ?>
            <tr>
                <td><?php echo $e($u['nombre']); ?></td>
                <td><?php echo $e($u['email']); ?></td>
                <td><?php echo $u['perfil_nombre'] !== null ? $e($u['perfil_nombre']) : 'Sin perfil'; ?></td>
                <td><?php echo (int) $u['activo'] === 1 ? 'Activo' : 'Inactivo'; ?></td>
                <td>
                    <a href="usuarios.php?editar=<?php echo (int) $u['id']; ?>">Modificar</a>
                    <form method="post" action="usuarios.php" style="display:inline">
                        <input type="hidden" name="accion" value="cambiar_estado">
                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                        <input type="hidden" name="activo" value="<?php echo (int) $u['activo'] === 1 ? '0' : '1'; ?>">
                        <button type="submit"><?php echo (int) $u['activo'] === 1 ? 'Inactivar' : 'Activar'; ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/../../admin/inc/footer.php'; ?>
