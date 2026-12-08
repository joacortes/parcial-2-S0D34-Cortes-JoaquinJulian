<?php

// modelos/Perfil.php — acceso a datos de `perfiles` (Instancia 3, Tarea 41).
// PDO + consultas preparadas. Bajas lógicas (activo). No se usa DELETE.
// crear/modificar/cambiarEstado quedan reutilizables para el futuro ABM de perfiles.

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../validacion/Validador.php';

class Perfil
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = database();
    }

    // Todos los perfiles (activos e inactivos), por id.
    public function obtenerTodos(): array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre, activo FROM perfiles ORDER BY id');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un perfil por id, o null si no existe / id inválido.
    public function obtenerPorId($id): ?array
    {
        $id = Validador::idPositivo($id);
        if ($id === null) return null;
        $stmt = $this->pdo->prepare('SELECT id, nombre, activo FROM perfiles WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        return $p === false ? null : $p;
    }

    // ¿Ya existe ese nombre (excluyendo opcionalmente un perfil al modificar)?
    public function existeNombre($nombre, $idExcluir = null): bool
    {
        if (!is_string($nombre) || trim($nombre) === '') return false;
        $sql = 'SELECT COUNT(*) FROM perfiles WHERE nombre = ?';
        $params = [trim($nombre)];
        $idExcluir = $idExcluir === null ? null : Validador::idPositivo($idExcluir);
        if ($idExcluir !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $idExcluir;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    // Alta de perfil (activo por defecto). Nombre obligatorio, único, <= 100.
    public function crear($nombre): bool
    {
        if (!is_string($nombre) || trim($nombre) === '' || mb_strlen(trim($nombre), 'UTF-8') > 100) return false;
        $stmt = $this->pdo->prepare('INSERT INTO perfiles (nombre, activo) VALUES (?, 1)');
        return $stmt->execute([trim($nombre)]);
    }

    // Renombra un perfil existente (la gestión de permisos va en el futuro ABM).
    public function modificar($id, $nombre): bool
    {
        $id = Validador::idPositivo($id);
        if ($id === null) return false;
        if (!is_string($nombre) || trim($nombre) === '' || mb_strlen(trim($nombre), 'UTF-8') > 100) return false;
        if ($this->obtenerPorId($id) === null) return false;
        $stmt = $this->pdo->prepare('UPDATE perfiles SET nombre = ? WHERE id = ?');
        return $stmt->execute([trim($nombre), $id]);
    }

    // Activar/inactivar (baja lógica). No borra físicamente.
    public function cambiarEstado($id, $activo): bool
    {
        $id = Validador::idPositivo($id);
        $activo = Validador::booleano01($activo);
        if ($id === null || $activo === null) return false;
        if ($this->obtenerPorId($id) === null) return false;
        $stmt = $this->pdo->prepare('UPDATE perfiles SET activo = ? WHERE id = ?');
        return $stmt->execute([$activo, $id]);
    }
}
