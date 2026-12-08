<?php

// validacion/RegistroValidador.php — validación del registro público (Tarea 41).
// Acumula errores por campo reutilizando Validador. Recibe los valores CRUDOS del POST
// (pueden ser arrays u otros tipos: se rechazan, nunca se castean en silencio).
// La unicidad del email se consulta a Usuario; la contraseña nunca se recorta:
// si supera los 72 bytes de bcrypt se rechaza en vez de truncarla en silencio.

require_once __DIR__ . '/Validador.php';

class RegistroValidador
{
    private Usuario $usuarios;

    public function __construct(Usuario $usuarios)
    {
        $this->usuarios = $usuarios;
    }

    // validar($nombre, $email, $password, $confirmacion): array campo => mensaje ([] = válido).
    public function validar($nombre, $email, $password, $confirmacion): array
    {
        $errores = [];

        // Nombre: obligatorio, <= 100 (VARCHAR del esquema).
        if (!Validador::noVacio($nombre)) {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($nombre), 100)) {
            $errores['nombre'] = 'El nombre no puede superar los 100 caracteres.';
        }

        // Email: obligatorio, <= 150 (VARCHAR del esquema), formato válido y único.
        if (!Validador::noVacio($email)) {
            $errores['email'] = 'El email es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($email), 150)) {
            $errores['email'] = 'El email no puede superar los 150 caracteres.';
        } elseif (!Validador::emailValido(trim($email))) {
            $errores['email'] = 'Ingresá un email válido.';
        } elseif ($this->usuarios->existeEmail(trim($email))) {
            $errores['email'] = 'Ya existe una cuenta con este email.';
        }

        // Contraseña: obligatoria (string), mínimo 8 caracteres, máximo 72 BYTES (bcrypt).
        if (!is_string($password) || $password === '') {
            $errores['password'] = 'La contraseña es obligatoria.';
        } elseif (mb_strlen($password, 'UTF-8') < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif (strlen($password) > 72) {
            // strlen cuenta bytes: bcrypt ignora todo lo que pasa de 72 bytes.
            // Se rechaza explícitamente en lugar de recortar en silencio.
            $errores['password'] = 'La contraseña no puede superar los 72 bytes.';
        }

        // Confirmación: debe coincidir exactamente (si la clave no es string, no coincide).
        if (!Validador::confirmacionCoincide(is_string($password) ? $password : '', $confirmacion)) {
            if (!isset($errores['password']) || is_string($password)) {
                $errores['confirmacion'] = 'Las contraseñas no coinciden.';
            }
        }

        return $errores;
    }
}
