<?php
require_once __DIR__ . '/../config/config.php';

function grupo_crear(int $ownerId, string $name, string $description, ?string $imagePath, string $regDeadline, ?string $drawDate, string $approvalMode): int {
    $joinToken = token(8);
    $stmt = db()->prepare("INSERT INTO groups (owner_id,name,description,image_path,join_token,reg_deadline,draw_date,approval_mode) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$ownerId, $name, $description, $imagePath, $joinToken, $regDeadline, $drawDate, $approvalMode]);
    return (int)db()->lastInsertId();
}

function grupos_por_owner(int $ownerId): array {
    $stmt = db()->prepare("
        SELECT g.*,
          (SELECT COUNT(*) FROM members m WHERE m.group_id=g.id) AS total_members,
          (SELECT COUNT(*) FROM members m WHERE m.group_id=g.id AND m.status='approved') AS approved_members,
          (SELECT COUNT(*) FROM members m WHERE m.group_id=g.id AND m.status='pending') AS pending_members
        FROM groups g WHERE g.owner_id = ? ORDER BY g.created_at DESC
    ");
    $stmt->execute([$ownerId]);
    return $stmt->fetchAll();
}

function grupo_por_id(int $id): ?array {
    $stmt = db()->prepare("SELECT * FROM groups WHERE id = ?");
    $stmt->execute([$id]);
    $g = $stmt->fetch();
    return $g ?: null;
}

function grupo_por_token(string $token): ?array {
    $stmt = db()->prepare("SELECT g.*, u.name AS owner_name FROM groups g JOIN users u ON u.id=g.owner_id WHERE g.join_token = ?");
    $stmt->execute([$token]);
    $g = $stmt->fetch();
    return $g ?: null;
}

function grupo_actualizar(int $id, string $name, string $description, ?string $imagePath, string $regDeadline, ?string $drawDate, string $approvalMode): void {
    db()->prepare("UPDATE groups SET name=?, description=?, image_path=?, reg_deadline=?, draw_date=?, approval_mode=? WHERE id=?")
      ->execute([$name, $description, $imagePath, $regDeadline, $drawDate, $approvalMode, $id]);
}

function grupo_eliminar(int $id): void {
    db()->prepare("DELETE FROM groups WHERE id=?")->execute([$id]);
}

function grupo_marcar_sorteo(int $id, int $done): void {
    db()->prepare("UPDATE groups SET draw_done=? WHERE id=?")->execute([$done, $id]);
}
