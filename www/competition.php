<?php
// competition.php — Page publique de la compétition par équipe
// Le TITRE + l'INTRO + la section "Tournois Annexes" se gèrent depuis
// admin/Page/textes_competition.php (table `textes`, comme toutes les
// pages du site). Les ÉQUIPES, le CLASSEMENT, les RÉSULTATS et les
// COMMENTAIRES viennent des tables `competition_*`, gérées depuis
// admin/competition.php. "Déjà affronté" est calculé ici depuis les
// résultats disputés (plus stocké en base).
$page_courante = 'competition';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// Ne porte que le texte (titre/intro/tournois annexes), jamais le
// classement ni les résultats, qui sont enregistrés directement par
// admin/competition.php (comme calendrier).
$b = chargerBrouillon('competition');

// --- Mode aperçu (admin) : masque le nav et le footer dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Textes éditables (admin > Page > Compétition), aucune valeur par défaut ---
$texte_titre           = getTexte($pdo, 'competition_titre', '', $b);
$texte_intro_p         = getParagraphesNumerotes($pdo, 'competition_intro_p', $b);
$tournois_titre        = getTexte($pdo, 'competition_tournois_titre', '', $b);
$tournois_p            = getParagraphesNumerotes($pdo, 'competition_tournois_p', $b);
$tournois_note         = getTexte($pdo, 'competition_tournois_note', '', $b);
$tournois_ressources   = getTexteJson($pdo, 'competition_tournois_ressources_json', [], $b);
usort($tournois_ressources, fn($a, $c) => ($a['ordre'] ?? 0) <=> ($c['ordre'] ?? 0));

// --- Phase + journée affichées à l'ouverture (admin > Compétition > Résultats) ---
// Journée vide = dernière journée jouée (choisie par competition.js).
$phase_defaut   = (int) getTexte($pdo, 'competition_phase_defaut', '', $b);
$journee_defaut = (int) getTexte($pdo, 'competition_journee_defaut', '', $b);

// ============================================================
//  Équipes engagées en compétition (table dédiée)
// ============================================================
$equipes = $pdo->query(
    'SELECT id, nom_interne, nom_officiel
     FROM competition_equipes ORDER BY ordre_affichage, id'
)->fetchAll();

// ============================================================
//  Division par équipe + par phase (peut changer entre phase 1 et
//  phase 2 : montée/descente). Voir database/schema.sql.
// ============================================================
$divisionsBrut = $pdo->query(
    'SELECT equipe_id, phase, division FROM competition_equipe_phase'
)->fetchAll();

$divisionParEquipePhase = [];
foreach ($divisionsBrut as $ligne) {
    $divisionParEquipePhase[(int) $ligne['equipe_id']][(int) $ligne['phase']] = $ligne['division'];
}

// ============================================================
//  Résultats : groupés par phase puis par journée (toutes nos équipes
//  pour une journée donnée). Une rencontre peut être à venir, jouée,
//  gagnée/perdue par forfait ou exempt.
// ============================================================
$resultatsBrut = $pdo->query(
    'SELECT r.equipe_id, r.phase, r.journee, r.statut, r.adversaire, r.score_nous, r.score_adversaire,
            e.nom_officiel
     FROM competition_resultats r
     JOIN competition_equipes e ON e.id = r.equipe_id
     ORDER BY r.phase, r.journee, e.ordre_affichage'
)->fetchAll();

$resultatsParPhaseJournee = [];
$affrontes = []; // [equipe_id][phase][nom adversaire] => true (rencontres disputées)
foreach ($resultatsBrut as $ligne) {
    $phase   = (int) $ligne['phase'];
    $journee = (int) $ligne['journee'];
    $statut  = $ligne['statut'];
    $nous    = $ligne['score_nous'] !== null ? (int) $ligne['score_nous'] : null;
    $eux     = $ligne['score_adversaire'] !== null ? (int) $ligne['score_adversaire'] : null;

    $issue = null;
    if ($statut === 'joue') {
        $issue = $nous > $eux ? 'victoire' : ($nous === $eux ? 'nul' : 'defaite');
    }
    if (in_array($statut, ['joue', 'forfait_adversaire', 'forfait_nous'], true)) {
        $affrontes[(int) $ligne['equipe_id']][$phase][$ligne['adversaire']] = true;
    }

    $resultatsParPhaseJournee[$phase][$journee][] = [
        'division'        => $divisionParEquipePhase[(int) $ligne['equipe_id']][$phase] ?? '',
        'nomOfficiel'     => $ligne['nom_officiel'],
        'adversaire'      => $ligne['adversaire'],
        'statut'          => $statut,
        'issue'           => $issue,
        'scoreNous'       => $nous,
        'scoreAdversaire' => $eux,
    ];
}

