<?php

// admin/index.php — dashboard del panel. Requiere autenticación válida (Tarea 41),
// sin sección propia: cualquier usuario autenticado (con perfil activo) puede entrar.
// Los accesos que se muestran son solo los de las secciones autorizadas.

require_once __DIR__ . '/../nucleo/Auth.php';
$usuarioDashboard = Auth::requerirAutenticacion();

require_once 'inc/header.php';
require_once 'inc/sidebar.php';

$accesosDashboard = [
    'productos'   => ['Productos', 'productos.php'],
    'categorias'  => ['Categorías', 'categorias.php'],
    'marcas'      => ['Marcas', 'marcas.php'],
    'comentarios' => ['Comentarios', 'comentarios.php'],
    'usuarios'    => ['Usuarios', 'usuarios.php'],
    'perfiles'    => ['Perfiles', 'perfiles.php'],
];
$eDashboard = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>

<h1>Panel de administración</h1>
<p>Bienvenido al panel de City Farmac<?php echo !empty($usuarioDashboard['nombre']) ? ', ' . $eDashboard($usuarioDashboard['nombre']) : ''; ?>.</p>

<section class="accesos-admin">
    <?php foreach ($accesosDashboard as $clave => [$etiqueta, $destino]): ?>
        <?php if (Auth::tienePermiso($clave)): ?>
            <a href="<?php echo $eDashboard($destino); ?>"><?php echo $eDashboard($etiqueta); ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</section>

<?php

require_once 'inc/footer.php';

?>
