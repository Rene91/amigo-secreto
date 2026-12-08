<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelo/GrupoModelo.php';
require_once __DIR__ . '/../modelo/ParticipanteModelo.php';

$type = $_GET['type'] ?? '';
$format = strtolower($_GET['format'] ?? 'img'); // img | txt

function ttf_font(): ?string {
    $candidates = [
        'C:/Windows/Fonts/segoeui.ttf',
        'C:/Windows/Fonts/arial.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
    ];
    foreach ($candidates as $f) { if (is_file($f)) return $f; }
    return null;
}

function text_width(string $text, ?string $font, int $size): int {
    if ($font) {
        $b = imagettfbbox($size, 0, $font, $text);
        return max(0, $b[2] - $b[0]);
    }
    return strlen($text) * imagefontwidth(5);
}

function wrap_text(string $text, ?string $font, int $size, int $maxWidth): array {
    $words = preg_split('/\s+/u', trim($text)) ?: [''];
    $out = []; $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        if (text_width($candidate, $font, $size) <= $maxWidth || $line === '') {
            $line = $candidate;
        } else {
            $out[] = $line;
            $line = $word;
        }
    }
    if ($line !== '') $out[] = $line;
    // hard-break very long tokens (URLs)
    $final = [];
    foreach ($out as $l) {
        if (text_width($l, $font, $size) <= $maxWidth) { $final[] = $l; continue; }
        $chunk = '';
        foreach (preg_split('//u', $l, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            if (text_width($chunk . $ch, $font, $size) > $maxWidth && $chunk !== '') {
                $final[] = $chunk; $chunk = $ch;
            } else { $chunk .= $ch; }
        }
        if ($chunk !== '') $final[] = $chunk;
    }
    return $final ?: [''];
}

function draw_text($im, int $x, int $y, string $text, ?string $font, int $size, int $color): int {
    if ($font) {
        imagettftext($im, $size, 0, $x, $y + $size, $color, $font, $text);
        return text_width($text, $font, $size);
    }
    imagestring($im, 5, $x, $y, $text, $color);
    return text_width($text, $font, $size);
}

function ticket_image_path(array $group): ?string {
    if (empty($group['image_path'])) return null;
    $rel = str_replace('\\', '/', (string)$group['image_path']);
    $candidates = [
        __DIR__ . '/' . ltrim($rel, '/'),
        UPLOAD_DIR . '/' . basename($rel),
    ];
    if (strpos($rel, 'data/uploads/') === 0) {
        $candidates[] = __DIR__ . '/' . substr($rel, strlen('data/'));
    }
    foreach ($candidates as $file) {
        if (is_file($file)) return $file;
    }
    return null;
}

