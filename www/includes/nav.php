<?php
// includes/nav.php — Barre de navigation commune aux pages publiques.
// $page_courante (défini par la page appelante) sert à marquer le lien
// actif. Comportement mobile géré par metadonnee/JS/nav.js.
?>
<?php if (!isset($page_courante)) { $page_courante = ''; } ?>
<nav class="nav-principale" role="navigation" aria-label="Menu principal">
  <button class="burger" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="menu-principal">
    <span class="burger-bar"></span>
    <span class="burger-bar"></span>
    <span class="burger-bar"></span>
  </button>
  <div class="nav-overlay" id="nav-overlay" aria-hidden="true"></div>
  <ul class="menu" id="menu-principal" role="list">
    <li class="menu-header" aria-hidden="true">
      <button class="menu-close" aria-label="Fermer le menu">&#10005;</button>
    </li>
    <li>
      <a href="index.php"
         <?php if ($page_courante === 'accueil') echo 'aria-current="page"'; ?>>
        Accueil
      </a>
    </li>
    <li class="has-submenu">
      <button class="menu-label" aria-expanded="false" aria-haspopup="true">
        Actualité <span class="chevron" aria-hidden="true">&#9658;</span>
      </button>
      <ul class="sous-menu" role="list">
        <li><a href="evenements.php"
               <?php if ($page_courante === 'evenements') echo 'aria-current="page"'; ?>>Événements</a></li>
        <li><a href="competition.php"
               <?php if ($page_courante === 'competition') echo 'aria-current="page"'; ?>>Compétition</a></li>
        <li><a href="calendrier.php"
               <?php if ($page_courante === 'calendrier') echo 'aria-current="page"'; ?>>Calendrier</a></li>
      </ul>
    </li>
    <li class="has-submenu">
      <button class="menu-label" aria-expanded="false" aria-haspopup="true">
        Espace Membres <span class="chevron" aria-hidden="true">&#9658;</span>
      </button>
      <ul class="sous-menu" role="list">
        <li><a href="creneaux.php"
               <?php if ($page_courante === 'creneaux') echo 'aria-current="page"'; ?>>Créneaux</a></li>
        <li><a href="inscription.php"
               <?php if ($page_courante === 'inscription') echo 'aria-current="page"'; ?>>Inscription</a></li>
        <li><a href="boutique.php"
               <?php if ($page_courante === 'boutique') echo 'aria-current="page"'; ?>>Boutique</a></li>
        <li><a href="reglement.php"
               <?php if ($page_courante === 'reglement') echo 'aria-current="page"'; ?>>Règlement Intérieur</a></li>
      </ul>
    </li>
    <li>
      <a href="galerie.php"
         <?php if ($page_courante === 'galerie') echo 'aria-current="page"'; ?>>Galeries Photos</a>
    </li>
    <li>
      <a href="contact.php"
         <?php if ($page_courante === 'contact') echo 'aria-current="page"'; ?>>Contact</a>
    </li>
  </ul>
</nav>