<?php
// admin/403.php — Page d'accès refusé
// Appelée par verifierAccesAdmin() (admin/includes/auth.php) quand un
// compte 'admin' tente d'accéder à une page réservée au super-admin,
// que ce soit via un lien direct ou une URL tapée à la main.
// N'inclut PAS auth.php lui-même : elle est require-d PAR auth.php,
// $admin_login est donc déjà disponible.
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Accès refusé — Admin CTT Brunoy</title>

  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Open+Sans:wght@400&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
</head>
<body class="admin-login-page">

  <div class="login-wrapper">
    <div class="login-card">

      <div class="login-header">
        <img src="<?= SITE_URL ?>/metadonnee/Image/Officiels/Logo_48p.png"
             alt="Logo CTT Brunoy" width="64" height="64">
        <h1>Accès refusé</h1>
        <p>Cette page est réservée à l'administrateur principal.</p>
      </div>

      <div class="alerte alerte-erreur" role="alert">
        Ton compte (<?= e($admin_login ?? '') ?>) n'a pas accès à cette section.
        Si tu penses que c'est une erreur, contacte Quentin.
      </div>

      <a href="<?= SITE_URL ?>/admin/index.php" class="login-retour">‹ Retour au tableau de bord</a>

    </div>
  </div>

</body>
</html>
