<?php
// admin/competition.php — Gestion des ÉQUIPES, du CLASSEMENT et des
// RÉSULTATS/COMMENTAIRES de la compétition par équipe. Le TITRE, le
// texte d'intro et la section "Tournois Annexes" de la page publique
// se gèrent séparément dans admin/Page/textes_competition.php.
//
// - Équipes : enregistrement à part (une équipe ajoutée doit avoir son
//   id en base avant qu'on lui associe un classement).
// - Classement + résultats + commentaires + réglages d'affichage :
//   accumulés dans le navigateur, envoyés en une fois ("sauver_donnees"),
//   protégés par le mot de passe commun.
//
// Règles (appliquées ici ET dans le JS) :
// - Une rencontre a un statut : a_venir | joue | forfait_adversaire |
//   forfait_nous | exempt. Seules les rencontres disputées (jouée ou
//   forfait) ont un score, comptent au classement et acceptent des
//   commentaires.
// - Notre ligne de classement est CALCULÉE depuis nos résultats.
// - "Déjà affronté" n'est plus stocké : calculé depuis les résultats.
// - Nombre de journées = taille de la poule (N-1 si pair, N si impair
//   avec un exempt), plus de limite fixe à 7.
require_once 'includes/auth.php';
$admin_page_active = 'competition';
verifierAccesAdmin('competition');
$pdo = getDB();

const STATUTS_RENCONTRE = ['a_venir', 'joue', 'forfait_adversaire', 'forfait_nous', 'exempt'];
const STATUTS_DISPUTES  = ['joue', 'forfait_adversaire', 'forfait_nous'];

/** Points FFTT : victoire 3, nul 2, défaite 1 (forfait 0). */
function calculerPoints(int $victoires, int $nuls, int $defaites): int
{
    return $victoires * 3 + $nuls * 2 + $defaites * 1;
}

/** Nombre de journées d'une poule de N clubs (exempt si N impair). */
function nbJourneesPoule(int $nbClubs): int
{
    if ($nbClubs < 2) return 0;
    return $nbClubs % 2 === 0 ? $nbClubs - 1 : $nbClubs;
}

/** Issue de NOTRE point de vue : 'victoires'|'nuls'|'defaites'|null (non comptée). */
function issueRencontre(array $r): ?string
{
    if ($r['statut'] === 'forfait_adversaire') return 'victoires';
    if ($r['statut'] === 'forfait_nous')       return null; // 0 point, aucune colonne
    if ($r['statut'] !== 'joue')               return null;
    $a = (int) $r['score_nous'];
    $b = (int) $r['score_adversaire'];
    return $a > $b ? 'victoires' : ($a === $b ? 'nuls' : 'defaites');
}

function mdpValide(): bool
{
    $mdp = trim($_POST['mdp_confirm'] ?? '');
    return defined('MDP_PUBLICATION_HASH') && password_verify($mdp, MDP_PUBLICATION_HASH);
}

/** Score saisi : entier >= 0, ou null si vide. */
function scoreOuNull($v): ?int
{
    if ($v === null || $v === '') return null;
    return max(0, (int) $v);
}

