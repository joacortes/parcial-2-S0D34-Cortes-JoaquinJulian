<?php

// nucleo/Sesion.php — núcleo de sesiones reutilizable (Tarea 40).
// Centraliza: inicio de sesión, lectura/escritura/borrado de variables y mensajes flash (PRG).
// Cookies: HttpOnly + SameSite=Lax; Secure solo bajo HTTPS (compatible con HTTP local de Laragon).
// use_strict_mode: el servidor no acepta ids de sesión inventados por el cliente.

require_once __DIR__ . '/../config/entorno.php';

class Sesion
{
    // Inicia la sesión si aún no está activa. Seguro llamarla varias veces.
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');

        $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443);

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $esHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function activa(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    public static function existe(string $clave): bool
    {
        self::iniciar();
        return array_key_exists($clave, $_SESSION);
    }

    public static function obtener(string $clave, $porDefecto = null)
    {
        self::iniciar();
        return $_SESSION[$clave] ?? $porDefecto;
    }

    public static function poner(string $clave, $valor): void
    {
        self::iniciar();
        $_SESSION[$clave] = $valor;
    }

    public static function eliminar(string $clave): void
    {
        self::iniciar();
        unset($_SESSION[$clave]);
    }

    // Regenera el id de sesión (lo usa el login al autenticar, Tarea 41).
    public static function regenerarId(): bool
    {
        self::iniciar();
        return session_regenerate_id(true);
    }

    // Destruye la sesión por completo: vacía los datos, borra la cookie y destruye
    // el almacén del servidor. La usa el logout (Tarea 41).
    public static function destruir(): void
    {
        self::iniciar();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    // Guarda un mensaje flash para mostrarlo tras un redirect (patrón PRG).
    public static function flash(string $mensaje, string $tipo = 'exito'): void
    {
        self::iniciar();
        if ($tipo !== 'exito' && $tipo !== 'error') {
            $tipo = 'exito';
        }
        $_SESSION['flash_mensaje'] = $mensaje;
        $_SESSION['flash_tipo'] = $tipo;
    }

    // Recupera el flash UNA sola vez (lo elimina al leerlo). null si no había.
    public static function recuperarFlash(): ?array
    {
        self::iniciar();
        if (!isset($_SESSION['flash_mensaje'])) {
            return null;
        }
        $flash = [
            'mensaje' => (string) $_SESSION['flash_mensaje'],
            'tipo'    => isset($_SESSION['flash_tipo']) && $_SESSION['flash_tipo'] === 'error' ? 'error' : 'exito',
        ];
        unset($_SESSION['flash_mensaje'], $_SESSION['flash_tipo']);
        return $flash;
    }
}
