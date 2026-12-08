<!DOCTYPE html>
<html lang="es">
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
    <div class="nav">
      <a href="dashboard.php">Mis grupos</a>
      <?php if ($user['role'] === 'admin'): ?><a href="admin.php">Administración</a><?php endif; ?>
      <a href="logout.php">Salir</a>
    </div>
  </div>

  <main class="container group-page">
    <p><a href="dashboard.php">&larr; Volver a mis grupos</a></p>
    <div class="group-heading">
      <div class="group-heading-copy">
        <h1 class="mb-8"><?= h($group['name']) ?></h1>
        <?php if ($group['description']): ?>
          <details class="group-description">
            <summary>Ver descripción del juego</summary>
            <div class="rich-description-display muted"><?= descripcion_html($group['description']) ?></div>
          </details>
        <?php endif; ?>
      </div>
      <div>
        <?php if ((int)$group['draw_done'] === 1): ?>
          <span class="badge badge-ok">Sorteo realizado</span>
        <?php elseif ($deadlinePast): ?>
          <span class="badge badge-warn">Registro cerrado</span>
        <?php else: ?>
          <span class="badge badge-muted">Registro abierto</span>
        <?php endif; ?>
      </div>
    </div>

    <?php foreach (flashes() as $f): $ft = in_array($f['type'], ['ok','error','warn','info'], true) ? $f['type'] : 'info'; ?>
      <div class="js-modal-message" data-type="<?= h($ft) ?>" data-title="<?= h($ft === 'ok' ? 'Listo' : ($ft === 'error' ? 'Atención' : ($ft === 'warn' ? 'Aviso' : 'Información'))) ?>" hidden><?= h($f['msg']) ?></div>
    <?php endforeach; ?>

    <div class="kpi group-stats">
      <div class="item"><div class="num"><?= $approvedCount ?></div><div class="lbl">Aprobados</div></div>
      <div class="item"><div class="num"><?= $pendingCount ?></div><div class="lbl">Pendientes</div></div>
      <div class="item"><div class="num"><?= $rejectedCount ?></div><div class="lbl">Rechazados</div></div>
      <div class="item"><div class="num"><?= count($assignments) ?></div><div class="lbl">Asignaciones</div></div>
    </div>

    <div class="grid group-workspace">
    <div class="group-workspace-side">
    <section class="card group-share-card">
      <h2>Enlace para compartir</h2>
      <p class="muted small">Comparte este enlace con las personas que quieran participar. Ellas podrán registrarse y, luego del sorteo, consultar a quién les tocó.</p>
      <div class="copy-row">
        <input type="text" id="joinUrl" value="<?= h($joinUrl) ?>" readonly>
        <button type="button" class="btn btn-secondary" id="copyBtn">Copiar enlace</button>
        <a class="btn btn-primary" href="<?= h($joinUrl) ?>" target="_blank" rel="noopener">Abrir</a>
      </div>
    </section>

      <section class="card group-draw-card">
        <h2>Sorteo</h2>
        <p class="small"><b>Límite de registro:</b> <?= h($group['reg_deadline']) ?></p>
        <p class="small"><b>Fecha del sorteo (referencia):</b> <?= $group['draw_date'] ? h($group['draw_date']) : '<span class="muted">No definida</span>' ?></p>
        <p class="small"><b>Aprobación:</b> <?= $group['approval_mode'] === 'manual' ? 'Manual (tú apruebas)' : 'Automática' ?></p>

        <?php if ((int)$group['draw_done'] === 0): ?>
          <div class="alert alert-info small">El sorteo tomará a todos los participantes <b>aprobados</b> y asignará a cada uno un amigo secreto al azar (nadie se asigna a sí mismo).</div>
          <form method="post" onsubmit="return confirm('¿Realizar el sorteo ahora? Se asignará un amigo secreto a cada participante aprobado.');">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $groupId ?>">
            <input type="hidden" name="action" value="run_draw">
            <button class="btn btn-ok" type="submit">Realizar sorteo ahora</button>
          </form>
        <?php else: ?>
          <div class="alert alert-ok">El sorteo ya fue realizado. Los participantes pueden consultar su resultado en el enlace público.</div>
          <form method="post" onsubmit="return confirm('Esto borrará las asignaciones actuales. ¿Seguro que quieres reiniciar el sorteo?');">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $groupId ?>">
            <input type="hidden" name="action" value="reset_draw">
            <button class="btn btn-danger" type="submit">Reiniciar sorteo</button>
          </form>
        <?php endif; ?>
      </section>
    </div>

      <section class="card group-config-card">
        <h2>Configuración del grupo</h2>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= $groupId ?>">
          <input type="hidden" name="action" value="update_group">
          <div class="row">
            <div class="field">
              <label>Nombre del juego <span class="req">*</span></label>
              <input type="text" name="name" required maxlength="100" value="<?= h($group['name']) ?>">
            </div>
            <div class="field">
              <label>Aprobación de participantes <span class="req">*</span></label>
              <select name="approval_mode">
                <option value="auto" <?= $group['approval_mode'] === 'auto' ? 'selected' : '' ?>>Automática</option>
                <option value="manual" <?= $group['approval_mode'] === 'manual' ? 'selected' : '' ?>>Manual (yo apruebo/rechazo)</option>
              </select>
            </div>
          </div>
          <label>Descripción</label>
          <?php $editorValue = (string)$group['description']; $editorContent = descripcion_html($editorValue); include __DIR__ . '/descripcion_editor.php'; ?>
          <div class="row">
            <div class="field">
              <label>Fecha límite de registro <span class="req">*</span></label>
              <input type="datetime-local" name="reg_deadline" required value="<?= h(date('Y-m-d\TH:i', strtotime($group['reg_deadline']))) ?>">
            </div>
            <div class="field">
              <label>Fecha/hora del sorteo (referencia)</label>
              <input type="datetime-local" name="draw_date" value="<?= $group['draw_date'] ? h(date('Y-m-d\TH:i', strtotime($group['draw_date']))) : '' ?>">
            </div>
          </div>
          <label>Imagen del juego (opcional)</label>
          <?php if (!empty($group['image_path'])): ?>
            <div class="mb-8">
              <img src="<?= h($group['image_path']) ?>" alt="Imagen del grupo" style="max-width:180px; width:100%; border-radius:10px; border:1px solid var(--border);">
            </div>
            <label style="font-weight:normal;"><input type="checkbox" name="remove_image" value="1"> Quitar imagen actual</label>
          <?php endif; ?>
          <input type="file" name="image" accept="image/png,image/jpeg,image/gif,image/webp">
          <div class="actions">
            <button class="btn btn-primary" type="submit">Guardar cambios</button>
          </div>
        </form>
      </section>
    </div>

    <div class="card">
      <h2>Participantes registrados</h2>
      <?php if (!$members): ?>
        <div class="empty">Aún no hay participantes registrados. Comparte el enlace para que se inscriban.</div>
      <?php else: ?>
        <div class="table-wrap" role="region" aria-label="Participantes registrados" tabindex="0">
          <table class="members-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Nombre</th>
                <th>Identificación</th>
                <th>Código</th>
                <th>Estado</th>
                <th>Registrado</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($members as $i => $m): ?>
                <tr>
                  <td data-label="#"><?= $i + 1 ?></td>
                  <td data-label="Nombre"><?= h($m['display_name']) ?></td>
                  <td data-label="Identificación" class="mono"><?= h($m['cedula']) ?></td>
                  <td data-label="Código" class="mono"><?= h($m['access_code'] ?? '') ?></td>
                  <td data-label="Estado">
                    <?php if ($m['status'] === 'approved'): ?><span class="badge badge-ok">Aprobado</span>
                    <?php elseif ($m['status'] === 'pending'): ?><span class="badge badge-warn">Pendiente</span>
                    <?php else: ?><span class="badge badge-danger">Rechazado</span><?php endif; ?>
                  </td>
                  <td data-label="Registrado" class="small muted"><?= h($m['created_at']) ?></td>
                  <td data-label="Acciones">
                    <div class="actions" style="margin-top:0;">
                      <a class="btn btn-secondary btn-sm" href="ticket.php?type=admin&format=img&group_id=<?= $groupId ?>&member_id=<?= (int)$m['id'] ?>">Ticket (imagen)</a>
                      <a class="btn btn-secondary btn-sm" href="ticket.php?type=admin&format=txt&group_id=<?= $groupId ?>&member_id=<?= (int)$m['id'] ?>">Texto</a>
                      <?php if ((int)$group['draw_done'] === 0): ?>
                        <?php if ($m['status'] !== 'approved'): ?>
                          <form method="post" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= $groupId ?>">
                            <input type="hidden" name="action" value="member_status">
                            <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                            <input type="hidden" name="status" value="approved">
                            <button class="btn btn-ok btn-sm" type="submit">Aprobar</button>
                          </form>
                        <?php endif; ?>
                        <?php if ($m['status'] !== 'rejected'): ?>
                          <form method="post" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= $groupId ?>">
                            <input type="hidden" name="action" value="member_status">
                            <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                            <input type="hidden" name="status" value="rejected">
                            <button class="btn btn-secondary btn-sm" type="submit">Rechazar</button>
                          </form>
                        <?php endif; ?>
                        <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar a este participante?');">
                          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                          <input type="hidden" name="id" value="<?= $groupId ?>">
                          <input type="hidden" name="action" value="delete_member">
                          <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                          <button class="btn btn-danger btn-sm" type="submit">Eliminar</button>
                        </form>
                      <?php else: ?>
                        <span class="muted small">Sorteo realizado</span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <?php if ((int)$group['draw_done'] === 1): ?>
      <div class="card">
        <h2>Consulta de participantes (post-sorteo)</h2>
        <p class="muted small">Quiénes ya ingresaron a ver su amigo secreto y quiénes faltan.</p>
        <div class="table-wrap" role="region" aria-label="Consulta de participantes" tabindex="0">
          <table>
            <thead><tr><th>Participante</th><th>Identificación</th><th>Estado de consulta</th></tr></thead>
            <tbody>
              <?php foreach ($members as $m): if ($m['status'] !== 'approved') continue; ?>
                <tr>
                  <td><?= h($m['display_name']) ?></td>
                  <td class="mono"><?= h($m['cedula']) ?></td>
                  <td>
                    <?php if (!empty($m['consulted_at'])): ?>
                      <span class="badge badge-ok">Ya consultó</span>
                      <span class="small muted">(<?= h($m['consulted_at']) ?>)</span>
                    <?php else: ?>
                      <span class="badge badge-warn">Aún no consulta</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <?php if ((int)$group['draw_done'] === 1 && $assignments): ?>
      <div class="card">
        <details>
          <summary style="cursor:pointer; font-weight:700;">Ver asignaciones (privado - solo organizador)</summary>
          <p class="muted small mt-16">Esta información es confidencial. Se muestra solo para administración.</p>
          <div class="table-wrap" role="region" aria-label="Asignaciones privadas" tabindex="0">
            <table>
              <thead><tr><th>Participante</th><th>Le tocó</th></tr></thead>
              <tbody>
                <?php foreach ($assignments as $a): ?>
                  <tr>
                    <td><?= h($a['giver_name']) ?> <span class="muted small">(<?= h($a['giver_cedula']) ?>)</span></td>
                    <td><?= h($a['receiver_name']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </details>
      </div>
    <?php endif; ?>

    <div class="card">
      <details>
        <summary style="cursor:pointer; font-weight:700; color:#991b1b;">Zona peligrosa</summary>
        <p class="muted small mt-16">Eliminar el grupo borrará participantes, asignaciones e imagen.</p>
        <form method="post" onsubmit="return confirm('¿Eliminar este grupo por completo? Esta acción no se puede deshacer.');">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= $groupId ?>">
          <input type="hidden" name="action" value="delete_group">
          <button class="btn btn-danger" type="submit">Eliminar grupo</button>
        </form>
      </details>
    </div>
  </main>

  <script>
    const copyBtn = document.getElementById('copyBtn');
    const joinUrl = document.getElementById('joinUrl');
    if (copyBtn && joinUrl) {
      copyBtn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(joinUrl.value);
          copyBtn.textContent = '¡Copiado!';
          setTimeout(() => copyBtn.textContent = 'Copiar enlace', 1800);
        } catch (e) {
          joinUrl.select();
          document.execCommand('copy');
          copyBtn.textContent = '¡Copiado!';
          setTimeout(() => copyBtn.textContent = 'Copiar enlace', 1800);
        }
      });
    }
  </script>
  <div class="footer">
    <div class="brandline">Producto desarrollado por <a href="https://www.r3gsystems.com" target="_blank" rel="noopener">R3G Systems</a></div>
    <div>Amigo Secreto &middot; Soluciones tecnológicas</div>
  </div>
  <script src="app.js?v=<?= (int)filemtime(__DIR__ . '/../public/app.js') ?>"></script>
</body>
</html>

