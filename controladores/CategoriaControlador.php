<?php

// controladores/CategoriaControlador.php — ABM de categorías/subcategorías (Tarea 44).
// Misma lógica histórica, delegando validación a CategoriaValidador.
// OJO: los ids de esta sección conservan la semántica legacy (CategoriaValidador::idLegacy).

require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../modelos/Categoria.php';
require_once __DIR__ . '/../validacion/CategoriaValidador.php';
require_once __DIR__ . '/../config/config.php';

class CategoriaControlador
{
    public function atender(): void
    {
        $usuarioActual = Auth::requerirSeccion('categorias');

        $nombreForm = '';
        $padreForm = null;
        $editarId = null;
        $mensaje = '';
        $tipo = 'exito';
        $filas = [];
        $principales = [];
        $padre = null;
        $padreId = null;

        try {
            $categoria = new Categoria();
            $validador = new CategoriaValidador($categoria);

            $flash = Sesion::recuperarFlash();
            if ($flash !== null) {
                $mensaje = $flash['mensaje'];
                $tipo = $flash['tipo'];
            }

            $padreId = CategoriaValidador::idLegacy($_GET['padre'] ?? null);

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $accion = $_POST['accion'] ?? '';
                if (!is_string($accion)) $accion = '';
                $volverPadre = CategoriaValidador::idLegacy($_POST['padre_actual'] ?? null);
                $base = $this->redirectBase($volverPadre);

                if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                    http_response_code(403);
                    $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.';
                    $tipo = 'error';
                } elseif ($accion === 'cambiar_estado') {
                    $this->cambiarEstado($categoria, $base);
                    return;
                } elseif ($accion === 'crear' || $accion === 'modificar') {
                    $resultado = $this->guardar($accion, $categoria, $validador);
                    if ($resultado === 'redirect') {
                        return;
                    }
                    [$mensaje, $tipo, $nombreForm, $padreForm, $editarId] = $resultado;
                }
            }

            if ($padreId !== null) {
                $padre = $categoria->obtenerPorId($padreId);
                if ($padre === null || $padre['categoria_padre_id'] !== null) {
                    $padreId = null;
                    $padre = null;
                }
            }

            $filas = ($padreId !== null) ? $categoria->obtenerSubcategorias($padreId) : $categoria->obtenerPrincipales();
            $principales = $categoria->obtenerPrincipales();

            if ($editarId === null) {
                $editarGet = CategoriaValidador::idLegacy($_GET['editar'] ?? null);
                if ($editarGet !== null) $editarId = $editarGet;
            }
            if ($editarId !== null) {
                $edit = $categoria->obtenerPorId($editarId);
                if ($edit !== null) {
                    if (!($_SERVER['REQUEST_METHOD'] === 'POST' && $tipo === 'error')) {
                        $nombreForm = $edit['nombre'];
                        $padreForm = $edit['categoria_padre_id'] === null ? null : (int) $edit['categoria_padre_id'];
                    }
                } else {
                    $editarId = null;
                }
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' && $padreForm === null && $padreId !== null && $editarId === null) {
                $padreForm = $padreId;
            }
        } catch (PDOException | RuntimeException $e) {
            $mensaje = 'Ocurrió un error al acceder a los datos.';
            $tipo = 'error';
            $filas = [];
            $principales = [];
            $padre = null;
            $padreId = null;
        }

        $csrfToken = Csrf::token();
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
        require __DIR__ . '/../vistas/admin/categorias.php';
    }

    private function guardar(string $accion, Categoria $categoria, CategoriaValidador $validador): array|string
    {
        $nombreForm = is_string($_POST['nombre'] ?? null) ? trim($_POST['nombre']) : '';

        $editarId = null;
        if ($accion === 'modificar') {
            $editarId = CategoriaValidador::idLegacy($_POST['id'] ?? null);
            if ($editarId === null) {
                return ['Identificador de categoría inválido.', 'error', $nombreForm, null, $editarId];
            }
        }

        [$padreForm, $errorPadre] = $validador->validarPadre($_POST['categoria_padre_id'] ?? '', $editarId);
        if ($errorPadre !== null) {
            return [$errorPadre, 'error', $nombreForm, $padreForm, $editarId];
        }

        $error = $validador->validarNombre($nombreForm, $padreForm, $editarId);
        if ($error !== null) {
            return [$error, 'error', $nombreForm, $padreForm, $editarId];
        }

        try {
            if ($accion === 'crear') {
                if ($categoria->crear($nombreForm, $padreForm)) {
                    $this->flashRedirect('Categoría creada correctamente.', 'exito', $this->redirectBase($padreForm));
                }
                return ['No se pudo crear la categoría. Revisá los datos (nombre repetido o categoría padre inválida).', 'error', $nombreForm, $padreForm, $editarId];
            }
            if ($categoria->obtenerPorId($editarId) === null) {
                return ['Identificador de categoría inválido.', 'error', $nombreForm, $padreForm, $editarId];
            }
            if ($categoria->modificar($editarId, $nombreForm, $padreForm)) {
                $this->flashRedirect('Categoría modificada correctamente.', 'exito', $this->redirectBase($padreForm));
            }
            return ['No se pudo modificar la categoría. Revisá los datos (no repetido, padre válido, sin ciclos ni niveles extra).', 'error', $nombreForm, $padreForm, $editarId];
        } catch (PDOException | RuntimeException $e) {
            return ['No se pudo guardar la categoría.', 'error', $nombreForm, $padreForm, $editarId];
        }
    }

    private function cambiarEstado(Categoria $categoria, string $base): void
    {
        $id = CategoriaValidador::idLegacy($_POST['id'] ?? null);
        $activo = Validador::booleano01($_POST['activo'] ?? null);

        if ($id === null || $categoria->obtenerPorId($id) === null) {
            $this->flashRedirect('Identificador de categoría inválido.', 'error', $base);
        }
        if ($activo === null) {
            $this->flashRedirect('Estado inválido. Solo se permiten los valores 0 (inactivo) o 1 (activo).', 'error', $base);
        }
        try {
            if ($categoria->cambiarEstado($id, $activo)) {
                $this->flashRedirect($activo === 1 ? 'Categoría activada correctamente.' : 'Categoría inactivada correctamente.', 'exito', $base);
            }
            $this->flashRedirect('No se pudo cambiar el estado de la categoría.', 'error', $base);
        } catch (PDOException | RuntimeException $e) {
            $this->flashRedirect('No se pudo cambiar el estado de la categoría.', 'error', $base);
        }
    }

    private function redirectBase(?int $padreId): string
    {
        $url = (isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '') . '/admin/categorias.php';
        if ($padreId !== null && $padreId > 0) {
            $url .= '?padre=' . $padreId;
        }
        return $url;
    }

    private function flashRedirect(string $mensaje, string $tipo, string $base): void
    {
        Sesion::flash($mensaje, $tipo);
        header('Location: ' . $base);
        exit;
    }
}
