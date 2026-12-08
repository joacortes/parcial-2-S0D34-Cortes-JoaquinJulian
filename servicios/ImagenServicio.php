<?php

// servicios/ImagenServicio.php — validación y almacenamiento de imágenes (Tarea 44).
// Trasladado desde inc/imagenes.php sin cambiar su comportamiento:
// PHP puro, solo JPEG/PNG/WebP, MIME real (finfo) + getimagesize, máx. 2 MB,
// nombres aleatorios seguros. validarImagen() NO mueve nada (para acumular
// errores de formulario); guardarImagenValidada() mueve solo si todo es válido.

class ImagenServicio
{
    public const MAX_BYTES = 2097152;   // 2 MB

    // MIME real permitido => extensión segura (nunca la del archivo original).
    private const MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /*
     * validarImagen(array $archivo): [bool $ok, ?string $error, ?string $extension, ?string $tmp]
     * $archivo: un elemento $_FILES['imagen']. No mueve el archivo.
     */
    public static function validarImagen(array $archivo): array
    {
        $requeridas = ['name', 'type', 'tmp_name', 'error', 'size'];
        foreach ($requeridas as $k) {
            if (!array_key_exists($k, $archivo)) {
                return [false, 'Estructura de archivo inválida.', null, null];
            }
        }
        if (is_array($archivo['name']) || is_array($archivo['tmp_name']) || is_array($archivo['error']) || is_array($archivo['size'])) {
            return [false, 'Estructura de archivo inválida.', null, null];
        }

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return [false, self::mensajeUploadErr((int) $archivo['error']), null, null];
        }

        $tmp = $archivo['tmp_name'];
        if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
            return [false, 'Archivo de imagen no válido.', null, null];
        }

        $size = (int) $archivo['size'];
        $real = @filesize($tmp);
        $size = ($real !== false) ? $real : $size;
        if ($size <= 0) {
            return [false, 'La imagen está vacía.', null, null];
        }
        if ($size > self::MAX_BYTES) {
            return [false, 'La imagen supera el tamaño máximo de 2 MB.', null, null];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmp) : false;
        if ($finfo) finfo_close($finfo);

        if ($mime === false || !isset(self::MIME_EXT[$mime])) {
            return [false, 'Formato de imagen no permitido. Solo JPEG, PNG o WebP.', null, null];
        }

        $info = @getimagesize($tmp);
        if ($info === false) {
            return [false, 'El archivo no es una imagen válida.', null, null];
        }
        $tiposValidos = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (!isset($info[2]) || !in_array($info[2], $tiposValidos, true)) {
            return [false, 'Formato de imagen no permitido. Solo JPEG, PNG o WebP.', null, null];
        }

        return [true, null, self::MIME_EXT[$mime], $tmp];
    }

    /*
     * guardarImagenValidada(string $tmp, string $directorio, string $extension):
     *   [bool $ok, ?string $nombre, ?string $error, ?string $creado]
     * Mueve con move_uploaded_file() un temporal YA validado. $creado es la ruta
     * del archivo nuevo, para @unlink SOLO de ese archivo si la BD falla luego.
     */
    public static function guardarImagenValidada(string $tmp, string $directorio, string $extension): array
    {
        if (!in_array($extension, self::MIME_EXT, true)) {
            return [false, null, 'Formato de imagen no permitido. Solo JPEG, PNG o WebP.', null];
        }
        $nombre = bin2hex(random_bytes(16)) . '.' . $extension;
        $destino = rtrim($directorio, '/\\') . DIRECTORY_SEPARATOR . $nombre;
        if (!@move_uploaded_file($tmp, $destino)) {
            return [false, null, 'No se pudo guardar la imagen en el servidor.', null];
        }
        @chmod($destino, 0644);
        return [true, $nombre, null, $destino];
    }

    // Compatibilidad: valida + guarda en una sola llamada (mismo contrato histórico).
    public static function procesarImagen(array $archivo, string $directorio): array
    {
        [$ok, $error, $extension, $tmp] = self::validarImagen($archivo);
        if (!$ok) {
            return [false, null, $error, null];
        }
        return self::guardarImagenValidada($tmp, $directorio, $extension);
    }

    private static function mensajeUploadErr(int $error): string
    {
        switch ($error) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'La imagen supera el tamaño máximo permitido (2 MB).';
            case UPLOAD_ERR_PARTIAL:
                return 'La imagen se subió de forma incompleta.';
            case UPLOAD_ERR_NO_FILE:
                return 'No se seleccionó ninguna imagen.';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Falta el directorio temporal del servidor.';
            case UPLOAD_ERR_CANT_WRITE:
                return 'No se pudo escribir la imagen en el servidor.';
            case UPLOAD_ERR_EXTENSION:
                return 'La subida fue detenida por una extensión de PHP.';
            default:
                return 'Error al subir la imagen.';
        }
    }
}
