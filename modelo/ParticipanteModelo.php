<?php
require_once __DIR__ . '/../config/config.php';

function miembros_por_grupo(int $groupId): array {
    $stmt = db()->prepare("SELECT * FROM members WHERE group_id=? ORDER BY created_at ASC, id ASC");
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

function miembro_por_cedula(int $groupId, string $cedula): ?array {
    $stmt = db()->prepare("SELECT * FROM members WHERE group_id=? AND cedula=? LIMIT 1");
    $stmt->execute([$groupId, $cedula]);
    $m = $stmt->fetch();
    return $m ?: null;
}

function miembro_por_id(int $groupId, int $memberId): ?array {
    $stmt = db()->prepare("SELECT * FROM members WHERE id=? AND group_id=? LIMIT 1");
    $stmt->execute([$memberId, $groupId]);
    $m = $stmt->fetch();
    return $m ?: null;
}

function miembro_crear(int $groupId, string $name, string $cedula, string $status, string $accessCode): string {
    for ($attempt = 0; $attempt < 10; $attempt++) {
        try {
            $stmt = db()->prepare("INSERT INTO members (group_id, display_name, cedula, status, access_code) VALUES (?,?,?,?,?)");
            $stmt->execute([$groupId, $name, $cedula, $status, $accessCode]);
            return $accessCode;
        } catch (PDOException $e) {
            $stmt = null; // SQLite/PDO no debe reutilizar la sentencia tras una violación UNIQUE.
            $check = db()->prepare('SELECT 1 FROM members WHERE access_code=? LIMIT 1');
            $check->execute([$accessCode]);
            if (!$check->fetchColumn()) throw $e; // Otro error, como una cédula duplicada.
            $accessCode = new_access_code();
        }
    }
    throw new RuntimeException('No se pudo generar un código de acceso único.');
}

function sorteo_generar_receptores(array $ids): array {
    if (count($ids) < 2) throw new InvalidArgumentException('Se necesitan al menos 2 participantes.');
    if (count(array_unique($ids)) !== count($ids)) throw new InvalidArgumentException('Los participantes no pueden repetirse.');
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $receivers = $ids;
        for ($i = count($receivers) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $tmp = $receivers[$i];
            $receivers[$i] = $receivers[$j];
            $receivers[$j] = $tmp;
        }
        $valid = true;
        foreach ($ids as $i => $id) {
            if ($id === $receivers[$i]) { $valid = false; break; }
        }
        if ($valid) return $receivers;
    }
    // Respaldo: un ciclo aleatorio garantiza un resultado válido incluso si fallan los 50 intentos.
    $order = $ids;
    for ($i = count($order) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        $tmp = $order[$i];
        $order[$i] = $order[$j];
        $order[$j] = $tmp;
    }
    $byGiver = [];
    for ($i = 0; $i < count($order); $i++) {
        $byGiver[$order[$i]] = $order[($i + 1) % count($order)];
    }
    return array_map(static function ($id) use ($byGiver) { return $byGiver[$id]; }, $ids);
}

function miembro_actualizar_estado(int $groupId, int $memberId, string $status): void {
    db()->prepare("UPDATE members SET status=? WHERE id=? AND group_id=?")->execute([$status, $memberId, $groupId]);
}

function miembro_eliminar(int $groupId, int $memberId): void {
    db()->prepare("DELETE FROM members WHERE id=? AND group_id=?")->execute([$memberId, $groupId]);
}

function miembro_marcar_consulta(int $groupId, int $memberId): void {
    db()->prepare("UPDATE members SET consulted_at = COALESCE(consulted_at, datetime('now','localtime')) WHERE id=? AND group_id=?")
      ->execute([$memberId, $groupId]);
}

function miembros_aprobados(int $groupId): array {
    $stmt = db()->prepare("SELECT id, display_name FROM members WHERE group_id=? AND status='approved' ORDER BY id");
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

function asignaciones_por_grupo(int $groupId): array {
    $stmt = db()->prepare("
        SELECT a.*, g.display_name AS giver_name, g.cedula AS giver_cedula, r.display_name AS receiver_name, r.cedula AS receiver_cedula
        FROM assignments a
        JOIN members g ON g.id = a.giver_member_id
        JOIN members r ON r.id = a.receiver_member_id
        WHERE a.group_id = ?
        ORDER BY g.display_name
    ");
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

function asignacion_para_miembro(int $groupId, int $memberId): ?array {
    $stmt = db()->prepare("
        SELECT r.display_name AS receiver_name, r.cedula AS receiver_cedula
        FROM assignments a
        JOIN members r ON r.id = a.receiver_member_id
        WHERE a.group_id=? AND a.giver_member_id=?
        LIMIT 1
    ");
    $stmt->execute([$groupId, $memberId]);
    $a = $stmt->fetch();
    return $a ?: null;
}

function sorteo_guardar(int $groupId, array $giverIds, array $receiverIds): void {
    $expected = array_map('intval', array_column(miembros_aprobados($groupId), 'id'));
    $givers = array_map('intval', $giverIds);
    $receivers = array_map('intval', $receiverIds);
    $sortedGivers = $givers;
    $sortedReceivers = $receivers;
    sort($expected);
    sort($sortedGivers);
    sort($sortedReceivers);
    if (count($expected) < 2 || $sortedGivers !== $expected || $sortedReceivers !== $expected) {
        throw new InvalidArgumentException('El sorteo debe incluir exactamente una vez a cada participante aprobado del grupo.');
    }
    foreach ($givers as $i => $id) {
        if ($id === $receivers[$i]) {
            throw new InvalidArgumentException('Nadie puede asignarse a sí mismo.');
        }
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM assignments WHERE group_id=?")->execute([$groupId]);
        $ins = $pdo->prepare("INSERT INTO assignments (group_id, giver_member_id, receiver_member_id) VALUES (?,?,?)");
        for ($i = 0; $i < count($givers); $i++) {
            $ins->execute([$groupId, $givers[$i], $receivers[$i]]);
        }
        $pdo->prepare("UPDATE groups SET draw_done=1 WHERE id=?")->execute([$groupId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function sorteo_reiniciar(int $groupId): void {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM assignments WHERE group_id=?")->execute([$groupId]);
        $pdo->prepare("UPDATE groups SET draw_done=0 WHERE id=?")->execute([$groupId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
