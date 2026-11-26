<?php
// admin/galerie.php — Ajout/modification/suppression des PHOTOS de la
// galerie (titre, description, catégorie, saison, image). Le titre et
// le texte d'introduction de la page publique se gèrent séparément
// dans admin/Page/textes_galerie.php — ne pas mélanger les deux.
require_once 'includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php'; // saisonCle()/saisonLabel()/slugCategorie()
$admin_page_active = 'galerie';
verifierAccesAdmin('galerie');
$pdo = getDB();

// Catégories (CATEGORIES_GALERIE), saison spéciale (SAISON_SOUVENIR_CLE/LABEL)
// et fonctions saisonCle()/saisonLabel()/slugCategorie() : centralisées dans
// config.php et includes/helpers.php (partagées avec galerie.php public).

/**
 * Chemin absolu du dossier d'une saison, ex: .../metadonnee/Image/Galerie/2025-2026/
 * ou .../metadonnee/Image/Galerie/Souvenirs-passes/. $saison doit déjà
 * avoir été validée par validerSaison().
 */
function dossierSaison(string $saison): string
{
    return dirname(__DIR__) . '/metadonnee/Image/Galerie/' . $saison . '/';
}

/**
 * Valide un identifiant de saison : soit "AAAA-AAAA" (années consécutives),
 * soit la saison spéciale "Souvenirs-passes" (photos sans date précise).
 * Retourne [annee_debut, annee_fin] en int, ou null si invalide.
 * Toute la sécurité du dossier d'upload repose sur cette validation :
 * si le format ne matche pas EXACTEMENT ^\d{4}-\d{4}$ (ou la valeur spéciale),
 * on refuse — impossible d'injecter un chemin ("../", etc.) dans le dossier.
 */
function validerSaison(string $saison): ?array
{
    if ($saison === SAISON_SOUVENIR_CLE) return [0, 0];
    if (!preg_match('/^(\d{4})-(\d{4})$/', $saison, $m)) return null;
    $debut = (int) $m[1];
    $fin   = (int) $m[2];
    if ($fin !== $debut + 1) return null; // saisons = années scolaires consécutives
    return [$debut, $fin];
}

/**
 * Supprime du disque une ancienne photo (remplacée ou photo supprimée).
 * Sécurisé : ne supprime jamais en dehors du site et ne fait rien si
 * le chemin est vide. Ne supprime jamais le DOSSIER de saison lui-même
 * (d'autres photos de la même saison peuvent y être).
 */
function supprimerPhotoGalerie(string $cheminRelatif): void
{
    $cheminRelatif = trim($cheminRelatif);
    if ($cheminRelatif === '') return;
    $racine = realpath(dirname(__DIR__));
    $chemin = realpath($racine . '/' . $cheminRelatif);
    if ($racine && $chemin && str_starts_with($chemin, $racine) && is_file($chemin)) {
        @unlink($chemin);
    }
}

