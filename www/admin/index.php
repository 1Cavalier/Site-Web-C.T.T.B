<?php
// admin/index.php — Tableau de bord
require_once 'includes/auth.php';
$admin_page_active = 'dashboard';
verifierAccesAdmin('dashboard');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord — Admin CTT Brunoy</title>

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
<body class="admin-page">
<div class="admin-layout">
  <?php include 'includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-topbar">
      <h1>Tableau de bord</h1>
    </header>
    <div class="admin-content">
      <div class="dashboard-cartes">
        <a href="textes.php" class="dashboard-carte">
          <span class="dashboard-icone">✎</span>
          <h3>Textes des pages</h3>
          <p>Modifier les textes de chaque page du site</p>
        </a>
        <a href="competition.php" class="dashboard-carte">
          <span class="dashboard-icone">◆</span>
          <h3>Compétition</h3>
          <p>Équipes, classement, résultats et commentaires</p>
        </a>
        <a href="sponsors.php" class="dashboard-carte">
          <span class="dashboard-icone">★</span>
          <h3>Sponsors</h3>
          <p>Ajouter, modifier ou supprimer des sponsors</p>
        </a>
        <a href="galerie.php" class="dashboard-carte">
          <span class="dashboard-icone">⊡</span>
          <h3>Galerie</h3>
          <p>Gérer les photos du club</p>
        </a>
        <a href="calendrier.php" class="dashboard-carte">
          <span class="dashboard-icone">◫</span>
          <h3>Calendrier</h3>
          <p>Gérer les événements du calendrier</p>
        </a>
        <a href="evenements.php" class="dashboard-carte">
          <span class="dashboard-icone">▤</span>
          <h3>Événements</h3>
          <p>Gérer les actualités du club</p>
        </a>
        <a href="articles.php" class="dashboard-carte">
          <span class="dashboard-icone">≡</span>
          <h3>Articles</h3>
          <p>Rédiger et gérer les articles du club</p>
        </a>
        <a href="reseaux.php" class="dashboard-carte">
          <span class="dashboard-icone">◉</span>
          <h3>Réseaux Sociaux</h3>
          <p>Générer les visuels Instagram et miniatures YouTube</p>
        </a>
        <a href="<?= SITE_URL ?>/index.php" class="dashboard-carte dashboard-carte--site" target="_blank">
          <span class="dashboard-icone">↗</span>
          <h3>Voir le site</h3>
          <p>Ouvrir le site public dans un nouvel onglet</p>
        </a>
      </div>
    </div>
  </main>
</div>
<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
</body>
</html>