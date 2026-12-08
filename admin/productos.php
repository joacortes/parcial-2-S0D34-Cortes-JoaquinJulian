<?php

// admin/productos.php — entrypoint fino (Tarea 44). Misma URL; lógica en
// controladores/ProductoControlador.php, presentación en vistas/admin/productos.php.

require_once __DIR__ . '/../controladores/ProductoControlador.php';

(new ProductoControlador())->atender();
