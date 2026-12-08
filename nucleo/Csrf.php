<?php

// nucleo/Csrf.php — protección CSRF centralizada (Tarea 40).
// Token aleatorio con random_bytes guardado en sesión; validación con hash_equals.
// Rechaza tokens ausentes, inválidos o de tipo inesperado (arrays, bool, null).

require_once __DIR__ . '/Sesion.php';

class Csrf
{
    // Token actual de la sesión (lo genera la primera vez que se pide).
    public static function token(): string
    {
        Sesion::iniciar();
        $token = Sesion::obtener('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Sesion::poner('csrf_token', $token);
        }
        return $token;
    }

    // true solo si $token es string y coincide con el de la sesión (hash_equals).
    public static function validar($token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;   // ausente, array u otro tipo inesperado
        }
        Sesion::iniciar();
        $actual = Sesion::obtener('csrf_token');
        return is_string($actual) && $actual !== '' && hash_equals($actual, $token);
    }

    // Input hidden listo para pegar en un formulario (mismo name="csrf_token" histórico).
    public static function campo(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