// ============================================================
//  Classement : groupé par équipe puis par phase (rendu côté client).
// ============================================================
$classementBrut = $pdo->query(
    'SELECT equipe_id, phase, place, nom_club, est_notre_equipe, points, victoires, nuls, defaites
     FROM competition_classement
     ORDER BY equipe_id, phase, place, id'
)->fetchAll();

$classementParEquipe = [];
$phasesDispo = [];
foreach ($classementBrut as $ligne) {
    $eq    = (int) $ligne['equipe_id'];
    $phase = (int) $ligne['phase'];
    $phasesDispo[$phase] = true;
    $classementParEquipe[$eq][$phase][] = [
        'place'          => (int) $ligne['place'],
        'nomClub'        => $ligne['nom_club'],
        'estNotreEquipe' => (bool) $ligne['est_notre_equipe'],
        'points'         => (int) $ligne['points'],
        'victoires'      => (int) $ligne['victoires'],
        'nuls'           => (int) $ligne['nuls'],
        'defaites'       => (int) $ligne['defaites'],
        'dejaAffronte'   => !$ligne['est_notre_equipe'] && isset($affrontes[$eq][$phase][$ligne['nom_club']]),
    ];
}
foreach (array_keys($resultatsParPhaseJournee) as $phase) $phasesDispo[$phase] = true;
ksort($phasesDispo);
$phasesDispo = array_keys($phasesDispo) ?: [1];

// ============================================================
//  Commentaires ("performance du joueur") : groupés par phase puis
//  par journée, affichés dans la fiche latérale via la bascule
//  Résultats ⇄ Commentaires (flèche visible seulement si non vide).
// ============================================================
$commentairesBrut = $pdo->query(
    'SELECT c.equipe_id, c.phase, c.journee, c.joueur, c.texte, e.nom_officiel
     FROM competition_commentaires c
     JOIN competition_equipes e ON e.id = c.equipe_id
     ORDER BY c.phase, c.journee, e.ordre_affichage'
)->fetchAll();

$commentairesParPhaseJournee = [];
foreach ($commentairesBrut as $ligne) {
    $phase   = (int) $ligne['phase'];
    $journee = (int) $ligne['journee'];
    $commentairesParPhaseJournee[$phase][$journee][] = [
        'division'    => $divisionParEquipePhase[(int) $ligne['equipe_id']][$phase] ?? '',
        'nomOfficiel' => $ligne['nom_officiel'],
        'joueur'      => $ligne['joueur'],
        'texte'       => $ligne['texte'],
    ];
}

