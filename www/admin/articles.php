<?php
// admin/articles.php
// Gestion des ARTICLES (tables `articles` + `article_blocs`) : bloc
// "Nos articles" de evenements.php + page article.php. Contenu composé
// de blocs ORDONNÉS et libres : sous-titre, texte, image ou lien,
// ajoutés dans n'importe quel ordre via "+ Nouvelle partie". Plusieurs
// images consécutives se regroupent automatiquement en galerie côté
// public (article.php). Pas d'aperçu live pour cette page.
require_once 'includes/auth.php';
$admin_page_active = 'articles';
verifierAccesAdmin('articles');
$pdo = getDB();

$dossier_upload = dirname(__DIR__) . '/metadonnee/Image/Article/';
$chemin_relatif = 'metadonnee/Image/Article/';

function supprimerImageArticle(string $cheminRelatif): void
{
    $cheminRelatif = trim($cheminRelatif);
    if ($cheminRelatif === '') return;
    $racine = realpath(dirname(__DIR__));
    $chemin = realpath($racine . '/' . $cheminRelatif);
    if ($racine && $chemin && str_starts_with($chemin, $racine) && is_file($chemin)) {
        @unlink($chemin);
    }
}

/**
 * Valide et normalise les blocs envoyés par le formulaire (JSON :
 * [{type, contenu, legende}, ...]). Ignore les blocs vides ou de type
 * inconnu. Retourne un tableau PHP prêt à insérer.
 */
function nettoyerBlocsArticle(string $brut): array
{
    $decoded = json_decode($brut, true);
    if (!is_array($decoded)) return [];

    $typesValides = ['sous_titre', 'paragraphe', 'image', 'lien'];
    $propre = [];
    foreach ($decoded as $bloc) {
        if (!is_array($bloc) || empty($bloc['type']) || !in_array($bloc['type'], $typesValides, true)) continue;
        $type    = $bloc['type'];
        $contenu = trim((string) ($bloc['contenu'] ?? ''));
        $legende = trim((string) ($bloc['legende'] ?? ''));

        if ($contenu === '') continue; // tous les types nécessitent un contenu (texte, chemin image, ou URL)

        $propre[] = ['type' => $type, 'contenu' => $contenu, 'legende' => $legende !== '' ? $legende : null];
    }
    return $propre;
}