// ================================================================
// ACTIONS AJAX (POST)
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (!mdpValide()) {
        echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
        exit;
    }

    // ------------------------------------------------------------
    // RÉINITIALISATION DE SAISON : vide classement / résultats /
    // commentaires / divisions. Garde la liste des équipes.
    // ------------------------------------------------------------
    if ($_POST['action'] === 'reset_saison') {
        $pdo->beginTransaction();
        try {
            $pdo->exec('DELETE FROM competition_commentaires');
            $pdo->exec('DELETE FROM competition_resultats');
            $pdo->exec('DELETE FROM competition_classement');
            $pdo->exec('DELETE FROM competition_equipe_phase');
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => 'Erreur lors de la réinitialisation.']);
            exit;
        }
        echo json_encode(['ok' => true, 'msg' => 'Saison réinitialisée : équipes conservées, tout le reste a été vidé.']);
        exit;
    }

    // ------------------------------------------------------------
    // ÉQUIPES (ajout / modification / suppression + division par phase)
    // ------------------------------------------------------------
    if ($_POST['action'] === 'sauver_equipes') {
        $equipes          = json_decode($_POST['equipes'] ?? '[]', true) ?: [];
        $equipesSupprimer = json_decode($_POST['equipes_supprimer'] ?? '[]', true) ?: [];

        foreach ($equipes as $eq) {
            if (trim((string) ($eq['nom_interne'] ?? '')) === '' || trim((string) ($eq['nom_officiel'] ?? '')) === '') {
                echo json_encode(['ok' => false, 'msg' => 'Chaque équipe doit avoir un nom interne et un nom officiel.']);
                exit;
            }
        }

        $pdo->beginTransaction();
        try {
            foreach ($equipesSupprimer as $id) {
                $pdo->prepare('DELETE FROM competition_equipes WHERE id = ?')->execute([(int) $id]);
            }

            foreach ($equipes as $eq) {
                $id          = (int) ($eq['id'] ?? 0);
                $nomInterne  = trim((string) $eq['nom_interne']);
                $nomOfficiel = trim((string) $eq['nom_officiel']);
                $ordre       = (int) ($eq['ordre_affichage'] ?? 0);

                if ($id > 0) {
                    $pdo->prepare('UPDATE competition_equipes SET nom_interne=?, nom_officiel=?, ordre_affichage=? WHERE id=?')
                        ->execute([$nomInterne, $nomOfficiel, $ordre, $id]);
                } else {
                    $pdo->prepare('INSERT INTO competition_equipes (nom_interne, nom_officiel, ordre_affichage) VALUES (?,?,?)')
                        ->execute([$nomInterne, $nomOfficiel, $ordre]);
                    $id = (int) $pdo->lastInsertId();
                }

                foreach ([1, 2] as $phase) {
                    $cle = 'division_phase' . $phase;
                    if (array_key_exists($cle, $eq)) {
                        $pdo->prepare(
                            'INSERT INTO competition_equipe_phase (equipe_id, phase, division) VALUES (?,?,?)
                             ON DUPLICATE KEY UPDATE division = VALUES(division)'
                        )->execute([$id, $phase, trim((string) $eq[$cle])]);
                    }
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => "Erreur lors de l'enregistrement des équipes."]);
            exit;
        }

        echo json_encode(['ok' => true, 'msg' => 'Équipes enregistrées.']);
        exit;
    }

    // ------------------------------------------------------------
    // CLASSEMENT + RÉSULTATS + COMMENTAIRES + RÉGLAGES (groupé)
    // ------------------------------------------------------------
    if ($_POST['action'] === 'sauver_donnees') {
        $classementParGroupe   = json_decode($_POST['classement'] ?? '{}', true) ?: [];
        $resultats             = json_decode($_POST['resultats'] ?? '[]', true) ?: [];
        $resultatsSupprimer    = json_decode($_POST['resultats_supprimer'] ?? '[]', true) ?: [];
        $commentaires          = json_decode($_POST['commentaires'] ?? '[]', true) ?: [];
        $commentairesSupprimer = json_decode($_POST['commentaires_supprimer'] ?? '[]', true) ?: [];
        $reglages              = json_decode($_POST['reglages'] ?? '{}', true) ?: [];

        $erreurs = [];

        // --- Résultats normalisés + regroupés par équipe/phase ---
        $resultatsParGroupe = [];
        foreach ($resultats as &$r) {
            $r['equipe_id'] = (int) ($r['equipe_id'] ?? 0);
            $r['phase']     = (int) ($r['phase'] ?? 0);
            $r['journee']   = (int) ($r['journee'] ?? 0);
            $r['statut']    = (string) ($r['statut'] ?? '');
            $r['adversaire'] = trim((string) ($r['adversaire'] ?? ''));
            $r['score_nous']       = scoreOuNull($r['score_nous'] ?? null);
            $r['score_adversaire'] = scoreOuNull($r['score_adversaire'] ?? null);
            if (in_array($r['statut'], ['a_venir', 'exempt'], true)) {
                $r['score_nous'] = $r['score_adversaire'] = null;
            }
            if ($r['statut'] === 'exempt') $r['adversaire'] = '';
            $resultatsParGroupe[$r['equipe_id'] . '_' . $r['phase']][] = $r;
        }
        unset($r);

        // --- Validation classement ---
        foreach ($classementParGroupe as $cleGroupe => $lignes) {
            $maxMatchs = max(0, count($lignes) - 1);
            foreach ($lignes as $ligne) {
                if (trim((string) ($ligne['nom_club'] ?? '')) === '') {
                    $erreurs[] = 'Une ligne de classement a un nom de club vide.';
                }
                if (empty($ligne['est_notre_equipe'])) {
                    $total = (int) ($ligne['victoires'] ?? 0) + (int) ($ligne['nuls'] ?? 0) + (int) ($ligne['defaites'] ?? 0);
                    if ($total > $maxMatchs) {
                        $erreurs[] = '"' . $ligne['nom_club'] . "\" a plus de $maxMatchs rencontres (poule de " . count($lignes) . ' clubs).';
                    }
                }
            }
        }

        // --- Validation résultats ---
        $disputes = []; // "equipe_phase_journee" => true (rencontres qui acceptent des commentaires)
        foreach ($resultatsParGroupe as $cleGroupe => $liste) {
            $poule = $classementParGroupe[$cleGroupe] ?? [];
            $clubs = [];
            foreach ($poule as $l) {
                if (empty($l['est_notre_equipe'])) $clubs[] = trim((string) $l['nom_club']);
            }
            $nbJ = nbJourneesPoule(count($poule));
            $journeesVues = $adversairesVus = [];

            foreach ($liste as $r) {
                $j = $r['journee'];
                $lib = "Journée $j";
                if (!in_array($r['statut'], STATUTS_RENCONTRE, true)) { $erreurs[] = "$lib : statut inconnu."; continue; }
                if ($j < 1 || $j > $nbJ) { $erreurs[] = "$lib : hors calendrier (la poule compte $nbJ journées)."; }
                if (isset($journeesVues[$j])) { $erreurs[] = "$lib : saisie en double."; }
                $journeesVues[$j] = true;

                if ($r['statut'] === 'exempt') {
                    if (count($poule) % 2 === 0) $erreurs[] = "$lib : pas d'exempt dans une poule à nombre pair de clubs.";
                } elseif ($r['adversaire'] !== '') {
                    if (!in_array($r['adversaire'], $clubs, true)) $erreurs[] = "$lib : \"{$r['adversaire']}\" n'est pas dans la poule.";
                    if (isset($adversairesVus[$r['adversaire']])) $erreurs[] = "\"{$r['adversaire']}\" est affronté deux fois.";
                    $adversairesVus[$r['adversaire']] = true;
                } elseif ($r['statut'] !== 'a_venir') {
                    $erreurs[] = "$lib : adversaire manquant.";
                }

                if ($r['statut'] === 'joue' && ($r['score_nous'] === null || $r['score_adversaire'] === null)) {
                    $erreurs[] = "$lib : score manquant pour une rencontre jouée.";
                }
                if (in_array($r['statut'], STATUTS_DISPUTES, true)) {
                    $disputes[$cleGroupe . '_' . $j] = true;
                }
            }
        }

        // --- Validation commentaires : seulement sur une rencontre disputée ---
        foreach ($commentaires as $c) {
            $cle = (int) $c['equipe_id'] . '_' . (int) $c['phase'] . '_' . (int) $c['journee'];
            if (!isset($disputes[$cle])) {
                $erreurs[] = 'Journée ' . (int) $c['journee'] . ' : commentaire sur une rencontre non jouée.';
            }
            if (trim((string) ($c['texte'] ?? '')) === '') {
                $erreurs[] = 'Journée ' . (int) $c['journee'] . ' : commentaire sans texte.';
            }
        }

        // --- Validation réglages ---
        $phaseDefaut   = (string) ($reglages['phase_defaut'] ?? '1');
        $journeeDefaut = (string) ($reglages['journee_defaut'] ?? '');
        if (!in_array($phaseDefaut, ['1', '2'], true)) $erreurs[] = 'Phase par défaut invalide.';
        if ($journeeDefaut !== '' && !ctype_digit($journeeDefaut)) $erreurs[] = 'Journée par défaut invalide.';

        if ($erreurs) {
            echo json_encode(['ok' => false, 'msg' => implode(' ', array_unique($erreurs))]);
            exit;
        }

        $pdo->beginTransaction();
        try {
            // --- Résultats supprimés (avec leurs commentaires) ---
            foreach ($resultatsSupprimer as $id) {
                $stmt = $pdo->prepare('SELECT equipe_id, phase, journee FROM competition_resultats WHERE id = ?');
                $stmt->execute([(int) $id]);
                if ($old = $stmt->fetch()) {
                    $pdo->prepare('DELETE FROM competition_commentaires WHERE equipe_id=? AND phase=? AND journee=?')
                        ->execute([$old['equipe_id'], $old['phase'], $old['journee']]);
                }
                $pdo->prepare('DELETE FROM competition_resultats WHERE id = ?')->execute([(int) $id]);
            }

            // --- Résultats ajoutés / modifiés ---
            foreach (array_merge(...array_values($resultatsParGroupe ?: [[]])) as $r) {
                $id     = (int) ($r['id'] ?? 0);
                $params = [$r['equipe_id'], $r['phase'], $r['journee'], $r['statut'], $r['adversaire'], $r['score_nous'], $r['score_adversaire']];
                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE competition_resultats SET equipe_id=?, phase=?, journee=?, statut=?, adversaire=?, score_nous=?, score_adversaire=? WHERE id=?'
                    )->execute([...$params, $id]);
                } else {
                    $pdo->prepare(
                        'INSERT INTO competition_resultats (equipe_id, phase, journee, statut, adversaire, score_nous, score_adversaire) VALUES (?,?,?,?,?,?,?)'
                    )->execute($params);
                }
            }

            // --- Classement : remplacement complet par groupe (équipe + phase) ---
            // Notre ligne est recalculée depuis nos résultats (jamais saisie).
            foreach ($classementParGroupe as $cleGroupe => $lignes) {
                [$equipeId, $phase] = array_map('intval', explode('_', $cleGroupe));
                $nous = ['victoires' => 0, 'nuls' => 0, 'defaites' => 0];
                foreach ($resultatsParGroupe[$cleGroupe] ?? [] as $r) {
                    if ($issue = issueRencontre($r)) $nous[$issue]++;
                }

                $pdo->prepare('DELETE FROM competition_classement WHERE equipe_id = ? AND phase = ?')->execute([$equipeId, $phase]);
                $stmt = $pdo->prepare(
                    'INSERT INTO competition_classement (equipe_id, phase, place, nom_club, est_notre_equipe, points, victoires, nuls, defaites)
                     VALUES (?,?,?,?,?,?,?,?,?)'
                );
                foreach ($lignes as $i => $ligne) {
                    $estNous = !empty($ligne['est_notre_equipe']);
                    $v = $estNous ? $nous['victoires'] : (int) ($ligne['victoires'] ?? 0);
                    $n = $estNous ? $nous['nuls']      : (int) ($ligne['nuls'] ?? 0);
                    $d = $estNous ? $nous['defaites']  : (int) ($ligne['defaites'] ?? 0);
                    $stmt->execute([
                        $equipeId, $phase,
                        (int) ($ligne['place'] ?? ($i + 1)),
                        trim((string) $ligne['nom_club']),
                        $estNous ? 1 : 0,
                        calculerPoints($v, $n, $d),
                        $v, $n, $d,
                    ]);
                }
            }

            // --- Commentaires supprimés puis ajout/modif ---
            foreach ($commentairesSupprimer as $id) {
                $pdo->prepare('DELETE FROM competition_commentaires WHERE id = ?')->execute([(int) $id]);
            }
            foreach ($commentaires as $c) {
                $id     = (int) ($c['id'] ?? 0);
                $params = [(int) $c['equipe_id'], (int) $c['phase'], (int) $c['journee'], trim((string) $c['joueur']), trim((string) $c['texte'])];
                if ($id > 0) {
                    $pdo->prepare('UPDATE competition_commentaires SET equipe_id=?, phase=?, journee=?, joueur=?, texte=? WHERE id=?')
                        ->execute([...$params, $id]);
                } else {
                    $pdo->prepare('INSERT INTO competition_commentaires (equipe_id, phase, journee, joueur, texte) VALUES (?,?,?,?,?)')
                        ->execute($params);
                }
            }

            // --- Réglages d'affichage public ---
            sauverTexte($pdo, 'competition', 'competition_phase_defaut', $phaseDefaut, 'Phase affichée par défaut');
            sauverTexte($pdo, 'competition', 'competition_journee_defaut', $journeeDefaut, 'Journée affichée par défaut');

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => "Erreur lors de l'enregistrement."]);
            exit;
        }

        echo json_encode(['ok' => true, 'msg' => 'Classement, résultats et commentaires enregistrés.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Action inconnue.']);
    exit;
}

