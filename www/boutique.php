<?php
// boutique.php — Page publique de la boutique
$page_courante = 'boutique';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// N'affecte jamais les visiteurs normaux : nécessite une session admin
// active ET un brouillon préparé depuis admin/Page/textes_boutique.php.
$b = chargerBrouillon('boutique');

// --- Mode aperçu (admin) : masque le nav et le footer dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Textes éditables (admin > Boutique) -------------------------
// Tout le contenu (textes, articles, moyens de paiement) vit uniquement
// en base (table `textes`) : aucune valeur par défaut codée en dur ici.
// Si une clé est absente, le bloc correspondant est simplement vide côté
// affichage — à renseigner depuis l'admin.
$intro_titre = getTexte($pdo, 'boutique_intro_titre', '', $b);
$intro_texte = getTexte($pdo, 'boutique_intro_texte', '', $b);

$articles = getTexteJson($pdo, 'boutique_articles_json', [], $b);
usort($articles, fn($a, $c) => ($a['ordre'] ?? 0) <=> ($c['ordre'] ?? 0));

$paiement_lignes  = getTexteJson($pdo, 'boutique_paiement_liste_json', [], $b);
$paiement_intro   = getTexte($pdo, 'boutique_paiement_intro', '', $b);
$paiement_remise  = getTexte($pdo, 'boutique_paiement_remise', '', $b);
$paiement_retrait = getTexte($pdo, 'boutique_paiement_retrait', '', $b);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>C.T.T.B – Boutique</title>
  <meta name="description" content="Boutique officielle du CTT Brunoy : maillot du club et raquette, paiement et retrait des articles.">
  <link rel="canonical" href="https://ctt-brunoy.fr/boutique.php">

  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/boutique.css">
</head>
<body>
<div class="page-wrapper page-boutique">

  <?php if ($b !== null): ?>
  <div class="bandeau-brouillon">Aperçu d'un brouillon non publié — visible uniquement par vous</div>
  <?php endif; ?>

  <?php if (!$masquerChrome): ?>
    <?php include 'includes/nav.php'; ?>
  <?php endif; ?>

  <main>

    <!-- ============================================================
         INTRODUCTION
         ============================================================ -->
    <section class="boutique-intro" aria-label="Présentation">
      <h1 class="boutique-titre"><?= e($intro_titre) ?></h1>
      <p class="boutique-texte"><?= nl2br(e($intro_texte)) ?></p>
    </section>

    <!-- ============================================================
         GRILLE DES ARTICLES
         ============================================================ -->
    <section class="boutique-grille" aria-label="Articles de la boutique">
      <?php foreach ($articles as $idx => $article): ?>
        <?php
          $idArticle     = $idx + 1;
          $images        = $article['images'] ?? [];
          $nbImages      = count($images);
          $imgPrincipale = $images[0] ?? '';
        ?>
        <article class="boutique-carte" aria-labelledby="produit-<?= $idArticle ?>-titre">

          <?php if ($imgPrincipale !== ''): ?>
            <div class="boutique-visuel">
              <img id="produit-<?= $idArticle ?>-img"
                   src="<?= e($imgPrincipale) ?>"
                   alt="<?= e($article['nom'] ?? '') ?>">
            </div>
          <?php endif; ?>

          <?php if ($nbImages > 1): ?>
            <div class="boutique-miniatures" aria-label="Vues du produit">
              <?php foreach ($images as $i => $img): ?>
                <button type="button"
                        class="boutique-miniature<?= $i === 0 ? ' is-active' : '' ?>"
                        data-target="#produit-<?= $idArticle ?>-img"
                        data-src="<?= e($img) ?>"
                        aria-label="Vue <?= $i + 1 ?>">
                  <img src="<?= e($img) ?>" alt="">
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="boutique-infos">
            <h3 id="produit-<?= $idArticle ?>-titre" class="boutique-nom"><?= e($article['nom'] ?? '') ?></h3>
            <p class="boutique-prix"><?= number_format((float) ($article['prix'] ?? 0), 2, ',', ' ') ?> €</p>
          </div>

          <!-- Blocs de contenu modulaires (tailles / tableau / texte) -->
          <?php foreach (($article['blocs'] ?? []) as $bloc): ?>

            <?php if (($bloc['type'] ?? '') === 'tailles' && !empty($bloc['valeurs'])): ?>
              <?php if (!empty($bloc['titre'])): ?>
                <h4 class="boutique-soustitre"><?= e($bloc['titre']) ?></h4>
              <?php endif; ?>
              <ul class="boutique-tailles" role="list">
                <?php foreach ($bloc['valeurs'] as $taille): ?>
                  <li><?= e($taille) ?></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>

            <?php if (($bloc['type'] ?? '') === 'tableau' && !empty($bloc['lignes'])): ?>
              <table class="boutique-fiche" aria-label="Caractéristiques de l'article">
                <tbody>
                  <?php foreach ($bloc['lignes'] as $ligne): ?>
                    <tr>
                      <th><?= e($ligne['label'] ?? '') ?></th>
                      <td><?= e($ligne['valeur'] ?? '') ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>

            <?php if (($bloc['type'] ?? '') === 'texte' && !empty($bloc['contenu'])): ?>
              <p class="boutique-bloc-texte"><?= nl2br(e($bloc['contenu'])) ?></p>
            <?php endif; ?>

          <?php endforeach; ?>

        </article>
      <?php endforeach; ?>
    </section>

    <!-- ============================================================
         BLOC PAIEMENT & RETRAIT
         ============================================================ -->
    <aside class="boutique-paiement" aria-labelledby="paiement-titre">
      <h2 id="paiement-titre" class="boutique-paiement-titre">Paiement &amp; retrait</h2>
      <p><?= nl2br(e($paiement_intro)) ?></p>

      <ul class="boutique-paiement-liste" role="list">
        <?php foreach ($paiement_lignes as $ligne): ?>
          <li>
            <?= e($ligne['texte'] ?? '') ?>
            <?php if (!empty($ligne['lien_url'])): ?>
              <a href="<?= e($ligne['lien_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($ligne['lien_texte'] ?? 'cliquer ici !') ?></a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>

      <h3 class="boutique-paiement-soustitre">Remise des paiements</h3>
      <p><?= nl2br(e($paiement_remise)) ?></p>

      <h3 class="boutique-paiement-soustitre">Retrait des articles</h3>
      <p><?= nl2br(e($paiement_retrait)) ?></p>
    </aside>

  </main>

  <?php if (!$masquerChrome): ?>
    <?php include 'includes/footer.php'; ?>
  <?php endif; ?>

</div>

<script src="metadonnee/JS/nav.js"></script>
<script src="metadonnee/JS/boutique.js" defer></script>

</body>
</html>