// ================================================================
// ACTIONS AJAX (POST)
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    // --- Upload d'image : nécessite une saison déjà choisie/validée ---
    if ($_POST['action'] === 'upload_photo') {
        $saison = trim($_POST['saison'] ?? '');
        $annees = validerSaison($saison);
        if ($annees === null) {
            echo json_encode(['ok' => false, 'msg' => 'Saison invalide. Choisissez une saison AAAA-AAAA ou "Souvenirs passés".']);
            exit;
        }

        if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['ok' => false, 'msg' => 'Aucun fichier reçu.']);
            exit;
        }

        $fichier = $_FILES['image'];
        $extOk   = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
        $ext     = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $extOk, true)) {
            echo json_encode(['ok' => false, 'msg' => 'Format non autorisé (jpg, png, webp, avif).']);
            exit;
        }
        if ($fichier['size'] > 5 * 1024 * 1024) {
            echo json_encode(['ok' => false, 'msg' => 'Fichier trop lourd (max 5 Mo).']);
            exit;
        }

        $dossierAbsolu  = dossierSaison($saison);
        $dossierRelatif = 'metadonnee/Image/Galerie/' . $saison . '/';
        if (!is_dir($dossierAbsolu)) mkdir($dossierAbsolu, 0755, true);

        // Nom de fichier propre et unique
        $nomBase  = pathinfo($fichier['name'], PATHINFO_FILENAME);
        $nomBase  = preg_replace('/[^a-zA-Z0-9_-]/', '-', $nomBase);
        $nomFinal = $nomBase . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;

        if (!move_uploaded_file($fichier['tmp_name'], $dossierAbsolu . $nomFinal)) {
            echo json_encode(['ok' => false, 'msg' => "Échec de l'enregistrement du fichier."]);
            exit;
        }

        $_SESSION['galerie_uploads_temp'][] = $dossierRelatif . $nomFinal; // suivi pour nettoyage si jamais abandonné
        echo json_encode(['ok' => true, 'chemin' => $dossierRelatif . $nomFinal]);
        exit;
    }

    if ($_POST['action'] === 'ajouter') {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }

        $titre       = trim($_POST['titre']       ?? '');
        $description = trim($_POST['description'] ?? '');
        $categorie   = trim($_POST['categorie']   ?? '');
        $saison      = trim($_POST['saison']      ?? '');
        $image       = trim($_POST['image']       ?? '');

        $annees = validerSaison($saison);
        if (!$titre)                                        { echo json_encode(['ok' => false, 'msg' => 'Titre requis.']); exit; }
        if (!in_array($categorie, CATEGORIES_GALERIE, true)) { echo json_encode(['ok' => false, 'msg' => 'Catégorie invalide.']); exit; }
        if ($annees === null)                                { echo json_encode(['ok' => false, 'msg' => 'Saison invalide.']); exit; }
        if (!$image)                                          { echo json_encode(['ok' => false, 'msg' => 'Photo requise.']); exit; }

        [$anneeDebut, $anneeFin] = $annees;

        $pdo->prepare(
            'INSERT INTO galerie (titre, description, categorie, annee_debut, annee_fin, image, ordre_affichage, actif, modifie_par)
             VALUES (?, ?, ?, ?, ?, ?, (SELECT COALESCE(MAX(g2.ordre_affichage), 0) + 1 FROM galerie g2 WHERE g2.annee_debut = ? AND g2.annee_fin = ?), 1, ?)'
        )->execute([$titre, $description, $categorie, $anneeDebut, $anneeFin, $image, $anneeDebut, $anneeFin, $_SESSION['admin_id'] ?? null]);

        echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
        exit;
    }

    if ($_POST['action'] === 'modifier') {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }

        $id          = (int) ($_POST['id'] ?? 0);
        $titre       = trim($_POST['titre']       ?? '');
        $description = trim($_POST['description'] ?? '');
        $categorie   = trim($_POST['categorie']   ?? '');
        $saison      = trim($_POST['saison']      ?? '');
        $image       = trim($_POST['image']       ?? '');

        $annees = validerSaison($saison);
        if (!$titre)                                        { echo json_encode(['ok' => false, 'msg' => 'Titre requis.']); exit; }
        if (!in_array($categorie, CATEGORIES_GALERIE, true)) { echo json_encode(['ok' => false, 'msg' => 'Catégorie invalide.']); exit; }
        if ($annees === null)                                { echo json_encode(['ok' => false, 'msg' => 'Saison invalide.']); exit; }
        if (!$image)                                          { echo json_encode(['ok' => false, 'msg' => 'Photo requise.']); exit; }

        [$anneeDebut, $anneeFin] = $annees;

        // Si la photo a été remplacée (nouvel upload), on supprime l'ANCIEN
        // fichier du disque — c'est ici, et seulement ici, que la suppression
        // physique a lieu (jamais avant que le mot de passe soit confirmé).
        $ancien = $pdo->prepare('SELECT image FROM galerie WHERE id = ?');
        $ancien->execute([$id]);
        $ancienneImage = $ancien->fetchColumn();
        if ($ancienneImage && $ancienneImage !== $image) {
            supprimerPhotoGalerie((string) $ancienneImage);
        }

        $pdo->prepare(
            'UPDATE galerie SET titre=?, description=?, categorie=?, annee_debut=?, annee_fin=?, image=?, modifie_par=? WHERE id=?'
        )->execute([$titre, $description, $categorie, $anneeDebut, $anneeFin, $image, $_SESSION['admin_id'] ?? null, $id]);

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($_POST['action'] === 'supprimer') {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);

        $ancien = $pdo->prepare('SELECT image FROM galerie WHERE id = ?');
        $ancien->execute([$id]);
        $ancienneImage = $ancien->fetchColumn();
        if ($ancienneImage) {
            supprimerPhotoGalerie((string) $ancienneImage);
        }

        $pdo->prepare('DELETE FROM galerie WHERE id = ?')->execute([$id]);
        echo json_encode(['ok' => true]);
        exit;
    }

    echo json_encode(['ok' => false]);
    exit;
}

/**
 * Supprime du disque les photos uploadées (via upload_photo) qui ne sont
 * jamais devenues la photo réelle d'aucune entrée `galerie` — ajout
 * annulé, page quittée sans sauvegarder. Sans effet si rien à nettoyer.
 */
