<?php
// evenements.php
// Page publique "Événements" — blocs "Dernières actualités" (table `annonces`)
// et "Nos articles" (tables `articles` / `article_blocs`).
$page_courante = 'evenements';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

const ARTICLES_PAR_LOT = 4;

// ================================================================
// Handler AJAX : chargement d'un lot supplémentaire d'articles
// (bouton "En voir plus"). Ne fait QUE cette requête, pas le reste
// de la page — appelé via evenements.php?ajax=articles&offset=N
// ================================================================
if (isset($_GET['ajax']) && $_GET['ajax'] === 'articles') {
    $offset    = max(0, (int) ($_GET['offset'] ?? 0));
    $categorie = $_GET['categorie'] ?? '';
    if (!array_key_exists($categorie, CATEGORIES_ARTICLES)) {
        $categorie = '';
    }

    $sql = 'SELECT * FROM articles WHERE actif = 1';
    $params = [];
    if ($categorie !== '') {
        $sql .= ' AND categorie = :categorie';
        $params[':categorie'] = $categorie;
    }
    $sql .= ' ORDER BY date_publication DESC LIMIT :limite OFFSET :offset';

    $stmt = $pdo->prepare($sql);
    foreach ($params as $cle => $valeur) {
        $stmt->bindValue($cle, $valeur, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limite', ARTICLES_PAR_LOT, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $lot = $stmt->fetchAll();

    foreach ($lot as $art) {
        include __DIR__ . '/includes/article_carte.php';
    }
    exit;
}

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// N'affecte jamais les visiteurs normaux : nécessite une session admin
// active ET un brouillon préparé depuis admin/Page/textes_evenements.php.
$b = chargerBrouillon('evenements');

// --- Mode aperçu (admin) : masque le nav et le footer dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Textes éditables (admin > Événements), aucune valeur par défaut --
// codée en dur : les valeurs réelles vivent en base (seed SQL fourni).
$titrePage  = getTexte($pdo, 'evenements_titre', '', $b);
$texteIntro = getTexte($pdo, 'evenements_intro', '', $b);

// --- Annonces actives, les plus récentes en premier -------------
$stmt = $pdo->query('SELECT * FROM annonces WHERE actif = 1 ORDER BY date_publication DESC');
$annonces = $stmt->fetchAll();

// --- Blocs de contenu (texte/tableau/lien) de ces annonces, groupés ---
$blocsParAnnonce = [];
if ($annonces) {
    $ids = array_column($annonces, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmtB = $pdo->prepare("SELECT * FROM annonce_blocs WHERE annonce_id IN ($in) ORDER BY annonce_id, position ASC");
    $stmtB->execute($ids);
    foreach ($stmtB->fetchAll() as $blocRow) {
        $blocsParAnnonce[$blocRow['annonce_id']][] = [
            'type'    => $blocRow['type'],
            'contenu' => $blocRow['type'] === 'tableau' ? json_decode($blocRow['contenu'], true) : $blocRow['contenu'],
            'legende' => $blocRow['legende'],
        ];
    }
}

// --- Filtre catégorie (articles), depuis l'URL --------------------
$categorieArticles = $_GET['categorie'] ?? '';
if (!array_key_exists($categorieArticles, CATEGORIES_ARTICLES)) {
    $categorieArticles = '';
}

// --- Articles : seulement le premier lot au chargement -----------
$sqlArticles = 'SELECT * FROM articles WHERE actif = 1';
$sqlCompte   = 'SELECT COUNT(*) FROM articles WHERE actif = 1';
if ($categorieArticles !== '') {
    $sqlArticles .= ' AND categorie = :categorie';
    $sqlCompte   .= ' AND categorie = :categorie';
}
$sqlArticles .= ' ORDER BY date_publication DESC LIMIT :limite';

$stmt = $pdo->prepare($sqlArticles);
if ($categorieArticles !== '') {
    $stmt->bindValue(':categorie', $categorieArticles, PDO::PARAM_STR);
}
$stmt->bindValue(':limite', ARTICLES_PAR_LOT, PDO::PARAM_INT);
$stmt->execute();
$articles = $stmt->fetchAll();

$stmt = $pdo->prepare($sqlCompte);
if ($categorieArticles !== '') {
    $stmt->bindValue(':categorie', $categorieArticles, PDO::PARAM_STR);
}
$stmt->execute();
$totalArticles = (int) $stmt->fetchColumn();

// --- Texte d'intro du bloc "Nos articles", éditable (admin) -------
$texteArticlesIntro = getTexte($pdo, 'evenements_articles_intro', '', $b);

// Données transmises au JS pour l'affichage instantané du panneau de droite
$annoncesJs = array_map(function (array $an) use ($blocsParAnnonce): array {
    $cat = CATEGORIES_ANNONCES[$an['categorie']] ?? CATEGORIES_ANNONCES['autre'];
    return [
        'id'         => (int) $an['id'],
        'titre'      => $an['titre'],
        'categorie'  => $an['categorie'],
        'catLabel'   => $cat['label'],
        'catCouleur' => $cat['couleur'],
        'image'      => $an['image'],
        'blocs'      => $blocsParAnnonce[$an['id']] ?? [],
        'date'       => $an['date_publication'],
    ];
}, $annonces);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titrePage ?: 'Événements') ?> — CTT Brunoy</title>

   <!-- Favicons -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/evenements.css">
</head>
<body>
<div class="page-wrapper">

  <?php if (!$masquerChrome) include 'includes/nav.php'; ?>

  <main>
    <section class="evenements-intro container">
      <h1 class="evenements-titre"><?= e($titrePage) ?></h1>
      <p class="evenements-texte-intro"><?= nl2br(e($texteIntro)) ?></p>
    </section>

    <section class="annonces-section containere" aria-label="Dernières actualités">

      <div class="annonces-liste-col">
        <div class="annonces-liste-header">
          <h2>Dernières actualités</h2>
          <select id="annonces-filtre-categorie" aria-label="Filtrer par catégorie">
            <option value="">Toutes</option>
            <?php foreach (CATEGORIES_ANNONCES as $cle => $cat): ?>
            <option value="<?= e($cle) ?>"><?= e($cat['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="annonces-liste" id="annonces-liste">
          <?php if (empty($annonces)): ?>
          <p class="annonces-vide">Aucune actualité pour le moment.</p>
          <?php else: ?>
            <?php foreach ($annonces as $i => $an):
                $cat = CATEGORIES_ANNONCES[$an['categorie']] ?? CATEGORIES_ANNONCES['autre'];
            ?>
            <button type="button"
                    class="annonce-item<?= $i === 0 ? ' active' : '' ?>"
                    data-index="<?= (int) $i ?>"
                    data-categorie="<?= e($an['categorie']) ?>"
                    aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
              <span class="annonce-badge" style="background-color:<?= e($cat['couleur']) ?>1a; color:<?= e($cat['couleur']) ?>;">
                <?= e($cat['label']) ?>
              </span>
              <span class="annonce-titre"><?= e($an['titre']) ?></span>
            </button>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="annonces-detail-col" id="annonces-detail">
        <!-- Rempli en JS au chargement (première annonce affichée par défaut) -->
      </div>

    </section>

    <section class="articles-section container" id="nos-articles" aria-label="Nos articles">
      <div class="articles-header">
        <div class="articles-header-texte">
          <h2>Nos articles</h2>
          <p class="articles-texte-intro"><?= nl2br(e($texteArticlesIntro)) ?></p>
        </div>
        <select id="articles-filtre-categorie" aria-label="Filtrer par catégorie">
          <option value="">Toutes</option>
          <?php foreach (CATEGORIES_ARTICLES as $cle => $cat): ?>
          <option value="<?= e($cle) ?>"<?= $cle === $categorieArticles ? ' selected' : '' ?>><?= e($cat['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (empty($articles)): ?>
      <p class="articles-vide">Aucun article dans cette catégorie pour le moment.</p>
      <?php else: ?>
      <div class="articles-grille" id="articles-grille">
        <?php foreach ($articles as $art): ?>
          <?php include 'includes/article_carte.php'; ?>
        <?php endforeach; ?>
      </div>
      <?php if ($totalArticles > ARTICLES_PAR_LOT): ?>
      <button type="button"
              class="btn btn-outline articles-voir-plus"
              id="articles-voir-plus"
              data-offset="<?= ARTICLES_PAR_LOT ?>"
              data-categorie="<?= e($categorieArticles) ?>">
        En voir plus
      </button>
      <?php endif; ?>
      <?php endif; ?>
    </section>

  </main>

  <?php if (!$masquerChrome) include 'includes/footer.php'; ?>
</div>

<script>
  // Données des annonces, utilisées par evenements.js pour l'affichage
  // instantané du panneau de droite sans recharger la page.
  window.ANNONCES = <?= json_encode($annoncesJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
  // Taille de lot pour "Nos articles" (bouton En voir plus) : évite de
  // dupliquer la valeur de ARTICLES_PAR_LOT en dur côté JS.
  window.ARTICLES_PAR_LOT = <?= ARTICLES_PAR_LOT ?>;
</script>
<script src="metadonnee/JS/nav.js"></script>
<script src="metadonnee/JS/evenements.js"></script>
</body>
</html>