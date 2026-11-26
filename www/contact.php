<?php
// contact.php — Page publique de contact
$page_courante = 'contact';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// N'affecte jamais les visiteurs normaux : nécessite une session admin
// active ET un brouillon préparé depuis admin/Page/textes_contact.php.
$b = chargerBrouillon('contact');

// --- Mode aperçu (admin) : masque le nav et le footer dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Textes éditables (admin > Contact), aucune valeur par défaut ---
$titre              = getTexte($pdo, 'contact_titre', '', $b);
$adresse_lignes     = getTexteJson($pdo, 'contact_adresse_lignes', [], $b);
$bureau_lignes      = getTexteJson($pdo, 'contact_bureau_lignes', [], $b);
$secretaire_lignes  = getTexteJson($pdo, 'contact_secretaire_lignes', [], $b);
$carte_embed_url    = getTexte($pdo, 'contact_carte_embed_url', '', $b);
$reseaux            = getTexteJson($pdo, 'contact_reseaux', [], $b);
// formaterLigne() (gras **texte** + email cliquable) vit désormais dans
// includes/helpers.php, partagée avec mention-legale.php et
// politique-confidentialite.php.
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>C.T.T.B - Contact</title>
  <meta name="description" content="Coordonnées, adresse du gymnase, contacts du bureau et réseaux sociaux du Club de Tennis de Table de Brunoy.">

  <!-- FAVICONS -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="canonical" href="https://ctt-brunoy.fr/contact.php">
  <meta property="og:title" content="Contact — Club de Tennis de Table de Brunoy">
  <meta property="og:description" content="Coordonnées et réseaux sociaux du CTT Brunoy.">
  <meta property="og:url" content="https://ctt-brunoy.fr/contact.php">
  <meta property="og:type" content="website">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600;700&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <!-- CSS -->
  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/contact.css">
</head>
<body>
<div class="page-wrapper page-contact">

  <?php if ($b !== null): ?>
  <div class="bandeau-brouillon">Aperçu d'un brouillon non publié — visible uniquement par vous</div>
  <?php endif; ?>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/nav.php'; ?>
  <?php endif; ?>

  <main>

    <!-- ============================================================
         INTRO
         ============================================================ -->
    <section class="contact-intro" aria-label="Présentation">
      <h1 class="contact-titre"><?= e($titre) ?></h1>
    </section>

    <!-- ============================================================
         CONTENU : coordonnées + carte
         ============================================================ -->
    <section class="contact-general container" aria-label="Coordonnées et localisation">

      <div class="contact-cartes">

        <div class="contact-carte-info" aria-labelledby="contact-adresse-titre">
          <span class="contact-icone-halo"><img src="metadonnee/Image/Icones/Carte.png" alt="" class="contact-icone" loading="lazy"></span>
          <h2 id="contact-adresse-titre" class="contact-carte-titre">Adresse</h2>
          <?php foreach ($adresse_lignes as $ligne): ?>
          <p><?= formaterLigne($ligne) ?></p>
          <?php endforeach; ?>
        </div>

        <div class="contact-carte-info" aria-labelledby="contact-bureau-titre">
          <span class="contact-icone-halo"><img src="metadonnee/Image/Icones/Contact.png" alt="" class="contact-icone" loading="lazy"></span>
          <h2 id="contact-bureau-titre" class="contact-carte-titre">Contact (Bureau)</h2>
          <?php foreach ($bureau_lignes as $ligne): ?>
          <p><?= formaterLigne($ligne) ?></p>
          <?php endforeach; ?>
        </div>

        <div class="contact-carte-info" aria-labelledby="contact-secretaire-titre">
          <span class="contact-icone-halo"><img src="metadonnee/Image/Icones/Telephone.png" alt="" class="contact-icone" loading="lazy"></span>
          <h2 id="contact-secretaire-titre" class="contact-carte-titre">Appelez-nous</h2>
          <?php foreach ($secretaire_lignes as $ligne): ?>
          <p><?= formaterLigne($ligne) ?></p>
          <?php endforeach; ?>
        </div>

        <div class="contact-carte-info" aria-labelledby="contact-reseaux-titre">
          <span class="contact-icone-halo"><img src="metadonnee/Image/Icones/Reseau.png" alt="" class="contact-icone" loading="lazy"></span>
          <h2 id="contact-reseaux-titre" class="contact-carte-titre">Suivez-nous sur les réseaux</h2>
          <?php if ($reseaux): ?>
          <div class="contact-reseaux-liste">
            <?php foreach ($reseaux as $r): ?>
            <a href="<?= e($r['url'] ?? '') ?>" target="_blank" rel="noopener noreferrer"
               aria-label="<?= e($r['nom'] ?? '') ?> (nouvel onglet)">
              <img class="contact-mini-logo" src="metadonnee/Image/Icones/<?= e($r['icone'] ?? '') ?>" alt="">
            </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

      </div>

      <?php if ($carte_embed_url !== ''): ?>
      <div class="contact-carte-plan">
        <iframe src="<?= e($carte_embed_url) ?>"
                allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                title="Localisation du gymnase Jean Gounot"></iframe>
      </div>

      <?php endif; ?>

    </section>

  </main>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/footer.php'; ?>
  <?php endif; ?>

</div>
<script src="metadonnee/JS/nav.js"></script>
</body>
</html>