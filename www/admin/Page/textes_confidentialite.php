<?php
// admin/Page/textes_confidentialite.php
require_once '../includes/auth.php';   // vérifie session admin, démarre la session
require_once '../../config.php';
require_once '../../includes/helpers.php';
require_once '../includes/textes.php'; // sauverTexte()

$pdo = getDB();
$admin_page_active = 'textes';

// ================================================================
// ACTIONS AJAX (POST)
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    // --- Brouillon (aperçu immédiat, rien en base) ---------------
    if ($action === 'brouillon') {
        $textes = json_decode($_POST['textes'] ?? '{}', true) ?: [];
        $_SESSION['confidentialite_brouillon'] = ['textes' => $textes];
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

        $clesAutorisees = [
            'confidentialite_objet_texte',
            'confidentialite_responsable_texte',
            'confidentialite_donnees_collectees_texte',
            'confidentialite_finalites_texte',
            'confidentialite_base_legale_texte',
            'confidentialite_destinataires_texte',
            'confidentialite_duree_conservation_texte',
            'confidentialite_cookies_texte',
            'confidentialite_securite_texte',
            'confidentialite_droits_texte',
            'confidentialite_droits_liste',
            'confidentialite_reclamation_texte',
            'confidentialite_modification_texte',
            'confidentialite_contact_intro_texte',
            'confidentialite_contact_email',
        ];

        // Clés dont le contenu est du JSON (liste), le reste est du texte simple
        $formatsJson = [
            'confidentialite_droits_liste' => 'liste_json',
        ];
        $erreurs = [];
        foreach ($textes as $cle => $valeur) {
            if (!in_array($cle, $clesAutorisees, true)) continue;
            try {
                sauverTexte($pdo, 'confidentialite', $cle, $valeur, null, $formatsJson[$cle] ?? 'texte');
            } catch (Exception $e) {
                $erreurs[] = $cle;
            }
        }

        // Vider le brouillon une fois enregistré
        unset($_SESSION['confidentialite_brouillon']);

        if ($erreurs) {
            echo json_encode(['ok' => false, 'msg' => 'Erreur sur : ' . implode(', ', $erreurs)]);
        } else {
            echo json_encode(['ok' => true, 'msg' => 'Politique de confidentialité enregistrée avec succès.']);
        }
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Action inconnue.']);
    exit;
}

