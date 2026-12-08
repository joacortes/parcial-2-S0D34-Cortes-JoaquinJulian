<?php

// admin/perfiles.php — entrypoint fino (Tarea 42). La lógica vive en
// controladores/PerfilControlador.php y la presentación en vistas/admin/perfiles.php.

require_once __DIR__ . '/../controladores/PerfilControlador.php';

(new PerfilControlador())->atender();
