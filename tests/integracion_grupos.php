<?php
// Ejecutar: php tests/integracion_grupos.php
// Crea grupos temporales, ejercita las rutas HTTP y los elimina incluso si falla una aserción.
require_once __DIR__ . '/../modelo/GrupoModelo.php';
require_once __DIR__ . '/../modelo/ParticipanteModelo.php';

function verificar(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
    echo '[OK] ' . $message . PHP_EOL;
}

function solicitud(string $url, ?array $post, array &$cookies): array {
    $headers = ['Accept: text/html'];
    if ($cookies) $headers[] = 'Cookie: ' . implode('; ', $cookies);
    if ($post !== null) $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    $context = stream_context_create(['http' => [
        'method' => $post === null ? 'GET' : 'POST',
        'header' => implode("\r\n", $headers),
        'content' => $post === null ? '' : http_build_query($post),
        'follow_location' => 0,
        'ignore_errors' => true,
        'timeout' => 15,
    ]]);
    $body = @file_get_contents($url, false, $context);
    if ($body === false) throw new RuntimeException('No se pudo conectar al servidor de pruebas.');
    $responseHeaders = $http_response_header ?? [];
    preg_match('/\s(\d{3})\s/', $responseHeaders[0] ?? '', $match);
    foreach ($responseHeaders as $header) {
        if (stripos($header, 'Set-Cookie: ') === 0) {
            $cookie = explode(';', substr($header, 12), 2)[0];
            $name = explode('=', $cookie, 2)[0];
            $cookies[$name] = $cookie;
        }
    }
    return [(int)($match[1] ?? 0), $body];
}

function invitado(string $base, string $token, string $action, array $fields): array {
    $cookies = [];
    $url = $base . '/join.php?token=' . rawurlencode($token);
    list($status, $initial) = solicitud($url, null, $cookies);
    verificar($status === 200 && strpos($initial, 'id="joinDashboard"') === false, 'GET inicial oculto (' . $action . ')');
    preg_match('/name="csrf" value="([^"]+)"/', $initial, $match);
    if (empty($match[1])) throw new RuntimeException('No se encontró CSRF en el formulario público.');
    list($status) = solicitud($url, array_merge(['csrf' => $match[1], 'token' => $token, 'action' => $action], $fields), $cookies);
    verificar($status === 302, 'Formulario con redirección segura (' . $action . ')');
    list($status, $result) = solicitud($url, null, $cookies);
    verificar($status === 200, 'Respuesta del invitado (' . $action . ')');
    list($status, $refresh) = solicitud($url, null, $cookies);
    verificar($status === 200 && strpos($refresh, 'id="joinDashboard"') === false, 'F5 vuelve a ocultar el panel (' . $action . ')');
    return [$result, $refresh];
}

$base = rtrim(getenv('AMIGO_TEST_BASE') ?: 'http://localhost:1000/amigo_secreto/public', '/');
$owner = (int)db()->query('SELECT id FROM users WHERE role="admin" LIMIT 1')->fetchColumn();
if (!$owner) throw new RuntimeException('Se necesita un administrador para crear grupos de prueba.');
$groupIds = [];
$originalGroups = (int)db()->query('SELECT COUNT(*) FROM groups')->fetchColumn();
$suffix = bin2hex(random_bytes(4));

