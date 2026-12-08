<?php
require_once __DIR__ . '/../config/config.php';

if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u || !password_verify($pass, $u['password_hash'])) {
        $error = 'Correo o contraseña incorrectos.';
    } elseif ($u['status'] !== 'active') {
        $error = 'Tu cuenta está inactiva. Contacta al administrador.';
    } else {
        $_SESSION['user'] = [
            'id' => (int)$u['id'],
            'name' => $u['name'],
            'email' => $u['email'],
            'role' => $u['role'],
        ];
        redirect($u['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
    }
}
require __DIR__ . '/../vista/login.php';
