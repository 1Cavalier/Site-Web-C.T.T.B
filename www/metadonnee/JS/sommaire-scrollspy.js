// metadonnee/JS/sommaire-scrollspy.js
// Scrollspy générique pour les sommaires d'articles (mentions légales,
// politique de confidentialité, règlement intérieur) : surligne le lien
// actif au scroll (IntersectionObserver), gère le clic (scroll doux) et
// la navigation mobile. Remplace les 3 scripts quasi identiques qui
// existaient avant (un par page), en gardant exactement le même rendu
// et le même comportement grâce à la configuration par data-attributes.
//
// À poser sur le conteneur <nav> du sommaire :
//   data-scrollspy               marqueur d'activation (obligatoire)
//   data-cible-articles           sélecteur CSS des articles à observer (obligatoire)
//   data-classe-active             classe CSS ajoutée au lien actif (défaut "actif")
//   data-mobile                   "select"  -> select déjà présent dans le HTML
//                                  "inject"  -> select généré et injecté depuis les liens
//                                  "scroll"  -> défilement horizontal du lien actif
//                                  (absent)  -> pas de comportement mobile spécifique
//   data-cible-select             sélecteur du select existant (si data-mobile="select")
//   data-classe-select             classe CSS du select injecté (si data-mobile="inject", défaut "sommaire-combobox")
//   data-largeur-mobile           largeur en px sous laquelle le mode mobile s'applique (défaut 900)
//   data-pushstate                "1" pour mettre à jour l'URL (#ancre) au clic
//   data-root-margin              rootMargin de l'IntersectionObserver (défaut "-15% 0px -60% 0px")
//
// Chaque lien <a data-cible="id-de-l-article"> à l'intérieur du sommaire.

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-scrollspy]').forEach(initSommaireScrollspy);
});

function initSommaireScrollspy(sommaire) {
  const liens = Array.from(sommaire.querySelectorAll('a[data-cible]'));
  const selecteurArticles = sommaire.dataset.cibleArticles || '';
  const articles = selecteurArticles ? Array.from(document.querySelectorAll(selecteurArticles)) : [];
  if (!liens.length || !articles.length) return;

  const classeActive  = sommaire.dataset.classeActive || 'actif';
  const modeMobile    = sommaire.dataset.mobile || '';
  const largeurMobile = parseInt(sommaire.dataset.largeurMobile || '900', 10);
  const pushState     = sommaire.dataset.pushstate === '1';
  const rootMargin    = sommaire.dataset.rootMargin || '-15% 0px -60% 0px';
  const isMobile      = () => window.innerWidth < largeurMobile;

  // ------------------------------------------------------------
  // 1. Mise en place du <select> mobile (existant ou injecté)
  // ------------------------------------------------------------
  let select = null;
  if (modeMobile === 'select') {
    select = sommaire.querySelector(sommaire.dataset.cibleSelect || 'select');
  } else if (modeMobile === 'inject') {
    select = document.createElement('select');
    select.className = sommaire.dataset.classeSelect || 'sommaire-combobox';
    select.setAttribute('aria-label', 'Aller à une section');
    liens.forEach((lien) => {
      const opt = document.createElement('option');
      opt.value       = lien.dataset.cible || '';
      opt.textContent = lien.textContent.trim();
      select.appendChild(opt);
    });
    sommaire.appendChild(select);
  }

  if (select) {
    select.addEventListener('change', () => {
      if (!select.value) return;
      const cible = document.getElementById(select.value);
      if (!cible) return;
      cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
      activer(select.value);
    });
  }

  // ------------------------------------------------------------
  // 2. Activation d'un lien (desktop + select + barre mobile scrollable)
  // ------------------------------------------------------------
  function activer(id) {
    if (!id) return;
    liens.forEach((lien) => lien.classList.toggle(classeActive, lien.dataset.cible === id));

    if (select) {
      const existe = Array.from(select.options).some((o) => o.value === id);
      if (existe && select.value !== id) select.value = id;
    }

    if (modeMobile === 'scroll' && isMobile()) {
      const lien = liens.find((l) => l.dataset.cible === id);
      if (lien) lien.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }
  }

  // ------------------------------------------------------------
  // 3. Clic direct sur un lien du sommaire : scroll doux + activation
  // ------------------------------------------------------------
  liens.forEach((lien) => {
    lien.addEventListener('click', (e) => {
      const id = lien.dataset.cible;
      if (!id) return;
      const cible = document.getElementById(id);
      if (!cible) return;
      e.preventDefault();
      cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (pushState) history.pushState(null, '', '#' + id);
      activer(id);
    });
  });

  // ------------------------------------------------------------
  // 4. Scrollspy (IntersectionObserver)
  // ------------------------------------------------------------
  const observer = new IntersectionObserver(
    (entrees) => {
      const visibles = entrees
        .filter((entree) => entree.isIntersecting)
        .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
      if (visibles.length) activer(visibles[0].target.id);
    },
    { rootMargin, threshold: 0 }
  );
  articles.forEach((a) => observer.observe(a));

  // ------------------------------------------------------------
  // 5. État initial (arrivée directe via #ancre, sinon 1er article)
  // ------------------------------------------------------------
  const initial = location.hash ? location.hash.slice(1) : articles[0].id;
  activer(initial);
}
