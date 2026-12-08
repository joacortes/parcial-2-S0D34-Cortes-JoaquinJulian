<?php

// admin/index.php — entrypoint fino (Tarea 44).

require_once __DIR__ . '/../controladores/DashboardControlador.php';

(new DashboardControlador())->atender();
