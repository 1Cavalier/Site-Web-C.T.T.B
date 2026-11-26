<?php
// admin/reseaux_miniature_tournoi.php — Générateur miniature YouTube « Tournoi »
require_once 'includes/auth.php';
$admin_page_active = 'reseaux';
verifierAccesAdmin('reseaux');

$moments = [
    'Match de Poule',
    '64ème de Final',
    '32ème de Final',
    '16ème de Final',
    '8ème de Final',
    'Quart de Final',
    'Demi Final',
    'Petite Final',
    'Final',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Miniature Tournoi — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_reseaux_miniature_tournoi.css">
</head>
<body class="admin-page">
<div class="admin-layout">
  <?php include 'includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-topbar">
      <a href="reseaux.php" class="admin-retour">← Réseaux Sociaux</a>
      <h1>YouTube — Miniature Tournoi</h1>
    </header>
    <div class="admin-content">

      <div class="mini-layout">
        <section class="mini-form" aria-label="Paramètres de la miniature">

          <fieldset class="champ-groupe">
            <legend>Nom du tournoi</legend>
            <div class="champ">
              <label for="f-tournoi1">Ligne 1</label>
              <input type="text" id="f-tournoi1" value="TOURNOI DE" placeholder="ex : TOURNOI DE">
            </div>
            <div class="champ" style="margin-top:10px;">
              <label for="f-tournoi2">Ligne 2 (facultatif)</label>
              <input type="text" id="f-tournoi2" value="MAISONS ALFORT" placeholder="ex : MAISONS ALFORT">
            </div>
          </fieldset>

          <fieldset class="champ-groupe">
            <legend>Tableau</legend>
            <div class="champ">
              <input type="text" id="f-tableau" value="-13" placeholder="ex : -13 ou Toutes Séries">
            </div>
            <label class="champ-inline" style="margin-top:8px;">
              <input type="checkbox" id="f-tableau-prefix" checked>
              Ajouter « TABLEAU » devant
            </label>
          </fieldset>

          <div class="champ">
            <label for="f-moment">Moment</label>
            <select id="f-moment">
              <?php foreach ($moments as $m): ?>
                <option value="<?= e($m) ?>" <?= $m === '32ème de Final' ? 'selected' : '' ?>><?= e($m) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <fieldset class="champ-groupe">
            <legend>Joueur 1</legend>
            <div class="champ-double">
              <div class="champ">
                <label for="f-j1-nom">Nom &amp; prénom</label>
                <input type="text" id="f-j1-nom" value="NOM Prénom">
              </div>
              <div class="champ champ-pts">
                <label for="f-j1-pts">Points</label>
                <input type="text" id="f-j1-pts" value="500" maxlength="4" inputmode="numeric">
              </div>
            </div>
          </fieldset>

          <fieldset class="champ-groupe">
            <legend>Joueur 2 (adversaire)</legend>
            <div class="champ-double">
              <div class="champ">
                <label for="f-j2-nom">Nom &amp; prénom</label>
                <input type="text" id="f-j2-nom" value="NOM Prénom">
              </div>
              <div class="champ champ-pts">
                <label for="f-j2-pts">Points</label>
                <input type="text" id="f-j2-pts" value="500" maxlength="4" inputmode="numeric">
              </div>
            </div>
          </fieldset>

          <button type="button" id="btn-telecharger" class="btn-mini">
            Télécharger la miniature (PNG)
          </button>
        </section>

        <section class="mini-apercu" aria-label="Aperçu">
          <div class="mini-canvas-cadre">
            <canvas id="mini-canvas" width="1536" height="1024"></canvas>
          </div>
          <p class="mini-note">Aperçu en direct — export en 1536 × 1024 px.</p>
        </section>
      </div>

    </div>
  </main>
</div>

<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/reseaux_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/reseaux_miniature_tournoi.js" defer></script>
</body>
</html>