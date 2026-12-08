<?php

// admin/registro.php — entrypoint fino (Tarea 41). La lógica vive en
// controladores/AuthControlador.php y la presentación en vistas/admin/registro.php.
// Disponible sin sesión (layout de usuario no autenticado).

require_once __DIR__ . '/../controladores/AuthControlador.php';

(new AuthControlador())->atenderRegistro();
