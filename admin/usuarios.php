<?php

// admin/usuarios.php — entrypoint fino (Tarea 42). La lógica vive en
// controladores/UsuarioControlador.php y la presentación en vistas/admin/usuarios.php.

require_once __DIR__ . '/../controladores/UsuarioControlador.php';

(new UsuarioControlador())->atender();
