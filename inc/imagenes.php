<?php

// inc/imagenes.php — validación de subida de imágenes de producto, separada de su almacenamiento.
// PHP puro. Solo JPEG/PNG/WebP, MIME real (finfo), máx 2 MB, nombres seguros.
// validarImagen() NO mueve nada (sirve para acumular errores de formulario antes de guardar);
// guardarImagenValidada() mueve el archivo ya validado al directorio definitivo.
// procesarImagen() se conserva por compatibilidad: valida + guarda en una sola llamada.

const IMAGEN_MAX_BYTES = 2097152;   // 2 MB

// MIME real permitido => extensión segura (no se usa la extensión original ni $_FILES['type'])
const IMAGEN_MIME_EXT = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/*
 * validarImagen(array $archivo): array [bool $ok, string|null $error, string|null $extension, string|null $tmp]
 *   $archivo: un elemento $_FILES['imagen'] (name,type,tmp_name,error,size).
 * Valida estructura, códigos UPLOAD_ERR_*, is_uploaded_file, tamaño real,
 * MIME real con finfo y getimagesize. NO mueve el archivo.
 * Si ok, $extension es la extensión segura ('jpg'|'png'|'webp') y $tmp la ruta temporal validada.
 */
function validarImagen(array $archivo): array
{
    // ---- estructura de $_FILES ----
    $requeridas = ['name', 'type', 'tmp_name', 'error', 'size'];
    foreach ($requeridas as $k) {
        if (!array_key_exists($k, $archivo)) {
            return [false, 'Estructura de archivo inválida.', null, null];
        }
    }
    if (is_array($archivo['name']) || is_array($archivo['tmp_name']) || is_array($archivo['error']) || is_array($archivo['size'])) {
        return [false, 'Estructura de archivo inválida.', null, null];
    }

    // ---- códigos UPLOAD_ERR_* ----
    $error = $archivo['error'];
    if ($error !== UPLOAD_ERR_OK) {
        return [false, mensajeUploadErr((int) $error), null, null];
    }

    // ---- subida válida ----
    $tmp = $archivo['tmp_name'];
    if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
        return [false, 'Archivo de imagen no válido.', null, null];
    }

    // ---- tamaño <= 2 MB (no confiar solo en lo que envía el navegador) ----
    $size = (int) $archivo['size'];
    $real = @filesize($tmp);
    $size = ($real !== false) ? $real : $size;   // tamaño real del temporal
    if ($size <= 0) {
        return [false, 'La imagen está vacía.', null, null];
    }
    if ($size > IMAGEN_MAX_BYTES) {
        return [false, 'La imagen supera el tamaño máximo de 2 MB.', null, null];
    }

    // ---- MIME REAL con finfo (no la extensión ni $_FILES['type']) ----
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmp) : false;
    if ($finfo) { finfo_close($finfo); }

    if ($mime === false || !isset(IMAGEN_MIME_EXT[$mime])) {
        return [false, 'Formato de imagen no permitido. Solo JPEG, PNG o WebP.', null, null];
    }

    // ---- verificar que sea una imagen válida (no solo MIME declarado) ----
    $info = @getimagesize($tmp);
    if ($info === false) {
        return [false, 'El archivo no es una imagen válida.', null, null];
    }
    $tiposValidos = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if (!isset($info[2]) || !in_array($info[2], $tiposValidos, true)) {
        return [false, 'Formato de imagen no permitido. Solo JPEG, PNG o WebP.', null, null];
    }

    return [true, null, IMAGEN_MIME_EXT[$mime], $tmp];
}

/*
 * guardarImagenValidada(string $tmp, string $directorio, string $extension): array
 *   [bool $ok, string|null $nombre, string|null $error, string|null $creado]
 * Mueve con move_uploaded_file() un temporal ya validado por validarImagen(),
 * con nombre único seguro (bin2hex + extensión del MIME real; nunca el nombre original).
 * $creado es la ruta del archivo nuevo, para @unlink SOLO de ese archivo si la BD falla.
 */
function guardarImagenValidada(string $tmp, string $directorio, string $extension): array
{
    if (!isset($extension) || !in_array($extension, IMAGEN_MIME_EXT, true)) {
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

/*
 * procesarImagen(array $archivo, string $directorio): array (compatibilidad)
 * Valida + guarda en una sola llamada. Devuelve [bool $ok, ?string $nombre, ?string $error, ?string $creado].
 */
function procesarImagen(array $archivo, string $directorio): array
{
    [$ok, $error, $extension, $tmp] = validarImagen($archivo);
    if (!$ok) {
        return [false, null, $error, null];
    }
    return guardarImagenValidada($tmp, $directorio, $extension);
}

// mensajes para los códigos UPLOAD_ERR_* de PHP
function mensajeUploadErr(int $error): string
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
