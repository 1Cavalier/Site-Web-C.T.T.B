<?php
// galerie.php — Page publique de la galerie photo
$page_courante = 'galerie';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// Même mécanique que les autres pages : n'affecte jamais les visiteurs
// normaux. Une fois admin/Page/textes_galerie.php créé, ce brouillon
// portera uniquement le titre + l'intro (voir plus bas).
$b = chargerBrouillon('galerie');

// --- Mode aperçu (admin) : masque le nav et le footer dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Textes éditables (admin > Page > Galerie), aucune valeur par défaut ---
// Deux clés seulement : le titre et l'intro. La gestion des PHOTOS
// (titre, description, catégorie, saison, image) est un admin séparé
// (admin > Galerie Photo), pas ces textes-ci.
$texte_titre = getTexte($pdo, 'galerie_titre', '', $b);
$texte_intro = getTexte($pdo, 'galerie_intro_texte', '', $b);

// ============================================================
//  Lecture de la table `galerie` (photos actives uniquement).
//  Le filtrage/tri/pagination plus bas reste en PHP sur ce tableau —
//  volume réaliste pour une galerie de club, pas besoin de LIMIT/OFFSET
//  SQL tant que ça reste de l'ordre de quelques centaines de photos.
// ============================================================
$photos = $pdo->query(
    "SELECT titre, description, categorie, annee_debut, annee_fin, image
     FROM galerie
     WHERE actif = 1
     ORDER BY annee_debut DESC, annee_fin DESC, ordre_affichage ASC"
)->fetchAll();

// Catégories (CATEGORIES_GALERIE), saison spéciale (SAISON_SOUVENIR_CLE/LABEL)
// et fonctions slugCategorie()/saisonCle()/saisonLabel() : centralisées dans
// config.php et includes/helpers.php (partagées avec admin/galerie.php).

/** Normalise une chaîne pour une recherche insensible aux accents/casse. */
function normaliserRecherche(string $str): string
{
    $str = mb_strtolower($str, 'UTF-8');
    $translit = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str);
    return $translit !== false ? $translit : $str;
}

// ============================================================
//  FILTRES + PAGINATION (côté PHP)
//  Ne charge et n'affiche JAMAIS plus de PHOTOS_PAR_PAGE photos à la
//  fois, y compris dans le cas le plus lourd "Toutes catégories +
//  Toutes saisons". Le jour où `galerie` est une vraie table, cette
//  section devient : WHERE cle LIKE ... AND categorie = ... AND
//  annee_debut = ... ORDER BY annee_debut DESC, ordre_affichage
//  LIMIT PHOTOS_PAR_PAGE OFFSET (($pageActuelle-1) * PHOTOS_PAR_PAGE)
//  — avec un second COUNT(*) pour $totalPhotos.
// ============================================================
define('PHOTOS_PAR_PAGE', 20);

$q               = trim($_GET['q'] ?? '');
$filtreSaison    = trim($_GET['saison'] ?? '');
$filtreCategorie = trim($_GET['categorie'] ?? '');
$pageActuelle    = max(1, (int) ($_GET['page'] ?? 1));

$qNorm = normaliserRecherche($q);

$photosFiltrees = array_values(array_filter($photos, function ($p) use ($qNorm, $filtreSaison, $filtreCategorie) {
    $saison = saisonCle((int) $p['annee_debut'], (int) $p['annee_fin']);

    if ($filtreSaison !== '' && $saison !== $filtreSaison) return false;
    if ($filtreCategorie !== '' && $p['categorie'] !== $filtreCategorie) return false;

    if ($qNorm !== '') {
        $hay = normaliserRecherche($p['titre'] . ' ' . $p['description']);
        if (strpos($hay, $qNorm) === false) return false;
    }

    return true;
}));

// Tri : saison la plus récente d'abord (explicite ici, sera un ORDER BY en SQL)
usort($photosFiltrees, function ($a, $c) {
    return [$c['annee_debut'], $c['annee_fin']] <=> [$a['annee_debut'], $a['annee_fin']];
});

