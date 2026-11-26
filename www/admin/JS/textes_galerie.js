// admin/JS/textes_galerie.js
// Page la plus simple des textes de page : 2 champs (titre + intro),
// chacun avec son bouton "✓ Valider" individuel qui met à jour le
// brouillon en session et rafraîchit l'aperçu immédiatement. Rien
// n'est écrit en base avant "Enregistrer toutes les modifications"
// (protégé par le mot de passe commun). Même squelette que
// textes_contact.js, simplifié (pas d'onglets, pas de listes).

(function () {
  'use strict';

  const AJAX = window.location.pathname; // textes_galerie.php lui-même

  // État local accumulé : ce qui est envoyé à chaque "brouillon"/"enregistrer"
  const state = {};

  // Pré-remplissage avec les valeurs actuellement affichées dans les champs
  document.querySelectorAll('.cr-champ[data-cle]').forEach((champ) => {
    const cle   = champ.dataset.cle;
    const input = champ.querySelector('input, textarea');
    if (input) state[cle] = input.value;
  });

  // toast() : fournie globalement par admin/JS/admin_commun.js

  // ----------------------------------------------------------------
  // Aperçu iframe
  // ----------------------------------------------------------------
  function rafraichirApercu() {
    const iframe = document.getElementById('apercu-galerie');
    if (!iframe) return;
    iframe.src = window.SITE_URL + '/galerie.php?apercu=1&brouillon=1&t=' + Date.now();
  }
  document.getElementById('btn-refresh-apercu')?.addEventListener('click', rafraichirApercu);

  // ----------------------------------------------------------------
  // Brouillon (envoi de tout `state`, rafraîchit l'aperçu)
  // ----------------------------------------------------------------
  function envoyerBrouillon(callback) {
    const fd = new FormData();
    fd.append('action', 'brouillon');
    fd.append('textes', JSON.stringify(state));
    fetch(AJAX, { method: 'POST', body: fd })
      .then((r) => r.json())
      .then((data) => {
        if (!data.ok) { toast(data.msg || 'Erreur', 'err'); return; }
        rafraichirApercu();
        if (callback) callback();
      })
      .catch(() => toast('Erreur réseau', 'err'));
  }

  // ----------------------------------------------------------------
  // Champs simples avec bouton "✓ Valider" individuel
  // ----------------------------------------------------------------
  document.querySelectorAll('.cr-champ[data-cle] > .ed-btn-row > .cr-btn-valider').forEach((btn) => {
    const champ = btn.closest('.cr-champ');
    const cle   = champ.dataset.cle;
    const input = champ.querySelector('input, textarea');
    if (!cle || !input) return;

    btn.addEventListener('click', () => {
      state[cle] = input.value;
      envoyerBrouillon(() => toast('Champ validé — aperçu mis à jour.'));
    });
  });

  // ----------------------------------------------------------------
  // Enregistrement groupé (mot de passe)
  // ----------------------------------------------------------------
  function recupererTousLesTextes() {
    document.querySelectorAll('.cr-champ[data-cle]').forEach((champ) => {
      const input = champ.querySelector('input, textarea');
      if (input) state[champ.dataset.cle] = input.value;
    });
    return state;
  }

  document.getElementById('btn-enregistrer-tout').addEventListener('click', () => {
    demanderMotDePasse(async (mdp) => {
      const fd = new FormData();
      fd.append('action', 'enregistrer');
      fd.append('mdp', mdp);
      fd.append('textes', JSON.stringify(recupererTousLesTextes()));

      const r    = await fetch(AJAX, { method: 'POST', body: fd });
      const json = await r.json();

      if (!json.ok) {
        if ((json.msg || '').includes('Mot de passe')) return false;
        toast(json.msg || json.erreur || "Erreur lors de l'enregistrement.", 'err');
        return true;
      }

      toast('Modifications enregistrées', 'ok');
      setTimeout(() => location.reload(), 600);
      return true;
    });
  });

})();