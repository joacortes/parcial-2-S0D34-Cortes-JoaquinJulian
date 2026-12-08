<?php
// vistas/publico/contacto.php — solo presentación (sin SQL ni lógica).
// Variables del controlador: $areas (clave => ['etiqueta','email']), $errores,
// $mensaje, $tipo, $form (valores conservados), $csrfToken, $base_url.

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../inc/header.php';
?>

<section class="form-card">
    <span class="form-eyebrow">City Farmac</span>
    <h2>Contáctenos</h2>
    <p>Dejanos tu consulta.</p>

    <?php require __DIR__ . '/../../alert.php'; ?>

    <form method="post" action="contacto.php" class="form-moderna">
        <input type="hidden" name="csrf_token" value="<?php echo $e($csrfToken); ?>">

        <div class="form-row">
            <div class="filtro-campo">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" required value="<?php echo $e($form['nombre']); ?>">
            </div>
            <div class="filtro-campo">
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" required value="<?php echo $e($form['apellido']); ?>">
            </div>
        </div>

        <div class="filtro-campo">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo $e($form['email']); ?>">
        </div>

        <div class="filtro-campo">
            <label for="telefono">Teléfono</label>
            <input type="tel" id="telefono" name="telefono" required value="<?php echo $e($form['telefono']); ?>">
        </div>

        <div class="filtro-campo">
            <label for="area">Área</label>
            <select id="area" name="area" required>
                <option value="">Seleccionar</option>
                <?php foreach ($areas as $clave => $area): ?>
                    <option value="<?php echo $e($clave); ?>"<?php echo $form['area'] === $clave ? ' selected' : ''; ?>><?php echo $e($area['etiqueta']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filtro-campo">
            <label for="comentario">Comentario</label>
            <textarea id="comentario" name="comentario" required><?php echo $e($form['comentario']); ?></textarea>
        </div>

        <button type="submit" class="aplicar-filtros">Enviar</button>
    </form>
</section>

<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
