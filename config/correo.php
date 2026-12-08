<?php

// config/correo.php — configuración del servicio de correo (Tarea 43).
// Centraliza: modo, remitente y correspondencia área -> destinatario.
// Las variables de entorno tienen prioridad para modo/remitente (MAIL_MODE, MAIL_FROM).
// Las áreas usan direcciones ficticias bajo cityfarmac.test (desarrollo/evaluación):
// el formulario envía solo la CLAVE del área y el servidor resuelve el destinatario acá;
// jamás se acepta un destinatario desde el POST.

require_once __DIR__ . '/entorno.php';

return [
    // 'log' (defecto en desarrollo/evaluación): registra en logs/correos.log, no envía nada real.
    // 'mail': usa la función mail() de PHP con el remitente configurado.
    'modo'      => configValor('MAIL_MODE', 'log'),
    'remitente' => configValor('MAIL_FROM', 'no-reply@cityfarmac.test'),

    // Clave del área (la que va en el <select>) => etiqueta visible + destinatario.
    'areas' => [
        'ventas'         => ['etiqueta' => 'Ventas',         'email' => 'ventas@cityfarmac.test'],
        'administracion' => ['etiqueta' => 'Administración', 'email' => 'administracion@cityfarmac.test'],
        'reclamos'       => ['etiqueta' => 'Reclamos',       'email' => 'reclamos@cityfarmac.test'],
    ],
];
