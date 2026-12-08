<?php

// validacion/ContactoValidador.php — validación del formulario de contacto (Tarea 43).
// Acumula errores por campo con Validador. Límites documentados: nombre/apellido
// <= 60, email <= 150, teléfono <= 30 caracteres (7 a 15 dígitos, formato libre
// habitual argentino/internacional:+, espacios, guiones y paréntesis), comentario <= 1000.
// El área debe ser una clave existente en config/correo.php (el destinatario jamás
// viene del POST: lo resuelve el servidor desde la configuración).

require_once __DIR__ . '/Validador.php';

class ContactoValidador
{
    public const NOMBRE_MAX = 60;
    public const EMAIL_MAX = 150;
    public const TELEFONO_MAX = 30;
    public const COMENTARIO_MAX = 1000;

    // validar($datos, $areas): campo => mensaje ([] = válido).
    // $datos: nombre, apellido, email, telefono, area, comentario (crudos del POST).
    // $areas: mapa clave => ['etiqueta'=>..., 'email'=>...] de config/correo.php.
    public function validar(array $datos, array $areas): array
    {
        $errores = [];

        $nombre = $datos['nombre'] ?? null;
        if (!Validador::noVacio($nombre)) {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($nombre), self::NOMBRE_MAX)) {
            $errores['nombre'] = 'El nombre no puede superar los ' . self::NOMBRE_MAX . ' caracteres.';
        }

        $apellido = $datos['apellido'] ?? null;
        if (!Validador::noVacio($apellido)) {
            $errores['apellido'] = 'El apellido es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($apellido), self::NOMBRE_MAX)) {
            $errores['apellido'] = 'El apellido no puede superar los ' . self::NOMBRE_MAX . ' caracteres.';
        }

        $email = $datos['email'] ?? null;
        if (!Validador::noVacio($email)) {
            $errores['email'] = 'El email es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($email), self::EMAIL_MAX)) {
            $errores['email'] = 'El email no puede superar los ' . self::EMAIL_MAX . ' caracteres.';
        } elseif (!Validador::emailValido(trim($email))) {
            $errores['email'] = 'Ingresá un email válido.';
        }

        // Teléfono: obligatorio; caracteres habituales y entre 7 y 15 dígitos.
        $telefono = $datos['telefono'] ?? null;
        if (!Validador::noVacio($telefono)) {
            $errores['telefono'] = 'El teléfono es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($telefono), self::TELEFONO_MAX)
            || preg_match('/^\+?[0-9\s\-()]+$/', trim($telefono)) !== 1
            || strlen(preg_replace('/\D/', '', $telefono)) < 7
            || strlen(preg_replace('/\D/', '', $telefono)) > 15) {
            $errores['telefono'] = 'Ingresá un teléfono válido.';
        }

        // Área: debe ser una clave existente (nunca un destinatario del POST).
        $area = $datos['area'] ?? null;
        if (!is_string($area) || !isset($areas[$area])) {
            $errores['area'] = 'Seleccioná un área válida.';
        }

        $comentario = $datos['comentario'] ?? null;
        if (!Validador::noVacio($comentario)) {
            $errores['comentario'] = 'El comentario es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($comentario), self::COMENTARIO_MAX)) {
            $errores['comentario'] = 'El comentario no puede superar los ' . self::COMENTARIO_MAX . ' caracteres.';
        }

        return $errores;
    }
}
