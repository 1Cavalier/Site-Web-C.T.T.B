<?php
// admin/includes/sidebar.php
// Barre latérale commune à TOUTES les pages admin (remplace 10 copies
// quasi identiques). À inclure après admin/includes/auth.php (fournit
// $admin_login) et après avoir défini $admin_page_active à l'une des
// valeurs : 'dashboard' | 'textes' | 'sponsors' | 'galerie' | 'articles'
// | 'calendrier' | 'competition' | 'evenements' | 'reseaux'. Non défini
// = aucun lien actif.
$admin_page_active = $admin_page_active ?? '';

function lienActifAdmin(string $cle, string $actif): string
{
    return $cle === $actif ? ' active' : '';
}
?>
<aside class="admin-sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="sidebar-header-left">
      <img src="<?= SITE_URL ?>/metadonnee/Image/Officiels/Logo_48p.png" alt="Logo" width="36">
      <span class="sidebar-label">CTT Brunoy</span>
    </div>
    <button class="sidebar-toggle" id="sidebar-toggle" title="Réduire">‹</button>
  </div>
  <nav class="sidebar-nav">
    <a href="<?= SITE_URL ?>/admin/index.php" class="sidebar-link<?= lienActifAdmin('dashboard', $admin_page_active) ?>">
      <span class="sidebar-icon">⊞</span><span class="sidebar-label"> Tableau de bord</span>
    </a>
    <a href="<?= SITE_URL ?>/admin/textes.php" class="sidebar-link<?= lienActifAdmin('textes', $admin_page_active) ?>">
      <span class="sidebar-icon">✎</span><span class="sidebar-label"> Textes des pages</span>
    </a>
        <a href="<?= SITE_URL ?>/admin/competition.php" class="sidebar-link<?= lienActifAdmin('competition', $admin_page_active) ?>">
      <span class="sidebar-icon">◆</span><span class="sidebar-label"> Compétition</span>
    </a>
    <a href="<?= SITE_URL ?>/admin/sponsors.php" class="sidebar-link<?= lienActifAdmin('sponsors', $admin_page_active) ?>">
      <span class="sidebar-icon">★</span><span class="sidebar-label"> Sponsors</span>
    </a>
    <a href="<?= SITE_URL ?>/admin/galerie.php" class="sidebar-link<?= lienActifAdmin('galerie', $admin_page_active) ?>">
      <span class="sidebar-icon">⊡</span><span class="sidebar-label"> Galerie</span>
    </a>
    <a href="<?= SITE_URL ?>/admin/calendrier.php" class="sidebar-link<?= lienActifAdmin('calendrier', $admin_page_active) ?>">
      <span class="sidebar-icon">◫</span><span class="sidebar-label"> Calendrier</span>
    </a>
    <a href="<?= SITE_URL ?>/admin/evenements.php" class="sidebar-link<?= lienActifAdmin('evenements', $admin_page_active) ?>">
      <span class="sidebar-icon">▤</span><span class="sidebar-label"> Événements</span>
    </a>
    <a href="<?= SITE_URL ?>/admin/articles.php" class="sidebar-link<?= lienActifAdmin('articles', $admin_page_active) ?>">
      <span class="sidebar-icon">≡</span><span class="sidebar-label"> Articles</span>
    </a>
    <a href="<?= SITE_URL ?>/admin/reseaux.php" class="sidebar-link<?= lienActifAdmin('reseaux', $admin_page_active) ?>">
      <span class="sidebar-icon">◉</span><span class="sidebar-label"> Réseaux Sociaux</span>
    </a>
  </nav>
  <div class="sidebar-footer">
    <span class="sidebar-user sidebar-label"><?= e($admin_login) ?></span>
    <a href="<?= SITE_URL ?>/admin/logout.php" class="sidebar-logout sidebar-label">Déconnexion</a>
  </div>
</aside>