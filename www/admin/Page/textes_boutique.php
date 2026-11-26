<?php
// admin/Page/textes_boutique.php
require_once '../includes/auth.php';
$admin_page_active = 'textes';

$pdo = getDB();

// getTexteAdmin() est fournie globalement par admin/includes/textes.php

function sauverTexteBoutique(PDO $pdo, string $cle, string $contenu): void
{
    $format = str_ends_with($cle, '_json') ? 'liste_json' : 'texte';
    sauverTexte($pdo, 'boutique', $cle, $contenu, null, $format);
}

/** Toutes les clés valides pour cette page (sécurité : on ne sauve jamais autre chose) */
function texteAutoriseBoutique(string $cle): bool
{
    return strpos($cle, 'boutique_') === 0;
}

// Dossier de destination des images d'articles uploadées
$dossier_upload = dirname(__DIR__, 2) . '/metadonnee/Image/Officiels/Boutique/';
$chemin_relatif = 'metadonnee/Image/Officiels/Boutique/';
if (!is_dir($dossier_upload)) {
    mkdir($dossier_upload, 0755, true);
}

/** Supprime du disque une image de la boutique, en restant dans le site. */
function supprimerImageBoutique(string $cheminRelatif): void
{
    $cheminRelatif = trim($cheminRelatif);
    if ($cheminRelatif === '') return;
    $racine = realpath(dirname(__DIR__, 2));
    $chemin = realpath($racine . '/' . $cheminRelatif);
    if ($chemin === false) return;
    if (strpos($chemin, $racine) !== 0) return;
    if (is_file($chemin)) @unlink($chemin);
}

// ====================================================================
//  TRAITEMENT DES ACTIONS AJAX (avant tout affichage HTML)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        switch ($_POST['action']) {

            // ---------- Upload d'une image d'article ----------
            case 'upload_image': {
                if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    echo json_encode(['ok' => false, 'msg' => 'Aucun fichier reçu.']);
                    exit;
                }
                $fichier   = $_FILES['image'];
                $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
                $autorise  = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

                if (!in_array($extension, $autorise, true)) {
                    echo json_encode(['ok' => false, 'msg' => 'Format non autorisé (jpg, png, webp, avif).']);
                    exit;
                }
                if ($fichier['size'] > 2 * 1024 * 1024) {
                    echo json_encode(['ok' => false, 'msg' => 'Image trop lourde (2 Mo max).']);
                    exit;
                }

                $nomFichier = 'art_' . bin2hex(random_bytes(8)) . '.' . $extension;
                $cible      = $dossier_upload . $nomFichier;

                if (!move_uploaded_file($fichier['tmp_name'], $cible)) {
                    echo json_encode(['ok' => false, 'msg' => "Échec de l'enregistrement du fichier."]);
                    exit;
                }

                echo json_encode(['ok' => true, 'chemin' => $chemin_relatif . $nomFichier]);
                break;
            }

            // ---------- Suppression d'une image (fichier disque uniquement) ----------
            case 'supprimer_image': {
                supprimerImageBoutique($_POST['chemin'] ?? '');
                echo json_encode(['ok' => true]);
                break;
            }

            // ---------- BROUILLON (aperçu non publié, stocké en session) ----------
            case 'brouillon': {
                $_SESSION['boutique_brouillon'] = [
                    'textes' => json_decode($_POST['textes'] ?? '{}', true) ?: [],
                ];
                echo json_encode(['ok' => true]);
                break;
            }

            // ---------- APPLICATION GROUPÉE (seule action qui écrit en base) ----------
            case 'appliquer': {
                $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
                if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
                    echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
                    exit;
                }

                $textes = json_decode($_POST['textes'] ?? '{}', true) ?: [];

                $pdo->beginTransaction();
                try {
                    foreach ($textes as $cle => $contenu) {
                        if (!texteAutoriseBoutique($cle)) continue;
                        sauverTexteBoutique($pdo, $cle, trim((string) $contenu));
                    }
                    $pdo->commit();
                    unset($_SESSION['boutique_brouillon']);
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
        echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}

// ====================================================================
//  VALEURS ACTUELLES (depuis la table `textes`, jamais le brouillon ici :
//  l'admin édite toujours l'état réellement publié au chargement)
//  Plus aucun défaut codé en dur : tout vient de la BDD, alimentée une
//  fois pour toutes par la migration SQL.
// ====================================================================
$v_intro_titre = getTexteAdmin($pdo, 'boutique_intro_titre');
$v_intro_texte = getTexteAdmin($pdo, 'boutique_intro_texte');
$v_articles    = getTexteAdminJson($pdo, 'boutique_articles_json', []);

$v_paiement_lignes  = getTexteAdminJson($pdo, 'boutique_paiement_liste_json', []);
$v_paiement_intro   = getTexteAdmin($pdo, 'boutique_paiement_intro');
$v_paiement_remise  = getTexteAdmin($pdo, 'boutique_paiement_remise');
$v_paiement_retrait = getTexteAdmin($pdo, 'boutique_paiement_retrait');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Boutique_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_boutique.css">
</head>
<body class="admin-page">

