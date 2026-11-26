// admin/JS/admin_competition_gestion.js
// Gestion des ÉQUIPES (enregistrement à part : une équipe doit exister
// en base avant qu'on lui associe un classement) et du CLASSEMENT +
// RÉSULTATS + COMMENTAIRES + réglages d'affichage (accumulés ici, un
// seul enregistrement groupé protégé par mot de passe).
//
// Règles (identiques à admin/competition.php) :
// - statut d'une rencontre : a_venir | joue | forfait_adversaire |
//   forfait_nous | exempt. Score et commentaires seulement si disputée.
// - notre ligne de classement = calculée depuis nos résultats ;
// - "déjà affronté" = un résultat disputé existe contre ce club ;
// - nombre de journées = taille de la poule (exempt si impair).

(function () {
  'use strict';

  const AJAX = window.SITE_URL + '/admin/competition.php';

  const STATUTS = {
    a_venir:            'À venir',
    joue:               'Jouée',
    forfait_adversaire: 'Forfait adverse',
    forfait_nous:       'Forfait Brunoy',
    exempt:             'Exempt',
  };
  const STATUTS_DISPUTES = ['joue', 'forfait_adversaire', 'forfait_nous'];

  function echapper(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
  }

  function nbJourneesPoule(nbClubs) {
    if (nbClubs < 2) return 0;
    return nbClubs % 2 === 0 ? nbClubs - 1 : nbClubs;
  }

  // ================================================================
  // ÉTAT LOCAL + suivi des modifications non enregistrées
  // ================================================================
  const divisionsInit = window.DIVISIONS_INIT || {};
  let equipesState = (window.EQUIPES_INIT || []).map((e) => ({
    id: e.id,
    nom_interne: e.nom_interne,
    nom_officiel: e.nom_officiel,
    ordre_affichage: e.ordre_affichage,
    division_phase1: (divisionsInit[e.id] && divisionsInit[e.id][1]) || '',
    division_phase2: (divisionsInit[e.id] && divisionsInit[e.id][2]) || '',
  }));
  let equipesSupprimer = [];

  // classementState : { "equipeId_phase": [ {place, nom_club, est_notre_equipe, victoires, nuls, defaites}, ... ] }
  const classementState = JSON.parse(JSON.stringify(window.CLASSEMENT_INIT || {}));

  let resultatsState        = (window.RESULTATS_INIT || []).map(normaliserResultat);
  const resultatsSupprimer  = [];
  let commentairesState     = (window.COMMENTAIRES_INIT || []).map(normaliserCommentaire);
  const commentairesSupprimer = [];

  const reglages = Object.assign({ phase_defaut: '1', journee_defaut: '' }, window.REGLAGES_INIT || {});

  let modifEquipes = false;
  let modifDonnees = false;
  function marquerEquipes() { modifEquipes = true; }
  function marquerDonnees() { modifDonnees = true; }
  window.addEventListener('beforeunload', (e) => {
    if (modifEquipes || modifDonnees) { e.preventDefault(); e.returnValue = ''; }
  });

  function entierOuNull(v) {
    if (v === null || v === undefined || v === '') return null;
    const n = parseInt(v, 10);
    return isNaN(n) ? null : Math.max(0, n);
  }

  function normaliserResultat(r) {
    return {
      id: parseInt(r.id, 10) || null,
      equipe_id: parseInt(r.equipe_id, 10),
      phase: parseInt(r.phase, 10),
      journee: parseInt(r.journee, 10),
      statut: r.statut || 'a_venir',
      adversaire: r.adversaire || '',
      score_nous: entierOuNull(r.score_nous),
      score_adversaire: entierOuNull(r.score_adversaire),
    };
  }
  function normaliserCommentaire(c) {
    return {
      id: parseInt(c.id, 10) || null,
      equipe_id: parseInt(c.equipe_id, 10),
      phase: parseInt(c.phase, 10),
      journee: parseInt(c.journee, 10),
      joueur: c.joueur || '',
      texte: c.texte || '',
    };
  }

  function resultatsDuGroupe(equipeId, phase) {
    return resultatsState.filter((r) => r.equipe_id === equipeId && r.phase === phase);
  }

  /** Notre ligne : V/N/D calculés depuis nos résultats disputés. */
  function statsNous(equipeId, phase) {
    const s = { victoires: 0, nuls: 0, defaites: 0 };
    resultatsDuGroupe(equipeId, phase).forEach((r) => {
      if (r.statut === 'forfait_adversaire') s.victoires++;
      else if (r.statut === 'joue') {
        if (r.score_nous > r.score_adversaire) s.victoires++;
        else if (r.score_nous === r.score_adversaire) s.nuls++;
        else s.defaites++;
      }
    });
    return s;
  }

  // toast() / demanderMotDePasse() : fournies par admin/JS/admin_commun.js

  // ================================================================
  // ONGLETS (la barre "Enregistrer classement & résultats" ne
  // s'affiche que sur les onglets qu'elle enregistre)
  // ================================================================
  const barreDonnees = document.getElementById('barre-donnees');
  document.querySelectorAll('.cr-onglet').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.cr-onglet').forEach((b) => b.classList.remove('active'));
      document.querySelectorAll('.cr-panneau').forEach((p) => { p.hidden = true; });
      btn.classList.add('active');
      document.getElementById(btn.dataset.cible).hidden = false;
      barreDonnees.hidden = btn.dataset.cible === 'onglet-equipes';
      if (btn.dataset.cible === 'onglet-classement') rendreClassement();
      if (btn.dataset.cible === 'onglet-resultats') rendreFiche();
    });
  });

  // ================================================================
  // ONGLET 1 — ÉQUIPES
  // ================================================================
  const conteneurEquipes = document.getElementById('liste-equipes');

  function rendreEquipes() {
    conteneurEquipes.innerHTML = '';

    if (!equipesState.length) {
      conteneurEquipes.innerHTML = '<p class="cr-aide">Aucune équipe pour le moment.</p>';
    }

    equipesState.forEach((eq, index) => {
      const carte = document.createElement('div');
      carte.className = 'cr-carte-groupe';

      carte.innerHTML = `
        <div class="cr-carte-label-row">
          <input type="text" class="cr-input-titre-carte eq-nom-interne" placeholder="Nom interne (ex. Équipe 1)" value="${echapper(eq.nom_interne)}">
          <button class="ed-btn-del-carte" type="button" title="Supprimer cette équipe">&#10005;</button>
        </div>
        <div class="comp-admin-ligne-champs">
          <div class="form-groupe">
            <label>Nom officiel <small>(ex. Brunoy 1)</small></label>
            <input type="text" class="eq-nom-officiel" value="${echapper(eq.nom_officiel)}">
          </div>
          <div class="form-groupe form-groupe--etroit">
            <label>Ordre</label>
            <input type="number" class="eq-ordre" value="${eq.ordre_affichage ?? 0}">
          </div>
        </div>
        <div class="comp-admin-ligne-champs">
          <div class="form-groupe">
            <label>Division P1</label>
            <input type="text" class="eq-division-p1" placeholder="Ex. D1" value="${echapper(eq.division_phase1)}">
          </div>
          <div class="form-groupe">
            <label>Division P2 <small>(si connue)</small></label>
            <input type="text" class="eq-division-p2" placeholder="Ex. D1" value="${echapper(eq.division_phase2)}">
          </div>
        </div>
      `;

      const champ = (sel, cle, conv = (v) => v) => carte.querySelector(sel).addEventListener('input', (e) => {
        eq[cle] = conv(e.target.value);
        marquerEquipes();
      });
      champ('.eq-nom-interne', 'nom_interne');
      champ('.eq-nom-officiel', 'nom_officiel');
      champ('.eq-ordre', 'ordre_affichage', (v) => parseInt(v, 10) || 0);
      champ('.eq-division-p1', 'division_phase1');
      champ('.eq-division-p2', 'division_phase2');

      carte.querySelector('.ed-btn-del-carte').addEventListener('click', () => {
        const msg = eq.id
          ? `Supprimer "${eq.nom_interne}" ? Son classement, ses résultats et ses commentaires seront aussi supprimés définitivement.`
          : 'Retirer cette équipe non enregistrée ?';
        if (!confirm(msg)) return;
        if (eq.id) equipesSupprimer.push(eq.id);
        equipesState.splice(index, 1);
        marquerEquipes();
        rendreEquipes();
      });

      conteneurEquipes.appendChild(carte);
    });
  }

  document.getElementById('btn-ajouter-equipe').addEventListener('click', () => {
    const maxOrdre = equipesState.reduce((m, e) => Math.max(m, e.ordre_affichage || 0), 0);
    equipesState.push({
      id: null, nom_interne: '', nom_officiel: '', ordre_affichage: maxOrdre + 1,
      division_phase1: '', division_phase2: '',
    });
    marquerEquipes();
    rendreEquipes();
  });

  document.getElementById('btn-enregistrer-equipes').addEventListener('click', () => {
    // L'enregistrement des équipes recharge la page : on évite de perdre
    // un classement ou des résultats saisis mais pas encore enregistrés.
    if (modifDonnees && !confirm('Des modifications de classement/résultats ne sont pas enregistrées et seront perdues. Continuer ?')) return;

    envoyer('sauver_equipes', {
      equipes: JSON.stringify(equipesState),
      equipes_supprimer: JSON.stringify(equipesSupprimer),
    }, 'Équipes enregistrées');
  });

  rendreEquipes();

  // ================================================================
  // ONGLET 2 — CLASSEMENT
  // ================================================================
  const selectClassementEquipe = document.getElementById('classement-select-equipe');
  const selectClassementPhase  = document.getElementById('classement-select-phase');
  const conteneurClassement    = document.getElementById('classement-tableau');

  function peuplerSelectEquipes(select) {
    const equipes = equipesState.filter((e) => e.id);
    if (!equipes.length) {
      select.innerHTML = '<option value="">Aucune équipe enregistrée</option>';
      return;
    }
    select.innerHTML = equipes.map((e) => `<option value="${e.id}">${echapper(e.nom_interne)} (${echapper(e.nom_officiel)})</option>`).join('');
  }

  peuplerSelectEquipes(selectClassementEquipe);

  function points(l) { return l.victoires * 3 + l.nuls * 2 + l.defaites; }

  /** Recalcule notre ligne ; la position dans le tableau fait la place. */
  function recalculerPoule(cle) {
    const [equipeId, phase] = cle.split('_').map(Number);
    const lignes = classementState[cle] || [];
    const nous = statsNous(equipeId, phase);
    lignes.forEach((l, i) => {
      if (l.est_notre_equipe) Object.assign(l, nous);
      l.place = i + 1;
    });
    return lignes;
  }

  function rendreClassement() {
    if (!selectClassementEquipe.value) {
      conteneurClassement.innerHTML = '<p class="cr-aide">Enregistre au moins une équipe dans l\'onglet Équipes pour commencer.</p>';
      return;
    }

    const equipeId = parseInt(selectClassementEquipe.value, 10);
    const phase    = parseInt(selectClassementPhase.value, 10);
    const cle      = `${equipeId}_${phase}`;
    if (!classementState[cle]) {
      const equipe = equipesState.find((e) => e.id === equipeId);
      // Nouvelle poule : on commence par notre propre ligne.
      classementState[cle] = [{ place: 1, nom_club: equipe ? equipe.nom_officiel : '', est_notre_equipe: true, victoires: 0, nuls: 0, defaites: 0 }];
    }

    const lignes = recalculerPoule(cle);
    const maxMatchs = Math.max(0, lignes.length - 1);
    const affrontes = new Set(resultatsDuGroupe(equipeId, phase)
      .filter((r) => STATUTS_DISPUTES.includes(r.statut))
      .map((r) => r.adversaire));

    conteneurClassement.innerHTML = `
      <table class="comp-admin-tableau">
        <thead>
          <tr>
            <th></th><th>Place</th><th>Club</th><th>Pts</th>
            <th>Vic.</th><th>Nul</th><th>Déf.</th><th>Déjà affr.</th><th></th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    `;
    const corps = conteneurClassement.querySelector('tbody');

    lignes.forEach((ligne, index) => {
      const total = ligne.victoires + ligne.nuls + ligne.defaites;
      const tr = document.createElement('tr');
      if (ligne.est_notre_equipe) tr.className = 'comp-admin-ligne-nous';

      const compteur = (champ) => ligne.est_notre_equipe
        ? `<span class="comp-admin-calcule" title="Calculé depuis nos résultats">${ligne[champ]}</span>`
        : `<div class="comp-admin-compteur">
             <button type="button" class="comp-admin-btn-icone" data-action="moins" data-champ="${champ}" ${ligne[champ] === 0 ? 'disabled' : ''}>−</button>
             <span>${ligne[champ]}</span>
             <button type="button" class="comp-admin-btn-icone" data-action="plus" data-champ="${champ}" ${total >= maxMatchs ? 'disabled' : ''}>+</button>
           </div>`;

      tr.innerHTML = `
        <td><div class="comp-admin-reorder">
          <button type="button" class="comp-admin-btn-icone" data-reorder="-1" ${index === 0 ? 'disabled' : ''} title="Monter">▲</button>
          <button type="button" class="comp-admin-btn-icone" data-reorder="1" ${index === lignes.length - 1 ? 'disabled' : ''} title="Descendre">▼</button>
        </div></td>
        <td class="comp-admin-place">${ligne.place}</td>
        <td><input type="text" class="cl-nom-club" value="${echapper(ligne.nom_club)}" ${ligne.est_notre_equipe ? 'placeholder="Notre équipe"' : ''}></td>
        <td class="comp-admin-points">${points(ligne)}</td>
        <td>${compteur('victoires')}</td>
        <td>${compteur('nuls')}</td>
        <td>${compteur('defaites')}</td>
        <td class="comp-admin-deja">${ligne.est_notre_equipe ? '—' : (affrontes.has(ligne.nom_club) ? '<span class="comp-admin-coche">✓</span>' : '')}</td>
        <td><button type="button" class="ed-btn-del-carte" title="Supprimer cette ligne">&#10005;</button></td>
      `;

      // Renommer un club met aussi à jour les résultats qui le citent
      const inputNom = tr.querySelector('.cl-nom-club');
      let ancienNom = ligne.nom_club;
      inputNom.addEventListener('input', (e) => { ligne.nom_club = e.target.value; marquerDonnees(); });
      inputNom.addEventListener('change', () => {
        resultatsDuGroupe(equipeId, phase).forEach((r) => { if (r.adversaire === ancienNom) r.adversaire = ligne.nom_club; });
        ancienNom = ligne.nom_club;
      });

      tr.querySelectorAll('[data-action]').forEach((btn) => {
        btn.addEventListener('click', () => {
          ligne[btn.dataset.champ] += btn.dataset.action === 'plus' ? 1 : -1;
          marquerDonnees();
          rendreClassement();
        });
      });

      tr.querySelectorAll('[data-reorder]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const cible = index + parseInt(btn.dataset.reorder, 10);
          [lignes[index], lignes[cible]] = [lignes[cible], lignes[index]];
          marquerDonnees();
          rendreClassement();
        });
      });

      tr.querySelector('.ed-btn-del-carte').addEventListener('click', () => {
        if (!ligne.est_notre_equipe && resultatsDuGroupe(equipeId, phase).some((r) => r.adversaire === ligne.nom_club)) {
          toast(`"${ligne.nom_club}" a un résultat saisi : supprime-le d'abord dans l'onglet Résultats.`, 'err');
          return;
        }
        const msg = ligne.est_notre_equipe
          ? 'Supprimer NOTRE PROPRE ligne de ce classement ? (rarement voulu)'
          : `Supprimer "${ligne.nom_club}" du classement ?`;
        if (!confirm(msg)) return;
        lignes.splice(index, 1);
        marquerDonnees();
        rendreClassement();
      });

      corps.appendChild(tr);
    });
  }

  selectClassementEquipe.addEventListener('change', rendreClassement);
  selectClassementPhase.addEventListener('change', rendreClassement);
  rendreClassement();

  document.getElementById('btn-ajouter-ligne-classement').addEventListener('click', () => {
    if (!selectClassementEquipe.value) { toast('Choisis une équipe d\'abord.', 'err'); return; }
    const cle = `${selectClassementEquipe.value}_${selectClassementPhase.value}`;
    classementState[cle].push({ place: 0, nom_club: '', est_notre_equipe: false, victoires: 0, nuls: 0, defaites: 0 });
    marquerDonnees();
    rendreClassement();
  });

  // ================================================================
  // ONGLET 3 — RÉSULTATS & COMMENTAIRES
  // ================================================================
  const selectResEquipe  = document.getElementById('resultats-select-equipe');
  const selectResPhase   = document.getElementById('resultats-select-phase');
  const selectResJournee = document.getElementById('resultats-select-journee');
  const conteneurFiche   = document.getElementById('resultat-fiche');

  peuplerSelectEquipes(selectResEquipe);

  /** Journées = taille de la poule ; conserve la journée choisie si possible. */
  function peuplerJournees(equipeId, phase) {
    const poule = classementState[`${equipeId}_${phase}`] || [];
    const nbJ = nbJourneesPoule(poule.length);
    const actuelle = parseInt(selectResJournee.value, 10) || 1;
    selectResJournee.innerHTML = Array.from({ length: nbJ }, (_, i) => i + 1).map((j) => {
      const r = resultatsDuGroupe(equipeId, phase).find((x) => x.journee === j);
      const etat = r ? ` — ${STATUTS[r.statut]}${r.adversaire ? ' · ' + r.adversaire : ''}` : '';
      return `<option value="${j}" ${j === actuelle ? 'selected' : ''}>Journée ${j}${echapper(etat)}</option>`;
    }).join('');
    return { poule, nbJ };
  }

  /** Clubs de la poule pas encore utilisés à une AUTRE journée (+ l'adversaire actuel). */
  function adversairesDisponibles(equipeId, phase, journee, actuel) {
    const clubs = (classementState[`${equipeId}_${phase}`] || [])
      .filter((l) => !l.est_notre_equipe && l.nom_club.trim() !== '')
      .map((l) => l.nom_club);
    const utilises = new Set(resultatsDuGroupe(equipeId, phase).filter((r) => r.journee !== journee).map((r) => r.adversaire));
    const dispo = clubs.filter((c) => !utilises.has(c));
    if (actuel && !dispo.includes(actuel)) dispo.unshift(actuel);
    return dispo;
  }

  function supprimerCommentairesDe(equipeId, phase, journee) {
    commentairesState = commentairesState.filter((c) => {
      const concerne = c.equipe_id === equipeId && c.phase === phase && c.journee === journee;
      if (concerne && c.id) commentairesSupprimer.push(c.id);
      return !concerne;
    });
  }

  function rendreFiche() {
    if (!selectResEquipe.value) {
      conteneurFiche.innerHTML = '<p class="cr-aide">Enregistre au moins une équipe dans l\'onglet Équipes pour commencer.</p>';
      return;
    }

    const equipeId = parseInt(selectResEquipe.value, 10);
    const phase    = parseInt(selectResPhase.value, 10);
    const { poule, nbJ } = peuplerJournees(equipeId, phase);

    if (!nbJ) {
      conteneurFiche.innerHTML = '<p class="cr-aide">Ajoute d\'abord les clubs de la poule dans l\'onglet Classement.</p>';
      return;
    }

    const journee  = parseInt(selectResJournee.value, 10);
    let resultat   = resultatsState.find((r) => r.equipe_id === equipeId && r.phase === phase && r.journee === journee) || null;
    const brouillon = resultat || { id: null, equipe_id: equipeId, phase, journee, statut: 'a_venir', adversaire: '', score_nous: null, score_adversaire: null };
    const dispute  = STATUTS_DISPUTES.includes(brouillon.statut);
    const exemptOk = poule.length % 2 === 1;
    const options  = adversairesDisponibles(equipeId, phase, journee, brouillon.adversaire);

    /** Une journée existe dès qu'elle a un adversaire ou un statut autre que "à venir". */
    function enregistrerBrouillon() {
      const vide = brouillon.statut === 'a_venir' && !brouillon.adversaire;
      if (!resultat && !vide) { resultatsState.push(brouillon); resultat = brouillon; }
      marquerDonnees();
    }

    conteneurFiche.innerHTML = `
      <div class="cr-carte-groupe">
        <div class="comp-admin-statuts" role="group" aria-label="Statut de la rencontre">
          ${Object.entries(STATUTS).filter(([s]) => s !== 'exempt' || exemptOk || brouillon.statut === 'exempt').map(([s, lib]) =>
            `<button type="button" class="comp-admin-mention-btn ${brouillon.statut === s ? 'comp-admin-mention-btn--actif' : ''}" data-statut="${s}">${lib}</button>`
          ).join('')}
        </div>

        <div class="comp-admin-ligne-champs">
          ${brouillon.statut === 'exempt' ? '' : `
          <div class="form-groupe">
            <label>Adversaire</label>
            <select id="res-adversaire" class="comp-admin-select">
              <option value="">— Choisir —</option>
              ${options.map((o) => `<option value="${echapper(o)}" ${o === brouillon.adversaire ? 'selected' : ''}>${echapper(o)}</option>`).join('')}
            </select>
          </div>`}
          ${dispute ? `
          <div class="form-groupe form-groupe--etroit">
            <label>Score Brunoy</label>
            <input type="number" id="res-score-nous" min="0" value="${brouillon.score_nous ?? ''}" ${brouillon.statut !== 'joue' ? 'placeholder="facultatif"' : ''}>
          </div>
          <div class="form-groupe form-groupe--etroit">
            <label>Score adverse</label>
            <input type="number" id="res-score-adversaire" min="0" value="${brouillon.score_adversaire ?? ''}" ${brouillon.statut !== 'joue' ? 'placeholder="facultatif"' : ''}>
          </div>` : ''}
        </div>

        ${resultat ? '<div class="ed-btn-row"><button class="admin-btn-lien admin-btn-danger" id="res-supprimer" type="button">Vider cette journée</button></div>' : ''}
      </div>

      <label class="cr-soustitre-champ comp-admin-titre-com">Commentaires</label>
      ${dispute ? `
        <div id="res-commentaires"></div>
        <div class="ed-btn-row">
          <button class="btn-outline btn-petit" id="res-ajouter-commentaire" type="button">+ Ajouter un commentaire</button>
        </div>` : '<p class="cr-aide">Les commentaires s\'ajoutent une fois la rencontre jouée.</p>'}
    `;

    // --- Statut ---
    conteneurFiche.querySelectorAll('[data-statut]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const statut = btn.dataset.statut;
        const aDesCommentaires = commentairesState.some((c) => c.equipe_id === equipeId && c.phase === phase && c.journee === journee);
        if (!STATUTS_DISPUTES.includes(statut) && aDesCommentaires
            && !confirm('Les commentaires de cette journée seront supprimés. Continuer ?')) return;
        if (!STATUTS_DISPUTES.includes(statut)) {
          brouillon.score_nous = brouillon.score_adversaire = null;
          supprimerCommentairesDe(equipeId, phase, journee);
        }
        if (statut === 'exempt') brouillon.adversaire = '';
        brouillon.statut = statut;
        enregistrerBrouillon();
        rendreFiche();
      });
    });

    // --- Adversaire / scores ---
    const selAdv = document.getElementById('res-adversaire');
    if (selAdv) selAdv.addEventListener('change', (e) => { brouillon.adversaire = e.target.value; enregistrerBrouillon(); peuplerJournees(equipeId, phase); });
    ['nous', 'adversaire'].forEach((cote) => {
      const input = document.getElementById(`res-score-${cote}`);
      if (input) input.addEventListener('input', (e) => { brouillon[`score_${cote}`] = entierOuNull(e.target.value); enregistrerBrouillon(); });
    });

    // --- Vider la journée (résultat + commentaires) ---
    const btnSupprimer = document.getElementById('res-supprimer');
    if (btnSupprimer) {
      btnSupprimer.addEventListener('click', () => {
        if (!confirm('Vider cette journée ? Le résultat et ses commentaires seront supprimés.')) return;
        if (resultat.id) resultatsSupprimer.push(resultat.id);
        resultatsState = resultatsState.filter((r) => r !== resultat);
        supprimerCommentairesDe(equipeId, phase, journee);
        marquerDonnees();
        rendreFiche();
      });
    }

    if (!dispute) return;

    // --- Commentaires (seulement sur une rencontre disputée) ---
    const conteneurCom = document.getElementById('res-commentaires');
    function rendreCommentaires() {
      const liste = commentairesState.filter((c) => c.equipe_id === equipeId && c.phase === phase && c.journee === journee);
      conteneurCom.innerHTML = liste.length ? '' : '<p class="cr-aide">Aucun commentaire pour cette rencontre.</p>';
      liste.forEach((c) => {
        const ligne = document.createElement('div');
        ligne.className = 'comp-admin-commentaire-ligne';
        ligne.innerHTML = `
          <input type="text" class="com-joueur" placeholder="Joueur(s)" value="${echapper(c.joueur)}">
          <textarea class="com-texte" rows="2" placeholder="Commentaire...">${echapper(c.texte)}</textarea>
          <button type="button" class="ed-btn-del-carte" title="Supprimer">&#10005;</button>
        `;
        ligne.querySelector('.com-joueur').addEventListener('input', (e) => { c.joueur = e.target.value; marquerDonnees(); });
        ligne.querySelector('.com-texte').addEventListener('input', (e) => { c.texte = e.target.value; marquerDonnees(); });
        ligne.querySelector('.ed-btn-del-carte').addEventListener('click', () => {
          if (!confirm('Supprimer ce commentaire ?')) return;
          if (c.id) commentairesSupprimer.push(c.id);
          commentairesState = commentairesState.filter((x) => x !== c);
          marquerDonnees();
          rendreCommentaires();
        });
        conteneurCom.appendChild(ligne);
      });
    }
    rendreCommentaires();

    document.getElementById('res-ajouter-commentaire').addEventListener('click', () => {
      commentairesState.push({ id: null, equipe_id: equipeId, phase, journee, joueur: '', texte: '' });
      rendreCommentaires();
    });
  }

  selectResEquipe.addEventListener('change', rendreFiche);
  selectResPhase.addEventListener('change', rendreFiche);
  selectResJournee.addEventListener('change', rendreFiche);

  // ================================================================
  // RÉGLAGES — phase / journée affichées à l'ouverture du site
  // ================================================================
  const selectPhaseDefaut   = document.getElementById('reglage-phase-defaut');
  const selectJourneeDefaut = document.getElementById('reglage-journee-defaut');
  const nbJMax = Math.max(0, ...Object.values(classementState).map((p) => nbJourneesPoule(p.length)));
  selectJourneeDefaut.innerHTML = '<option value="">Automatique (dernière journée jouée)</option>'
    + Array.from({ length: Math.max(nbJMax, parseInt(reglages.journee_defaut, 10) || 0) }, (_, i) => i + 1)
      .map((j) => `<option value="${j}">Journée ${j}</option>`).join('');
  selectPhaseDefaut.value   = reglages.phase_defaut || '1';
  selectJourneeDefaut.value = reglages.journee_defaut || '';
  selectPhaseDefaut.addEventListener('change', () => { reglages.phase_defaut = selectPhaseDefaut.value; marquerDonnees(); });
  selectJourneeDefaut.addEventListener('change', () => { reglages.journee_defaut = selectJourneeDefaut.value; marquerDonnees(); });

  // ================================================================
  // ENVOI (mot de passe commun) — puis rechargement de la page
  // ================================================================
  function envoyer(action, champs, msgOk) {
    demanderMotDePasse(async (mdp) => {
      const fd = new FormData();
      fd.append('action', action);
      fd.append('mdp_confirm', mdp);
      Object.entries(champs).forEach(([k, v]) => fd.append(k, v));

      let json;
      try {
        json = await (await fetch(AJAX, { method: 'POST', body: fd })).json();
      } catch {
        toast('Erreur réseau', 'err');
        return true;
      }

      if (!json.ok) {
        if ((json.msg || '').includes('Mot de passe')) return false;
        toast(json.msg || 'Erreur lors de l\'enregistrement.', 'err');
        return true;
      }

      toast(msgOk, 'ok');
      modifEquipes = modifDonnees = false;
      setTimeout(() => location.reload(), 600);
      return true;
    });
  }

  document.getElementById('btn-enregistrer-donnees').addEventListener('click', () => {
    // Commentaires totalement vides : ajoutés puis abandonnés, on les ignore.
    const commentairesUtiles = commentairesState.filter((c) => c.joueur.trim() !== '' || c.texte.trim() !== '');
    Object.keys(classementState).forEach(recalculerPoule);

    envoyer('sauver_donnees', {
      classement: JSON.stringify(classementState),
      resultats: JSON.stringify(resultatsState),
      resultats_supprimer: JSON.stringify(resultatsSupprimer),
      commentaires: JSON.stringify(commentairesUtiles),
      commentaires_supprimer: JSON.stringify(commentairesSupprimer),
      reglages: JSON.stringify(reglages),
    }, 'Classement, résultats et commentaires enregistrés');
  });

  // ================================================================
  // RÉINITIALISATION DE SAISON
  // ================================================================
  document.getElementById('btn-reset-saison').addEventListener('click', () => {
    if (!confirm('Réinitialiser la saison ? Classements, résultats, commentaires et divisions seront définitivement supprimés (les équipes sont conservées). Cette action est irréversible.')) return;
    envoyer('reset_saison', {}, 'Saison réinitialisée');
  });

})();
