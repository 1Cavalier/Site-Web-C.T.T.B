/* ============================================================
   admin_layout.js — Comportement de la sidebar, commun à TOUTES
   les pages admin (index.php, textes.php, sponsors.php,
   textes_accueil.php, textes_creneaux.php, etc.)
   À charger sur chaque page qui affiche la sidebar (.admin-sidebar
   + #sidebar-toggle). Avant, ce code était dupliqué dans chaque
   page (et carrément absent sur textes.php, d'où le bouton qui ne
   répondait pas).
   ============================================================ */
(function () {
  const sidebar = document.getElementById('sidebar');
  const toggle  = document.getElementById('sidebar-toggle');
  if (!sidebar || !toggle) return;

  if (localStorage.getItem('sidebar_retractee') === 'true') {
    sidebar.classList.add('retractee');
  }

  toggle.addEventListener('click', () => {
    sidebar.classList.toggle('retractee');
    localStorage.setItem('sidebar_retractee', sidebar.classList.contains('retractee'));
  });
})();
