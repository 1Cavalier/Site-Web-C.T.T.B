<?php
// admin/Page/textes_galerie.php
// Gère UNIQUEMENT le titre + le texte d'introduction de galerie.php.
// La gestion des photos (titre, description, catégorie, saison, image)
// est un admin séparé : admin/galerie.php (déjà présent dans la sidebar,
// branché plus tard avec la table `galerie`).
require_once '../includes/auth.php';   // vérifie session admin, démarre la session
require_once '../../config.php';
require_once '../../includes/helpers.php';
require_once '../includes/textes.php'; // sauverTexte()

$pdo = getDB();
$admin_page_active = 'textes';

// ================================================================
// Clés autorisées (whitelist utilisée en lecture ET en écriture)
// ================================================================
function clesGalerie(): array
{
    return [
        'galerie_titre',
        'galerie_intro_texte',
    ];
}

// ================================================================
// ACTIONS AJAX (POST)
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    // --- Brouillon (aperçu immédiat, rien en base) ---------------
    if ($action === 'brouillon') {
        $textes = json_decode($_POST['textes'] ?? '{}', true) ?: [];
        $_SESSION['galerie_brouillon'] = ['textes' => $textes];
        echo json_encode(['ok' => true]);
        exit;
    }

    // --- Enregistrement définitif (après mot de passe) -----------
    if ($action === 'enregistrer') {
        $mdp    = $_POST['mdp'] ?? '';
        $textes = json_decode($_POST['textes'] ?? '{}', true) ?: [];

        if (!password_verify($mdp, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }

        $clesAutorisees = clesGalerie();
        $erreurs = [];
        foreach ($textes as $cle => $valeur) {
            if (!in_array($cle, $clesAutorisees, true)) continue;
            try {
                sauverTexte($pdo, 'galerie', $cle, $valeur);
            } catch (Exception $e) {
                $erreurs[] = $cle;
            }
        }

        // Vider le brouillon une fois enregistré
        unset($_SESSION['galerie_brouillon']);

        if ($erreurs) {
            echo json_encode(['ok' => false, 'msg' => 'Erreur sur : ' . implode(', ', $erreurs)]);
        } else {
            echo json_encode(['ok' => true, 'msg' => 'Page Galerie enregistrée avec succès.']);
        }
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Action inconnue.']);
    exit;
}

// ================================================================
// Valeurs actuelles en base (affichage initial du formulaire)
// ================================================================
$v_titre       = getTexte($pdo, 'galerie_titre', '');
$v_intro_texte = getTexte($pdo, 'galerie_intro_texte', '');
$admin_login   = $_SESSION['admin_login'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Galerie_Texte — Admin CTT Brunoy</title>

  <!-- Favicons -->
  <link rel="icon" href="../../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="../../metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="../../metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="../../metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Open+Sans:wght@400&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_commun.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_galerie_textes.css?v=1">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Galerie Photo — Texte de la page</h1>
      <p></p>
    </header>

    <div class="cr-layout" id="contenu-galerie">
      <div class="cr-edition">

      <section class="cr-panneau" id="panneau-intro">

        <div class="cr-champ" data-cle="galerie_titre">
          <label for="champ-titre">Titre de la page</label>
          <input type="text" id="champ-titre" value="<?= e($v_titre) ?>" placeholder="Ex : Galerie Photo">
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <div class="cr-champ" data-cle="galerie_intro_texte">
          <label for="champ-intro-texte">Texte d'introduction</label>
          <p class="cr-aide">Ce texte s'affiche sous le titre, en un seul paragraphe (pas de mise en forme, pas de retour à la ligne).</p>
          <textarea id="champ-intro-texte" rows="5" placeholder="Ex : Retrouvez ici les photos de nos tournois, stages et moments de vie du club, saison après saison."><?= e($v_intro_texte) ?></textarea>
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <p class="cr-aide">La gestion des photos (ajout, titre, description, catégorie, saison) se fait depuis <a href="<?= SITE_URL ?>/admin/galerie.php">Galerie</a>, dans le menu de gauche — pas ici.</p>

      </section>

      <!-- Barre de sauvegarde groupée (collante en bas de la colonne édition) -->
      <div class="cr-barre-enregistrer">
        <button id="btn-refresh-apercu" class="admin-btn-secondaire" type="button">⟳ Rafraîchir l'aperçu</button>
        <button id="btn-enregistrer-tout" class="admin-btn-primaire" type="button">Enregistrer toutes les modifications</button>
      </div>

      </div>

      <!-- ============================================================
           APERÇU EN DIRECT (colonne collante)
           ============================================================ -->
      <div class="cr-apercu">
        <p class="cr-apercu-titre">Aperçu en direct</p>
        <iframe id="apercu-galerie"
                src="<?= SITE_URL ?>/galerie.php?apercu=1&brouillon=1"
                title="Aperçu Galerie"></iframe>
      </div>

    </div>
  </main>
</div>

<!-- ============================================================
     MODALE — Mot de passe (seule action qui écrit en base)
     ============================================================ -->
<?php include '../includes/modale_mdp.php'; ?>

<div id="toast" class="toast" role="alert"></div>

<script>
  window.SITE_URL = '<?= SITE_URL ?>';
</script>

<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_galerie.js?v=1" defer></script>
</body>
</html>