<?php
// admin/sponsors.php — Ajout/modification/suppression des sponsors
// (nom, logo, site web) affichés sur l'accueil et dans le pied de page.
// Upload du logo en AJAX, puis enregistrement protégé par le mot de
// passe commun (MDP_PUBLICATION_HASH).
require_once 'includes/auth.php';
$admin_page_active = 'sponsors';
$pdo = getDB();

// Dossier de destination des logos uploadés
$dossier_upload = dirname(__DIR__) . '/metadonnee/Image/Icones/';
$chemin_relatif = 'metadonnee/Image/Icones/';

/**
 * Supprime du disque un ancien logo de sponsor (remplacé ou sponsor
 * supprimé). Sécurisé : ne supprime jamais en dehors du site et ne
 * fait rien si le chemin est vide.
 */
function supprimerLogoSponsor(string $cheminRelatif): void
{
    $cheminRelatif = trim($cheminRelatif);
    if ($cheminRelatif === '') return;
    $racine = realpath(dirname(__DIR__));
    $chemin = realpath($racine . '/' . $cheminRelatif);
    if ($racine && $chemin && str_starts_with($chemin, $racine) && is_file($chemin)) {
        @unlink($chemin);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    // --- Upload d'image ---
    if ($_POST['action'] === 'upload_logo') {
        if (empty($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['ok' => false, 'msg' => 'Aucun fichier reçu.']);
            exit;
        }

        $fichier   = $_FILES['logo'];
        $extOk     = ['jpg','jpeg','png','svg','webp','avif'];
        $ext       = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $extOk)) {
            echo json_encode(['ok' => false, 'msg' => 'Format non autorisé (jpg, png, svg, webp, avif).']);
            exit;
        }
        if ($fichier['size'] > 2 * 1024 * 1024) {
            echo json_encode(['ok' => false, 'msg' => 'Fichier trop lourd (max 2 Mo).']);
            exit;
        }

        // Nom de fichier propre et unique
        $nomBase = pathinfo($fichier['name'], PATHINFO_FILENAME);
        $nomBase = preg_replace('/[^a-zA-Z0-9_-]/', '-', $nomBase);
        $nomFinal = $nomBase . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;

        if (!is_dir($dossier_upload)) mkdir($dossier_upload, 0755, true);

        $cheminComplet = $dossier_upload . $nomFinal;
        if (!move_uploaded_file($fichier['tmp_name'], $cheminComplet)) {
            echo json_encode(['ok' => false, 'msg' => 'Échec de l\'enregistrement du fichier.']);
            exit;
        }

        $_SESSION['sponsors_uploads_temp'][] = $chemin_relatif . $nomFinal; // suivi pour nettoyage si jamais appliqué
        echo json_encode(['ok' => true, 'chemin' => $chemin_relatif . $nomFinal]);
        exit;
    }

    if ($_POST['action'] === 'ajouter') {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }
        $nom  = trim($_POST['nom']      ?? '');
        $logo = trim($_POST['logo_url'] ?? '');
        $site = trim($_POST['site_web'] ?? '');
        if (!$nom) { echo json_encode(['ok' => false, 'msg' => 'Nom requis']); exit; }
        $pdo->prepare('INSERT INTO sponsors (nom,logo_url,site_web,ordre_affichage,actif)
                       VALUES (?,?,?,(SELECT COALESCE(MAX(s2.ordre_affichage),0)+1 FROM sponsors s2),1)')
            ->execute([$nom, $logo, $site]);
        echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
        exit;
    }

    if ($_POST['action'] === 'modifier') {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }
        $id   = (int)($_POST['id']      ?? 0);
        $nom  = trim($_POST['nom']      ?? '');
        $logo = trim($_POST['logo_url'] ?? '');
        $site = trim($_POST['site_web'] ?? '');

        // Si le logo a été remplacé, on supprime l'ancien fichier du disque.
        $ancien = $pdo->prepare('SELECT logo_url FROM sponsors WHERE id = ?');
        $ancien->execute([$id]);
        $ancienLogo = $ancien->fetchColumn();
        if ($ancienLogo && $ancienLogo !== $logo) {
            supprimerLogoSponsor((string) $ancienLogo);
        }

        $pdo->prepare('UPDATE sponsors SET nom=?,logo_url=?,site_web=? WHERE id=?')
            ->execute([$nom, $logo, $site, $id]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($_POST['action'] === 'supprimer') {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }
        $id = (int)($_POST['id'] ?? 0);

        // On supprime aussi le logo du disque pour ne pas laisser de fichier orphelin.
        $ancien = $pdo->prepare('SELECT logo_url FROM sponsors WHERE id = ?');
        $ancien->execute([$id]);
        $ancienLogo = $ancien->fetchColumn();
        if ($ancienLogo) {
            supprimerLogoSponsor((string) $ancienLogo);
        }

        $pdo->prepare('DELETE FROM sponsors WHERE id=?')->execute([$id]);
        echo json_encode(['ok' => true]);
        exit;
    }

    echo json_encode(['ok' => false]); exit;
}

