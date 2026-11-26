<?php
// calendrier.php — Page publique du calendrier des événements
// Affiche un vrai calendrier mensuel (FullCalendar) + une colonne
// latérale (prochain événement, événement sélectionné, filtres par
// catégorie). Les événements viennent de la table `calendrier` ;
// le titre + l'intro de la page se gèrent séparément depuis
// admin/Page/textes_calendrier.php (ne pas mélanger les deux, comme
// pour galerie.php).
$page_courante = 'calendrier';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// Purge auto des événements terminés depuis +2 ans (voir includes/helpers.php).
// Coût négligeable : requête indexée, sans effet la grande majorité des visites.
purgerAnciensEvenementsCalendrier($pdo);

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// Ne porte que le titre + l'intro + la note (jamais les événements,
// qui sont enregistrés directement par admin/calendrier.php).
$b = chargerBrouillon('calendrier');

// --- Mode aperçu (admin) : masque le nav et le footer dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Textes éditables (admin > Page > Calendrier), aucune valeur par défaut ---
$texte_titre = getTexte($pdo, 'calendrier_titre', '', $b);
$texte_intro = getTexte($pdo, 'calendrier_intro_texte', '', $b);
$texte_note  = getTexte($pdo, 'calendrier_note_creneaux', '', $b);

// ============================================================
//  Catégories fixes (enum en base) — libellé + couleur.
//  Centralisées dans config.php (CATEGORIES_CALENDRIER), partagées
//  avec admin/calendrier.php : ne plus redéfinir ici.
// ============================================================

// ============================================================
//  Lecture de la table `calendrier` (événements actifs uniquement).
//  Volume réaliste pour un club (quelques centaines de lignes par
//  saison) : on charge tout et FullCalendar gère lui-même l'affichage
//  par mois/semaine/jour côté client, pas besoin de pagination SQL.
// ============================================================
$evenements = $pdo->query(
    "SELECT id, titre, soustitre, lieu, categorie, date_debut, date_fin, toute_journee
     FROM calendrier
     WHERE actif = 1
     ORDER BY date_debut ASC"
)->fetchAll();

// ============================================================
//  Mise en forme pour FullCalendar (tableau JS "events").
//  Pour un événement multi-jours en "toute la journée", FullCalendar
//  attend une date de fin EXCLUSIVE (le lendemain du dernier jour
//  inclus) — d'où le "+1 day" ci-dessous.
// ============================================================
$evenementsJs = [];
foreach ($evenements as $ev) {
    $cat        = CATEGORIES_CALENDRIER[$ev['categorie']] ?? ['label' => $ev['categorie'], 'couleur' => '#6b7280'];
    $toutJour   = (bool) $ev['toute_journee'];

    $item = [
        'id'    => (int) $ev['id'],
        'title' => $ev['titre'],
        'allDay' => $toutJour,
        'start' => $toutJour
            ? substr($ev['date_debut'], 0, 10)
            : str_replace(' ', 'T', $ev['date_debut']),
        'extendedProps' => [
            'soustitre'      => $ev['soustitre'],
            'lieu'           => $ev['lieu'],
            'categorie'      => $ev['categorie'],
            'categorieLabel' => $cat['label'],
            'couleur'        => $cat['couleur'],
        ],
    ];

    if (!empty($ev['date_fin'])) {
        $item['end'] = $toutJour
            ? date('Y-m-d', strtotime($ev['date_fin'] . ' +1 day'))
            : str_replace(' ', 'T', $ev['date_fin']);
    }

    $evenementsJs[] = $item;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>C.T.T.B — Calendrier</title>

  <!-- Favicons -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <!-- SEO -->
  <meta name="description" content="Calendrier du Club de Tennis de Table de Brunoy : compétitions, stages, tournois et vie du club, saison après saison.">
  <link rel="canonical" href="https://ctt-brunoy.fr/calendrier.php">
  <meta property="og:title" content="Calendrier — Club de Tennis de Table de Brunoy">
  <meta property="og:description" content="Toutes les dates importantes du club de tennis de table de Brunoy.">
  <meta property="og:url" content="https://ctt-brunoy.fr/calendrier.php">
  <meta property="og:type" content="website">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600;700&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <!-- CSS -->
  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/calendrier.css?v=1">

  <!-- FullCalendar -->
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
</head>
<body>
<div class="page-wrapper page-calendrier">

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/nav.php'; ?>
  <?php endif; ?>

  <main>

    <!-- ============================================================
         INTRO (titre + intro + note — gérés depuis textes_calendrier)
         ============================================================ -->
    <section class="cal-intro container" aria-label="Présentation du calendrier">
      <h1 class="cal-titre"><?= e($texte_titre) ?></h1>
      <p class="cal-intro-texte"><?= e($texte_intro) ?></p>
      <?php if ($texte_note !== ''): ?>
      <p class="cal-intro-note">&rsaquo; <?= e($texte_note) ?></p>
      <?php endif; ?>
    </section>

    <!-- ============================================================
         CALENDRIER + COLONNE LATÉRALE
         ============================================================ -->
    <section class="cal-corps container" aria-label="Calendrier des événements">

      <aside class="cal-sidebar">

        <div class="cal-box" id="cal-prochain">
          <h2>Prochain événement</h2>
          <p class="cal-box-vide">Chargement…</p>
        </div>

        <div class="cal-box" id="cal-selection">
          <h2>Événement sélectionné</h2>
          <p class="cal-box-vide">Cliquez sur un événement du calendrier pour voir son détail ici.</p>
        </div>

        <div class="cal-box cal-box-filtres">
          <h2>Filtres</h2>
          <div class="cal-filtres-liste">
            <?php foreach (CATEGORIES_CALENDRIER as $cle => $cat): ?>
            <label class="cal-filtre-item" style="--cat-couleur: <?= e($cat['couleur']) ?>">
              <input type="checkbox" class="cal-filtre-case" data-cat="<?= e($cle) ?>" checked>
              <span class="cal-filtre-pastille" aria-hidden="true"></span>
              <?= e($cat['label']) ?>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="cal-box cal-box-telecharger">
          <h2>Ajouter à mon agenda</h2>
          <p class="cal-telecharger-compteur"><span id="cal-telecharger-compte">0</span> événement(s) concerné(s)</p>
          <div class="cal-telecharger-controles">
            <label class="cal-sr-only" for="cal-select-format">Format d'export</label>
            <select id="cal-select-format">
              <option value="ics">Fichier .ics (Outlook, Apple Calendrier…)</option>
              <option value="google">Google Agenda (ouverture directe)</option>
            </select>
            <button type="button" id="cal-btn-telecharger" class="cal-btn-telecharger">Télécharger</button>
          </div>
          <p class="cal-telecharger-aide">Seuls les événements actuels et à venir sont proposés (l'historique passé n'est pas exporté). Le fichier .ics s'importe aussi dans Google Agenda : Paramètres ▸ Importer et exporter ▸ Importer.</p>
        </div>

      </aside>

      <div class="cal-calendrier-conteneur">
        <div id="cal-calendrier"></div>
      </div>

    </section>

  </main>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/footer.php'; ?>
  <?php endif; ?>

</div>
<script>
  window.CALENDRIER_EVENTS = <?= json_encode($evenementsJs, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="metadonnee/JS/nav.js"></script>
<script src="metadonnee/JS/calendrier.js?v=1"></script>
</body>
</html>