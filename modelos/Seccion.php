<?php

// modelos/Seccion.php — acceso a datos de `secciones` y `perfil_seccion` (Instancia 3).
// PDO + consultas preparadas. Las claves de sección son exactamente:
// productos, categorias, marcas, comentarios, usuarios, perfiles.

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../validacion/Validador.php';

class Seccion
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = database();
    }

    // Todas las secciones existentes, por id.
    public function obtenerTodas(): array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre, clave FROM secciones ORDER BY id');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una sección por id, o null si no existe / id inválido.
    public function obtenerPorId($id): ?array
    {
        $id = Validador::idPositivo($id);
        if ($id === null) return null;
        $stmt = $this->pdo->prepare('SELECT id, nombre, clave FROM secciones WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $s = $stmt->fetch(PDO::FETCH_ASSOC);
        return $s === false ? null : $s;
    }

    // Una sección por su clave estable, o null si no existe / clave vacía.
    public function obtenerPorClave($clave): ?array
    {
        if (!is_string($clave) || trim($clave) === '') return null;
        $stmt = $this->pdo->prepare('SELECT id, nombre, clave FROM secciones WHERE clave = ? LIMIT 1');
        $stmt->execute([$clave]);
        $s = $stmt->fetch(PDO::FETCH_ASSOC);
        return $s === false ? null : $s;
    }

    // Secciones permitidas para un perfil (filas id/nombre/clave), por id de sección.
    public function obtenerPorPerfil($perfilId): array
    {
        $perfilId = Validador::idPositivo($perfilId);
        if ($perfilId === null) return [];
        $stmt = $this->pdo->prepare(
            'SELECT s.id, s.nombre, s.clave
             FROM perfil_seccion ps JOIN secciones s ON s.id = ps.seccion_id
             WHERE ps.perfil_id = ? ORDER BY s.id'
        );
        $stmt->execute([$perfilId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Solo las claves permitidas para un perfil (p. ej. ['comentarios']).
    public function clavesDePerfil($perfilId): array
    {
        return array_map(
            static fn(array $s): string => (string) $s['clave'],
            $this->obtenerPorPerfil($perfilId)
        );
    }

    // ¿El perfil tiene permiso sobre la sección $clave?
    public function tienePermiso($perfilId, $clave): bool
    {
        return in_array($clave, $this->clavesDePerfil($perfilId), true);
    }

    /*
     * Reemplaza TODOS los permisos de un perfil por $seccionIds (ya validados y
     * sin duplicados). Borra solo las filas de perfil_seccion de ESE perfil
     * (DELETE preparado, autorizado para esta gestión) y vuelve a insertar.
     * Pensado para correr DENTRO de la transacción del llamador
     * (GestionAdministracion::proteger): si algo falla, todo se revierte.
     */
    public function reemplazarPorPerfil($perfilId, array $seccionIds): bool
    {
        $perfilId = Validador::idPositivo($perfilId);
        if ($perfilId === null) return false;
        $del = $this->pdo->prepare('DELETE FROM perfil_seccion WHERE perfil_id = ?');
        $del->execute([$perfilId]);
        $ins = $this->pdo->prepare('INSERT INTO perfil_seccion (perfil_id, seccion_id) VALUES (?, ?)');
        foreach ($seccionIds as $seccionId) {
            $seccionId = Validador::idPositivo($seccionId);
            if ($seccionId === null) return false;
            $ins->execute([$perfilId, $seccionId]);
        }
        return true;
    }
}
