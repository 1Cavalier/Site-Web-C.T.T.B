<?php
// reglement.php — Page publique du règlement intérieur
$page_courante = 'reglement';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// Aperçu de brouillon (admin uniquement)
$b = chargerBrouillon('reglement');

// Mode aperçu : masque nav et footer
$masquerChrome = !empty($_GET['apercu']);

// Lecture en base (priorité brouillon via getTexte/getTexteJson, aucune valeur par défaut)
$intro_titre = getTexte($pdo, 'reglement_intro_titre', '', $b);
$intro_texte = getTexte($pdo, 'reglement_intro_texte', '', $b);
$pdf_url     = getTexte($pdo, 'reglement_pdf_url', '', $b);
$date_modif  = getTexte($pdo, 'reglement_date_modif', '', $b);
$changelog   = getTexte($pdo, 'reglement_changelog', '', $b);

$sections = [];
for ($n = 1; $n <= 7; $n++) {
    $sections[] = [
        'icone'       => getTexte($pdo, "reglement_section_{$n}_icone", '', $b),
        'titre'       => getTexte($pdo, "reglement_section_{$n}_titre", '', $b),
        'paragraphes' => getTexteJson($pdo, "reglement_section_{$n}_paragraphes", [], $b),
    ];
}

function slugSection(string $titre): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT', $titre) ?: $titre;
    $s = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $s));
    return trim($s, '-');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>C.T.T.B — Règlement intérieur</title>

  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <meta name="description" content="Règlement intérieur du Club de Tennis de Table de Brunoy.">
  <link rel="canonical" href="https://ctt-brunoy.fr/reglement.php">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/reglement.css?v=2">
</head>
<body>
<div class="page-wrapper page-reglement">

  <?php if ($b !== null): ?>
  <div class="bandeau-brouillon">Aperçu d'un brouillon non publié — visible uniquement par vous</div>
  <?php endif; ?>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/nav.php'; ?>
  <?php endif; ?>

  <main>

    <!-- INTRO -->
    <section class="reg-hero container" aria-label="Présentation du règlement">
      <div class="reg-hero-inner">
        <h1 class="reg-hero-titre"><?= e($intro_titre) ?></h1>
        <p class="reg-hero-intro"><?= e($intro_texte) ?></p>
        <?php if ($pdf_url !== ''): ?>
        <a class="reg-btn-pdf" href="<?= e($pdf_url) ?>" target="_blank" rel="noopener noreferrer" download>
          <span class="reg-btn-pdf-icone" aria-hidden="true">&#8595;</span>
          Télécharger le PDF
        </a>
        <?php endif; ?>
      </div>
    </section>

    <!-- CORPS : sommaire + sections -->
    <section class="reg-corps container" aria-label="Sommaire et articles du règlement">

      <nav class="reg-sommaire" aria-label="Sommaire du règlement"
           data-scrollspy data-cible-articles=".reg-carte" data-classe-active="actif"
           data-mobile="inject" data-classe-select="reg-combobox">
        <p class="reg-sommaire-label">Sommaire</p>
        <ol class="reg-sommaire-liste">
          <?php foreach ($sections as $i => $s): $slug = slugSection($s['titre']) . '-' . ($i + 1); ?>
          <li>
            <a href="#<?= e($slug) ?>" class="reg-sommaire-lien" data-cible="<?= e($slug) ?>">
              <span class="reg-sommaire-puce" aria-hidden="true"></span>
              <span class="reg-sommaire-texte"><?= e($s['titre']) ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ol>
      </nav>

      <div class="reg-sections">
        <?php foreach ($sections as $i => $s): $slug = slugSection($s['titre']) . '-' . ($i + 1); ?>
        <article class="reg-carte" id="<?= e($slug) ?>">
          <h2 class="reg-carte-titre">
            <span class="reg-carte-icone" aria-hidden="true"><?= e($s['icone']) ?></span>
            <?= e($s['titre']) ?>
          </h2>
          <?php foreach ($s['paragraphes'] as $p): ?>
          <p class="reg-carte-texte"><?= e($p) ?></p>
          <?php endforeach; ?>
        </article>
        <?php endforeach; ?>
      </div>

    </section>

    <!-- PIED : date + changelog -->
    <?php if ($date_modif !== '' || $changelog !== ''): ?>
    <div class="reg-pied container">

      <?php if ($date_modif !== ''): ?>
      <p class="reg-pied-date">
        Dernière modification du règlement&nbsp;: <strong><?= e($date_modif) ?></strong>
      </p>
      <?php endif; ?>

      <?php if ($changelog !== ''): ?>
      <div class="reg-changelog">
        <button class="reg-changelog-btn" aria-expanded="false" aria-controls="reg-changelog-contenu">
          Voir les modifications
          <span class="reg-changelog-chevron" aria-hidden="true">▾</span>
        </button>
        <div class="reg-changelog-contenu" id="reg-changelog-contenu" hidden>
          <?php echo strip_tags($changelog, '<div><p><ul><li><strong><em><del><ins><span><br>'); ?>
        </div>
      </div>
      <?php endif; ?>

    </div>
    <?php endif; ?>

  </main>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/footer.php'; ?>
  <?php endif; ?>

</div>
<script src="metadonnee/JS/nav.js"></script>
<script src="metadonnee/JS/sommaire-scrollspy.js"></script>
<script src="metadonnee/JS/reglement-changelog.js"></script>
</body>
</html>