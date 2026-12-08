<?php

// admin/logout.php — entrypoint fino (Tarea 41). Solo POST + CSRF (ver AuthControlador).

require_once __DIR__ . '/../controladores/AuthControlador.php';

(new AuthControlador())->cerrarSesion();
