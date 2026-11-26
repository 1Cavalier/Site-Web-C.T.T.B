<?php
// admin/textes.php — Menu « Textes des pages » : une carte par page
// publique, chacune menant à son éditeur dans admin/Page/textes_*.php.
require_once 'includes/auth.php';
$admin_page_active = 'textes';
verifierAccesAdmin('textes');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Textes des pages — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_textes.css">
</head>
<body class="admin-page">
<div class="admin-layout">
  <?php include 'includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-topbar">
      <h1>Modification des textes</h1>
    </header>
    <div class="admin-content">
      <p class="pages-intro">Sélectionnez la page que vous souhaitez modifier.</p>
      <div class="pages-grille">
        <a href="Page/textes_accueil.php" class="page-card">
          <span class="page-card-icon">&#8962;</span>
          <div class="page-card-info">
            <strong>Page Accueil</strong>
            <small>Présentation · Histoire · Sponsors</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_creneaux.php" class="page-card">
          <span class="page-card-icon">&#9719;</span>
          <div class="page-card-info">
            <strong>Créneaux</strong>
            <small>Horaires · Encadrants · Texte d'intro</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_inscription.php" class="page-card">
          <span class="page-card-icon">&#9998;</span>
          <div class="page-card-info">
            <strong>Inscription</strong>
            <small>Intro · Documents · Inscription en ligne · Tarifs</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_boutique.php" class="page-card">
          <span class="page-card-icon">&euro;</span>
          <div class="page-card-info">
            <strong>Boutique</strong>
            <small>Intro · Articles · Paiement &amp; retrait</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_reglement.php" class="page-card">
          <span class="page-card-icon">&sect;</span>
          <div class="page-card-info">
            <strong>Règlement intérieur</strong>
            <small>Intro · Sections · Paragraphes</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_contact.php" class="page-card">
          <span class="page-card-icon">@</span>
          <div class="page-card-info">
            <strong>Contact</strong>
            <small>Introduction · Coordonnées · Google Maps</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_mentionlegale.php" class="page-card">
          <span class="page-card-icon">&para;</span>
          <div class="page-card-info">
            <strong>Mentions légales</strong>
            <small>Éditeur · Hébergeur · Siège social · Propriété intellectuelle</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_confidentialite.php" class="page-card">
          <span class="page-card-icon">&#9679;</span>
          <div class="page-card-info">
            <strong>Politique de confidentialité</strong>
            <small>Traitement des données · Cookies · Droits RGPD · Contact</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_galerie.php" class="page-card">
          <span class="page-card-icon">&#9635;</span>
          <div class="page-card-info">
            <strong>Galerie Photos</strong>
            <small>Titre &amp; texte d'introduction</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_evenements.php" class="page-card">
          <span class="page-card-icon">&#8801;</span>
          <div class="page-card-info">
            <strong>Événements</strong>
            <small>Titre &amp; texte d'introduction</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_competition.php" class="page-card">
          <span class="page-card-icon">&#9819;</span>
          <div class="page-card-info">
            <strong>Compétition</strong>
            <small>Titre, intro &amp; Tournois Annexes</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
        <a href="Page/textes_calendrier.php" class="page-card">
          <span class="page-card-icon">&#9638;</span>
          <div class="page-card-info">
            <strong>Calendrier</strong>
            <small>Titre &amp; texte d'introduction</small>
          </div>
          <span class="page-card-arrow">›</span>
        </a>
      </div>
    </div>
  </main>
</div>
<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
</body>
</html>