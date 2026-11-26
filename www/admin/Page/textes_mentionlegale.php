<?php
// admin/Page/textes_mentionlegale.php — Gestion des textes des Mentions légales
// Même logique que textes_accueil.php : chaque champ se valide localement
// (bouton "Valider" -> brouillon session -> aperçu rafraîchi), rien n'est
// écrit en base avant "Enregistrer toutes les modifications" + mot de passe.
require_once '../includes/auth.php';
require_once '../../includes/helpers.php'; // getTexte() / getTexteJson()
$admin_page_active = 'textes';

$pdo = getDB();

// ================================================================
// Clés autorisées (whitelist utilisée en lecture ET en écriture)
// ================================================================
function clesMentionLegale(): array
{
    return [
        'mentionlegale_objet_texte',
        'mentionlegale_asso_texte',
        'mentionlegale_editeur_intro_texte',
        'mentionlegale_editeur_nom',
        'mentionlegale_editeur_email',
        'mentionlegale_directeur_publication',
        'mentionlegale_hebergeur_intro_texte',
        'mentionlegale_hebergeur_lignes',
        'mentionlegale_siege_lignes',
        'mentionlegale_propriete_texte',
        'mentionlegale_liens_externes_texte',
        'mentionlegale_responsabilite_texte',
        'mentionlegale_cookies_texte',
        'mentionlegale_litiges_texte',
        'mentionlegale_credits_texte',
    ];
}

