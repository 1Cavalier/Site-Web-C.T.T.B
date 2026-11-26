// metadonnee/JS/reglement-changelog.js
// Toggle "Voir les modifications" (changelog) du règlement intérieur.
// Logique indépendante du scrollspy (voir sommaire-scrollspy.js).
document.addEventListener('DOMContentLoaded', function () {
  const btnChangelog     = document.querySelector('.reg-changelog-btn');
  const contenuChangelog = document.getElementById('reg-changelog-contenu');
  if (!btnChangelog || !contenuChangelog) return;

  btnChangelog.addEventListener('click', () => {
    const ouvert = btnChangelog.getAttribute('aria-expanded') === 'true';
    btnChangelog.setAttribute('aria-expanded', String(!ouvert));
    contenuChangelog.hidden = ouvert;
  });
});