$totalPhotos  = count($photosFiltrees);
$totalPages   = max(1, (int) ceil($totalPhotos / PHOTOS_PAR_PAGE));
$pageActuelle = min($pageActuelle, $totalPages);

$photosPage = array_slice($photosFiltrees, ($pageActuelle - 1) * PHOTOS_PAR_PAGE, PHOTOS_PAR_PAGE);

// Regroupement par saison — UNIQUEMENT sur les photos de la page en cours
// (jamais sur l'ensemble filtré : c'est ça qui garde la page légère)
$photosParSaison = [];
$anneesParCle    = []; // clé => [annee_debut, annee_fin], pour trier numériquement (pas alphabétiquement)
foreach ($photosPage as $p) {
    $cle = saisonCle((int) $p['annee_debut'], (int) $p['annee_fin']);
    $photosParSaison[$cle][] = $p;
    $anneesParCle[$cle] = [(int) $p['annee_debut'], (int) $p['annee_fin']];
}
uksort($photosParSaison, fn($a, $c) => $anneesParCle[$c] <=> $anneesParCle[$a]);

// Liste des saisons pour le <select> : sur l'ensemble des photos (pas la page en cours),
// pour que l'utilisateur puisse toujours choisir n'importe quelle saison existante.
$saisonsDisponibles = array_values(array_unique(array_map(
    fn($p) => saisonCle((int) $p['annee_debut'], (int) $p['annee_fin']),
    $photos
)));
usort($saisonsDisponibles, function ($a, $c) {
    $pa = $a === SAISON_SOUVENIR_CLE ? [0, 0] : array_map('intval', explode('-', $a));
    $pc = $c === SAISON_SOUVENIR_CLE ? [0, 0] : array_map('intval', explode('-', $c));
    return $pc <=> $pa;
});

