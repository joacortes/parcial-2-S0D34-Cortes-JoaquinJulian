<?php

// config/entorno.php — configuración centralizada del entorno (Tarea 40).
// Prioridad de valores:
//   1) Variables de entorno del sistema/servidor (getenv / $_SERVER vía SetEnv de Apache).
//   2) Archivo local ignorado por Git: config/local.php (copiar de config/local.php.example).
//   3) Valor por defecto que pasa el llamador.
// Una variable definida como cadena vacía (p. ej. DB_PASSWORD='' en Laragon) ES un valor
// válido y no se confunde con una variable inexistente: se distingue con === false.
// Sin librerías externas ni parser de .env. Nunca expone credenciales en mensajes.

function configLocal(): array
{
    static $local = null;
    if ($local === null) {
        $archivo = __DIR__ . '/local.php';
        $local = is_file($archivo) ? (array) require $archivo : [];
    }
    return $local;
}

function configValor(string $clave, ?string $porDefecto = null): ?string
{
    // 1) Entorno del proceso (getenv) o del servidor web ($_SERVER por SetEnv).
    $entorno = getenv($clave);
    if ($entorno !== false) {
        return $entorno;   // incluye '' (vacío pero definido, p. ej. contraseña local)
    }
    if (isset($_SERVER[$clave]) && is_string($_SERVER[$clave])) {
        return $_SERVER[$clave];
    }

    // 2) Configuración local ignorada por Git.
    $local = configLocal();
    if (array_key_exists($clave, $local)) {
        $valor = $local[$clave];
        return $valor === null ? null : (string) $valor;
    }

    // 3) Defecto del llamador.
    return $porDefecto;
}

// Zona horaria de la aplicación (America/Argentina/Buenos_Aires por defecto).
// Se aplica al incluir este archivo; si el valor configurado no es válido, se ignora.
$zonaHorariaApp = configValor('APP_TIMEZONE', 'America/Argentina/Buenos_Aires');
if (is_string($zonaHorariaApp) && $zonaHorariaApp !== '' && in_array($zonaHorariaApp, timezone_identifiers_list(), true)) {
    date_default_timezone_set($zonaHorariaApp);
}
