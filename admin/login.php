<?php

// admin/login.php — entrypoint fino (Tarea 41). La lógica vive en
// controladores/AuthControlador.php y la presentación en vistas/admin/login.php.

require_once __DIR__ . '/../controladores/AuthControlador.php';

(new AuthControlador())->atenderLogin();
