<?php
require_once __DIR__ . '/../config/config.php';

function usuario_por_email(string $email): ?array {
    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    return $u ?: null;
}

function usuario_por_id(int $id): ?array {
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    return $u ?: null;
}

function usuarios_listar(): array {
    return db()->query("
        SELECT u.*, (SELECT COUNT(*) FROM groups g WHERE g.owner_id = u.id) AS group_count
        FROM users u ORDER BY u.role DESC, u.created_at DESC
    ")->fetchAll();
}

function usuarios_contar(): array {
    return [
        'users' => (int)db()->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'owners' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role='owner'")->fetchColumn(),
        'groups' => (int)db()->query("SELECT COUNT(*) FROM groups")->fetchColumn(),
    ];
}

function usuario_crear(string $name, string $email, string $password, string $role = 'owner', string $status = 'active'): void {
    $stmt = db()->prepare("INSERT INTO users (name,email,password_hash,role,status) VALUES (?,?,?,?,?)");
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
}

function usuario_actualizar_estado(int $id, string $status): void {
    db()->prepare("UPDATE users SET status=? WHERE id=?")->execute([$status, $id]);
}

function usuario_actualizar_password(int $id, string $password): void {
    db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
}

function usuario_eliminar(int $id): void {
    db()->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
}

function usuario_contar_admins(): int {
    return (int)db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
}
