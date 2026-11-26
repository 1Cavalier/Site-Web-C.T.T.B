// metadonnee/JS/boutique.js
// Change l'image principale d'un article au clic sur une miniature.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.boutique-miniature').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cible = document.querySelector(btn.dataset.target);
      if (!cible) return;

      cible.src = btn.dataset.src;

      var groupe = btn.closest('.boutique-miniatures');
      if (groupe) {
        groupe.querySelectorAll('.boutique-miniature').forEach(function (b) {
          b.classList.remove('is-active');
        });
      }
      btn.classList.add('is-active');
    });
  });
});