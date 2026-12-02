<?php
// Sirve archivos de donaciones guardados de forma persistente en MongoDB GridFS.
require_once __DIR__ . '/config/database.php';

$id = (string)($_GET['id'] ?? '');
if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
    http_response_code(404);
    exit('Archivo no encontrado.');
}

try {
    $fileId = new MongoDB\BSON\ObjectId($id);
    $bucket = $db->selectGridFSBucket(['bucketName' => 'donation_files']);
    $file = $db->selectCollection('donation_files.files')->findOne(['_id' => $fileId]);
    if ($file === null) {
        http_response_code(404);
        exit('Archivo no encontrado.');
    }

    $mime = (string)($file['metadata']['contentType'] ?? '');
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    if (!in_array($mime, $allowed, true)) {
        http_response_code(404);
        exit('Archivo no disponible.');
    }

    $stream = $bucket->openDownloadStream($fileId);
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    if ($mime === 'application/pdf') header('Content-Disposition: attachment; filename="documento.pdf"');
    if (isset($file['length'])) header('Content-Length: ' . (int)$file['length']);
    fpassthru($stream);
    fclose($stream);
} catch (Throwable $ex) {
    error_log('[RescatAlimentos] Error leyendo archivo GridFS: ' . $ex->getMessage());
    if (!headers_sent()) http_response_code(404);
    exit;
}
