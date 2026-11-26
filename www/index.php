<?php
// index.php — Page publique d'accueil
$page_courante = 'accueil';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// ====================================================================
// Mode aperçu admin (textes_accueil.php) : ?apercu=1 masque la nav
// (le footer / les sponsors restent visibles). ?apercu=1&brouillon=1
// lit en plus les modifications non encore enregistrées, stockées en
// session par l'admin (action "brouillon"), par-dessus la base.
// ====================================================================
$estApercu = isset($_GET['apercu']);
$b         = chargerBrouillon('accueil');

// --- Textes éditables (aucune valeur par défaut : tout vient de la BDD) ---
$texte_programme_titre = getTexte($pdo, 'accueil_programme_titre', '', $b);
$texte_programme_sous  = getTexte($pdo, 'accueil_programme_sous', '', $b);
$texte_histoire_titre  = getTexte($pdo, 'accueil_histoire_titre', '', $b);

// --- Cartes de présentation ------------------------------------------
// Nombre de cartes fixe (mise en page à 3 colonnes) : seuls le titre et
// le texte sont éditables depuis l'admin, l'icône est liée à l'emplacement.
$carteIcones = [
    'carte1' => ['metadonnee/Image/Icones/Icone_Raquette.png', 'Raquette'],
    'carte2' => ['metadonnee/Image/Icones/Icone_Fleche.png',   'Progression'],
    'carte3' => ['metadonnee/Image/Icones/Icone_Trophee.png',  'Trophée'],
];

// --- Paragraphes d'histoire (nombre libre, ajout/suppression en admin) ---
$parasHist = getParagraphesNumerotes($pdo, 'accueil_histoire_p', $b);

// --- Sponsors — uniquement depuis la BDD ------------------------------
$sponsors = $pdo->query('SELECT * FROM sponsors WHERE actif = 1 ORDER BY ordre_affichage')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>C.T.T.B — Accueil</title>
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <meta name="description" content="Club de Tennis de Table de Brunoy (Essonne) : loisirs, entraînements et compétitions. Rejoignez le CTT Brunoy !">
  <link rel="canonical" href="https://ctt-brunoy.fr/">
  <meta property="og:title" content="Club de Tennis de Table de Brunoy">
  <meta property="og:description" content="Le tennis de table pour tous à Brunoy : loisirs, entraînement & compétition.">
  <meta property="og:url" content="https://ctt-brunoy.fr/">
  <meta property="og:type" content="website">
  <meta property="og:image" content="https://ctt-brunoy.fr/metadonnee/Image/Officiels/og-1200x630.png">
  <script type="application/ld+json">
  {"@context":"https://schema.org","@type":"WebSite","name":"Club de Tennis de Table de Brunoy","url":"https://ctt-brunoy.fr/"}
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/accueil.css">
</head>
<body>
<div class="page-wrapper">

  <?php if ($b !== null): ?>
  <div class="bandeau-brouillon">Aperçu d'un brouillon non publié — visible uniquement par vous</div>
  <?php endif; ?>

  <?php if (!$estApercu): ?>
  <?php include 'includes/nav.php'; ?>
  <?php endif; ?>

  <main>

    <!-- HERO -->
    <section class="hero" aria-label="Accueil">
      <div class="hero-gauche">
        <h1 class="hero-titre">
          <span class="hero-ligne">Club <span class="hero-de">de</span></span>
          <span class="hero-ligne">Tennis <span class="hero-de">de</span> Table</span>
          <span class="hero-ligne"><span class="hero-de">de</span> Brunoy</span>
        </h1>
        <p class="hero-sous-titre">Bienvenue sur notre site !</p>
      </div>
      <div class="hero-droite">
        <img class="hero-blason"
             src="metadonnee/Image/Officiels/Logo.png"
             alt="Blason du Club de Tennis de Table de Brunoy"
             loading="eager">
      </div>
    </section>

    <!-- PROGRAMME -->
    <section class="programme" aria-label="Notre programme">
      <h2 class="programme-titre"><?= e($texte_programme_titre) ?></h2>
      <p class="programme-sous"><?= e($texte_programme_sous) ?></p>
      <div class="programme-cartes">
        <?php foreach ($carteIcones as $cid => [$img, $alt]) :
          $titre = getTexte($pdo, "accueil_{$cid}_titre", '', $b);
          $corps = getTexte($pdo, "accueil_{$cid}_corps", '', $b);
        ?>
        <div class="programme-carte">
          <img src="<?= e($img) ?>" alt="<?= e($alt) ?>" loading="lazy">
          <h3><?= e($titre) ?></h3>
          <p><?= e($corps) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- HISTOIRE -->
    <section class="histoire" aria-label="Histoire du club">
      <div class="histoire-texte">
        <h2><?= e($texte_histoire_titre) ?></h2>
        <?php foreach ($parasHist as $para) : ?>
        <p><?= e($para) ?></p>
        <?php endforeach; ?>
      </div>
      <div class="histoire-image">
        <img src="metadonnee/Image/Officiels/Table.png"
             alt="Table de tennis de table illuminée"
             loading="lazy">
      </div>
    </section>

    <!-- SPONSORS — uniquement depuis la BDD -->
    <?php if (!empty($sponsors)) : ?>
    <section class="sponsors-section" aria-label="Nos partenaires et sponsors">
      <h2 class="sponsors-titre">Nos Partenaires / Sponsors</h2>
      <div class="sponsors-grille">
        <?php foreach ($sponsors as $s) : ?>
        <article class="sponsor-carte">
          <?php if (!empty($s['logo_url'])) : ?>
          <div class="sponsor-logo">
            <img src="<?= e($s['logo_url']) ?>" alt="Logo <?= e($s['nom']) ?>" loading="lazy">
          </div>
          <?php endif; ?>
          <h3><?= e($s['nom']) ?></h3>
          <?php if (!empty($s['site_web'])) : ?>
          <a class="sponsor-btn" href="<?= e($s['site_web']) ?>" target="_blank" rel="noopener noreferrer">
            Visiter le site
          </a>
          <?php endif; ?>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  </main>

  <?php include 'includes/footer.php'; ?>

</div>
<script src="metadonnee/JS/nav.js"></script>
</body>
</html>
