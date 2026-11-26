<?php
// admin/login.php
require_once dirname(__DIR__) . '/config.php';
startSecureSession();

// Déjà connecté → dashboard
if (!empty($_SESSION['admin_id'])) {
    redirect(SITE_URL . '/admin/index.php');
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT id, login, password_hash, role FROM admins WHERE login = ? LIMIT 1');
        $stmt->execute([$login]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            // Connexion réussie
            session_regenerate_id(true);
            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['admin_login'] = $admin['login'];
            $_SESSION['admin_role']  = $admin['role'];
            $_SESSION['last_regen']  = time();

            // Mettre à jour la date de dernière connexion
            $pdo->prepare('UPDATE admins SET derniere_connexion = NOW() WHERE id = ?')
                ->execute([$admin['id']]);

            redirect(SITE_URL . '/admin/index.php');
        } else {
            // Pause anti-brute-force
            sleep(1);
            $erreur = 'Identifiants incorrects.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administration — CTT Brunoy</title>

  <!-- Favicons -->
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="../metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Open+Sans:wght@400&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
</head>
<body class="admin-login-page">

  <div class="login-wrapper">

    <div class="login-card">

      <!-- Logo + titre -->
      <div class="login-header">
        <img src="<?= SITE_URL ?>/metadonnee/Image/Officiels/Logo_48p.png"
             alt="Logo CTT Brunoy" width="64" height="64">
        <h1>Administration</h1>
        <p>Club de Tennis de Table de Brunoy</p>
      </div>

      <!-- Message d'erreur -->
      <?php if ($erreur !== '') : ?>
      <div class="alerte alerte-erreur" role="alert">
        <?= e($erreur) ?>
      </div>
      <?php endif; ?>

      <!-- Formulaire -->
      <form method="POST" action="" class="login-form">

        <div class="form-groupe">
          <label for="login">Identifiant</label>
          <input type="text"
                 id="login"
                 name="login"
                 value="<?= e($_POST['login'] ?? '') ?>"
                 autocomplete="username"
                 required
                 autofocus>
        </div>

        <div class="form-groupe">
          <label for="password">Mot de passe</label>
          <input type="password"
                 id="password"
                 name="password"
                 autocomplete="current-password"
                 required>
        </div>

        <button type="submit" class="btn login-btn">
          Se connecter
        </button>

      </form>

      <a href="<?= SITE_URL ?>/index.php" class="login-retour">‹ Retour à l'accueil</a>

    </div>

  </div>

</body>
</html>