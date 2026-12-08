<?php
require_once __DIR__ . '/../config/config.php';
if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
}

$error = '';
$ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = trim(mb_strtolower($_POST['email'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');

    if ($name === '' || $email === '' || $pass === '') {
        $error = 'Completa todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo no es válido.';
    } elseif (strlen($pass) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($pass !== $pass2) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $exists = db()->prepare("SELECT id FROM users WHERE email = ?");
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $error = 'Ya existe una cuenta con ese correo.';
        } else {
            $stmt = db()->prepare("INSERT INTO users (name,email,password_hash,role,status) VALUES (?,?,?,?, 'active')");
            $stmt->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), 'owner']);
            flash('ok', 'Cuenta creada. Ya puedes iniciar sesión.');
            redirect('index.php');
        }
    }
}
require __DIR__ . '/../vista/registro.php';