// ================================================================
// DONNÉES INITIALES (toute la base, volumes modestes)
// ================================================================
$equipes = $pdo->query('SELECT id, nom_interne, nom_officiel, ordre_affichage FROM competition_equipes ORDER BY ordre_affichage, id')->fetchAll();

$divisionsParEquipe = [];
foreach ($pdo->query('SELECT equipe_id, phase, division FROM competition_equipe_phase')->fetchAll() as $d) {
    $divisionsParEquipe[(int) $d['equipe_id']][(int) $d['phase']] = $d['division'];
}

$classementParGroupe = [];
foreach ($pdo->query('SELECT * FROM competition_classement ORDER BY equipe_id, phase, place, id')->fetchAll() as $l) {
    $classementParGroupe[$l['equipe_id'] . '_' . $l['phase']][] = [
        'place'            => (int) $l['place'],
        'nom_club'         => $l['nom_club'],
        'est_notre_equipe' => (bool) $l['est_notre_equipe'],
        'victoires'        => (int) $l['victoires'],
        'nuls'             => (int) $l['nuls'],
        'defaites'         => (int) $l['defaites'],
    ];
}

$resultatsBrut    = $pdo->query('SELECT id, equipe_id, phase, journee, statut, adversaire, score_nous, score_adversaire FROM competition_resultats ORDER BY equipe_id, phase, journee')->fetchAll();
$commentairesBrut = $pdo->query('SELECT id, equipe_id, phase, journee, joueur, texte FROM competition_commentaires ORDER BY equipe_id, phase, journee, id')->fetchAll();