function render_png(array $lines, string $title, ?string $imagePath, string $downloadName): void {
    $font = ttf_font();
    $width = 900;
    $left = 40;
    $labelW = 210;
    $maxTextW = $width - $left * 2 - $labelW - 20;
    $headerH = 140;
    $bodyTop = $headerH + 82;
    $footerH = 100;

    // Calculamos la altura de cada fila antes de crear la imagen.
    $prepared = [];
    $bodyHeight = 0;
    foreach ($lines as $label => $value) {
        if ($value === '---') {
            $prepared[] = ['separator' => true, 'height' => 26];
            $bodyHeight += 26;
            continue;
        }
        $isCode = stripos((string)$label, 'codigo') !== false || stripos((string)$label, 'código') !== false;
        $size = $isCode ? 21 : 15;
        $valueLines = wrap_text((string)$value, $font, $size, $maxTextW);
        $labelLines = wrap_text((string)$label, $font, 14, $labelW - 22);
        $valueH = max(1, count($valueLines)) * ($size + 7) - 7;
        $labelH = max(1, count($labelLines)) * 21 - 7;
        $rowHeight = max(48, max($valueH, $labelH) + 24);
        $prepared[] = [
            'separator' => false,
            'label' => $label,
            'lines' => $valueLines,
            'label_lines' => $labelLines,
            'size' => $size,
            'is_code' => $isCode,
            'height' => $rowHeight,
        ];
        $bodyHeight += $rowHeight;
    }

    $height = max(620, $bodyTop + $bodyHeight + $footerH);
    $im = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($im, 255, 255, 255);
    $green = imagecolorallocate($im, 0, 166, 81);
    $darkGreen = imagecolorallocate($im, 0, 120, 60);
    $ink = imagecolorallocate($im, 31, 41, 55);
    $muted = imagecolorallocate($im, 107, 114, 128);
    $light = imagecolorallocate($im, 243, 247, 245);
    $lineColor = imagecolorallocate($im, 229, 231, 235);
    $paleGreen = imagecolorallocate($im, 187, 247, 208);

    imagefill($im, 0, 0, $white);
    imagefilledrectangle($im, 0, 0, $width, $headerH, $darkGreen);
    imagefilledrectangle($im, 0, $headerH, $width, $headerH + 6, $green);

    // Miniatura del juego en la cabecera, sin deformar la imagen.
    if ($imagePath && is_file($imagePath)) {
        $mime = mime_content_type($imagePath) ?: '';
        $src = null;
        if (strpos($mime, 'jpeg') !== false) $src = @imagecreatefromjpeg($imagePath);
        elseif (strpos($mime, 'png') !== false) $src = @imagecreatefrompng($imagePath);
        elseif (strpos($mime, 'gif') !== false) $src = @imagecreatefromgif($imagePath);
        elseif (function_exists('imagecreatefromwebp') && strpos($mime, 'webp') !== false) $src = @imagecreatefromwebp($imagePath);
        if ($src) {
            $boxW = 210; $boxH = 112;
            $iw = imagesx($src); $ih = imagesy($src);
            $scale = min($boxW / max(1, $iw), $boxH / max(1, $ih));
            $nw = max(1, (int)round($iw * $scale));
            $nh = max(1, (int)round($ih * $scale));
            $dstX = $width - $boxW - 30 + (int)(($boxW - $nw) / 2);
            $dstY = 14 + (int)(($boxH - $nh) / 2);
            imagecopyresampled($im, $src, $dstX, $dstY, 0, 0, $nw, $nh, $iw, $ih);
            imagedestroy($src);
        }
    }

    draw_text($im, $left, 26, 'AMIGO SECRETO', $font, 30, $white);
    draw_text($im, $left, 68, 'Ticket generado por R3G Systems', $font, 15, $paleGreen);
    draw_text($im, $left, 93, 'Guarda este archivo: contiene tu código de acceso.', $font, 13, $paleGreen);
    draw_text($im, $left, $bodyTop - 34, $title, $font, 22, $ink);

    $y = $bodyTop;
    foreach ($prepared as $row) {
        if (!empty($row['separator'])) {
            imageline($im, $left, $y + 10, $width - $left, $y + 10, $lineColor);
            $y += (int)$row['height'];
            continue;
        }
        imagefilledrectangle($im, $left, $y, $width - $left, $y + (int)$row['height'] - 8, $light);

        $labelY = $y + 12;
        foreach ($row['label_lines'] as $labelLine) {
            draw_text($im, $left + 12, $labelY, $labelLine, $font, 14, $muted);
            $labelY += 21;
        }

        $valueY = $y + 12;
        foreach ($row['lines'] as $line) {
            draw_text($im, $left + $labelW, $valueY, $line, $font, (int)$row['size'], $row['is_code'] ? $darkGreen : $ink);
            $valueY += (int)$row['size'] + 7;
        }
        $y += (int)$row['height'];
    }

    $footerY = $height - 76;
    imageline($im, $left, $footerY - 18, $width - $left, $footerY - 18, $lineColor);
    draw_text($im, $left, $footerY, 'Producto desarrollado por R3G Systems - www.r3gsystems.com', $font, 14, $green);
    draw_text($im, $left, $footerY + 25, 'Necesitarás tu código de acceso para consultar tu amigo secreto.', $font, 12, $muted);

    header('Content-Type: image/png');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    imagepng($im);
    imagedestroy($im);
    exit;
}

