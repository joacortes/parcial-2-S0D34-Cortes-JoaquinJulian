<?php

// controladores/ComentarioControlador.php — moderación de comentarios (Tarea 44).
// Guard Auth -> CSRF -> ModeracionComentarioValidador -> modelo Comentario -> vista.

require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../modelos/Comentario.php';
require_once __DIR__ . '/../modelos/Producto.php';
require_once __DIR__ . '/../validacion/ModeracionComentarioValidador.php';
require_once __DIR__ . '/../config/config.php';

class ComentarioControlador
{
    public function atender(): void
    {
        $usuarioActual = Auth::requerirSeccion('comentarios');

        $filtroProducto = Validador::idPositivo($_GET['producto'] ?? null);
        $filtroEstado = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : 'todos';
        $aprobado = null;
        if ($filtroEstado === 'aprobados') $aprobado = 1;
        elseif ($filtroEstado === 'no_aprobados') $aprobado = 0;

        $mensaje = null;
        $tipo = 'exito';
        $filas = [];
        $productos = [];

        try {
            $comentarioModelo = new Comentario();
            $productoModelo = new Producto();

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
                } elseif ($accion === 'cambiar_aprobacion') {
                    $this->cambiarAprobacion($comentarioModelo);
                    return;
                }
            }

            $filas = $comentarioModelo->obtenerTodos($filtroProducto, $aprobado);
            $productos = $productoModelo->obtenerTodos();
        } catch (PDOException | RuntimeException $e) {
            $mensaje = 'Ocurrió un error al acceder a los datos.';
            $tipo = 'error';
            $filas = [];
        }

        $csrfToken = Csrf::token();
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
        require __DIR__ . '/../vistas/admin/comentarios.php';
    }

    private function cambiarAprobacion(Comentario $comentarioModelo): void
    {
        $fProducto = Validador::idPositivo($_POST['filtro_producto'] ?? null);
        $fEstado = (isset($_POST['filtro_estado']) && is_string($_POST['filtro_estado'])) ? $_POST['filtro_estado'] : 'todos';
        $base = (isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '') . '/admin/comentarios.php' . $this->filtroQuery($fProducto, $fEstado);

        $error = (new ModeracionComentarioValidador($comentarioModelo))
            ->validarCambioAprobacion($_POST['id'] ?? null, $_POST['aprobado'] ?? null);
        if ($error !== null) {
            $this->flashRedirect($error, 'error', $base);
        }

        $id = Validador::idPositivo($_POST['id']);
        $aprobadoVal = Validador::booleano01($_POST['aprobado']);
        try {
            if ($comentarioModelo->cambiarAprobacion($id, $aprobadoVal)) {
                $this->flashRedirect($aprobadoVal === 1 ? 'Comentario aprobado correctamente.' : 'Comentario desaprobado correctamente.', 'exito', $base);
            }
            $this->flashRedirect('No se pudo cambiar la aprobación del comentario.', 'error', $base);
        } catch (PDOException | RuntimeException $e) {
            $this->flashRedirect('No se pudo cambiar la aprobación del comentario.', 'error', $base);
        }
    }

    private function filtroQuery(?int $producto, string $estado): string
    {
        $q = [];
        if ($producto !== null) $q[] = 'producto=' . $producto;
        if ($estado !== 'todos') $q[] = 'estado=' . $estado;
        return $q === [] ? '' : '?' . implode('&', $q);
    }

    private function flashRedirect(string $mensaje, string $tipo, string $base): void
    {
        Sesion::flash($mensaje, $tipo);
        header('Location: ' . $base);
        exit;
    }
}
