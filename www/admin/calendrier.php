<?php
// admin/calendrier.php — Ajout/modification/suppression des ÉVÉNEMENTS
// du calendrier (titre, sous-titre, lieu, catégorie, dates, toute la
// journée ou non). Le titre et le texte d'introduction de la page
// publique se gèrent séparément dans admin/Page/textes_calendrier.php
// — ne pas mélanger les deux (même séparation que pour la galerie).
require_once 'includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php'; // purgerAnciensEvenementsCalendrier()
$admin_page_active = 'calendrier';
verifierAccesAdmin('calendrier');
$pdo = getDB();

// Purge auto des événements terminés depuis +2 ans (voir includes/helpers.php).
// Doublée avec l'appel dans calendrier.php public : peu importe laquelle des
// deux pages est visitée le plus souvent, la purge finit par avoir lieu.
purgerAnciensEvenementsCalendrier($pdo);

// ================================================================
// Catégories fixes (enum en base) — libellé + couleur.
// Centralisées dans config.php (CATEGORIES_CALENDRIER), partagées
// avec calendrier.php (page publique) : ne plus redéfinir ici.
// ================================================================

/** Valide + combine une date (YYYY-MM-DD) et une heure (HH:MM) en DATETIME SQL. Retourne null si la date est invalide. */
function combinerDateHeure(string $date, string $heure, bool $touteJournee): ?string
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return null;
    if ($touteJournee || !preg_match('/^\d{2}:\d{2}$/', $heure)) {
        $heure = '00:00';
    }
    return $date . ' ' . $heure . ':00';
}

/** Libellé français "Mois AAAA" à partir d'une clé "AAAA-MM". */
function moisLabel(string $cle): string
{
    static $noms = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];
    [$annee, $mois] = array_pad(explode('-', $cle), 2, '0');
    return ($noms[(int) $mois] ?? '?') . ' ' . $annee;
}

// ================================================================
// ACTIONS AJAX (POST)
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'ajouter' || $_POST['action'] === 'modifier') {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }

        $id            = (int) ($_POST['id'] ?? 0);
        $titre         = trim($_POST['titre']     ?? '');
        $soustitre     = trim($_POST['soustitre'] ?? '');
        $lieu          = trim($_POST['lieu']      ?? '');
        $categorie     = trim($_POST['categorie'] ?? '');
        $touteJournee  = !empty($_POST['toute_journee']);
        $dateDebut     = trim($_POST['date_debut'] ?? '');
        $heureDebut    = trim($_POST['heure_debut'] ?? '');
        $dateFin       = trim($_POST['date_fin'] ?? '');
        $heureFin      = trim($_POST['heure_fin'] ?? '');

        if (!$titre)                                              { echo json_encode(['ok' => false, 'msg' => 'Titre requis.']); exit; }
        if (!array_key_exists($categorie, CATEGORIES_CALENDRIER)) { echo json_encode(['ok' => false, 'msg' => 'Catégorie invalide.']); exit; }

        $dateDebutSql = combinerDateHeure($dateDebut, $heureDebut, $touteJournee);
        if ($dateDebutSql === null) { echo json_encode(['ok' => false, 'msg' => 'Date de début invalide.']); exit; }

        $dateFinSql = null;
        if ($dateFin !== '') {
            $dateFinSql = combinerDateHeure($dateFin, $heureFin, $touteJournee);
            if ($dateFinSql === null) { echo json_encode(['ok' => false, 'msg' => 'Date de fin invalide.']); exit; }
            if ($dateFinSql < $dateDebutSql) { echo json_encode(['ok' => false, 'msg' => 'La date de fin doit être après la date de début.']); exit; }
        }

        if ($_POST['action'] === 'ajouter') {
            $pdo->prepare(
                'INSERT INTO calendrier (titre, soustitre, lieu, categorie, date_debut, date_fin, toute_journee, actif, modifie_par)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)'
            )->execute([$titre, $soustitre, $lieu, $categorie, $dateDebutSql, $dateFinSql, $touteJournee ? 1 : 0, $_SESSION['admin_id'] ?? null]);

            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
            exit;
        }

        // modifier
        $pdo->prepare(
            'UPDATE calendrier SET titre=?, soustitre=?, lieu=?, categorie=?, date_debut=?, date_fin=?, toute_journee=?, modifie_par=? WHERE id=?'
        )->execute([$titre, $soustitre, $lieu, $categorie, $dateDebutSql, $dateFinSql, $touteJournee ? 1 : 0, $_SESSION['admin_id'] ?? null, $id]);

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($_POST['action'] === 'supprimer') {
        $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
        if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
            echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM calendrier WHERE id = ?')->execute([$id]);
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Action inconnue.']);
    exit;
}

