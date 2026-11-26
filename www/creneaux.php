<?php
// creneaux.php — Page publique des créneaux d'entraînement
$page_courante = 'creneaux';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

// --- Aperçu de brouillon (admin uniquement, via ?brouillon=1) -----
// N'affecte jamais les visiteurs normaux : nécessite une session admin active
// ET un brouillon préparé depuis admin/Page/textes_creneaux.php.
$b = chargerBrouillon('creneaux');

// --- Mode aperçu (admin) : masque le nav et le footer, inutiles dans l'iframe ---
$masquerChrome = !empty($_GET['apercu']);

// --- Textes éditables (admin > Créneaux), aucune valeur par défaut ---
$texte_titre              = getTexte($pdo, 'creneaux_titre', '', $b);
$texte_intro_paragraphes  = getParagraphesNumerotes($pdo, 'creneaux_intro_p', $b);
$fichier_horaire          = getTexte($pdo, 'creneaux_fichier_horaire', '', $b);

// --- Encadrants --------------------------------------------------
// Stockés en JSON dans textes (cle = 'creneaux_encadrants'), et non
// plus dans une table dédiée (supprimée lors du nettoyage de la BDD).
// Placeholder visuel (pas un contenu éditable) si une fiche n'a pas de photo.
const PHOTO_ENCADRANT_DEFAUT = 'metadonnee/Image/Officiels/Encadrants.png';

if ($b !== null && isset($b['encadrants'])) {
    $encadrants = array_values(array_filter($b['encadrants'], fn($e) => !empty($e['actif'])));
} else {
    $encadrants = array_values(array_filter(
        getTexteJson($pdo, 'creneaux_encadrants', []),
        fn($e) => !empty($e['actif'])
    ));
}
usort($encadrants, fn($a, $c) => ($a['ordre'] ?? 0) <=> ($c['ordre'] ?? 0));

// --- Créneaux ------------------------------------------------------
if ($b !== null && isset($b['creneaux'])) {
    $creneaux = array_values(array_filter($b['creneaux'], fn($c) => !empty($c['actif'])));
    usort($creneaux, fn($a, $c) => ($a['ordre'] ?? 0) <=> ($c['ordre'] ?? 0));
} else {
    $creneaux = $pdo->query(
        'SELECT * FROM creneaux WHERE actif = 1 ORDER BY ordre, id'
    )->fetchAll();
}

/**
 * Calcule, pour une liste de créneaux triée, les "rowspan" des
 * colonnes Jour et Encadrement à partir des valeurs identiques
 * consécutives. Permet à l'admin de simplement ajouter des lignes
 * sans jamais avoir à gérer de fusion de cellules manuellement.
 *
 * @return array{0: int[], 1: int[], 2: int[]} [$jourSpans, $encSpans, $bande]
 */
function calculerFusions(array $lignes): array
{
    $total     = count($lignes);
    $jourSpans = array_fill(0, $total, 0);
    $encSpans  = array_fill(0, $total, 0);
    $bande     = array_fill(0, $total, 0);

    $bandeCourante = 0;
    $i = 0;
    while ($i < $total) {
        $jourActuel = $lignes[$i]['jour'];
        $j = $i;
        while ($j < $total && $lignes[$j]['jour'] === $jourActuel) {
            $j++;
        }
        $jourSpans[$i] = $j - $i;
        for ($k = $i; $k < $j; $k++) {
            $bande[$k] = $bandeCourante % 2;
        }

        // Sous-groupes "Encadrement" à l'intérieur du jour
        $k = $i;
        while ($k < $j) {
            $encActuel = $lignes[$k]['encadrant'];
            $l = $k;
            while ($l < $j && $lignes[$l]['encadrant'] === $encActuel) {
                $l++;
            }
            $encSpans[$k] = $l - $k;
            $k = $l;
        }

        $bandeCourante++;
        $i = $j;
    }

    return [$jourSpans, $encSpans, $bande];
}

/** Formate une heure SQL "19:00:00" en notation française "19h00" */
function formaterHeure(string $heureSql): string
{
    [$h, $m] = explode(':', $heureSql);
    return sprintf('%02dh%02d', (int) $h, (int) $m);
}

[$jourSpans, $encSpans, $bande] = calculerFusions($creneaux);

