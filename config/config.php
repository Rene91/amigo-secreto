<?php
declare(strict_types=1);
session_start();

define('DB_PATH', dirname(__DIR__) . '/data/app.db');
define('UPLOAD_DIR', dirname(__DIR__) . '/public/uploads');

if (!is_dir(dirname(__DIR__) . '/data')) {
    mkdir(dirname(__DIR__) . '/data', 0777, true);
}
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

function init_db(): void {
    $pdo = db();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL CHECK(role IN ('admin','owner')),
            status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active','inactive')),
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        );

        CREATE TABLE IF NOT EXISTS groups (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            owner_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '',
            image_path TEXT,
            join_token TEXT NOT NULL UNIQUE,
            reg_deadline TEXT,
            draw_date TEXT,
            draw_done INTEGER NOT NULL DEFAULT 0,
            approval_mode TEXT NOT NULL DEFAULT 'auto' CHECK(approval_mode IN ('auto','manual')),
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
            FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            group_id INTEGER NOT NULL,
            display_name TEXT NOT NULL,
            cedula TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'approved' CHECK(status IN ('pending','approved','rejected')),
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
            UNIQUE(group_id, cedula),
            FOREIGN KEY(group_id) REFERENCES groups(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS assignments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            group_id INTEGER NOT NULL,
            giver_member_id INTEGER NOT NULL,
            receiver_member_id INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
            UNIQUE(group_id, giver_member_id),
            UNIQUE(group_id, receiver_member_id),
            FOREIGN KEY(group_id) REFERENCES groups(id) ON DELETE CASCADE,
            FOREIGN KEY(giver_member_id) REFERENCES members(id) ON DELETE CASCADE,
            FOREIGN KEY(receiver_member_id) REFERENCES members(id) ON DELETE CASCADE
        );
    ");

    // Migration: access_code for members
    $cols = $pdo->query("PRAGMA table_info(members)")->fetchAll();
    $hasCode = false;
    $hasConsulted = false;
    foreach ($cols as $c) {
        if (($c['name'] ?? '') === 'access_code') { $hasCode = true; }
        if (($c['name'] ?? '') === 'consulted_at') { $hasConsulted = true; }
    }
    if (!$hasCode) {
        $pdo->exec("ALTER TABLE members ADD COLUMN access_code TEXT");
    }
    if (!$hasConsulted) {
        $pdo->exec("ALTER TABLE members ADD COLUMN consulted_at TEXT");
    }
    // Backfill missing codes
    $rows = $pdo->query("SELECT id FROM members WHERE access_code IS NULL OR access_code = ''")->fetchAll();
    if ($rows) {
        $up = $pdo->prepare("UPDATE members SET access_code=? WHERE id=?");
        foreach ($rows as $r) {
            $up->execute([new_access_code(), (int)$r['id']]);
        }
    }
    // Un código identifica a una sola persona, incluso entre grupos distintos.
    $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS members_access_code_unique ON members(access_code) WHERE access_code IS NOT NULL AND access_code <> ''");

    // Migration: older versions saved the game image with a "data/" prefix.
    // The public uploads folder is now "public/uploads", so normalize the stored path.
    $pdo->exec("UPDATE groups SET image_path = REPLACE(image_path, 'data/uploads/', 'uploads/') WHERE image_path LIKE 'data/uploads/%'");

    // Seed default admin if none exists
    $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,status) VALUES (?,?,?,?,?)");
        $stmt->execute(['Administrador', 'admin@amigo.local', password_hash('admin123', PASSWORD_DEFAULT), 'admin', 'active']);
    }
}

function h(?string $v): string {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        die('Solicitud inválida (CSRF).');
    }
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): array {
    $u = current_user();
    if (!$u) {
        redirect('index.php');
        exit;
    }
    return $u;
}

function require_role(string $role): array {
    $u = require_login();
    if ($u['role'] !== $role) {
        http_response_code(403);
        die('Acceso denegado.');
    }
    return $u;
}

function flash(string $type, string $msg): void {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function public_base_url(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = rtrim(str_replace('/public', '', $dir), '/');
    return $scheme . '://' . $host . $dir . '/public';
}

function redirect(string $url): void {
    if (!preg_match('#^https?://#i', $url) && strpos($url, '/') === false) {
        $url = public_base_url() . '/' . $url;
    }
    header('Location: ' . $url);
    exit;
}

function token(int $len = 16): string {
    return bin2hex(random_bytes($len));
}

function new_access_code(): string {
    // 8-char readable code (no ambiguous chars)
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < 8; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

function base_url(): string {
    return public_base_url();
}

require_once __DIR__ . '/descripcion.php';
init_db();
