<?php

// nucleo/Auth.php — autenticación y autorización centralizada (Tarea 41).
// ÚNICO punto de control de acceso: los entrypoints del panel llaman a
// Auth::requerirAutenticacion() / Auth::requerirSeccion($clave) ANTES de
// procesar POST o de emitir HTML. No hay ifs de permisos repetidos en las vistas.
// - La sesión guarda SOLO usuario_id (nunca hash ni permisos).
// - Usuario, perfil y permisos se consultan FRESCOS en la BD en cada petición
//   (con caché solo dentro de la misma petición): revocar un permiso, inactivar
//   al usuario o a su perfil surte efecto en sesiones ya iniciadas.
// - Un fallo de BD NO se trata como "sin permiso": responde HTTP 500 genérico.

require_once __DIR__ . '/Sesion.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/../modelos/Usuario.php';
require_once __DIR__ . '/../modelos/Seccion.php';
require_once __DIR__ . '/../validacion/Validador.php';

class Auth
{
    // Hash bcrypt válido de referencia: con él se hace un password_verify equivalente
    // cuando el email no existe, para no filtrar existencia por tiempos de respuesta.
    private const HASH_REFERENCIA = '$2y$10$MqbnORNK5MnBt2wOB9CBgOTrvbY0gxt0tO9UjSDEh6m4bpKE4wbza';

    // Caché por petición (nunca entre peticiones).
    private static bool $cacheCargado = false;
    private static ?array $usuarioCache = null;
    private static ?array $permisosCache = null;

    /*
     * Intenta autenticar con email y contraseña.
     * Devuelve el usuario (SIN hash) si todo está bien, o null ante
     * credenciales inválidas, usuario inactivo, sin perfil o perfil inactivo:
     * el llamador muestra siempre el mismo mensaje genérico.
     * Un error de BD responde HTTP 500 (no devuelve null).
     */
    public static function intentarLogin($email, $password): ?array
    {
        $email = is_string($email) ? trim($email) : '';
        try {
            $usuario = (new Usuario())->obtenerPorEmail($email);
        } catch (PDOException | RuntimeException $e) {
            self::responder500();
        }

        $hash = $usuario['password'] ?? self::HASH_REFERENCIA;
        $okHash = is_string($password) && $password !== '' && password_verify($password, $hash);

        if ($usuario === null || !$okHash
            || (int) $usuario['activo'] !== 1
            || $usuario['perfil_id'] === null
            || ($usuario['perfil_activo'] ?? null) === null || (int) $usuario['perfil_activo'] !== 1) {
            return null;
        }

        self::iniciarSesionPendiente($usuario);
        return self::usuarioActual();
    }

    // Marca la sesión como autenticada: regenera el id y renueva el token CSRF.
    private static function iniciarSesionPendiente(array $usuario): void
    {
        Sesion::iniciar();
        Sesion::regenerarId();
        Sesion::poner('usuario_id', (int) $usuario['id']);   // único dato de identidad
        Sesion::eliminar('csrf_token');                      // se renueva tras autenticar
        Csrf::token();
        self::$cacheCargado = false;
        self::$usuarioCache = null;
        self::$permisosCache = null;
    }

    /*
     * Usuario actual válido (activo, con perfil activo asignado), sin hash, o null.
     * Consulta la BD en cada petición: si el usuario fue inactivado, perdió el
     * perfil o su perfil se inactivó, la sesión deja de servir en el acto.
     * Un fallo de BD responde HTTP 500.
     */
    public static function usuarioActual(): ?array
    {
        if (self::$cacheCargado) {
            return self::$usuarioCache;
        }
        self::$cacheCargado = true;
        self::$usuarioCache = null;

        Sesion::iniciar();
        $id = Validador::idPositivo(Sesion::obtener('usuario_id'));
        if ($id === null) {
            return null;
        }

        try {
            $usuario = (new Usuario())->obtenerPorId($id);
        } catch (PDOException | RuntimeException $e) {
            self::responder500();
        }

        if ($usuario === null
            || (int) $usuario['activo'] !== 1
            || $usuario['perfil_id'] === null
            || ($usuario['perfil_activo'] ?? null) === null || (int) $usuario['perfil_activo'] !== 1) {
            Sesion::eliminar('usuario_id');   // sesión ya no válida: se invalida
            return null;
        }

        unset($usuario['password']);   // el hash jamás sale del modelo hacia la app
        self::$usuarioCache = $usuario;
        return $usuario;
    }

    public static function estaAutenticado(): bool
    {
        return self::usuarioActual() !== null;
    }

    // Claves de sección permitidas para el usuario actual (frescas de la BD).
    public static function permisos(): array
    {
        if (self::$permisosCache !== null) {
            return self::$permisosCache;
        }
        $usuario = self::usuarioActual();
        if ($usuario === null) {
            self::$permisosCache = [];
            return [];
        }
        try {
            self::$permisosCache = (new Seccion())->clavesDePerfil($usuario['perfil_id']);
        } catch (PDOException | RuntimeException $e) {
            self::responder500();
        }
        return self::$permisosCache;
    }

    public static function tienePermiso(string $clave): bool
    {
        return in_array($clave, self::permisos(), true);
    }

    // Guard: exige sesión válida. Sin sesión -> redirect al login. Devuelve el usuario.
    public static function requerirAutenticacion(): array
    {
        $usuario = self::usuarioActual();
        if ($usuario === null) {
            header('Location: ' . self::baseUrl() . '/admin/login.php');
            exit;
        }
        return $usuario;
    }

    // Guard: exige sesión válida Y permiso sobre la sección. Sin permiso -> HTTP 403.
    public static function requerirSeccion(string $clave): array
    {
        $usuario = self::requerirAutenticacion();
        if (!self::tienePermiso($clave)) {
            http_response_code(403);
            $base_url = self::baseUrl();
            require __DIR__ . '/../vistas/admin/403.php';
            exit;
        }
        return $usuario;
    }

    // Cierra la sesión por completo (datos + cookie + almacén del servidor).
    public static function cerrarSesion(): void
    {
        self::$cacheCargado = false;
        self::$usuarioCache = null;
        self::$permisosCache = null;
        Sesion::destruir();
    }

    // HTTP 500 genérico y seguro (sin detalles técnicos ni credenciales). Nunca retorna.
    public static function responder500(): void
    {
        http_response_code(500);
        $base_url = self::baseUrl();
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Error - City Farmac</title></head><body>'
            . '<h1>Ocurrió un error al acceder a los datos.</h1>'
            . '<p>Intentá nuevamente más tarde.</p>'
            . '<p><a href="' . htmlspecialchars($base_url . '/index.php', ENT_QUOTES, 'UTF-8') . '">Ir al sitio</a></p>'
            . '</body></html>';
        exit;
    }

    private static function baseUrl(): string
    {
        require_once __DIR__ . '/../config/config.php';
        // Publicar también como global: si config.php se incluyó acá adentro
        // (ámbito de método), un require_once posterior en el entrypoint no
        // volvería a ejecutarlo y $base_url global quedaría sin definir.
        if (isset($base_url) && is_string($base_url)) {
            $GLOBALS['base_url'] = $base_url;
            return $base_url;
        }
        return isset($GLOBALS['base_url']) && is_string($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
    }
}
