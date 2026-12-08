<?php

// index.php — entrypoint fino (Tarea 44). Misma URL; lógica en
// controladores/InicioControlador.php, presentación en vistas/publico/index.php.

require_once __DIR__ . '/controladores/InicioControlador.php';

(new InicioControlador())->atender();
