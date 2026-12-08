<?php

// validacion/PerfilValidador.php — validación del ABM de perfiles (Tarea 42).
// Acumula errores por campo reutilizando Validador y los modelos Perfil/Seccion.
// $datos: ['nombre','activo','secciones'] con valores CRUDOS del POST:
//   'secciones' debe ser array de ids (ausente = sin secciones, válido) o null.

require_once __DIR__ . '/Validador.php';

class PerfilValidador
{
    private Perfil $perfiles;
    private Seccion $secciones;

    public function __construct(Perfil $perfiles, Seccion $secciones)
    {
        $this->perfiles = $perfiles;
        $this->secciones = $secciones;
    }

    // validar($datos, $idExcluirNombre = null): array campo => mensaje ([] = válido).
    public function validar(array $datos, ?int $idExcluirNombre = null): array
    {
        $errores = [];

        // Nombre: obligatorio, <= 100, único (excluyendo al editado).
        $nombre = $datos['nombre'] ?? null;
        if (!Validador::noVacio($nombre)) {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($nombre), 100)) {
            $errores['nombre'] = 'El nombre no puede superar los 100 caracteres.';
        } elseif ($this->perfiles->existeNombre(trim($nombre), $idExcluirNombre)) {
            $errores['nombre'] = 'Ya existe un perfil con ese nombre.';
        }

        // Estado: 0 o 1 estricto.
        if (Validador::booleano01($datos['activo'] ?? null) === null) {
            $errores['estado'] = 'Estado inválido.';
        }

        // Secciones: ausente/null = ninguna (válido). Si viene, debe ser array
        // de ids existentes y sin duplicados; cualquier otra cosa se rechaza.
        $raw = $datos['secciones'] ?? null;
        if ($raw !== null) {
            if (!is_array($raw)) {
                $errores['secciones'] = 'Secciones inválidas.';
            } else {
                $vistos = [];
                foreach ($raw as $item) {
                    $id = Validador::idPositivo($item);
                    if ($id === null) {
                        $errores['secciones'] = 'Secciones inválidas.';
                        break;
                    }
                    if (isset($vistos[$id])) {
                        $errores['secciones'] = 'Hay secciones repetidas.';
                        break;
                    }
                    $vistos[$id] = true;
                    if ($this->secciones->obtenerPorId($id) === null) {
                        $errores['secciones'] = 'Una de las secciones seleccionadas no existe.';
                        break;
                    }
                }
            }
        }

        return $errores;
    }

    // Ids de sección normalizados (sin duplicados) para persistir tras validar.
    // Devuelve null si la estructura no es un array de ids válidos.
    public static function idsNormalizados($raw): ?array
    {
        if ($raw === null) return [];
        if (!is_array($raw)) return null;
        $ids = [];
        foreach ($raw as $item) {
            $id = Validador::idPositivo($item);
            if ($id === null) return null;
            $ids[$id] = $id;
        }
        return array_values($ids);
    }
}
