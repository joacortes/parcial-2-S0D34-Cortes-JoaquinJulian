<?php

// admin/comentarios.php — entrypoint fino (Tarea 44).

require_once __DIR__ . '/../controladores/ComentarioControlador.php';

(new ComentarioControlador())->atender();
