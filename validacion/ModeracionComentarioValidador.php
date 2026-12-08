<?php

// validacion/ModeracionComentarioValidador.php — validación de la moderación (Tarea 44).
// Aprueba/desaprueba un comentario: id estricto existente + estado 0/1 estricto.
// Devuelve el PRIMER mensaje en el mismo orden histórico (id, luego estado), o null.

require_once __DIR__ . '/Validador.php';

class ModeracionComentarioValidador
{
    private Comentario $comentarios;

    public function __construct(Comentario $comentarios)
    {
        $this->comentarios = $comentarios;
    }

    public function validarCambioAprobacion($idRaw, $aprobadoRaw): ?string
    {
        $id = Validador::idPositivo($idRaw);
        if ($id === null || $this->comentarios->obtenerPorId($id) === null) {
            return 'Identificador de comentario inválido.';
        }
        if (Validador::booleano01($aprobadoRaw) === null) {
            return 'Estado inválido. Solo se permiten los valores 0 (no aprobado) o 1 (aprobado).';
        }
        return null;
    }
}
