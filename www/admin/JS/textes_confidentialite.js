// admin/JS/textes_confidentialite.js
// Onglets, champs simples, liste "un droit par ligne", brouillon en
// session + aperçu live, sauvegarde finale par mot de passe.

(function () {
  'use strict';

  const brouillon = {}; // { cle: valeur_string } — seules les clés validées y figurent

  // ============================================================
  // OUTILS GÉNÉRAUX
  // ============================================================
  function afficherToast(message, succes) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.toggle('toast--erreur', !succes);
    toast.classList.add('toast--visible');
    clearTimeout(window._toastTimer);
    window._toastTimer = setTimeout(() => toast.classList.remove('toast--visible'), 2200);
  }

  function rafraichirApercu() {
    const iframe = document.getElementById('apercu-confidentialite');
    if (!iframe) return;
    const base = iframe.src.split('&t=')[0];
    iframe.src = base + '&t=' + Date.now();
  }

  function envoyerBrouillon() {
    const params = new URLSearchParams();
    params.set('action', 'brouillon');
    params.set('textes', JSON.stringify(brouillon));
    return fetch(window.location.pathname, {
      method : 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body   : params.toString(),
    }).then((r) => r.json());
  }

  /** Convertit le contenu d'un textarea "un droit par ligne" en tableau JSON. */
  function lignesVersJson(texte) {
    return JSON.stringify(
      texte.split('\n').map((l) => l.trim()).filter(Boolean)
    );
  }

  // ============================================================
  // 1. ONGLETS
  // ============================================================
  document.querySelectorAll('.cr-onglet').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.cr-onglet').forEach((b) => b.classList.remove('active'));
      document.querySelectorAll('.cr-panneau').forEach((p) => p.setAttribute('hidden', ''));
      btn.classList.add('active');
      const cible = document.getElementById(btn.dataset.cible);
      if (cible) cible.removeAttribute('hidden');
    });
  });

  // ============================================================
  // 2. VALIDATION D'UN CHAMP (délégation, un seul listener)
  // ============================================================
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.cr-btn-valider');
    if (!btn) return;

    const champ = btn.closest('.cr-champ');
    if (!champ) return;

    const cle    = champ.dataset.cle;
    const format = champ.dataset.format || 'texte';
    const source = champ.querySelector('textarea, input');
    if (!source) return;

    const valeur = format === 'liste-lignes'
      ? lignesVersJson(source.value)
      : source.value;

    brouillon[cle] = valeur;

    const texteOriginal = btn.textContent;
    btn.disabled = true;
    btn.textContent = '…';

    envoyerBrouillon()
      .then((data) => {
        btn.disabled = false;
        btn.textContent = texteOriginal;
        if (data.ok) {
          afficherToast('Champ mis à jour dans le brouillon ✓', true);
          rafraichirApercu();
        } else {
          afficherToast('Erreur : ' + (data.msg || data.erreur || ''), false);
        }
      })
      .catch(() => {
        btn.disabled = false;
        btn.textContent = texteOriginal;
        afficherToast('Erreur réseau', false);
      });
  });

  // ============================================================
  // 3. RAFRAÎCHIR L'APERÇU MANUELLEMENT
  // ============================================================
  document.getElementById('btn-refresh-apercu')?.addEventListener('click', rafraichirApercu);

  // ============================================================
  // 4. SAUVEGARDE FINALE — modale mot de passe puis "enregistrer"
  // ============================================================
  const btnOuvrir = document.getElementById('btn-enregistrer-tout');
  if (btnOuvrir && document.getElementById('modale-mdp')) {
    btnOuvrir.addEventListener('click', () => {
      if (Object.keys(brouillon).length === 0) {
        afficherToast('Aucune modification à enregistrer.', false);
        return;
      }

      demanderMotDePasse(async (mdp) => {
        const params = new URLSearchParams();
        params.set('action', 'enregistrer');
        params.set('textes', JSON.stringify(brouillon));
        params.set('mdp', mdp);

        const data = await (await fetch(window.location.pathname, {
          method : 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body   : params.toString(),
        })).json();

        if (!data.ok) {
          if ((data.msg || '').includes('Mot de passe')) return false;
          afficherToast(data.msg || 'Une erreur est survenue.', false);
          return true;
        }

        afficherToast(data.msg || 'Toutes les modifications ont été enregistrées ✓', true);
        for (const cle in brouillon) delete brouillon[cle];
        rafraichirApercu();
        return true;
      });
    });
  }
})();