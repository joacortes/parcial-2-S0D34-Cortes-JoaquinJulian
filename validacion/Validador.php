<?php

// validacion/Validador.php — reglas básicas de validación reutilizables (Tarea 40).
// Métodos estáticos que devuelven bool (o el valor normalizado / null), pensados para
// componer validadores por formulario como ProductoValidador, que acumula errores
// por campo. Todo lo inesperado (arrays, bool, null, tipos incorrectos) se rechaza:
// ningún método lanza/errores ni hace cast silencioso de entradas inválidas.

class Validador
{
    // true si es string y tiene contenido no vacío tras trim.
    public static function noVacio($valor): bool
    {
        return is_string($valor) && trim($valor) !== '';
    }

    // true si es string y su longitud (tal cual viene) no supera $max caracteres.
    public static function longitudMaxima($valor, int $max): bool
    {
        return is_string($valor) && mb_strlen($valor, 'UTF-8') <= $max;
    }

    // true si es string y FILTER_VALIDATE_EMAIL lo acepta.
    public static function emailValido($valor): bool
    {
        return is_string($valor) && filter_var($valor, FILTER_VALIDATE_EMAIL) !== false;
    }

    // Id entero positivo estricto (sin cast silencioso): int|string numérico -> int, si no null.
    // Rechaza arrays/bool/null/floats/no numéricos/cero/negativos/desbordamientos.
    public static function idPositivo($valor): ?int
    {
        if ($valor === null || is_array($valor) || is_bool($valor)) return null;
        if (!is_int($valor) && !is_string($valor)) return null;
        $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $n === false ? null : $n;
    }

    // Entero dentro de un rango inclusivo: devuelve el int o null si no cumple.
    public static function enteroEnRango($valor, int $minimo, int $maximo): ?int
    {
        $n = self::idPositivo($valor);
        if ($n === null) return null;
        return ($n >= $minimo && $n <= $maximo) ? $n : null;
    }

    // Booleano estricto 0/1: acepta solo 0, 1, '0', '1'. Devuelve int 0/1 o null.
    public static function booleano01($valor): ?int
    {
        if ($valor === 0 || $valor === '0') return 0;
        if ($valor === 1 || $valor === '1') return 1;
        return null;
    }

    // Precio válido para DECIMAL(10,2): numérico > 0, <= 99999999.99, máx. 2 decimales,
    // sin notación científica (1e3), sin redondeo silencioso (1.999 se rechaza).
    public static function precioValido($precio): bool
    {
        if (is_bool($precio) || is_array($precio) || $precio === null) return false;
        if (!is_numeric($precio)) return false;
        if (preg_match('/[eE]/', (string) $precio)) return false;
        $n = filter_var($precio, FILTER_VALIDATE_FLOAT);
        if ($n === false || !is_finite($n)) return false;
        if ($n <= 0 || $n > 99999999.99) return false;
        if (abs($n - round($n, 2)) > 0.0000001) return false;
        return true;
    }

    // Error de contraseña nueva (alta o cambio), o null si es válida.
    // Obligatoria (string), mínimo 8 caracteres, máximo 72 BYTES (límite bcrypt:
    // más allá de 72 bytes bcrypt ignora el resto; se rechaza, nunca se recorta).
    public static function errorPassword($password): ?string
    {
        if (!is_string($password) || $password === '') {
            return 'La contraseña es obligatoria.';
        }
        if (mb_strlen($password, 'UTF-8') < 8) {
            return 'La contraseña debe tener al menos 8 caracteres.';
        }
        if (strlen($password) > 72) {
            return 'La contraseña no puede superar los 72 bytes.';
        }
        return null;
    }

    // true si ambos valores son string y coinciden exactamente (p. ej. confirmación de clave).
    public static function confirmacionCoincide($valor, $confirmacion): bool
    {
        return is_string($valor) && is_string($confirmacion) && hash_equals($valor, $confirmacion);
    }
}
