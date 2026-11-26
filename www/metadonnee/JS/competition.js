/* ============================================================
   metadonnee/JS/competition.js — Page publique Compétition
   Rendu 100% client à partir de window.COMPETITION_DATA (injecté
   par competition.php), même principe que calendrier.js avec
   window.CALENDRIER_EVENTS : le PHP expose les données, le JS
   construit les onglets équipe (navigables au clavier), le tableau
   de classement (filtré par équipe + phase) et la fiche latérale
   Résultats ⇄ Commentaires (filtrée par phase + journée, toutes
   équipes confondues) — la bascule "Commentaires" n'apparaît que
   si la journée sélectionnée en a.
   Rencontre : à venir / jouée / forfait / exempt (champ "statut").
   À l'ouverture : phase + journée réglées dans l'admin, sinon la
   première phase et la dernière journée jouée.
   ============================================================ */

(function () {
  'use strict';

  const data = Object.assign(
    { equipes: [], phases: [1], classement: {}, resultats: {}, commentaires: {}, phaseDefaut: null, journeeDefaut: null },
    window.COMPETITION_DATA || {}
  );
  const STATUTS_DISPUTES = ['joue', 'forfait_adversaire', 'forfait_nous'];

  const elOnglets           = document.getElementById('comp-onglets');
  const elPhases            = document.getElementById('comp-phases');
  const elClassementCorps   = document.getElementById('comp-classement-corps');
  const elSelectJournee     = document.getElementById('comp-select-journee');
  const elJourneeLabel      = document.getElementById('comp-journee-label');
  const elJourneeLabelCom   = document.getElementById('comp-journee-label-com');
  const elResultatsListe    = document.getElementById('comp-resultats-liste');
  const elCommentairesListe = document.getElementById('comp-commentaires-liste');
  const elFicheSwitch       = document.getElementById('comp-fiche-switch');
  const elFicheResultats    = document.getElementById('comp-fiche-resultats');
  const elFicheCommentaires = document.getElementById('comp-fiche-commentaires');

  if (!elOnglets || !elClassementCorps) return; // page pas encore initialisée / version différente

  // Nombre de lignes toujours affichées dans le tableau de classement,
  // même vides : évite que la hauteur du tableau (et donc l'alignement
  // avec la fiche latérale) ne varie selon la taille réelle de la poule
  // (7 ou 8 clubs selon les phases).
  const ROWS_COUNT = 8;

  // État courant de l'affichage
  let equipeActiveId = data.equipes.length ? data.equipes[0].id : null;
  const phases       = data.phases.map(Number);
  let phaseActive    = phases.includes(Number(data.phaseDefaut)) ? Number(data.phaseDefaut) : phases[0];
  let journeeActive  = null;
  let ficheAffiche   = 'resultats'; // 'resultats' | 'commentaires'

  // ----------------------------------------------------------------
  // Onglets "Équipe 1 : D1", "Équipe 2 : D2"... (label dépend de la
  // phase active : la division peut changer entre phase 1 et 2)
  // ----------------------------------------------------------------
  function labelOnglet(eq) {
    const division = (eq.divisionParPhase && eq.divisionParPhase[phaseActive]) || '';
    return division ? `${eq.nomInterne} : ${division}` : eq.nomInterne;
  }

  function construireOnglets() {
    if (!data.equipes.length) {
      elOnglets.innerHTML = '<p class="comp-vide">Aucune équipe enregistrée pour le moment.</p>';
      return;
    }
    elOnglets.innerHTML = data.equipes.map((eq) => {
      const actif = eq.id === equipeActiveId ? ' comp-onglet--actif' : '';
      return `<button type="button" class="comp-onglet${actif}" data-equipe="${eq.id}" role="tab" aria-selected="${eq.id === equipeActiveId}">${escapeHtml(labelOnglet(eq))}</button>`;
    }).join('');
  }

  elOnglets.addEventListener('click', (e) => {
    const btn = e.target.closest('.comp-onglet');
    if (!btn) return;
    equipeActiveId = parseInt(btn.dataset.equipe, 10);
    construireOnglets();
    afficherClassement();
  });

  // Navigation clavier (gauche/droite/home/end) sur les onglets équipe
  elOnglets.addEventListener('keydown', (e) => {
    if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
    e.preventDefault();

    const tabs = [...elOnglets.querySelectorAll('[role="tab"]')];
    if (!tabs.length) return;
    let i = tabs.findIndex((b) => b.getAttribute('aria-selected') === 'true');
    if (i < 0) i = 0;

    if (e.key === 'ArrowRight') i = (i + 1) % tabs.length;
    if (e.key === 'ArrowLeft')  i = (i - 1 + tabs.length) % tabs.length;
    if (e.key === 'Home')       i = 0;
    if (e.key === 'End')        i = tabs.length - 1;

    tabs[i].click();
    tabs[i].focus();
  });

  // ----------------------------------------------------------------
  // Bascule Phase 1 / Phase 2 (agit sur classement, onglets ET journées dispo)
  // ----------------------------------------------------------------
  function majBoutonsPhase() {
    if (!elPhases) return;
    elPhases.querySelectorAll('.comp-phase-btn').forEach((b) => {
      const actif = parseInt(b.dataset.phase, 10) === phaseActive;
      b.classList.toggle('comp-phase-btn--actif', actif);
      b.setAttribute('aria-selected', actif ? 'true' : 'false');
    });
  }

  if (elPhases) {
    elPhases.addEventListener('click', (e) => {
      const btn = e.target.closest('.comp-phase-btn');
      if (!btn) return;
      phaseActive = parseInt(btn.dataset.phase, 10);
      majBoutonsPhase();
      construireOnglets(); // les libellés de division dépendent de la phase
      afficherClassement();
      journeeActive = null; // laisse construireSelectJournee choisir pour la nouvelle phase
      construireSelectJournee();
      afficherFiche();
    });
  }

  // ----------------------------------------------------------------
  // Tableau de classement (équipe + phase actives)
  // ----------------------------------------------------------------
  function afficherClassement() {
    const lignes = (data.classement[equipeActiveId] && data.classement[equipeActiveId][phaseActive]) || [];

    if (!lignes.length) {
      elClassementCorps.innerHTML = '<tr><td colspan="7" class="comp-vide">Aucun classement disponible pour cette phase.</td></tr>';
      return;
    }

    // On complète jusqu'à ROWS_COUNT avec des lignes vides (poules à 7
    // clubs par ex.) : la hauteur du tableau reste stable quelle que
    // soit la taille réelle de la poule.
    const lignesAffichees = lignes.slice(0, ROWS_COUNT);
    while (lignesAffichees.length < ROWS_COUNT) {
      lignesAffichees.push(null);
    }

    elClassementCorps.innerHTML = lignesAffichees.map((l) => {
      if (!l) {
        return `
      <tr class="comp-ligne-vide">
        <td class="comp-place">&nbsp;</td>
        <td class="comp-nom-club">&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td class="comp-col-affronte">&nbsp;</td>
      </tr>`;
      }
      return `
      <tr class="${l.estNotreEquipe ? 'comp-ligne-club' : ''}">
        <td class="comp-place">${l.place}</td>
        <td class="comp-nom-club">${escapeHtml(l.nomClub)}</td>
        <td>${l.points}</td>
        <td>${l.victoires}</td>
        <td>${l.nuls}</td>
        <td>${l.defaites}</td>
        <td class="comp-col-affronte">${l.estNotreEquipe ? '—' : (l.dejaAffronte ? '<span class="comp-coche" aria-label="Déjà affronté">✓</span>' : '')}</td>
      </tr>`;
    }).join('');
  }

  // ----------------------------------------------------------------
  // Sélecteur de journée (dépend de la phase active)
  // ----------------------------------------------------------------
  function journeesDisponibles() {
    const parPhase = data.resultats[phaseActive] || {};
    return Object.keys(parPhase).map(Number).sort((a, b) => a - b);
  }

  /** Dernière journée de la phase où au moins une rencontre a été disputée. */
  function derniereJourneeJouee(journees) {
    const parPhase = data.resultats[phaseActive] || {};
    const jouees = journees.filter((j) => (parPhase[j] || []).some((r) => STATUTS_DISPUTES.includes(r.statut)));
    return jouees.length ? jouees[jouees.length - 1] : journees[0];
  }

  function construireSelectJournee() {
    if (!elSelectJournee) return;
    const journees = journeesDisponibles();
    if (!journees.length) {
      elSelectJournee.innerHTML = '<option value="">—</option>';
      journeeActive = null;
      return;
    }
    if (!journeeActive || !journees.includes(journeeActive)) {
      const defaut = Number(data.journeeDefaut);
      journeeActive = (phaseActive === Number(data.phaseDefaut) && journees.includes(defaut))
        ? defaut
        : derniereJourneeJouee(journees);
    }
    elSelectJournee.innerHTML = journees.map((j) =>
      `<option value="${j}" ${j === journeeActive ? 'selected' : ''}>Journée ${j}</option>`
    ).join('');
  }

  if (elSelectJournee) {
    elSelectJournee.addEventListener('change', () => {
      journeeActive = parseInt(elSelectJournee.value, 10) || null;
      afficherFiche();
    });
  }

  // ----------------------------------------------------------------
  // Fiche latérale : Résultats ⇄ Commentaires
  // ----------------------------------------------------------------
  function commentairesJournee() {
    return (journeeActive && data.commentaires[phaseActive] && data.commentaires[phaseActive][journeeActive]) || [];
  }

  function resultatsJournee() {
    return (journeeActive && data.resultats[phaseActive] && data.resultats[phaseActive][journeeActive]) || [];
  }

  function setFicheState(show) {
    ficheAffiche = show ? 'resultats' : 'commentaires';
    if (elFicheResultats)    elFicheResultats.classList.toggle('comp-fiche-volet--actif', show);
    if (elFicheCommentaires) elFicheCommentaires.classList.toggle('comp-fiche-volet--actif', !show);
    if (elFicheSwitch) {
      elFicheSwitch.classList.toggle('comp-fiche-switch--retour', !show);
      elFicheSwitch.setAttribute('aria-label', show ? 'Afficher les commentaires' : 'Afficher les résultats');
    }
  }

  if (elFicheSwitch) {
    elFicheSwitch.addEventListener('click', () => setFicheState(ficheAffiche !== 'resultats'));
  }

  function score(r) {
    return (r.scoreNous != null && r.scoreAdversaire != null) ? ` ${r.scoreNous} - ${r.scoreAdversaire}` : '';
  }

  /** Classe CSS (suffixe) + texte d'issue d'une rencontre. */
  function decrireRencontre(r) {
    switch (r.statut) {
      case 'joue':
        return {
          classe: r.issue || 'nul',
          texte : ({ victoire: 'Victoire', nul: 'Match nul', defaite: 'Défaite' }[r.issue] || '') + score(r),
        };
      case 'forfait_adversaire': return { classe: 'victoire', texte: 'Victoire par forfait' + score(r) };
      case 'forfait_nous':       return { classe: 'defaite',  texte: 'Défaite par forfait' + score(r) };
      case 'exempt':             return { classe: 'avenir',   texte: 'Exempt cette journée' };
      default:                   return { classe: 'avenir',   texte: 'À venir' };
    }
  }

  function afficherFiche() {
    const journeeTxt = journeeActive ? `Journée ${journeeActive}` : '—';
    if (elJourneeLabel)    elJourneeLabel.textContent = journeeTxt;
    if (elJourneeLabelCom) elJourneeLabelCom.textContent = journeeTxt;

    // --- Résultats (toutes équipes, phase + journée actives) ---
    const lignesRes = resultatsJournee();
    if (elResultatsListe) {
      if (!lignesRes.length) {
        elResultatsListe.innerHTML = '<p class="comp-vide">Aucune rencontre pour cette journée.</p>';
      } else {
        elResultatsListe.innerHTML = lignesRes.map((r) => {
          const { classe, texte } = decrireRencontre(r);
          const prefixe = r.division ? `${escapeHtml(r.division)} : ` : '';
          const contre  = r.statut === 'exempt' ? ''
            : ` contre ${r.adversaire ? escapeHtml(r.adversaire) : '<em>adversaire à confirmer</em>'}`;
          return `
            <div class="comp-resultat-item comp-resultat--${classe}">
              <p class="comp-resultat-titre">${prefixe}${escapeHtml(r.nomOfficiel)}${contre}</p>
              <p class="comp-resultat-score">${escapeHtml(texte)}</p>
            </div>`;
        }).join('');
      }
    }

    // --- Commentaires (toutes équipes, phase + journée actives) ---
    const lignesCom = commentairesJournee();
    if (elCommentairesListe) {
      if (!lignesCom.length) {
        elCommentairesListe.innerHTML = '<p class="comp-vide">Aucun commentaire pour cette journée.</p>';
      } else {
        elCommentairesListe.innerHTML = lignesCom.map((c) => {
          const equipe  = [c.division, c.nomOfficiel].filter(Boolean).map(escapeHtml).join(' : ');
          const prefixe = equipe ? `<span class="comp-commentaire-equipe">${equipe}</span> — ` : '';
          return `
            <div class="comp-commentaire-item">
              <p>${prefixe}<strong>${escapeHtml(c.joueur)}</strong> — ${escapeHtml(c.texte)}</p>
            </div>`;
        }).join('');
      }
    }

    // --- Flèche de bascule : visible seulement si des commentaires existent ---
    const hasComments = lignesCom.length > 0;
    if (elFicheSwitch) elFicheSwitch.hidden = !hasComments;
    if (!hasComments) setFicheState(true);
    else setFicheState(ficheAffiche === 'resultats');
  }

  // ----------------------------------------------------------------
  // Utilitaire (échappement HTML simple)
  // ----------------------------------------------------------------
  function escapeHtml(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }

  // ----------------------------------------------------------------
  // Initialisation
  // ----------------------------------------------------------------
  majBoutonsPhase();
  construireOnglets();
  afficherClassement();
  construireSelectJournee();
  afficherFiche();

})();