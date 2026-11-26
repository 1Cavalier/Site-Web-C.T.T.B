<?php
// includes/article_carte.php
// Rendu d'UNE carte article. Attend $art (ligne de la table `articles`)
// défini avant l'include. Réutilisé par evenements.php (rendu initial)
// ET par le handler AJAX (chargement des lots suivants), pour ne jamais
// dupliquer ce markup à deux endroits.
$cat = CATEGORIES_ARTICLES[$art['categorie']] ?? null;
?>
<article class="article-carte">
  <?php if ($cat): ?>
  <img class="article-carte-image" src="<?= e($cat['image']) ?>" alt="<?= e($cat['label']) ?>">
  <?php endif; ?>
  <div class="article-carte-corps">
    <h3 class="article-carte-titre"><?= e($art['titre']) ?></h3>
    <?php if (!empty($art['sous_titre'])): ?>
    <p class="article-carte-sous-titre"><?= e($art['sous_titre']) ?></p>
    <?php endif; ?>
    <a class="btn btn-outline" href="article.php?id=<?= (int) $art['id'] ?>">Lire l'article</a>
  </div>
</article>