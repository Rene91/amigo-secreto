<?php
$statusLabel = [
    'approved' => 'Aprobado / en juego',
    'pending' => 'Pendiente de aprobación',
    'rejected' => 'Rechazado',
];
$statusBadge = [
    'approved' => 'badge-ok',
    'pending' => 'badge-warn',
    'rejected' => 'badge-danger',
];
$gameStatusLabel = $drawDone ? 'Sorteo realizado' : ($regOpen ? 'Registro abierto' : 'Registro cerrado');
$gameStatusBadge = $drawDone ? 'badge-ok' : ($regOpen ? 'badge-ok' : 'badge-warn');
$member = $myResult['member'] ?? null;
$receiver = $myResult['receiver'] ?? null;
$isPendingDraw = !empty($myResult['pending_draw']);
$descriptionText = descripcion_texto((string)$group['description']);
$descriptionLong = mb_strlen($descriptionText) > 100;
?>
<!DOCTYPE html>
<html lang="es" class="<?= $canViewJoin ? 'join-page-html' : '' ?>">
<head>
  <base href="<?= h(public_base_url()) ?>/">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($group['name']) ?> - Amigo Secreto</title>
  <link rel="stylesheet" href="style.css?v=<?= (int)filemtime(__DIR__ . '/../public/style.css') ?>">
