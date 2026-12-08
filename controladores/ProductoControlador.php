<?php

// controladores/ProductoControlador.php — ABM de productos (Tarea 44).
// Misma lógica histórica que admin/productos.php, ahora en capas:
// guard Auth -> CSRF -> ProductoValidador + ImagenServicio (validar sin mover)
// -> solo si no hay errores: ImagenServicio almacena y el modelo persiste.

require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../modelos/Producto.php';
require_once __DIR__ . '/../modelos/Categoria.php';
require_once __DIR__ . '/../modelos/Marca.php';
require_once __DIR__ . '/../servicios/ImagenServicio.php';
require_once __DIR__ . '/../validacion/ProductoValidador.php';
require_once __DIR__ . '/../config/config.php';

class ProductoControlador
{
    public function atender(): void
    {
        $usuarioActual = Auth::requerirSeccion('productos');

        $filtroCategoria = Validador::idPositivo($_GET['categoria'] ?? null);
        $filtroSubcategoria = Validador::idPositivo($_GET['subcategoria'] ?? null);

        $editarId = null;
        $nombreForm = '';
        $descripcionForm = '';
        $modeloForm = '';
        $precioForm = '';
        $categoriaForm = null;
        $subcategoriaForm = null;
        $marcaForm = null;
        $imagenForm = '';
        $destacadoForm = 0;
        $activoForm = 1;

        $mensaje = null;
        $tipo = 'exito';
        $errores = [];

        $filas = [];
        $categorias = [];
        $marcas = [];
        $subcategoriasFiltro = [];

        try {
            $producto = new Producto();
            $categoria = new Categoria();
            $marca = new Marca();

            $categorias = $categoria->obtenerTodas();
            $marcas = $marca->obtenerTodas();

            $flash = Sesion::recuperarFlash();
            if ($flash !== null) {
                $mensaje = $flash['mensaje'];
                $tipo = $flash['tipo'];
            }

            if ($filtroCategoria !== null) {
                $subcategoriasFiltro = $categoria->obtenerSubcategorias($filtroCategoria);
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $accion = $_POST['accion'] ?? '';
                if (!is_string($accion)) $accion = '';

                $fCategoria = Validador::idPositivo($_POST['filtro_categoria'] ?? null);
                $fSubcategoria = Validador::idPositivo($_POST['filtro_subcategoria'] ?? null);
                $base = (isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '') . '/admin/productos.php' . $this->filtroQuery($fCategoria, $fSubcategoria);

                if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                    http_response_code(403);
                    $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.';
                    $tipo = 'error';
                } elseif ($accion === 'cambiar_estado') {
                    $this->cambiarEstado($producto, $base);
                    return;
                } elseif ($accion === 'crear' || $accion === 'modificar') {
                    $resultado = $this->guardar($accion, $producto, $categoria, $marca, $base);
                    if ($resultado === 'redirect') {
                        return;
                    }
                    [$errores, $mensaje, $tipo, $editarId, $nombreForm, $descripcionForm, $modeloForm, $precioForm, $categoriaForm, $subcategoriaForm, $marcaForm, $imagenForm, $destacadoForm] = $resultado;
                }
            }

            $filas = $producto->obtenerTodos($filtroCategoria, $filtroSubcategoria);

            if ($editarId === null) {
                $editarRaw = $_GET['editar'] ?? null;
                $editarGet = Validador::idPositivo($editarRaw);
                if (is_array($editarRaw)) {
                    $mensaje = 'Identificador de producto inválido.';
                    $tipo = 'error';
                } elseif (array_key_exists('editar', $_GET) && $editarRaw !== '') {
                    if ($editarGet === null) {
                        $mensaje = 'Identificador de producto inválido.';
                        $tipo = 'error';
                    } else {
                        $edit = $producto->obtenerPorId($editarGet);
                        if ($edit === null) {
                            $mensaje = 'Producto no encontrado.';
                            $tipo = 'error';
                        } elseif (!($_SERVER['REQUEST_METHOD'] === 'POST' && $tipo === 'error')) {
                            $editarId = $editarGet;
                            $nombreForm = $edit['nombre'];
                            $descripcionForm = $edit['descripcion'];
                            $modeloForm = $edit['modelo'] ?? '';
                            $precioForm = (string) $edit['precio'];
                            $imagenForm = $edit['imagen'];
                            $destacadoForm = ((int) $edit['destacado'] === 1) ? 1 : 0;
                            $activoForm = ((int) $edit['activo'] === 1) ? 1 : 0;
                            $catId = (int) $edit['categoria_id'];
                            $catInfo = $categoria->obtenerPorId($catId);
                            if ($catInfo !== null && $catInfo['categoria_padre_id'] !== null) {
                                $categoriaForm = (int) $catInfo['categoria_padre_id'];
                                $subcategoriaForm = $catId;
                            } else {
                                $categoriaForm = $catId;
                                $subcategoriaForm = null;
                            }
                            $marcaForm = (int) $edit['marca_id'];
                        }
                    }
                }
            }
        } catch (PDOException | RuntimeException $e) {
            $mensaje = 'Ocurrió un error al acceder a los datos.';
            $tipo = 'error';
            $filas = [];
        }