function sauverBlocsArticle(PDO $pdo, int $articleId, array $blocs): void
{
    $pdo->prepare('DELETE FROM article_blocs WHERE article_id = ?')->execute([$articleId]);
    $stmt = $pdo->prepare(
        'INSERT INTO article_blocs (article_id, position, type, contenu, legende) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($blocs as $i => $bloc) {
        $stmt->execute([$articleId, $i + 1, $bloc['type'], $bloc['contenu'], $bloc['legende']]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    // --- Upload d'image (utilisé par les blocs 'image') ---
    if ($_POST['action'] === 'upload_image') {
        if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['ok' => false, 'msg' => 'Aucun fichier reçu.']);
            exit;
        }
        $fichier = $_FILES['image'];
        $extOk   = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
        $ext     = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $extOk)) {
            echo json_encode(['ok' => false, 'msg' => 'Format non autorisé (jpg, png, webp, avif).']);
            exit;
        }
        if ($fichier['size'] > 4 * 1024 * 1024) {
            echo json_encode(['ok' => false, 'msg' => 'Fichier trop lourd (max 4 Mo).']);
            exit;
        }

        $nomBase  = pathinfo($fichier['name'], PATHINFO_FILENAME);
        $nomBase  = preg_replace('/[^a-zA-Z0-9_-]/', '-', $nomBase);
        $nomFinal = $nomBase . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;

        if (!is_dir($dossier_upload)) mkdir($dossier_upload, 0755, true);

        if (!move_uploaded_file($fichier['tmp_name'], $dossier_upload . $nomFinal)) {
            echo json_encode(['ok' => false, 'msg' => "Échec de l'enregistrement du fichier."]);
            exit;
        }

        $_SESSION['articles_uploads_temp'][] = $chemin_relatif . $nomFinal;
        echo json_encode(['ok' => true, 'chemin' => $chemin_relatif . $nomFinal]);
        exit;
    }

    // --- Ajouter / Modifier / Supprimer : mot de passe commun requis ---
    if (in_array($_POST['action'], ['ajouter', 'modifier', 'supprimer'], true)) {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }
    }

    if ($_POST['action'] === 'supprimer') {
        $id = (int) ($_POST['id'] ?? 0);

        // Supprime aussi les images des blocs 'image' de cet article, du disque
        $stmt = $pdo->prepare("SELECT contenu FROM article_blocs WHERE article_id = ? AND type = 'image'");
        $stmt->execute([$id]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $chemin) {
            supprimerImageArticle((string) $chemin);
        }

        $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]); // CASCADE supprime les blocs
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($_POST['action'] === 'ajouter' || $_POST['action'] === 'modifier') {
        $categorie  = trim($_POST['categorie'] ?? '');
        $titre      = trim($_POST['titre'] ?? '');
        $sous_titre = trim($_POST['sous_titre'] ?? '');
        $date_pub   = trim($_POST['date_publication'] ?? '');
        $blocs      = nettoyerBlocsArticle($_POST['blocs_json'] ?? '[]');

        if (!array_key_exists($categorie, CATEGORIES_ARTICLES)) {
            echo json_encode(['ok' => false, 'msg' => 'Catégorie invalide.']);
            exit;
        }
        if ($titre === '') {
            echo json_encode(['ok' => false, 'msg' => 'Le titre est obligatoire.']);
            exit;
        }
        if (empty($blocs)) {
            echo json_encode(['ok' => false, 'msg' => 'Ajoutez au moins un bloc de contenu.']);
            exit;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_pub)) {
            $date_pub = date('Y-m-d');
        }

        if ($_POST['action'] === 'ajouter') {
            $pdo->prepare(
                'INSERT INTO articles (titre, sous_titre, categorie, date_publication, actif) VALUES (?, ?, ?, ?, 1)'
            )->execute([$titre, $sous_titre ?: null, $categorie, $date_pub]);
            $id = (int) $pdo->lastInsertId();
            sauverBlocsArticle($pdo, $id, $blocs);
            echo json_encode(['ok' => true, 'id' => $id]);
            exit;
        }

        // modifier
        $id = (int) ($_POST['id'] ?? 0);

        // Images retirées entre l'ancienne et la nouvelle version : nettoyage disque
        $stmt = $pdo->prepare("SELECT contenu FROM article_blocs WHERE article_id = ? AND type = 'image'");
        $stmt->execute([$id]);
        $anciennesImages = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $nouvellesImages = array_column(array_filter($blocs, static fn($b) => $b['type'] === 'image'), 'contenu');
        foreach (array_diff($anciennesImages, $nouvellesImages) as $chemin) {
            supprimerImageArticle((string) $chemin);
        }

        $pdo->prepare('UPDATE articles SET titre=?, sous_titre=?, categorie=?, date_publication=? WHERE id=?')
            ->execute([$titre, $sous_titre ?: null, $categorie, $date_pub, $id]);
        sauverBlocsArticle($pdo, $id, $blocs);
        echo json_encode(['ok' => true]);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Action inconnue.']);
    exit;
}

function nettoyerUploadsAbandonnesArticles(PDO $pdo): void
{
    if (empty($_SESSION['articles_uploads_temp'])) return;
    $imagesUtilisees = $pdo->query("SELECT contenu FROM article_blocs WHERE type = 'image'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($_SESSION['articles_uploads_temp'] as $chemin) {
        if (!in_array($chemin, $imagesUtilisees, true)) {
            supprimerImageArticle($chemin);
        }
    }
    $_SESSION['articles_uploads_temp'] = [];
}
nettoyerUploadsAbandonnesArticles($pdo);

