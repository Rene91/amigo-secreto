<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelo/ParticipanteModelo.php';
$user = require_login();

$groupId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM groups WHERE id = ?");
$stmt->execute([$groupId]);
$group = $stmt->fetch();
if (!$group) {
    http_response_code(404);
    die('Grupo no encontrado.');
}
if ($user['role'] !== 'admin' && (int)$group['owner_id'] !== (int)$user['id']) {
    http_response_code(403);
    die('Acceso denegado.');
}

function group_join_url(array $group): string {
    return base_url() . '/join.php?token=' . $group['join_token'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_group') {
        $name = trim($_POST['name'] ?? '');
        $description = descripcion_guardar(trim($_POST['description'] ?? ''));
        $reg_deadline = trim($_POST['reg_deadline'] ?? '');
        $draw_date = trim($_POST['draw_date'] ?? '');
        $approval_mode = ($_POST['approval_mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
        $regTs = $reg_deadline !== '' ? strtotime(str_replace('T', ' ', $reg_deadline) . (strlen($reg_deadline) === 16 ? ':00' : '')) : false;
        $drawTs = $draw_date !== '' ? strtotime(str_replace('T', ' ', $draw_date) . (strlen($draw_date) === 16 ? ':00' : '')) : false;
        if ($name === '' || $reg_deadline === '') {
            flash('error', 'Nombre y fecha límite son obligatorios.');
        } elseif ($regTs === false) {
            flash('error', 'La fecha límite de registro no es válida.');
        } elseif ($draw_date !== '' && $drawTs === false) {
            flash('error', 'La fecha del sorteo no es válida.');
        } elseif ($draw_date !== '' && $drawTs < $regTs) {
            flash('error', 'La fecha/hora del sorteo debe ser mayor o igual a la fecha límite de registro.');
        } else {
            $imagePath = $group['image_path'];
            if (!empty($_POST['remove_image']) && $imagePath) {
                $old = UPLOAD_DIR . '/' . basename($imagePath);
                if (is_file($old)) @unlink($old);
                $imagePath = null;
            }
            if (!empty($_FILES['image']['name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                $mime = mime_content_type($_FILES['image']['tmp_name']);
                if (isset($allowed[$mime]) && ($_FILES['image']['size'] ?? 0) <= 2 * 1024 * 1024) {
                    $fname = 'grp_' . date('Ymd_His') . '_' . token(4) . '.' . $allowed[$mime];
                    if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . '/' . $fname)) {
                        if ($imagePath) { $old = UPLOAD_DIR . '/' . basename($imagePath); if (is_file($old)) @unlink($old); }
                        $imagePath = 'uploads/' . $fname;
                    }
                } else {
                    flash('error', 'Imagen inválida (JPG/PNG/GIF/WEBP, máx 2 MB).');
                    redirect('group.php?id=' . $groupId);
                }
            }
            db()->prepare("UPDATE groups SET name=?, description=?, image_path=?, reg_deadline=?, draw_date=?, approval_mode=? WHERE id=?")
              ->execute([
                  $name,
                  $description,
                  $imagePath,
                  str_replace('T', ' ', $reg_deadline) . (strlen($reg_deadline) === 16 ? ':00' : ''),
                  $draw_date !== '' ? (str_replace('T', ' ', $draw_date) . (strlen($draw_date) === 16 ? ':00' : '')) : null,
                  $approval_mode,
                  $groupId
              ]);
            flash('ok', 'Configuración actualizada.');
        }
        redirect('group.php?id=' . $groupId);
    }

    if ($action === 'member_status') {
        $memberId = (int)($_POST['member_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        if (in_array($newStatus, ['approved', 'rejected', 'pending'], true)) {
            if ((int)$group['draw_done'] === 1) {
                flash('error', 'No puedes cambiar participantes después del sorteo. Reinicia el sorteo primero.');
            } else {
                db()->prepare("UPDATE members SET status=? WHERE id=? AND group_id=?")->execute([$newStatus, $memberId, $groupId]);
                flash('ok', 'Participante actualizado.');
            }
        }
        redirect('group.php?id=' . $groupId);
    }

    if ($action === 'delete_member') {
        $memberId = (int)($_POST['member_id'] ?? 0);
        if ((int)$group['draw_done'] === 1) {
            flash('error', 'No puedes eliminar participantes después del sorteo. Reinicia el sorteo primero.');
        } else {
            db()->prepare("DELETE FROM members WHERE id=? AND group_id=?")->execute([$memberId, $groupId]);
            flash('ok', 'Participante eliminado.');
        }
        redirect('group.php?id=' . $groupId);
    }

    if ($action === 'run_draw') {
        if ((int)$group['draw_done'] === 1) {
            flash('error', 'El sorteo ya fue realizado.');
            redirect('group.php?id=' . $groupId);
        }
        $members = db()->prepare("SELECT id, display_name FROM members WHERE group_id=? AND status='approved' ORDER BY id");
        $members->execute([$groupId]);
        $members = $members->fetchAll();
        if (count($members) < 2) {
            flash('error', 'Se necesitan al menos 2 participantes aprobados para realizar el sorteo.');
            redirect('group.php?id=' . $groupId);
        }

        $ids = array_column($members, 'id');
        try {
            $receivers = sorteo_generar_receptores($ids);
        } catch (RuntimeException $e) {
            flash('error', 'No se pudo generar un sorteo válido. Intenta nuevamente.');
            redirect('group.php?id=' . $groupId);
        }

        try {
            sorteo_guardar($groupId, $ids, $receivers);
            flash('ok', '¡Sorteo realizado con éxito! Los participantes ya pueden ver su amigo secreto.');
        } catch (Throwable $e) {
            flash('error', 'Error al guardar el sorteo: ' . $e->getMessage());
        }
        redirect('group.php?id=' . $groupId);
    }

    if ($action === 'reset_draw') {
        try {
            sorteo_reiniciar($groupId);
            flash('ok', 'Sorteo reiniciado. Puedes volver a realizarlo.');
        } catch (Throwable $e) {
            flash('error', 'No se pudo reiniciar el sorteo.');
        }
        redirect('group.php?id=' . $groupId);
    }

    if ($action === 'delete_group') {
        // delete image
        if (!empty($group['image_path'])) {
            $old = UPLOAD_DIR . '/' . basename($group['image_path']);
            if (is_file($old)) @unlink($old);
        }
        db()->prepare("DELETE FROM groups WHERE id=?")->execute([$groupId]);
        flash('ok', 'Grupo eliminado.');
        redirect('dashboard.php');
    }
}

// reload group after updates
$stmt = db()->prepare("SELECT * FROM groups WHERE id = ?");
$stmt->execute([$groupId]);
$group = $stmt->fetch();

$membersStmt = db()->prepare("SELECT * FROM members WHERE group_id=? ORDER BY created_at ASC, id ASC");
$membersStmt->execute([$groupId]);
$members = $membersStmt->fetchAll();

$approvedCount = 0; $pendingCount = 0; $rejectedCount = 0;
foreach ($members as $m) {
    if ($m['status'] === 'approved') $approvedCount++;
    elseif ($m['status'] === 'pending') $pendingCount++;
    elseif ($m['status'] === 'rejected') $rejectedCount++;
}

$assignmentsStmt = db()->prepare("
    SELECT a.*, g.display_name AS giver_name, g.cedula AS giver_cedula, r.display_name AS receiver_name, r.cedula AS receiver_cedula
    FROM assignments a
    JOIN members g ON g.id = a.giver_member_id
    JOIN members r ON r.id = a.receiver_member_id
    WHERE a.group_id = ?
    ORDER BY g.display_name
");
$assignmentsStmt->execute([$groupId]);
$assignments = $assignmentsStmt->fetchAll();

$joinUrl = group_join_url($group);
$deadlinePast = $group['reg_deadline'] && strtotime($group['reg_deadline']) < time();
$drawDatePast = $group['draw_date'] && strtotime($group['draw_date']) < time();
require __DIR__ . '/../vista/grupo.php';
