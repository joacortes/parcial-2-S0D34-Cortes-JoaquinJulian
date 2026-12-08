<?php

// validacion/ComentarioValidador.php — validación del comentario público (Tarea 43).
// Acumula errores por campo con Validador. El producto debe existir y ser VISIBLE
// (misma regla Producto::VISIBLE_WHERE vía Producto::obtenerVisiblePorId, sin tocarla).
// El largo máximo del comentario es 1000 caracteres (documentado en la constante).

require_once __DIR__ . '/Validador.php';

class ComentarioValidador
{
    public const COMENTARIO_MAX = 1000;

    private Producto $productos;

    public function __construct(Producto $productos)
    {
        $this->productos = $productos;
    }

    // validar($productoId, $email, $comentario, $ranking): campo => mensaje ([] = válido).
    public function validar($productoId, $email, $comentario, $ranking): array
    {
        $errores = [];

        // Producto: id válido y visible públicamente (inactivo/invisible = no comentable).
        $id = Validador::idPositivo($productoId);
        if ($id === null || $this->productos->obtenerVisiblePorId($id) === null) {
            $errores['producto'] = 'El producto no existe o no está disponible.';
        }

        // Email: obligatorio, válido, <= 150.
        if (!Validador::noVacio($email)) {
            $errores['email'] = 'El email es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($email), 150)) {
            $errores['email'] = 'El email no puede superar los 150 caracteres.';
        } elseif (!Validador::emailValido(trim($email))) {
            $errores['email'] = 'Ingresá un email válido.';
        }

        // Comentario: obligatorio, <= 1000 caracteres.
        if (!Validador::noVacio($comentario)) {
            $errores['comentario'] = 'El comentario es obligatorio.';
        } elseif (!Validador::longitudMaxima(trim($comentario), self::COMENTARIO_MAX)) {
            $errores['comentario'] = 'El comentario no puede superar los ' . self::COMENTARIO_MAX . ' caracteres.';
        }

        // Valoración: entero estricto entre 1 y 5 (rechaza 0, 6, decimales, texto, arrays).
        if (Validador::enteroEnRango($ranking, 1, 5) === null) {
            $errores['ranking'] = 'Ingresá una valoración entre 1 y 5.';
        }

        return $errores;
    }
}
