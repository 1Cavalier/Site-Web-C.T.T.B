<?php
// includes/footer.php — Pied de page commun aux pages publiques :
// coordonnées, réseaux sociaux, sponsors actifs (table `sponsors`) et
// liens légaux. Ouvre sa propre connexion via getDB() (config.php).
$annee_debut    = 2023;
$annee_courante = (int) date('Y');
$annee_display  = ($annee_courante > $annee_debut)
    ? $annee_debut . '–' . $annee_courante
    : (string) $annee_debut;

// Sponsors — depuis la BDD
$pdo_footer = getDB();
$sponsors_footer = $pdo_footer->query('SELECT nom, site_web FROM sponsors WHERE actif = 1 ORDER BY ordre_affichage')->fetchAll();
$sponsors = array_map(fn($s) => ['nom' => $s['nom'], 'url' => $s['site_web'] ?: '#'], $sponsors_footer);
?>

<footer class="footer" role="contentinfo">
  <div class="footer-inner container">

    <!-- COL 1 : Réseaux sociaux -->
    <div class="footer-col">
      <p class="footer-bloc-titre">Suivez-nous</p>
      <div class="footer-reseaux">

        <a href="https://www.instagram.com/ctt.brunoy/"
           target="_blank" rel="noopener noreferrer"
           class="footer-rs" aria-label="Instagram CTT Brunoy">
          <span class="footer-rs-icone">
            <img src="metadonnee/Image/Icones/instagram.png"
                 alt="Instagram" width="56" height="56" loading="lazy">
          </span>
          <span class="footer-rs-nom">ctt-brunoy</span>
        </a>

        <a href="https://www.facebook.com/profile.php?id=61551221637319"
           target="_blank" rel="noopener noreferrer"
           class="footer-rs" aria-label="Facebook CTT Brunoy">
          <span class="footer-rs-icone">
            <img src="metadonnee/Image/Icones/facebook.png"
                 alt="Facebook" width="56" height="56" loading="lazy">
          </span>
          <span class="footer-rs-nom">CTT Brunoy</span>
        </a>

        <a href="https://www.youtube.com/@CTTB-Comp%C3%A9tition"
           target="_blank" rel="noopener noreferrer"
           class="footer-rs" aria-label="YouTube CTTB Compétition">
          <span class="footer-rs-icone">
            <img src="metadonnee/Image/Icones/youtube.png"
                 alt="YouTube" width="56" height="56" loading="lazy">
          </span>
          <span class="footer-rs-nom">CTTB Compétition</span>
        </a>

      </div>
    </div>

    <!-- Séparateur -->
    <div class="footer-sep" aria-hidden="true"></div>

    <!-- COL 2 : Informations -->
    <div class="footer-col">
      <p class="footer-bloc-titre">Informations</p>
      <ul class="footer-liens-liste">
        <li><a href="mention-legale.php">Mentions légales</a></li>
        <li><a href="politique-confidentialite.php">Politique de confidentialité</a></li>
        <li><a href="admin/login.php" class="footer-admin-link">Administration</a></li>
      </ul>
    </div>

    <!-- Séparateur -->
    <div class="footer-sep" aria-hidden="true"></div>

    <!-- COL 3 : Sponsors -->
    <div class="footer-col footer-col--sponsors">
      <p class="footer-bloc-titre">Nos Partenaires &amp; Sponsors</p>
      <ul class="footer-sponsors-liste">
        <?php foreach ($sponsors as $s) : ?>
        <li>
          <a href="<?= htmlspecialchars($s['url']) ?>"
             <?= $s['url'] !== '#' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
            <?= htmlspecialchars($s['nom']) ?>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

  </div>

  <!-- Copyright -->
  <div class="footer-bottom">
    <p>Tous droits réservés &copy; <?= $annee_display ?> &mdash; Club de Tennis de Table de Brunoy</p>
  </div>

</footer>

<button class="scroll-top" id="scrollTop" aria-label="Retour en haut de page" hidden>▲</button>