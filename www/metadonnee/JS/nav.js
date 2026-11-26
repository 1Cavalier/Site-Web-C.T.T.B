// metadonnee/JS/nav.js
// Navigation publique commune à toutes les pages : menu burger (mobile),
// sous-menus dépliables, fermeture par Échap ou clic sur le voile, et
// bouton de retour en haut de page.
document.addEventListener('DOMContentLoaded', () => {

  const burger       = document.querySelector('.burger');
  const menu         = document.querySelector('.menu');
  const overlay      = document.getElementById('nav-overlay');
  const sousTriggers = document.querySelectorAll('.has-submenu > button.menu-label');
  const scrollBtn    = document.getElementById('scrollTop');
  const isMobile     = () => window.innerWidth <= 800;

  if (!burger || !menu) return;

  burger.addEventListener('click', () => {
    const ouvert = menu.classList.toggle('open');
    overlay?.classList.toggle('visible', ouvert);
    burger.classList.toggle('open', ouvert);
    burger.setAttribute('aria-expanded', String(ouvert));
    document.body.classList.toggle('menu-ouvert', ouvert);
    document.body.style.overflow = ouvert ? 'hidden' : '';
    if (!ouvert) fermerTousSousMenus();
    if (scrollBtn) scrollBtn.hidden = ouvert || window.scrollY < 300;
  });

  overlay?.addEventListener('click', fermerTout);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') fermerTout(); });

  sousTriggers.forEach(trigger => {
    trigger.addEventListener('click', () => {
      if (!isMobile()) return;

      const li     = trigger.closest('.has-submenu');
      const ouvert = li.classList.contains('active');

      // Fermer tous — remet TOUTES les flèches à zéro
      fermerTousSousMenus();

      // Si ce n'était pas ouvert, on l'ouvre
      if (!ouvert) {
        li.classList.add('active');
        trigger.setAttribute('aria-expanded', 'true');
      }
    });
  });

  menu.querySelectorAll('a').forEach(a => {
    a.addEventListener('click', () => { if (isMobile()) fermerTout(); });
  });

  if (scrollBtn) {
    window.addEventListener('scroll', () => {
      if (!menu.classList.contains('open')) {
        scrollBtn.hidden = window.scrollY < 300;
      }
    }, { passive: true });
    scrollBtn.addEventListener('click', () =>
      window.scrollTo({ top: 0, behavior: 'smooth' })
    );
  }

  function fermerTout() {
    menu.classList.remove('open');
    overlay?.classList.remove('visible');
    burger.classList.remove('open');
    burger.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('menu-ouvert');
    document.body.style.overflow = '';
    fermerTousSousMenus();
    if (scrollBtn) scrollBtn.hidden = window.scrollY < 300;
  }

  function fermerTousSousMenus() {
    document.querySelectorAll('.has-submenu').forEach(li => {
      li.classList.remove('active');
      const btn = li.querySelector('button.menu-label');
      if (btn) {
        btn.setAttribute('aria-expanded', 'false');
        // Reset explicite du chevron
        const chevron = btn.querySelector('.chevron');
        if (chevron) chevron.style.transform = 'rotate(0deg)';
      }
    });
  }

});