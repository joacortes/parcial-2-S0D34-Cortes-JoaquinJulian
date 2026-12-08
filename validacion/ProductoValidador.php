<?php

// validacion/ProductoValidador.php — validación centralizada del alta/modificación de productos.
// PHP puro. Acumula TODOS los errores en un array campo => mensaje (corrección Instancia 3,
// pedida en la devolución del parcial 2: listar todos juntos para corregir de una sola vez).
// Cada campo se valida de forma independiente; los chequeos dependientes (subcategoría
// perteneciente a la principal) solo corren si los datos relacionados ya son válidos.
// No hace SQL propio: pide existencia/pertenencia a Categoria y Marca (modelos).
// No persiste nada: Producto conserva su validación defensiva (datosValidos) como segunda capa.

class ProductoValidador
{
    private Categoria $categoria;
    private Marca $marca;

    public function __construct(Categoria $categoria, Marca $marca)
    {
        $this->categoria = $categoria;
        $this->marca = $marca;
    }

    /*
     * validar(array $datos): array campo => mensaje de error ([] = válido).
     * Claves esperadas (ya leídas del POST por el controlador):
     *   nombre, descripcion, modelo (strings), precio (string),
     *   categoria_id, subcategoria_id, marca_id (int|null), destacado (0|1).
     */
    public function validar(array $datos): array
    {
        $errores = [];

        // ---- nombre: obligatorio, máx. 150 (misma regla que el modelo) ----
        $nombre = $datos['nombre'] ?? '';
        if (!is_string($nombre) || trim($nombre) === '') {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (mb_strlen(trim($nombre), 'UTF-8') > 150) {
            $errores['nombre'] = 'El nombre no puede superar los 150 caracteres.';
        }

        // ---- descripción: obligatoria (no vacía ni solo espacios) ----
        $descripcion = $datos['descripcion'] ?? '';
        if (!is_string($descripcion) || trim($descripcion) === '') {
            $errores['descripcion'] = 'La descripción es obligatoria (no puede estar vacía ni contener solo espacios).';
        }

        // ---- modelo: opcional; si viene, máx. 100 ----
        $modelo = $datos['modelo'] ?? '';
        if (is_string($modelo) && $modelo !== '' && mb_strlen(trim($modelo), 'UTF-8') > 100) {
            $errores['modelo'] = 'El modelo no puede superar los 100 caracteres.';
        }

        // ---- precio: numérico > 0, máx. DECIMAL(10,2), hasta 2 decimales, sin notación científica ----
        if (!$this->precioValido($datos['precio'] ?? null)) {
            $errores['precio'] = 'Precio inválido. Debe ser numérico, mayor que 0, máximo 99999999.99, con hasta 2 decimales y sin notación científica.';
        }

        // ---- marca existente (independiente) ----
        $marcaId = $datos['marca_id'] ?? null;
        if ($marcaId === null || $this->marca->obtenerPorId($marcaId) === null) {
            $errores['marca_id'] = 'Marca inexistente.';
        }

        // ---- categoría existente (independiente) ----
        $categoriaId = $datos['categoria_id'] ?? null;
        $categoriaValida = $categoriaId !== null && $this->categoria->obtenerPorId($categoriaId) !== null;
        if (!$categoriaValida) {
            $errores['categoria_id'] = 'Categoría inexistente.';
        }

        // ---- subcategoría: chequeo DEPENDIENTE. Solo si la principal es válida
        //      (si la principal no existe, el error ya quedó en categoria_id y
        //      no tiene sentido exigir pertenencia contra algo inválido). ----
        $subcategoriaId = $datos['subcategoria_id'] ?? null;
        if ($subcategoriaId !== null && $categoriaValida && !$this->subPertenece($subcategoriaId, $categoriaId)) {
            $errores['subcategoria_id'] = 'Subcategoría inexistente o no pertenece a la categoría seleccionada.';
        }

        // ---- destacado: estricto 0/1 ----
        $destacado = $datos['destacado'] ?? 0;
        if (!($destacado === 0 || $destacado === 1)) {
            $errores['destacado'] = 'Destacado inválido.';
        }

        return $errores;
    }

    // ¿la subcategoría $sub existe y su categoria_padre_id es $padre?
    private function subPertenece(int $sub, int $padre): bool
    {
        $c = $this->categoria->obtenerPorId($sub);
        return $c !== null && $c['categoria_padre_id'] !== null && (int) $c['categoria_padre_id'] === $padre;
    }

    // Misma regla de precio que Producto (capa defensiva en el modelo).
    // Rechaza bool/array/no numérico/notación científica; > 0; <= 99999999.99; máx. 2 decimales.
    private function precioValido($precio): bool
    {
        if (is_bool($precio) || is_array($precio) || $precio === null) return false;
        if (!is_numeric($precio)) return false;
        if (preg_match('/[eE]/', (string) $precio)) return false;
        $n = filter_var($precio, FILTER_VALIDATE_FLOAT);
        if ($n === false || !is_finite($n)) return false;
        if ($n <= 0 || $n > 99999999.99) return false;
        if (abs($n - round($n, 2)) > 0.0000001) return false;
        return true;
    }
}
