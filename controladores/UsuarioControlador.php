<?php

// controladores/UsuarioControlador.php — ABM de usuarios (Tarea 42).
// Flujo: guard Auth -> CSRF -> UsuarioValidador (acumula errores) ->
// reglas de autoprotección/anti-escalada (GestionAdministracion) ->
// persistencia transaccional (GestionAdministracion::proteger) -> vista (solo HTML).
// Las contraseñas jamás se repueblan ni se muestran.

require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../nucleo/GestionAdministracion.php';
require_once __DIR__ . '/../modelos/Usuario.php';
require_once __DIR__ . '/../modelos/Perfil.php';
require_once __DIR__ . '/../modelos/Seccion.php';
require_once __DIR__ . '/../validacion/UsuarioValidador.php';
require_once __DIR__ . '/../config/config.php';

class UsuarioControlador
{
    public function atender(): void
    {
        $actor = Auth::requerirSeccion('usuarios');
        $actorId = (int) $actor['id'];
        $permisosActor = Auth::permisos();

        $errores = [];
        $mensaje = null;
        $tipo = 'exito';
        $editarId = null;
        $nombreForm = '';
        $emailForm = '';
        $perfilForm = null;
        $activoForm = 1;

        $usuariosModelo = new Usuario();
        $perfilesModelo = new Perfil();
        $seccionesModelo = new Seccion();
        $validador = new UsuarioValidador($usuariosModelo, $perfilesModelo);

        $filas = [];
        $perfiles = [];

        try {
            $perfiles = $perfilesModelo->obtenerTodos();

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
                    $this->cambiarEstado($usuariosModelo, $actorId);
                    return; // redirigió (PRG) o el proceso terminó
                } elseif ($accion === 'crear' || $accion === 'modificar') {
                    $resultado = $this->guardar(
                        $accion, $usuariosModelo, $seccionesModelo, $validador,
                        $actorId, $permisosActor
                    );
                    if ($resultado === 'redirect') {
                        return; // ya redirigió con flash (PRG)
                    }
                    // $resultado trae el estado del formulario a re-renderizar:
                    [$errores, $mensaje, $tipo, $editarId, $nombreForm, $emailForm, $perfilForm, $activoForm] = $resultado;
                }
            } else {
                // Precarga al modificar (?editar=id estricto)
                $editarGet = Validador::idPositivo($_GET['editar'] ?? null);
                if (array_key_exists('editar', $_GET) && $_GET['editar'] !== '') {
                    if ($editarGet === null) {
                        $mensaje = 'Identificador de usuario inválido.';
                        $tipo = 'error';
                    } else {
                        $edit = $usuariosModelo->obtenerPorId($editarGet);
                        if ($edit === null) {
                            $mensaje = 'Usuario no encontrado.';
                            $tipo = 'error';
                        } else {
                            $editarId = $editarGet;
                            $nombreForm = (string) $edit['nombre'];
                            $emailForm = (string) $edit['email'];
                            $perfilForm = $edit['perfil_id'] === null ? null : (int) $edit['perfil_id'];
                            $activoForm = (int) $edit['activo'];
                        }
                    }
                }
            }