        $csrfToken = Csrf::token();
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
        require __DIR__ . '/../vistas/admin/productos.php';
    }

    private function guardar(string $accion, Producto $producto, Categoria $categoria, Marca $marca, string $base): array|string
    {
        $esAlta = $accion === 'crear';
        $nombreForm = self::leerTexto($_POST['nombre'] ?? null);
        $descripcionForm = self::leerTexto($_POST['descripcion'] ?? null);
        $modeloForm = self::leerTexto($_POST['modelo'] ?? null);
        $precioForm = isset($_POST['precio']) && !is_array($_POST['precio']) ? (string) $_POST['precio'] : '';
        $marcaForm = Validador::idPositivo($_POST['marca_id'] ?? null);
        $categoriaForm = Validador::idPositivo($_POST['categoria_id'] ?? null);
        $subcategoriaForm = Validador::idPositivo($_POST['subcategoria_id'] ?? null);
        $destacadoForm = (isset($_POST['destacado']) && (string) $_POST['destacado'] === '1') ? 1 : 0;
        $imagenForm = '';   // en el alta no hay imagen previa; en modificar se completa abajo

        $errores = [];
        $editarId = null;
        if (!$esAlta) {
            $editarId = Validador::idPositivo($_POST['id'] ?? null);
            if ($editarId === null) $errores['id'] = 'Identificador de producto inválido.';
        }

        $imagenActual = null;
        if (!$esAlta && $editarId !== null) {
            $actual = $producto->obtenerPorId($editarId);
            $imagenActual = $actual !== null ? $actual['imagen'] : null;
            $imagenForm = $imagenActual ?? $imagenForm;
        }

        // Validación completa: TODOS los errores juntos, imagen incluida SIN moverla.
        $errores = array_merge($errores, (new ProductoValidador($categoria, $marca))->validar([
            'nombre'            => $nombreForm,
            'descripcion'       => $descripcionForm,
            'modelo'            => $modeloForm,
            'precio'            => $precioForm,
            'categoria_id'      => $categoriaForm,
            'subcategoria_id'   => $subcategoriaForm,
            'marca_id'          => $marcaForm,
            'destacado'         => $destacadoForm,
        ]));

        $directorioImg = __DIR__ . '/../assets/img';
        $archivo = $_FILES['imagen'] ?? null;
        $subioArchivo = is_array($archivo) && (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        $imagenTmpValidado = null;
        $imagenExtension = null;
        if ($subioArchivo) {
            [$okImg, $errorImg, $extImg, $tmpImg] = ImagenServicio::validarImagen($archivo);
            if (!$okImg) {
                $errores['imagen'] = $errorImg . ' Volvé a seleccionar el archivo.';
            } else {
                $imagenTmpValidado = $tmpImg;
                $imagenExtension = $extImg;
            }
        } elseif ($esAlta) {
            $errores['imagen'] = 'La imagen es obligatoria. Seleccioná un archivo JPEG, PNG o WebP. Volvé a seleccionar el archivo.';
        }
        if ($errores !== [] && $subioArchivo && !isset($errores['imagen'])) {
            $errores['imagen'] = 'La imagen seleccionada no se guardó porque el formulario tiene errores. Volvé a seleccionarla.';
        }

        $estado = static fn(array $err, ?string $msg, string $tp): array => [$err, $msg, $tp, $editarId, $nombreForm, $descripcionForm, $modeloForm, $precioForm, $categoriaForm, $subcategoriaForm, $marcaForm, $imagenForm, $destacadoForm];

        if ($errores !== []) {
            return $estado($errores, null, 'error');
        }

        // Recién acá se mueve la imagen validada (nada huérfano si la BD falla luego).
        $imagenNombre = null;
        $imagenNuevaCreada = null;
        if ($subioArchivo) {
            [$okGuardar, $nombreImg, $errorGuardar, $creadoImg] = ImagenServicio::guardarImagenValidada($imagenTmpValidado, $directorioImg, $imagenExtension);
            if (!$okGuardar) {
                $errores['imagen'] = $errorGuardar . ' Volvé a seleccionar el archivo.';
                return $estado($errores, null, 'error');
            }
            $imagenNombre = $nombreImg;
            $imagenNuevaCreada = $creadoImg;
            $imagenForm = $nombreImg;
        } else {
            $imagenNombre = $imagenActual;
        }

        $categoriaEfectiva = $subcategoriaForm ?? $categoriaForm;
        try {
            if ($esAlta) {
                $ok = $producto->crear($nombreForm, $descripcionForm, $precioForm, $categoriaEfectiva, $marcaForm, $imagenNombre, $modeloForm === '' ? null : $modeloForm, $destacadoForm);
                if ($ok) {
                    $this->flashRedirect('Producto creado correctamente.', 'exito', $base);
                }
                if ($imagenNuevaCreada !== null) @unlink($imagenNuevaCreada);
                return $estado([], 'No se pudo crear el producto. Revisá los datos.', 'error');
            }
            if ($producto->obtenerPorId($editarId) === null) {
                if ($imagenNuevaCreada !== null) @unlink($imagenNuevaCreada);
                return $estado([], 'Identificador de producto inválido.', 'error');
            }
            $ok = $producto->modificar($editarId, $nombreForm, $descripcionForm, $precioForm, $categoriaEfectiva, $marcaForm, $imagenNombre, $modeloForm === '' ? null : $modeloForm, $destacadoForm);
            if ($ok) {
                $this->flashRedirect('Producto modificado correctamente.', 'exito', $base);
            }
            if ($imagenNuevaCreada !== null) @unlink($imagenNuevaCreada);
            return $estado([], 'No se pudo modificar el producto. Revisá los datos.', 'error');
        } catch (PDOException | RuntimeException $e) {
            if ($imagenNuevaCreada !== null) @unlink($imagenNuevaCreada);
            return $estado([], 'No se pudo guardar el producto.', 'error');
        }
    }

    private function cambiarEstado(Producto $producto, string $base): void
    {
        $id = Validador::idPositivo($_POST['id'] ?? null);
        $activo = Validador::booleano01($_POST['activo'] ?? null);

        if ($id === null || $producto->obtenerPorId($id) === null) {
            $this->flashRedirect('Identificador de producto inválido.', 'error', $base);
        }
        if ($activo === null) {
            $this->flashRedirect('Estado inválido. Solo se permiten los valores 0 (inactivo) o 1 (activo).', 'error', $base);
        }
        try {
            if ($producto->cambiarEstado($id, $activo)) {
                $this->flashRedirect($activo === 1 ? 'Producto activado correctamente.' : 'Producto inactivado correctamente.', 'exito', $base);
            }
            $this->flashRedirect('No se pudo cambiar el estado del producto.', 'error', $base);
        } catch (PDOException | RuntimeException $e) {
            $this->flashRedirect('No se pudo cambiar el estado del producto.', 'error', $base);
        }
    }

    private static function leerTexto($valor): string
    {
        return is_string($valor) ? $valor : '';
    }

    private function filtroQuery(?int $categoria, ?int $subcategoria): string
    {
        $q = [];
        if ($categoria !== null) $q[] = 'categoria=' . $categoria;
        if ($subcategoria !== null) $q[] = 'subcategoria=' . $subcategoria;
        return $q === [] ? '' : '?' . implode('&', $q);
    }

    private function flashRedirect(string $mensaje, string $tipo, string $base): void
    {
        Sesion::flash($mensaje, $tipo);
        header('Location: ' . $base);
        exit;
    }
}
