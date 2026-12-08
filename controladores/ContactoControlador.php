<?php

// controladores/ContactoControlador.php — formulario público de contacto (Tarea 43).
// Flujo: entrada -> controlador -> ContactoValidador -> CorreoServicio (destinatario
// SIEMPRE desde config/correo.php por clave de área) -> vista. Sin tabla de contactos.

require_once __DIR__ . '/../nucleo/Sesion.php';
require_once __DIR__ . '/../nucleo/Csrf.php';
require_once __DIR__ . '/../servicios/CorreoServicio.php';
require_once __DIR__ . '/../validacion/ContactoValidador.php';
require_once __DIR__ . '/../servicios/CatalogoServicio.php';
require_once __DIR__ . '/../config/config.php';

class ContactoControlador
{
    public function atender(): void
    {
        Sesion::iniciar();
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';

        $configCorreo = require __DIR__ . '/../config/correo.php';
        $areas = isset($configCorreo['areas']) && is_array($configCorreo['areas']) ? $configCorreo['areas'] : [];

        $errores = [];
        $mensaje = null;
        $tipo = 'exito';
        $form = ['nombre' => '', 'apellido' => '', 'email' => '', 'telefono' => '', 'area' => '', 'comentario' => ''];

        $flash = Sesion::recuperarFlash();
        if ($flash !== null) {
            $mensaje = $flash['mensaje'];
            $tipo = $flash['tipo'];
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $datos = [
                'nombre'     => $_POST['nombre'] ?? null,
                'apellido'   => $_POST['apellido'] ?? null,
                'email'      => $_POST['email'] ?? null,
                'telefono'   => $_POST['telefono'] ?? null,
                'area'       => $_POST['area'] ?? null,
                'comentario' => $_POST['comentario'] ?? null,
            ];
            foreach ($form as $campo => $valor) {
                $form[$campo] = isset($datos[$campo]) && is_string($datos[$campo]) ? trim($datos[$campo]) : '';
            }

            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.';
                $tipo = 'error';
            } else {
                $errores = (new ContactoValidador())->validar($datos, $areas);
                if ($errores === []) {
                    // Destinatario SOLO desde la configuración, por clave de área.
                    $claveArea = (string) $datos['area'];
                    $destinatario = (string) $areas[$claveArea]['email'];
                    $etiquetaArea = (string) $areas[$claveArea]['etiqueta'];
                    $cuerpo = 'Nueva consulta desde el formulario de contacto de City Farmac' . "\n\n"
                        . 'Nombre: ' . $form['nombre'] . "\n"
                        . 'Apellido: ' . $form['apellido'] . "\n"
                        . 'Email: ' . $form['email'] . "\n"
                        . 'Teléfono: ' . $form['telefono'] . "\n"
                        . 'Área: ' . $etiquetaArea . "\n\n"
                        . 'Comentario:' . "\n" . $form['comentario'] . "\n";
                    $ok = (new CorreoServicio())->enviar(
                        $destinatario,
                        'Consulta de contacto - ' . $etiquetaArea,
                        $cuerpo
                    );
                    if ($ok) {
                        Sesion::flash('¡Gracias! Tu consulta fue enviada correctamente.', 'exito');
                        header('Location: ' . $GLOBALS['base_url'] . '/contacto.php');
                        exit;
                    }
                    // Sin registro en el log no hay éxito que mostrar.
                    $mensaje = 'No se pudo enviar tu consulta en este momento. Intentá nuevamente más tarde.';
                    $tipo = 'error';
                } else {
                    $tipo = 'error';
                }
            }
        }

        $csrfToken = Csrf::token();
        [$menuCategorias, $subcategoriasPorCategoria] = (new CatalogoServicio())->menuCategorias();
        require __DIR__ . '/../vistas/publico/contacto.php';
    }
}
