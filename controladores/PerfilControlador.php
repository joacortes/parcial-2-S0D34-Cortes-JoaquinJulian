<?php

// controladores/PerfilControlador.php — ABM de perfiles y permisos (Tarea 42).
// Flujo: guard Auth -> CSRF -> PerfilValidador (acumula errores) ->
// anti-escalada/autoprotección (GestionAdministracion) ->
// persistencia TRANSACCIONAL perfil+permisos (GestionAdministracion::proteger,
// misma conexión PDO) -> vista (solo HTML). PRG con flash en éxito.

require_once __DIR__ . '/../nucleo/Auth.php';
require_once __DIR__ . '/../nucleo/GestionAdministracion.php';
require_once __DIR__ . '/../modelos/Perfil.php';
require_once __DIR__ . '/../modelos/Seccion.php';
require_once __DIR__ . '/../validacion/PerfilValidador.php';
require_once __DIR__ . '/../config/config.php';

class PerfilControlador
{
    public function atender(): void
    {
        $actor = Auth::requerirSeccion('perfiles');
        $actorPerfilId = $actor['perfil_id'] === null ? null : (int) $actor['perfil_id'];
        $permisosActor = Auth::permisos();

        $errores = [];
        $mensaje = null;
        $tipo = 'exito';
        $editarId = null;
        $nombreForm = '';
        $activoForm = 1;
        $seccionesFormIds = [];

        $perfilesModelo = new Perfil();
        $seccionesModelo = new Seccion();
        $validador = new PerfilValidador($perfilesModelo, $seccionesModelo);

        $filas = [];
        $seccionesTodas = [];

        try {
            $seccionesTodas = $seccionesModelo->obtenerTodas();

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
                    $this->cambiarEstado($perfilesModelo, $actorPerfilId);
                    return; // redirigió (PRG) o terminó
                } elseif ($accion === 'crear' || $accion === 'modificar') {
                    $resultado = $this->guardar(
                        $accion, $perfilesModelo, $seccionesModelo, $validador,
                        $actorPerfilId, $permisosActor
                    );
                    if ($resultado === 'redirect') {
                        return;
                    }
                    [$errores, $mensaje, $tipo, $editarId, $nombreForm, $activoForm, $seccionesFormIds] = $resultado;
                }
            } else {
                $editarGet = Validador::idPositivo($_GET['editar'] ?? null);
                if (array_key_exists('editar', $_GET) && $_GET['editar'] !== '') {
                    if ($editarGet === null) {
                        $mensaje = 'Identificador de perfil inválido.';
                        $tipo = 'error';
                    } else {
                        $edit = $perfilesModelo->obtenerPorId($editarGet);
                        if ($edit === null) {
                            $mensaje = 'Perfil no encontrado.';
                            $tipo = 'error';
                        } else {
                            $editarId = $editarGet;
                            $nombreForm = (string) $edit['nombre'];
                            $activoForm = (int) $edit['activo'];
                            $seccionesFormIds = array_map(
                                static fn(array $s): int => (int) $s['id'],
                                $seccionesModelo->obtenerPorPerfil($editarGet)
                            );
                        }
                    }
                }
            }

