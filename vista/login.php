<!DOCTYPE html>
<html lang="es">
<head>
  <base href="<?= h(public_base_url()) ?>/">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Amigo Secreto - Iniciar sesión</title>
  <link rel="stylesheet" href="style.css?v=<?= (int)filemtime(__DIR__ . '/../public/style.css') ?>">
</head>
<body>
  <div class="topbar">
    <div class="brand"><span class="logo">🎁</span> <span>Amigo Secreto</span></div>
    <div class="nav">
      <a href="registro.php">Crear cuenta</a>
    </div>
  </div>

  <main class="container auth-layout">
    <div class="hero">
      <h1>Organiza tu Amigo Secreto</h1>
      <p>Crea tu grupo, comparte el enlace con tus amigos, define la fecha límite y realiza el sorteo de forma fácil y segura.</p>
    </div>

    <div class="card">
      <h2>Iniciar sesión</h2>
      <?php if ($error): ?><div class="js-modal-message" data-type="error" data-title="No se pudo iniciar sesión" hidden><?= h($error) ?></div><?php endif; ?>
      <?php foreach (flashes() as $f): $ft = in_array($f['type'], ['ok','error','warn','info'], true) ? $f['type'] : 'info'; ?>
        <div class="js-modal-message" data-type="<?= h($ft) ?>" data-title="<?= h($ft === 'ok' ? 'Listo' : ($ft === 'error' ? 'Atención' : ($ft === 'warn' ? 'Aviso' : 'Información'))) ?>" hidden><?= h($f['msg']) ?></div>
      <?php endforeach; ?>
      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <label for="email">Correo electrónico <span class="req">*</span></label>
        <input type="email" id="email" name="email" required placeholder="tu@correo.com" value="<?= h($_POST['email'] ?? '') ?>">
        <label for="password">Contraseña <span class="req">*</span></label>
        <input type="password" id="password" name="password" required placeholder="Tu contraseña">
        <div class="actions">
          <button type="submit" class="btn btn-primary">Entrar</button>
          <a class="btn btn-secondary" href="registro.php">Crear una cuenta</a>
        </div>
      </form>
    </div>

    <div class="card">
      <h3>¿Te invitaron a un juego?</h3>
      <p class="muted mb-0">No necesitas cuenta. Abre el enlace que te compartieron (se ve como <span class="mono">join.php?token=...</span>) para registrarte y ver el resultado del sorteo.</p>
    </div>
  </main>
  <div class="footer">
    <div class="brandline">Producto desarrollado por <a href="https://www.r3gsystems.com" target="_blank" rel="noopener">R3G Systems</a></div>
    <div>Amigo Secreto &middot; Soluciones tecnológicas</div>
  </div>
  <script src="app.js"></script>
</body>
</html>
