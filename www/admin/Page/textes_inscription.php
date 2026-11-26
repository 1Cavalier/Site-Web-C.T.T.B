<?php
// admin/Page/textes_inscription.php — Gestion des textes de la page publique Inscription
// Cartes "Documents", paragraphes "Inscription en ligne", lignes de tarifs et
// paragraphes "Paiement" sont des LISTES DYNAMIQUES stockées en JSON.
// Brouillon en session + aperçu live ; rien n'est écrit en base avant
// "Enregistrer toutes les modifications" (mot de passe commun requis).
require_once '../includes/auth.php';
$admin_page_active = 'textes';

$pdo = getDB();

// getTexteAdmin() est fournie globalement par admin/includes/textes.php

function getJsonAdmin(PDO $pdo, string $cle): array
{
    return getTexteAdminJson($pdo, $cle, []);
}

function sauverTexteInscription(PDO $pdo, string $cle, string $contenu): void
{
    sauverTexte($pdo, 'inscription', $cle, $contenu);
}

function texteAutoriseInscription(string $cle): bool
{
    return strpos($cle, 'inscription_') === 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        switch ($_POST['action']) {

            case 'brouillon': {
                $_SESSION['inscription_brouillon'] = [
                    'textes' => json_decode($_POST['textes'] ?? '{}', true) ?: [],
                ];
                echo json_encode(['ok' => true]);
                break;
            }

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
                        if (!texteAutoriseInscription($cle)) continue;
                        sauverTexteInscription($pdo, $cle, (string) $contenu);
                    }
                    $pdo->commit();
                    unset($_SESSION['inscription_brouillon']);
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

// --- Valeurs actuelles en base ---
$v_intro_titre = getTexteAdmin($pdo, 'inscription_intro_titre');
$v_intro_texte = getTexteAdmin($pdo, 'inscription_intro_texte');

$v_documents_titre = getTexteAdmin($pdo, 'inscription_documents_titre');
$v_documents       = getJsonAdmin($pdo, 'inscription_documents_json');
$v_documents_note  = getTexteAdmin($pdo, 'inscription_documents_note');
$v_cta_libelle     = getTexteAdmin($pdo, 'inscription_documents_cta_libelle');
$v_cta_url         = getTexteAdmin($pdo, 'inscription_documents_cta_url');

$v_tarifs_titre       = getTexteAdmin($pdo, 'inscription_tarifs_titre');
$v_tarifs_lignes      = getJsonAdmin($pdo, 'inscription_tarifs_lignes_json');
$v_tarifs_paragraphes = getJsonAdmin($pdo, 'inscription_tarifs_paragraphes_json');

$v_paiement_titre       = getTexteAdmin($pdo, 'inscription_paiement_titre');
$v_paiement_paragraphes = getJsonAdmin($pdo, 'inscription_paiement_paragraphes_json');

$ICONES_DISPONIBLES = [
    'profil'     => 'Profil',
    'medical'    => 'Médical',
    'formulaire' => 'Formulaire',
    'paiement'   => 'Paiement',
    'info'       => 'Info',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_inscription.css?v=4">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Inscription</h1>
      <p></p>
    </header>

    <div class="cr-layout">
    <div class="cr-edition">

    <nav class="cr-onglets" role="tablist">
      <button class="cr-onglet active" data-cible="onglet-intro" type="button">Introduction</button>
      <button class="cr-onglet" data-cible="onglet-documents" type="button">Les 4 étapes</button>
      <button class="cr-onglet" data-cible="onglet-tarifs" type="button">Tarifs &amp; paiement</button>
    </nav>

    <section id="onglet-intro" class="cr-panneau">

      <div class="cr-champ" data-cle="inscription_intro_titre">
        <label for="champ-intro-titre">Titre de la page</label>
        <input type="text" id="champ-intro-titre" value="<?= e($v_intro_titre) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="inscription_intro_titre" data-source="champ-intro-titre" type="button">✓ Valider</button></div>
      </div>

      <div class="cr-champ" data-cle="inscription_intro_texte">
        <label for="champ-intro-texte">Paragraphe d'introduction</label>
        <textarea id="champ-intro-texte" rows="4"><?= e($v_intro_texte) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="inscription_intro_texte" data-source="champ-intro-texte" type="button">✓ Valider</button></div>
      </div>

    </section>

    <section id="onglet-documents" class="cr-panneau" hidden>

      <div class="cr-champ" data-cle="inscription_documents_titre">
        <label for="champ-documents-titre">Titre de la timeline</label>
        <input type="text" id="champ-documents-titre" value="<?= e($v_documents_titre) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="inscription_documents_titre" data-source="champ-documents-titre" type="button">✓ Valider</button></div>
      </div>

      <p class="cr-aide">Chaque section devient une étape numérotée de la timeline. Une section « Déclaration médicale » (icône Médical) affiche un éditeur spécial : des cas par profil + une note PPS. Dans les descriptions et la note, tu peux mettre un lien avec la syntaxe <code>[texte affiché](https://adresse)</code> et du gras avec <code>**texte**</code>.</p>

      <div id="documents-cartes">
        <?php foreach ($v_documents as $carte): ?>
        <div class="cr-carte-groupe cr-carte-document">
          <div class="cr-carte-groupe-entete cr-carte-label-row">
            <input type="text" class="cr-input-titre-carte" placeholder="Titre du groupe (interne, non affiché)" value="<?= e($carte['titre'] ?? '') ?>">
            <button class="ed-btn-del-carte" data-action="supprimer-carte" type="button" title="Supprimer ce groupe">&#10005;</button>
          </div>

          <div class="cr-sections-carte">
            <?php foreach (($carte['sections'] ?? []) as $section):
              $estMedic = ($section['icone'] ?? '') === 'medical' || !empty($section['cas']);
            ?>
            <div class="cr-section-doc<?= $estMedic ? ' cr-section-doc--medical' : '' ?>">
              <div class="cr-section-doc-ligne1">
                <input type="text" class="cr-input-titre-section" placeholder="Titre de l'étape" value="<?= e($section['titre'] ?? '') ?>">
                <select class="cr-select-icone">
                  <?php foreach ($ICONES_DISPONIBLES as $val => $label): ?>
                  <option value="<?= e($val) ?>"<?= ($section['icone'] ?? 'info') === $val ? ' selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Mode texte simple -->
              <div class="cr-section-simple"<?= $estMedic ? ' hidden' : '' ?>>
                <textarea class="cr-textarea-section" rows="2" placeholder="Description de l'étape"><?= e($section['texte'] ?? '') ?></textarea>
              </div>

              <!-- Mode médical : cas par profil + note PPS -->
              <div class="cr-section-medical"<?= $estMedic ? '' : ' hidden' ?>>
                <label class="cr-soustitre-champ">Cas par profil</label>
                <div class="cr-medic-cas">
                  <?php foreach (($section['cas'] ?? []) as $cas): ?>
                  <div class="cr-medic-cas-ligne">
                    <input type="text" class="cr-medic-profil" placeholder="Profil (ex : Mineurs (en 2026))" value="<?= e($cas['profil'] ?? '') ?>">
                    <textarea class="cr-medic-regle" rows="2" placeholder="Règle applicable"><?= e($cas['texte'] ?? '') ?></textarea>
                    <button class="ed-btn-del-carte" data-action="supprimer-medic-cas" type="button" title="Supprimer ce cas">&#10005;</button>
                  </div>
                  <?php endforeach; ?>
                </div>
                <button class="ed-btn-add" data-action="ajouter-medic-cas" type="button">+ Ajouter un cas</button>

                <label class="cr-soustitre-champ" style="margin-top: 12px;">Note (encart PPS sous les cas)</label>
                <textarea class="cr-medic-note" rows="4" placeholder="Texte de la note PPS"><?= e($section['note'] ?? '') ?></textarea>
              </div>

              <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-section" type="button">Supprimer cette étape</button>
            </div>
            <?php endforeach; ?>
          </div>

          <button class="ed-btn-add" data-action="ajouter-section" type="button">+ Ajouter une étape</button>
        </div>
        <?php endforeach; ?>
      </div>

      <button class="ed-btn-add" id="btn-ajouter-carte" type="button" style="margin-top: 10px;">+ Ajouter un groupe d'étapes</button>

      <div class="ed-btn-row" style="margin-top: 16px;">
        <button class="admin-btn-primaire" id="btn-valider-documents" type="button">✓ Valider les étapes</button>
      </div>

      <div class="cr-carte-groupe" style="margin-top: 24px;">
        <div class="cr-carte-groupe-entete">
          <span class="cr-carte-groupe-label">Bouton « S'inscrire en ligne »</span>
        </div>
        <p class="cr-aide">Affiché sous les étapes. Laisse les deux champs vides pour masquer le bouton.</p>

        <div class="cr-champ" data-cle="inscription_documents_cta_libelle">
          <label for="champ-cta-libelle">Libellé du bouton</label>
          <input type="text" id="champ-cta-libelle" value="<?= e($v_cta_libelle) ?>">
          <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="inscription_documents_cta_libelle" data-source="champ-cta-libelle" type="button">✓ Valider</button></div>
        </div>

        <div class="cr-champ" data-cle="inscription_documents_cta_url">
          <label for="champ-cta-url">Adresse du lien (URL)</label>
          <input type="text" id="champ-cta-url" placeholder="https://espace.gestion-ping.fr/clubs/cttbrunoy" value="<?= e($v_cta_url) ?>">
          <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="inscription_documents_cta_url" data-source="champ-cta-url" type="button">✓ Valider</button></div>
        </div>
      </div>

      <div class="cr-champ" data-cle="inscription_documents_note" style="margin-top: 24px;">
        <label for="champ-documents-note">Note finale (sous la timeline)</label>
        <textarea id="champ-documents-note" rows="2"><?= e($v_documents_note) ?></textarea>
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="inscription_documents_note" data-source="champ-documents-note" type="button">✓ Valider</button></div>
      </div>

    </section>

    <section id="onglet-tarifs" class="cr-panneau" hidden>

      <div class="cr-champ" data-cle="inscription_tarifs_titre">
        <label>Titre du tableau</label>
        <input type="text" id="champ-tarifs-titre" value="<?= e($v_tarifs_titre) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="inscription_tarifs_titre" data-source="champ-tarifs-titre" type="button">✓ Valider</button></div>
      </div>

      <label class="cr-soustitre-champ">Lignes du tableau</label>
      <div id="tarifs-lignes" class="cr-tableau-formules">
        <?php foreach ($v_tarifs_lignes as $ligne): ?>
        <div class="cr-formule-ligne">
          <select class="cr-select-categorie">
            <option value="Jeune"<?= $ligne['categorie'] === 'Jeune' ? ' selected' : '' ?>>Jeune</option>
            <option value="Adulte"<?= $ligne['categorie'] === 'Adulte' ? ' selected' : '' ?>>Adulte</option>
            <option value="Autre"<?= $ligne['categorie'] === 'Autre' ? ' selected' : '' ?>>Autre</option>
          </select>
          <input type="text" class="cr-input-libelle" placeholder="Libellé" value="<?= e($ligne['libelle']) ?>">
          <input type="number" step="0.5" class="cr-input-montant" placeholder="Montant" value="<?= e($ligne['montant']) ?>">
          <button class="ed-btn-del-carte" data-action="supprimer-ligne-tarif" type="button" title="Supprimer cette ligne">&#10005;</button>
        </div>
        <?php endforeach; ?>
      </div>
      <button class="ed-btn-add" id="btn-ajouter-ligne-tarif" type="button">+ Ajouter une ligne</button>

      <div class="ed-btn-row" style="margin: 10px 0 24px;">
        <button class="admin-btn-primaire" id="btn-valider-tarifs-lignes" type="button">✓ Valider le tableau</button>
      </div>

      <label class="cr-soustitre-champ">Paragraphes sous le tableau</label>
      <div id="tarifs-paragraphes">
        <?php foreach ($v_tarifs_paragraphes as $p): ?>
        <div class="cr-paragraphe-ligne">
          <textarea rows="2"><?= e($p) ?></textarea>
          <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe-simple" type="button">&#10005;</button>
        </div>
        <?php endforeach; ?>
      </div>
      <button class="ed-btn-add" id="btn-ajouter-tarifs-paragraphe" type="button">+ Ajouter un paragraphe</button>

      <div class="ed-btn-row" style="margin-top: 10px;">
        <button class="admin-btn-primaire" id="btn-valider-tarifs-paragraphes" type="button">✓ Valider les paragraphes</button>
      </div>

      <div class="cr-carte-groupe" style="margin-top: 24px;">
        <div class="cr-carte-groupe-entete">
          <span class="cr-carte-groupe-label">Carte « Modalités de paiement »</span>
        </div>

        <div class="cr-champ" data-cle="inscription_paiement_titre">
          <label>Titre</label>
          <input type="text" id="champ-paiement-titre" value="<?= e($v_paiement_titre) ?>">
          <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="inscription_paiement_titre" data-source="champ-paiement-titre" type="button">✓ Valider</button></div>
        </div>

        <label class="cr-soustitre-champ">Paragraphes</label>
        <div id="paiement-paragraphes">
          <?php foreach ($v_paiement_paragraphes as $p): ?>
          <div class="cr-paragraphe-ligne">
            <textarea rows="2"><?= e($p) ?></textarea>
            <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe-simple" type="button">&#10005;</button>
          </div>
          <?php endforeach; ?>
        </div>
        <button class="ed-btn-add" id="btn-ajouter-paiement-paragraphe" type="button">+ Ajouter un paragraphe</button>

        <div class="ed-btn-row" style="margin-top: 10px;">
          <button class="admin-btn-primaire" id="btn-valider-paiement-paragraphes" type="button">✓ Valider les paragraphes</button>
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
      <iframe id="apercu-inscription" src="<?= SITE_URL ?>/inscription.php?apercu=1&brouillon=1" title="Aperçu inscription"></iframe>
    </div>

    </div>

  </main>
</div>

<?php include '../includes/modale_mdp.php'; ?>

<div id="toast" class="toast" role="alert"></div>

<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_inscription.js?v=4" defer></script>
</body>
</html>