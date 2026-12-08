<?php

// admin/marcas.php — entrypoint fino (Tarea 44).

require_once __DIR__ . '/../controladores/MarcaControlador.php';

(new MarcaControlador())->atender();
