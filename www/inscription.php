<?php
// inscription.php
$page_courante = 'inscription';
require_once 'config.php';
require_once 'includes/helpers.php';

$pdo = getDB();

$b = chargerBrouillon('inscription');

$masquerChrome = !empty($_GET['apercu']);

$intro_titre = getTexte($pdo, 'inscription_intro_titre', '', $b);
$intro_texte = getTexte($pdo, 'inscription_intro_texte', '', $b);

$documents_titre  = getTexte($pdo, 'inscription_documents_titre', 'L’inscription se fait en 4 étapes :', $b);
$documents_cartes = getTexteJson($pdo, 'inscription_documents_json', [], $b);
$documents_note   = getTexte($pdo, 'inscription_documents_note', '', $b);
$documents_cta_libelle = getTexte($pdo, 'inscription_documents_cta_libelle', '', $b);
$documents_cta_url     = getTexte($pdo, 'inscription_documents_cta_url', '', $b);

$tarifs_titre       = getTexte($pdo, 'inscription_tarifs_titre', '', $b);
$tarifs_lignes      = getTexteJson($pdo, 'inscription_tarifs_lignes_json', [], $b);
$tarifs_paragraphes = getTexteJson($pdo, 'inscription_tarifs_paragraphes_json', [], $b);

$paiement_titre       = getTexte($pdo, 'inscription_paiement_titre', '', $b);
$paiement_paragraphes = getTexteJson($pdo, 'inscription_paiement_paragraphes_json', [], $b);

$ordre_brut = getTexte($pdo, 'inscription_ordre_sections', '', $b);
$ordre_sections = array_values(array_filter(array_map('trim', explode(',', $ordre_brut))));
$ordre_sections = array_values(array_intersect($ordre_sections, ['documents', 'tarifs']));
if (count($ordre_sections) !== 2 || count(array_unique($ordre_sections)) !== 2) {
    $ordre_sections = ['documents', 'tarifs'];
}

/** Couleur/slug d'un profil médical, pour la pastille de sous-carte. */
function slugProfilMedical(string $profil): string
{
    $p = mb_strtolower($profil);
    if (str_contains($p, 'mineur'))                         return 'mineur';
    if (str_contains($p, '65') && str_contains($p, 'moins')) return 'majeur';
    if (str_contains($p, 'majeur'))                          return 'majeur';
    if (str_contains($p, '65'))                              return 'senior';
    if (str_contains($p, 'sympt'))                           return 'symptome';
    return 'autre';
}

function svgIcone(string $cle): string
{
    $icones = [
        'profil' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'medical' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.29 1.51 4.04 3 5.5l7 7Z"/></svg>',
        'formulaire' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>',
        'paiement' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>',
        'info' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><line x1="12" y1="11" x2="12" y2="16"/><circle cx="12" cy="8" r="0.6" fill="currentColor" stroke="none"/></svg>',
    ];
    return $icones[$cle] ?? $icones['info'];
}

function badgeCategorie(string $cat): string
{
    if ($cat === 'Jeune')  return 'badge-jeune';
    if ($cat === 'Adulte') return 'badge-adulte';
    return 'badge-autre';
}

function calculerRowspansTarifs(array $lignes): array
{
    $total = count($lignes);
    $spans = array_fill(0, $total, 0);
    $i = 0;
    while ($i < $total) {
        $cat = $lignes[$i]['categorie'];
        $j = $i;
        while ($j < $total && $lignes[$j]['categorie'] === $cat) $j++;
        $spans[$i] = $j - $i;
        $i = $j;
    }
    return $spans;
}
$tarifs_rowspans = calculerRowspansTarifs($tarifs_lignes);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>C.T.T.B — Inscription</title>
  <meta name="description" content="Inscription et réinscription au CTT Brunoy : documents à fournir, tarifs 2025-2026, modalités de paiement.">
  <link rel="canonical" href="https://ctt-brunoy.fr/inscription.php">

  <!-- Favicons -->
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative&family=Comfortaa:wght@300;700&family=Laila:wght@300&family=Montserrat:wght@400;600;700&family=Open+Sans:wght@300;400&family=Ysabeau+Infant:wght@700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="metadonnee/CSS/global.css">
  <link rel="stylesheet" href="metadonnee/CSS/nav.css">
  <link rel="stylesheet" href="metadonnee/CSS/footer.css">
  <link rel="stylesheet" href="metadonnee/CSS/inscription.css">
