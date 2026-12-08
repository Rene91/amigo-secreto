<!DOCTYPE html>
<html lang="es">
<head>
  <base href="<?= h(public_base_url()) ?>/">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administración - Amigo Secreto</title>
  <link rel="stylesheet" href="style.css?v=<?= (int)filemtime(__DIR__ . '/../public/style.css') ?>">
</head>
<body>
  <div class="topbar">
    <div class="brand"><span class="logo">🎁</span> <span>Amigo Secreto</span></div>
    <div class="nav">
      <span class="muted small">Admin: <?= h($admin['name']) ?></span>
      <a href="dashboard.php">Mis grupos</a>
      <a href="logout.php">Salir</a>
    </div>
  </div>

  <main class="container admin-page">
    <h1>Panel de administración</h1>
    <p class="muted">Administra las cuentas de usuarios que organizan juegos de amigo secreto.</p>

    <?php foreach (flashes() as $f): $ft = in_array($f['type'], ['ok','error','warn','info'], true) ? $f['type'] : 'info'; ?>
      <div class="js-modal-message" data-type="<?= h($ft) ?>" data-title="<?= h($ft === 'ok' ? 'Listo' : ($ft === 'error' ? 'Atención' : ($ft === 'warn' ? 'Aviso' : 'Información'))) ?>" hidden><?= h($f['msg']) ?></div>
    <?php endforeach; ?>

    <div class="kpi">
      <div class="item"><div class="num"><?= $stats['users'] ?></div><div class="lbl">Usuarios total</div></div>
      <div class="item"><div class="num"><?= $stats['owners'] ?></div><div class="lbl">Organizadores</div></div>
      <div class="item"><div class="num"><?= $stats['groups'] ?></div><div class="lbl">Grupos creados</div></div>
    </div>

    <div class="grid admin-overview">
      <div class="card">
        <h2>Crear usuario</h2>
        <form method="post" class="admin-create-form">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="create_user">
          <div class="field">
            <label>Nombre <span class="req">*</span></label>
            <input type="text" name="name" required maxlength="80">
          </div>
          <div class="field">
            <label>Correo <span class="req">*</span></label>
            <input type="email" name="email" required>
          </div>
          <div class="field">
            <label>Contraseña temporal <span class="req">*</span></label>
            <input type="text" name="password" required minlength="6" placeholder="Mínimo 6 caracteres">
          </div>
          <div class="field">
            <label>Rol <span class="req">*</span></label>
            <select name="role">
              <option value="owner">Organizador (puede crear grupos)</option>
              <option value="admin">Administrador</option>
            </select>
          </div>
          <div class="actions"><button class="btn btn-primary" type="submit">Crear usuario</button></div>
        </form>
      </div>

      <div class="card">
        <h2>Notas</h2>
        <ul class="muted" style="margin:0; padding-left:18px;">
          <li>Los <b>organizadores</b> crean grupos y comparten el enlace de registro.</li>
          <li>Puedes desactivar una cuenta para bloquear su acceso sin borrar sus datos.</li>
          <li>Al eliminar un usuario se eliminan también sus grupos y sus datos asociados.</li>
          <li>El administrador no puede eliminarse a sí mismo.</li>
          <li>La contraseña por defecto del admin inicial es <span class="mono">admin123</span> (cámbiala).</li>
        </ul>
      </div>
    </div>

    <div class="card">
      <h2>Usuarios registrados</h2>
      <div class="table-wrap" role="region" aria-label="Usuarios registrados" tabindex="0">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Nombre</th>
              <th>Correo</th>
              <th>Rol</th>
              <th>Grupos</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td data-label="Nombre"><?= h($u['name']) ?></td>
                <td data-label="Correo" class="mono"><?= h($u['email']) ?></td>
                <td data-label="Rol"><?= $u['role'] === 'admin' ? '<span class="badge badge-warn">Admin</span>' : '<span class="badge badge-muted">Organizador</span>' ?></td>
                <td data-label="Grupos"><?= (int)$u['group_count'] ?></td>
                <td data-label="Estado"><?= $u['status'] === 'active' ? '<span class="badge badge-ok">Activo</span>' : '<span class="badge badge-danger">Inactivo</span>' ?></td>
                <td data-label="Acciones">
                  <div class="actions" style="margin-top:0;">
                    <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="btn btn-secondary btn-sm" type="submit"><?= $u['status'] === 'active' ? 'Desactivar' : 'Activar' ?></button>
                      </form>
                      <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar este usuario? También se eliminarán sus grupos y datos. Esta acción no se puede deshacer.');">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_user">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="btn btn-danger btn-sm" type="submit">Eliminar</button>
                      </form>
                    <?php else: ?>
                      <span class="muted small">Tu cuenta</span>
                    <?php endif; ?>
                  </div>
                  <details class="mt-16">
                    <summary class="small muted" style="cursor:pointer;">Resetear contraseña</summary>
                    <form method="post" style="margin-top:8px;">
                      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="reset_password">
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                      <div class="row">
                        <div class="field"><input type="text" name="new_password" placeholder="Nueva contraseña" minlength="6" required></div>
                        <div class="field" style="flex:0 0 auto;"><button class="btn btn-secondary btn-sm" type="submit">Guardar</button></div>
                      </div>
                    </form>
                  </details>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
  <div class="footer">
    <div class="brandline">Producto desarrollado por <a href="https://www.r3gsystems.com" target="_blank" rel="noopener">R3G Systems</a></div>
    <div>Amigo Secreto &middot; Soluciones tecnológicas</div>
  </div>
  <script src="app.js"></script>
</body>
</html>