/** Construit une URL galerie.php en préservant les filtres actuels, sauf ceux surchargés. */
function urlGalerie(array $overrides = []): string
{
    $params = array_merge([
        'q'         => $_GET['q']         ?? '',
        'saison'    => $_GET['saison']    ?? '',
        'categorie' => $_GET['categorie'] ?? '',
        'page'      => $_GET['page']      ?? '',
        'apercu'    => $_GET['apercu']    ?? '',
        'brouillon' => $_GET['brouillon'] ?? '',
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return 'galerie.php' . ($params ? '?' . http_build_query($params) : '');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>C.T.T.B — Galerie Photo</title>

  <!-- Favicons -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <!-- SEO -->
  <meta name="description" content="Galerie photo du Club de Tennis de Table de Brunoy : tournois, stages et vie du club, saison par saison.">
  <link rel="canonical" href="https://ctt-brunoy.fr/galerie.php">
  <meta property="og:title" content="Galerie Photo — Club de Tennis de Table de Brunoy">
  <meta property="og:description" content="Photos des tournois, stages et événements du CTT Brunoy.">
  <meta property="og:url" content="https://ctt-brunoy.fr/galerie.php">
  <meta property="og:type" content="website">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600;700&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <!-- CSS -->
  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/galerie.css?v=3">
</head>
<body>
<div class="page-wrapper page-galerie">

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/nav.php'; ?>
  <?php endif; ?>

  <main>

    <!-- ============================================================
         INTRO (titre + mini description — gérés depuis textes_galerie)
         ============================================================ -->
    <section class="gal-intro container" aria-label="Présentation de la galerie">
      <h1 class="gal-titre"><?= e($texte_titre) ?></h1>
      <p class="gal-intro-texte"><?= e($texte_intro) ?></p>
    </section>

    <!-- ============================================================
         FILTRES — formulaires GET classiques : pas de JS nécessaire,
         chaque changement recharge uniquement la page demandée
         (jamais plus de <?= PHOTOS_PAR_PAGE ?> photos en mémoire/DOM).
         ============================================================ -->
    <section class="gal-filtres container" aria-label="Filtrer la galerie">

      <div class="gal-filtres-ligne">

        <form class="gal-champ gal-champ-recherche" method="get" action="galerie.php">
          <?php if ($filtreSaison !== ''): ?><input type="hidden" name="saison" value="<?= e($filtreSaison) ?>"><?php endif; ?>
          <?php if ($filtreCategorie !== ''): ?><input type="hidden" name="categorie" value="<?= e($filtreCategorie) ?>"><?php endif; ?>
          <?php if ($masquerChrome): ?><input type="hidden" name="apercu" value="1"><?php endif; ?>
          <?php if ($b !== null): ?><input type="hidden" name="brouillon" value="1"><?php endif; ?>
          <label for="gal-recherche" class="gal-sr-only">Rechercher une photo</label>
          <span class="gal-icone-recherche" aria-hidden="true">&#8981;</span>
          <input type="search" id="gal-recherche" name="q" value="<?= e($q) ?>" placeholder="Rechercher un titre, une description…" autocomplete="off">
          <button type="submit" class="gal-btn-rechercher">Rechercher</button>
        </form>

        <form class="gal-champ gal-champ-select" method="get" action="galerie.php">
          <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
          <?php if ($filtreCategorie !== ''): ?><input type="hidden" name="categorie" value="<?= e($filtreCategorie) ?>"><?php endif; ?>
          <?php if ($masquerChrome): ?><input type="hidden" name="apercu" value="1"><?php endif; ?>
          <?php if ($b !== null): ?><input type="hidden" name="brouillon" value="1"><?php endif; ?>
          <label for="gal-select-saison">Saison</label>
          <select id="gal-select-saison" name="saison" onchange="this.form.submit()">
            <option value="">Toutes les saisons</option>
            <?php foreach ($saisonsDisponibles as $saison): ?>
            <option value="<?= e($saison) ?>" <?= $saison === $filtreSaison ? 'selected' : '' ?>><?= e(saisonLabel($saison)) ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button type="submit" class="gal-btn-rechercher">Filtrer</button></noscript>
        </form>

      </div>

      <div class="gal-pills" role="group" aria-label="Filtrer par catégorie">
        <a href="<?= e(urlGalerie(['categorie' => '', 'page' => ''])) ?>"
           class="gal-pill<?= $filtreCategorie === '' ? ' is-active' : '' ?>">Toutes</a>
        <a href="<?= e(urlGalerie(['categorie' => 'Tournoi', 'page' => ''])) ?>"
           class="gal-pill gal-pill-tournoi<?= $filtreCategorie === 'Tournoi' ? ' is-active' : '' ?>">
          Tournoi
        </a>
        <a href="<?= e(urlGalerie(['categorie' => 'Vie du Club', 'page' => ''])) ?>"
           class="gal-pill gal-pill-vie-club<?= $filtreCategorie === 'Vie du Club' ? ' is-active' : '' ?>">
          Vie du Club
        </a>
        <a href="<?= e(urlGalerie(['categorie' => 'Stage', 'page' => ''])) ?>"
           class="gal-pill gal-pill-stage<?= $filtreCategorie === 'Stage' ? ' is-active' : '' ?>">
          Stage
        </a>
      </div>

    </section>

    <!-- ============================================================
         RÉSULTATS — jamais plus de PHOTOS_PAR_PAGE photos rendues
         ============================================================ -->
    <section class="gal-resultats container" id="gal-resultats-ancre" aria-label="Résultats">

      <p class="gal-compteur">
        <?= $totalPhotos ?> <?= $totalPhotos > 1 ? 'photos' : 'photo' ?>
        <?php if ($totalPages > 1): ?> — page <?= $pageActuelle ?> / <?= $totalPages ?><?php endif; ?>
      </p>

      <?php if ($totalPhotos === 0): ?>
      <p class="gal-vide">
        Aucune photo ne correspond à votre recherche. Essayez d'autres mots-clés ou réinitialisez les filtres.
      </p>
      <?php endif; ?>

      <?php foreach ($photosParSaison as $saison => $photos): ?>
      <div class="gal-saison">
        <div class="gal-saison-entete">
          <h2 class="gal-saison-titre"><?= e(saisonLabel($saison)) ?></h2>
          <span class="gal-saison-trait" aria-hidden="true"></span>
        </div>

        <div class="gal-grille">
          <?php foreach ($photos as $p): ?>
          <button type="button"
                  class="gal-carte"
                  data-titre="<?= e($p['titre']) ?>"
                  data-description="<?= e($p['description']) ?>"
                  data-categorie="<?= e($p['categorie']) ?>"
                  data-image="<?= e($p['image']) ?>">
            <img src="<?= e($p['image']) ?>" alt="<?= e($p['titre']) ?>" loading="lazy">
            <span class="gal-carte-overlay">
              <span class="gal-carte-badge gal-badge-<?= slugCategorie($p['categorie']) ?>"><?= e($p['categorie']) ?></span>
              <span class="gal-carte-titre"><?= e($p['titre']) ?></span>
            </span>
            <span class="gal-carte-loupe" aria-hidden="true">+</span>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <?php if ($totalPages > 1): ?>
      <nav class="gal-pagination" aria-label="Pagination de la galerie">
        <?php if ($pageActuelle > 1): ?>
          <a class="gal-pagination-lien" href="<?= e(urlGalerie(['page' => $pageActuelle - 1])) ?>#gal-resultats-ancre">‹ Page précédente</a>
        <?php else: ?>
          <span class="gal-pagination-lien is-desactive">‹ Page précédente</span>
        <?php endif; ?>

        <span class="gal-pagination-etat">Page <?= $pageActuelle ?> / <?= $totalPages ?></span>

        <?php if ($pageActuelle < $totalPages): ?>
          <a class="gal-pagination-lien" href="<?= e(urlGalerie(['page' => $pageActuelle + 1])) ?>#gal-resultats-ancre">Page suivante ›</a>
        <?php else: ?>
          <span class="gal-pagination-lien is-desactive">Page suivante ›</span>
        <?php endif; ?>
      </nav>
      <?php endif; ?>

    </section>

  </main>

  <!-- ============================================================
       LIGHTBOX (aperçu grand format + téléchargement)
       ============================================================ -->
  <div class="gal-lightbox" id="gal-lightbox" hidden>
    <div class="gal-lightbox-fond" data-fermer-lightbox></div>
    <div class="gal-lightbox-boite" role="dialog" aria-modal="true" aria-labelledby="gal-lightbox-titre">
      <button type="button" class="gal-lightbox-fermer" data-fermer-lightbox aria-label="Fermer l'aperçu">&#10005;</button>

      <button type="button" class="gal-lightbox-nav gal-lightbox-prec" id="gal-lightbox-prec" aria-label="Photo précédente">&#10094;</button>

      <figure class="gal-lightbox-figure">
        <img class="gal-lightbox-image" id="gal-lightbox-image" src="" alt="">
        <figcaption class="gal-lightbox-info">
          <span class="gal-lightbox-badge" id="gal-lightbox-badge"></span>
          <h2 class="gal-lightbox-titre" id="gal-lightbox-titre"></h2>
          <p class="gal-lightbox-desc" id="gal-lightbox-desc"></p>
          <a class="gal-lightbox-telecharger" id="gal-lightbox-telecharger" download>
            <span aria-hidden="true">&#8595;</span> Télécharger cette photo
          </a>
        </figcaption>
      </figure>

      <button type="button" class="gal-lightbox-nav gal-lightbox-suiv" id="gal-lightbox-suiv" aria-label="Photo suivante">&#10095;</button>
    </div>
  </div>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/footer.php'; ?>
  <?php endif; ?>

</div>
<script src="metadonnee/JS/nav.js"></script>
<script src="metadonnee/JS/galerie.js?v=3"></script>
</body>
</html>