</head>
<body>
  <div class="topbar">
    <div class="brand"><span class="logo">🎁</span> <span>Amigo Secreto</span></div>
    <div class="nav"><a href="index.php">Organizar mi juego</a></div>
  </div>

  <?php if ($canViewJoin): ?>
  <main class="container narrow join-dashboard" id="joinDashboard" hidden>
    <div class="join-page-intro">
      <p class="small muted mb-8">Ya estás en el juego</p>
      <h1><?= h($group['name']) ?></h1>
      <p class="muted mb-0">Aquí puedes seguir el registro, la cuenta regresiva y los participantes. Cuando se realice el sorteo, consulta con tu código.</p>
    </div>
    <div class="join-main-grid">
    <!-- RESUMEN DEL JUEGO -->
    <div class="card join-game-card">
      <div class="join-game-hero">
        <div class="join-game-photo">
          <?php if (!empty($group['image_path'])): ?>
            <img src="<?= h($group['image_path']) ?>" alt="Imagen del juego">
          <?php else: ?>
            <span role="img" aria-label="Juego sin imagen">🎁</span>
          <?php endif; ?>
        </div>
        <div class="join-game-summary">
          <p class="muted small mb-8">Te invitaron a jugar</p>
          <h2><?= h($group['name']) ?></h2>
          <?php if (!empty($group['description'])): ?>
            <div class="rich-description-display <?= $descriptionLong ? 'join-description-preview' : '' ?> muted"><?= descripcion_html($group['description']) ?></div>
            <?php if ($descriptionLong): ?>
              <details class="join-description-details">
                <summary>Leer descripción completa</summary>
                <div class="rich-description-display muted"><?= descripcion_html($group['description']) ?></div>
              </details>
            <?php endif; ?>
          <?php endif; ?>
          <p class="small muted mb-0">Organiza: <?= h($group['owner_name']) ?></p>
        </div>
      </div>

      <div class="kpi mt-16">
        <div class="item"><div class="num"><?= (int)$totalApproved ?></div><div class="lbl">Aprobados / en juego</div></div>
        <div class="item"><div class="num"><?= (int)$totalPending ?></div><div class="lbl">Pendientes</div></div>
      </div>
      <p class="small mb-8"><b>Fecha máxima de registro:</b> <?= h(date('d/m/Y H:i', $deadlineTs)) ?></p>
      <?php if ($drawDateTs): ?>
        <p class="small mb-8"><b>Fecha del sorteo:</b> <?= h(date('d/m/Y H:i', $drawDateTs)) ?></p>
      <?php endif; ?>
      <p class="small mb-0"><span class="badge <?= h($gameStatusBadge) ?>"><?= h($gameStatusLabel) ?></span></p>
    </div>

    <!-- CONTADOR -->
    <?php if (!$drawDone): ?>
      <section class="card join-countdown-card">
        <h2>Espera del sorteo</h2>
        <p class="muted small mb-8"><?= h($countdownLabel) ?></p>
        <?php if ($countdownTarget): ?>
          <div class="countdown js-countdown" data-target="<?= (int)$countdownTarget * 1000 ?>">
            <div class="box"><span class="num" data-cd="days">--</span><span class="lbl">Días</span></div>
            <div class="box"><span class="num" data-cd="hours">--</span><span class="lbl">Horas</span></div>
            <div class="box"><span class="num" data-cd="mins">--</span><span class="lbl">Min</span></div>
            <div class="box"><span class="num" data-cd="secs">--</span><span class="lbl">Seg</span></div>
          </div>
          <p class="small muted" data-cd-msg></p>
        <?php else: ?>
          <div class="alert alert-warn mb-0"><?= h($countdownLabel) ?>. El organizador realizará el sorteo pronto.</div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <!-- CONSULTA DEL AMIGO SECRETO -->
    <?php if ($drawDone): ?>
      <section class="card join-secret-card">
        <h2>¿Quieres conocer a tu amigo secreto?</h2>
        <p class="muted">El sorteo ya se realizó. Ingresa tu código secreto del juego para ver a quién te tocó y descargar la imagen con los datos de tu amigo secreto.</p>
        <div class="actions">
          <button class="btn btn-primary" type="button" data-open-modal="lookup">Ingresar mi código</button>
        </div>
      </section>
    <?php endif; ?>
    </div>

    <?php if (!$regOpen && !$drawDone): ?>
      <div class="alert alert-warn">El registro está cerrado. Si ya te registraste, ingresa con tu código de acceso.</div>
    <?php endif; ?>

    <!-- PARTICIPANTES -->
    <section class="card join-participants-card">
      <h2>Participantes</h2>
      <p class="muted small"><?= $drawDone ? count($notConsulted) . ' personas aún no han consultado su amigo secreto.' : 'Personas registradas en este juego.' ?></p>
      <?php if (!$visibleMembers): ?>
        <div class="empty">Todavía no hay participantes registrados.</div>
      <?php else: ?>
        <div class="table-wrap">
          <table id="joinMemberTable">
            <thead>
              <tr>
                <th>Nombre</th>
                <th>Estado</th>
                <?php if ($drawDone): ?><th>Consultó su amigo secreto</th><?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($visibleMembers as $m): ?>
                <?php
                  $isApproved = ($m['status'] === 'approved');
                  $isConsulted = $isApproved && !empty($m['consulted_at']);
                ?>
                <tr>
                  <td><?= h($m['display_name']) ?></td>
                  <td>
                    <?php if ($isApproved): ?>
                      <span class="badge badge-ok">Participando</span>
                    <?php else: ?>
                      <span class="badge badge-warn">Falta aprobación</span>
                    <?php endif; ?>
                  </td>
                  <?php if ($drawDone): ?>
                    <td>
                      <?php if (!$isApproved): ?>
                        <span class="badge badge-muted">No aplica</span>
                      <?php elseif ($isConsulted): ?>
                        <span class="badge badge-ok">Ya consultó</span>
                      <?php else: ?>
                        <span class="badge badge-warn">Falta consultar</span>
                      <?php endif; ?>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="join-pagination" id="joinPagination" hidden>
          <label for="joinPageSize">Mostrar</label>
          <select id="joinPageSize" aria-label="Participantes por página">
            <option value="5" selected>5 por página</option>
            <option value="10">10 por página</option>
          </select>
          <span class="small muted" id="joinPageSummary" role="status" aria-live="polite"></span>
          <div class="join-pagination-buttons">
            <button type="button" class="btn btn-secondary btn-sm" id="joinPagePrev">Anterior</button>
            <button type="button" class="btn btn-secondary btn-sm" id="joinPageNext">Siguiente</button>
          </div>
        </div>
      <?php endif; ?>
    </section>

    <p class="small muted" style="text-align:center;">
      <a href="join.php?token=<?= h($token) ?>&reset=1">Salir del juego</a>
    </p>
  </main>
  <?php else: ?>
  <main class="join-entrance" aria-label="Acceso al juego">
    <button class="btn btn-primary" type="button" data-open-modal="game" id="joinReopen" hidden>Ver datos del juego</button>
  </main>
  <?php endif; ?>

  <div class="footer">
    <div class="brandline">Producto desarrollado por <a href="https://www.r3gsystems.com" target="_blank" rel="noopener">R3G Systems</a></div>
    <div>Amigo Secreto &middot; Soluciones tecnológicas</div>
  </div>

  <!-- Descarga automática del ticket con datos y código (solo en la primera carga tras el POST) -->
  <?php if ($autoDownloadNow !== ''): ?>
    <iframe src="<?= h($autoDownloadNow) ?>" style="display:none;" aria-hidden="true" title="Descarga automática del ticket"></iframe>
  <?php endif; ?>

  <div id="joinData" hidden
    data-initial-modal="<?= h($initialModal) ?>"
    data-last-action="<?= h($lastAction) ?>"
    data-message-action="<?= h($messageAction) ?>"
    data-message-type="<?= h($messageType) ?>"
    data-message-title="<?= h($messageTitle) ?>"
    data-message-text="<?= h($messageText) ?>"
    data-can-view="<?= $canViewJoin ? '1' : '0' ?>"
    data-pending-draw="<?= $isPendingDraw ? '1' : '0' ?>"
    data-registration-open="<?= $regOpen ? '1' : '0' ?>"></div>

  <!-- ================= PLANTILLAS DE MODALES ================= -->

  <template id="tpl-welcome">
    <?php if (!empty($group['image_path'])): ?>
      <img class="modal-image" src="<?= h($group['image_path']) ?>" alt="Imagen de <?= h($group['name']) ?>">
    <?php endif; ?>
    <p class="muted mb-8">Te invitaron a participar en</p>
    <h3 class="mb-8"><?= h($group['name']) ?></h3>
    <p class="mb-16">¿Qué quieres hacer?</p>
    <div class="actions modal-stack">
      <button type="button" class="btn btn-primary btn-block" data-open-modal="game">Jugar</button>
      <button type="button" class="btn btn-secondary btn-block" data-open-modal="lookup">Ya estoy en el juego</button>
    </div>
  </template>

  <template id="tpl-game">
    <div class="game-overview">
      <div class="game-overview-hero">
        <?php if (!empty($group['image_path'])): ?>
          <img class="game-overview-image" src="<?= h($group['image_path']) ?>" alt="Imagen de <?= h($group['name']) ?>">
        <?php else: ?>
          <div class="game-overview-image game-overview-placeholder" aria-label="Juego sin imagen">🎁</div>
        <?php endif; ?>
        <div class="game-overview-heading">
          <span class="game-overview-eyebrow">INVITACIÓN AL JUEGO</span>
          <h3><?= h($group['name']) ?></h3>
          <?php if ($descriptionLong): ?>
            <div class="rich-description-display game-description-preview"><?= descripcion_html($group['description']) ?></div>
          <?php elseif ($descriptionText !== ''): ?>
            <div class="rich-description-display"><?= descripcion_html($group['description']) ?></div>
          <?php else: ?>
            <p>Comparte la emoción de descubrir a tu amigo secreto.</p>
          <?php endif; ?>
          <span class="badge <?= h($gameStatusBadge) ?>"><?= h($gameStatusLabel) ?></span>
        </div>
      </div>

      <div class="game-overview-content">
        <div class="game-overview-stats">
          <div class="game-overview-stat"><span class="game-overview-stat-icon" aria-hidden="true">👥</span><span><strong><?= (int)$totalApproved ?></strong><small>En juego</small></span></div>
          <div class="game-overview-stat"><span class="game-overview-stat-icon" aria-hidden="true">⏳</span><span><strong><?= (int)$totalPending ?></strong><small>Por aprobar</small></span></div>
        </div>
        <h4 class="game-overview-section-title">Información del juego</h4>
        <dl class="game-overview-details">
          <div><dt>Organiza</dt><dd><?= h($group['owner_name']) ?></dd></div>
          <div><dt>Fecha límite de registro</dt><dd><?= h(date('d/m/Y H:i', $deadlineTs)) ?></dd></div>
          <div><dt>Fecha/hora del sorteo <span class="muted">(referencia)</span></dt><dd><?= $drawDateTs ? h(date('d/m/Y H:i', $drawDateTs)) : 'Por definir' ?></dd></div>
        </dl>
        <?php if ($descriptionLong): ?>
          <details class="game-overview-description">
            <summary>Leer descripción completa</summary>
            <div class="rich-description-display"><?= descripcion_html($group['description']) ?></div>
          </details>
        <?php endif; ?>
        <?php if ($drawDone): ?>
          <p class="game-overview-notice">🎉 El sorteo ya se realizó. Ingresa con tu código para conocer a tu amigo secreto.</p>
        <?php elseif (!$regOpen): ?>
          <p class="game-overview-notice">El registro ha cerrado. Si ya participas, ingresa con tu código.</p>
        <?php else: ?>
          <p class="game-overview-notice">Tu cédula solo evita registros duplicados. Guarda el código que recibirás para consultar el resultado.</p>
        <?php endif; ?>
      </div>
    </div>
  </template>

  <template id="tpl-register">
    <form method="post" autocomplete="off" class="modal-form">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="token" value="<?= h($token) ?>">
      <input type="hidden" name="action" value="register">
      <div class="field">
        <label for="reg_name">Nombre completo <span class="req">*</span></label>
        <input type="text" id="reg_name" name="display_name" required maxlength="80" placeholder="Ej: Ana Pérez" value="">
      </div>
      <div class="field">
        <label for="reg_cedula">Número de cédula <span class="req">*</span></label>
        <input type="text" id="reg_cedula" name="cedula" required maxlength="30" placeholder="Ej: 1101234567" value="">
      </div>
      <p class="small muted">La cédula se usa solo para evitar registros duplicados. No se podrá consultar el amigo secreto con la cédula.</p>
      <div class="actions modal-stack">
        <button type="submit" class="btn btn-primary btn-block">Entrar en el juego</button>
        <button type="button" class="btn btn-secondary btn-block" data-open-modal="game">Volver</button>
      </div>
    </form>
  </template>

  <template id="tpl-lookup">
    <div>
      <h3><?= h($group['name']) ?></h3>
      <p class="small muted">Para entrar a la pantalla del juego, usa el código personal que recibiste al registrarte.</p>
      <h4 class="mb-8"><?= $drawDone ? 'Conocer mi amigo secreto' : 'Consultar mi estado' ?></h4>
      <p class="small muted">Ingresa tu código de acceso para consultar. Este código es personal: no compartas tu código ni uses la cédula para consultar.</p>
      <form method="post" autocomplete="off" class="modal-form">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= h($token) ?>">
        <input type="hidden" name="action" value="lookup">
        <label for="lookup_code">Código de acceso <span class="req">*</span></label>
        <input type="text" id="lookup_code" name="code_lookup" required maxlength="20" placeholder="Ej: AB12CD34" value="" class="code-input" autocomplete="off">
        <div class="actions modal-stack">
          <button type="submit" class="btn btn-ok btn-block">Consultar mi amigo secreto</button>
        </div>
      </form>
    </div>
  </template>

  <template id="tpl-registered">
    <?php if ($registeredInfo): ?>
      <?php if ($success !== ''): ?><div class="alert alert-ok"><?= h($success) ?></div><?php endif; ?>
      <?php if (($registeredInfo['status'] ?? '') === 'pending'): ?>
        <div class="alert alert-warn">Tu registro quedó pendiente de aprobación del organizador. Podrás consultar cuando sea aprobado.</div>
      <?php endif; ?>
      <p class="muted">Guarda este código. Cuando se realice el sorteo, este código te servirá para consultar tu amigo secreto. No se podrá consultar con la cédula.</p>
      <table class="modal-table">
        <tr><th>Nombre</th><td><?= h($registeredInfo['display_name']) ?></td></tr>
        <tr><th>Identificación</th><td class="mono"><?= h($registeredInfo['cedula']) ?></td></tr>
        <tr><th>Código de acceso</th><td><span class="code-big"><?= h($registeredInfo['access_code']) ?></span></td></tr>
        <tr><th>Juego</th><td><?= h($group['name']) ?></td></tr>
        <tr><th>Estado</th><td><span class="badge <?= h($statusBadge[$registeredInfo['status']] ?? 'badge-muted') ?>"><?= h($statusLabel[$registeredInfo['status']] ?? $registeredInfo['status']) ?></span></td></tr>
      </table>
      <div class="actions modal-stack">
        <?php if ($autoDownloadUrl !== ''): ?>
          <a class="btn btn-primary btn-block" href="<?= h($autoDownloadUrl) ?>">Descargar imagen con mis datos y código</a>
          <a class="btn btn-secondary btn-block" href="<?= h($autoDownloadUrl . '&format=txt') ?>">Versión texto</a>
        <?php endif; ?>
      </div>
      <div class="actions modal-stack">
        <button type="button" class="btn btn-ok btn-block" data-open-modal="lookup">Ya estoy en el juego</button>
      </div>
      <p class="small muted">Si el navegador bloqueó la descarga automática, usa el botón para descargar la imagen.</p>
    <?php endif; ?>
  </template>

  <template id="tpl-result">
    <?php if ($myResult && $member): ?>
      <?php if ($isPendingDraw): ?>
        <p class="pending-draw-notice">Aún no hay sorteo.</p>
        <?php if ($drawDateTs && $drawDateTs > $now): ?>
          <div class="pending-draw-countdown">
            <p class="small muted mb-8">Tiempo restante para la fecha prevista del sorteo</p>
            <div class="countdown js-countdown" data-target="<?= (int)$drawDateTs * 1000 ?>" aria-label="Cuenta regresiva para el sorteo">
              <div class="box"><span class="num" data-cd="days">--</span><span class="lbl">Días</span></div>
              <div class="box"><span class="num" data-cd="hours">--</span><span class="lbl">Horas</span></div>
              <div class="box"><span class="num" data-cd="mins">--</span><span class="lbl">Minutos</span></div>
              <div class="box"><span class="num" data-cd="secs">--</span><span class="lbl">Segundos</span></div>
            </div>
            <p class="small muted mb-0" data-cd-msg></p>
          </div>
        <?php elseif ($drawDateTs): ?>
          <p class="small muted" style="text-align:center;">La fecha prevista ya pasó; espera a que el organizador realice el sorteo.</p>
        <?php else: ?>
          <p class="small muted" style="text-align:center;">La fecha del sorteo aún no está definida.</p>
        <?php endif; ?>
      <?php else: ?>
      <?php if ($error !== ''): ?>
        <div class="alert alert-<?= $receiver ? 'ok' : 'warn' ?>"><?= h($error) ?></div>
      <?php endif; ?>

      <p class="muted small mb-0">Juego</p>
      <h3 class="mb-8"><?= h($group['name']) ?></h3>
      <p class="mb-16"><span class="badge <?= h($gameStatusBadge) ?>"><?= h($gameStatusLabel) ?></span></p>

      <table class="modal-table">
        <tr><th>Nombre</th><td><?= h($member['display_name']) ?></td></tr>
        <tr><th>Identificación</th><td class="mono"><?= h($member['cedula']) ?></td></tr>
        <tr><th>Tu código</th><td><span class="code-big"><?= h((string)($member['access_code'] ?? '')) ?></span></td></tr>
        <tr><th>Estado</th><td><span class="badge <?= h($statusBadge[$member['status']] ?? 'badge-muted') ?>"><?= h($statusLabel[$member['status']] ?? $member['status']) ?></span></td></tr>
        <tr><th>Registro</th><td><?= h((string)($member['created_at'] ?? '')) ?></td></tr>
      </table>

      <?php if ($receiver): ?>
        <div class="secret-box">
          <p class="muted small mb-0">🎉 Tu amigo secreto es</p>
          <div class="secret-name"><?= h($receiver['receiver_name']) ?></div>
          <p class="small mb-8">Identificación: <span class="mono"><?= h($receiver['receiver_cedula']) ?></span></p>
          <div class="actions modal-stack">
            <a class="btn btn-primary btn-block" href="ticket.php?type=resultado&token=<?= urlencode($token) ?>&code=<?= urlencode((string)($member['access_code'] ?? '')) ?>">Descargar imagen con mi amigo secreto</a>
            <a class="btn btn-secondary btn-block" href="ticket.php?type=resultado&token=<?= urlencode($token) ?>&code=<?= urlencode((string)($member['access_code'] ?? '')) ?>&format=txt">Versión texto</a>
          </div>
        </div>
      <?php else: ?>
        <div class="alert alert-warn">Todavía no hay una asignación para tu código. Si tu registro está pendiente, espera la aprobación del organizador.</div>
      <?php endif; ?>

      <h4 class="mt-16">Participantes registrados (<?= count($visibleMembers) ?>)</h4>
      <?php if (!$visibleMembers): ?>
        <div class="empty">Todavía no hay participantes.</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="modal-table list-table">
            <thead><tr><th>#</th><th>Nombre</th><th>Estado</th></tr></thead>
            <tbody>
              <?php foreach ($visibleMembers as $i => $m): ?>
                <tr class="<?= ((int)$m['id'] === (int)$member['id']) ? 'row-me' : '' ?>">
                  <td><?= $i + 1 ?></td>
                  <td>
                    <?= h($m['display_name']) ?>
                    <?php if ((int)$m['id'] === (int)$member['id']): ?><span class="badge badge-ok">Tú</span><?php endif; ?>
                  </td>
                  <td><span class="badge <?= h($statusBadge[$m['status']] ?? 'badge-muted') ?>"><?= h($statusLabel[$m['status']] ?? $m['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <?php if ($drawDone && $notConsulted): ?>
        <h4 class="mt-16">Aún no han consultado su amigo secreto</h4>
        <ul class="list-clean">
          <?php foreach ($notConsulted as $m): ?>
            <li><span><?= h($m['display_name']) ?></span><span class="badge badge-warn">Pendiente</span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <div class="actions modal-stack">
        <button type="button" class="btn btn-secondary btn-block" data-open-modal="lookup">Consultar otro código</button>
        <button type="button" class="btn btn-secondary btn-block" data-open-modal="game">Ver datos del juego</button>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </template>

  <script src="app.js?v=<?= (int)filemtime(__DIR__ . '/../public/app.js') ?>"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const data = document.getElementById('joinData');
      if (!data) return;

      const initial = data.dataset.initialModal || 'welcome';
      const lastAction = data.dataset.lastAction || '';
      const messageAction = data.dataset.messageAction || '';
      const messageType = data.dataset.messageType || 'info';
      const messageTitle = data.dataset.messageTitle || 'Mensaje';
      const messageText = data.dataset.messageText || '';
      const registrationOpen = data.dataset.registrationOpen === '1';
      const pendingDraw = data.dataset.pendingDraw === '1';
      const canView = data.dataset.canView === '1';

      document.addEventListener('app-modal-closed', function () {
        if (canView) document.getElementById('joinDashboard').hidden = false;
        else document.getElementById('joinReopen').hidden = false;
      });

      const modals = {
        welcome:    { title: '¡Bienvenido!',         type: 'info', template: 'tpl-welcome',    size: 'lg' },
        game:       { title: 'Datos del juego',      type: 'info', template: 'tpl-game',       size: 'lg' },
        register:   { title: 'Entrar en el juego',   type: 'ok',   template: 'tpl-register' },
        lookup:     { title: 'Ya estoy en el juego', type: 'info', template: 'tpl-lookup',     size: 'lg' },
        registered: { title: '¡Registro exitoso!',   type: 'ok',   template: 'tpl-registered', size: 'lg' },
        result:     { title: pendingDraw ? 'Estado del sorteo' : 'Mi amigo secreto', type: pendingDraw ? 'info' : 'ok', template: 'tpl-result', size: pendingDraw ? undefined : 'lg' }
      };

      const hintLabels = {
        lookup: 'Ya estoy en el juego',
        register: 'Volver al registro',
        game: 'Ver juego'
      };

      function openJoinModal(name) {
        const reopen = document.getElementById('joinReopen');
        if (reopen) reopen.hidden = true;
        if (name === 'message') {
          const actions = [{ label: 'Entendido', className: 'btn btn-primary' }];
          const hint = messageAction || lastAction;
          if (hint && hintLabels[hint]) {
            actions.unshift({
              label: hintLabels[hint],
              className: 'btn btn-secondary',
              close: false,
              onClick: function () { openJoinModal(hint); }
            });
          }
          window.showAppModal({
            title: messageTitle,
            type: messageType,
            bodyText: messageText,
            actions: actions
          });
          return;
        }

        const conf = modals[name] || modals.welcome;
        const tpl = document.getElementById(conf.template);
        if (!tpl) return;
        const actions = name === 'game'
          ? [
              ...(registrationOpen ? [{ label: 'Jugar', className: 'btn btn-primary', close: false, onClick: function () { openJoinModal('register'); } }] : []),
              { label: 'Ya estoy en el juego', className: registrationOpen ? 'btn btn-secondary' : 'btn btn-primary', close: false, onClick: function () { openJoinModal('lookup'); } }
            ]
          : name === 'welcome' ? [] : [{ label: (name === 'result' || name === 'registered') ? 'Entendido' : 'Cerrar', className: 'btn btn-secondary' }];
        window.showAppModal({
          title: conf.title,
          type: conf.type,
          size: conf.size,
          bodyHtml: tpl.innerHTML,
          actions: actions
        });
        if (window.initJoinCountdown) window.initJoinCountdown();
        if (name === 'game') document.querySelector('#appModal .modal').classList.add('modal-game');
      }

      window.openJoinModal = openJoinModal;

      document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-open-modal]');
        if (!trigger) return;
        e.preventDefault();
        openJoinModal(trigger.getAttribute('data-open-modal'));
      });

      openJoinModal(initial);

      const table = document.getElementById('joinMemberTable');
      const controls = document.getElementById('joinPagination');
      if (table && controls) {
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        const pageSize = document.getElementById('joinPageSize');
        const summary = document.getElementById('joinPageSummary');
        const previous = document.getElementById('joinPagePrev');
        const next = document.getElementById('joinPageNext');
        let page = 1;

        function showPage() {
          const size = Number(pageSize.value);
          const pages = Math.max(1, Math.ceil(rows.length / size));
          page = Math.max(1, Math.min(page, pages));
          const start = (page - 1) * size;
          rows.forEach(function (row, index) {
            row.hidden = index < start || index >= start + size;
          });
          summary.textContent = 'Mostrando ' + (start + 1) + '–' + Math.min(start + size, rows.length) + ' de ' + rows.length + ' · Página ' + page + ' de ' + pages;
          previous.disabled = page === 1;
          next.disabled = page === pages;
        }

        pageSize.addEventListener('change', function () { page = 1; showPage(); });
        previous.addEventListener('click', function () { page--; showPage(); });
        next.addEventListener('click', function () { page++; showPage(); });
        controls.hidden = false;
        showPage();
      }
    });

    (function () {
      function pad(n) { return String(n).padStart(2, '0'); }
      function initCountdown(el) {
        if (!el || el.dataset.cdReady) return;
        el.dataset.cdReady = '1';
        const target = parseInt(el.dataset.target, 10);
        if (!target) return;
        const d = el.querySelector('[data-cd="days"]');
        const h = el.querySelector('[data-cd="hours"]');
        const m = el.querySelector('[data-cd="mins"]');
        const s = el.querySelector('[data-cd="secs"]');
        const msg = el.parentNode.querySelector('[data-cd-msg]');
        let timer;
        function tick() {
          if (!document.documentElement.contains(el)) { clearInterval(timer); return; }
          const diff = target - Date.now();
          if (diff <= 0) {
            if (d) d.textContent = '00';
            if (h) h.textContent = '00';
            if (m) m.textContent = '00';
            if (s) s.textContent = '00';
            if (msg) msg.textContent = 'La fecha prevista llegó. Actualiza la página para ver si ya se realizó el sorteo.';
            clearInterval(timer);
            return;
          }
          const sec = Math.floor(diff / 1000);
          if (d) d.textContent = pad(Math.floor(sec / 86400));
          if (h) h.textContent = pad(Math.floor((sec % 86400) / 3600));
          if (m) m.textContent = pad(Math.floor((sec % 3600) / 60));
          if (s) s.textContent = pad(sec % 60);
        }
        tick();
        if (target > Date.now()) timer = setInterval(tick, 1000);
      }
      function initAll() {
        document.querySelectorAll('.js-countdown[data-target]').forEach(initCountdown);
      }
      window.initJoinCountdown = initAll;
      initAll();
      document.addEventListener('DOMContentLoaded', initAll);
      document.addEventListener('click', function () { setTimeout(initAll, 0); });
      window.addEventListener('load', initAll);
    })();
  </script>
</body>
</html>
