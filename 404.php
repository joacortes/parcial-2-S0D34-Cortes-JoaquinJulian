<?php

// 404.php — entrypoint fino (Tarea 44). Fija el código HTTP y delega la vista;
// el menú lo prepara CatalogoServicio (sin consultas desde el layout).

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/servicios/CatalogoServicio.php';

http_response_code(404);
[$menuCategorias, $subcategoriasPorCategoria] = (new CatalogoServicio())->menuCategorias();
require __DIR__ . '/vistas/publico/404.php';
