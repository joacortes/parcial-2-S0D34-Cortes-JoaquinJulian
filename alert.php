<?php

// Componente reutilizable de mensajes.
// - $errores: array de mensajes (campo => mensaje o lista) -> se muestran TODOS juntos en una <ul>.
// - $mensaje: un solo texto ($tipo 'exito'|'error'), para los ABM que aún usan mensaje simple.
// Ambos se escapan con htmlspecialchars. No renderiza nada si no hay mensajes.

if (!empty($errores) && is_array($errores)) {

    // Lista de errores (p. ej. validación múltiple de productos, Instancia 3).
    $tipoErrores = 'error';

?>

    <div class="alerta alerta-<?php echo $tipoErrores; ?>" role="alert">
        <ul>
            <?php foreach ($errores as $mensajeError): ?>
                <li><?php echo htmlspecialchars((string) $mensajeError, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

<?php

} elseif (isset($mensaje) && trim((string) $mensaje) !== '') {   // no renderizar alerta vacía ni solo-espacios

    $tipo = isset($tipo) ? $tipo : 'exito';

    if ($tipo !== 'exito' && $tipo !== 'error') {
        $tipo = 'exito';
    }

?>

    <div class="alerta alerta-<?php echo $tipo; ?>" role="alert">
        <?php echo htmlspecialchars((string) $mensaje, ENT_QUOTES, 'UTF-8'); ?>
    </div>

<?php

}

?>
