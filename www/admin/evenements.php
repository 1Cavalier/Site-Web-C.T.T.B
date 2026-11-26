<?php
// admin/evenements.php
// Gestion des ACTUALITÉS (tables `annonces` + `annonce_blocs`) : bloc
// "Dernières actualités" de evenements.php. Le contenu est composé de
// blocs ORDONNÉS et libres : texte, tableau ou lien, ajoutés dans
// n'importe quel ordre via "+ Nouvelle partie". `image` reste un champ
// à part (upload simple).
//
// NB : le TEXTE de la page (titre, intros) se gère ailleurs, dans
// admin/Page/textes_evenements.php. Les ARTICLES auront leur propre
// admin séparé (admin/articles.php).
require_once 'includes/auth.php';
$admin_page_active = 'evenements';
verifierAccesAdmin('evenements');
$pdo = getDB();

$dossier_upload = dirname(__DIR__) . '/metadonnee/Image/Annonces/';
$chemin_relatif = 'metadonnee/Image/Annonces/';

function supprimerImageAnnonce(string $cheminRelatif): void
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
 * Valide et normalise le tableau de blocs envoyé par le formulaire
 * (JSON : [{type, contenu, legende}, ...]). Ignore les blocs vides ou
 * de type inconnu. Retourne un tableau PHP prêt à insérer.
 */
function nettoyerBlocs(string $brut): array
{
    $decoded = json_decode($brut, true);
    if (!is_array($decoded)) return [];

    $typesValides = ['texte', 'tableau', 'lien'];
    $propre = [];
    foreach ($decoded as $bloc) {
        if (!is_array($bloc) || empty($bloc['type']) || !in_array($bloc['type'], $typesValides, true)) continue;
        $type    = $bloc['type'];
        $contenu = trim((string) ($bloc['contenu'] ?? ''));
        $legende = trim((string) ($bloc['legende'] ?? ''));

        if ($type === 'texte' && $contenu === '') continue;
        if ($type === 'lien' && $contenu === '') continue;
        if ($type === 'tableau') {
            $grille = json_decode($contenu, true);
            if (!is_array($grille) || empty($grille)) continue;
            $aDuContenu = false;
            foreach ($grille as $ligne) {
                if (is_array($ligne) && array_filter($ligne, static fn($c) => trim((string) $c) !== '')) {
                    $aDuContenu = true;
                    break;
                }
            }
            if (!$aDuContenu) continue;
        }

        $propre[] = ['type' => $type, 'contenu' => $contenu, 'legende' => $legende !== '' ? $legende : null];
    }
    return $propre;
}