try {
    $articles = $pdo->query('SELECT * FROM articles ORDER BY date_publication DESC')->fetchAll();

    $blocsParArticle = [];
    $tousBlocs = $pdo->query('SELECT * FROM article_blocs ORDER BY article_id, position ASC')->fetchAll();
    foreach ($tousBlocs as $b) {
        $blocsParArticle[$b['article_id']][] = [
            'type'    => $b['type'],
            'contenu' => $b['contenu'],
            'legende' => $b['legende'],
        ];
    }
    $erreurChargement = null;
} catch (PDOException $e) {
    $articles = [];
    $blocsParArticle = [];
    $erreurChargement = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Articles — Admin CTT Brunoy</title>

  <!-- Favicons -->
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="../metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Open+Sans:wght@400&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_commun.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_articles.css?v=2">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include 'includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-topbar">
      <h1>Gestion des Articles</h1>
    </header>

    <?php if ($erreurChargement): ?>
    <div class="admin-content">
      <div class="form-erreur" style="margin:20px;">
        Attention : Impossible de charger les articles : <?= e($erreurChargement) ?>
      </div>
    </div>
    <?php else: ?>
    <div class="admin-content articles-admin-layout">

      <div class="articles-grille-header">
        <h2>Articles</h2>
        <span class="annonces-count"><?= count($articles) ?></span>
        <button class="btn-ajouter-annonce" id="btn-ajouter-article" type="button">+ Ajouter un article</button>
      </div>

      <div class="articles-grille-admin" id="articles-liste">
        <?php foreach ($articles as $a) :
            $cat = CATEGORIES_ARTICLES[$a['categorie']] ?? null;
            $blocsJson = json_encode($blocsParArticle[$a['id']] ?? [], JSON_UNESCAPED_UNICODE);
        ?>
        <div class="article-carte-admin"
             data-id="<?= $a['id'] ?>"
             data-titre="<?= e($a['titre']) ?>"
             data-sous-titre="<?= e($a['sous_titre'] ?? '') ?>"
             data-categorie="<?= e($a['categorie']) ?>"
             data-date="<?= e($a['date_publication']) ?>"
             data-blocs='<?= e($blocsJson) ?>'>
          <?php if ($cat) : ?>
          <img class="article-carte-admin-image" src="<?= SITE_URL ?>/<?= e($cat['image']) ?>" alt="">
          <?php endif; ?>
          <div class="article-carte-admin-actions">
            <button class="an-btn-modifier"  title="Modifier"  type="button">&#9998;</button>
            <button class="an-btn-supprimer" title="Supprimer" type="button">&#10005;</button>
          </div>
          <div class="article-carte-admin-corps">
            <span class="article-carte-admin-badge"><?= $cat ? e($cat['label']) : '—' ?></span>
            <strong class="article-carte-admin-titre"><?= e($a['titre']) ?></strong>
            <small class="article-carte-admin-date"><?= e((new DateTime($a['date_publication']))->format('d/m/Y')) ?></small>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($articles)) : ?>
        <p class="annonces-vide">Aucun article pour le moment.</p>
        <?php endif; ?>
      </div>

      <!-- Formulaire (pleine largeur, sous la grille) -->
      <div class="annonces-form-vide" id="form-vide">
        <span>&lsaquo;</span>
        <p>Sélectionnez un article à modifier ou ajoutez-en un nouveau</p>
      </div>

      <div class="annonces-form" id="articles-form" hidden>
        <h2 id="form-titre-h2">Modifier l'article</h2>
        <input type="hidden" id="form-id">

        <div class="form-groupe">
          <label for="form-categorie">Catégorie *</label>
          <select id="form-categorie">
            <?php foreach (CATEGORIES_ARTICLES as $cle => $cat) : ?>
            <option value="<?= e($cle) ?>"><?= e($cat['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-groupe">
            <label for="form-titre">Titre *</label>
            <input type="text" id="form-titre" placeholder="Ex : Tournoi de la Galette 2026">
          </div>

          <div class="form-groupe">
            <label for="form-sous-titre">Sous-titre (optionnel)</label>
            <input type="text" id="form-sous-titre" placeholder="Ex : Une après-midi conviviale autour de la table">
          </div>

          <div class="form-groupe">
            <label for="form-date">Date de publication *</label>
            <input type="date" id="form-date">
          </div>

          <!-- Blocs de contenu, ordonnés et libres -->
          <div class="form-groupe">
            <label>Contenu *</label>
            <p class="cr-aide">Ajoute des sous-titres, du texte, des images (plusieurs à la suite se regroupent
              automatiquement en galerie sur la page publique) et des liens, dans l'ordre que tu veux.</p>
            <div id="blocs-liste"></div>

            <div class="blocs-choix" id="blocs-choix" hidden>
              <button class="btn-choix-bloc" data-type="sous_titre" type="button">Sous-titre</button>
              <button class="btn-choix-bloc" data-type="paragraphe" type="button">Texte</button>
              <button class="btn-choix-bloc" data-type="image"      type="button">Image</button>
              <button class="btn-choix-bloc" data-type="lien"       type="button">Lien</button>
            </div>
            <button class="btn-ajouter-ligne" id="btn-nouvelle-partie" type="button">+ Nouvelle partie</button>
          </div>

          <div class="form-erreur" id="form-erreur" hidden></div>

          <div class="annonces-form-actions">
            <button class="an-btn-annuler" id="an-annuler" type="button">Annuler</button>
            <button class="an-btn-sauver"  id="an-sauver"  type="button">Sauvegarder</button>
          </div>
      </div>

    </div>
    <?php endif; ?>
  </main>
</div>

<div id="toast" class="toast" role="alert"></div>

<?php
$modaleMdpTitre  = "Confirmer l'action";
$modaleMdpTexte  = "Ce n'est pas ton mot de passe personnel de connexion : c'est le mot de passe <strong>commun</strong> de validation, partagé par toute l'équipe, à entrer pour enregistrer cette modification en base de données.";
$modaleMdpBouton = '✓ Confirmer';
include 'includes/modale_mdp.php';
?>

<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/articles.js"></script>
</body>
</html>