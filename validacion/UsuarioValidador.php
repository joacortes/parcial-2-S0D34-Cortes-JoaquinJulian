<?php

// validacion/UsuarioValidador.php — validación del ABM de usuarios (Tarea 42).
// Acumula errores por campo reutilizando Validador y los modelos Usuario/Perfil.
// Recibe los valores CRUDOS del POST (arrays y tipos inesperados se rechazan).
// $datos: ['nombre','email','password','confirmacion','perfil_id','activo'].
// $perfilActualId: perfil actual del usuario al modificar (null en el alta):
//   reasignar el MISMO perfil se permite aunque hoy esté inactivo (es lo ya asignado);
//   asignar un perfil inactivo como NUEVA asignación se rechaza.

require_once __DIR__ . '/Validador.php';

class UsuarioValidador
{
    private Usuario $usuarios;
    private Perfil $perfiles;

    public function __construct(Usuario $usuarios, Perfil $perfiles)
    {
        $this->usuarios = $usuarios;
        $this->perfiles = $perfiles;
    }

    // Alta: la contraseña es obligatoria.
    public function validarAlta(array $datos): array
    {
        return $this->validarCampos($datos, true, null, null);
    }

    // Modificación: la contraseña es opcional (vacía = conservar la actual).
    // $idExcluirEmail: id del usuario editado para el chequeo de unicidad.
    public function validarModificacion(array $datos, ?int $idExcluirEmail, ?int $perfilActualId): array
    {
        return $this->validarCampos($datos, false, $idExcluirEmail, $perfilActualId);
    }

    private function validarCampos(array $datos, bool $passwordObligatoria, ?int $idExcluirEmail, ?int $perfilActualId): array
    {
        $errores = [];

        // Nombre: obligatorio, <= 100.
        $nombre = $datos['nombre'] ?? null;
        if (!Validador::noVacio($nombre)) {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($nombre), 100)) {
            $errores['nombre'] = 'El nombre no puede superar los 100 caracteres.';
        }

        // Email: obligatorio, <= 150, válido y único (excluyendo al editado).
        $email = $datos['email'] ?? null;
        if (!Validador::noVacio($email)) {
            $errores['email'] = 'El email es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($email), 150)) {
            $errores['email'] = 'El email no puede superar los 150 caracteres.';
        } elseif (!Validador::emailValido(trim($email))) {
            $errores['email'] = 'Ingresá un email válido.';
        } elseif ($this->usuarios->existeEmail(trim($email), $idExcluirEmail)) {
            $errores['email'] = 'Ya existe un usuario con este email.';
        }

        // Contraseña: obligatoria en alta; opcional en modificación (vacía = no cambia).
        $password = $datos['password'] ?? null;
        $confirmacion = $datos['confirmacion'] ?? null;
        $passwordVacia = $password === null || $password === '';
        if ($passwordObligatoria || !$passwordVacia) {
            $errorPassword = Validador::errorPassword($password);
            if ($errorPassword !== null) {
                $errores['password'] = $errorPassword;
            }
            if (!Validador::confirmacionCoincide(is_string($password) ? $password : '', $confirmacion)) {
                $errores['confirmacion'] = 'Las contraseñas no coinciden.';
            }
        } elseif (!Validador::confirmacionCoincide('', $confirmacion)) {
            // Sin contraseña nueva pero con confirmación cargada: no coinciden.
            $errores['confirmacion'] = 'Las contraseñas no coinciden.';
        }

        // Perfil: vacío = sin perfil (válido); si viene, debe existir y, como
        // NUEVA asignación, estar activo.
        $perfilRaw = $datos['perfil_id'] ?? null;
        if ($perfilRaw !== null && $perfilRaw !== '') {
            $perfilId = Validador::idPositivo($perfilRaw);
            if ($perfilId === null) {
                $errores['perfil_id'] = 'Perfil inválido.';
            } else {
                $perfil = $this->perfiles->obtenerPorId($perfilId);
                if ($perfil === null) {
                    $errores['perfil_id'] = 'Perfil inexistente.';
                } elseif ($perfilId !== $perfilActualId && (int) $perfil['activo'] !== 1) {
                    $errores['perfil_id'] = 'El perfil seleccionado está inactivo.';
                }
            }
        }

        // Estado: debe ser 0 o 1 estricto.
        if (Validador::booleano01($datos['activo'] ?? null) === null) {
            $errores['estado'] = 'Estado inválido.';
        }

        return $errores;
    }
}