function sauverBlocs(PDO $pdo, int $annonceId, array $blocs): void
{
    $pdo->prepare('DELETE FROM annonce_blocs WHERE annonce_id = ?')->execute([$annonceId]);
    $stmt = $pdo->prepare(
        'INSERT INTO annonce_blocs (annonce_id, position, type, contenu, legende) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($blocs as $i => $bloc) {
        $stmt->execute([$annonceId, $i + 1, $bloc['type'], $bloc['contenu'], $bloc['legende']]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    // --- Upload d'image ---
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
        if ($fichier['size'] > 3 * 1024 * 1024) {
            echo json_encode(['ok' => false, 'msg' => 'Fichier trop lourd (max 3 Mo).']);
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

        $_SESSION['annonces_uploads_temp'][] = $chemin_relatif . $nomFinal;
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
        $ancien = $pdo->prepare('SELECT image FROM annonces WHERE id = ?');
        $ancien->execute([$id]);
        $ancienneImage = $ancien->fetchColumn();
        if ($ancienneImage) supprimerImageAnnonce((string) $ancienneImage);

        $pdo->prepare('DELETE FROM annonces WHERE id = ?')->execute([$id]); // CASCADE supprime les blocs
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($_POST['action'] === 'ajouter' || $_POST['action'] === 'modifier') {
        $categorie = trim($_POST['categorie'] ?? '');
        $titre     = trim($_POST['titre'] ?? '');
        $image     = trim($_POST['image'] ?? '');
        $date_pub  = trim($_POST['date_publication'] ?? '');
        $blocs     = nettoyerBlocs($_POST['blocs_json'] ?? '[]');

        if (!array_key_exists($categorie, CATEGORIES_ANNONCES)) {
            echo json_encode(['ok' => false, 'msg' => 'Catégorie invalide.']);
            exit;
        }
        if ($titre === '') {
            echo json_encode(['ok' => false, 'msg' => 'Le titre est obligatoire.']);
            exit;
        }
        if (empty($blocs)) {
            echo json_encode(['ok' => false, 'msg' => 'Ajoutez au moins un bloc de contenu (texte, tableau ou lien).']);
            exit;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_pub)) {
            $date_pub = date('Y-m-d');
        }

        if ($_POST['action'] === 'ajouter') {
            $pdo->prepare(
                'INSERT INTO annonces (titre, categorie, image, date_publication, actif) VALUES (?, ?, ?, ?, 1)'
            )->execute([$titre, $categorie, $image ?: null, $date_pub]);
            $id = (int) $pdo->lastInsertId();
            sauverBlocs($pdo, $id, $blocs);
            echo json_encode(['ok' => true, 'id' => $id]);
            exit;
        }

        // modifier
        $id = (int) ($_POST['id'] ?? 0);

        $ancien = $pdo->prepare('SELECT image FROM annonces WHERE id = ?');
        $ancien->execute([$id]);
        $ancienneImage = $ancien->fetchColumn();
        if ($ancienneImage && $ancienneImage !== $image) {
            supprimerImageAnnonce((string) $ancienneImage);
        }

        $pdo->prepare('UPDATE annonces SET titre=?, categorie=?, image=?, date_publication=? WHERE id=?')
            ->execute([$titre, $categorie, $image ?: null, $date_pub, $id]);
        sauverBlocs($pdo, $id, $blocs);
        echo json_encode(['ok' => true]);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Action inconnue.']);
    exit;
}

function nettoyerUploadsAbandonnesAnnonces(PDO $pdo): void
{
    if (empty($_SESSION['annonces_uploads_temp'])) return;
    $imagesUtilisees = array_column(
        $pdo->query('SELECT image FROM annonces WHERE image IS NOT NULL AND image <> ""')->fetchAll(),
        'image'
    );
    foreach ($_SESSION['annonces_uploads_temp'] as $chemin) {
        if (!in_array($chemin, $imagesUtilisees, true)) {
            supprimerImageAnnonce($chemin);
        }
    }
    $_SESSION['annonces_uploads_temp'] = [];
}
nettoyerUploadsAbandonnesAnnonces($pdo);

try {
    $annonces = $pdo->query('SELECT * FROM annonces ORDER BY date_publication DESC')->fetchAll();

    // Blocs de toutes les annonces, groupés par annonce_id
    $blocsParAnnonce = [];
    $tousBlocs = $pdo->query('SELECT * FROM annonce_blocs ORDER BY annonce_id, position ASC')->fetchAll();
    foreach ($tousBlocs as $b) {
        $blocsParAnnonce[$b['annonce_id']][] = [
            'type'    => $b['type'],
            'contenu' => $b['contenu'],
            'legende' => $b['legende'],
        ];
    }
    $erreurChargement = null;
} catch (PDOException $e) {
    $annonces = [];
    $blocsParAnnonce = [];
    $erreurChargement = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Évenement — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_evenements_gestion.css?v=3">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include 'includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-topbar">
      <h1>Gestion des Actualités</h1>
    </header>

    <?php if ($erreurChargement): ?>
    <div class="admin-content">
      <div class="form-erreur" style="margin:20px;">
        Attention : Impossible de charger les actualités : <?= e($erreurChargement) ?><br>
        Vérifie que la table <code>annonce_blocs</code> existe (voir <code>database/schema.sql</code>).
      </div>
    </div>
    <?php else: ?>
    <div class="admin-content annonces-layout">

      <!-- Liste -->
      <div class="annonces-liste-col">
        <div class="annonces-liste-header">
          <h2>Actualités</h2>
          <span class="annonces-count"><?= count($annonces) ?></span>
        </div>

        <div class="annonces-liste" id="annonces-liste">
          <?php foreach ($annonces as $a) :
              $cat = CATEGORIES_ANNONCES[$a['categorie']] ?? CATEGORIES_ANNONCES['autre'];
              $blocsJson = json_encode($blocsParAnnonce[$a['id']] ?? [], JSON_UNESCAPED_UNICODE);
          ?>
          <div class="annonce-item"
               data-id="<?= $a['id'] ?>"
               data-titre="<?= e($a['titre']) ?>"
               data-categorie="<?= e($a['categorie']) ?>"
               data-image="<?= e($a['image'] ?? '') ?>"
               data-date="<?= e($a['date_publication']) ?>"
               data-blocs='<?= e($blocsJson) ?>'>
            <span class="annonce-item-badge" style="background-color:<?= e($cat['couleur']) ?>1a; color:<?= e($cat['couleur']) ?>;">
              <?= e($cat['label']) ?>
            </span>
            <div class="annonce-item-info">
              <strong><?= e($a['titre']) ?></strong>
              <small><?= e((new DateTime($a['date_publication']))->format('d/m/Y')) ?></small>
            </div>
            <div class="annonce-item-actions">
              <button class="an-btn-modifier"  title="Modifier"  type="button">&#9998;</button>
              <button class="an-btn-supprimer" title="Supprimer" type="button">&#10005;</button>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if (empty($annonces)) : ?>
          <p class="annonces-vide">Aucune actualité pour le moment.</p>
          <?php endif; ?>
        </div>

        <button class="btn-ajouter-annonce" id="btn-ajouter-annonce" type="button">+ Ajouter une actualité</button>
      </div>

      <!-- Formulaire -->
      <div class="annonces-form-col" id="annonces-form-col">
        <div class="annonces-form-vide" id="form-vide">
          <span>&lsaquo;</span>
          <p>Sélectionnez une actualité à modifier ou ajoutez-en une nouvelle</p>
        </div>

        <div class="annonces-form" id="annonces-form" hidden>
          <h2 id="form-titre-h2">Modifier l'actualité</h2>
          <input type="hidden" id="form-id">

          <div class="form-groupe">
            <label for="form-categorie">Catégorie *</label>
            <select id="form-categorie">
              <?php foreach (CATEGORIES_ANNONCES as $cle => $cat) : ?>
              <option value="<?= e($cle) ?>"><?= e($cat['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-groupe">
            <label for="form-titre">Titre *</label>
            <input type="text" id="form-titre" placeholder="Ex : Tournoi de la Galette 2026">
          </div>

          <div class="form-groupe">
            <label for="form-date">Date de publication *</label>
            <input type="date" id="form-date">
          </div>

          <!-- Image, optionnelle -->
          <div class="form-groupe">
            <label>Image (optionnel)</label>
            <div class="image-upload-zone" id="image-upload-zone" tabindex="0" role="button" aria-label="Choisir une image">
              <img id="image-upload-img" class="image-upload-img" src="" alt="" hidden>
              <div class="image-upload-placeholder" id="image-upload-placeholder">
                <span>+</span>
                <p>Cliquez ou déposez une image ici</p>
                <small>JPG, PNG, WEBP — 3 Mo max</small>
              </div>
              <input type="file" id="image-file-input" accept=".jpg,.jpeg,.png,.webp,.avif" hidden>
            </div>
            <input type="hidden" id="form-image" value="">
            <div class="image-upload-statut" id="image-upload-statut" hidden></div>
            <button class="btn-retirer-image" id="btn-retirer-image" type="button" hidden>✕ Retirer l'image</button>
          </div>

          <!-- Blocs de contenu, ordonnés et libres -->
          <div class="form-groupe">
            <label>Contenu *</label>
            <div id="blocs-liste"></div>

            <div class="blocs-choix" id="blocs-choix" hidden>
              <button class="btn-choix-bloc" data-type="texte"   type="button">Texte</button>
              <button class="btn-choix-bloc" data-type="tableau" type="button">Tableau</button>
              <button class="btn-choix-bloc" data-type="lien"    type="button">Lien</button>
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
<script src="<?= SITE_URL ?>/admin/JS/evenements.js?v=3"></script>
</body>
</html>