/**
 * Supprime du disque les logos uploadés (via upload_logo) qui ne sont
 * jamais devenus le logo réel d'aucun sponsor — ajout/modification
 * annulée, ou page quittée sans cliquer sur "Sauvegarder". Appelée à
 * chaque chargement de la page ; sans effet si rien à nettoyer.
 */
function nettoyerUploadsAbandonnesSponsors(PDO $pdo): void
{
    if (empty($_SESSION['sponsors_uploads_temp'])) {
        return;
    }
    $logosUtilises = array_column(
        $pdo->query('SELECT logo_url FROM sponsors WHERE logo_url IS NOT NULL AND logo_url <> ""')->fetchAll(),
        'logo_url'
    );
    foreach ($_SESSION['sponsors_uploads_temp'] as $chemin) {
        if (!in_array($chemin, $logosUtilises, true)) {
            supprimerLogoSponsor($chemin);
        }
    }
    $_SESSION['sponsors_uploads_temp'] = [];
}
nettoyerUploadsAbandonnesSponsors($pdo);

$sponsors = $pdo->query('SELECT * FROM sponsors WHERE actif = 1 ORDER BY ordre_affichage ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sponsors — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_sponsors.css">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include 'includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-topbar">
      <h1>Gestion des Sponsors</h1>
    </header>

    <div class="admin-content sponsors-layout">

      <!-- Liste -->
      <div class="sponsors-liste-col">
        <div class="sponsors-liste-header">
          <h2>Sponsors & Partenaires</h2>
          <span class="sponsors-count"><?= count($sponsors) ?></span>
        </div>

        <div class="sponsors-liste" id="sponsors-liste">
          <?php foreach ($sponsors as $s) : ?>
          <div class="sponsor-item"
               data-id="<?= $s['id'] ?>"
               data-nom="<?= e($s['nom']) ?>"
               data-logo="<?= e($s['logo_url']) ?>"
               data-site="<?= e($s['site_web']) ?>">
            <div class="sponsor-item-logo">
              <?php if ($s['logo_url']) : ?>
              <img src="<?= SITE_URL ?>/<?= e($s['logo_url']) ?>" alt="<?= e($s['nom']) ?>" loading="lazy">
              <?php else : ?>
              <span class="sponsor-item-logo-vide">?</span>
              <?php endif; ?>
            </div>
            <div class="sponsor-item-info">
              <strong><?= e($s['nom']) ?></strong>
            </div>
            <div class="sponsor-item-actions">
              <button class="sp-btn-modifier"  title="Modifier" type="button">&#9998;</button>
              <button class="sp-btn-supprimer" title="Supprimer" type="button">&#10005;</button>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if (empty($sponsors)) : ?>
          <p class="sponsors-vide">Aucun sponsor pour le moment.</p>
          <?php endif; ?>
        </div>

        <button class="btn-ajouter-sponsor" id="btn-ajouter-sponsor" type="button">+ Ajouter un sponsor</button>
      </div>

      <!-- Formulaire -->
      <div class="sponsors-form-col" id="sponsors-form-col">
        <div class="sponsors-form" id="sponsors-form">
          <h2 id="form-titre">Modifier le sponsor</h2>
          <input type="hidden" id="form-id">

          <div class="form-groupe">
            <label for="form-nom">Nom *</label>
            <input type="text" id="form-nom" placeholder="Ex: Ping Passion">
          </div>

          <div class="form-groupe">
            <label>Logo</label>

            <div class="logo-upload-zone" id="logo-upload-zone" tabindex="0" role="button" aria-label="Choisir un logo">
              <img id="logo-upload-img" class="logo-upload-img" src="" alt="" hidden>
              <div class="logo-upload-placeholder" id="logo-upload-placeholder">
                <span>+</span>
                <p>Cliquez ou déposez une image ici</p>
                <small>JPG, PNG, SVG, WEBP — 2 Mo max</small>
              </div>
              <input type="file" id="logo-file-input" accept=".jpg,.jpeg,.png,.svg,.webp,.avif" hidden>
            </div>
            <input type="hidden" id="form-logo" value="">
            <div class="logo-upload-statut" id="logo-upload-statut" hidden></div>
          </div>

          <div class="form-groupe">
            <label for="form-site">Site web</label>
            <input type="url" id="form-site" placeholder="https://www.exemple.fr">
          </div>

          <div class="form-erreur" id="form-erreur" hidden></div>

          <div class="sponsors-form-actions">
            <button class="sp-btn-annuler" id="sp-annuler" type="button">Annuler</button>
            <button class="sp-btn-sauver"  id="sp-sauver" type="button">Sauvegarder</button>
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
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/sponsors.js"></script>
</body>
</html>