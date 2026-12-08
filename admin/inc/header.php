<?php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../nucleo/Auth.php';

// El controlador prepara $usuarioActual (desde Auth); se usa si vino dado.
$usuarioHeader = isset($usuarioActual) && is_array($usuarioActual) ? $usuarioActual : Auth::usuarioActual();

?>

<!DOCTYPE html>
<html lang="es">

<?php require_once __DIR__ . '/head.php'; ?>

<body>

    <div class="admin">
        <header class="admin-topbar">
            <button class="admin-menu-toggle" type="button" aria-label="Abrir menú administrativo" aria-expanded="false" aria-controls="sidebar">
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
            </button>
            <span class="admin-topbar-titulo">City Farmac</span>
            <?php if ($usuarioHeader !== null): ?>
                <span><?php echo htmlspecialchars((string) $usuarioHeader['nombre'], ENT_QUOTES, 'UTF-8'); ?><?php echo !empty($usuarioHeader['perfil_nombre']) ? ' (' . htmlspecialchars((string) $usuarioHeader['perfil_nombre'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?></span>
            <?php endif; ?>
        </header>