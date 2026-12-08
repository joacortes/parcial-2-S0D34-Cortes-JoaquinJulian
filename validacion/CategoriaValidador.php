<?php

// validacion/CategoriaValidador.php — validación de categorías/subcategorías (Tarea 44).
// Reutiliza Validador, EXCEPTO el parseo de ids que preserva la semántica histórica
// de esta sección (trim + ctype_digit: '001' y ' 1 ' se aceptaban): cambiarlo
// por FILTER_VALIDATE_INT introduciría regresiones; idLegacy replica la regla
// exacta que ya estaba aprobada y probada por el profesor.

require_once __DIR__ . '/Validador.php';

class CategoriaValidador
{
    private Categoria $categorias;

    public function __construct(Categoria $categorias)
    {
        $this->categorias = $categorias;
    }

    // Id con la semántica histórica de categorías (ver encabezado). null si inválido.
    public static function idLegacy($valor): ?int
    {
        if ($valor === null || is_array($valor) || is_bool($valor)) {
            return null;
        }
        if (is_int($valor)) {
            return $valor > 0 ? $valor : null;
        }
        if (!is_string($valor)) {
            return null;
        }
        $valor = trim($valor);
        if ($valor === '' || !ctype_digit($valor)) {
            return null;
        }
        $n = (int) $valor;
        return $n > 0 ? $n : null;
    }

    // Nombre obligatorio + <=100 + no repetido dentro del mismo padre. null = válido.
    public function validarNombre(string $nombre, ?int $padreId, ?int $idExcluir): ?string
    {
        if ($nombre === '') {
            return 'El nombre es obligatorio.';
        }
        if (!Validador::longitudMaxima($nombre, 100)) {
            return 'El nombre no puede superar los 100 caracteres.';
        }
        if ($this->categorias->existeNombre($nombre, $padreId, $idExcluir)) {
            return 'Ya existe una categoría con ese nombre dentro del mismo padre.';
        }
        return null;
    }

    /*
     * Valida el padre crudo del POST. Devuelve [?int $padreId, ?string $error]:
     * ''/null -> [null, null] (principal); id válido de una PRINCIPAL existente
     * y distinta de la categoría editada -> [padreId, null]; cualquier otra
     * cosa -> [null, 'Categoría padre inválida.'].
     */
    public function validarPadre($padreRaw, ?int $idEditar): array
    {
        if (is_array($padreRaw)) {
            return [null, 'Categoría padre inválida.'];
        }
        if ($padreRaw === '' || $padreRaw === null) {
            return [null, null];
        }
        $padreId = self::idLegacy($padreRaw);
        if ($padreId === null) {
            return [null, 'Categoría padre inválida.'];
        }
        if ($idEditar !== null && $padreId === $idEditar) {
            return [null, 'Categoría padre inválida.'];
        }
        $padre = $this->categorias->obtenerPorId($padreId);
        if ($padre === null || $padre['categoria_padre_id'] !== null) {
            return [null, 'Categoría padre inválida.'];
        }
        return [$padreId, null];
    }
}