$reglagesInit = [
    'phase_defaut'   => getTexteAdmin($pdo, 'competition_phase_defaut'),
    'journee_defaut' => getTexteAdmin($pdo, 'competition_journee_defaut'),
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Compétition — Admin CTT Brunoy</title>

  <!-- Favicons -->
  <link rel="icon" href="<?= SITE_URL ?>/metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="<?= SITE_URL ?>/metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="<?= SITE_URL ?>/metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="<?= SITE_URL ?>/metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="<?= SITE_URL ?>/metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Open+Sans:wght@400&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_commun.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_competition_gestion.css?v=3">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include 'includes/sidebar.php'; ?>

  <main class="admin-main comp-admin-main">
    <header class="admin-topbar">
      <h1>Compétition</h1>
    </header>

    <div class="admin-content">

      <nav class="cr-onglets" role="tablist">
        <button class="cr-onglet active" data-cible="onglet-equipes" type="button">Équipes</button>
        <button class="cr-onglet" data-cible="onglet-classement" type="button">Classement</button>
        <button class="cr-onglet" data-cible="onglet-resultats" type="button">Résultats &amp; Commentaires</button>
      </nav>

      <!-- ================================================
           ONGLET 1 — ÉQUIPES
           ================================================ -->
      <section id="onglet-equipes" class="cr-panneau">
        <p class="cr-aide">
          Les équipes engagées cette saison. La division peut être différente en phase 1 et phase 2
          (montée/descente) : renseigne les deux si tu les connais déjà, sinon laisse la phase 2 vide
          pour l'instant. <strong>Enregistre les équipes avant de passer aux onglets Classement /
          Résultats</strong> : une équipe tout juste ajoutée doit d'abord exister en base pour pouvoir
          lui associer un classement ou des résultats.
        </p>
        <div id="liste-equipes"></div>
        <div class="ed-btn-row comp-admin-actions">
          <button class="btn-outline" id="btn-ajouter-equipe" type="button">+ Ajouter une équipe</button>
          <button class="admin-btn-primaire" id="btn-enregistrer-equipes" type="button">Enregistrer les équipes</button>
        </div>
      </section>

      <!-- ================================================
           ONGLET 2 — CLASSEMENT
           ================================================ -->
      <section id="onglet-classement" class="cr-panneau" hidden>
        <div class="comp-admin-selecteur">
          <label>Équipe
            <select id="classement-select-equipe"></select>
          </label>
          <label>Phase
            <select id="classement-select-phase">
              <option value="1">Phase 1</option>
              <option value="2">Phase 2</option>
            </select>
          </label>
        </div>

        <p class="cr-aide">
          Recopie ici le classement officiel pour les <strong>autres clubs</strong> (Vic./Nul/Déf.).
          <strong>Notre ligne</strong> (surlignée) se calcule toute seule à partir de nos résultats.
          "Déjà affronté" se coche automatiquement dès qu'un résultat <em>joué</em> existe contre ce club.
          À égalité de points, utilise les flèches ▲▼ pour départager comme sur le classement officiel.
        </p>

        <div class="comp-admin-tableau-scroll" id="classement-tableau"></div>

        <div class="ed-btn-row" style="margin-top: 12px;">
          <button class="btn-outline" id="btn-ajouter-ligne-classement" type="button">+ Ajouter un club</button>
        </div>
      </section>

      <!-- ================================================
           ONGLET 3 — RÉSULTATS & COMMENTAIRES
           ================================================ -->
      <section id="onglet-resultats" class="cr-panneau" hidden>
        <div class="comp-admin-selecteur">
          <label>Équipe
            <select id="resultats-select-equipe"></select>
          </label>
          <label>Phase
            <select id="resultats-select-phase">
              <option value="1">Phase 1</option>
              <option value="2">Phase 2</option>
            </select>
          </label>
          <label>Journée
            <select id="resultats-select-journee"></select>
          </label>
        </div>

        <p class="cr-aide">
          Choisis l'adversaire et le statut de la rencontre. <strong>À venir</strong> : rencontre
          programmée, sans score. <strong>Jouée</strong> ou <strong>forfait</strong> : compte au
          classement et permet d'ajouter des commentaires. Chaque adversaire n'est proposé qu'une fois.
        </p>

        <div id="resultat-fiche"></div>

        <div class="comp-admin-reglages">
          <h2 class="cr-soustitre-champ">Affichage sur le site</h2>
          <div class="comp-admin-selecteur">
            <label>Phase affichée à l'ouverture
              <select id="reglage-phase-defaut">
                <option value="1">Phase 1</option>
                <option value="2">Phase 2</option>
              </select>
            </label>
            <label>Journée affichée à l'ouverture
              <select id="reglage-journee-defaut"></select>
            </label>
          </div>
        </div>
      </section>

      <!-- Barre de sauvegarde groupée : classement + résultats + commentaires -->
      <div class="cr-barre-enregistrer" id="barre-donnees" hidden>
        <button id="btn-reset-saison" class="admin-btn-danger" type="button">Réinitialiser la saison</button>
        <button id="btn-enregistrer-donnees" class="admin-btn-primaire" type="button">Enregistrer classement &amp; résultats</button>
      </div>

    </div>
  </main>
</div>

<div id="toast" class="toast" role="alert"></div>

<?php
$modaleMdpTitre  = "Confirmer l'action";
$modaleMdpTexte  = "Ce n'est pas ton mot de passe personnel de connexion : c'est le mot de passe <strong>commun</strong> de validation, partagé par toute l'équipe, à entrer pour enregistrer cette modification en base de données.";
$modaleMdpBouton = '✓ Confirmer';
include 'includes/modale_mdp.php';
?>

<script>
  window.SITE_URL = "<?= SITE_URL ?>";
  window.REGLAGES_INIT     = <?= json_encode($reglagesInit, JSON_UNESCAPED_UNICODE) ?>;
  window.EQUIPES_INIT      = <?= json_encode($equipes, JSON_UNESCAPED_UNICODE) ?>;
  window.DIVISIONS_INIT    = <?= json_encode($divisionsParEquipe, JSON_UNESCAPED_UNICODE) ?>;
  window.CLASSEMENT_INIT   = <?= json_encode($classementParGroupe, JSON_UNESCAPED_UNICODE) ?>;
  window.RESULTATS_INIT    = <?= json_encode($resultatsBrut, JSON_UNESCAPED_UNICODE) ?>;
  window.COMMENTAIRES_INIT = <?= json_encode($commentairesBrut, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_competition_gestion.js?v=2" defer></script>
</body>
</html>