function nettoyerUploadsAbandonnesGalerie(PDO $pdo): void
{
    if (empty($_SESSION['galerie_uploads_temp'])) return;
    $imagesUtilisees = array_column(
        $pdo->query('SELECT image FROM galerie')->fetchAll(),
        'image'
    );
    foreach ($_SESSION['galerie_uploads_temp'] as $chemin) {
        if (!in_array($chemin, $imagesUtilisees, true)) {
            supprimerPhotoGalerie($chemin);
        }
    }
    $_SESSION['galerie_uploads_temp'] = [];
}
nettoyerUploadsAbandonnesGalerie($pdo);

// ================================================================
// Données pour l'affichage
// ================================================================
$photos = $pdo->query(
    'SELECT * FROM galerie ORDER BY annee_debut DESC, annee_fin DESC, ordre_affichage ASC'
)->fetchAll();

// Saisons déjà utilisées, pour proposer "saison existante" dans le formulaire
$saisonsExistantes = $pdo->query(
    'SELECT DISTINCT annee_debut, annee_fin FROM galerie
     WHERE NOT (annee_debut = 0 AND annee_fin = 0)
     ORDER BY annee_debut DESC'
)->fetchAll();

// Regroupement par saison pour l'affichage de la liste (lecture seule, pas de requête en plus)
$photosParSaison = [];
foreach ($photos as $p) {
    $saison = saisonCle((int) $p['annee_debut'], (int) $p['annee_fin']);
    $photosParSaison[$saison][] = $p;
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Galerie Photos — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_galerie.css?v=2">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include 'includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-topbar">
      <h1>Galerie Photos</h1>
    </header>

    <div class="admin-content photos-layout">

      <!-- Liste -->
      <div class="photos-liste-col">
        <div class="photos-liste-header">
          <h2>Photos</h2>
          <span class="photos-count"><?= count($photos) ?></span>
        </div>

        <div class="photos-filtres">
          <input type="search" id="photos-filtre-texte" placeholder="Rechercher un titre…">
          <select id="photos-filtre-saison">
            <option value="">Toutes les saisons</option>
            <?php foreach (array_keys($photosParSaison) as $saison): ?>
            <option value="<?= e($saison) ?>"><?= e(saisonLabel($saison)) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="photos-filtre-categorie">
            <option value="">Toutes les catégories</option>
            <?php foreach (CATEGORIES_GALERIE as $c): ?>
            <option value="<?= e($c) ?>"><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="photos-liste" id="photos-liste">
          <?php foreach ($photosParSaison as $saison => $photosSaison): ?>
          <p class="photos-saison-titre" data-groupe-saison="<?= e($saison) ?>"><?= e(saisonLabel($saison)) ?></p>
          <?php foreach ($photosSaison as $p): ?>
          <div class="photo-item"
               data-id="<?= $p['id'] ?>"
               data-titre="<?= e($p['titre']) ?>"
               data-description="<?= e($p['description']) ?>"
               data-categorie="<?= e($p['categorie']) ?>"
               data-saison="<?= e($saison) ?>"
               data-image="<?= e($p['image']) ?>">
            <div class="photo-item-thumb">
              <img src="<?= SITE_URL ?>/<?= e($p['image']) ?>" alt="<?= e($p['titre']) ?>" loading="lazy">
            </div>
            <div class="photo-item-info">
              <strong><?= e($p['titre']) ?></strong>
              <span class="photo-badge photo-badge--<?= slugCategorie($p['categorie']) ?>"><?= e($p['categorie']) ?></span>
            </div>
            <div class="photo-item-actions">
              <button class="ph-btn-modifier"  title="Modifier"  type="button">&#9998;</button>
              <button class="ph-btn-supprimer" title="Supprimer" type="button">&#10005;</button>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endforeach; ?>
          <?php if (empty($photos)): ?>
          <p class="photos-vide">Aucune photo pour le moment.</p>
          <?php endif; ?>
        </div>

        <button class="btn-ajouter-photo" id="btn-ajouter-photo" type="button">+ Ajouter une photo</button>
      </div>

      <!-- Formulaire -->
      <div class="photos-form-col" id="photos-form-col">
        <div class="photos-form-vide" id="photos-form-vide">
        </div>

        <div class="photos-form" id="photos-form" hidden>
          <h2 id="form-titre-page">Ajouter une photo</h2>
          <input type="hidden" id="form-id">

          <!-- ============================================================
               1. PHOTO — image actuelle (si modification) + remplacement
               ============================================================ -->
          <div class="form-groupe">
            <label>Photo *</label>
            <div class="photo-edit-grille" id="photo-edit-grille">

              <div class="photo-bloc photo-bloc-actuelle" id="photo-bloc-actuelle" hidden>
                <span class="photo-bloc-label">Image actuelle</span>
                <div class="photo-actuelle-cadre">
                  <img id="photo-actuelle-img" src="" alt="">
                </div>
              </div>

              <div class="photo-bloc photo-bloc-remplacer">
                <span class="photo-bloc-label" id="photo-bloc-remplacer-label">Déposer une image ici</span>
                <div class="photo-upload-zone" id="photo-upload-zone" tabindex="0" role="button" aria-label="Choisir une photo">
                  <img id="photo-upload-img" class="photo-upload-img" src="" alt="" hidden>
                  <div class="photo-upload-placeholder" id="photo-upload-placeholder">
                    <span>+</span>
                    <p>Cliquez ou déposez une image ici</p>
                    <small>JPG, PNG, WEBP, AVIF — 5 Mo max</small>
                  </div>
                  <input type="file" id="photo-file-input" accept=".jpg,.jpeg,.png,.webp,.avif" hidden>
                </div>
              </div>

            </div>
            <input type="hidden" id="form-image" value="">
            <div class="photo-upload-statut" id="photo-upload-statut" hidden></div>
            <p class="cr-aide">Choisissez d'abord une saison ci-dessous : c'est elle qui détermine le dossier de destination de la photo. Déposer une nouvelle image remplace définitivement l'ancienne (fichier supprimé du serveur) une fois les modifications validées.</p>
          </div>

          <!-- ============================================================
               2. SAISON
               ============================================================ -->
          <div class="form-groupe">
            <label for="form-saison-select">Saison *</label>
            <select id="form-saison-select">
              <option value="">+ Nouvelle saison…</option>
              <option value="<?= e(SAISON_SOUVENIR_CLE) ?>"><?= e(SAISON_SOUVENIR_LABEL) ?> (sans date précise)</option>
              <?php foreach ($saisonsExistantes as $s): $lbl = $s['annee_debut'] . '-' . $s['annee_fin']; ?>
              <option value="<?= e($lbl) ?>"><?= e($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-groupe form-saison-nouvelle" id="form-saison-nouvelle">
            <label>Nouvelle saison</label>
            <div class="form-saison-annees">
              <input type="number" id="form-annee-debut" placeholder="2025" min="2000" max="2100">
              <span>–</span>
              <input type="number" id="form-annee-fin" placeholder="2026" min="2000" max="2100">
            </div>
            <p class="cr-aide">Un nouveau dossier <code>metadonnee/Image/Galerie/AAAA-AAAA/</code> sera créé automatiquement lors de l'envoi de la photo. Certaines années n'ont pas encore de dossier : il est créé à la volée si besoin.</p>
          </div>

          <!-- ============================================================
               3. CATÉGORIE
               ============================================================ -->
          <div class="form-groupe">
            <label for="form-categorie">Catégorie *</label>
            <select id="form-categorie">
              <?php foreach (CATEGORIES_GALERIE as $c): ?>
              <option value="<?= e($c) ?>"><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- ============================================================
               4. TITRE (obligatoire)
               ============================================================ -->
          <div class="form-groupe">
            <label for="form-titre">Titre *</label>
            <input type="text" id="form-titre" placeholder="Ex : Tournoi de Pâques">
          </div>

          <!-- ============================================================
               5. DESCRIPTION (facultative)
               ============================================================ -->
          <div class="form-groupe">
            <label for="form-description">Description</label>
            <textarea id="form-description" rows="3" placeholder="Ex : Le traditionnel tournoi de Pâques a réuni jeunes et adultes autour des tables."></textarea>
          </div>

          <div class="form-erreur" id="form-erreur" hidden></div>

          <div class="photos-form-actions">
            <button class="ph-btn-annuler" id="ph-annuler" type="button">Annuler</button>
            <button class="ph-btn-sauver"  id="ph-sauver"  type="button">✓ Valider les modifications</button>
          </div>
        </div>
      </div>

    </div>
  </main>
</div>

<div id="toast" class="toast" role="alert"></div>

<!-- MODALE MOT DE PASSE COMMUN -->
<?php
$modaleMdpTitre  = "Confirmer l'action";
$modaleMdpTexte  = "Ce n'est pas ton mot de passe personnel de connexion : c'est le mot de passe <strong>commun</strong> de validation, partagé par toute l'équipe, à entrer pour enregistrer cette modification en base de données.";
$modaleMdpBouton = '✓ Confirmer';
include 'includes/modale_mdp.php';
?>

<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script>window.SAISON_SOUVENIR_CLE = "<?= SAISON_SOUVENIR_CLE ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_Galerie.js?v=2"></script>
</body>
</html>