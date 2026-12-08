<?php

// controladores/CatalogoControlador.php — catálogo público (Tarea 44).
// Interpreta filtros vía CatalogoServicio y prepara todo para la vista.

require_once __DIR__ . '/../servicios/CatalogoServicio.php';
require_once __DIR__ . '/../config/config.php';

class CatalogoControlador
{
    public function atender(): void
    {
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
        $servicio = new CatalogoServicio();

        $filtros = $servicio->interpretarFiltros($_GET);
        $filtroCategoria = $filtros['categoria'];
        $filtroSubcategoria = $filtros['subcategoria'];
        $filtroMarca = $filtros['marca'];
        $orden = $filtros['orden'];

        $productos = [];
        $categorias = [];
        $subcategorias = [];
        $marcas = [];
        $errorBD = false;
        try {
            $datos = $servicio->obtenerCatalogo($filtros);
            $productos = $datos['productos'];
            $categorias = $datos['categorias'];
            $subcategorias = $datos['subcategorias'];
            $marcas = $datos['marcas'];
        } catch (PDOException | RuntimeException $e) {
            $errorBD = true;   // HTTP 500 antes de renderizar (como historically)
        }
        if ($errorBD) {
            http_response_code(500);
        }

        [$menuCategorias, $subcategoriasPorCategoria] = $servicio->menuCategorias();
        require __DIR__ . '/../vistas/publico/productos.php';
    }
}