// Regroupement par jour pour la version mobile (cartes empilées)
$joursMobile = [];
foreach ($creneaux as $c) {
    $joursMobile[$c['jour']][] = $c;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>C.T.T.B — Créneaux</title>

  <!-- Favicons -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <!-- SEO -->
  <meta name="description" content="Horaires des créneaux d'entraînement du Club de Tennis de Table de Brunoy : jeunes, adultes, loisir et compétition.">
  <link rel="canonical" href="https://ctt-brunoy.fr/creneaux.php">
  <meta property="og:title" content="Créneaux — Club de Tennis de Table de Brunoy">
  <meta property="og:description" content="Horaires des créneaux d'entraînement du CTT Brunoy.">
  <meta property="og:url" content="https://ctt-brunoy.fr/creneaux.php">
  <meta property="og:type" content="website">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <!-- CSS -->
  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/creneaux.css?v=4">
</head>
<body>
<div class="page-wrapper page-creneaux">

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
    <section class="creneaux-intro container" aria-label="Présentation des créneaux">
      <h1 class="creneaux-titre"><?= e($texte_titre) ?></h1>
      <?php foreach ($texte_intro_paragraphes as $p): ?>
      <p class="creneaux-texte"><?= e($p) ?></p>
      <?php endforeach; ?>
    </section>

    <!-- ====================================================
         CONTENU : encadrants + tableau
         ==================================================== -->
    <section class="creneaux-grid container" aria-label="Encadrants et horaires">

      <!-- Colonne gauche : encadrants -->
      <aside class="creneaux-encadrants" aria-labelledby="encadrants-titre">
        <h2 id="encadrants-titre" class="creneaux-soustitre">Nos encadrants</h2>

        <ul class="liste-encadrants" role="list">
          <?php foreach ($encadrants as $enc): ?>
          <li class="carte-encadrant">
            <img src="<?= e($enc['photo'] ?: PHOTO_ENCADRANT_DEFAUT) ?>"
                 alt="<?= e($enc['prenom'] . ' ' . $enc['nom']) ?>"
                 width="56" height="56" loading="lazy">
            <div class="carte-encadrant-texte">
              <span class="carte-encadrant-nom"><?= e($enc['prenom']) ?> <strong><?= e($enc['nom']) ?></strong></span>
              <span class="carte-encadrant-role"><?= e($enc['role']) ?></span>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>

        <?php if ($fichier_horaire !== ''): ?>
        <a class="carte-telechargement" href="<?= e($fichier_horaire) ?>" download>
          <span class="carte-telechargement-icone" aria-hidden="true">&#8595;</span>
          <span>
            <strong>Télécharger les horaires</strong>
            <small>Format image / PDF</small>
          </span>
        </a>
        <?php endif; ?>
      </aside>

      <!-- Colonne droite : tableau (desktop / tablette) -->
      <div class="creneaux-tableau-conteneur">
        <table class="creneaux-tableau">
          <thead>
            <tr>
              <th scope="col">Jour</th>
              <th scope="col">Public concerné</th>
              <th scope="col">Horaires</th>
              <th scope="col" class="col-encadrement">Encadrement</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($creneaux as $idx => $c): ?>
            <tr class="<?= $bande[$idx] === 0 ? 'bande-a' : 'bande-b' ?>">
              <?php if ($jourSpans[$idx] > 0): ?>
                <th scope="rowgroup" rowspan="<?= $jourSpans[$idx] ?>" class="cellule-jour"><?= e($c['jour']) ?></th>
              <?php endif; ?>
              <td><?= e($c['public_concerne']) ?></td>
              <td class="cellule-horaire"><?= formaterHeure($c['heure_debut']) ?> – <?= formaterHeure($c['heure_fin']) ?></td>
              <?php if ($encSpans[$idx] > 0): ?>
                <td rowspan="<?= $encSpans[$idx] ?>" class="cellule-encadrement col-encadrement"><?= e($c['encadrant']) ?></td>
              <?php endif; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <!-- Version mobile : cartes empilées par jour -->
        <div class="creneaux-mobile" role="list">
          <?php foreach ($joursMobile as $jour => $lignesJour): ?>
          <div class="creneaux-mobile-jour" role="listitem">
            <h3 class="creneaux-mobile-titre"><?= e($jour) ?></h3>
            <?php foreach ($lignesJour as $c): ?>
            <div class="creneaux-mobile-ligne">
              <p class="creneaux-mobile-public"><?= e($c['public_concerne']) ?></p>
              <p class="creneaux-mobile-horaire"><?= formaterHeure($c['heure_debut']) ?> – <?= formaterHeure($c['heure_fin']) ?></p>
              <p class="creneaux-mobile-encadrant">Encadré par <?= e($c['encadrant']) ?></p>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

    </section>

  </main>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/footer.php'; ?>
  <?php endif; ?>

</div>
<script src="metadonnee/JS/nav.js"></script>
</body>
</html>