<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelo/GrupoModelo.php';
require_once __DIR__ . '/../modelo/ParticipanteModelo.php';
header('Cache-Control: no-store, private');

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$group = grupo_por_token($token);
if (!$group) {
    http_response_code(404);
    die('Enlace inválido o el juego no existe.');
}

$groupId = (int)$group['id'];
$error = '';
$success = '';
$myResult = null;
$lookupCode = '';
$autoDownloadUrl = '';
$autoImageUrl = '';
$autoDownloadNow = '';
$autoImageNow = '';
$registeredInfo = null;
$estadoCedula = ''; // '', 'nueva', 'registrada'
$cedulaVerificada = '';
$displayNameInput = '';
$modoYaRegistrado = false;
$hasJoinState = false;
$lastAction = '';
$messageAction = '';
$initialModal = 'game';
$messageType = 'info';
$messageTitle = 'Mensaje';
$messageText = '';
$firstAfterPost = false;
$accessMemberId = 0;

$deadlineTs = strtotime($group['reg_deadline']);
$drawDateTs = $group['draw_date'] ? strtotime($group['draw_date']) : null;
$now = time();
$regOpen = ($now <= $deadlineTs) && ((int)$group['draw_done'] === 0);
$drawDone = (int)$group['draw_done'] === 1;

