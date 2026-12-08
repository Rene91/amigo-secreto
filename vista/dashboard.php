<!DOCTYPE html>
<html lang="es">
<head>
  <base href="<?= h(public_base_url()) ?>/">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mis grupos - Amigo Secreto</title>
  <link rel="stylesheet" href="style.css?v=<?= (int)filemtime(__DIR__ . '/../public/style.css') ?>">
</head>
<body>
  <div class="topbar">
    <div class="brand"><span class="logo">🎁</span> <span>Amigo Secreto</span></div>
    <div class="nav">
      <span class="muted small">Hola, <?= h($user['name']) ?></span>
      <?php if ($user['role'] === 'admin'): ?><a href="admin.php">Administración</a><?php endif; ?>
      <a href="logout.php">Salir</a>
    </div>
  </div>

  <main class="container dashboard-page">
    <div class="hero">
      <h1>Mis juegos de Amigo Secreto</h1>
      <p>Crea un grupo, comparte el enlace y deja que cada persona se registre. Cuando llegue el momento, realiza el sorteo.</p>
    </div>

    <?php foreach (flashes() as $f): $ft = in_array($f['type'], ['ok','error','warn','info'], true) ? $f['type'] : 'info'; ?>
      <div class="js-modal-message" data-type="<?= h($ft) ?>" data-title="<?= h($ft === 'ok' ? 'Listo' : ($ft === 'error' ? 'Atención' : ($ft === 'warn' ? 'Aviso' : 'Información'))) ?>" hidden><?= h($f['msg']) ?></div>
    <?php endforeach; ?>
    <?php if ($error): ?><div class="js-modal-message" data-type="error" data-title="No se pudo crear el grupo" hidden><?= h($error) ?></div><?php endif; ?>

    <div class="dashboard-workspace">
    <section class="card dashboard-create">
      <h2>Crear nuevo grupo</h2>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="create_group">
        <div class="row">
          <div class="field">
            <label for="name">Nombre del juego <span class="req">*</span></label>
            <input type="text" id="name" name="name" required maxlength="100" placeholder="Ej: Amigo Secreto Oficina 2026" value="<?= h($_POST['name'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="approval_mode">Aprobación de participantes <span class="req">*</span></label>
            <select id="approval_mode" name="approval_mode">
              <option value="auto" <?= (($_POST['approval_mode'] ?? '') === 'auto') ? 'selected' : '' ?>>Automática (se aceptan al registrarse)</option>
              <option value="manual" <?= (($_POST['approval_mode'] ?? '') === 'manual') ? 'selected' : '' ?>>Manual (yo apruebo/rechazo)</option>
            </select>
          </div>
        </div>
        <label for="description">Descripción (opcional)</label>
        <?php $editorValue = (string)($_POST['description'] ?? ''); $editorContent = isset($_POST['description']) ? descripcion_limpiar_html($editorValue) : ''; include __DIR__ . '/descripcion_editor.php'; ?>
        <div class="row">
          <div class="field">
            <label for="reg_deadline">Fecha límite de registro <span class="req">*</span></label>
            <input type="datetime-local" id="reg_deadline" name="reg_deadline" required value="<?= h($_POST['reg_deadline'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="draw_date">Fecha/hora del sorteo (informativa)</label>
            <input type="datetime-local" id="draw_date" name="draw_date" value="<?= h($_POST['draw_date'] ?? '') ?>">
          </div>
        </div>
        <label for="image">Imagen del juego (opcional, máx. 2 MB)</label>
        <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/gif,image/webp">
        <div class="actions">
          <button type="submit" class="btn btn-primary">Crear grupo</button>
        </div>
      </form>
    </section>

    <section class="dashboard-groups">
    <h2>Tus grupos</h2>
    <?php if (!$groups): ?>
      <div class="card empty">Aún no has creado ningún grupo.</div>
    <?php else: ?>
      <div class="grid group-list">
        <?php foreach ($groups as $g): 
          $joinUrl = base_url() . '/join.php?token=' . $g['join_token'];
          $deadlinePast = $g['reg_deadline'] && strtotime($g['reg_deadline']) < time();
        ?>
          <div class="card group-list-card">
            <div class="group-list-heading">
              <div class="group-list-title">
                <h3 class="mb-8"><?= h($g['name']) ?></h3>
                <div class="muted small">Creado: <?= h($g['created_at']) ?></div>
              </div>
              <div>
                <?php if ($g['draw_done']): ?>
                  <span class="badge badge-ok">Sorteo realizado</span>
                <?php elseif ($deadlinePast): ?>
                  <span class="badge badge-warn">Registro cerrado</span>
                <?php else: ?>
                  <span class="badge badge-muted">Registro abierto</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="kpi">
              <div class="item"><div class="num"><?= (int)$g['approved_members'] ?></div><div class="lbl">Aprobados</div></div>
              <div class="item"><div class="num"><?= (int)$g['pending_members'] ?></div><div class="lbl">Pendientes</div></div>
            </div>
            <p class="small muted mb-8"><b>Límite de registro:</b> <?= h($g['reg_deadline']) ?></p>
            <div class="actions">
              <a class="btn btn-primary btn-sm" href="group.php?id=<?= (int)$g['id'] ?>">Administrar</a>
              <a class="btn btn-secondary btn-sm" href="<?= h($joinUrl) ?>" target="_blank" rel="noopener">Ver enlace público</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    </section>
    </div>
  </main>
  <div class="footer">
    <div class="brandline">Producto desarrollado por <a href="https://www.r3gsystems.com" target="_blank" rel="noopener">R3G Systems</a></div>
    <div>Amigo Secreto &middot; Soluciones tecnológicas</div>
  </div>
  <script src="app.js?v=<?= (int)filemtime(__DIR__ . '/../public/app.js') ?>"></script>
</body>
</html>

