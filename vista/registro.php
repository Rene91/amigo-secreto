<!DOCTYPE html>
<html lang="es">
<head>
  <base href="<?= h(public_base_url()) ?>/">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Crear cuenta - Amigo Secreto</title>
  <link rel="stylesheet" href="style.css?v=<?= (int)filemtime(__DIR__ . '/../public/style.css') ?>">
</head>
<body>
  <div class="topbar">
    <div class="brand"><span class="logo">🎁</span> <span>Amigo Secreto</span></div>
    <div class="nav"><a href="index.php">Iniciar sesión</a></div>
  </div>
  <main class="container auth-register">
    <div class="card">
      <h1>Crear cuenta</h1>
      <p class="muted">Crea tu cuenta para organizar juegos de amigo secreto y compartir el enlace con tu grupo.</p>
      <?php if ($error): ?><div class="js-modal-message" data-type="error" data-title="No se pudo crear la cuenta" hidden><?= h($error) ?></div><?php endif; ?>
      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <label for="name">Nombre <span class="req">*</span></label>
        <input type="text" id="name" name="name" required maxlength="80" value="<?= h($_POST['name'] ?? '') ?>">
        <label for="email">Correo electrónico <span class="req">*</span></label>
        <input type="email" id="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>">
        <div class="row">
          <div class="field">
            <label for="password">Contraseña <span class="req">*</span></label>
            <input type="password" id="password" name="password" required minlength="6">
          </div>
          <div class="field">
            <label for="password2">Confirmar contraseña <span class="req">*</span></label>
            <input type="password" id="password2" name="password2" required minlength="6">
          </div>
        </div>
        <div class="actions">
          <button type="submit" class="btn btn-primary">Crear cuenta</button>
          <a class="btn btn-secondary" href="index.php">Ya tengo cuenta</a>
        </div>
      </form>
    </div>
  </main>
  <div class="footer">
    <div class="brandline">Producto desarrollado por <a href="https://www.r3gsystems.com" target="_blank" rel="noopener">R3G Systems</a></div>
    <div>Amigo Secreto &middot; Soluciones tecnológicas</div>
  </div>
  <script src="app.js"></script>
</body>
</html>