// Données envoyées au JS pour un rendu 100% client (onglets, phase, journée)
$competitionData = [
    'equipes' => array_map(fn($e) => [
        'id'               => (int) $e['id'],
        'nomInterne'       => $e['nom_interne'],
        'nomOfficiel'      => $e['nom_officiel'],
        'divisionParPhase' => $divisionParEquipePhase[(int) $e['id']] ?? [],
    ], $equipes),
    'phases'        => $phasesDispo,
    'classement'    => $classementParEquipe,
    'resultats'     => $resultatsParPhaseJournee,
    'commentaires'  => $commentairesParPhaseJournee,
    'phaseDefaut'   => $phase_defaut ?: null,
    'journeeDefaut' => $journee_defaut ?: null,
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>C.T.T.B — Compétition</title>

  <!-- Favicons -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <!-- SEO -->
  <meta name="description" content="Compétition par équipe du Club de Tennis de Table de Brunoy : classements, résultats de chaque journée et tournois annexes.">
  <link rel="canonical" href="https://ctt-brunoy.fr/competition.php">
  <meta property="og:title" content="Compétition — Club de Tennis de Table de Brunoy">
  <meta property="og:description" content="Classements et résultats des équipes du CTT Brunoy, journée par journée.">
  <meta property="og:url" content="https://ctt-brunoy.fr/competition.php">
  <meta property="og:type" content="website">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600;700&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <!-- CSS -->
  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/competition.css?v=2">
</head>
<body>
<div class="page-wrapper page-competition">

  <?php if ($b !== null): ?>
  <div class="bandeau-brouillon">Aperçu d'un brouillon non publié — visible uniquement par vous</div>
  <?php endif; ?>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/nav.php'; ?>
  <?php endif; ?>

  <main>

    <!-- ====================================================
         INTRO
         ==================================================== -->
    <section class="comp-intro container" aria-label="Présentation de la compétition">
      <h1 class="comp-titre"><?= e($texte_titre) ?></h1>
      <?php foreach ($texte_intro_p as $p): ?>
      <p class="comp-texte"><?= e($p) ?></p>
      <?php endforeach; ?>
    </section>

    <!-- ====================================================
         CLASSEMENT + RÉSULTATS (rendus par competition.js)
         Fond n°1 : voir metadonnee/Image/Fond/Competition_Part1.png
         ==================================================== -->
    <div class="comp-fond comp-fond--principal">
    <section class="comp-corps container" aria-label="Classements et résultats">

      <!-- Colonne principale : onglets équipe + bascule phase + tableau -->
      <div class="comp-principal">

        <div class="comp-barre-haut">
          <div class="comp-phases" id="comp-phases" role="tablist" aria-label="Phase du championnat">
            <?php foreach ($phasesDispo as $ph): ?>
            <button type="button" class="comp-phase-btn" data-phase="<?= (int) $ph ?>" role="tab" aria-selected="false">Phase <?= (int) $ph ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <h2 class="comp-soustitre">Compétition par Équipe</h2>

        <div class="comp-onglets" id="comp-onglets" role="tablist" aria-label="Choix de l'équipe"></div>

        <div class="comp-tableau-conteneur">
          <table class="comp-tableau">
            <thead>
              <tr>
                <th scope="col">Place</th>
                <th scope="col">Équipe</th>
                <th scope="col">Pts</th>
                <th scope="col">Vic.</th>
                <th scope="col">Nul</th>
                <th scope="col">Déf.</th>
                <th scope="col" class="comp-col-affronte">Déjà affronté</th>
              </tr>
            </thead>
            <tbody id="comp-classement-corps">
              <tr><td colspan="7" class="comp-vide">Chargement du classement…</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Colonne latérale : fiche Résultats ⇄ Commentaires par journée
           Hauteur plafonnée (voir competition.css) : les commentaires,
           plus longs que les résultats, défilent à l'intérieur plutôt
           que de distendre la colonne et déséquilibrer le tableau. -->
      <aside class="comp-fiche" aria-label="Résultats et commentaires de la journée">
        <div class="comp-fiche-entete">
          <label class="comp-sr-only" for="comp-select-journee">Choisir la journée</label>
          <select id="comp-select-journee" class="comp-select-journee"></select>
          <button type="button" class="comp-fiche-switch" id="comp-fiche-switch" hidden aria-label="Afficher les commentaires">
            <span class="comp-fiche-switch-arrow" aria-hidden="true">›</span>
          </button>
        </div>

        <div class="comp-fiche-volet comp-fiche-volet--actif" id="comp-fiche-resultats">
          <h2 id="comp-resultats-titre">Résultats – <span id="comp-journee-label">Journée 1</span></h2>
          <div class="comp-resultats-liste" id="comp-resultats-liste">
            <p class="comp-vide">Chargement des résultats…</p>
          </div>
        </div>

        <div class="comp-fiche-volet" id="comp-fiche-commentaires">
          <h2>Commentaires – <span id="comp-journee-label-com">Journée 1</span></h2>
          <div class="comp-commentaires-liste" id="comp-commentaires-liste">
            <p class="comp-vide">Aucun commentaire.</p>
          </div>
        </div>
      </aside>

    </section>
    </div>

    <!-- ====================================================
         TOURNOIS ANNEXES
         Fond n°2 : voir metadonnee/Image/Fond/Competition_Part2.png
         ==================================================== -->
    <?php if ($tournois_titre !== ''): ?>
    <div class="comp-fond comp-fond--tournois">
    <section class="comp-tournois container" aria-label="Tournois annexes">
      <h2 class="comp-tournois-titre"><?= e($tournois_titre) ?></h2>

      <?php foreach ($tournois_p as $p): ?>
      <p class="comp-tournois-texte"><?= e($p) ?></p>
      <?php endforeach; ?>

      <?php if (!empty($tournois_ressources)): ?>
      <div class="comp-tournois-grille" role="list">
        <?php foreach ($tournois_ressources as $r): ?>
        <a class="comp-tournois-carte" role="listitem"
           href="<?= e($r['url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer">
          <span class="comp-tournois-carte-label"><?= e($r['label'] ?? '') ?></span>
          <?php if (!empty($r['description'])): ?>
          <span class="comp-tournois-carte-desc"><?= e($r['description']) ?></span>
          <?php endif; ?>
          <span class="comp-tournois-carte-fleche" aria-hidden="true">↗</span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($tournois_note !== ''): ?>
      <p class="comp-tournois-note">&rsaquo; <?= e($tournois_note) ?></p>
      <?php endif; ?>
    </section>
    </div>
    <?php endif; ?>

  </main>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/footer.php'; ?>
  <?php endif; ?>

</div>
<script>
  window.COMPETITION_DATA = <?= json_encode($competitionData, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="metadonnee/JS/nav.js"></script>
<script src="metadonnee/JS/competition.js?v=2"></script>
</body>
</html>