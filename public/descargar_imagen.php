<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelo/GrupoModelo.php';

$token = trim($_GET['token'] ?? '');
$group = grupo_por_token($token);
if (!$group) {
    http_response_code(404);
    die('Juego no encontrado.');
}

if (empty($group['image_path'])) {
    http_response_code(404);
    die('Este juego no tiene imagen.');
}

$file = __DIR__ . '/' . $group['image_path'];
if (!is_file($file)) {
    http_response_code(404);
    die('Imagen no encontrada.');
}

$mime = mime_content_type($file) ?: 'application/octet-stream';
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="imagen_juego.' . $ext . '"');
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
