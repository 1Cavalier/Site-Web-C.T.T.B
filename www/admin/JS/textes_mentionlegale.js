// admin/JS/textes_mentionlegale.js
// Pattern identique à textes_accueil.js : chaque "Valider" sauve en
// brouillon (session) + rafraîchit l'aperçu immédiatement. Rien n'est
// écrit en base avant "Enregistrer toutes les modifications" (mot de
// passe commun requis).

(function () {
  'use strict';

  const AJAX = window.location.pathname; // textes_mentionlegale.php lui-même

  // État local accumulé : ce qui est envoyé à chaque "brouillon"/"appliquer"
  const state = {};

  // Pré-remplissage avec les valeurs actuellement affichées (champs simples)
  document.querySelectorAll('.cr-champ[data-cle]').forEach((champ) => {
    const cle   = champ.dataset.cle;
    const input = champ.querySelector('input, textarea');
    if (input) state[cle] = input.value;
  });

  // Éditeurs de lignes (hébergeur, siège) : état séparé, pas un simple input
  const lignesState = JSON.parse(JSON.stringify(window.LIGNES_INIT || {}));
  Object.keys(lignesState).forEach((cle) => {
    state[cle] = JSON.stringify(lignesState[cle]);
  });

  // toast() : fournie globalement par admin/JS/admin_commun.js

  function escAttr(str) {
    return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
  }

  // ----------------------------------------------------------------
  // Onglets
  // ----------------------------------------------------------------
  document.querySelectorAll('.cr-onglet').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.cr-onglet').forEach((b) => b.classList.remove('active'));
      document.querySelectorAll('.cr-panneau').forEach((p) => { p.hidden = true; });
      btn.classList.add('active');
      const panneau = document.getElementById(btn.dataset.cible);
      if (panneau) panneau.hidden = false;
    });
  });

  // ----------------------------------------------------------------
  // Aperçu iframe
  // ----------------------------------------------------------------
  function rafraichirApercu() {
    const iframe = document.getElementById('apercu-mentionlegale');
    if (!iframe) return;
    iframe.src = window.SITE_URL + '/mention-legale.php?apercu=1&brouillon=1&t=' + Date.now();
  }
  document.getElementById('btn-refresh-apercu')?.addEventListener('click', rafraichirApercu);

  // ----------------------------------------------------------------
  // Brouillon (envoi de tout `state`, rafraîchit l'aperçu)
  // ----------------------------------------------------------------
  function envoyerBrouillon() {
    return fetch(AJAX, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'action=brouillon&textes=' + encodeURIComponent(JSON.stringify(state)),
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.ok) rafraichirApercu();
        return data;
      });
  }

  // ----------------------------------------------------------------
  // Délégation : boutons "Valider" (champs texte simples)
  // ----------------------------------------------------------------
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action="valider-texte"]');
    if (!btn) return;
    const cle    = btn.dataset.cle;
    const source = document.getElementById(btn.dataset.source);
    if (source) state[cle] = source.value;
    envoyerBrouillon().then((data) => {
      if (data.ok) toast('Aperçu mis à jour.');
      else toast('Erreur lors de la mise à jour.', 'erreur');
    });
  });

  // ----------------------------------------------------------------
  // Éditeurs de lignes (factorisé, réutilisé pour hébergeur + siège)
  // ----------------------------------------------------------------
  function creerEditeurLignes(conteneurId, cle) {
    const conteneur = document.getElementById(conteneurId);
    if (!conteneur) return;

    function rendre() {
      conteneur.innerHTML = '';
      (lignesState[cle] || []).forEach((valeur, idx) => {
        const ligne = document.createElement('div');
        ligne.className = 'cr-ligne-editable';
        ligne.innerHTML =
          '<input type="text" value="' + escAttr(valeur) + '" data-idx="' + idx + '">' +
          '<button type="button" class="admin-btn-danger" data-action="supprimer-ligne" data-groupe="' + conteneurId + '" data-idx="' + idx + '">✕</button>';
        conteneur.appendChild(ligne);
      });

      conteneur.querySelectorAll('input').forEach((input) => {
        input.addEventListener('input', () => {
          lignesState[cle][Number(input.dataset.idx)] = input.value;
          state[cle] = JSON.stringify(lignesState[cle]);
        });
      });
    }

    rendre();
    conteneur.dataset.cle = cle;
    conteneur._rendre = rendre; // exposé pour la délégation ajouter/supprimer
  }

  creerEditeurLignes('lignes-hebergeur', 'mentionlegale_hebergeur_lignes');
  creerEditeurLignes('lignes-siege', 'mentionlegale_siege_lignes');

  // Ajouter une ligne
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action="ajouter-ligne"]');
    if (!btn) return;
    const conteneur = document.getElementById(btn.dataset.groupe);
    const cle = conteneur?.dataset.cle;
    if (!conteneur || !cle) return;
    lignesState[cle] = lignesState[cle] || [];
    lignesState[cle].push('');
    state[cle] = JSON.stringify(lignesState[cle]);
    conteneur._rendre();
  });

  // Supprimer une ligne
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action="supprimer-ligne"]');
    if (!btn) return;
    const conteneur = document.getElementById(btn.dataset.groupe);
    const cle = conteneur?.dataset.cle;
    if (!conteneur || !cle) return;
    lignesState[cle].splice(Number(btn.dataset.idx), 1);
    state[cle] = JSON.stringify(lignesState[cle]);
    conteneur._rendre();
  });

  // Valider un groupe de lignes (hébergeur ou siège)
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action="valider-lignes"]');
    if (!btn) return;
    envoyerBrouillon().then((data) => {
      if (data.ok) toast('Aperçu mis à jour.');
      else toast('Erreur lors de la mise à jour.', 'erreur');
    });
  });

  // ----------------------------------------------------------------
  // Modale mot de passe + enregistrement définitif ("appliquer")
  // ----------------------------------------------------------------
  document.getElementById('btn-enregistrer-tout')?.addEventListener('click', () => {
    demanderMotDePasse(async (mdp) => {
      const data = await (await fetch(AJAX, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=appliquer&mdp_confirm=' + encodeURIComponent(mdp) + '&textes=' + encodeURIComponent(JSON.stringify(state)),
      })).json();

      if (!data.ok) {
        if ((data.msg || '').includes('Mot de passe')) return false;
        toast(data.msg || "Erreur lors de l'enregistrement.", 'err');
        return true;
      }

      toast('Mentions légales enregistrées avec succès.');
      return true;
    });
  });

  // Fermer la modale en cliquant en dehors de sa carte
  document.getElementById('modale-mdp')?.addEventListener('click', (e) => {
    if (e.target.id === 'modale-mdp') e.target.hidden = true;
  });

})();