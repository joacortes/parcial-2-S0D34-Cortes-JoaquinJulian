<?php

// productos.php — entrypoint fino (Tarea 44). Misma URL; lógica en
// controladores/CatalogoControlador.php + servicios/CatalogoServicio.php,
// presentación en vistas/publico/productos.php.

require_once __DIR__ . '/controladores/CatalogoControlador.php';

(new CatalogoControlador())->atender();
