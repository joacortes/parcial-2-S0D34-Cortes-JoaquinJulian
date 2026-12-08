<?php

// servicios/CorreoServicio.php — servicio de correo reutilizable (Tarea 43).
// Modo 'log' (defecto): registra cada correo en logs/correos.log con bloqueo de
// archivo (LOCK_EX) para escrituras simultáneas seguras. Modo 'mail': mail() de PHP.
// Sin dependencias SMTP ni servicios externos. Nunca registra contraseñas, tokens ni sesiones.

class CorreoServicio
{
    private string $modo;
    private string $remitente;
    private string $archivoLog;

    public function __construct()
    {
        $config = require __DIR__ . '/../config/correo.php';
        $this->modo = isset($config['modo']) && is_string($config['modo']) ? $config['modo'] : 'log';
        $remitente = $config['remitente'] ?? 'no-reply@cityfarmac.test';
        $this->remitente = is_string($remitente) && filter_var($remitente, FILTER_VALIDATE_EMAIL) !== false
            ? $remitente
            : 'no-reply@cityfarmac.test';
        $this->archivoLog = __DIR__ . '/../logs/correos.log';
    }

    /*
     * enviar($para, $asunto, $cuerpo): bool
     * Valida el destinatario y sanitiza cabeceras (sin CR/LF) contra inyección.
     * En modo log devuelve true solo si el correo quedó registrado en el archivo.
     * Ante fallas devuelve false y deja una nota genérica en el log del servidor
     * (sin rutas internas ni datos sensibles expuestos al usuario).
     */
    public function enviar(string $para, string $asunto, string $cuerpo): bool
    {
        $para = trim($para);
        if (filter_var($para, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        // Sin saltos de línea en cabeceras: nada de inyección de headers (Bcc:, etc.).
        $asuntoLimpio = trim(str_replace(["\r", "\n"], ' ', $asunto));
        if ($asuntoLimpio === '') {
            $asuntoLimpio = '(sin asunto)';
        }

        if ($this->modo === 'mail') {
            $headers = 'From: ' . $this->remitente . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
            return @mail($para, $asuntoLimpio, $cuerpo, $headers);
        }

        // Modo log (cualquier otro valor): formato claro y a prueba de falsificaciones.
        // Cada línea del cuerpo va prefijada con "| " para que un cuerpo manipulado
        // no pueda simular un encabezado ni el separador de registros.
        $fecha = date('Y-m-d H:i:s') . ' ' . date_default_timezone_get();
        $lineas = [
            '[' . $fecha . '] Para: ' . $para . ' | De: ' . $this->remitente . ' | Asunto: ' . $asuntoLimpio,
            '<comienzo del cuerpo>',
        ];
        foreach (preg_split('/\r\n|\r|\n/', $cuerpo) as $linea) {
            $lineas[] = '| ' . $linea;
        }
        $lineas[] = '<fin del cuerpo>';
        $lineas[] = '---';
        $registro = implode("\n", $lineas) . "\n";

        $directorio = dirname($this->archivoLog);
        if (!is_dir($directorio) && !@mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            error_log('CorreoServicio: no se pudo registrar el correo.');
            return false;
        }
        $fp = @fopen($this->archivoLog, 'a');
        if ($fp === false) {
            error_log('CorreoServicio: no se pudo registrar el correo.');
            return false;
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                error_log('CorreoServicio: no se pudo registrar el correo.');
                return false;
            }
            $ok = fwrite($fp, $registro) !== false;
            fflush($fp);
            flock($fp, LOCK_UN);
            return $ok;
        } finally {
            fclose($fp);
        }
    }
}