try {
    $pair = sorteo_generar_receptores([1, 2]);
    verificar($pair === [2, 1], 'Dos participantes siempre se asignan entre sí');
    try {
        sorteo_generar_receptores([1]);
        throw new RuntimeException('El sorteo con una sola persona no fue rechazado.');
    } catch (InvalidArgumentException $e) {
        verificar(true, 'No se admite sortear con una sola persona');
    }
    for ($size = 2; $size <= 20; $size++) {
        $sample = range(1001, 1000 + $size);
        for ($attempt = 0; $attempt < 200; $attempt++) {
            $draw = sorteo_generar_receptores($sample);
            $sorted = $draw;
            sort($sorted);
            $valid = $sorted === $sample;
            foreach ($sample as $i => $id) {
                if ($id === $draw[$i]) $valid = false;
            }
            if (!$valid) throw new RuntimeException('Destinatario repetido u omitido en el tamaño ' . $size . '.');
        }
    }
    verificar(true, '3800 sorteos pares e impares: nadie se repite ni se asigna a sí mismo');
    $groups = [];
    foreach (['par' => 4, 'impar' => 5] as $label => $count) {
        $id = grupo_crear($owner, 'PRUEBA TEMPORAL ' . $label . ' ' . $suffix, 'Solo para pruebas', null, date('Y-m-d H:i:s', time() + 86400), date('Y-m-d H:i:s', time() + 172800), 'auto');
        $groupIds[] = $id;
        $groups[$label] = grupo_por_id($id);
        verificar((bool)$groups[$label], 'Grupo ' . $label . ' creado');
        for ($i = 1; $i <= $count; $i++) {
            // La primera identificación se repite entre grupos: solo se prohíbe duplicarla dentro del mismo grupo.
            $cedula = $i === 1 ? 'T' . $suffix . '001' : 'T' . $suffix . $label . $i;
            list($html) = invitado($base, $groups[$label]['join_token'], 'register', [
                'display_name' => 'Invitado ' . $label . ' ' . $i,
                'cedula' => $cedula,
            ]);
            verificar(strpos($html, 'data-initial-modal="registered"') !== false && strpos($html, 'id="joinDashboard" hidden') !== false, 'Registro individual ' . $label . ' ' . $i);
        }
        $members = miembros_por_grupo($id);
        verificar(count($members) === $count, 'Total de invitados ' . $label . ': ' . $count);
        $groups[$label]['members'] = $members;
    }

    $even = $groups['par'];
    $odd = $groups['impar'];
    $allCodes = array_merge(array_column($even['members'], 'access_code'), array_column($odd['members'], 'access_code'));
    verificar(count(array_unique($allCodes)) === 9, 'Cada invitado tiene código personal único entre grupos');
    verificar(miembro_por_cedula((int)$even['id'], 'T' . $suffix . '001')['id'] !== miembro_por_cedula((int)$odd['id'], 'T' . $suffix . '001')['id'], 'La misma identificación puede existir en grupos diferentes');

    list($duplicate) = invitado($base, $even['join_token'], 'register', ['display_name' => 'Duplicado', 'cedula' => 'T' . $suffix . '001']);
    verificar(strpos($duplicate, 'id="joinDashboard"') === false && count(miembros_por_grupo((int)$even['id'])) === 4, 'Cédula duplicada no registra ni abre el panel');
    list($foreign) = invitado($base, $odd['join_token'], 'lookup', ['code_lookup' => $even['members'][0]['access_code']]);
    verificar(strpos($foreign, 'id="joinDashboard"') === false, 'Código del grupo par no abre el grupo impar');

    // Fuerza una colisión para comprobar la recuperación y la restricción UNIQUE real.
    $replacement = miembro_crear((int)$odd['id'], 'Colisión temporal', 'T' . $suffix . 'extra', 'approved', $even['members'][0]['access_code']);
    $extra = miembro_por_cedula((int)$odd['id'], 'T' . $suffix . 'extra');
    verificar($replacement !== $even['members'][0]['access_code'] && $extra['access_code'] === $replacement, 'Una colisión genera otro código único');
    miembro_eliminar((int)$odd['id'], (int)$extra['id']);

    miembro_crear((int)$odd['id'], 'Invitado pendiente', 'T' . $suffix . 'pendiente', 'pending', new_access_code());
    miembro_crear((int)$even['id'], 'Invitado rechazado', 'T' . $suffix . 'rechazado', 'rejected', new_access_code());
    $pending = miembro_por_cedula((int)$odd['id'], 'T' . $suffix . 'pendiente');
    $rejected = miembro_por_cedula((int)$even['id'], 'T' . $suffix . 'rechazado');
    verificar(count(miembros_aprobados((int)$odd['id'])) === 5 && count(miembros_aprobados((int)$even['id'])) === 4, 'Pendientes y rechazados no participan en el sorteo');

    foreach (['par', 'impar'] as $label) {
        $group = $groups[$label];
        $ids = array_map('intval', array_column(miembros_aprobados((int)$group['id']), 'id'));
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $receivers = sorteo_generar_receptores($ids);
            if (count(array_unique($receivers)) !== count($ids) || array_diff($ids, $receivers) || array_filter(array_keys($ids), static function ($i) use ($ids, $receivers) { return $ids[$i] === $receivers[$i]; })) {
                throw new RuntimeException('Sorteo inválido del grupo ' . $label . '.');
            }
        }
        verificar(true, '20 sorteos consecutivos válidos en el grupo ' . $label);
        sorteo_guardar((int)$group['id'], $ids, $receivers);
        $assignments = asignaciones_por_grupo((int)$group['id']);
        verificar(count($assignments) === count($ids), 'Se guardan todas las asignaciones ' . $label);
        verificar(count(array_unique(array_column($assignments, 'giver_member_id'))) === count($ids) && count(array_unique(array_column($assignments, 'receiver_member_id'))) === count($ids), 'Ningún amigo secreto se repite al guardar el grupo ' . $label);
        foreach ($assignments as $assignment) {
            verificar((int)$assignment['group_id'] === (int)$group['id'] && (int)$assignment['giver_member_id'] !== (int)$assignment['receiver_member_id'] && in_array((int)$assignment['receiver_member_id'], $ids, true), 'Asignación propia del grupo ' . $label);
        }
        $excluded = $label === 'par' ? $rejected : $pending;
        verificar(asignacion_para_miembro((int)$group['id'], (int)$excluded['id']) === null && !in_array((int)$excluded['id'], array_map('intval', array_column($assignments, 'receiver_member_id')), true), 'Participante no aprobado no da ni recibe regalo ' . $label);
        foreach ($group['members'] as $member) {
            list($result) = invitado($base, $group['join_token'], 'lookup', ['code_lookup' => $member['access_code']]);
            $expected = asignacion_para_miembro((int)$group['id'], (int)$member['id']);
            preg_match('/<div class="secret-name">([^<]*)<\/div>/', $result, $shown);
            verificar(strpos($result, 'id="joinDashboard" hidden') !== false && strpos($result, 'data-initial-modal="result"') !== false && $expected && ($shown[1] ?? '') === h($expected['receiver_name']), 'Cada código entrega el resultado de su propio integrante ' . $label);
            verificar(strpos($result, 'Invitado ' . ($label === 'par' ? 'impar' : 'par')) === false, 'No muestra participantes del otro grupo ' . $label);
        }
    }
    $evenIds = array_map('intval', array_column(miembros_aprobados((int)$even['id']), 'id'));
    $oddIds = array_map('intval', array_column(miembros_aprobados((int)$odd['id']), 'id'));
    $beforeEven = asignaciones_por_grupo((int)$even['id']);
    $beforeOdd = asignaciones_por_grupo((int)$odd['id']);
    $invalidDraws = [
        'autoasignación' => [$evenIds, $evenIds],
        'destinatario repetido' => [$evenIds, [$evenIds[1], $evenIds[1], $evenIds[3], $evenIds[0]]],
        'destinatario de otro grupo' => [$evenIds, [$evenIds[1], $evenIds[2], $evenIds[3], $oddIds[0]]],
        'participante omitido' => [array_slice($evenIds, 1), array_slice($evenIds, 1)],
    ];
    foreach ($invalidDraws as $reason => $values) {
        try {
            sorteo_guardar((int)$even['id'], $values[0], $values[1]);
            throw new RuntimeException('El sorteo inválido fue aceptado: ' . $reason);
        } catch (InvalidArgumentException $e) {
            verificar(asignaciones_por_grupo((int)$even['id']) === $beforeEven && asignaciones_por_grupo((int)$odd['id']) === $beforeOdd, 'Se rechaza ' . $reason . ' sin alterar ningún grupo');
        }
    }
    sorteo_reiniciar((int)$odd['id']);
    verificar(count(asignaciones_por_grupo((int)$odd['id'])) === 0 && (int)grupo_por_id((int)$odd['id'])['draw_done'] === 0 && asignaciones_por_grupo((int)$even['id']) === $beforeEven, 'Reiniciar un sorteo no altera el otro grupo');
    sorteo_guardar((int)$odd['id'], $oddIds, sorteo_generar_receptores($oddIds));
    $redrawn = asignaciones_por_grupo((int)$odd['id']);
    verificar(count($redrawn) === 5 && count(array_unique(array_column($redrawn, 'receiver_member_id'))) === 5 && asignaciones_por_grupo((int)$even['id']) === $beforeEven, 'Nuevo sorteo impar sin destinatarios repetidos ni cruces');

    list($late) = invitado($base, $odd['join_token'], 'register', ['display_name' => 'Invitado tarde', 'cedula' => 'T' . $suffix . 'tarde']);
    verificar(strpos($late, 'id="joinDashboard"') === false && miembro_por_cedula((int)$odd['id'], 'T' . $suffix . 'tarde') === null, 'No se permite registrarse después del sorteo');

    list($foreignDraw) = invitado($base, $odd['join_token'], 'lookup', ['code_lookup' => $even['members'][0]['access_code']]);
    verificar(strpos($foreignDraw, 'id="joinDashboard"') === false, 'Tras el sorteo no se cruzan los códigos de grupos');
    $cookies = [];
    $ticket = $base . '/ticket.php?type=resultado&format=txt&token=' . rawurlencode($odd['join_token']) . '&code=' . rawurlencode($even['members'][0]['access_code']);
    list($status) = solicitud($ticket, null, $cookies);
    verificar($status === 404, 'El ticket tampoco acepta el código de otro grupo');
} finally {
    foreach ($groupIds as $id) grupo_eliminar($id);
    verificar((int)db()->query('SELECT COUNT(*) FROM groups')->fetchColumn() === $originalGroups, 'Grupos temporales eliminados; datos reales intactos');
}
