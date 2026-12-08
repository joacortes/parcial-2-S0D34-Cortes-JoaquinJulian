<?php

// controladores/MarcaControlador.php — ABM de marcas (Tarea 44, misma lógica histórica).
// Guard Auth -> CSRF -> MarcaValidador -> modelo Marca -> vista. PRG + flash.

require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../modelos/Marca.php';
require_once __DIR__ . '/../validacion/MarcaValidador.php';
require_once __DIR__ . '/../config/config.php';

class MarcaControlador
{
    private string $base;

    public function __construct()
    {
        $this->base = (isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '') . '/admin/marcas.php';
    }

    public function atender(): void
    {
        $usuarioActual = Auth::requerirSeccion('marcas');

        $nombreForm = '';
        $editarId = null;
        $mensaje = null;
        $tipo = 'exito';
        $filas = [];

        try {
            $marca = new Marca();

            $flash = Sesion::recuperarFlash();
            if ($flash !== null) {
                $mensaje = $flash['mensaje'];
                $tipo = $flash['tipo'];
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $accion = $_POST['accion'] ?? '';
                if (!is_string($accion)) $accion = '';

                if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                    http_response_code(403);
                    $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.';
                    $tipo = 'error';
                } elseif ($accion === 'cambiar_estado') {
                    $this->cambiarEstado($marca);
                    return;
                } elseif ($accion === 'crear' || $accion === 'modificar') {
                    $resultado = $this->guardar($accion, $marca);
                    if ($resultado === 'redirect') {
                        return;
                    }
                    [$mensaje, $tipo, $nombreForm, $editarId] = $resultado;
                }
            }

            $filas = $marca->obtenerTodas();

            if ($editarId === null) {
                $editarRaw = $_GET['editar'] ?? null;
                $editarPresente = array_key_exists('editar', $_GET) && $editarRaw !== '' && !is_array($editarRaw);
                $editarGet = Validador::idPositivo($editarRaw);
                if (is_array($editarRaw)) {
                    $mensaje = 'Identificador de marca inválido.';
                    $tipo = 'error';
                } elseif ($editarPresente) {
                    if ($editarGet === null) {
                        $mensaje = 'Identificador de marca inválido.';
                        $tipo = 'error';
                    } else {
                        $edit = $marca->obtenerPorId($editarGet);
                        if ($edit === null) {
                            $mensaje = 'Marca no encontrada.';
                            $tipo = 'error';
                        } else {
                            $editarId = $editarGet;
                            if (!($_SERVER['REQUEST_METHOD'] === 'POST' && $tipo === 'error')) {
                                $nombreForm = $edit['nombre'];
                            }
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
        require __DIR__ . '/../vistas/admin/marcas.php';
    }

    private function guardar(string $accion, Marca $marca): array|string
    {
        $nombreForm = is_string($_POST['nombre'] ?? null) ? trim($_POST['nombre']) : '';
        $editarId = null;
        if ($accion === 'modificar') {
            $editarId = Validador::idPositivo($_POST['id'] ?? null);
            if ($editarId === null) {
                return ['Identificador de marca inválido.', 'error', $nombreForm, $editarId];
            }
        }

        $error = (new MarcaValidador($marca))->validarNombre($nombreForm, $editarId);
        if ($error !== null) {
            return [$error, 'error', $nombreForm, $editarId];
        }

        try {
            if ($accion === 'crear') {
                if ($marca->crear($nombreForm)) {
                    $this->flashRedirect('Marca creada correctamente.', 'exito');
                }
                return ['No se pudo crear la marca. Revisá los datos (nombre repetido o inválido).', 'error', $nombreForm, $editarId];
            }
            if ($marca->obtenerPorId($editarId) === null) {
                return ['Identificador de marca inválido.', 'error', $nombreForm, $editarId];
            }
            if ($marca->modificar($editarId, $nombreForm)) {
                $this->flashRedirect('Marca modificada correctamente.', 'exito');
            }
            return ['No se pudo modificar la marca. Revisá los datos (nombre repetido o inválido).', 'error', $nombreForm, $editarId];
        } catch (PDOException | RuntimeException $e) {
            return ['No se pudo guardar la marca.', 'error', $nombreForm, $editarId];
        }
    }

    private function cambiarEstado(Marca $marca): void
    {
        $id = Validador::idPositivo($_POST['id'] ?? null);
        $activo = Validador::booleano01($_POST['activo'] ?? null);

        if ($id === null || $marca->obtenerPorId($id) === null) {
            $this->flashRedirect('Identificador de marca inválido.', 'error');
        }
        if ($activo === null) {
            $this->flashRedirect('Estado inválido. Solo se permiten los valores 0 (inactivo) o 1 (activo).', 'error');
        }
        try {
            if ($marca->cambiarEstado($id, $activo)) {
                $this->flashRedirect($activo === 1 ? 'Marca activada correctamente.' : 'Marca inactivada correctamente.', 'exito');
            }
            $this->flashRedirect('No se pudo cambiar el estado de la marca.', 'error');
        } catch (PDOException | RuntimeException $e) {
            $this->flashRedirect('No se pudo cambiar el estado de la marca.', 'error');
        }
    }

    private function flashRedirect(string $mensaje, string $tipo): void
    {
        Sesion::flash($mensaje, $tipo);
        header('Location: ' . $this->base);
        exit;
    }
}
