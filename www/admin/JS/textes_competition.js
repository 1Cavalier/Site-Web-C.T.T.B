// admin/JS/textes_competition.js
// Page "Textes — Compétition" : titre + intro (paragraphes dynamiques),
// et section Tournois Annexes (titre + paragraphes dynamiques + note +
// cartes de ressources). Même squelette que textes_calendrier.js pour
// les champs simples, + le mécanisme "paragraphes numérotés" de
// textes_creneaux.js, + le mécanisme "cartes dynamiques" de
// textes_boutique.js (pour les ressources). Rien n'est écrit en base
// avant "Enregistrer toutes les modifications" (mot de passe commun).

(function () {
  'use strict';

  const AJAX = window.location.pathname; // textes_competition.php lui-même

  // État local accumulé : ce qui est envoyé à chaque "brouillon"/"enregistrer"
  const state = {};
  // Clés de paragraphes existants (déjà en base) retirés côté client :
  // à effacer réellement en base au moment de l'enregistrement final.
  const textesSupprimes = [];

  // Pré-remplissage avec les valeurs actuellement affichées dans les champs
  function relireChampsSimples() {
    document.querySelectorAll('.cr-champ[data-cle]').forEach((champ) => {
      const input = champ.querySelector('input, textarea');
      if (input) state[champ.dataset.cle] = input.value;
    });
  }
  relireChampsSimples();

  let ressourcesState = JSON.parse(JSON.stringify(window.TOURNOIS_RESSOURCES_INIT || []));
  state['competition_tournois_ressources_json'] = JSON.stringify(ressourcesState);

  // toast() et demanderMotDePasse() : fournies par admin/JS/admin_commun.js

  // ----------------------------------------------------------------
  // Onglets
  // ----------------------------------------------------------------
  document.querySelectorAll('.cr-onglet').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.cr-onglet').forEach((b) => b.classList.remove('active'));
      document.querySelectorAll('.cr-panneau').forEach((p) => { p.hidden = true; });
      btn.classList.add('active');
      document.getElementById(btn.dataset.cible).hidden = false;
    });
  });

  // ----------------------------------------------------------------
  // Aperçu iframe + brouillon
  // ----------------------------------------------------------------
  function rafraichirApercu() {
    const iframe = document.getElementById('apercu-competition');
    if (!iframe) return;
    iframe.src = window.SITE_URL + '/competition.php?apercu=1&brouillon=1&t=' + Date.now();
  }
  document.getElementById('btn-refresh-apercu')?.addEventListener('click', rafraichirApercu);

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
  // Champs simples avec bouton "✓ Valider" individuel (délégation :
  // fonctionne aussi pour les paragraphes ajoutés dynamiquement)
  // ----------------------------------------------------------------
  document.querySelector('.cr-edition').addEventListener('click', (e) => {
    const btnValider = e.target.closest('.cr-btn-valider');
    if (btnValider) {
      const champ = btnValider.closest('.cr-champ[data-cle]');
      if (!champ) return;
      const input = champ.querySelector('input, textarea');
      if (!input) return;
      state[champ.dataset.cle] = input.value;
      envoyerBrouillon(() => toast('Champ validé — aperçu mis à jour.'));
      return;
    }

    const btnSupprimer = e.target.closest('[data-action="supprimer-paragraphe"]');
    if (btnSupprimer) {
      const champ = btnSupprimer.closest('.cr-champ[data-cle]');
      if (!champ) return;
      if (!confirm('Supprimer ce paragraphe ? (effectif seulement après enregistrement final)')) return;
      if (champ.dataset.existant === '1') {
        textesSupprimes.push(champ.dataset.cle);
      }
      delete state[champ.dataset.cle];
      champ.remove();
      toast('Paragraphe marqué pour suppression');
    }
  });

  // ----------------------------------------------------------------
  // Paragraphes dynamiques (intro ET tournois — même mécanisme,
  // préfixe de clé différent)
  // ----------------------------------------------------------------
  function brancherAjoutParagraphe(boutonId, conteneurId, prefixeCle, rows) {
    const bouton    = document.getElementById(boutonId);
    const conteneur = document.getElementById(conteneurId);
    if (!bouton || !conteneur) return;

    bouton.addEventListener('click', () => {
      const indices = [...conteneur.querySelectorAll('[data-cle]')]
        .map((el) => parseInt(el.dataset.cle.replace(prefixeCle, ''), 10))
        .filter((n) => !isNaN(n));
      const n   = indices.length ? Math.max(...indices) + 1 : 1;
      const cle = `${prefixeCle}${n}`;

      const div = document.createElement('div');
      div.className = 'cr-champ';
      div.dataset.cle = cle;
      div.innerHTML = `
        <label>Paragraphe ${n}</label>
        <textarea id="champ-${cle}" rows="${rows}"></textarea>
        <div class="ed-btn-row">
          <button class="admin-btn-primaire cr-btn-valider" type="button">✓ Valider</button>
          <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe" type="button">Supprimer ce paragraphe</button>
        </div>`;
      conteneur.appendChild(div);
      div.querySelector('textarea').focus();
    });
  }

  brancherAjoutParagraphe('btn-ajouter-paragraphe-intro', 'intro-paragraphes', 'competition_intro_p', 4);
  brancherAjoutParagraphe('btn-ajouter-paragraphe-tournois', 'tournois-paragraphes', 'competition_tournois_p', 3);

  // ----------------------------------------------------------------
  // Ressources (cartes dynamiques : label, url, description, ordre)
  // ----------------------------------------------------------------
  const conteneurRessources = document.getElementById('tournois-ressources');

  function echapper(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
  }

  function rendreRessources() {
    conteneurRessources.innerHTML = '';

    ressourcesState.forEach((ressource, index) => {
      const carte = document.createElement('div');
      carte.className = 'cr-carte-groupe';

      carte.innerHTML = `
        <div class="cr-carte-label-row">
          <input type="text" class="cr-input-titre-carte tr-champ-label" placeholder="Nom affiché (ex. tournois-tt.fr)" value="${echapper(ressource.label)}">
          <button class="ed-btn-del-carte" type="button" title="Supprimer cette ressource">&#10005;</button>
        </div>

        <div class="form-groupe">
          <label>Lien</label>
          <input type="url" class="tr-champ-url" placeholder="https://..." value="${echapper(ressource.url)}">
        </div>

        <div class="form-groupe">
          <label>Description <small>(courte phrase affichée sous le nom)</small></label>
          <input type="text" class="tr-champ-description" value="${echapper(ressource.description)}">
        </div>

        <div class="form-groupe form-groupe--etroit">
          <label>Ordre</label>
          <input type="number" class="tr-champ-ordre" value="${ressource.ordre ?? (index + 1)}">
        </div>
      `;

      carte.querySelector('.tr-champ-label').addEventListener('input', (e) => { ressource.label = e.target.value; });
      carte.querySelector('.tr-champ-url').addEventListener('input', (e) => { ressource.url = e.target.value; });
      carte.querySelector('.tr-champ-description').addEventListener('input', (e) => { ressource.description = e.target.value; });
      carte.querySelector('.tr-champ-ordre').addEventListener('input', (e) => { ressource.ordre = parseInt(e.target.value, 10) || 0; });

      carte.querySelector('.ed-btn-del-carte').addEventListener('click', () => {
        if (!confirm('Supprimer cette ressource ?')) return;
        ressourcesState.splice(index, 1);
        rendreRessources();
      });

      conteneurRessources.appendChild(carte);
    });

    if (!ressourcesState.length) {
      conteneurRessources.innerHTML = '<p class="cr-aide">Aucune ressource pour le moment.</p>';
    }
  }

  document.getElementById('btn-ajouter-ressource').addEventListener('click', () => {
    ressourcesState.push({ label: '', url: '', description: '', ordre: ressourcesState.length + 1 });
    rendreRessources();
  });

  document.getElementById('btn-valider-ressources').addEventListener('click', () => {
    state['competition_tournois_ressources_json'] = JSON.stringify(ressourcesState);
    envoyerBrouillon(() => toast('Ressources validées — aperçu mis à jour.'));
  });

  rendreRessources();

  // ----------------------------------------------------------------
  // Enregistrement groupé (mot de passe)
  // ----------------------------------------------------------------
  function recupererTousLesTextes() {
    document.querySelectorAll('.cr-champ[data-cle]').forEach((champ) => {
      const input = champ.querySelector('input, textarea');
      if (input) state[champ.dataset.cle] = input.value;
    });
    state['competition_tournois_ressources_json'] = JSON.stringify(ressourcesState);
    return state;
  }

  document.getElementById('btn-enregistrer-tout').addEventListener('click', () => {
    demanderMotDePasse(async (mdp) => {
      const fd = new FormData();
      fd.append('action', 'enregistrer');
      fd.append('mdp', mdp);
      fd.append('textes', JSON.stringify(recupererTousLesTextes()));
      fd.append('textes_supprimer', JSON.stringify(textesSupprimes));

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