// El resultado del POST se entrega una sola vez. Un F5 exige volver a ingresar el código.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    if (isset($_GET['reset'])) {
        unset($_SESSION['join_state'][$token]);
        redirect('join.php?token=' . urlencode($token));
    }
    $saved = $_SESSION['join_state'][$token] ?? null;
    if (is_array($saved)) {
        $hasJoinState = true;
        $lastAction = (string)($saved['last_action'] ?? '');
        // Nunca volver a rellenar datos personales al actualizar la página.
        $estadoCedula = (string)($saved['estado_cedula'] ?? '');
        // El código tampoco se deja escrito en formularios posteriores.
        $modoYaRegistrado = !empty($saved['modo_ya_registrado']);
        $messageAction = (string)($saved['message_action'] ?? '');
        $changed = false;

        // Los mensajes de la acción se muestran una sola vez (en la primera carga tras el POST).
        if (!empty($saved['messages_pending'])) {
            $error = (string)($saved['error'] ?? '');
            $success = (string)($saved['success'] ?? '');
            $saved['messages_pending'] = false;
            $firstAfterPost = true;
            $changed = true;
        }
        // La descarga automática se hace una sola vez, en la primera carga tras el POST.
        if (!empty($saved['downloads_pending'])) {
            $autoDownloadNow = (string)($saved['auto_download_url'] ?? '');
            $saved['downloads_pending'] = false;
            $firstAfterPost = true;
            $changed = true;
        }
        if ($firstAfterPost) {
            $accessMemberId = (int)($saved['access_member_id'] ?? 0);
            $registeredInfo = $saved['registered_info'] ?? null;
            $myResult = $saved['my_result'] ?? null;
            $autoDownloadUrl = (string)($saved['auto_download_url'] ?? '');
        }
        // Nunca dejar datos personales, códigos o resultados persistentes tras F5.
        unset($saved['access_member_id'], $saved['registered_info'], $saved['my_result'], $saved['auto_download_url'], $saved['auto_image_url'], $saved['lookup_code'], $saved['cedula_verificada'], $saved['display_name_input']);
        $changed = true;
        if ($changed) {
            $_SESSION['join_state'][$token] = $saved;
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $accessMemberId = 0;

    if ($action === 'check_cedula') {
        $cedulaVerificada = preg_replace('/\s+/', '', trim($_POST['cedula_check'] ?? ''));
        $messageAction = 'register';
        if ($cedulaVerificada === '') {
            $error = 'Ingresa el número de cédula para verificar.';
        } elseif (mb_strlen($cedulaVerificada) < 4 || mb_strlen($cedulaVerificada) > 30) {
            $error = 'La identificación debe tener entre 4 y 30 caracteres.';
        } elseif (miembro_por_cedula($groupId, $cedulaVerificada)) {
            $estadoCedula = 'registrada';
            $messageAction = 'game';
            $error = 'Ya estás registrado en este juego. Usa la opción “Ya estoy en el juego” e ingresa tu código de acceso para consultar.';
        } elseif (!$regOpen) {
            $estadoCedula = 'registrada';
            $messageAction = 'game';
            $error = 'El registro ya está cerrado. Si te registraste antes, usa “Ya estoy en el juego”.';
        } else {
            $estadoCedula = 'nueva';
            $success = 'Cédula no encontrada en este juego. Puedes inscribirte con el formulario de registro.';
        }
    }

    if ($action === 'register') {
        $displayName = trim($_POST['display_name'] ?? '');
        $cedula = preg_replace('/\s+/', '', trim($_POST['cedula'] ?? ''));
        $cedulaVerificada = $cedula;
        $displayNameInput = $displayName;
        $estadoCedula = 'nueva';
        $messageAction = 'register';

        if ($displayName === '' || $cedula === '') {
            $error = 'Ingresa tu nombre y tu número de identificación para registrarte.';
        } elseif (mb_strlen($cedula) < 4 || mb_strlen($cedula) > 30) {
            $error = 'La identificación debe tener entre 4 y 30 caracteres.';
        } elseif (!$regOpen) {
            $messageAction = 'game';
            $error = $drawDone
                ? 'El sorteo ya se realizó. Ya no se permiten nuevos registros. Usa “Ya estoy en el juego” para consultar tu amigo secreto.'
                : 'El registro ya está cerrado. Si te registraste antes, usa “Ya estoy en el juego”.';
        } else {
            $found = miembro_por_cedula($groupId, $cedula);
            if ($found) {
                // No revelamos el código ni descargamos nada solo con la cédula.
                $estadoCedula = 'registrada';
                $messageAction = 'game';
                $error = 'Ya estás registrado en este juego. No necesitas registrarte otra vez. Usa la opción “Ya estoy en el juego” y entra con tu código de acceso para ver los detalles y tu amigo secreto.';
            } else {
                $status = $group['approval_mode'] === 'manual' ? 'pending' : 'approved';
                $accessCode = new_access_code();
                try {
                    $accessCode = miembro_crear($groupId, $displayName, $cedula, $status, $accessCode);
                    $accessMemberId = (int)miembro_por_cedula($groupId, $cedula)['id'];
                    $registeredInfo = [
                        'display_name' => $displayName,
                        'cedula' => $cedula,
                        'access_code' => $accessCode,
                        'status' => $status,
                        'already' => false,
                    ];
                    $autoDownloadUrl = public_base_url() . '/ticket.php?type=registro&token=' . urlencode($token) . '&code=' . urlencode($accessCode);
                    $autoImageUrl = public_base_url() . '/descargar_imagen.php?token=' . urlencode($token);
                    $success = '¡Registro exitoso! Se descargó la imagen con tus datos y tu código del juego. Guarda este código: cuando se realice el sorteo te servirá para consultar tu amigo secreto (no se podrá consultar con la cédula).';
                } catch (PDOException $e) {
                    if (!miembro_por_cedula($groupId, $cedula)) throw $e;
                    $estadoCedula = 'registrada';
                    $messageAction = 'game';
                    $error = 'Ya estás registrado en este juego. Usa tu código de acceso para consultar.';
                }
            }
        }
    }

    if ($action === 'lookup') {
        $modoYaRegistrado = true;
        $estadoCedula = 'registrada';
        $messageAction = 'lookup';
        $code = strtoupper(trim($_POST['code_lookup'] ?? ''));
        $lookupCode = $code;
        if ($code === '') {
            $error = 'Ingresa tu código de acceso para consultar.';
        } else {
            $stmt = db()->prepare("SELECT * FROM members WHERE group_id=? AND UPPER(access_code)=? LIMIT 1");
            $stmt->execute([$groupId, $code]);
            $member = $stmt->fetch();
            if (!$member) {
                $error = 'No se encontró un registro con ese código de acceso en este juego. Revisa que esté escrito correctamente.';
            } else {
                $accessMemberId = (int)$member['id'];
            }
            if ($member && !$drawDone) {
                $myResult = ['member' => $member, 'receiver' => null, 'pending_draw' => true];
                $error = 'El sorteo aún no se ha realizado. Ya estás registrado; cuando el organizador ejecute el sorteo podrás ver aquí a tu amigo secreto.';
            } elseif ($member) {
                $as = asignacion_para_miembro($groupId, (int)$member['id']);
                if (!$as) {
                    $messageAction = 'game';
                    $error = 'No hay una asignación para tu código (puede que hayas sido rechazado o agregado después del sorteo).';
                    $myResult = ['member' => $member, 'receiver' => null, 'pending_draw' => false];
                } else {
                    miembro_marcar_consulta($groupId, (int)$member['id']);
                    $member['consulted_at'] = $member['consulted_at'] ?? date('Y-m-d H:i:s');
                    $myResult = ['member' => $member, 'receiver' => $as, 'pending_draw' => false];
                    $autoDownloadUrl = public_base_url() . '/ticket.php?type=resultado&token=' . urlencode($token) . '&code=' . urlencode($code);
                    $autoImageUrl = public_base_url() . '/descargar_imagen.php?token=' . urlencode($token);
                }
            }
        }
    }

    // PRG: entregamos el resultado solo en el primer GET después del formulario.
    $_SESSION['join_state'][$token] = [
        'access_member_id' => $accessMemberId,
        'cedula_verificada' => $cedulaVerificada,
        'display_name_input' => $displayNameInput,
        'estado_cedula' => $estadoCedula,
        'error' => $error,
        'success' => $success,
        'last_action' => $action,
        'message_action' => $messageAction,
        'lookup_code' => $lookupCode,
        'registered_info' => $registeredInfo,
        'my_result' => $myResult,
        'modo_ya_registrado' => $modoYaRegistrado,
        'auto_download_url' => $autoDownloadUrl,
        'auto_image_url' => $autoImageUrl,
        // Solo se autodescarga el ticket PNG con los datos y el código.
        'downloads_pending' => ($autoDownloadUrl !== ''),
        'messages_pending' => ($error !== '' || $success !== ''),
    ];
    redirect('join.php?token=' . urlencode($token));
}

$members = miembros_por_grupo($groupId);
$totalApproved = 0;
$totalPending = 0;
$approvedMembers = [];
$notConsulted = [];
foreach ($members as $mm) {
    if ($mm['status'] === 'approved') {
        $totalApproved++;
        $approvedMembers[] = $mm;
        if (empty($mm['consulted_at'])) $notConsulted[] = $mm;
    } elseif ($mm['status'] === 'pending') {
        $totalPending++;
    }
}

// Listado visible para el invitado: registrados aprobados o pendientes (sin rechazados).
$visibleMembers = array_values(array_filter($members, static fn(array $m): bool => $m['status'] !== 'rejected'));

// La pantalla completa se entrega solo en el primer GET tras registro o código válido.
// Al actualizar, no se entrega de nuevo; una cédula duplicada nunca concede acceso.
$canViewJoin = false;
if ($accessMemberId > 0) {
    $accessMember = miembro_por_id($groupId, $accessMemberId);
    $canViewJoin = $accessMember !== null && $accessMember['status'] !== 'rejected';
}

// Decide qué modal se abre al cargar la página.
// Siempre se muestra primero "Datos del juego".
// Los modales de resultado/registro solo se abren justo después de la acción (POST),
// no al refrescar o reabrir el enlace.
if ($firstAfterPost) {
    if ($registeredInfo) {
        $initialModal = 'registered';
    } elseif ($myResult) {
        $initialModal = 'result';
    } elseif ($error !== '' || $success !== '') {
        $initialModal = 'message';
    } else {
        $initialModal = 'game';
    }
} else {
    $initialModal = 'game';
}
$messageType = $error !== '' ? 'error' : 'ok';
$messageTitle = $error !== '' ? 'Atención' : 'Listo';
$messageText = $error !== '' ? $error : $success;

$countdownTarget = null;
$countdownLabel = '';
if (!$drawDone) {
    if ($drawDateTs && $drawDateTs > $now) {
        $countdownTarget = $drawDateTs;
        $countdownLabel = 'Tiempo para el sorteo';
    } elseif ($regOpen) {
        $countdownTarget = $deadlineTs;
        $countdownLabel = 'Tiempo restante para registrarte';
    } elseif ($drawDateTs && $drawDateTs <= $now) {
        $countdownLabel = 'La fecha del sorteo ya llegó';
    } else {
        $countdownLabel = 'El registro cerró; esperando el sorteo';
    }
}

require __DIR__ . '/../vista/unirse.php';