function render_txt(array $lines, string $title, string $downloadName): void {
    $content = "========================================\r\n";
    $content .= "          AMIGO SECRETO - TICKET\r\n";
    $content .= "========================================\r\n";
    $content .= $title . "\r\n";
    foreach ($lines as $k => $v) {
        if ($v === '---') { $content .= "----------------------------------------\r\n"; continue; }
        $content .= str_pad((string)$k, 18, ' ', STR_PAD_RIGHT) . ': ' . $v . "\r\n";
    }
    $content .= "========================================\r\n";
    $content .= "Producto desarrollado por R3G Systems\r\n";
    $content .= "www.r3gsystems.com\r\n";
    $content = "\xEF\xBB\xBF" . $content;
    header('Content-Type: text/plain; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . strlen($content));
    echo $content;
    exit;
}

function finish(array $lines, string $title, ?string $imagePath, string $baseName, string $format): void {
    $safe = preg_replace('/[^A-Za-z0-9_-]+/', '_', $baseName) ?: 'ticket';
    if ($format === 'txt') {
        render_txt($lines, $title, $safe . '.txt');
    }
    render_png($lines, $title, $imagePath, $safe . '.png');
}

if ($type === 'admin') {
    $user = require_login();
    $memberId = (int)($_GET['member_id'] ?? 0);
    $groupId = (int)($_GET['group_id'] ?? 0);
    $group = grupo_por_id($groupId);
    if (!$group) { http_response_code(404); die('Grupo no encontrado.'); }
    if ($user['role'] !== 'admin' && (int)$group['owner_id'] !== (int)$user['id']) { http_response_code(403); die('Acceso denegado.'); }
    $member = miembro_por_id($groupId, $memberId);
    if (!$member) { http_response_code(404); die('Participante no encontrado.'); }

    $lines = [
        'Juego' => $group['name'],
        'Participante' => $member['display_name'],
        'Identificacion' => $member['cedula'],
        'Codigo de acceso' => $member['access_code'] ?? '',
        'Estado' => $member['status'],
        'Registrado' => $member['created_at'],
        '---' => '---',
        'Enlace' => base_url() . '/join.php?token=' . $group['join_token'],
    ];
    finish($lines, 'Ticket del participante', ticket_image_path($group), 'ticket_' . $member['display_name'], $format);
}

if ($type === 'registro' || $type === 'resultado') {
    $token = trim($_GET['token'] ?? '');
    $code = strtoupper(trim($_GET['code'] ?? ''));
    $group = grupo_por_token($token);
    if (!$group) { http_response_code(404); die('Juego no encontrado.'); }

    $stmt = db()->prepare("SELECT * FROM members WHERE group_id=? AND UPPER(access_code)=? LIMIT 1");
    $stmt->execute([(int)$group['id'], $code]);
    $member = $stmt->fetch();
    if (!$member) { http_response_code(404); die('Participante no encontrado con ese código.'); }

    $lines = [
        'Juego' => $group['name'],
        'Participante' => $member['display_name'],
        'Identificacion' => $member['cedula'],
        'Codigo de acceso' => $member['access_code'] ?? '',
        'Fecha registro' => $member['created_at'],
        '---' => '---',
        'Enlace' => base_url() . '/join.php?token=' . $group['join_token'],
    ];

    $title = 'Ticket de registro';
    if ($type === 'resultado') {
        $as = asignacion_para_miembro((int)$group['id'], (int)$member['id']);
        $lines['Tu amigo secreto'] = $as ? $as['receiver_name'] : '(aun no asignado)';
        if ($as) $lines['ID amigo secreto'] = $as['receiver_cedula'];
        $title = 'Tu amigo secreto';
    }

    $suffix = $type === 'resultado' ? '_resultado' : '_registro';
    finish($lines, $title, ticket_image_path($group), 'ticket_' . $member['display_name'] . $suffix, $format);
}

http_response_code(400);
echo 'Solicitud inválida.';
