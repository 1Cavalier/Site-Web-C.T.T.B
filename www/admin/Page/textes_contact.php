<?php
// admin/Page/textes_contact.php
require_once '../includes/auth.php';   // vérifie session admin, démarre la session
require_once '../../config.php';
require_once '../../includes/helpers.php';
require_once '../includes/textes.php'; // sauverTexte()

$pdo = getDB();
$admin_page_active = 'textes';

// ================================================================
// Clés autorisées (whitelist utilisée en lecture ET en écriture)
// ================================================================
function clesContact(): array
{
    return [
        'contact_titre',
        'contact_adresse_lignes',
        'contact_bureau_lignes',
        'contact_secretaire_lignes',
        'contact_reseaux',
        'contact_carte_embed_url',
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
        $_SESSION['contact_brouillon'] = ['textes' => $textes];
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

        $clesAutorisees = clesContact();
        // Clés dont le contenu est du JSON (liste), le reste est du texte simple
        $formatsJson = [
            'contact_adresse_lignes'    => 'liste_json',
            'contact_bureau_lignes'     => 'liste_json',
            'contact_secretaire_lignes' => 'liste_json',
            'contact_reseaux'           => 'liste_json',
        ];
        $erreurs = [];
        foreach ($textes as $cle => $valeur) {
            if (!in_array($cle, $clesAutorisees, true)) continue;
            try {
                sauverTexte($pdo, 'contact', $cle, $valeur, null, $formatsJson[$cle] ?? 'texte');
            } catch (Exception $e) {
                $erreurs[] = $cle;
            }
        }

        // Vider le brouillon une fois enregistré
        unset($_SESSION['contact_brouillon']);

        if ($erreurs) {
            echo json_encode(['ok' => false, 'msg' => 'Erreur sur : ' . implode(', ', $erreurs)]);
        } else {
            echo json_encode(['ok' => true, 'msg' => 'Page Contact enregistrée avec succès.']);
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
$v_titre              = getTexte($pdo, 'contact_titre', '');
$v_adresse_lignes     = getTexteJson($pdo, 'contact_adresse_lignes', []);
$v_bureau_lignes      = getTexteJson($pdo, 'contact_bureau_lignes', []);
$v_secretaire_lignes  = getTexteJson($pdo, 'contact_secretaire_lignes', []);
$v_reseaux            = getTexteJson($pdo, 'contact_reseaux', []);
$v_carte_embed_url    = getTexte($pdo, 'contact_carte_embed_url', '');
$admin_login          = $_SESSION['admin_login'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_contact.css?v=1">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Contact</h1>
      <p></p>
    </header>

    <div class="cr-layout" id="contenu-contact">
      <div class="cr-edition">

      <!-- ============================================================
           ONGLETS
           ============================================================ -->
      <nav class="cr-onglets" role="tablist" aria-label="Sections de la page Contact">
        <button class="cr-onglet active" role="tab" aria-selected="true" data-cible="panneau-intro">1. Introduction</button>
        <button class="cr-onglet" role="tab" aria-selected="false" data-cible="panneau-cartes">2. Cartes</button>
        <button class="cr-onglet" role="tab" aria-selected="false" data-cible="panneau-carte">3. Carte (map)</button>
      </nav>

      <!-- ============================================================
           ONGLET 1 — INTRODUCTION
           ============================================================ -->
      <section class="cr-panneau" id="panneau-intro" role="tabpanel">
        <div class="cr-champ" data-cle="contact_titre">
          <label for="champ-titre">Titre de la page</label>
          <input type="text" id="champ-titre" value="<?= e($v_titre) ?>">
          <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
        </div>
      </section>

      <!-- ============================================================
           ONGLET 2 — CARTES (adresse / bureau / secrétaire / réseaux)
           ============================================================ -->
      <section class="cr-panneau" id="panneau-cartes" role="tabpanel" hidden>

        <h2 class="cr-sous-titre">Carte — Adresse</h2>
        <div class="cr-lignes-liste" id="lignes-adresse" data-cle="contact_adresse_lignes"><!-- rempli par JS --></div>
        <div class="cr-lignes-actions">
          <button class="admin-btn-secondaire" type="button" data-ajouter-ligne="adresse">+ Ajouter une ligne</button>
          <button class="admin-btn-primaire" type="button" data-valider-lignes="adresse">✓ Valider l'adresse</button>
        </div>

        <h2 class="cr-sous-titre">Carte — Contact (Bureau)</h2>
        <div class="cr-lignes-liste" id="lignes-bureau" data-cle="contact_bureau_lignes"><!-- rempli par JS --></div>
        <div class="cr-lignes-actions">
          <button class="admin-btn-secondaire" type="button" data-ajouter-ligne="bureau">+ Ajouter une ligne</button>
          <button class="admin-btn-primaire" type="button" data-valider-lignes="bureau">✓ Valider le bureau</button>
        </div>

        <h2 class="cr-sous-titre">Carte — Appelez-nous (Secrétaire)</h2>
        <div class="cr-lignes-liste" id="lignes-secretaire" data-cle="contact_secretaire_lignes"><!-- rempli par JS --></div>
        <div class="cr-lignes-actions">
          <button class="admin-btn-secondaire" type="button" data-ajouter-ligne="secretaire">+ Ajouter une ligne</button>
          <button class="admin-btn-primaire" type="button" data-valider-lignes="secretaire">✓ Valider le secrétaire</button>
        </div>

        <p class="cr-aide">Astuce : <code>**texte**</code> s'affiche en gras, et toute adresse e-mail écrite dans une ligne devient automatiquement cliquable.</p>

        <h2 class="cr-sous-titre">Carte — Réseaux sociaux</h2>
        <div class="cr-reseaux-liste" id="reseaux-liste"><!-- rempli par JS --></div>
        <div class="cr-lignes-actions">
          <button class="admin-btn-secondaire" type="button" id="btn-ajouter-reseau">+ Ajouter un réseau</button>
          <button class="admin-btn-primaire" type="button" data-groupe="reseaux">✓ Valider les réseaux</button>
        </div>

      </section>

      <!-- ============================================================
           ONGLET 3 — CARTE / MAP
           ============================================================ -->
      <section class="cr-panneau" id="panneau-carte" role="tabpanel" hidden>
        <div class="cr-champ" data-cle="contact_carte_embed_url">
          <label for="champ-carte-url">URL d'intégration Google Maps (embed)</label>
          <p class="cr-aide">Dans Google Maps : Partager → Intégrer une carte → copier le lien qui commence par <code>https://www.google.com/maps/embed?pb=...</code></p>
          <textarea id="champ-carte-url" rows="4"><?= e($v_carte_embed_url) ?></textarea>
          <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
        </div>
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
        <iframe id="apercu-contact" src="<?= SITE_URL ?>/contact.php?apercu=1&brouillon=1" title="Aperçu Contact"></iframe>
      </div>

    </div>
  </main>
</div>

<!-- ============================================================
     MODALE — Mot de passe (seule action qui écrit en base)
     ============================================================ -->
<?php include '../includes/modale_mdp.php'; ?>

<div id="toast" class="toast" role="alert"></div>

<!-- Données initiales, consommées par textes_contact.js -->
<script>
  window.RESEAUX_INIT    = <?= json_encode($v_reseaux, JSON_UNESCAPED_UNICODE) ?>;
  window.ADRESSE_INIT    = <?= json_encode($v_adresse_lignes, JSON_UNESCAPED_UNICODE) ?>;
  window.BUREAU_INIT     = <?= json_encode($v_bureau_lignes, JSON_UNESCAPED_UNICODE) ?>;
  window.SECRETAIRE_INIT = <?= json_encode($v_secretaire_lignes, JSON_UNESCAPED_UNICODE) ?>;
  window.SITE_URL        = '<?= SITE_URL ?>';
</script>

<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_contact.js?v=1" defer></script>
</body>
</html>