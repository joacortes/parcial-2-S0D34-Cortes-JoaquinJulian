<?php

// nucleo/GestionAdministracion.php — autoprotección y anti-escalada (Tarea 42).
// Reglas CENTRALIZADAS para el ABM de usuarios y perfiles. Los controladores las
// aplican antes de escribir; la última red es transaccional (ver proteger()).
//
// POLÍTICA DE PERMISOS (anti-escalada):
//   Nadie puede otorgar más de lo que tiene. Asignar a un usuario un perfil, o a
//   un perfil un conjunto de secciones, solo se permite si TODOS los permisos
//   resultantes ya están entre los permisos EFECTIVOS del usuario autenticado.
//   (El Administrador demo tiene las 6 secciones, así que gestiona con normalidad;
//   un perfil intermedio solo puede crear/asignar perfiles de su mismo alcance.)
//   Además, un usuario jamás puede cambiar SU propio perfil asignado: así no se
//   auto-promueve ni se auto-degrada por esta vía.
//
// CAPACIDAD DE ADMINISTRACIÓN: existe si hay al menos UN usuario activo, con
// perfil activo, cuyo perfil tenga AMBAS secciones 'usuarios' y 'perfiles'
// (se calcula por permisos efectivos, nunca por nombre ni por id fijo).

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../modelos/Usuario.php';
require_once __DIR__ . '/../validacion/Validador.php';

class GestionAdministracion
{
    // ¿Queda al menos un administrador efectivo en el estado actual de la BD?
    public static function hayCapacidadAdministrativa(): bool
    {
        return (new Usuario())->contarAdministradoresActivos() > 0;
    }

    /*
     * Ejecuta $operacion (modelos con la MISMA conexión PDO) dentro de una
     * transacción SERIALIZABLE y verifica la capacidad de administración ANTES
     * de commitear: si antes había administradores y después ya no queda ninguno,
     * se revierte todo y devuelve false. Los PDOException se revierten y se
     * propagan (el controlador decide: 23000 = mensaje, otros = HTTP 500).
     */
    public static function proteger(callable $operacion): bool
    {
        $pdo = database();
        $habiaCapacidad = self::hayCapacidadAdministrativa();

        $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
        $pdo->beginTransaction();
        try {
            $ok = $operacion();
            if ($ok === false) {
                $pdo->rollBack();
                return false;
            }
            if ($habiaCapacidad && !self::hayCapacidadAdministrativa()) {
                $pdo->rollBack();
                return false;
            }
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // --- Autoprotección: cada método devuelve el mensaje de error o null si pasa ---

    public static function errorAlInactivarUsuarioPropio(int $actorId, int $targetId, $activoNuevo): ?string
    {
        if ($targetId === $actorId && Validador::booleano01($activoNuevo) === 0) {
            return 'No podés inactivar tu propio usuario.';
        }
        return null;
    }

    public static function errorAlInactivarPerfilPropio(?int $actorPerfilId, int $targetPerfilId, $activoNuevo): ?string
    {
        if ($actorPerfilId !== null && $targetPerfilId === $actorPerfilId
            && Validador::booleano01($activoNuevo) === 0) {
            return 'No podés inactivar el perfil de tu usuario.';
        }
        return null;
    }

    // Un usuario no puede cambiarse su propio perfil (ni quitárselo ni cambiarlo).
    public static function errorAlCambiarPerfilPropio(int $actorId, int $targetId, ?int $perfilNuevoId, ?int $perfilActualId): ?string
    {
        if ($targetId === $actorId && $perfilNuevoId !== $perfilActualId) {
            return 'No podés cambiar tu propio perfil asignado.';
        }
        return null;
    }

    // Anti-escalada: lo solicitado debe ser subconjunto de los permisos del actor.
    public static function errorPorPermisosMayores(array $permisosActor, array $clavesSolicitadas): ?string
    {
        $excedentes = array_diff($clavesSolicitadas, $permisosActor);
        if ($excedentes !== []) {
            return 'No podés otorgar permisos que tu perfil no tiene.';
        }
        return null;
    }

    /*
     * Anti-escalada sobre el registro OBJETIVO: un gestor limitado no puede
     * modificar (credenciales, email, estado ni perfil) a un usuario, ni
     * modificar/inactivar un perfil, cuyos permisos ACTUALES excedan los suyos.
     * Se evalúa contra los permisos vigentes del objetivo, no solo lo pedido.
     */
    public static function errorAlModificarObjetivoSuperior(array $permisosActor, array $clavesObjetivo): ?string
    {
        if (array_diff($clavesObjetivo, $permisosActor) !== []) {
            return 'No podés modificar un registro con permisos mayores que los tuyos.';
        }
        return null;
    }

    // Mensaje único cuando la operación dejaría el sistema sin administración.
    public static function mensajeSinAdministracion(): string
    {
        return 'Esta operación dejaría el sistema sin ningún administrador activo.';
    }
}
