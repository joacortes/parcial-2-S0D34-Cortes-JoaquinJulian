<?php

// contacto.php — entrypoint fino (Tarea 43). Misma URL de siempre; la lógica vive en
// controladores/ContactoControlador.php y la presentación en vistas/publico/contacto.php.

require_once __DIR__ . '/controladores/ContactoControlador.php';

(new ContactoControlador())->atender();
