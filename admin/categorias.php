<?php

// admin/categorias.php — entrypoint fino (Tarea 44).

require_once __DIR__ . '/../controladores/CategoriaControlador.php';

(new CategoriaControlador())->atender();
