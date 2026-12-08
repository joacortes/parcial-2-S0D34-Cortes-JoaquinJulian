<?php

// config/database.php
// Conexión centralizada a la base de datos mediante PDO, desde config/entorno.php.
// Las credenciales ya NO están escritas en el código: vienen de variables de entorno
// o de config/local.php (ignorado por Git; ejemplo en config/local.php.example).
// Devuelve siempre la misma conexión PDO (una sola conexión por petición).

require_once __DIR__ . '/entorno.php';

function database(): PDO
{
    static $pdo = null;

    // Si ya conectamos en esta petición, reutilizamos la conexión.
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host     = configValor('DB_HOST', 'localhost');
    $port     = (int) configValor('DB_PORT', '3306');
    $dbname   = configValor('DB_NAME', 'city_farmac');
    $user     = configValor('DB_USER', 'root');
    $password = configValor('DB_PASSWORD', '');   // '' es válido (Laragon/XAMPP local)
    $charset  = 'utf8mb4';

    if ($host === null || $host === '' || $dbname === null || $dbname === '' || $port <= 0) {
        // Error de configuración: mensaje genérico, sin credenciales ni detalles.
        throw new RuntimeException('No se pudo conectar con la base de datos.');
    }

    // DSN: cadena de conexión (Data Source Name).
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // errores -> PDOException
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // fetch devuelve arrays asociativos
        PDO::ATTR_EMULATE_PREPARES   => false,                   // sentencias preparadas reales
    ];

    try {
        // new PDO(DSN, usuario, contraseña, opciones)
        $pdo = new PDO($dsn, $user, $password, $options);
    } catch (PDOException $e) {
        // No se expone información técnica ni sensible al usuario final.
        throw new RuntimeException('No se pudo conectar con la base de datos.');
    }

    return $pdo;
}
