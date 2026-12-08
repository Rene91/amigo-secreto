<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_user') {
        $name = trim($_POST['name'] ?? '');
        $email = trim(mb_strtolower($_POST['email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? 'owner') === 'admin' ? 'admin' : 'owner';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            flash('error', 'Datos inválidos. La contraseña debe tener al menos 6 caracteres.');
        } else {
            $exists = db()->prepare("SELECT id FROM users WHERE email=?");
            $exists->execute([$email]);
            if ($exists->fetch()) {
                flash('error', 'Ese correo ya está registrado.');
            } else {
                db()->prepare("INSERT INTO users (name,email,password_hash,role,status) VALUES (?,?,?,?, 'active')")
                  ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
                flash('ok', 'Usuario creado correctamente.');
            }
        }
        redirect('admin.php');
    }

    if ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$admin['id']) {
            flash('error', 'No puedes desactivar tu propia cuenta.');
        } else {
            $u = db()->prepare("SELECT status FROM users WHERE id=?");
            $u->execute([$id]);
            $row = $u->fetch();
            if ($row) {
                $new = $row['status'] === 'active' ? 'inactive' : 'active';
                db()->prepare("UPDATE users SET status=? WHERE id=?")->execute([$new, $id]);
                flash('ok', 'Estado actualizado.');
            }
        }
        redirect('admin.php');
    }

    if ($action === 'reset_password') {
        $id = (int)($_POST['id'] ?? 0);
        $pass = (string)($_POST['new_password'] ?? '');
        if (strlen($pass) < 6) {
            flash('error', 'La nueva contraseña debe tener al menos 6 caracteres.');
        } else {
            db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
            flash('ok', 'Contraseña actualizada.');
        }
        redirect('admin.php');
    }

    if ($action === 'delete_user') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$admin['id']) {
            flash('error', 'No puedes eliminar tu propia cuenta de administrador.');
        } else {
            $target = db()->prepare("SELECT id, role FROM users WHERE id=?");
            $target->execute([$id]);
            $row = $target->fetch();
            if (!$row) {
                flash('error', 'Usuario no encontrado.');
            } else {
                if ($row['role'] === 'admin') {
                    $adminCount = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
                    if ($adminCount <= 1) {
                        flash('error', 'No se puede eliminar el único administrador.');
                        redirect('admin.php');
                    }
                }
                db()->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
                flash('ok', 'Usuario eliminado. También se eliminaron sus grupos y datos asociados.');
            }
        }
        redirect('admin.php');
    }
}

$users = db()->query("
    SELECT u.*, (SELECT COUNT(*) FROM groups g WHERE g.owner_id = u.id) AS group_count
    FROM users u ORDER BY u.role DESC, u.created_at DESC
")->fetchAll();

$stats = [
    'users' => (int)db()->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'owners' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role='owner'")->fetchColumn(),
    'groups' => (int)db()->query("SELECT COUNT(*) FROM groups")->fetchColumn(),
];
require __DIR__ . '/../vista/admin.php';
