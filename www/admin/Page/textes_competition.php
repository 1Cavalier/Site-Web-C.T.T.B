<?php
// admin/Page/textes_competition.php
// Gère UNIQUEMENT le texte de la page publique competition.php :
// titre + intro (paragraphes), et la section "Tournois Annexes"
// (titre + paragraphes + note + cartes de ressources). La gestion
// des ÉQUIPES / CLASSEMENT / RÉSULTATS / COMMENTAIRES est un admin
// séparé : admin/competition.php — ne pas mélanger les deux, comme
// pour calendrier (textes_calendrier.php vs admin/calendrier.php).
require_once '../includes/auth.php';   // vérifie session admin, démarre la session
require_once '../../config.php';
require_once '../../includes/helpers.php';
require_once '../includes/textes.php'; // sauverTexte(), sauverTexteJson(), getTexteAdmin(), getTexteAdminJson()

$pdo = getDB();
$admin_page_active = 'textes';

// ================================================================
// Clés autorisées (whitelist utilisée en lecture ET en écriture)
// Les paragraphes numérotés (intro_pN / tournois_pN) sont en nombre
// libre : on les valide par motif plutôt qu'une liste figée.
// ================================================================
const CLES_FIXES_COMPETITION = [
    'competition_titre',
    'competition_tournois_titre',
    'competition_tournois_note',
    'competition_tournois_ressources_json',
];

function texteAutoriseCompetition(string $cle): bool
{
    return in_array($cle, CLES_FIXES_COMPETITION, true)
        || preg_match('/^competition_intro_p\d+$/', $cle)
        || preg_match('/^competition_tournois_p\d+$/', $cle);
}

/** Sauvegarde une clé (texte simple ou JSON selon son suffixe). */
function sauverTexteCompetition(PDO $pdo, string $cle, string $contenuBrut): void
{
    $format = str_ends_with($cle, '_json') ? 'liste_json' : 'texte';
    sauverTexte($pdo, 'competition', $cle, $contenuBrut, null, $format);
}

// ================================================================
// ACTIONS AJAX (POST) — cette page traite elle-même ses requêtes
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'] ?? '';

    // --- Brouillon (aperçu immédiat, rien en base) -----------------
    if ($action === 'brouillon') {
        $textes = json_decode($_POST['textes'] ?? '{}', true) ?: [];
        $_SESSION['competition_brouillon'] = ['textes' => $textes];
        echo json_encode(['ok' => true]);
        exit;
    }

    // --- Enregistrement définitif (après mot de passe) -------------
    if ($action === 'enregistrer') {
        $mdp    = $_POST['mdp'] ?? '';
        $textes = json_decode($_POST['textes'] ?? '{}', true) ?: [];
        $textesSupprimer = json_decode($_POST['textes_supprimer'] ?? '[]', true) ?: [];

        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            // Paragraphes retirés côté client (numéros supprimés) : on les
            // efface réellement, sinon l'ancien texte resterait en base et
            // ressortirait si un paragraphe du même numéro était recréé.
            foreach ($textesSupprimer as $cle) {
                if (!texteAutoriseCompetition($cle)) continue;
                if (in_array($cle, ['competition_titre', 'competition_tournois_titre'], true)) continue;
                supprimerTexte($pdo, $cle);
            }

            foreach ($textes as $cle => $valeur) {
                if (!texteAutoriseCompetition($cle)) continue;
                sauverTexteCompetition($pdo, $cle, trim((string) $valeur));
            }

            $pdo->commit();
            unset($_SESSION['competition_brouillon']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => 'Erreur lors de l\'enregistrement.']);
            exit;
        }

        echo json_encode(['ok' => true, 'msg' => 'Page Compétition (textes) enregistrée avec succès.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Action inconnue.']);
    exit;
}

// ================================================================
// Valeurs actuelles en base (affichage initial du formulaire)
// Aucune valeur par défaut codée en dur : tout vient de la BDD.
// ================================================================
$v_titre = getTexteAdmin($pdo, 'competition_titre');

$introParagraphes = [];
foreach (getTextesAdminParMotif($pdo, 'competition_intro_p%') as $r) {
    if (preg_match('/^competition_intro_p(\d+)$/', $r['cle'], $m)) {
        $introParagraphes[(int) $m[1]] = $r['contenu'];
    }
}
ksort($introParagraphes);
if (!$introParagraphes) $introParagraphes[1] = '';

$v_tournois_titre = getTexteAdmin($pdo, 'competition_tournois_titre');

$tournoisParagraphes = [];
foreach (getTextesAdminParMotif($pdo, 'competition_tournois_p%') as $r) {
    if (preg_match('/^competition_tournois_p(\d+)$/', $r['cle'], $m)) {
        $tournoisParagraphes[(int) $m[1]] = $r['contenu'];
    }
}
ksort($tournoisParagraphes);
if (!$tournoisParagraphes) $tournoisParagraphes[1] = '';

