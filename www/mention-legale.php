<?php
// mention-legale.php — Page publique des mentions légales
$page_courante = 'mention-legale';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// N'affecte jamais les visiteurs normaux : nécessite une session admin
// active ET un brouillon préparé depuis admin/Page/textes_mentionlegale.php.
$b = chargerBrouillon('mentionlegale');

// --- Mode aperçu (admin) : masque le nav et le footer dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Sommaire : ordre ET titres des articles viennent de la BDD -----
// Clé JSON unique 'mentionlegale_articles' : [{"slug":"art-1","titre":"..."}, ...]
// Le numéro "Art. 0N" et la position dans le sommaire sont déduits de
// l'ordre du tableau : réordonner = changer cette seule clé depuis l'admin,
// rien à toucher ailleurs (HTML ou PHP).
$articles = getTexteJson($pdo, 'mentionlegale_articles', [], $b);

// --- Textes éditables (admin > Mentions légales), aucune valeur par défaut ---
$editeur_intro_texte    = getTexte($pdo, 'mentionlegale_editeur_intro_texte', '', $b);
$editeur_nom            = getTexte($pdo, 'mentionlegale_editeur_nom', '', $b);
$editeur_email          = getTexte($pdo, 'mentionlegale_editeur_email', '', $b);
$directeur_publication  = getTexte($pdo, 'mentionlegale_directeur_publication', '', $b);
$hebergeur_intro_texte  = getTexte($pdo, 'mentionlegale_hebergeur_intro_texte', '', $b);
$hebergeur_lignes       = getTexteJson($pdo, 'mentionlegale_hebergeur_lignes', [], $b);
$siege_lignes           = getTexteJson($pdo, 'mentionlegale_siege_lignes', [], $b);
$cookies_texte          = getTexte($pdo, 'mentionlegale_cookies_texte', '', $b);
// formaterLigne() / paragraphesTexte() vivent dans includes/helpers.php,
// partagées avec contact.php et politique-confidentialite.php.

// --- Articles "texte simple" : un seul champ = un seul paragraphesTexte() ---
// Couvre tous les articles sauf ceux qui ont une mise en forme particulière
// (art-3, art-4, art-5, art-9 : gérés explicitement dans la boucle ci-dessous).
$corpsSimple = [
    'art-1'  => getTexte($pdo, 'mentionlegale_objet_texte', '', $b),
    'art-2'  => getTexte($pdo, 'mentionlegale_asso_texte', '', $b),
    'art-6'  => getTexte($pdo, 'mentionlegale_propriete_texte', '', $b),
    'art-7'  => getTexte($pdo, 'mentionlegale_liens_externes_texte', '', $b),
    'art-8'  => getTexte($pdo, 'mentionlegale_responsabilite_texte', '', $b),
    'art-10' => getTexte($pdo, 'mentionlegale_litiges_texte', '', $b),
    'art-11' => getTexte($pdo, 'mentionlegale_credits_texte', '', $b),
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Mentions légales — Club de Tennis de Table de Brunoy</title>
  <meta name="description" content="Mentions légales du site du Club de Tennis de Table de Brunoy (C.T.T.B) : éditeur, hébergeur, siège social, propriété intellectuelle, données personnelles.">

  <!-- FAVICONS -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <!-- CSS commun -->
  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <?php if (!$masquerChrome): ?>
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <?php endif; ?>
  <link rel="stylesheet" href="metadonnee/CSS/mentions-commun.css">
  <link rel="stylesheet" href="metadonnee/CSS/mentionlegale.css">

  <!-- Google Fonts (déjà utilisées ailleurs sur le site) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <?php if (!$masquerChrome): ?>
  <script src="metadonnee/JS/nav.js" defer></script>
  <?php endif; ?>
  <script src="metadonnee/JS/sommaire-scrollspy.js" defer></script>
</head>
<body>
<div class="page-wrapper">

  <?php if ($b !== null): ?>
  <div class="bandeau-brouillon">Aperçu d'un brouillon non publié — visible uniquement par vous</div>
  <?php endif; ?>

  <?php if (!$masquerChrome) include_once 'includes/nav.php'; ?>

  <main class="ml-main">
    <div class="container">

      <header class="ml-header">
        <p class="ml-eyebrow">Document de référence</p>
        <h1 class="ml-titre">Mentions légales</h1>
        <p class="ml-chapo">Identité de l'éditeur et de l'hébergeur, propriété intellectuelle, données personnelles : tout ce que la loi nous demande de vous dire sur ce site, réparti en <?= count($articles) ?> articles courts.</p>
      </header>

      <div class="ml-layout">

        <!-- ============================================================
             SOMMAIRE (sticky, scroll-spy) — ordre et libellés depuis la BDD
             ============================================================ -->
        <nav class="ml-sommaire" aria-label="Sommaire des mentions légales"
             data-scrollspy data-cible-articles=".ml-article" data-classe-active="active"
             data-mobile="scroll" data-largeur-mobile="900" data-pushstate="1"
             data-root-margin="-15% 0px -70% 0px">
          <p class="ml-sommaire-titre">Sommaire</p>
          <ol>
            <?php foreach ($articles as $i => $art): ?>
              <li>
                <a href="#<?= e($art['slug']) ?>" data-cible="<?= e($art['slug']) ?>">
                  <span class="ml-sommaire-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                  <span><?= e($art['titre']) ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ol>
        </nav>

        <!-- ============================================================
             ARTICLES — un seul passage, ordre/titre/numéro pilotés par la BDD
             ============================================================ -->
        <div class="ml-articles">
          <?php foreach ($articles as $i => $art): $slug = $art['slug']; ?>
          <article class="ml-article" id="<?= e($slug) ?>">
            <p class="ml-art-eyebrow">Art. <?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></p>
            <h2><?= e($art['titre']) ?></h2>

            <?php if ($slug === 'art-3'): ?>
              <?= paragraphesTexte($editeur_intro_texte) ?>
              <ul class="ml-liste-coordonnees">
                <li><?= formaterLigne('Responsable de la gestion du site : **' . $editeur_nom . '**' . ($editeur_email ? ' — ' . $editeur_email : '')) ?></li>
                <?php if ($directeur_publication): ?>
                  <li><?= formaterLigne('Directeur de la publication : **' . $directeur_publication . '**') ?></li>
                <?php endif; ?>
              </ul>

            <?php elseif ($slug === 'art-4'): ?>
              <?= paragraphesTexte($hebergeur_intro_texte) ?>
              <ul class="ml-liste-coordonnees">
                <?php foreach ($hebergeur_lignes as $ligne): ?>
                  <li><?= formaterLigne($ligne) ?></li>
                <?php endforeach; ?>
              </ul>

            <?php elseif ($slug === 'art-5'): ?>
              <ul class="ml-liste-coordonnees">
                <?php foreach ($siege_lignes as $ligne): ?>
                  <li><?= formaterLigne($ligne) ?></li>
                <?php endforeach; ?>
              </ul>

            <?php elseif ($slug === 'art-9'): ?>
              <?= paragraphesTexte($cookies_texte) ?>
              <p><a href="politique-confidentialite.php">Consulter la politique de confidentialité complète →</a></p>

            <?php else: ?>
              <?= paragraphesTexte($corpsSimple[$slug] ?? '') ?>
            <?php endif; ?>

          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </main>

  <?php if (!$masquerChrome) include_once 'includes/footer.php'; ?>

</div>
</body>
</html>
