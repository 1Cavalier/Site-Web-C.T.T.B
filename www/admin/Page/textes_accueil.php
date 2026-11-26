<?php
// admin/Page/textes_accueil.php — Gestion des textes de la page d'accueil
// Même logique que textes_creneaux.php : toutes les modifications (titres,
// cartes de présentation, paragraphes d'histoire) sont d'abord validées
// localement (côté navigateur), puis envoyées en une seule fois, après
// confirmation par mot de passe, via l'action "appliquer". Rien n'est
// écrit en base avant cette confirmation.
require_once '../includes/auth.php';
$admin_page_active = 'textes';

$pdo = getDB();

const TEXTES_FIXES_ACCUEIL = ['accueil_programme_titre', 'accueil_programme_sous', 'accueil_histoire_titre'];

/** Vérifie qu'une clé de texte est autorisée pour la page accueil */
function texteAutoriseAccueil(string $cle): bool
{
    return in_array($cle, TEXTES_FIXES_ACCUEIL, true)
        || preg_match('/^accueil_carte[a-zA-Z0-9]+_(titre|corps)$/', $cle)
        || preg_match('/^accueil_histoire_p\d+$/', $cle);
}

// getTexteAdmin() est fournie globalement par admin/includes/textes.php

function sauverTexteAccueil(PDO $pdo, string $cle, string $contenu): void
{
    sauverTexte($pdo, 'accueil', $cle, $contenu);
}

// ====================================================================
//  TRAITEMENT DES ACTIONS AJAX (avant tout affichage HTML)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        switch ($_POST['action']) {

            // ---------- BROUILLON (aperçu non publié, stocké en session) ----------
            case 'brouillon': {
                $_SESSION['accueil_brouillon'] = [
                    'textes' => json_decode($_POST['textes'] ?? '{}', true) ?: [],
                ];
                echo json_encode(['ok' => true]);
                break;
            }

            // ---------- APPLICATION GROUPÉE (seule action qui écrit en base) ----------
            case 'appliquer': {
                $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
                // Mot de passe COMMUN de validation (différent du mot de passe
                // personnel de connexion de chaque admin). Défini une seule fois
                // dans config.php, voir MDP_PUBLICATION_HASH.
                if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
                    echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
                    exit;
                }

                $textes          = json_decode($_POST['textes'] ?? '{}', true) ?: [];
                $textesSupprimer = json_decode($_POST['textes_supprimer'] ?? '[]', true) ?: [];

                $pdo->beginTransaction();
                try {
                    foreach ($textesSupprimer as $cle) {
                        if (!texteAutoriseAccueil($cle) || in_array($cle, TEXTES_FIXES_ACCUEIL, true)) continue;
                        $pdo->prepare('DELETE FROM textes WHERE cle = ?')->execute([$cle]);
                    }

                    foreach ($textes as $cle => $contenu) {
                        if (!texteAutoriseAccueil($cle)) continue;
                        sauverTexteAccueil($pdo, $cle, trim((string) $contenu));
                    }

                    $pdo->commit();
                    unset($_SESSION['accueil_brouillon']);
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    throw $e;
                }

                echo json_encode(['ok' => true]);
                break;
            }

            default:
                throw new Exception('Action inconnue.');
        }
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'erreur' => $e->getMessage()]);
    }
    exit;
}

// ====================================================================
//  DONNÉES POUR L'AFFICHAGE INITIAL (lecture directe en base, jamais de brouillon ici)
// ====================================================================
$rows = $pdo->query("SELECT cle, contenu FROM textes WHERE cle LIKE 'accueil_%' ORDER BY cle")->fetchAll();
$t = [];
foreach ($rows as $r) $t[$r['cle']] = $r['contenu'];

$texte_programme_titre = $t['accueil_programme_titre'] ?? '';
$texte_programme_sous  = $t['accueil_programme_sous']  ?? '';
$texte_histoire_titre  = $t['accueil_histoire_titre']  ?? '';

// Cartes de présentation : emplacement fixe à 3 cartes (carte1, carte2,
// carte3 — comme sur la page publique). Toujours affichées, même vides,
// pour que l'admin puisse les remplir la toute première fois.
$cartes = ['carte1' => [], 'carte2' => [], 'carte3' => []];
foreach ($t as $cle => $contenu) {
    if (preg_match('/^accueil_(carte[a-zA-Z0-9]+)_(titre|corps)$/', $cle, $m)) {
        $cartes[$m[1]][$m[2]] = $contenu;
    }
}
ksort($cartes);

