<?php

// controladores/DetalleControlador.php — detalle público + comentario (Tarea 43).
// Flujo: Entrypoint -> este controlador -> ComentarioValidador/ComentarioServicio
// (regla diaria) -> modelos Producto/Comentario -> CorreoServicio -> vista.
// Sin SQL acá. La regla de visibilidad es Producto::VISIBLE_WHERE (sin modificar):
// producto inexistente o no visible -> 404 antes de cualquier formulario o POST.

require_once __DIR__ . '/../nucleo/Sesion.php';
require_once __DIR__ . '/../nucleo/Csrf.php';
require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../modelos/Producto.php';
require_once __DIR__ . '/../modelos/Comentario.php';
require_once __DIR__ . '/../servicios/ComentarioServicio.php';
require_once __DIR__ . '/../servicios/CorreoServicio.php';
require_once __DIR__ . '/../validacion/ComentarioValidador.php';
require_once __DIR__ . '/../servicios/CatalogoServicio.php';
require_once __DIR__ . '/../config/config.php';

class DetalleControlador
{
    public function atender(): void
    {
        Sesion::iniciar();
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';

        // Id estricto: ausente/inválido -> 404 ANTES de instanciar modelos o tocar la BD.
        $id = Validador::idPositivo($_GET['id'] ?? null);
        if ($id === null) {
            http_response_code(404);
            require __DIR__ . '/../404.php';
            exit;
        }

        $producto = null;
        $comentarios = [];
        $errorBD = false;
        $errorComentarios = false;
        $errores = [];
        $mensaje = null;
        $tipo = 'exito';
        $emailForm = '';
        $comentarioForm = '';
        $rankingForm = '';

        $flash = Sesion::recuperarFlash();
        if ($flash !== null) {
            $mensaje = $flash['mensaje'];
            $tipo = $flash['tipo'];
        }

        try {
            $productoModelo = new Producto();
            $producto = $productoModelo->obtenerVisiblePorId($id); // null = inexistente o NO visible
        } catch (PDOException | RuntimeException $e) {
            $errorBD = true;   // error de BD: HTTP 500, NO 404, sin info técnica
        }

        if ($errorBD) {
            http_response_code(500);
        } elseif ($producto === null) {
            http_response_code(404);
            require __DIR__ . '/../404.php';
            exit;
        } else {
            try {
                $comentarios = (new Comentario())->obtenerAprobadosPorProducto((int) $producto['id']);
            } catch (PDOException | RuntimeException $e) {
                $errorComentarios = true;   // distinto de "no hay comentarios"
            }
            if ($errorComentarios) {
                http_response_code(500);
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $this->procesarComentario($producto, $emailForm, $comentarioForm, $rankingForm, $errores, $mensaje, $tipo);
                // procesarComentario redirige (PRG) si guardó; si no, deja estado para renderizar.
            }
        }

        $csrfToken = Csrf::token();
        [$menuCategorias, $subcategoriasPorCategoria] = (new CatalogoServicio())->menuCategorias();
        require __DIR__ . '/../vistas/publico/producto.php';
    }

    // POST del comentario público. Por referencia deja el estado para la vista si no redirige.
    private function procesarComentario(array $producto, string &$emailForm, string &$comentarioForm, string &$rankingForm, array &$errores, ?string &$mensaje, string &$tipo): void
    {
        $email = $_POST['email'] ?? null;
        $comentario = $_POST['comentario'] ?? null;
        $ranking = $_POST['ranking'] ?? null;
        $emailForm = is_string($email) ? trim($email) : '';
        $comentarioForm = is_string($comentario) ? trim($comentario) : '';
        $rankingForm = is_scalar($ranking) ? (string) $ranking : '';

        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.';
            $tipo = 'error';
            return;
        }

        // Jamás se aceptan del POST: aprobado, ip, fecha u otros datos internos.
        $validador = new ComentarioValidador(new Producto());
        $errores = $validador->validar($producto['id'], $email, $comentario, $ranking);
        if ($errores !== []) {
            $tipo = 'error';
            return;
        }

        try {
            $resultado = (new ComentarioServicio())->registrarPendiente(
                $producto['id'],
                $emailForm,
                $comentarioForm,
                Validador::enteroEnRango($ranking, 1, 5),
                $_SERVER['REMOTE_ADDR'] ?? ''
            );
        } catch (PDOException | RuntimeException $e) {
            Auth::responder500();
        } catch (Throwable $e) {
            Auth::responder500();
        }

        if ($resultado === ComentarioServicio::LIMITE_DIARIO) {
            $errores = ['limite' => 'Ya registraste un comentario hoy desde esta conexión. Podés volver a comentar mañana.'];
            $tipo = 'error';
            return;
        }

        // Guardado pendiente (no duplicar ni borrar si el correo falla).
        $correo = new CorreoServicio();
        $cuerpo = '¡Gracias por tu comentario en City Farmac!' . "\n\n"
            . 'Recibimos tu comentario sobre "' . $producto['nombre'] . '".' . "\n"
            . 'Todavía no fue publicado: será revisado por un moderador en las próximas horas.' . "\n\n"
            . 'El equipo de City Farmac';
        $correoOk = $correo->enviar($emailForm, 'City Farmac: recibimos tu comentario', $cuerpo);

        if ($correoOk) {
            Sesion::flash('¡Gracias! Tu comentario fue recibido y será revisado por un moderador antes de publicarse.', 'exito');
        } else {
            Sesion::flash('Tu comentario quedó registrado y será revisado, pero no pudimos enviar el correo de aviso.', 'error');
        }
        header('Location: ' . $GLOBALS['base_url'] . '/producto.php?id=' . (int) $producto['id']);
        exit;
    }
}
