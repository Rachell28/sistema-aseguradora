<?php
function guardar_documento_siniestro(array $archivo, string $documentoActual = ''): string
{
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return $documentoActual;
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir el archivo.');
    }
    if ($archivo['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('El archivo no debe superar 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($archivo['tmp_name']);
    $permitidos = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($permitidos[$mime])) {
        throw new RuntimeException('Solo se permiten PDF, JPG, PNG o WEBP.');
    }

    $dir = dirname(__DIR__) . '/uploads/siniestros';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $nombre = 'siniestro_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $permitidos[$mime];
    $destino = $dir . '/' . $nombre;
    if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
        throw new RuntimeException('No se pudo guardar el archivo.');
    }
    return 'uploads/siniestros/' . $nombre;
}
?>