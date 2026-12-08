<?php

// servicios/ComentarioServicio.php — regla de negocio de comentarios públicos (Tarea 43).
// Límite: máximo 1 comentario por IP por DÍA CALENDARIO (global a todo el sitio,
// pendientes y aprobados cuentan), en la zona horaria de la aplicación
// (America/Argentina/Buenos_Aires vía config/entorno.php).
//
// CONCURRENCIA: la comprobación y el alta corren en UNA transacción SERIALIZABLE
// (contarPorIpEnIntervalo + crearPendiente sobre la misma conexión PDO). Dos
// requests simultáneos de la misma IP no pueden pasar ambos: el segundo cuenta
// el primero ya commiteado, o la serialización lo bloquea/reintenta. Ante
// deadlock/error de serialización (1213/1205/40001) se reintenta hasta 3 veces.
// La fecha guardada y el intervalo consultado salen del mismo reloj PHP:
// [hoy 00:00:00, mañana 00:00:00) en la zona de la app, contra la columna
// DATETIME tal como quedó almacenada. Sin UNIQUE nuevo: los históricos no se tocan.

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../modelos/Comentario.php';
require_once __DIR__ . '/../validacion/Validador.php';

class ComentarioServicio
{
    public const GUARDADO = 'guardado';
    public const LIMITE_DIARIO = 'limite_diario';

    private Comentario $comentarios;

    public function __construct()
    {
        $this->comentarios = new Comentario();
    }

    // Normaliza una IP (IPv4/IPv6) a su forma canónica; '' si no es válida.
    // Sin inet_ntop/AF_INETEN: esas constantes no existen en todos los sistemas
    // (en Windows dan Error), así que el IPv6 se formatea a mano desde inet_pton.
    public static function normalizarIp($ip): string
    {
        if (!is_string($ip)) return '';
        $ip = trim($ip);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $ip;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return '';
        }
        $packed = @inet_pton($ip);
        if ($packed === false || strlen($packed) !== 16) {
            return $ip; // ya validada por filter_var
        }
        $grupos = array_values(unpack('n8', $packed));
        // Racha de ceros más larga (para comprimir con ::), solo si tiene >= 2 grupos.
        $mejorInicio = -1; $mejorLargo = 0; $inicio = -1; $largo = 0;
        foreach ($grupos as $i => $g) {
            if ($g === 0) {
                if ($inicio === -1) { $inicio = $i; $largo = 1; } else { $largo++; }
                if ($largo > $mejorLargo) { $mejorLargo = $largo; $mejorInicio = $inicio; }
            } else {
                $inicio = -1; $largo = 0;
            }
        }
        $hex = array_map(static fn(int $g): string => dechex($g), $grupos);
        if ($mejorLargo < 2) {
            return implode(':', $hex);
        }
        $izq = implode(':', array_slice($hex, 0, $mejorInicio));
        $der = implode(':', array_slice($hex, $mejorInicio + $mejorLargo));
        return ($izq === '' ? '' : $izq) . '::' . ($der === '' ? '' : $der);
    }

    /*
     * registrarPendiente($productoId, $email, $comentario, $ranking, $ipRemota): string
     * Devuelve self::GUARDADO si quedó pendiente, o self::LIMITE_DIARIO si esa IP
     * ya comentó hoy. La IP debe venir de $_SERVER['REMOTE_ADDR'] (el controlador
     * jamás acepta una IP del POST ni cabeceras X-Forwarded-For).
     */
    public function registrarPendiente($productoId, $email, $comentario, $ranking, $ipRemota): string
    {
        $productoId = Validador::idPositivo($productoId);
        $ranking = Validador::enteroEnRango($ranking, 1, 5);
        $ip = self::normalizarIp($ipRemota);
        if ($ip === '') {
            $ip = '0.0.0.0'; // REMOTE_ADDR ausente/inválido (p. ej. CLI): límite igual aplica
        }

        $zona = new DateTimeZone(date_default_timezone_get());
        $hoy = new DateTimeImmutable('today', $zona);
        $desde = $hoy->format('Y-m-d H:i:s');
        $hasta = $hoy->modify('+1 day')->format('Y-m-d H:i:s');
        $ahora = (new DateTimeImmutable('now', $zona))->format('Y-m-d H:i:s');

        $pdo = database();
        $intentos = 0;
        while (true) {
            $intentos++;
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            $pdo->beginTransaction();
            try {
                $yaComento = $this->comentarios->contarPorIpEnIntervalo($ip, $desde, $hasta) > 0;
                if ($yaComento) {
                    $pdo->rollBack();
                    return self::LIMITE_DIARIO;
                }
                $ok = $this->comentarios->crearPendiente($productoId, $email, $comentario, $ranking, $ip, $ahora);
                $pdo->commit();
                return $ok ? self::GUARDADO : self::LIMITE_DIARIO;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $codigo = (string) $e->getCode();
                $esConflicto = in_array($codigo, ['40001', '1213', '1205'], true)
                    || str_contains($e->getMessage(), '1213') || str_contains($e->getMessage(), '1205');
                if ($esConflicto && $intentos < 3) {
                    usleep(50000 * $intentos); // pausa breve antes de reintentar la transacción
                    continue;
                }
                throw $e;
            }
        }
    }
}
