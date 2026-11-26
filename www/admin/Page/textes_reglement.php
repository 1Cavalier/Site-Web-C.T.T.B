<?php
// admin/Page/textes_reglement.php
require_once '../includes/auth.php';
$admin_page_active = 'textes';

$pdo = getDB();

// ====================================================================
//  FONCTIONS DIFF
// ====================================================================

/**
 * Diff mot à mot entre deux textes.
 * Retourne du HTML avec <del> (supprimé) et <ins> (ajouté).
 */
function diffMots(string $ancien, string $nouveau): string
{
    $ancien  = trim($ancien);
    $nouveau = trim($nouveau);
    if ($ancien === $nouveau) return htmlspecialchars($nouveau, ENT_QUOTES, 'UTF-8');
    if ($ancien === '') return '<ins>' . htmlspecialchars($nouveau, ENT_QUOTES, 'UTF-8') . '</ins>';
    if ($nouveau === '') return '<del>' . htmlspecialchars($ancien, ENT_QUOTES, 'UTF-8') . '</del>';

    // Tokenisation : mots + espaces conservés
    $tA = preg_split('/(\s+)/', $ancien, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    $tB = preg_split('/(\s+)/', $nouveau, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    $n  = count($tA);
    $m  = count($tB);

    // Sécurité : texte trop long → affichage simple
    if ($n * $m > 40000) {
        return '<del>' . htmlspecialchars($ancien, ENT_QUOTES, 'UTF-8') . '</del>'
             . ' <ins>' . htmlspecialchars($nouveau, ENT_QUOTES, 'UTF-8') . '</ins>';
    }

    // Matrice LCS
    $lcs = [];
    for ($i = 0; $i <= $n; $i++) $lcs[$i] = array_fill(0, $m + 1, 0);
    for ($i = 1; $i <= $n; $i++) {
        for ($j = 1; $j <= $m; $j++) {
            $lcs[$i][$j] = $tA[$i-1] === $tB[$j-1]
                ? $lcs[$i-1][$j-1] + 1
                : max($lcs[$i-1][$j], $lcs[$i][$j-1]);
        }
    }

    // Reconstruction des opérations
    $ops = [];
    $i = $n; $j = $m;
    while ($i > 0 || $j > 0) {
        if ($i > 0 && $j > 0 && $tA[$i-1] === $tB[$j-1]) {
            array_unshift($ops, ['=', $tA[$i-1]]); $i--; $j--;
        } elseif ($j > 0 && ($i === 0 || $lcs[$i][$j-1] >= $lcs[$i-1][$j])) {
            array_unshift($ops, ['+', $tB[$j-1]]); $j--;
        } else {
            array_unshift($ops, ['-', $tA[$i-1]]); $i--;
        }
    }

    // Construction HTML (groupement des tokens consécutifs de même type)
    $html = '';
    $curType = null;
    $curVal  = '';
    $flush   = function (string $type, string $val) use (&$html): void {
        $v = htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
        if ($type === '=') $html .= $v;
        elseif ($type === '+') $html .= '<ins>' . $v . '</ins>';
        else                   $html .= '<del>' . $v . '</del>';
    };
    foreach ($ops as [$type, $val]) {
        if ($type !== $curType) {
            if ($curType !== null) $flush($curType, $curVal);
            $curType = $type; $curVal = $val;
        } else {
            $curVal .= $val;
        }
    }
    if ($curType !== null) $flush($curType, $curVal);

    return $html;
}

/**
 * Diff au niveau des paragraphes entre deux tableaux de chaînes.
 * Paragraphes identiques → ignorés (seules les différences sont affichées).
 * Paragraphes modifiés → diff mot à mot.
 */
function diffParagraphes(array $anciens, array $nouveaux): string
{
    $n = count($anciens);
    $m = count($nouveaux);

    // LCS au niveau paragraphe (sur texte normalisé)
    $lcs = [];
    for ($i = 0; $i <= $n; $i++) $lcs[$i] = array_fill(0, $m + 1, 0);
    for ($i = 1; $i <= $n; $i++) {
        for ($j = 1; $j <= $m; $j++) {
            $lcs[$i][$j] = trim($anciens[$i-1]) === trim($nouveaux[$j-1])
                ? $lcs[$i-1][$j-1] + 1
                : max($lcs[$i-1][$j], $lcs[$i][$j-1]);
        }
    }

    // Reconstruction
    $ops = [];
    $i = $n; $j = $m;
    while ($i > 0 || $j > 0) {
        if ($i > 0 && $j > 0 && trim($anciens[$i-1]) === trim($nouveaux[$j-1])) {
            $i--; $j--; // paragraphe identique → on ignore
        } elseif ($j > 0 && ($i === 0 || $lcs[$i][$j-1] >= $lcs[$i-1][$j])) {
            array_unshift($ops, ['+', $j-1]); $j--;
        } else {
            array_unshift($ops, ['-', $i-1]); $i--;
        }
    }

    if (empty($ops)) return '<em style="color:var(--gris-texte)">Aucune modification de contenu détectée.</em>';

    // Regrouper les suppressions et ajouts contigus pour détecter les modifications
    $html  = '';
    $iOp   = 0;
    $total = count($ops);
    while ($iOp < $total) {
        $op = $ops[$iOp];
        // Un del suivi d'un add → modification : diff mot à mot
        if ($op[0] === '-' && isset($ops[$iOp+1]) && $ops[$iOp+1][0] === '+') {
            $html .= '<p class="diff-modif">' . diffMots($anciens[$op[1]], $nouveaux[$ops[$iOp+1][1]]) . '</p>';
            $iOp += 2;
        } elseif ($op[0] === '-') {
            $html .= '<p class="diff-del"><del>' . htmlspecialchars($anciens[$op[1]], ENT_QUOTES, 'UTF-8') . '</del></p>';
            $iOp++;
        } else {
            $html .= '<p class="diff-add"><ins>' . htmlspecialchars($nouveaux[$op[1]], ENT_QUOTES, 'UTF-8') . '</ins></p>';
            $iOp++;
        }
    }
    return $html;
}

/**
 * Libellé lisible pour une clé de texte.
 * Utilise le titre de section depuis la BDD si disponible.
 */
function labelCle(string $cle, PDO $pdo): string
{
    if ($cle === 'reglement_intro_titre') return 'Titre de la page';
    if ($cle === 'reglement_intro_texte') return 'Texte d\'introduction';
    if (preg_match('/^reglement_section_(\d+)_titre$/', $cle, $m)) {
        $titre = getTexteAdmin($pdo, "reglement_section_{$m[1]}_titre", "Section {$m[1]}");
        return ($titre ?: "Section {$m[1]}") . ' — Titre';
    }
    if (preg_match('/^reglement_section_(\d+)_paragraphes$/', $cle, $m)) {
        $titre = getTexteAdmin($pdo, "reglement_section_{$m[1]}_titre", "Section {$m[1]}");
        return ($titre ?: "Section {$m[1]}") . ' — Paragraphes';
    }
    return $cle;
}

// ====================================================================
//  HELPERS
// ====================================================================
function sauverTexteReglement(PDO $pdo, string $cle, string $contenu): void
{
    sauverTexte($pdo, 'reglement', $cle, $contenu);
}

function texteAutoriseReglement(string $cle): bool
{
    if (in_array($cle, [
        'reglement_intro_titre', 'reglement_intro_texte',
        'reglement_date_modif', 'reglement_changelog',
    ], true)) return true;
    return (bool) preg_match('/^reglement_section_[1-7]_(icone|titre|paragraphes)$/', $cle);
}

// ====================================================================
//  ACTIONS AJAX (POST)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        switch ($_POST['action']) {

            case 'brouillon': {
                $_SESSION['reglement_brouillon'] = [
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

                // Clés de texte suivies pour le diff (icônes exclues)
                $clesTexte = ['reglement_intro_titre', 'reglement_intro_texte'];
                for ($n = 1; $n <= 7; $n++) {
                    $clesTexte[] = "reglement_section_{$n}_titre";
                    $clesTexte[] = "reglement_section_{$n}_paragraphes";
                }

                // --- Génération du diff ---
                $entreesDiff = [];
                foreach ($clesTexte as $cle) {
                    if (!isset($textes[$cle])) continue;
                    $ancien  = getTexteAdmin($pdo, $cle, '');
                    $nouveau = trim((string) $textes[$cle]);

                    // Normalisation pour comparaison
                    $ancienNorm  = trim($ancien);
                    $nouveauNorm = $nouveau;
                    if ($ancienNorm === $nouveauNorm) continue; // pas de changement

                    $label = labelCle($cle, $pdo);

                    if (str_ends_with($cle, '_paragraphes')) {
                        $ancPar  = json_decode($ancien, true) ?: [];
                        $nouvPar = json_decode($nouveau, true) ?: [];
                        $diffHtml = diffParagraphes($ancPar, $nouvPar);
                    } else {
                        $diffHtml = diffMots($ancien, $nouveau);
                    }

                    $entreesDiff[] = '<li>'
                        . '<strong>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</strong>'
                        . '<div class="diff-contenu">' . $diffHtml . '</div>'
                        . '</li>';
                }

                $pdo->beginTransaction();
                try {
                    // Sauvegarde des textes modifiés
                    foreach ($textes as $cle => $contenu) {
                        if (!texteAutoriseReglement($cle)) continue;
                        if (in_array($cle, ['reglement_date_modif', 'reglement_changelog'], true)) continue;
                        sauverTexteReglement($pdo, $cle, (string) $contenu);
                    }

                    // Mise à jour du changelog et de la date si des changements détectés
                    if (!empty($entreesDiff)) {
                        $date = date('d/m/Y');
                        $ancienChangelog = getTexteAdmin($pdo, 'reglement_changelog', '');

                        $nouvelleEntree = '<div class="changelog-entree">'
                            . '<p class="changelog-date">' . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . '</p>'
                            . '<ul class="changelog-liste">' . implode('', $entreesDiff) . '</ul>'
                            . '</div>';

                        $nouveauChangelog = $nouvelleEntree
                            . ($ancienChangelog !== '' ? "\n" . $ancienChangelog : '');

                        sauverTexteReglement($pdo, 'reglement_date_modif', $date);
                        sauverTexteReglement($pdo, 'reglement_changelog', $nouveauChangelog);
                    }

                    $pdo->commit();
                    unset($_SESSION['reglement_brouillon']);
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
//  DONNÉES POUR L'AFFICHAGE INITIAL
// ====================================================================
$v_intro_titre = getTexteAdmin($pdo, 'reglement_intro_titre', '');
$v_intro_texte = getTexteAdmin($pdo, 'reglement_intro_texte', '');

$sections = [];
for ($n = 1; $n <= 7; $n++) {
    $sections[] = [
        'n'           => $n,
        'icone'       => getTexteAdmin($pdo, "reglement_section_{$n}_icone", ''),
        'titre'       => getTexteAdmin($pdo, "reglement_section_{$n}_titre", ''),
        'paragraphes' => getTexteAdminJson($pdo, "reglement_section_{$n}_paragraphes", []),
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Règlement intérieur_Texte — Admin CTT Brunoy</title>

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
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_reglement.css?v=3">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Règlement intérieur</h1>
      <p></p>
    </header>

    <div class="cr-layout">
    <div class="cr-edition">

    <nav class="cr-onglets" role="tablist">
      <button class="cr-onglet active" data-cible="onglet-intro"    type="button">Texte de la page</button>
      <button class="cr-onglet"        data-cible="onglet-sections" type="button">Sections</button>
    </nav>

    <section id="onglet-intro" class="cr-panneau">

      <div class="cr-champ" data-cle="reglement_intro_titre">
        <label for="champ-intro-titre">Titre de la page</label>
        <input type="text" id="champ-intro-titre" value="<?= e($v_intro_titre) ?>">
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte"
                  data-cle="reglement_intro_titre" data-source="champ-intro-titre" type="button">✓ Valider</button>
        </div>
      </div>

      <div class="cr-champ" data-cle="reglement_intro_texte">
        <label for="champ-intro-texte">Texte d'introduction</label>
        <textarea id="champ-intro-texte" rows="5"><?= e($v_intro_texte) ?></textarea>
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte"
                  data-cle="reglement_intro_texte" data-source="champ-intro-texte" type="button">✓ Valider</button>
        </div>
      </div>

    </section>

    <section id="onglet-sections" class="cr-panneau" hidden>

      <div class="reg-section-nav">
        <label class="reg-section-label" for="select-section">Section à modifier</label>
        <select class="reg-admin-select" id="select-section">
          <?php foreach ($sections as $s): ?>
          <option value="<?= $s['n'] ?>"><?= e($s['icone'] . ' ' . $s['titre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="reg-ligne-meta">
        <div class="cr-champ reg-champ-icone">
          <label for="section-icone">Icône</label>
          <input class="cr-input-icone" type="text" id="section-icone" maxlength="4" placeholder="§">
          <div class="ed-btn-row">
            <button class="admin-btn-primaire" data-action="valider-icone" type="button">✓ Valider</button>
          </div>
        </div>
        <div class="cr-champ reg-champ-titre">
          <label for="section-titre">Titre de la section</label>
          <input type="text" id="section-titre">
          <div class="ed-btn-row">
            <button class="admin-btn-primaire" data-action="valider-titre" type="button">✓ Valider</button>
          </div>
        </div>
      </div>

      <div class="cr-champ">
        <label class="cr-soustitre-champ">Paragraphes de la section</label>
        <p class="cr-aide">Modifiez, supprimez ou ajoutez des paragraphes puis cliquez sur « Valider les paragraphes ».</p>
        <div id="liste-paragraphes"></div>
        <button class="ed-btn-add" id="btn-ajouter-paragraphe" type="button">+ Ajouter un paragraphe</button>
        <div class="ed-btn-row" style="margin-top: var(--espace-sm)">
          <button class="admin-btn-primaire" data-action="valider-paragraphes" type="button">✓ Valider les paragraphes</button>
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
      <iframe id="apercu-reglement"
              src="<?= SITE_URL ?>/reglement.php?apercu=1&brouillon=1"
              title="Aperçu règlement intérieur"></iframe>
    </div>

    </div>

  </main>
</div>

<?php include '../includes/modale_mdp.php'; ?>

<div id="toast" class="toast" role="alert"></div>

<script>
  window.SITE_URL      = "<?= SITE_URL ?>";
  window.SECTIONS_INIT = <?= json_encode($sections, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_reglement.js?v=3" defer></script>
</body>
</html>