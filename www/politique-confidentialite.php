<?php
// politique-confidentialite.php — Page publique de la politique de confidentialité
$page_courante = 'politique-confidentialite';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// N'affecte jamais les visiteurs normaux : nécessite une session admin
// active ET un brouillon préparé depuis admin/Page/textes_confidentialite.php.
$b = chargerBrouillon('confidentialite');

// --- Mode aperçu (admin) : masque le nav et le footer dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Sommaire : ordre ET titres des articles viennent de la BDD -----
// Clé JSON unique 'confidentialite_articles' : [{"slug":"art-1","titre":"..."}, ...]
// Le numéro "Art. 0N" et la position dans le sommaire sont déduits de
// l'ordre du tableau : réordonner = changer cette seule clé depuis l'admin,
// rien à toucher ailleurs (HTML ou PHP).
$articles = getTexteJson($pdo, 'confidentialite_articles', [], $b);

// --- Textes éditables à mise en forme particulière -----------------
$droits_liste        = getTexteJson($pdo, 'confidentialite_droits_liste', [], $b);
$contact_email        = getTexte($pdo, 'confidentialite_contact_email', '', $b);
// formaterLigne() / paragraphesTexte() vivent dans includes/helpers.php,
// partagées avec contact.php et mention-legale.php.

// --- Articles "texte simple" : un seul champ = un seul paragraphesTexte() ---
// Couvre tous les articles sauf ceux qui ont une mise en forme particulière
// (art-10 : liste des droits, art-13 : coordonnées de contact).
$corpsSimple = [
    'art-1'  => getTexte($pdo, 'confidentialite_objet_texte', '', $b),
    'art-2'  => getTexte($pdo, 'confidentialite_responsable_texte', '', $b),
    'art-3'  => getTexte($pdo, 'confidentialite_donnees_collectees_texte', '', $b),
    'art-4'  => getTexte($pdo, 'confidentialite_finalites_texte', '', $b),
    'art-5'  => getTexte($pdo, 'confidentialite_base_legale_texte', '', $b),
    'art-6'  => getTexte($pdo, 'confidentialite_destinataires_texte', '', $b),
    'art-7'  => getTexte($pdo, 'confidentialite_duree_conservation_texte', '', $b),
    'art-8'  => getTexte($pdo, 'confidentialite_cookies_texte', '', $b),
    'art-9'  => getTexte($pdo, 'confidentialite_securite_texte', '', $b),
    'art-10' => getTexte($pdo, 'confidentialite_droits_texte', '', $b),
    'art-11' => getTexte($pdo, 'confidentialite_reclamation_texte', '', $b),
    'art-12' => getTexte($pdo, 'confidentialite_modification_texte', '', $b),
    'art-13' => getTexte($pdo, 'confidentialite_contact_intro_texte', '', $b),
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Politique de confidentialité — Club de Tennis de Table de Brunoy</title>
  <meta name="description" content="Politique de confidentialité du site du Club de Tennis de Table de Brunoy (C.T.T.B) : données collectées, finalités, durée de conservation, cookies, vos droits RGPD.">

  <!-- FAVICONS -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <?php if (!$masquerChrome): ?>
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <?php endif; ?>
  <link rel="stylesheet" href="metadonnee/CSS/mentions-commun.css">
  <link rel="stylesheet" href="metadonnee/CSS/confidentialite.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

</head>

<body>
<div class="page-wrapper">

  <?php if ($b !== null): ?>
    <div class="bandeau-brouillon">Aperçu d'un brouillon non publié — visible uniquement par vous</div>
  <?php endif; ?>

  <?php if (!$masquerChrome) include_once 'includes/nav.php'; ?>

  <main class="pc-main">
    <div class="container">

      <header class="pc-header">
        <p class="pc-eyebrow">Document de référence</p>
        <h1 class="pc-titre">Politique de confidentialité</h1>
        <p class="pc-chapo">Quelles données nous collectons, pourquoi, combien de temps, et comment les faire valoir : tout ce que le RGPD nous demande de vous dire, réparti en <?= count($articles) ?> articles courts.</p>
      </header>

      <div class="pc-layout">

        <!-- ============================================================
             SOMMAIRE (sticky desktop, combobox mobile, scroll-spy)
             ordre et libellés depuis la BDD
             ============================================================ -->
        <nav class="pc-sommaire" aria-label="Sommaire de la politique de confidentialité"
             data-scrollspy data-cible-articles=".pc-article" data-classe-active="actif"
             data-mobile="select" data-cible-select="#pc-sommaire-select">
          <p class="pc-sommaire-titre">Sommaire</p>
          <ol id="pc-sommaire-liste">
            <?php foreach ($articles as $i => $art): ?>
              <li>
                <a href="#<?= e($art['slug']) ?>" data-cible="<?= e($art['slug']) ?>">
                  <span class="pc-sommaire-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                  <span><?= e($art['titre']) ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ol>

          <!-- Sélecteur compact pour mobile -->
          <select id="pc-sommaire-select" class="pc-sommaire-select" aria-label="Aller à un article">
            <?php foreach ($articles as $i => $art): ?>
              <option value="<?= e($art['slug']) ?>">Art. <?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?> — <?= e($art['titre']) ?></option>
            <?php endforeach; ?>
          </select>
        </nav>

        <!-- ============================================================
             ARTICLES — un seul passage, ordre/titre/numéro pilotés par la BDD
             ============================================================ -->
        <div class="pc-articles">
          <?php foreach ($articles as $i => $art): $slug = $art['slug']; ?>
          <article class="pc-article" id="<?= e($slug) ?>">
            <p class="pc-art-eyebrow">Art. <?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></p>
            <h2><?= e($art['titre']) ?></h2>

            <?php if ($slug === 'art-10'): ?>
              <?= paragraphesTexte($corpsSimple[$slug] ?? '') ?>
              <?php if ($droits_liste): ?>
                <ul class="pc-liste-droits">
                  <?php foreach ($droits_liste as $ligne): ?>
                    <li><?= formaterLigne($ligne) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

            <?php elseif ($slug === 'art-13'): ?>
              <?= paragraphesTexte($corpsSimple[$slug] ?? '') ?>
              <?php if ($contact_email): ?>
                <ul class="pc-liste-coordonnees">
                  <li><?= formaterLigne('**Club de Tennis de Table de Brunoy** — ' . $contact_email) ?></li>
                </ul>
              <?php endif; ?>
              <p><a href="mention-legale.php">Consulter les mentions légales →</a></p>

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

<?php if (!$masquerChrome): ?>
<script src="metadonnee/JS/nav.js"></script>
<?php endif; ?>
<script src="metadonnee/JS/sommaire-scrollspy.js"></script>
</body>
</html>
