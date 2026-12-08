<?php

// validacion/LoginValidador.php — validación de presencia del login (Tarea 41).
// Solo chequea que haya email y contraseña cargados (tipos incluidos): la decisión
// de credenciales vive en Auth y el mensaje ante cualquier falla es siempre el mismo
// genérico, para no revelar si el email existe o si la cuenta está inactiva/sin perfil.

require_once __DIR__ . '/Validador.php';

class LoginValidador
{
    // validar($email, $password): array campo => mensaje ([] = hay datos para intentar).
    public function validar($email, $password): array
    {
        $errores = [];
        if (!Validador::noVacio($email)) {
            $errores['email'] = 'Ingresá tu email.';
        }
        if (!is_string($password) || $password === '') {
            $errores['password'] = 'Ingresá tu contraseña.';
        }
        return $errores;
    }
}