            $filas = $usuariosModelo->obtenerTodos();
        } catch (PDOException | RuntimeException $e) {
            // Error de datos/conexión: mensaje genérico (sin detalles técnicos).
            $mensaje = 'Ocurrió un error al acceder a los datos.';
            $tipo = 'error';
            $errores = $errores ?? [];
        }

        $csrfToken = Csrf::token();
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
        require __DIR__ . '/../vistas/admin/usuarios.php';
    }

    // Alta/modificación. Devuelve 'redirect' si ya redirigió, o el estado a re-renderizar.
    private function guardar(string $accion, Usuario $usuariosModelo, Seccion $seccionesModelo, UsuarioValidador $validador, int $actorId, array $permisosActor): array|string
    {
        $esAlta = $accion === 'crear';
        $datos = [
            'nombre'       => $_POST['nombre'] ?? null,
            'email'        => $_POST['email'] ?? null,
            'password'     => $_POST['password'] ?? null,
            'confirmacion' => $_POST['confirmacion'] ?? null,
            'perfil_id'    => $_POST['perfil_id'] ?? null,
            'activo'       => $_POST['activo'] ?? null,
        ];

        $nombreForm = is_string($datos['nombre']) ? trim($datos['nombre']) : '';
        $emailForm = is_string($datos['email']) ? trim($datos['email']) : '';
        $perfilForm = Validador::idPositivo($datos['perfil_id']);
        $activoForm = Validador::booleano01($datos['activo']) ?? 1;

        $editarId = null;
        $target = null;
        if (!$esAlta) {
            $editarId = Validador::idPositivo($_POST['id'] ?? null);
            $target = $editarId === null ? null : $usuariosModelo->obtenerPorId($editarId);
            if ($target === null) {
                return [['id' => 'Identificador de usuario inválido.'], null, 'error', $editarId, $nombreForm, $emailForm, $perfilForm, $activoForm];
            }
        }

        $perfilActualId = $target === null || $target['perfil_id'] === null ? null : (int) $target['perfil_id'];

        // Anti-escalada sobre el OBJETIVO: si sus permisos actuales exceden los
        // del actor, no se puede tocar ese usuario en ningún campo (ni credenciales).
        if (!$esAlta) {
            $clavesObjetivo = $perfilActualId === null ? [] : $seccionesModelo->clavesDePerfil($perfilActualId);
            $errorObjetivo = GestionAdministracion::errorAlModificarObjetivoSuperior($permisosActor, $clavesObjetivo);
            if ($errorObjetivo !== null) {
                return [['cuenta' => $errorObjetivo], null, 'error', $editarId, $nombreForm, $emailForm, $perfilForm, $activoForm];
            }
        }

        $errores = $esAlta
            ? $validador->validarAlta($datos)
            : $validador->validarModificacion($datos, $editarId, $perfilActualId);

        if ($errores === []) {
            // Autoprotección + anti-escalada (GestionAdministracion centralizado).
            $perfilNuevoId = $perfilForm; // null = sin perfil
            if (!$esAlta) {
                $errorPerfil = GestionAdministracion::errorAlCambiarPerfilPropio($actorId, $editarId, $perfilNuevoId, $perfilActualId);
                if ($errorPerfil !== null) $errores['perfil_id'] = $errorPerfil;
                $errorEstado = GestionAdministracion::errorAlInactivarUsuarioPropio($actorId, $editarId, $datos['activo']);
                if ($errorEstado !== null) $errores['estado'] = $errorEstado;
            }
            if ($perfilNuevoId !== null && $perfilNuevoId !== $perfilActualId) {
                $clavesDestino = $seccionesModelo->clavesDePerfil($perfilNuevoId);
                $errorEscalada = GestionAdministracion::errorPorPermisosMayores($permisosActor, $clavesDestino);
                if ($errorEscalada !== null && !isset($errores['perfil_id'])) {
                    $errores['perfil_id'] = $errorEscalada;
                }
            }
        }

        if ($errores !== []) {
            return [$errores, null, 'error', $editarId, $nombreForm, $emailForm, $perfilForm, $activoForm];
        }

        $password = $datos['password'];
        $passwordVacia = $password === null || $password === '';

        try {
            $ok = GestionAdministracion::proteger(static function () use ($esAlta, $usuariosModelo, $editarId, $nombreForm, $emailForm, $password, $passwordVacia, $perfilForm, $activoForm): bool {
                if ($esAlta) {
                    // Alta desde el panel: respeta el perfil elegido (ya validado y
                    // chequeado contra escalada); el registro público usa null.
                    return $usuariosModelo->crear($nombreForm, $emailForm, password_hash((string) $password, PASSWORD_DEFAULT), $perfilForm);
                }
                if (!$usuariosModelo->modificar($editarId, $nombreForm, $emailForm, $perfilForm, $activoForm)) {
                    return false;
                }
                if (!$passwordVacia) {
                    return $usuariosModelo->cambiarPassword($editarId, password_hash((string) $password, PASSWORD_DEFAULT));
                }
                return true; // sin contraseña nueva: el hash existente queda intacto
            });
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return [['email' => 'Ya existe un usuario con este email.'], null, 'error', $editarId, $nombreForm, $emailForm, $perfilForm, $activoForm];
            }
            Auth::responder500();
        }

        if (!$ok) {
            return [['cuenta' => GestionAdministracion::mensajeSinAdministracion()], null, 'error', $editarId, $nombreForm, $emailForm, $perfilForm, $activoForm];
        }

        Sesion::flash($esAlta ? 'Usuario creado correctamente.' : 'Usuario modificado correctamente.', 'exito');
        header('Location: ' . $GLOBALS['base_url'] . '/admin/usuarios.php');
        exit;
    }

    // Activar/inactivar (formulario de la tabla). Siempre termina en redirect o en mensaje.
    private function cambiarEstado(Usuario $usuariosModelo, int $actorId): void
    {
        $id = Validador::idPositivo($_POST['id'] ?? null);
        $activo = Validador::booleano01($_POST['activo'] ?? null);
        $target = $id === null ? null : $usuariosModelo->obtenerPorId($id);
        $clavesObjetivo = $target === null || $target['perfil_id'] === null
            ? []
            : (new Seccion())->clavesDePerfil((int) $target['perfil_id']);

        if ($target === null) {
            Sesion::flash('Identificador de usuario inválido.', 'error');
        } elseif (($errorObjetivo = GestionAdministracion::errorAlModificarObjetivoSuperior(Auth::permisos(), $clavesObjetivo)) !== null) {
            Sesion::flash($errorObjetivo, 'error');
        } elseif ($activo === null) {
            Sesion::flash('Estado inválido. Solo se permiten los valores 0 (inactivo) o 1 (activo).', 'error');
        } elseif (($error = GestionAdministracion::errorAlInactivarUsuarioPropio($actorId, $id, $activo)) !== null) {
            Sesion::flash($error, 'error');
        } else {
            try {
                $ok = GestionAdministracion::proteger(static fn(): bool => $usuariosModelo->cambiarEstado($id, $activo));
            } catch (PDOException | RuntimeException $e) {
                Auth::responder500();
            }
            if (!$ok) {
                Sesion::flash(GestionAdministracion::mensajeSinAdministracion(), 'error');
            } else {
                Sesion::flash($activo === 1 ? 'Usuario activado correctamente.' : 'Usuario inactivado correctamente.', 'exito');
            }
        }

        header('Location: ' . $GLOBALS['base_url'] . '/admin/usuarios.php');
        exit;
    }
}
