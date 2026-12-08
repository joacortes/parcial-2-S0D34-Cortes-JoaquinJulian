<?php

// controladores/DashboardControlador.php — panel de administración (Tarea 44).
// Requiere autenticación válida (sin sección propia); los accesos visibles se
// filtran acá según los permisos efectivos del usuario.

require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../config/config.php';

class DashboardControlador
{
    public function atender(): void
    {
        $usuarioActual = Auth::requerirAutenticacion();

        $definiciones = [
            'productos'   => ['Productos', 'productos.php'],
            'categorias'  => ['Categorías', 'categorias.php'],
            'marcas'      => ['Marcas', 'marcas.php'],
            'comentarios' => ['Comentarios', 'comentarios.php'],
            'usuarios'    => ['Usuarios', 'usuarios.php'],
            'perfiles'    => ['Perfiles', 'perfiles.php'],
        ];
        $accesos = [];
        foreach ($definiciones as $clave => [$etiqueta, $destino]) {
            if (Auth::tienePermiso($clave)) {
                $accesos[] = ['etiqueta' => $etiqueta, 'destino' => $destino];
            }
        }

        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
        require __DIR__ . '/../vistas/admin/dashboard.php';
    }
}