// ================================================================
// Données pour l'affichage
// ================================================================
$evenements = $pdo->query('SELECT * FROM calendrier ORDER BY date_debut ASC')->fetchAll();

// Regroupement par mois pour l'affichage de la liste (lecture seule, pas de requête en plus)
$evenementsParMois = [];
foreach ($evenements as $ev) {
    $cle = substr($ev['date_debut'], 0, 7); // "AAAA-MM"
    $evenementsParMois[$cle][] = $ev;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Calendrier — Admin CTT Brunoy</title>

    <!-- Favicons -->
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="../metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Open+Sans:wght@400&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_commun.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_calendrier.css?v=1">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include 'includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-topbar">
      <h1>Calendrier</h1>
    </header>

    <div class="admin-content evenements-layout">

      <!-- Liste -->
      <div class="evenements-liste-col">
        <div class="evenements-liste-header">
          <h2>Événements</h2>
          <span class="evenements-count"><?= count($evenements) ?></span>
        </div>

        <div class="evenements-filtres">
          <input type="search" id="evt-filtre-texte" placeholder="Rechercher un titre…">
          <select id="evt-filtre-mois">
            <option value="">Tous les mois</option>
            <?php foreach (array_keys($evenementsParMois) as $cle): ?>
            <option value="<?= e($cle) ?>"><?= e(moisLabel($cle)) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="evt-filtre-categorie">
            <option value="">Toutes les catégories</option>
            <?php foreach (CATEGORIES_CALENDRIER as $cle => $cat): ?>
            <option value="<?= e($cle) ?>"><?= e($cat['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="evenements-liste" id="evenements-liste">
          <?php foreach ($evenementsParMois as $cle => $evsMois): ?>
          <p class="evenements-mois-titre" data-groupe-mois="<?= e($cle) ?>"><?= e(moisLabel($cle)) ?></p>
          <?php foreach ($evsMois as $ev):
              $cat = CATEGORIES_CALENDRIER[$ev['categorie']] ?? ['label' => $ev['categorie'], 'couleur' => '#6b7280'];
              $dateAffiche = date('d/m/Y', strtotime($ev['date_debut']));
              if (!$ev['toute_journee']) $dateAffiche .= ' à ' . date('H:i', strtotime($ev['date_debut']));
          ?>
          <div class="evt-item"
               data-id="<?= $ev['id'] ?>"
               data-titre="<?= e($ev['titre']) ?>"
               data-soustitre="<?= e($ev['soustitre']) ?>"
               data-lieu="<?= e($ev['lieu']) ?>"
               data-categorie="<?= e($ev['categorie']) ?>"
               data-mois="<?= e($cle) ?>"
               data-toute-journee="<?= $ev['toute_journee'] ? '1' : '0' ?>"
               data-date-debut="<?= e(substr($ev['date_debut'], 0, 10)) ?>"
               data-heure-debut="<?= e(substr($ev['date_debut'], 11, 5)) ?>"
               data-date-fin="<?= $ev['date_fin'] ? e(substr($ev['date_fin'], 0, 10)) : '' ?>"
               data-heure-fin="<?= $ev['date_fin'] ? e(substr($ev['date_fin'], 11, 5)) : '' ?>">
            <span class="evt-item-pastille" style="background:<?= e($cat['couleur']) ?>" aria-hidden="true"></span>
            <div class="evt-item-info">
              <strong><?= e($ev['titre']) ?></strong>
              <span class="evt-item-date"><?= e($dateAffiche) ?><?= $ev['lieu'] ? ' · ' . e($ev['lieu']) : '' ?></span>
            </div>
            <div class="evt-item-actions">
              <button class="evt-btn-modifier"  title="Modifier"  type="button">&#9998;</button>
              <button class="evt-btn-supprimer" title="Supprimer" type="button">&#10005;</button>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endforeach; ?>
          <?php if (empty($evenements)): ?>
          <p class="evenements-vide">Aucun événement pour le moment.</p>
          <?php endif; ?>
        </div>

        <button class="btn-ajouter-evenement" id="btn-ajouter-evenement" type="button">+ Ajouter un événement</button>
      </div>

      <!-- Formulaire -->
      <div class="evenements-form-col" id="evenements-form-col">
        <div class="evenements-form-vide" id="evenements-form-vide">
        </div>

        <div class="evenements-form" id="evenements-form" hidden>
          <h2 id="form-titre-page">Ajouter un événement</h2>
          <input type="hidden" id="form-id">

          <!-- ============================================================
               1. TITRE (obligatoire)
               ============================================================ -->
          <div class="form-groupe">
            <label for="form-titre">Titre *</label>
            <input type="text" id="form-titre" placeholder="Ex : Tournoi interne de printemps">
          </div>

          <!-- ============================================================
               2. SOUS-TITRE (facultatif)
               ============================================================ -->
          <div class="form-groupe">
            <label for="form-soustitre">Sous-titre / description</label>
            <input type="text" id="form-soustitre" placeholder="Ex : Ouvert à tous les licenciés, inscription sur place">
          </div>

          <!-- ============================================================
               3. LIEU (facultatif)
               ============================================================ -->
          <div class="form-groupe">
            <label for="form-lieu">Lieu</label>
            <input type="text" id="form-lieu" placeholder="Ex : Salle Pierre de Coubertin">
          </div>

          <!-- ============================================================
               4. CATÉGORIE
               ============================================================ -->
          <div class="form-groupe">
            <label for="form-categorie">Catégorie *</label>
            <select id="form-categorie">
              <?php foreach (CATEGORIES_CALENDRIER as $cle => $cat): ?>
              <option value="<?= e($cle) ?>" style="color: <?= e($cat['couleur']) ?>">● <?= e($cat['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- ============================================================
               5. TOUTE LA JOURNÉE + DATES
               ============================================================ -->
          <div class="form-groupe form-groupe-checkbox">
            <label class="evt-checkbox-label">
              <input type="checkbox" id="form-toute-journee">
              Toute la journée (ou plusieurs jours, ex : vacances)
            </label>
          </div>

          <div class="form-groupe form-dates-grille">
            <div>
              <label for="form-date-debut">Date de début *</label>
              <input type="date" id="form-date-debut">
            </div>
            <div id="form-heure-debut-bloc">
              <label for="form-heure-debut">Heure de début</label>
              <input type="time" id="form-heure-debut" value="09:00">
            </div>
          </div>

          <div class="form-groupe form-dates-grille">
            <div>
              <label for="form-date-fin">Date de fin</label>
              <input type="date" id="form-date-fin">
            </div>
            <div id="form-heure-fin-bloc">
              <label for="form-heure-fin">Heure de fin</label>
              <input type="time" id="form-heure-fin">
            </div>
          </div>
          <p class="cr-aide">Laisser la date de fin vide pour un événement ponctuel sur une seule journée. Pour un événement sur plusieurs jours (ex : vacances scolaires, stage), renseigner aussi la date de fin.</p>

          <div class="form-erreur" id="form-erreur" hidden></div>

          <div class="evenements-form-actions">
            <button class="evt-btn-annuler" id="evt-annuler" type="button">Annuler</button>
            <button class="evt-btn-sauver"  id="evt-sauver"  type="button">✓ Valider les modifications</button>
          </div>
        </div>
      </div>

    </div>
  </main>
</div>

<div id="toast" class="toast" role="alert"></div>

<!-- MODALE MOT DE PASSE COMMUN -->
<?php
$modaleMdpTitre  = "Confirmer l'action";
$modaleMdpTexte  = "Ce n'est pas ton mot de passe personnel de connexion : c'est le mot de passe <strong>commun</strong> de validation, partagé par toute l'équipe, à entrer pour enregistrer cette modification en base de données.";
$modaleMdpBouton = '✓ Confirmer';
include 'includes/modale_mdp.php';
?>

<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_calendrier.js?v=1"></script>
</body>
</html>