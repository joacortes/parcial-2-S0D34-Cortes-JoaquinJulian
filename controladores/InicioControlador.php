<?php

// controladores/InicioControlador.php — home público (Tarea 44).
// Entrypoint -> controlador -> CatalogoServicio/modelos -> vista. Sin SQL acá.

require_once __DIR__ . '/../servicios/CatalogoServicio.php';
require_once __DIR__ . '/../config/config.php';

class InicioControlador
{
    public function atender(): void
    {
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
        $servicio = new CatalogoServicio();

        $productos = [];
        $errorBD = false;
        try {
            $productos = $servicio->obtenerParaInicio();
        } catch (PDOException | RuntimeException $e) {
            $errorBD = true;   // error de BD distinto de "no hay productos": HTTP 500
        }
        if ($errorBD) {
            http_response_code(500);
        }

        [$menuCategorias, $subcategoriasPorCategoria] = $servicio->menuCategorias();
        require __DIR__ . '/../vistas/publico/index.php';
    }
}
