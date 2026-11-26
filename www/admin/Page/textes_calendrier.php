<?php
// admin/Page/textes_calendrier.php
// Gère UNIQUEMENT le titre, le texte d'introduction et la note de
// renvoi vers Créneaux de calendrier.php. La gestion des ÉVÉNEMENTS
// (titre, date, lieu, catégorie...) est un admin séparé :
// admin/calendrier.php (déjà présent dans la sidebar) — ne pas mélanger
// les deux, comme pour galerie (textes_galerie.php vs admin/galerie.php).
require_once '../includes/auth.php';   // vérifie session admin, démarre la session
require_once '../../config.php';
require_once '../../includes/helpers.php';
require_once '../includes/textes.php'; // sauverTexte()

$pdo = getDB();
$admin_page_active = 'textes';

// ================================================================
// Clés autorisées (whitelist utilisée en lecture ET en écriture)
// ================================================================
function clesCalendrier(): array
{
    return [
        'calendrier_titre',
        'calendrier_intro_texte',
        'calendrier_note_creneaux',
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
        $_SESSION['calendrier_brouillon'] = ['textes' => $textes];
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

        $clesAutorisees = clesCalendrier();
        $erreurs = [];
        foreach ($textes as $cle => $valeur) {
            if (!in_array($cle, $clesAutorisees, true)) continue;
            try {
                sauverTexte($pdo, 'calendrier', $cle, $valeur);
            } catch (Exception $e) {
                $erreurs[] = $cle;
            }
        }

        // Vider le brouillon une fois enregistré
        unset($_SESSION['calendrier_brouillon']);

        if ($erreurs) {
            echo json_encode(['ok' => false, 'msg' => 'Erreur sur : ' . implode(', ', $erreurs)]);
        } else {
            echo json_encode(['ok' => true, 'msg' => 'Page Calendrier enregistrée avec succès.']);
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
$v_titre       = getTexte($pdo, 'calendrier_titre', '');
$v_intro_texte = getTexte($pdo, 'calendrier_intro_texte', '');
$v_note        = getTexte($pdo, 'calendrier_note_creneaux', '');
$admin_login   = $_SESSION['admin_login'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Calendrier_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_calendrier_textes.css?v=1">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Calendrier — Texte de la page</h1>
      <p></p>
    </header>

    <div class="cr-layout" id="contenu-calendrier">
      <div class="cr-edition">

      <section class="cr-panneau" id="panneau-intro">

        <div class="cr-champ" data-cle="calendrier_titre">
          <label for="champ-titre">Titre de la page</label>
          <input type="text" id="champ-titre" value="<?= e($v_titre) ?>" placeholder="Ex : Calendrier">
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <div class="cr-champ" data-cle="calendrier_intro_texte">
          <label for="champ-intro-texte">Texte d'introduction</label>
          <p class="cr-aide">Ce texte s'affiche sous le titre, en un seul paragraphe (pas de mise en forme, pas de retour à la ligne).</p>
          <textarea id="champ-intro-texte" rows="5" placeholder="Ex : Retrouvez ici toutes les dates importantes de la saison : compétitions, stages, tournois et vie du club."><?= e($v_intro_texte) ?></textarea>
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <div class="cr-champ" data-cle="calendrier_note_creneaux">
          <label for="champ-note">Note (renvoi vers Créneaux)</label>
          <p class="cr-aide">Petite ligne affichée sous l'intro, précédée d'un chevron (›). Laisser vide pour la masquer.</p>
          <textarea id="champ-note" rows="3" placeholder="Ex : À noter : pour connaître les horaires d'entraînement et les fermetures exceptionnelles de la salle, merci de consulter l'onglet Créneaux."><?= e($v_note) ?></textarea>
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <p class="cr-aide">La gestion des événements (ajout, date, lieu, catégorie) se fait depuis <a href="<?= SITE_URL ?>/admin/calendrier.php">Calendrier</a>, dans le menu de gauche — pas ici.</p>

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
        <iframe id="apercu-calendrier"
                src="<?= SITE_URL ?>/calendrier.php?apercu=1&brouillon=1"
                title="Aperçu Calendrier"></iframe>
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
<script src="<?= SITE_URL ?>/admin/JS/textes_calendrier.js" defer></script>
</body>
</html>
