<?php
// admin/reseaux_resultat_rencontre.php — Visuel Instagram « Résultat rencontre »
// Lit automatiquement les résultats d'une journée/phase depuis la BDD compétition,
// puis génère un carré 1080×1080 (fond + triangles dessinés en canvas).
// Seules les rencontres DISPUTÉES (statut joue / forfait_adversaire /
// forfait_nous) sont reprises : les rencontres "à venir" et "exempt"
// n'ont pas de score et n'apparaissent pas sur le visuel.
const STATUTS_DISPUTES_SQL = "'joue','forfait_adversaire','forfait_nous'";
require_once 'includes/auth.php';
$admin_page_active = 'reseaux';
verifierAccesAdmin('reseaux');
$pdo = getDB();

// --- AJAX : renvoyer les résultats d'une phase/journée -----------------
if (($_GET['action'] ?? '') === 'resultats') {
    header('Content-Type: application/json; charset=utf-8');
    $phase   = (int) ($_GET['phase'] ?? 0);
    $journee = (int) ($_GET['journee'] ?? 0);

    // Division par équipe/phase
    $divBrut = $pdo->query('SELECT equipe_id, phase, division FROM competition_equipe_phase')->fetchAll();
    $div = [];
    foreach ($divBrut as $d) { $div[(int)$d['equipe_id']][(int)$d['phase']] = $d['division']; }

    $stmt = $pdo->prepare(
        'SELECT r.equipe_id, r.adversaire, r.score_nous, r.score_adversaire, r.statut,
                e.nom_officiel, e.nom_interne, e.ordre_affichage
         FROM competition_resultats r
         JOIN competition_equipes e ON e.id = r.equipe_id
         WHERE r.phase = ? AND r.journee = ? AND r.statut IN (' . STATUTS_DISPUTES_SQL . ')
         ORDER BY e.ordre_affichage, e.id'
    );
    $stmt->execute([$phase, $journee]);
    $lignes = [];
    foreach ($stmt->fetchAll() as $r) {
        $nom = $r['nom_officiel'];
        // pré-détection F (corrigeable côté client) : nom contenant YERRES ou " F"
        $estF = (bool) preg_match('/YERRES|\bF\b/i', $nom . ' ' . $r['nom_interne']);
        $lignes[] = [
            'division'    => $div[(int)$r['equipe_id']][$phase] ?? '',
            'nom'         => $nom,
            'adversaire'  => $r['adversaire'],
            // Score vide possible sur un forfait : null (affiché "F" / "–" côté JS)
            'scoreNous'   => $r['score_nous'] !== null ? (int) $r['score_nous'] : null,
            'scoreAdv'    => $r['score_adversaire'] !== null ? (int) $r['score_adversaire'] : null,
            'statut'      => $r['statut'],
            'genre'       => $estF ? 'F' : 'M',
        ];
    }
    echo json_encode(['ok' => true, 'lignes' => $lignes], JSON_UNESCAPED_UNICODE);
    exit;
}

// --- Phases/journées disponibles : celles qui ont au moins un résultat disputé ---
$dispo = $pdo->query(
    'SELECT DISTINCT phase, journee FROM competition_resultats
     WHERE statut IN (' . STATUTS_DISPUTES_SQL . ')
     ORDER BY phase, journee'
)->fetchAll();
$journeesParPhase = [];
foreach ($dispo as $d) { $journeesParPhase[(int)$d['phase']][] = (int)$d['journee']; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Résultat rencontre — Admin CTT Brunoy</title>

  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="../metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="../metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Anton&family=Barlow+Condensed:wght@500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_reseaux_commun.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_reseaux_resultat_rencontre.css">
</head>
<body class="admin-page">
<div class="admin-layout">
  <?php include 'includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-topbar">
      <a href="reseaux.php" class="admin-retour">← Réseaux Sociaux</a>
      <h1>Instagram — Résultat rencontre</h1>
    </header>
    <div class="admin-content">

      <div class="rr-layout">
        <section class="rr-form">
          <div class="champ-double">
            <div class="champ">
              <label for="rr-phase">Phase</label>
              <select id="rr-phase"></select>
            </div>
            <div class="champ">
              <label for="rr-journee">Journée</label>
              <select id="rr-journee"></select>
            </div>
          </div>

          <div>
            <label style="font-size:.85rem;font-weight:600;">Résultats de la journée</label>
            <div id="rr-lignes" class="rr-lignes"></div>
          </div>

          <button type="button" id="btn-telecharger" class="btn-mini" disabled>
            Télécharger le visuel (PNG)
          </button>
        </section>

        <section class="rr-apercu">
          <div class="rr-canvas-cadre">
            <canvas id="rr-canvas" width="1080" height="1080"></canvas>
          </div>
          <p class="rr-note">Aperçu en direct — export en 1080 × 1080 px (carré Instagram).</p>
        </section>
      </div>

    </div>
  </main>
</div>

<script>
  window.SITE_URL = "<?= SITE_URL ?>";
  window.JOURNEES_PAR_PHASE = <?= json_encode($journeesParPhase, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/reseaux_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/reseaux_resultat_rencontre.js" defer></script>
</body>
</html>