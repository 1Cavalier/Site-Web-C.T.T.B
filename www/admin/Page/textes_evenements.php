<?php
// admin/Page/textes_evenements.php
// Gère UNIQUEMENT le texte de la page publique evenements.php : titre,
// texte d'introduction, texte d'intro du bloc "Nos articles". La gestion
// des ACTUALITÉS (table `annonces`) et des ARTICLES sera un admin séparé
// (admin/evenements.php et admin/articles.php) — ne pas mélanger, comme
// pour calendrier (textes_calendrier.php vs admin/calendrier.php).
require_once '../includes/auth.php';   // vérifie session admin, démarre la session
require_once '../../config.php';
require_once '../../includes/helpers.php';
require_once '../includes/textes.php'; // sauverTexte(), getTexteAdmin()

$pdo = getDB();
$admin_page_active = 'textes';

// ================================================================
// Clés autorisées (whitelist utilisée en lecture ET en écriture)
// ================================================================
function clesEvenements(): array
{
    return [
        'evenements_titre',
        'evenements_intro',
        'evenements_articles_intro',
    ];
}

// ================================================================
// ACTIONS AJAX (POST)
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'] ?? '';

    // --- Brouillon (aperçu immédiat, rien en base) -----------------
    if ($action === 'brouillon') {
        $textes = json_decode($_POST['textes'] ?? '{}', true) ?: [];
        $_SESSION['evenements_brouillon'] = ['textes' => $textes];
        echo json_encode(['ok' => true]);
        exit;
    }

    // --- Enregistrement définitif (après mot de passe) -------------
    if ($action === 'enregistrer') {
        $mdp    = $_POST['mdp'] ?? '';
        $textes = json_decode($_POST['textes'] ?? '{}', true) ?: [];

        if (!password_verify($mdp, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }

        $clesAutorisees = clesEvenements();
        $erreurs = [];
        foreach ($textes as $cle => $valeur) {
            if (!in_array($cle, $clesAutorisees, true)) continue;
            try {
                sauverTexte($pdo, 'evenements', $cle, $valeur);
            } catch (Exception $e) {
                $erreurs[] = $cle;
            }
        }

        // Vider le brouillon une fois enregistré
        unset($_SESSION['evenements_brouillon']);

        if ($erreurs) {
            echo json_encode(['ok' => false, 'msg' => 'Erreur sur : ' . implode(', ', $erreurs)]);
        } else {
            echo json_encode(['ok' => true, 'msg' => 'Page Événements enregistrée avec succès.']);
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
$v_titre          = getTexteAdmin($pdo, 'evenements_titre', '');
$v_intro          = getTexteAdmin($pdo, 'evenements_intro', '');
$v_articles_intro = getTexteAdmin($pdo, 'evenements_articles_intro', '');
$admin_login      = $_SESSION['admin_login'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Événements_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_evenements.css?v=1">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Événements — Texte de la page</h1>
      <p></p>
    </header>

    <div class="cr-layout" id="contenu-evenements">
      <div class="cr-edition">

      <section class="cr-panneau" id="panneau-intro">

        <div class="cr-champ" data-cle="evenements_titre">
          <label for="champ-titre">Titre de la page</label>
          <input type="text" id="champ-titre" value="<?= e($v_titre) ?>" placeholder="Ex : Événements">
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <div class="cr-champ" data-cle="evenements_intro">
          <label for="champ-intro">Texte d'introduction</label>
          <p class="cr-aide">Affiché sous le titre, avant le bloc "Dernières actualités".</p>
          <textarea id="champ-intro" rows="6"><?= e($v_intro) ?></textarea>
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <div class="cr-champ" data-cle="evenements_articles_intro">
          <label for="champ-articles-intro">Texte d'intro du bloc "Nos articles"</label>
          <p class="cr-aide">Affiché juste au-dessus de la grille des articles.</p>
          <textarea id="champ-articles-intro" rows="4"><?= e($v_articles_intro) ?></textarea>
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <p class="cr-aide">La gestion des actualités et des articles arrive dans une prochaine mise à jour — pas ici.</p>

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
        <iframe id="apercu-evenements"
                src="<?= SITE_URL ?>/evenements.php?apercu=1&brouillon=1"
                title="Aperçu Événements"></iframe>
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
<script src="<?= SITE_URL ?>/admin/JS/textes_evenements.js" defer></script>
</body>
</html>