            $filas = $perfilesModelo->obtenerTodos();
            // Nombres de secciones asignadas por perfil (para el listado).
            $seccionesPorPerfil = [];
            foreach ($filas as $f) {
                $seccionesPorPerfil[(int) $f['id']] = $seccionesModelo->clavesDePerfil($f['id']);
            }
        } catch (PDOException | RuntimeException $e) {
            $mensaje = 'Ocurrió un error al acceder a los datos.';
            $tipo = 'error';
            $seccionesPorPerfil = $seccionesPorPerfil ?? [];
        }

        $csrfToken = Csrf::token();
        $base_url = isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '';
        require __DIR__ . '/../vistas/admin/perfiles.php';
    }

    // Alta/modificación con permisos. Devuelve 'redirect' o el estado a re-renderizar.
    private function guardar(string $accion, Perfil $perfilesModelo, Seccion $seccionesModelo, PerfilValidador $validador, ?int $actorPerfilId, array $permisosActor): array|string
    {
        $esAlta = $accion === 'crear';
        $datos = [
            'nombre'    => $_POST['nombre'] ?? null,
            'activo'    => $_POST['activo'] ?? null,
            'secciones' => $_POST['secciones'] ?? null,
        ];

        $nombreForm = is_string($datos['nombre']) ? trim($datos['nombre']) : '';
        $activoForm = Validador::booleano01($datos['activo']) ?? 1;
        $idsCrudos = PerfilValidador::idsNormalizados($datos['secciones']);
        $seccionesFormIds = $idsCrudos ?? [];

        $editarId = null;
        if (!$esAlta) {
            $editarId = Validador::idPositivo($_POST['id'] ?? null);
            if ($editarId === null || $perfilesModelo->obtenerPorId($editarId) === null) {
                return [['id' => 'Identificador de perfil inválido.'], null, 'error', $editarId, $nombreForm, $activoForm, $seccionesFormIds];
            }
            // Anti-escalada sobre el OBJETIVO: no modificar un perfil cuyos
            // permisos actuales excedan los del actor.
            $errorObjetivo = GestionAdministracion::errorAlModificarObjetivoSuperior(
                $permisosActor,
                $seccionesModelo->clavesDePerfil($editarId)
            );
            if ($errorObjetivo !== null) {
                return [['cuenta' => $errorObjetivo], null, 'error', $editarId, $nombreForm, $activoForm, $seccionesFormIds];
            }
        }

        $errores = $validador->validar($datos, $esAlta ? null : $editarId);

        if ($errores === []) {
            // Anti-escalada: las secciones pedidas deben estar entre las del actor.
            $clavesSolicitadas = [];
            foreach ($idsCrudos as $sid) {
                $sec = $seccionesModelo->obtenerPorId($sid);
                if ($sec !== null) $clavesSolicitadas[] = (string) $sec['clave'];
            }
            $errorEscalada = GestionAdministracion::errorPorPermisosMayores($permisosActor, $clavesSolicitadas);
            if ($errorEscalada !== null) {
                $errores['secciones'] = $errorEscalada;
            }
            // Autoprotección: no inactivar el propio perfil.
            if (!$esAlta) {
                $errorEstado = GestionAdministracion::errorAlInactivarPerfilPropio($actorPerfilId, $editarId, $datos['activo']);
                if ($errorEstado !== null) $errores['estado'] = $errorEstado;
            }
        }

        if ($errores !== []) {
            return [$errores, null, 'error', $editarId, $nombreForm, $activoForm, $seccionesFormIds];
        }

        try {
            $ok = GestionAdministracion::proteger(static function () use ($esAlta, $perfilesModelo, $seccionesModelo, $editarId, $nombreForm, $activoForm, $idsCrudos): bool {
                if ($esAlta) {
                    if (!$perfilesModelo->crear($nombreForm)) {
                        return false;
                    }
                    $nuevoId = (int) database()->lastInsertId();
                    if (!$perfilesModelo->cambiarEstado($nuevoId, $activoForm)) {
                        return false;
                    }
                    return $seccionesModelo->reemplazarPorPerfil($nuevoId, $idsCrudos);
                }
                if (!$perfilesModelo->modificar($editarId, $nombreForm)) {
                    return false;
                }
                if (!$perfilesModelo->cambiarEstado($editarId, $activoForm)) {
                    return false;
                }
                return $seccionesModelo->reemplazarPorPerfil($editarId, $idsCrudos);
            });
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return [['nombre' => 'Ya existe un perfil con ese nombre.'], null, 'error', $editarId, $nombreForm, $activoForm, $seccionesFormIds];
            }
            Auth::responder500();
        }

        if (!$ok) {
            return [['cuenta' => GestionAdministracion::mensajeSinAdministracion()], null, 'error', $editarId, $nombreForm, $activoForm, $seccionesFormIds];
        }

        Sesion::flash($esAlta ? 'Perfil creado correctamente.' : 'Perfil modificado correctamente.', 'exito');
        header('Location: ' . $GLOBALS['base_url'] . '/admin/perfiles.php');
        exit;
    }

    // Activar/inactivar (formulario de la tabla). Siempre redirect PRG.
    private function cambiarEstado(Perfil $perfilesModelo, ?int $actorPerfilId): void
    {
        $id = Validador::idPositivo($_POST['id'] ?? null);
        $activo = Validador::booleano01($_POST['activo'] ?? null);
        $clavesObjetivo = $id === null ? [] : (new Seccion())->clavesDePerfil($id);

        if ($id === null || $perfilesModelo->obtenerPorId($id) === null) {
            Sesion::flash('Identificador de perfil inválido.', 'error');
        } elseif (($errorObjetivo = GestionAdministracion::errorAlModificarObjetivoSuperior(Auth::permisos(), $clavesObjetivo)) !== null) {
            Sesion::flash($errorObjetivo, 'error');
        } elseif ($activo === null) {
            Sesion::flash('Estado inválido. Solo se permiten los valores 0 (inactivo) o 1 (activo).', 'error');
        } elseif (($error = GestionAdministracion::errorAlInactivarPerfilPropio($actorPerfilId, $id, $activo)) !== null) {
            Sesion::flash($error, 'error');
        } else {
            try {
                $ok = GestionAdministracion::proteger(static fn(): bool => $perfilesModelo->cambiarEstado($id, $activo));
            } catch (PDOException | RuntimeException $e) {
                Auth::responder500();
            }
            if (!$ok) {
                Sesion::flash(GestionAdministracion::mensajeSinAdministracion(), 'error');
            } else {
                Sesion::flash($activo === 1 ? 'Perfil activado correctamente.' : 'Perfil inactivado correctamente.', 'exito');
            }
        }

        header('Location: ' . $GLOBALS['base_url'] . '/admin/perfiles.php');
        exit;
    }
}
