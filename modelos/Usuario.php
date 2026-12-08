<?php

// modelos/Usuario.php — acceso a datos de `usuarios` (Instancia 3, Tarea 41).
// PDO + consultas preparadas. Bajas lógicas (activo). No se usa DELETE.
// obtenerPorId/obtenerPorEmail unen el perfil (LEFT JOIN) e incluyen el hash
// SOLO para uso interno de autenticación: nunca debe llegar a vistas ni a la sesión
// (Auth lo elimina antes de exponer el usuario). perfil_id NULL = sin perfil asignado.

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../validacion/Validador.php';

class Usuario
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = database();
    }

    // Campos comunes con perfil unido (perfil_nombre/perfil_activo null si no hay perfil).
    private const CAMPOS_CON_PERFIL = 'u.id, u.nombre, u.email, u.password, u.perfil_id, u.activo,
                                      p.nombre AS perfil_nombre, p.activo AS perfil_activo';

    // Un usuario por id (con perfil), o null si no existe / id inválido.
    public function obtenerPorId($id): ?array
    {
        $id = Validador::idPositivo($id);
        if ($id === null) return null;
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::CAMPOS_CON_PERFIL . '
             FROM usuarios u LEFT JOIN perfiles p ON p.id = u.perfil_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);
        return $u === false ? null : $u;
    }

    // Un usuario por email exacto (el controlador lo recorta antes), o null si no existe.
    public function obtenerPorEmail($email): ?array
    {
        if (!is_string($email) || trim($email) === '') return null;
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::CAMPOS_CON_PERFIL . '
             FROM usuarios u LEFT JOIN perfiles p ON p.id = u.perfil_id
             WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);
        return $u === false ? null : $u;
    }

    // Listado para el ABM: SIN la columna password (el hash nunca sale a la vista).
    public function obtenerTodos(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.nombre, u.email, u.perfil_id, u.activo, p.nombre AS perfil_nombre
             FROM usuarios u LEFT JOIN perfiles p ON p.id = u.perfil_id
             ORDER BY u.id'
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
     * Cantidad de administradores EFECTIVOS: usuarios activos cuyo perfil activo
     * tiene AMBAS secciones de gestión (usuarios y perfiles). Se usa para comprobar
     * que el sistema nunca quede sin capacidad de administración (Tarea 42).
     */
    public function contarAdministradoresActivos(): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM (
                 SELECT u.id
                 FROM usuarios u
                 JOIN perfiles p ON p.id = u.perfil_id
                 JOIN perfil_seccion ps ON ps.perfil_id = p.id
                 JOIN secciones s ON s.id = ps.seccion_id
                 WHERE u.activo = 1 AND p.activo = 1 AND s.clave IN ('usuarios', 'perfiles')
                 GROUP BY u.id
                 HAVING COUNT(DISTINCT s.clave) = 2
             ) AS administradores"
        );
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // ¿Ya existe ese email (excluyendo opcionalmente un usuario al modificar)?
    public function existeEmail($email, $idExcluir = null): bool
    {
        if (!is_string($email) || trim($email) === '') return false;
        $sql = 'SELECT COUNT(*) FROM usuarios WHERE email = ?';
        $params = [$email];
        $idExcluir = $idExcluir === null ? null : Validador::idPositivo($idExcluir);
        if ($idExcluir !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $idExcluir;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    /*
     * crear($nombre, $email, $passwordHash, $perfilId = null): alta de usuario.
     * El registro PÚBLICO no pasa perfil (nace con perfil_id NULL y activo=1,
     * decida lo que decida el POST). El ABM autenticado puede pasar un perfil
     * existente ya validado por su validador/controlador. $passwordHash debe
     * ser un hash ya generado (password_hash); el texto plano jamás llega acá.
     * Un email duplicado por condición de carrera propaga PDOException (23000).
     */
    public function crear($nombre, $email, $passwordHash, $perfilId = null): bool
    {
        if (!is_string($nombre) || trim($nombre) === '' || mb_strlen(trim($nombre), 'UTF-8') > 100) return false;
        if (!is_string($email) || trim($email) === '' || mb_strlen(trim($email), 'UTF-8') > 150
            || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) return false;
        if (!is_string($passwordHash) || $passwordHash === '' || strlen($passwordHash) > 255) return false;
        if ($perfilId !== null) {
            $perfilId = Validador::idPositivo($perfilId);
            if ($perfilId === null || !$this->perfilExiste($perfilId)) return false;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password, perfil_id, activo) VALUES (?, ?, ?, ?, 1)'
        );
        return $stmt->execute([trim($nombre), trim($email), $passwordHash, $perfilId]);
    }

    /* --- Métodos reutilizables para el futuro ABM (sin interfaz todavía) --- */

    // Modifica nombre/email/perfil/activo. No toca la contraseña.
    public function modificar($id, $nombre, $email, $perfilId, $activo): bool
    {
        $id = Validador::idPositivo($id);
        $activo = Validador::booleano01($activo);
        if ($id === null || $activo === null) return false;
        if (!is_string($nombre) || trim($nombre) === '' || mb_strlen(trim($nombre), 'UTF-8') > 100) return false;
        if (!is_string($email) || trim($email) === '' || mb_strlen(trim($email), 'UTF-8') > 150
            || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) return false;
        if ($perfilId !== null) {
            $perfilId = Validador::idPositivo($perfilId);
            if ($perfilId === null || !$this->perfilExiste($perfilId)) return false;
        }
        if ($this->obtenerPorId($id) === null) return false;
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios SET nombre = ?, email = ?, perfil_id = ?, activo = ? WHERE id = ?'
        );
        return $stmt->execute([trim($nombre), trim($email), $perfilId, $activo, $id]);
    }

    // Cambia la contraseña guardada (ya hasheada por el llamador).
    public function cambiarPassword($id, $passwordHash): bool
    {
        $id = Validador::idPositivo($id);
        if ($id === null || !is_string($passwordHash) || $passwordHash === '' || strlen($passwordHash) > 255) return false;
        if ($this->obtenerPorId($id) === null) return false;
        $stmt = $this->pdo->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
        return $stmt->execute([$passwordHash, $id]);
    }

    // Activar/inactivar (baja lógica). No borra físicamente.
    public function cambiarEstado($id, $activo): bool
    {
        $id = Validador::idPositivo($id);
        $activo = Validador::booleano01($activo);
        if ($id === null || $activo === null) return false;
        if ($this->obtenerPorId($id) === null) return false;
        $stmt = $this->pdo->prepare('UPDATE usuarios SET activo = ? WHERE id = ?');
        return $stmt->execute([$activo, $id]);
    }

    // Asigna (o quita, con null) el perfil de un usuario.
    public function asignarPerfil($id, $perfilId): bool
    {
        $id = Validador::idPositivo($id);
        if ($id === null) return false;
        if ($perfilId !== null) {
            $perfilId = Validador::idPositivo($perfilId);
            if ($perfilId === null || !$this->perfilExiste($perfilId)) return false;
        }
        if ($this->obtenerPorId($id) === null) return false;
        $stmt = $this->pdo->prepare('UPDATE usuarios SET perfil_id = ? WHERE id = ?');
        return $stmt->execute([$perfilId, $id]);
    }

    private function perfilExiste(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM perfiles WHERE id = ?');
        $stmt->execute([$id]);
        return ((int) $stmt->fetchColumn()) > 0;
    }
}
