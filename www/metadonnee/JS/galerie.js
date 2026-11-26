// ============================================================
//  galerie.js — Lightbox uniquement.
//  Le filtrage et la pagination sont désormais gérés côté PHP
//  (formulaires GET classiques, voir galerie.php) : la page ne
//  contient jamais plus de 20 cartes à la fois, donc plus besoin
//  de logique de filtrage en JS ni de masquage via [hidden].
// ============================================================
(function () {
  'use strict';

  var conteneurResultats = document.querySelector('.gal-resultats');
  var lightbox            = document.getElementById('gal-lightbox');
  if (!conteneurResultats || !lightbox) {
    console.error('galerie.js : conteneur de résultats ou lightbox introuvable. Vérifie que galerie.php est à jour (vide le cache du navigateur).');
    return;
  }

  var lightboxImage   = document.getElementById('gal-lightbox-image');
  var lightboxBadge   = document.getElementById('gal-lightbox-badge');
  var lightboxTitre   = document.getElementById('gal-lightbox-titre');
  var lightboxDesc    = document.getElementById('gal-lightbox-desc');
  var lightboxDL      = document.getElementById('gal-lightbox-telecharger');
  var boutonPrec      = document.getElementById('gal-lightbox-prec');
  var boutonSuiv      = document.getElementById('gal-lightbox-suiv');
  var declencheur      = null; // carte actuellement affichée dans la lightbox

  function cartesDeLaPage() {
    return Array.prototype.slice.call(conteneurResultats.querySelectorAll('.gal-carte'));
  }

  function remplirLightbox(carte) {
    if (lightboxImage) { lightboxImage.src = carte.dataset.image; lightboxImage.alt = carte.dataset.titre; }
    if (lightboxBadge) lightboxBadge.textContent = carte.dataset.categorie;
    if (lightboxTitre) lightboxTitre.textContent = carte.dataset.titre;
    if (lightboxDesc) lightboxDesc.textContent = carte.dataset.description;
    if (lightboxDL) { lightboxDL.href = carte.dataset.image; lightboxDL.setAttribute('download', ''); }
  }

  function ouvrirLightbox(carte) {
    declencheur = carte;
    remplirLightbox(carte);
    lightbox.hidden = false;
    document.body.style.overflow = 'hidden';
    var btnFermer = lightbox.querySelector('.gal-lightbox-fermer');
    if (btnFermer) btnFermer.focus();
  }

  function fermerLightbox() {
    lightbox.hidden = true;
    document.body.style.overflow = '';
    if (declencheur) declencheur.focus();
  }

  function naviguer(direction) {
    var cartes = cartesDeLaPage();
    if (!cartes.length) return;
    var indexActuel = cartes.indexOf(declencheur);
    if (indexActuel === -1) indexActuel = 0;
    var nouvelIndex = (indexActuel + direction + cartes.length) % cartes.length;
    declencheur = cartes[nouvelIndex];
    remplirLightbox(declencheur);
  }

  // Délégation : un seul listener pour toutes les cartes de la page
  conteneurResultats.addEventListener('click', function (e) {
    var carte = e.target.closest('.gal-carte');
    if (!carte || !conteneurResultats.contains(carte)) return;
    ouvrirLightbox(carte);
  });

  lightbox.addEventListener('click', function (e) {
    if (e.target.closest('[data-fermer-lightbox]')) fermerLightbox();
  });

  if (boutonPrec) boutonPrec.addEventListener('click', function () { naviguer(-1); });
  if (boutonSuiv) boutonSuiv.addEventListener('click', function () { naviguer(1); });

  document.addEventListener('keydown', function (e) {
    if (lightbox.hidden) return;
    if (e.key === 'Escape') fermerLightbox();
    if (e.key === 'ArrowLeft') naviguer(-1);
    if (e.key === 'ArrowRight') naviguer(1);
  });
})();