// Paragraphes d'histoire : accueil_histoire_p1, p2, ...
$paragraphesHistoire = [];
foreach ($t as $cle => $contenu) {
    if (preg_match('/^accueil_histoire_p(\d+)$/', $cle, $m)) {
        $paragraphesHistoire[(int) $m[1]] = $contenu;
    }
}
ksort($paragraphesHistoire);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Accueil_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_accueil.css?v=3">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Page Accueil</h1>
      <p></p>
    </header>

    <div class="cr-layout">
    <div class="cr-edition">

    <!-- Onglets -->
    <nav class="cr-onglets" role="tablist">
      <button class="cr-onglet active" data-cible="onglet-presentation" type="button">Présentation</button>
      <button class="cr-onglet" data-cible="onglet-histoire" type="button">Histoire</button>
    </nav>

    <!-- ============================================================
         ONGLET PRÉSENTATION
         ============================================================ -->
    <section id="onglet-presentation" class="cr-panneau">

      <div class="cr-champ" data-cle="accueil_programme_titre" data-existant="1">
        <label for="champ-programme-titre">Titre de section</label>
        <input type="text" id="champ-programme-titre" value="<?= e($texte_programme_titre) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="accueil_programme_titre" data-source="champ-programme-titre" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="accueil_programme_sous" data-existant="1">
        <label for="champ-programme-sous">Sous-titre</label>
        <input type="text" id="champ-programme-sous" value="<?= e($texte_programme_sous) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="accueil_programme_sous" data-source="champ-programme-sous" type="button">✓ Valider</button></div>
      </div>

      <label class="cr-soustitre-champ">Cartes de présentation</label>
      <p class="cr-aide">Rien n'est enregistré tant que tu n'as pas cliqué sur « Enregistrer toutes les modifications » en bas de page.</p>

      <p class="cr-aide">Le nombre de cartes est fixe (il correspond à la mise en page de la section sur le site public) : seul leur titre et leur texte sont modifiables ici.</p>

      <div id="cartes-container" class="cr-grid-3">
      <?php foreach ($cartes as $cid => $c): ?>
      <div class="cr-carte-groupe" data-carte-id="<?= e($cid) ?>" data-existant="1">
        <div class="cr-carte-groupe-entete">
          <span class="cr-carte-groupe-label">Carte — <?= e($cid) ?></span>
        </div>
        <div class="cr-champ" data-cle="accueil_<?= e($cid) ?>_titre">
          <label>Titre</label>
          <input type="text" id="champ-<?= e($cid) ?>-titre" value="<?= e($c['titre'] ?? '') ?>">
          <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="accueil_<?= e($cid) ?>_titre" data-source="champ-<?= e($cid) ?>-titre" type="button">✓ Valider</button></div>
        </div>
        <div class="cr-champ" data-cle="accueil_<?= e($cid) ?>_corps">
          <label>Texte</label>
          <textarea id="champ-<?= e($cid) ?>-corps" rows="3"><?= e($c['corps'] ?? '') ?></textarea>
          <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="accueil_<?= e($cid) ?>_corps" data-source="champ-<?= e($cid) ?>-corps" type="button">✓ Valider</button></div>
        </div>
      </div>
      <?php endforeach; ?>
      </div>

    </section>

    <!-- ============================================================
         ONGLET HISTOIRE
         ============================================================ -->
    <section id="onglet-histoire" class="cr-panneau" hidden>

      <div class="cr-champ" data-cle="accueil_histoire_titre" data-existant="1">
        <label for="champ-histoire-titre">Titre de section</label>
        <input type="text" id="champ-histoire-titre" value="<?= e($texte_histoire_titre) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="accueil_histoire_titre" data-source="champ-histoire-titre" type="button">✓ Valider</button></div>
      </div>

      <label class="cr-soustitre-champ">Texte d'histoire (un ou plusieurs paragraphes)</label>
      <p class="cr-aide">Rien n'est enregistré tant que tu n'as pas cliqué sur « Enregistrer toutes les modifications » en bas de page.</p>

      <div id="histoire-paragraphes" class="cr-grid-3">
      <?php foreach ($paragraphesHistoire as $n => $texte): $cle = "accueil_histoire_p{$n}"; ?>
      <div class="cr-champ" data-cle="<?= e($cle) ?>" data-existant="1">
        <label>Paragraphe <?= $n ?></label>
        <textarea id="champ-<?= e($cle) ?>" rows="4"><?= e($texte) ?></textarea>
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte" data-cle="<?= e($cle) ?>" data-source="champ-<?= e($cle) ?>" type="button">✓ Valider</button>
          <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe" type="button">Supprimer ce paragraphe</button>
        </div>
      </div>
      <?php endforeach; ?>
      <button class="cr-grid-add-carte" id="btn-ajouter-paragraphe" type="button">+ Ajouter<br>un paragraphe</button>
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
      <p class="cr-apercu-titre">Aperçu en direct (sans la navigation)</p>
      <iframe id="apercu-accueil" src="<?= SITE_URL ?>/index.php?apercu=1&brouillon=1" title="Aperçu accueil"></iframe>
    </div>

    </div>

  </main>
</div>

<!-- ============================================================
     MODALE — Confirmation de suppression (locale)
     ============================================================ -->
<div class="admin-modale-overlay" id="modale-confirmation" hidden>
  <div class="admin-modale admin-modale--petite">
    <h2>Confirmer la suppression</h2>
    <p id="confirmation-texte">Supprimer cet élément ?</p>
    <div class="admin-modale-actions">
      <button class="admin-btn-secondaire" id="confirmation-annuler" type="button">Annuler</button>
      <button class="admin-btn-danger" id="confirmation-valider" type="button">Supprimer</button>
    </div>
  </div>
</div>

<!-- ============================================================
     MODALE — Mot de passe (seule action qui écrit en base)
     ============================================================ -->
<?php include '../includes/modale_mdp.php'; ?>

<div id="toast" class="toast" role="alert"></div>

<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_accueil.js?v=3" defer></script>
</body>
</html>