</head>
<body>
<div class="page-wrapper">

  <?php if ($b !== null): ?>
  <div class="bandeau-brouillon">Aperçu d'un brouillon non publié — visible uniquement par vous</div>
  <?php endif; ?>

  <?php if (!$masquerChrome): ?>
  <?php include 'includes/nav.php'; ?>
  <?php endif; ?>

  <main class="inscription-main">

    <section class="inscription-intro" aria-label="Présentation">
      <h1 class="inscription-titre"><?= e($intro_titre) ?></h1>
      <p class="inscription-texte"><?= e($intro_texte) ?></p>
    </section>

    <?php
    // Aplatit toutes les sections des cartes en une liste d'étapes ordonnées.
    $etapes = [];
    foreach ($documents_cartes as $carte) {
        foreach (($carte['sections'] ?? []) as $section) {
            $etapes[] = $section;
        }
    }
    $nb_etapes = count($etapes);
    ?>
    <?php ob_start(); ?>
    <section class="section-documents">
      <div class="timeline">

        <p class="timeline-titre"><?= e($documents_titre) ?></p>

        <ol class="etapes">
          <?php foreach ($etapes as $i => $section):
            $num       = $i + 1;
            $estMedic  = ($section['icone'] ?? '') === 'medical' || !empty($section['cas']);
            $estDernier = $i === $nb_etapes - 1;
          ?>
          <li class="etape<?= $estDernier ? ' etape--last' : '' ?>">
            <div class="etape-rail">
              <span class="etape-num"><?= $num ?></span>
            </div>

            <div class="etape-corps">
              <h3 class="etape-titre">
                <span class="etape-ico"><?= svgIcone($section['icone'] ?? 'info') ?></span>
                <?= e($section['titre'] ?? '') ?>
              </h3>

              <?php if ($estMedic && !empty($section['cas'])): ?>
              <div class="medic-cas">
                <?php foreach ($section['cas'] as $cas):
                  $slug = slugProfilMedical($cas['profil'] ?? '');
                ?>
                <div class="medic-carte medic-carte--<?= e($slug) ?>">
                  <p class="medic-profil"><?= e($cas['profil'] ?? '') ?></p>
                  <p class="medic-regle"><?= formaterRichTexte($cas['texte'] ?? '') ?></p>
                </div>
                <?php endforeach; ?>
              </div>
              <?php if (!empty($section['note'])): ?>
              <div class="medic-note"><?= formaterRichTexte($section['note']) ?></div>
              <?php endif; ?>

              <?php else: ?>
              <div class="etape-texte"><?= formaterRichTexte($section['texte'] ?? '') ?></div>
              <?php endif; ?>
            </div>
          </li>
          <?php endforeach; ?>
        </ol>

      </div>

      <?php if ($documents_note !== ''): ?>
      <p class="documents-note"><?= formaterRichTexte($documents_note) ?></p>
      <?php endif; ?>

      <?php if ($documents_cta_url !== '' && $documents_cta_libelle !== ''): ?>
      <div class="timeline-cta">
        <a href="<?= e($documents_cta_url) ?>" class="btn-cta-inscription" target="_blank" rel="noopener noreferrer">
          <?= e($documents_cta_libelle) ?>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
      </div>
      <?php endif; ?>
    </section>
    <?php $html_documents = ob_get_clean(); ?>

    <?php ob_start(); ?>
    <section class="section-tarifs" aria-label="Tarifs et modalités de paiement">

        <div class="tarifs-bloc">
          <h2><?= e($tarifs_titre) ?></h2>

          <div class="tarifs-tableau-scroll">
          <table class="table-tarifs">
            <thead>
              <tr>
                <th class="col-categorie">Personne</th>
                <th>Nos formules</th>
                <th class="montant">Montants*</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($tarifs_lignes as $idx => $ligne): ?>
              <tr>
                <?php if ($tarifs_rowspans[$idx] > 0): ?>
                <th scope="rowgroup" rowspan="<?= (int) $tarifs_rowspans[$idx] ?>" class="cellule-categorie <?= e(badgeCategorie($ligne['categorie'])) ?>"><?= e($ligne['categorie']) ?></th>
                <?php endif; ?>
                <td><?= e($ligne['libelle']) ?></td>
                <td class="montant"><?= e($ligne['montant']) ?>&nbsp;€</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          </div>

          <?php foreach ($tarifs_paragraphes as $p): ?>
          <p class="tarifs-criterium"><?= e($p) ?></p>
          <?php endforeach; ?>
        </div>

        <div class="carte-paiement">

          <div class="carte-paiement-titre">
            <h2><?= e($paiement_titre) ?></h2>
          </div>

          <div class="carte-paiement-texte">
            <?php foreach ($paiement_paragraphes as $p): ?>
            <p><?= e($p) ?></p>
            <?php endforeach; ?>
          </div>

          <div class="carte-paiement-bouton">
            <a href="https://www.fftt.com/assurance/" class="btn-paiement" target="_blank" rel="noopener noreferrer">
              Assurance liée à la licence
            </a>
          </div>

        </div>

    </section>
    <?php $html_tarifs = ob_get_clean(); ?>

    <?php
    $blocs_html = ['documents' => $html_documents, 'tarifs' => $html_tarifs];
    foreach ($ordre_sections as $section) echo $blocs_html[$section] ?? '';
    ?>

  </main>
</div>

<?php if (!$masquerChrome): ?>
<?php include 'includes/footer.php'; ?>
<?php endif; ?>

<script src="metadonnee/JS/nav.js"></script>

</body>
</html>