$v_tournois_note      = getTexteAdmin($pdo, 'competition_tournois_note');
$v_tournois_ressources = getTexteAdminJson($pdo, 'competition_tournois_ressources_json', []);
usort($v_tournois_ressources, fn($a, $b) => ($a['ordre'] ?? 0) <=> ($b['ordre'] ?? 0));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Compétition_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_competition.css?v=1">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Compétition — Texte de la page</h1>
      <p></p>
    </header>

    <div class="cr-layout">
      <div class="cr-edition">

      <!-- Onglets -->
      <nav class="cr-onglets" role="tablist">
        <button class="cr-onglet active" data-cible="onglet-intro" type="button">Introduction</button>
        <button class="cr-onglet" data-cible="onglet-tournois" type="button">Tournois Annexes</button>
      </nav>

      <!-- ================================================
           ONGLET 1 — INTRODUCTION
           ================================================ -->
      <section id="onglet-intro" class="cr-panneau">

        <div class="cr-champ" data-cle="competition_titre">
          <label for="champ-titre">Titre de la page</label>
          <input type="text" id="champ-titre" value="<?= e($v_titre) ?>" placeholder="Ex : Compétition">
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <label class="cr-soustitre-champ">Texte d'introduction (un ou plusieurs paragraphes)</label>
        <div id="intro-paragraphes">
        <?php foreach ($introParagraphes as $n => $texte): $cle = "competition_intro_p{$n}"; ?>
          <div class="cr-champ" data-cle="<?= $cle ?>" data-existant="1">
            <label>Paragraphe <?= $n ?></label>
            <textarea id="champ-<?= $cle ?>" rows="4"><?= e($texte) ?></textarea>
            <div class="ed-btn-row">
              <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
              <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe" type="button">Supprimer ce paragraphe</button>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
        <button class="ed-btn-add" id="btn-ajouter-paragraphe-intro" type="button">+ Ajouter un paragraphe</button>

      </section>

      <!-- ================================================
           ONGLET 2 — TOURNOIS ANNEXES
           ================================================ -->
      <section id="onglet-tournois" class="cr-panneau" hidden>

        <div class="cr-champ" data-cle="competition_tournois_titre">
          <label for="champ-tournois-titre">Titre de la section</label>
          <input type="text" id="champ-tournois-titre" value="<?= e($v_tournois_titre) ?>" placeholder="Ex : Tournois Annexes">
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
        </div>

        <label class="cr-soustitre-champ">Texte d'introduction (un ou plusieurs paragraphes)</label>
        <div id="tournois-paragraphes">
        <?php foreach ($tournoisParagraphes as $n => $texte): $cle = "competition_tournois_p{$n}"; ?>
          <div class="cr-champ" data-cle="<?= $cle ?>" data-existant="1">
            <label>Paragraphe <?= $n ?></label>
            <textarea id="champ-<?= $cle ?>" rows="3"><?= e($texte) ?></textarea>
            <div class="ed-btn-row">
              <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
              <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe" type="button">Supprimer ce paragraphe</button>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
        <button class="ed-btn-add" id="btn-ajouter-paragraphe-tournois" type="button">+ Ajouter un paragraphe</button>

        <p class="cr-aide" style="margin-top: 20px;">
          Cartes affichées sous le texte (ex : Instagram, tournois-tt.fr, PingEvo...). Ajoute, modifie ou
          supprime librement les ressources ; l'ordre d'affichage se règle avec le champ "Ordre".
        </p>
        <div id="tournois-ressources"></div>
        <div class="ed-btn-row" style="margin-top: 12px;">
          <button class="btn-outline" id="btn-ajouter-ressource" type="button">+ Ajouter une ressource</button>
        </div>
        <div class="ed-btn-row" style="margin-top: 16px;">
          <button class="admin-btn-primaire" id="btn-valider-ressources" type="button">✓ Valider les ressources</button>
        </div>

        <div class="cr-champ" data-cle="competition_tournois_note" style="margin-top: 24px;">
          <label for="champ-tournois-note">Note de contact</label>
          <p class="cr-aide">Petite ligne affichée sous les cartes, précédée d'un chevron (›). Laisser vide pour la masquer.</p>
          <textarea id="champ-tournois-note" rows="3"><?= e($v_tournois_note) ?></textarea>
          <div class="ed-btn-row">
            <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          </div>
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
        <iframe id="apercu-competition"
                src="<?= SITE_URL ?>/competition.php?apercu=1&brouillon=1"
                title="Aperçu Compétition"></iframe>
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
  window.TOURNOIS_RESSOURCES_INIT = <?= json_encode($v_tournois_ressources, JSON_UNESCAPED_UNICODE) ?>;
</script>

<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_competition.js" defer></script>
</body>
</html>