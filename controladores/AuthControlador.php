<?php

// controladores/AuthControlador.php — login, registro y logout (Tarea 41).
// Flujo por capas: entrypoint fino (admin/login.php | registro.php | logout.php)
//   -> este controlador (lee POST, CSRF, valida, decide redirects)
//   -> validadores (validacion/) + Auth (nucleo/) + modelos (modelos/)
//   -> vistas (vistas/admin/*, solo presentación).
// Sin SQL y sin password_verify directos: todo pasa por Auth y los modelos.

require_once __DIR__ . '/../nucleo/Sesion.php';
require_once __DIR__ . '/../nucleo/Csrf.php';
require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../modelos/Usuario.php';
require_once __DIR__ . '/../validacion/LoginValidador.php';
require_once __DIR__ . '/../validacion/RegistroValidador.php';
require_once __DIR__ . '/../config/config.php';

class AuthControlador
{
    private string $base;

    public function __construct()
    {
        $this->base = isset($GLOBALS['base_url']) && is_string($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
    }

    // ---- LOGIN ----
    public function atenderLogin(): void
    {
        if (Auth::estaAutenticado()) {
            $this->redirigirPanel();
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarLogin();
            return;
        }
        $this->renderLogin([], null, 'exito', '');
    }

    private function procesarLogin(): void
    {
        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;
        $emailForm = is_string($email) ? trim($email) : '';

        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->renderLogin([], 'Solicitud no válida (verificación de seguridad). Volvé a intentar.', 'error', $emailForm);
            return;
        }

        $errores = (new LoginValidador())->validar($email, $password);
        if ($errores !== []) {
            $this->renderLogin($errores, null, 'error', $emailForm);
            return;
        }

        // Auth verifica hash, activo y perfil; ante cualquier falla devuelve null
        // y acá se muestra SIEMPRE el mismo mensaje genérico.
        $usuario = Auth::intentarLogin($email, $password);
        if ($usuario === null) {
            $this->renderLogin([], 'Email o contraseña inválidos.', 'error', $emailForm);
            return;
        }

        $this->redirigirPanel();
    }

    // ---- REGISTRO ----
    public function atenderRegistro(): void
    {
        if (Auth::estaAutenticado()) {
            $this->redirigirPanel();
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarRegistro();
            return;
        }
        $this->renderRegistro([], null, 'exito', '', '');
    }

    private function procesarRegistro(): void
    {
        $nombre = $_POST['nombre'] ?? null;
        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;
        $confirmacion = $_POST['confirmacion'] ?? null;
        $nombreForm = is_string($nombre) ? trim($nombre) : '';
        $emailForm = is_string($email) ? trim($email) : '';

        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->renderRegistro([], 'Solicitud no válida (verificación de seguridad). Volvé a intentar.', 'error', $nombreForm, $emailForm);
            return;
        }

        // Nunca se aceptan perfil/activo del POST: el modelo crea siempre con
        // perfil_id NULL y activo=1, pida lo que pida el formulario.
        $errores = (new RegistroValidador(new Usuario()))->validar($nombre, $email, $password, $confirmacion);
        if ($errores !== []) {
            $this->renderRegistro($errores, null, 'error', $nombreForm, $emailForm);
            return;
        }

        try {
            $ok = (new Usuario())->crear(
                $nombreForm,
                $emailForm,
                password_hash((string) $password, PASSWORD_DEFAULT)
            );
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                // Carrera: otro request creó el mismo email entre el chequeo y el INSERT.
                $this->renderRegistro(['email' => 'Ya existe una cuenta con este email.'], null, 'error', $nombreForm, $emailForm);
                return;
            }
            Auth::responder500();
        } catch (RuntimeException $e) {
            Auth::responder500();
        }

        if (!$ok) {
            $this->renderRegistro(['cuenta' => 'No se pudo crear la cuenta. Revisá los datos.'], null, 'error', $nombreForm, $emailForm);
            return;
        }

        // PRG: flash en sesión y redirect al login (sin iniciar sesión automática).
        Sesion::flash('Registro exitoso. Tu cuenta se creó sin perfil asignado: un administrador debe asignarte uno para acceder al panel.', 'exito');
        header('Location: ' . $this->base . '/admin/login.php');
        exit;
    }

    // ---- LOGOUT (solo POST + CSRF; un GET jamás cierra la sesión) ----
    public function cerrarSesion(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo 'Método no permitido.';
            exit;
        }
        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Solicitud no válida (verificación de seguridad). Volvé a intentar.';
            exit;
        }
        Auth::cerrarSesion();
        header('Location: ' . $this->base . '/admin/login.php');
        exit;
    }

    private function redirigirPanel(): void
    {
        header('Location: ' . $this->base . '/admin/index.php');
        exit;
    }

    private function renderLogin(array $errores, ?string $mensaje, string $tipo, string $emailForm): void
    {
        if ($mensaje === null) {
            // Mostrar una sola vez el flash pendiente (p. ej. el del registro exitoso).
            $flash = Sesion::recuperarFlash();
            if ($flash !== null) {
                $mensaje = $flash['mensaje'];
                $tipo = $flash['tipo'];
            }
        }
        $csrfToken = Csrf::token();
        $base_url = $this->base;
        require __DIR__ . '/../vistas/admin/login.php';
    }

    private function renderRegistro(array $errores, ?string $mensaje, string $tipo, string $nombreForm, string $emailForm): void
    {
        if ($mensaje === null) {
            $flash = Sesion::recuperarFlash();
            if ($flash !== null) {
                $mensaje = $flash['mensaje'];
                $tipo = $flash['tipo'];
            }
        }
        $csrfToken = Csrf::token();
        $base_url = $this->base;
        require __DIR__ . '/../vistas/admin/registro.php';
    }
}