// ================================================================
// AFFICHAGE (GET) — valeurs actuelles en base (pas de brouillon ici,
// le brouillon ne sert qu'à l'iframe d'aperçu)
// ================================================================
$v_objet              = getTexte($pdo, 'confidentialite_objet_texte');
$v_responsable         = getTexte($pdo, 'confidentialite_responsable_texte');
$v_donnees_collectees  = getTexte($pdo, 'confidentialite_donnees_collectees_texte');
$v_finalites           = getTexte($pdo, 'confidentialite_finalites_texte');
$v_base_legale         = getTexte($pdo, 'confidentialite_base_legale_texte');
$v_destinataires       = getTexte($pdo, 'confidentialite_destinataires_texte');
$v_duree_conservation  = getTexte($pdo, 'confidentialite_duree_conservation_texte');
$v_cookies             = getTexte($pdo, 'confidentialite_cookies_texte');
$v_securite            = getTexte($pdo, 'confidentialite_securite_texte');
$v_droits              = getTexte($pdo, 'confidentialite_droits_texte');
$v_droits_liste        = getTexteJson($pdo, 'confidentialite_droits_liste', []);
$v_droits_liste_texte  = implode("\n", $v_droits_liste); // 1 ligne par droit dans le textarea
$v_reclamation         = getTexte($pdo, 'confidentialite_reclamation_texte');
$v_modification        = getTexte($pdo, 'confidentialite_modification_texte');
$v_contact_intro       = getTexte($pdo, 'confidentialite_contact_intro_texte');
$v_contact_email       = getTexte($pdo, 'confidentialite_contact_email');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Politique de confidentialité_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_confidentialite.css">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Politique de confidentialité</h1>
      <p>13 articles, répartis en 2 onglets. Chaque champ se prévisualise instantanément à droite ; rien n'est enregistré en base tant que vous n'avez pas validé avec le mot de passe commun.</p>
    </header>

    <div class="cr-layout">

      <!-- ============================================================
           COLONNE ÉDITION
           ============================================================ -->
      <div class="cr-edition">

        <!-- Onglets -->
        <div class="cr-onglets" role="tablist">
          <button class="cr-onglet active" data-cible="onglet-traitement" type="button">Traitement des données</button>
          <button class="cr-onglet" data-cible="onglet-droits" type="button">Droits &amp; Contact</button>
        </div>

    <!-- ============================================================
         ONGLET 1 — TRAITEMENT DES DONNÉES (Art. 1 à 9)
         ============================================================ -->
    <section class="cr-panneau" id="onglet-traitement">

      <div class="cr-champ" data-cle="confidentialite_objet_texte">
        <label for="champ-objet">Art. 01 — Objet</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-objet" rows="4"><?= e($v_objet) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_responsable_texte">
        <label for="champ-responsable">Art. 02 — Responsable du traitement</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-responsable" rows="3"><?= e($v_responsable) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_donnees_collectees_texte">
        <label for="champ-donnees">Art. 03 — Données collectées</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-donnees" rows="4"><?= e($v_donnees_collectees) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_finalites_texte">
        <label for="champ-finalites">Art. 04 — Finalités du traitement</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-finalites" rows="4"><?= e($v_finalites) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_base_legale_texte">
        <label for="champ-base-legale">Art. 05 — Base légale</label>
        <textarea id="champ-base-legale" rows="3"><?= e($v_base_legale) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_destinataires_texte">
        <label for="champ-destinataires">Art. 06 — Destinataires des données</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-destinataires" rows="4"><?= e($v_destinataires) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_duree_conservation_texte">
        <label for="champ-duree">Art. 07 — Durée de conservation</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-duree" rows="4"><?= e($v_duree_conservation) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_cookies_texte">
        <label for="champ-cookies">Art. 08 — Cookies</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-cookies" rows="4"><?= e($v_cookies) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_securite_texte">
        <label for="champ-securite">Art. 09 — Sécurité des données</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-securite" rows="4"><?= e($v_securite) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

    </section>

    <!-- ============================================================
         ONGLET 2 — DROITS & CONTACT (Art. 10 à 13)
         ============================================================ -->
    <section class="cr-panneau" id="onglet-droits" hidden>

      <div class="cr-champ" data-cle="confidentialite_droits_texte">
        <label for="champ-droits-intro">Art. 10 — Vos droits (phrase d'introduction)</label>
        <textarea id="champ-droits-intro" rows="2"><?= e($v_droits) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_droits_liste" data-format="liste-lignes">
        <label for="champ-droits-liste">Art. 10 — Liste des droits</label>
        <p class="cr-aide">Un droit par ligne. Utilisez **texte** pour mettre le nom du droit en gras (ex : **Droit d'accès** : obtenir...).</p>
        <textarea id="champ-droits-liste" rows="6"><?= e($v_droits_liste_texte) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_reclamation_texte">
        <label for="champ-reclamation">Art. 11 — Réclamation auprès de la CNIL</label>
        <p class="cr-aide">Séparez les paragraphes par une ligne vide.</p>
        <textarea id="champ-reclamation" rows="4"><?= e($v_reclamation) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_modification_texte">
        <label for="champ-modification">Art. 12 — Modification de la politique</label>
        <textarea id="champ-modification" rows="3"><?= e($v_modification) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_contact_intro_texte">
        <label for="champ-contact-intro">Art. 13 — Contact (phrase d'introduction)</label>
        <textarea id="champ-contact-intro" rows="2"><?= e($v_contact_intro) ?></textarea>
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

      <div class="cr-champ" data-cle="confidentialite_contact_email">
        <label for="champ-contact-email">Art. 13 — E-mail de contact</label>
        <p class="cr-aide">Affiché uniquement si renseigné.</p>
        <input type="email" id="champ-contact-email" value="<?= e($v_contact_email) ?>">
        <button class="cr-btn-valider admin-btn-primaire" type="button">✓ Valider</button>
      </div>

    </section>

    <!-- ============================================================
         ENREGISTREMENT FINAL
         ============================================================ -->
    <div class="cr-barre-enregistrer">
      <button id="btn-refresh-apercu" class="admin-btn-secondaire" type="button">⟳ Rafraîchir l'aperçu</button>
      <button id="btn-enregistrer-tout" class="admin-btn-primaire" type="button">Enregistrer toutes les modifications</button>
    </div>

      </div>

      <!-- ============================================================
           COLONNE APERÇU (iframe live)
           ============================================================ -->
      <div class="cr-apercu">
        <p class="cr-apercu-titre">Aperçu en direct</p>
        <iframe id="apercu-confidentialite"
                src="<?= SITE_URL ?>/politique-confidentialite.php?apercu=1&brouillon=1"
                title="Aperçu de la politique de confidentialité"></iframe>
      </div>

    </div>
  </main>
</div>

<!-- Toast -->
<div id="toast" class="toast" aria-live="polite"></div>

<?php
$modaleMdpTitre  = "Confirmer l'enregistrement";
$modaleMdpTexte  = "Saisissez le mot de passe commun de l'équipe pour enregistrer définitivement ces modifications en base.";
include '../includes/modale_mdp.php';
?>

<script>window.SITE_URL = <?= json_encode(SITE_URL) ?>;</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_confidentialite.js"></script>
</body>
</html>