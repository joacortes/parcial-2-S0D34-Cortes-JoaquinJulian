<?php

// producto.php — entrypoint fino (Tarea 43). Misma URL de siempre; la lógica vive en
// controladores/DetalleControlador.php y la presentación en vistas/publico/producto.php.

require_once __DIR__ . '/controladores/DetalleControlador.php';

(new DetalleControlador())->atender();
