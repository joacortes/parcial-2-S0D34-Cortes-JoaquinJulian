<?php
// Menú del panel (Tarea 41): muestra SOLO las secciones autorizadas para el
// usuario actual. Ojo: el menú es solo presentación; la seguridad real es el
// guard Auth::requerirSeccion() de cada entrypoint.

require_once __DIR__ . '/../../nucleo/Auth.php';

// El controlador prepara $usuarioActual (desde Auth); se usa si vino dado.
$usuarioSidebar = isset($usuarioActual) && is_array($usuarioActual) ? $usuarioActual : Auth::usuarioActual();
$seccionesSidebar = [
    'productos'   => ['Productos', 'productos.php'],
    'categorias'  => ['Categorías', 'categorias.php'],
    'marcas'      => ['Marcas', 'marcas.php'],
    'comentarios' => ['Comentarios', 'comentarios.php'],
    'usuarios'    => ['Usuarios', 'usuarios.php'],
    'perfiles'    => ['Perfiles', 'perfiles.php'],
];
$eSidebar = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>
<aside class="sidebar" id="sidebar">

    <h2>City Farmac</h2>

    <nav aria-label="Secciones del panel">
        <a href="index.php">Inicio</a>
        <?php foreach ($seccionesSidebar as $clave => [$etiqueta, $destino]): ?>
            <?php if (Auth::tienePermiso($clave)): ?>
                <a href="<?php echo $eSidebar($destino); ?>"><?php echo $eSidebar($etiqueta); ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <?php if ($usuarioSidebar !== null): ?>
        <p>
            <?php echo $eSidebar($usuarioSidebar['nombre']); ?>
            <?php if (!empty($usuarioSidebar['perfil_nombre'])): ?>
                (<?php echo $eSidebar($usuarioSidebar['perfil_nombre']); ?>)
            <?php endif; ?>
        </p>
        <form method="post" action="logout.php">
            <?php echo Csrf::campo(); ?>
            <button type="submit" style="display:block;width:100%;text-align:left;background:none;border:none;color:#ffffff;padding:11px 12px;border-radius:10px;font:inherit;cursor:pointer">Cerrar sesión</button>
        </form>
    <?php endif; ?>
</aside>

<main class="contenido-admin">
