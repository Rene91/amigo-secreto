<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
if ($user['role'] === 'admin' && !isset($_GET['view'])) {
    // Admin can still use dashboard via ?view=1, but default to admin panel
    // (they also have link in nav)
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'create_group') {
        $name = trim($_POST['name'] ?? '');
        $description = descripcion_guardar(trim($_POST['description'] ?? ''));
        $reg_deadline = trim($_POST['reg_deadline'] ?? '');
        $draw_date = trim($_POST['draw_date'] ?? '');
        $approval_mode = ($_POST['approval_mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';

        $regTs = $reg_deadline !== '' ? strtotime(str_replace('T', ' ', $reg_deadline) . ':00') : false;
        $drawTs = $draw_date !== '' ? strtotime(str_replace('T', ' ', $draw_date) . ':00') : false;
        if ($name === '') {
            $error = 'El nombre del juego es obligatorio.';
        } elseif ($reg_deadline === '' || $regTs === false) {
            $error = 'Debes indicar una fecha límite de registro válida.';
        } elseif ($regTs <= time()) {
            $error = 'La fecha límite de registro debe ser mayor a la fecha actual.';
        } elseif ($draw_date !== '' && $drawTs === false) {
            $error = 'La fecha del sorteo no es válida.';
        } elseif ($draw_date !== '' && $drawTs < $regTs) {
            $error = 'La fecha/hora del sorteo debe ser mayor o igual a la fecha límite de registro.';
        } else {
            $imagePath = null;
            if (!empty($_FILES['image']['name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                $mime = mime_content_type($_FILES['image']['tmp_name']);
                if (isset($allowed[$mime]) && ($_FILES['image']['size'] ?? 0) <= 2 * 1024 * 1024) {
                    $fname = 'grp_' . date('Ymd_His') . '_' . token(4) . '.' . $allowed[$mime];
                    if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . '/' . $fname)) {
                        $imagePath = 'uploads/' . $fname;
                    }
                } else {
                    $error = 'La imagen debe ser JPG, PNG, GIF o WEBP y pesar máximo 2 MB.';
                }
            }

            if ($error === '') {
                $joinToken = token(8);
                $stmt = db()->prepare("INSERT INTO groups (owner_id,name,description,image_path,join_token,reg_deadline,draw_date,approval_mode) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([
                    $user['id'],
                    $name,
                    $description,
                    $imagePath,
                    $joinToken,
                    str_replace('T', ' ', $reg_deadline) . ':00',
                    $draw_date !== '' ? (str_replace('T', ' ', $draw_date) . ':00') : null,
                    $approval_mode
                ]);
                $newId = (int)db()->lastInsertId();
                flash('ok', 'Grupo creado. Comparte el enlace de registro con tu grupo.');
                redirect('group.php?id=' . $newId);
            }
        }
    }
}

$stmt = db()->prepare("
    SELECT g.*,
      (SELECT COUNT(*) FROM members m WHERE m.group_id=g.id) AS total_members,
      (SELECT COUNT(*) FROM members m WHERE m.group_id=g.id AND m.status='approved') AS approved_members,
      (SELECT COUNT(*) FROM members m WHERE m.group_id=g.id AND m.status='pending') AS pending_members
    FROM groups g WHERE g.owner_id = ? ORDER BY g.created_at DESC
");
$stmt->execute([$user['id']]);
$groups = $stmt->fetchAll();
require __DIR__ . '/../vista/dashboard.php';
