<?php

// servicios/CatalogoServicio.php — reglas de negocio del catálogo público (Tarea 44).
// Centraliza la INTERPRETACIÓN de filtros/órdenes y la preparación de datos del
// home y del catálogo. El SQL sigue exclusivamente en los modelos (Producto,
// Categoria, Marca) y la regla de visibilidad no se duplica: se reutiliza
// Producto::VISIBLE_WHERE a través de sus métodos públicos.

require_once __DIR__ . '/../modelos/Producto.php';
require_once __DIR__ . '/../modelos/Categoria.php';
require_once __DIR__ . '/../modelos/Marca.php';
require_once __DIR__ . '/../validacion/Validador.php';

class CatalogoServicio
{
    public const ORDENES = ['destacados', 'ranking', 'az', 'za'];

    /*
     * Interpreta los parámetros GET del catálogo con las mismas reglas históricas:
     * ids estrictos; un filtro inválido NO amplía el listado (filtrosValidos=false
     * y el controlador muestra el estado vacío); orden por whitelist con
     * 'destacados' por defecto. Devuelve el estado listo para la vista.
     */
    public function interpretarFiltros(array $get): array
    {
        $categoria = Validador::idPositivo($get['categoria'] ?? null);
        $subcategoria = Validador::idPositivo($get['subcategoria'] ?? null);
        $marca = Validador::idPositivo($get['marca'] ?? null);

        $filtrosValidos = !$this->filtroInvalido($get, 'categoria')
            && !$this->filtroInvalido($get, 'subcategoria')
            && !$this->filtroInvalido($get, 'marca');

        $orden = isset($get['orden']) && is_string($get['orden']) && in_array($get['orden'], self::ORDENES, true)
            ? $get['orden']
            : 'destacados';

        return [
            'categoria'      => $categoria,
            'subcategoria'   => $subcategoria,
            'marca'          => $marca,
            'orden'          => $orden,
            'filtrosValidos' => $filtrosValidos,
        ];
    }

    private function filtroInvalido(array $get, string $nombre): bool
    {
        if (!array_key_exists($nombre, $get)) return false;
        $valor = $get[$nombre];
        if ($valor === null || $valor === '') return false;
        return Validador::idPositivo($valor) === null;
    }

    // Datos del home: hasta 6 visibles al azar entre destacados/mejor ranqueados.
    public function obtenerParaInicio(): array
    {
        return (new Producto())->obtenerParaInicio();
    }

    // Datos del catálogo según filtros ya interpretados (sin resultados si son inválidos).
    public function obtenerCatalogo(array $filtros): array
    {
        $categoriaModelo = new Categoria();
        $productos = [];
        if ($filtros['filtrosValidos']) {
            $productos = (new Producto())->obtenerVisibles(
                $filtros['categoria'],
                $filtros['subcategoria'],
                $filtros['marca'],
                $filtros['orden']
            );
        }
        $categorias = $categoriaModelo->obtenerPrincipalesActivas();
        $subcategorias = $filtros['categoria'] !== null
            ? $categoriaModelo->obtenerSubcategoriasActivas($filtros['categoria'])
            : [];
        $marcas = (new Marca())->obtenerActivas();
        return [
            'productos'     => $productos,
            'categorias'    => $categorias,
            'subcategorias' => $subcategorias,
            'marcas'        => $marcas,
        ];
    }

    /*
     * Datos del menú público dinámico: [principales activas, subs por categoría].
     * Ante un fallo de BD devuelve menú vacío (el header se renderiza igual),
     * con el mismo comportamiento que tenía inc/header.php al consultar directo.
     */
    public function menuCategorias(): array
    {
        try {
            $categoriaModelo = new Categoria();
            $principales = $categoriaModelo->obtenerPrincipalesActivas();
            $porCategoria = [];
            foreach ($principales as $cat) {
                $porCategoria[(int) $cat['id']] = $categoriaModelo->obtenerSubcategoriasActivas((int) $cat['id']);
            }
            return [$principales, $porCategoria];
        } catch (PDOException | RuntimeException $e) {
            return [[], []];
        }
    }
}