<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Boutique</h1>
      <p></p>
    </header>

    <div class="cr-layout">
    <div class="cr-edition">

    <!-- Onglets -->
    <nav class="cr-onglets" role="tablist">
      <button class="cr-onglet active" data-cible="onglet-intro" type="button">Introduction</button>
      <button class="cr-onglet" data-cible="onglet-articles" type="button">Articles</button>
      <button class="cr-onglet" data-cible="onglet-paiement" type="button">Paiement &amp; retrait</button>
    </nav>

    <!-- ================================================
         ONGLET 1 — INTRODUCTION
         ================================================ -->
    <section id="onglet-intro" class="cr-panneau">

      <div class="cr-champ" data-cle="boutique_intro_titre">
        <label for="champ-intro-titre">Titre de la page</label>
        <input type="text" id="champ-intro-titre" value="<?= e($v_intro_titre) ?>">
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte" data-cle="boutique_intro_titre" data-source="champ-intro-titre" type="button">✓ Valider</button>
        </div>
      </div>

      <div class="cr-champ" data-cle="boutique_intro_texte">
        <label for="champ-intro-texte">Paragraphe d'introduction</label>
        <textarea id="champ-intro-texte" rows="5"><?= e($v_intro_texte) ?></textarea>
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte" data-cle="boutique_intro_texte" data-source="champ-intro-texte" type="button">✓ Valider</button>
        </div>
      </div>

    </section>

    <!-- ================================================
         ONGLET 2 — ARTICLES (cartes dynamiques)
         ================================================ -->
    <section id="onglet-articles" class="cr-panneau" hidden>

      <p class="cr-aide">
        Ajoute, supprime ou réorganise librement les articles. Chaque article peut avoir jusqu'à 4 images
        et autant de blocs de contenu que nécessaire (liste de tailles, tableau de caractéristiques,
        paragraphe libre), dans l'ordre que tu veux.
      </p>

      <div id="ab-articles"></div>

      <div class="ed-btn-row" style="margin-top: 12px;">
        <button class="btn-outline" id="ab-btn-ajouter-article" type="button">+ Ajouter un article</button>
      </div>

      <div class="ed-btn-row" style="margin-top: 20px;">
        <button class="admin-btn-primaire" id="ab-btn-valider-articles" type="button">✓ Valider les articles</button>
      </div>

    </section>

    <!-- ================================================
         ONGLET 3 — PAIEMENT & RETRAIT
         ================================================ -->
    <section id="onglet-paiement" class="cr-panneau" hidden>

      <div class="cr-champ" data-cle="boutique_paiement_intro">
        <label for="champ-paiement-intro">Texte d'introduction</label>
        <textarea id="champ-paiement-intro" rows="3"><?= e($v_paiement_intro) ?></textarea>
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte" data-cle="boutique_paiement_intro" data-source="champ-paiement-intro" type="button">✓ Valider</button>
        </div>
      </div>

      <div class="form-groupe">
        <label>Lignes de paiement <small>(une par article ou autre, texte libre + lien optionnel)</small></label>
        <div id="ab-paiement-lignes"></div>
        <div class="ed-btn-row">
          <button type="button" class="btn-outline btn-petit" id="ab-btn-ajouter-ligne-paiement">+ Ajouter une ligne</button>
        </div>
        <div class="ed-btn-row" style="margin-top: 10px;">
          <button class="admin-btn-primaire" id="ab-btn-valider-paiement-lignes" type="button">✓ Valider les lignes</button>
        </div>
      </div>

      <div class="cr-champ" data-cle="boutique_paiement_remise">
        <label for="champ-paiement-remise">Remise des paiements</label>
        <textarea id="champ-paiement-remise" rows="3"><?= e($v_paiement_remise) ?></textarea>
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte" data-cle="boutique_paiement_remise" data-source="champ-paiement-remise" type="button">✓ Valider</button>
        </div>
      </div>

      <div class="cr-champ" data-cle="boutique_paiement_retrait">
        <label for="champ-paiement-retrait">Retrait des articles</label>
        <textarea id="champ-paiement-retrait" rows="3"><?= e($v_paiement_retrait) ?></textarea>
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte" data-cle="boutique_paiement_retrait" data-source="champ-paiement-retrait" type="button">✓ Valider</button>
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
      <iframe id="apercu-boutique" src="<?= SITE_URL ?>/boutique.php?apercu=1&brouillon=1" title="Aperçu boutique"></iframe>
    </div>

    </div>

  </main>
</div>

<!-- MODALE MOT DE PASSE -->
<?php include '../includes/modale_mdp.php'; ?>

<div id="toast" class="toast" role="alert"></div>

<!-- Données initiales, consommées par textes_boutique.js -->
<script>
  window.ARTICLES_INIT = <?= json_encode($v_articles, JSON_UNESCAPED_UNICODE) ?>;
  window.PAIEMENT_LIGNES_INIT = <?= json_encode($v_paiement_lignes, JSON_UNESCAPED_UNICODE) ?>;
  window.SITE_URL = "<?= SITE_URL ?>";
  window.CHEMIN_SITE    = '<?= SITE_URL ?>/';
</script>

<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_boutique.js?v=1" defer></script>
</body>
</html>