<?php
// admin/reseaux_barrage.php — Visuel Instagram « Barrage »
// Saisie manuelle des barrages (Brunoy vs équipe d'une autre division),
// rendu carré 1080x1080 en canvas. Jusqu'à 6 barrages, sections M/F.
require_once 'includes/auth.php';
$admin_page_active = 'reseaux';
verifierAccesAdmin('reseaux');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Barrage — Admin CTT Brunoy</title>

  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="../metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Anton&family=Barlow+Condensed:wght@500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_reseaux_commun.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_reseaux_barrage.css">
</head>
<body class="admin-page">
<div class="admin-layout">
  <?php include 'includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-topbar">
      <a href="reseaux.php" class="admin-retour">← Réseaux Sociaux</a>
      <h1>Instagram — Barrage</h1>
    </header>
    <div class="admin-content">

      <div class="br-layout">
        <section class="br-form">
          <div id="br-liste" style="display:flex;flex-direction:column;gap:14px;"></div>
          <button type="button" id="btn-ajouter" class="btn-outline">+ Ajouter un barrage</button>
          <button type="button" id="btn-telecharger" class="btn-mini" style="margin-top:6px;">
            Télécharger le visuel (PNG)
          </button>
        </section>

        <section class="br-apercu">
          <div class="br-canvas-cadre">
            <canvas id="br-canvas" width="1080" height="1080"></canvas>
          </div>
          <p class="br-note">Aperçu en direct — export en 1080 × 1080 px. Maximum 6 barrages.</p>
        </section>
      </div>

    </div>
  </main>
</div>

<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/reseaux_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/reseaux_barrage.js" defer></script>
</body>
</html>