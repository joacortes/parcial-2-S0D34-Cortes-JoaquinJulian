<?php

// validacion/MarcaValidador.php — validación de marcas (Tarea 44).
// Nombre obligatorio, <= 100, único. Mismos mensajes que la validación histórica.

require_once __DIR__ . '/Validador.php';

class MarcaValidador
{
    private Marca $marcas;

    public function __construct(Marca $marcas)
    {
        $this->marcas = $marcas;
    }

    // null si válido; mensaje de error si no.
    public function validarNombre(string $nombre, ?int $idExcluir): ?string
    {
        if ($nombre === '') {
            return 'El nombre es obligatorio.';
        }
        if (!Validador::longitudMaxima($nombre, 100)) {
            return 'El nombre no puede superar los 100 caracteres.';
        }
        if ($this->marcas->existeNombre($nombre, $idExcluir)) {
            return 'Ya existe una marca con ese nombre.';
        }
        return null;
    }
}
