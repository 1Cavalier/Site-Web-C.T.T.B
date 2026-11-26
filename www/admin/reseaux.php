<?php
// admin/reseaux.php — Home Réseaux Sociaux (choix du générateur)
require_once 'includes/auth.php';
$admin_page_active = 'reseaux';
verifierAccesAdmin('reseaux');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Réseaux Sociaux — Admin CTT Brunoy</title>

  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="../metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Open+Sans:wght@400&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_reseaux_home.css">
</head>
<body class="admin-page">
<div class="admin-layout">
  <?php include 'includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-topbar">
      <h1>Réseaux Sociaux</h1>
    </header>
    <div class="admin-content">

      <div class="reseaux-sections">

        <!-- ===== Instagram ===== -->
        <section class="reseaux-bloc reseaux-bloc--insta">
          <h2><span class="pastille"></span> Instagram</h2>
          <div class="dashboard-cartes">
            <a href="reseaux_resultat_rencontre.php" class="dashboard-carte">
              <span class="dashboard-icone">▦</span>
              <h3>Résultat rencontre</h3>
              <p>Visuel de résultat de match (format standard)</p>
            </a>
            <a href="reseaux_barrage.php" class="dashboard-carte">
              <span class="dashboard-icone">&#9820;</span>
              <h3>Barrage</h3>
              <p>Visuel de résultat au format Barrage</p>
            </a>
          </div>
        </section>

        <!-- ===== YouTube ===== -->
        <section class="reseaux-bloc reseaux-bloc--yt">
          <h2><span class="pastille"></span> YouTube</h2>
          <div class="dashboard-cartes">
            <a href="reseaux_miniature_equipe.php" class="dashboard-carte">
              <span class="dashboard-icone">◉</span>
              <h3>Miniature Par Équipe</h3>
              <p>Miniature d'illustration pour une rencontre par équipe</p>
            </a>
            <a href="reseaux_miniature_tournoi.php" class="dashboard-carte">
              <span class="dashboard-icone">♛</span>
              <h3>Miniature Tournoi</h3>
              <p>Miniature d'illustration pour un tournoi</p>
            </a>
          </div>
        </section>

      </div>

    </div>
  </main>
</div>
<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
</body>
</html>