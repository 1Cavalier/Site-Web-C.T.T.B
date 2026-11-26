<?php
// article.php
// Page publique : affichage d'un article complet (table `articles` +
// `article_blocs`). Accès via evenements.php > "Lire l'article".
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

$articleId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$article   = null;
$items     = []; // Blocs prêts à l'affichage (paragraphes, images groupées en galeries, liens)

if ($articleId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ? AND actif = 1');
    $stmt->execute([$articleId]);
    $article = $stmt->fetch();

    if ($article) {
        $stmt = $pdo->prepare('SELECT * FROM article_blocs WHERE article_id = ? ORDER BY position ASC, id ASC');
        $stmt->execute([$articleId]);
        $blocs = $stmt->fetchAll();

        // Regroupe automatiquement les blocs "image" consécutifs en une
        // seule galerie (grille), les autres types restent individuels.
        $galerieEnCours = [];
        foreach ($blocs as $bloc) {
            if ($bloc['type'] === 'image') {
                $galerieEnCours[] = $bloc;
                continue;
            }
            if ($galerieEnCours) {
                $items[] = ['type' => 'galerie', 'images' => $galerieEnCours];
                $galerieEnCours = [];
            }
            $items[] = $bloc;
        }
        if ($galerieEnCours) {
            $items[] = ['type' => 'galerie', 'images' => $galerieEnCours];
        }
    }
}

$categorie = $article ? (CATEGORIES_ARTICLES[$article['categorie']] ?? null) : null;
$titrePage = $article ? ('CTT Brunoy - Article - ' . $article['titre']) : 'CTT Brunoy - Article introuvable';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titrePage) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/article.css">
</head>
<body>
<div class="page-wrapper">

  <?php $page_courante = 'evenements'; include 'includes/nav.php'; ?>

  <main>
    <?php if ($article): ?>

    <article class="article-page container">

      <a href="evenements.php" class="article-retour">&larr; Retour aux événements</a>

      <header class="article-entete">
        <?php if ($categorie): ?>
        <span class="article-categorie-badge"><?= e($categorie['label']) ?></span>
        <?php endif; ?>
        <h1 class="article-titre"><?= e($article['titre']) ?></h1>
        <?php if (!empty($article['sous_titre'])): ?>
        <p class="article-sous-titre"><?= e($article['sous_titre']) ?></p>
        <?php endif; ?>
        <p class="article-date">
          <?= e((new DateTime($article['date_publication']))->format('d/m/Y')) ?>
        </p>
      </header>

      <div class="article-corps">
        <?php foreach ($items as $item): ?>

          <?php if ($item['type'] === 'sous_titre'): ?>
          <h2 class="article-bloc-sous-titre"><?= e($item['contenu']) ?></h2>

          <?php elseif ($item['type'] === 'paragraphe'): ?>
          <p class="article-bloc-paragraphe"><?= nl2br(e($item['contenu'])) ?></p>

          <?php elseif ($item['type'] === 'lien'): ?>
          <a class="btn article-bloc-lien" href="<?= e($item['contenu']) ?>" target="_blank" rel="noopener">
            <?= e($item['legende'] ?: 'En savoir plus') ?>
          </a>

          <?php elseif ($item['type'] === 'galerie'):
              $nbImages = count($item['images']);
          ?>
          <div class="article-galerie<?= $nbImages === 1 ? ' article-galerie--seule' : '' ?>">
            <?php foreach ($item['images'] as $img): ?>
            <img src="<?= e($img['contenu']) ?>" alt="<?= e($img['legende'] ?? '') ?>">
            <?php endforeach; ?>
          </div>

          <?php endif; ?>

        <?php endforeach; ?>
      </div>

    </article>

    <?php else: ?>

    <div class="article-introuvable container">
      <h1>Article introuvable</h1>
      <p>L'article demandé n'existe pas ou a été retiré.</p>
      <a href="evenements.php" class="btn">Retour aux événements</a>
    </div>

    <?php endif; ?>
  </main>

  <?php include 'includes/footer.php'; ?>
</div>
<script src="metadonnee/JS/nav.js"></script>
</body>
</html>