// ================================================================
// ACTIONS AJAX (POST)
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        switch ($_POST['action']) {

            // ---------- BROUILLON (aperçu non publié, stocké en session) ----------
            case 'brouillon': {
                $_SESSION['mentionlegale_brouillon'] = [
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

                $textes         = json_decode($_POST['textes'] ?? '{}', true) ?: [];
                $clesAutorisees = clesMentionLegale();

                $pdo->beginTransaction();
                try {
                    foreach ($textes as $cle => $contenu) {
                        if (!in_array($cle, $clesAutorisees, true)) continue;
                        sauverTexte($pdo, 'mentionlegale', $cle, trim((string) $contenu));
                    }
                    $pdo->commit();
                    unset($_SESSION['mentionlegale_brouillon']);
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

// ================================================================
// AFFICHAGE (GET) — valeurs actuelles pour pré-remplir le formulaire
// ================================================================
$v_objet_texte           = getTexte($pdo, 'mentionlegale_objet_texte', '');
$v_asso_texte            = getTexte($pdo, 'mentionlegale_asso_texte', '');
$v_editeur_intro_texte   = getTexte($pdo, 'mentionlegale_editeur_intro_texte', '');
$v_editeur_nom           = getTexte($pdo, 'mentionlegale_editeur_nom', '');
$v_editeur_email         = getTexte($pdo, 'mentionlegale_editeur_email', '');
$v_directeur_publication = getTexte($pdo, 'mentionlegale_directeur_publication', '');
$v_hebergeur_intro_texte = getTexte($pdo, 'mentionlegale_hebergeur_intro_texte', '');
$v_hebergeur_lignes      = getTexteJson($pdo, 'mentionlegale_hebergeur_lignes', []);
$v_siege_lignes          = getTexteJson($pdo, 'mentionlegale_siege_lignes', []);
$v_propriete_texte       = getTexte($pdo, 'mentionlegale_propriete_texte', '');
$v_liens_externes_texte  = getTexte($pdo, 'mentionlegale_liens_externes_texte', '');
$v_responsabilite_texte  = getTexte($pdo, 'mentionlegale_responsabilite_texte', '');
$v_cookies_texte         = getTexte($pdo, 'mentionlegale_cookies_texte', '');
$v_litiges_texte         = getTexte($pdo, 'mentionlegale_litiges_texte', '');
$v_credits_texte         = getTexte($pdo, 'mentionlegale_credits_texte', '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mentions légales_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_mentionlegale.css?v=1">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Mentions légales</h1>
      <p></p>
    </header>

    <div class="cr-layout">
    <div class="cr-edition">

    <!-- Onglets -->
    <nav class="cr-onglets" role="tablist">
      <button class="cr-onglet active" data-cible="onglet-identite" type="button">Identité</button>
      <button class="cr-onglet" data-cible="onglet-adresses" type="button">Hébergeur &amp; Siège</button>
      <button class="cr-onglet" data-cible="onglet-propriete" type="button">Propriété &amp; Responsabilité</button>
      <button class="cr-onglet" data-cible="onglet-divers" type="button">Cookies &amp; Litiges</button>
    </nav>

    <!-- ============================================================
         ONGLET IDENTITÉ (objet, club, éditeur, directeur publication)
         ============================================================ -->
    <section id="onglet-identite" class="cr-panneau">

      <div class="cr-champ" data-cle="mentionlegale_objet_texte" data-existant="1">
        <label for="champ-objet">Art. 1 — Objet des mentions légales</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-objet" rows="4"><?= e($v_objet_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_objet_texte" data-source="champ-objet" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_asso_texte" data-existant="1">
        <label for="champ-asso">Art. 2 — Le club</label>
        <textarea id="champ-asso" rows="3"><?= e($v_asso_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_asso_texte" data-source="champ-asso" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_editeur_intro_texte" data-existant="1">
        <label for="champ-editeur-intro">Art. 3 — Introduction Éditeur</label>
        <textarea id="champ-editeur-intro" rows="2"><?= e($v_editeur_intro_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_editeur_intro_texte" data-source="champ-editeur-intro" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_editeur_nom" data-existant="1">
        <label for="champ-editeur-nom">Nom du responsable de la gestion du site</label>
        <input type="text" id="champ-editeur-nom" value="<?= e($v_editeur_nom) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_editeur_nom" data-source="champ-editeur-nom" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_editeur_email" data-existant="1">
        <label for="champ-editeur-email">E-mail du responsable</label>
        <input type="email" id="champ-editeur-email" value="<?= e($v_editeur_email) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_editeur_email" data-source="champ-editeur-email" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_directeur_publication" data-existant="1">
        <label for="champ-directeur">Directeur de la publication</label>
        <p class="cr-aide">Obligatoire légalement (loi n°2004-575). En général, le Président du club.</p>
        <input type="text" id="champ-directeur" value="<?= e($v_directeur_publication) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_directeur_publication" data-source="champ-directeur" type="button">✓ Valider</button></div>
      </div>

    </section>

    <!-- ============================================================
         ONGLET HÉBERGEUR & SIÈGE SOCIAL
         ============================================================ -->
    <section id="onglet-adresses" class="cr-panneau" hidden>

      <div class="cr-champ" data-cle="mentionlegale_hebergeur_intro_texte" data-existant="1">
        <label for="champ-hebergeur-intro">Art. 4 — Introduction Hébergement</label>
        <textarea id="champ-hebergeur-intro" rows="2"><?= e($v_hebergeur_intro_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_hebergeur_intro_texte" data-source="champ-hebergeur-intro" type="button">✓ Valider</button></div>
      </div>

      <label class="cr-soustitre-champ">Coordonnées de l'hébergeur</label>
      <p class="cr-aide">Une ligne libre par champ. <code>**texte**</code> passe en gras, les e-mails deviennent cliquables automatiquement.</p>
      <div class="cr-editeur-lignes" id="lignes-hebergeur"></div>
      <div class="ed-btn-row">
        <button class="admin-btn-secondaire" data-action="ajouter-ligne" data-groupe="lignes-hebergeur" type="button">+ Ajouter une ligne</button>
        <button class="admin-btn-primaire" data-action="valider-lignes" data-cle="mentionlegale_hebergeur_lignes" data-groupe="lignes-hebergeur" type="button">✓ Valider</button>
      </div>

      <label class="cr-soustitre-champ">Coordonnées du siège social</label>
      <p class="cr-aide">Une ligne libre par champ. <code>**texte**</code> passe en gras, les e-mails deviennent cliquables automatiquement.</p>
      <div class="cr-editeur-lignes" id="lignes-siege"></div>
      <div class="ed-btn-row">
        <button class="admin-btn-secondaire" data-action="ajouter-ligne" data-groupe="lignes-siege" type="button">+ Ajouter une ligne</button>
        <button class="admin-btn-primaire" data-action="valider-lignes" data-cle="mentionlegale_siege_lignes" data-groupe="lignes-siege" type="button">✓ Valider</button>
      </div>

    </section>

    <!-- ============================================================
         ONGLET PROPRIÉTÉ INTELLECTUELLE & RESPONSABILITÉ
         ============================================================ -->
    <section id="onglet-propriete" class="cr-panneau" hidden>

      <div class="cr-champ" data-cle="mentionlegale_propriete_texte" data-existant="1">
        <label for="champ-propriete">Art. 6 — Propriété intellectuelle</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-propriete" rows="5"><?= e($v_propriete_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_propriete_texte" data-source="champ-propriete" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_liens_externes_texte" data-existant="1">
        <label for="champ-liens">Art. 7 — Liens hypertextes</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-liens" rows="5"><?= e($v_liens_externes_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_liens_externes_texte" data-source="champ-liens" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_responsabilite_texte" data-existant="1">
        <label for="champ-respo">Art. 8 — Limitation de responsabilité</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-respo" rows="5"><?= e($v_responsabilite_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_responsabilite_texte" data-source="champ-respo" type="button">✓ Valider</button></div>
      </div>

    </section>

    <!-- ============================================================
         ONGLET COOKIES & LITIGES
         ============================================================ -->
    <section id="onglet-divers" class="cr-panneau" hidden>

      <div class="cr-champ" data-cle="mentionlegale_cookies_texte" data-existant="1">
        <label for="champ-cookies">Art. 9 — Données personnelles &amp; cookies</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide. Le lien vers la politique de confidentialité est ajouté automatiquement après ce texte.</p>
        <textarea id="champ-cookies" rows="5"><?= e($v_cookies_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_cookies_texte" data-source="champ-cookies" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_litiges_texte" data-existant="1">
        <label for="champ-litiges">Art. 10 — Médiation &amp; droit applicable</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-litiges" rows="5"><?= e($v_litiges_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_litiges_texte" data-source="champ-litiges" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="mentionlegale_credits_texte" data-existant="1">
        <label for="champ-credits">Art. 11 — Crédits</label>
        <textarea id="champ-credits" rows="2"><?= e($v_credits_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="mentionlegale_credits_texte" data-source="champ-credits" type="button">✓ Valider</button></div>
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
      <iframe id="apercu-mentionlegale" src="<?= SITE_URL ?>/mention-legale.php?apercu=1&brouillon=1" title="Aperçu Mentions légales"></iframe>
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
  window.SITE_URL = "<?= SITE_URL ?>";
  window.LIGNES_INIT = {
    'mentionlegale_hebergeur_lignes': <?= json_encode($v_hebergeur_lignes) ?>,
    'mentionlegale_siege_lignes': <?= json_encode($v_siege_lignes) ?>
  };
</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_mentionlegale.js?v=2" defer></script>
</body>
</html>