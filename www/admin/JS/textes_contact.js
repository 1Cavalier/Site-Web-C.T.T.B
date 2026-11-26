// admin/JS/textes_contact.js
// Onglets, brouillon en session (aperçu live), éditeurs de listes dynamiques
// (lignes de carte + réseaux sociaux), sauvegarde finale groupée confirmée
// par mot de passe. Rien n'est écrit en base avant "Enregistrer toutes les
// modifications".

(function () {
  'use strict';

  const AJAX = window.location.pathname; // textes_contact.php lui-même

  // État local accumulé : ce qui est envoyé à chaque "brouillon"/"enregistrer"
  const state = {};

  // Pré-remplissage avec les valeurs actuellement affichées dans les champs simples
  document.querySelectorAll('.cr-champ[data-cle]').forEach((champ) => {
    const cle   = champ.dataset.cle;
    const input = champ.querySelector('input, textarea');
    if (input) state[cle] = input.value;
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
      document.querySelectorAll('.cr-onglet').forEach((b) => {
        b.classList.remove('active');
        b.setAttribute('aria-selected', 'false');
      });
      document.querySelectorAll('.cr-panneau').forEach((p) => { p.hidden = true; });
      btn.classList.add('active');
      btn.setAttribute('aria-selected', 'true');
      const panneau = document.getElementById(btn.dataset.cible);
      if (panneau) panneau.hidden = false;
    });
  });

  // ----------------------------------------------------------------
  // Aperçu iframe
  // ----------------------------------------------------------------
  function rafraichirApercu() {
    const iframe = document.getElementById('apercu-contact');
    if (!iframe) return;
    iframe.src = window.SITE_URL + '/contact.php?apercu=1&brouillon=1&t=' + Date.now();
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
  // (Onglets Introduction et Carte/map)
  // ----------------------------------------------------------------
  document.querySelectorAll('.cr-champ[data-cle] > .cr-btn-valider').forEach((btn) => {
    const champ = btn.closest('.cr-champ');
    const cle   = champ.dataset.cle;
    const input = champ.querySelector('input, textarea');
    if (!cle || !input) return;

    btn.addEventListener('click', () => {
      state[cle] = input.value;
      envoyerBrouillon(() => toast('Champ validé — aperçu mis à jour.'));
    });
  });

  // ==================================================================
  // ÉDITEUR DE LIGNES GÉNÉRIQUE (Adresse / Bureau / Secrétaire)
  // Chaque carte = une liste de chaînes de texte libres, avec
  // ajout/suppression, stockée en JSON sous une seule clé `textes`.
  // ==================================================================
  function creerEditeurLignes(nomCourt, conteneurId, cle, lignesInit) {
    const conteneur = document.getElementById(conteneurId);
    let lignes = Array.isArray(lignesInit) ? lignesInit.slice() : [];
    state[cle] = JSON.stringify(lignes);

    function rendre() {
      conteneur.innerHTML = '';
      lignes.forEach((texte, i) => {
        const ligne = document.createElement('div');
        ligne.className = 'cr-ligne-item';
        ligne.innerHTML =
          '<input type="text" class="cr-ligne-texte" placeholder="Texte de la ligne (ex: **Secrétaire :** Nom)" value="' + escAttr(texte) + '">' +
          '<button type="button" class="admin-btn-danger cr-btn-supprimer" title="Supprimer">✕</button>';

        ligne.querySelector('.cr-ligne-texte').addEventListener('input', (e) => {
          lignes[i] = e.target.value;
        });
        ligne.querySelector('.cr-btn-supprimer').addEventListener('click', () => {
          lignes.splice(i, 1);
          rendre();
        });

        conteneur.appendChild(ligne);
      });
    }

    document.querySelector('[data-ajouter-ligne="' + nomCourt + '"]')?.addEventListener('click', () => {
      lignes.push('');
      rendre();
    });

    document.querySelector('[data-valider-lignes="' + nomCourt + '"]')?.addEventListener('click', () => {
      state[cle] = JSON.stringify(lignes);
      envoyerBrouillon(() => toast('Modifications validées — aperçu mis à jour.'));
    });

    rendre();
  }

  creerEditeurLignes('adresse',    'lignes-adresse',    'contact_adresse_lignes',    window.ADRESSE_INIT);
  creerEditeurLignes('bureau',     'lignes-bureau',     'contact_bureau_lignes',     window.BUREAU_INIT);
  creerEditeurLignes('secretaire', 'lignes-secretaire', 'contact_secretaire_lignes', window.SECRETAIRE_INIT);

  // ==================================================================
  // ÉDITEUR DE RÉSEAUX SOCIAUX (liste dynamique : nom, url, icône)
  // ==================================================================
  const listeReseauxEl = document.getElementById('reseaux-liste');
  let reseauxState = JSON.parse(JSON.stringify(window.RESEAUX_INIT || []));
  state['contact_reseaux'] = JSON.stringify(reseauxState);

  function rendreReseaux() {
    listeReseauxEl.innerHTML = '';
    reseauxState.forEach((r, i) => {
      const ligne = document.createElement('div');
      ligne.className = 'cr-reseau-ligne';
      ligne.innerHTML =
        '<input type="text" class="cr-reseau-nom" placeholder="Nom (ex: Instagram)" value="' + escAttr(r.nom || '') + '">' +
        '<input type="url" class="cr-reseau-url" placeholder="https://..." value="' + escAttr(r.url || '') + '">' +
        '<input type="text" class="cr-reseau-icone" placeholder="fichier.png" value="' + escAttr(r.icone || '') + '">' +
        '<button type="button" class="admin-btn-danger cr-btn-supprimer" title="Supprimer">✕</button>';

      ligne.querySelector('.cr-reseau-nom').addEventListener('input', (e) => { reseauxState[i].nom = e.target.value; });
      ligne.querySelector('.cr-reseau-url').addEventListener('input', (e) => { reseauxState[i].url = e.target.value; });
      ligne.querySelector('.cr-reseau-icone').addEventListener('input', (e) => { reseauxState[i].icone = e.target.value; });
      ligne.querySelector('.cr-btn-supprimer').addEventListener('click', () => {
        reseauxState.splice(i, 1);
        rendreReseaux();
      });

      listeReseauxEl.appendChild(ligne);
    });
  }

  document.getElementById('btn-ajouter-reseau').addEventListener('click', () => {
    reseauxState.push({ nom: '', url: '', icone: '' });
    rendreReseaux();
  });

  document.querySelector('[data-groupe="reseaux"]')?.addEventListener('click', () => {
    state['contact_reseaux'] = JSON.stringify(reseauxState);
    envoyerBrouillon(() => toast('Réseaux validés — aperçu mis à jour.'));
  });

  rendreReseaux();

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