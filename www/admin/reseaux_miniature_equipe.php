<?php
// admin/reseaux_miniature_equipe.php — Générateur de miniatures YouTube
// « Par équipe » (canvas). Réservé au super-admin (ADMIN_PAGES_SUPERADMIN).
// Chaque numéro d'équipe a son fond dédié dans metadonnee/Image/Fond/.
require_once 'includes/auth.php';
$admin_page_active = 'reseaux';
verifierAccesAdmin('reseaux');

// Correspondance n° d'équipe -> fond (logique fixe du club)
// 1=bleu, 2=rouge, 3=vert, 4=noir/marron, 5=violet, 6=crème
$fondsParEquipe = [
    1 => ['fichier' => 'Equipe_1.png', 'clair' => false], // bleu
    2 => ['fichier' => 'Equipe_2.png', 'clair' => false], // rouge
    3 => ['fichier' => 'Equipe_3.png', 'clair' => false], // vert
    4 => ['fichier' => 'Equipe_4.png', 'clair' => false], // noir cuivre
    5 => ['fichier' => 'Equipe_5.png', 'clair' => false], // violet
    6 => ['fichier' => 'Equipe_6.png', 'clair' => true],  // crème (texte foncé)
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Miniature Par Équipe — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_reseaux_miniature_equipe.css">
</head>
<body class="admin-page">
<div class="admin-layout">
  <?php include 'includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-topbar">
      <a href="reseaux.php" class="admin-retour">← Réseaux Sociaux</a>
      <h1>YouTube — Miniature Par Équipe</h1>
    </header>
    <div class="admin-content">

      <div class="mini-layout">
        <section class="mini-form" aria-label="Paramètres de la miniature">

          <div class="champ">
            <label for="f-equipe">Numéro d'équipe</label>
            <input type="text" id="f-equipe" value="1" maxlength="2" inputmode="numeric">
            <span class="mini-fond-info" id="fond-info">Fond : bleu (équipe 1)</span>
          </div>

          <div class="champ">
            <label for="f-division">Division</label>
            <input type="text" id="f-division" value="D1" maxlength="6" placeholder="D1, PR, R4…">
          </div>

          <div class="champ-double">
            <div class="champ">
              <label for="f-phase">Phase</label>
              <select id="f-phase">
                <option value="1" selected>1</option>
                <option value="2">2</option>
              </select>
            </div>
            <div class="champ">
              <label for="f-journee">Journée</label>
              <select id="f-journee">
                <?php for ($j = 1; $j <= 7; $j++): ?>
                  <option value="<?= $j ?>" <?= $j === 1 ? 'selected' : '' ?>>J<?= $j ?></option>
                <?php endfor; ?>
              </select>
            </div>
          </div>

          <div class="champ">
            <label for="f-adversaire">Équipe adverse</label>
            <input type="text" id="f-adversaire" value="ETAMPES" placeholder="ex : STE GENEVIEVE DES BOIS">
            <small>Brunoy est toujours à gauche.</small>
          </div>

          <fieldset class="champ-groupe">
            <legend>Joueur Brunoy</legend>
            <div class="champ-double">
              <div class="champ">
                <label for="f-j1-nom">Nom &amp; prénom</label>
                <input type="text" id="f-j1-nom" value="Nom Prenom">
              </div>
              <div class="champ champ-pts">
                <label for="f-j1-pts">Points</label>
                <input type="text" id="f-j1-pts" value="500" maxlength="4" inputmode="numeric">
              </div>
            </div>
          </fieldset>

          <fieldset class="champ-groupe">
            <legend>Joueur adverse</legend>
            <div class="champ-double">
              <div class="champ">
                <label for="f-j2-nom">Nom &amp; prénom</label>
                <input type="text" id="f-j2-nom" value="Nom Prenom">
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

<script>
  window.SITE_URL = "<?= SITE_URL ?>";
  // Correspondance équipe -> fond, fournie par le PHP
  window.FONDS_PAR_EQUIPE = <?= json_encode($fondsParEquipe) ?>;
  window.LIBELLES_FONDS = {1:'bleu',2:'rouge',3:'vert',4:'noir',5:'violet',6:'crème'};
</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/reseaux_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/reseaux_miniature_equipe.js" defer></script>
</body>
</html>