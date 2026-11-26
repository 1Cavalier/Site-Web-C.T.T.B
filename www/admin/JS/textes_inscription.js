// admin/JS/textes_inscription.js
// Onglets, listes dynamiques (cartes/sections, paragraphes, lignes de tarifs),
// brouillon en session + aperçu live, sauvegarde finale par mot de passe.

(function () {
  'use strict';

  const brouillon = {}; // { cle: valeur (string ou JSON.stringify(...)) }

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
    const iframe = document.getElementById('apercu-inscription');
    if (iframe) {
      const base = iframe.src.split('&t=')[0];
      iframe.src = base + '&t=' + Date.now();
    }
  }

  function envoyerBrouillon() {
    const params = new URLSearchParams();
    params.set('action', 'brouillon');
    params.set('textes', JSON.stringify(brouillon));
    return fetch(window.location.pathname, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: params.toString(),
    }).then((r) => r.json());
  }

  /** Sauve une clé du brouillon localement, l'envoie, affiche un toast et rafraîchit l'aperçu. */
  function validerCle(cle, valeur, btn) {
    brouillon[cle] = valeur;
    const texteOriginal = btn ? btn.textContent : null;
    if (btn) { btn.disabled = true; btn.textContent = '…'; }

    return envoyerBrouillon()
      .then((data) => {
        if (btn) { btn.disabled = false; btn.textContent = texteOriginal; }
        if (data.ok) {
          afficherToast('Mis à jour dans le brouillon ✓', true);
          rafraichirApercu();
        } else {
          afficherToast('Erreur : ' + (data.erreur || ''), false);
        }
      })
      .catch(() => {
        if (btn) { btn.disabled = false; btn.textContent = texteOriginal; }
        afficherToast('Erreur réseau', false);
      });
  }

  // ============================================================
  // 1. ONGLETS
  // ============================================================
  function initOnglets() {
    const onglets  = document.querySelectorAll('.cr-onglet');
    const panneaux = document.querySelectorAll('.cr-panneau');
    onglets.forEach((btn) => {
      btn.addEventListener('click', () => {
        onglets.forEach((b) => b.classList.remove('active'));
        panneaux.forEach((p) => p.setAttribute('hidden', ''));
        btn.classList.add('active');
        const cible = document.getElementById(btn.dataset.cible);
        if (cible) cible.removeAttribute('hidden');
      });
    });
  }

  // ============================================================
  // 2. CHAMPS SIMPLES (data-action="valider-texte")
  // ============================================================
  function initValiderTexte() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-action="valider-texte"]');
      if (!btn) return;
      const source = document.getElementById(btn.dataset.source);
      if (!source) return;
      validerCle(btn.dataset.cle, source.value, btn);
    });
  }

  // ============================================================
  // 3. (Ordre des sections retiré : ordre figé Documents → Tarifs)
  // ============================================================

  // ============================================================
  // 4. LES 4 ÉTAPES — sections (texte simple OU médical) dynamiques
  // ============================================================
  const ICONES_DISPONIBLES = [
    ['profil', 'Profil'],
    ['medical', 'Médical'],
    ['formulaire', 'Formulaire'],
    ['paiement', 'Paiement'],
    ['info', 'Info'],
  ];

  function optionsIcones(selection = 'info') {
    return ICONES_DISPONIBLES.map(([val, label]) =>
      `<option value="${val}"${val === selection ? ' selected' : ''}>${label}</option>`
    ).join('');
  }

  function escAttr(s) { return String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;'); }
  function escHtml(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

  /** Une ligne de cas médical (profil + règle). */
  function creerMedicCas(profil = '', texte = '') {
    const div = document.createElement('div');
    div.className = 'cr-medic-cas-ligne';
    div.innerHTML = `
      <input type="text" class="cr-medic-profil" placeholder="Profil (ex : Mineurs (en 2026))" value="${escAttr(profil)}">
      <textarea class="cr-medic-regle" rows="2" placeholder="Règle applicable">${escHtml(texte)}</textarea>
      <button class="ed-btn-del-carte" data-action="supprimer-medic-cas" type="button" title="Supprimer ce cas">&#10005;</button>
    `;
    return div;
  }

  /** Une section = une étape. Peut contenir des cas + note (mode médical). */
  function creerSectionDoc(section = {}) {
    const titre = section.titre || '';
    const icone = section.icone || 'info';
    const texte = section.texte || '';
    const cas   = Array.isArray(section.cas) ? section.cas : [];
    const note  = section.note || '';
    const estMedic = icone === 'medical' || cas.length > 0;

    const div = document.createElement('div');
    div.className = 'cr-section-doc' + (estMedic ? ' cr-section-doc--medical' : '');
    div.innerHTML = `
      <div class="cr-section-doc-ligne1">
        <input type="text" class="cr-input-titre-section" placeholder="Titre de l'étape" value="${escAttr(titre)}">
        <select class="cr-select-icone">${optionsIcones(icone)}</select>
      </div>

      <div class="cr-section-simple"${estMedic ? ' hidden' : ''}>
        <textarea class="cr-textarea-section" rows="2" placeholder="Description de l'étape">${escHtml(texte)}</textarea>
      </div>

      <div class="cr-section-medical"${estMedic ? '' : ' hidden'}>
        <label class="cr-soustitre-champ">Cas par profil</label>
        <div class="cr-medic-cas"></div>
        <button class="ed-btn-add" data-action="ajouter-medic-cas" type="button">+ Ajouter un cas</button>
        <label class="cr-soustitre-champ" style="margin-top: 12px;">Note (encart PPS sous les cas)</label>
        <textarea class="cr-medic-note" rows="4" placeholder="Texte de la note PPS">${escHtml(note)}</textarea>
      </div>

      <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-section" type="button">Supprimer cette étape</button>
    `;
    const zoneCas = div.querySelector('.cr-medic-cas');
    cas.forEach((c) => zoneCas.appendChild(creerMedicCas(c.profil, c.texte)));
    return div;
  }

  function creerCarteDoc() {
    const div = document.createElement('div');
    div.className = 'cr-carte-groupe cr-carte-document';
    div.innerHTML = `
      <div class="cr-carte-groupe-entete cr-carte-label-row">
        <input type="text" class="cr-input-titre-carte" placeholder="Titre du groupe (interne, non affiché)">
        <button class="ed-btn-del-carte" data-action="supprimer-carte" type="button" title="Supprimer ce groupe">&#10005;</button>
      </div>
      <div class="cr-sections-carte"></div>
      <button class="ed-btn-add" data-action="ajouter-section" type="button">+ Ajouter une étape</button>
    `;
    div.querySelector('.cr-sections-carte').appendChild(creerSectionDoc());
    return div;
  }

  /** Bascule une section entre mode simple et mode médical selon l'icône choisie. */
  function appliquerModeSection(sectionEl) {
    const icone = sectionEl.querySelector('.cr-select-icone').value;
    const estMedic = icone === 'medical';
    const simple = sectionEl.querySelector('.cr-section-simple');
    const medical = sectionEl.querySelector('.cr-section-medical');
    sectionEl.classList.toggle('cr-section-doc--medical', estMedic);
    if (simple) simple.hidden = estMedic;
    if (medical) medical.hidden = !estMedic;
    // Si on passe en médical et qu'aucun cas n'existe encore, on en amorce un.
    if (estMedic && medical && !medical.querySelector('.cr-medic-cas-ligne')) {
      medical.querySelector('.cr-medic-cas').appendChild(creerMedicCas());
    }
  }

  function collecterEtEnregistrerDocuments(btnValider) {
    const conteneur = document.getElementById('documents-cartes');
    if (!conteneur) return;
    const cartes = Array.from(conteneur.querySelectorAll('.cr-carte-document')).map((carteEl) => {
      const titre = carteEl.querySelector('.cr-input-titre-carte').value;
      const sections = Array.from(carteEl.querySelectorAll('.cr-section-doc')).map((secEl) => {
        const icone = secEl.querySelector('.cr-select-icone').value;
        const base = { titre: secEl.querySelector('.cr-input-titre-section').value, icone };
        if (icone === 'medical') {
          base.cas = Array.from(secEl.querySelectorAll('.cr-medic-cas-ligne')).map((l) => ({
            profil: l.querySelector('.cr-medic-profil').value,
            texte:  l.querySelector('.cr-medic-regle').value,
          })).filter((c) => c.profil !== '' || c.texte !== '');
          base.note = secEl.querySelector('.cr-medic-note').value;
        } else {
          base.texte = secEl.querySelector('.cr-textarea-section').value;
        }
        return base;
      });
      return { titre, sections };
    });
    validerCle('inscription_documents_json', JSON.stringify(cartes), btnValider);
  }

  function initDocuments() {
    // Tout est géré par DÉLÉGATION sur `document` : les boutons peuvent être
    // ajoutés dynamiquement, on ne dépend d'aucune référence capturée ni de
    // l'ordre de chargement.
    document.addEventListener('click', (e) => {
      // + Ajouter un groupe d'étapes
      if (e.target.closest('#btn-ajouter-carte')) {
        const conteneur = document.getElementById('documents-cartes');
        if (conteneur) conteneur.appendChild(creerCarteDoc());
        return;
      }
      // + Ajouter une étape (dans un groupe)
      if (e.target.closest('[data-action="ajouter-section"]')) {
        const carte = e.target.closest('.cr-carte-document');
        if (carte) carte.querySelector('.cr-sections-carte').appendChild(creerSectionDoc());
        return;
      }
      // Supprimer une étape / un groupe
      if (e.target.closest('[data-action="supprimer-section"]')) {
        e.target.closest('.cr-section-doc')?.remove();
        return;
      }
      if (e.target.closest('[data-action="supprimer-carte"]')) {
        e.target.closest('.cr-carte-document')?.remove();
        return;
      }
      // + Ajouter un cas médical / supprimer un cas
      if (e.target.closest('[data-action="ajouter-medic-cas"]')) {
        const med = e.target.closest('.cr-section-medical');
        if (med) med.querySelector('.cr-medic-cas').appendChild(creerMedicCas());
        return;
      }
      if (e.target.closest('[data-action="supprimer-medic-cas"]')) {
        e.target.closest('.cr-medic-cas-ligne')?.remove();
        return;
      }
      // Valider les étapes
      if (e.target.closest('#btn-valider-documents')) {
        collecterEtEnregistrerDocuments(e.target.closest('#btn-valider-documents'));
        return;
      }
    });

    // Changement d'icône -> bascule mode simple/médical (délégué sur document).
    document.addEventListener('change', (e) => {
      const sel = e.target.closest('.cr-select-icone');
      if (sel) appliquerModeSection(sel.closest('.cr-section-doc'));
    });
  }

  // ============================================================
  // 5. LISTES SIMPLES DE PARAGRAPHES (réutilisable pour 3 zones :
  //    inscription en ligne / tarifs / paiement)
  // ============================================================
  function creerParagrapheLigne(texte = '') {
    const div = document.createElement('div');
    div.className = 'cr-paragraphe-ligne';
    div.innerHTML = `
      <textarea rows="2">${escHtml(texte)}</textarea>
      <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe-simple" type="button">&#10005;</button>
    `;
    return div;
  }

  function initListeParagraphes(idConteneur, idBtnAjouter, idBtnValider, cleJson) {
    const conteneur = document.getElementById(idConteneur);
    const btnAjouter = document.getElementById(idBtnAjouter);
    const btnValider = document.getElementById(idBtnValider);
    if (!conteneur) return;

    if (btnAjouter) {
      btnAjouter.addEventListener('click', () => {
        conteneur.appendChild(creerParagrapheLigne());
      });
    }

    if (btnValider) {
      btnValider.addEventListener('click', () => {
        const paragraphes = Array.from(conteneur.querySelectorAll('.cr-paragraphe-ligne textarea')).map((t) => t.value);
        validerCle(cleJson, JSON.stringify(paragraphes), btnValider);
      });
    }
  }

  function initSuppressionParagraphesSimples() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-action="supprimer-paragraphe-simple"]');
      if (btn) btn.closest('.cr-paragraphe-ligne').remove();
    });
  }

  // ============================================================
  // 6. TARIFS — lignes dynamiques (catégorie + libellé + montant)
  // ============================================================
  function creerLigneTarif() {
    const div = document.createElement('div');
    div.className = 'cr-formule-ligne';
    div.innerHTML = `
      <select class="cr-select-categorie">
        <option value="Jeune">Jeune</option>
        <option value="Adulte">Adulte</option>
        <option value="Autre">Autre</option>
      </select>
      <input type="text" class="cr-input-libelle" placeholder="Libellé">
      <input type="number" step="0.5" class="cr-input-montant" placeholder="Montant">
      <button class="ed-btn-del-carte" data-action="supprimer-ligne-tarif" type="button" title="Supprimer cette ligne">&#10005;</button>
    `;
    return div;
  }

  function initTarifsLignes() {
    const conteneur = document.getElementById('tarifs-lignes');
    const btnAjouter = document.getElementById('btn-ajouter-ligne-tarif');
    const btnValider = document.getElementById('btn-valider-tarifs-lignes');
    if (!conteneur) return;

    if (btnAjouter) {
      btnAjouter.addEventListener('click', () => conteneur.appendChild(creerLigneTarif()));
    }

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-action="supprimer-ligne-tarif"]');
      if (btn) btn.closest('.cr-formule-ligne').remove();
    });

    if (btnValider) {
      btnValider.addEventListener('click', () => {
        const lignes = Array.from(conteneur.querySelectorAll('.cr-formule-ligne')).map((ligneEl) => ({
          categorie: ligneEl.querySelector('.cr-select-categorie').value,
          libelle:   ligneEl.querySelector('.cr-input-libelle').value,
          montant:   ligneEl.querySelector('.cr-input-montant').value,
        }));
        validerCle('inscription_tarifs_lignes_json', JSON.stringify(lignes), btnValider);
      });
    }
  }

  // ============================================================
  // 7. RAFRAÎCHIR L'APERÇU MANUELLEMENT
  // ============================================================
  function initRefreshApercu() {
    const btn = document.getElementById('btn-refresh-apercu');
    if (btn) btn.addEventListener('click', rafraichirApercu);
  }

  // ============================================================
  // 8. SAUVEGARDE FINALE — modale mot de passe puis "appliquer"
  // ============================================================
  function initSauvegardeFinale() {
    const btnOuvrir = document.getElementById('btn-enregistrer-tout');
    if (!btnOuvrir || !document.getElementById('modale-mdp')) return;

    btnOuvrir.addEventListener('click', () => {
      if (Object.keys(brouillon).length === 0) {
        afficherToast('Aucune modification à enregistrer.', false);
        return;
      }

      demanderMotDePasse(async (mdp) => {
        const params = new URLSearchParams();
        params.set('action', 'appliquer');
        params.set('textes', JSON.stringify(brouillon));
        params.set('mdp_confirm', mdp);

        const data = await (await fetch(window.location.pathname, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: params.toString(),
        })).json();

        if (!data.ok) {
          if ((data.msg || '').includes('Mot de passe')) return false;
          afficherToast(data.msg || data.erreur || 'Une erreur est survenue.', false);
          return true;
        }

        afficherToast('Toutes les modifications ont été enregistrées ✓', true);
        for (const cle in brouillon) delete brouillon[cle];
        rafraichirApercu();
        return true;
      });
    });
  }

  // ============================================================
  // INITIALISATION
  // ============================================================
  document.addEventListener('DOMContentLoaded', () => {
    initOnglets();
    initValiderTexte();
    initDocuments();
    initListeParagraphes('tarifs-paragraphes', 'btn-ajouter-tarifs-paragraphe', 'btn-valider-tarifs-paragraphes', 'inscription_tarifs_paragraphes_json');
    initListeParagraphes('paiement-paragraphes', 'btn-ajouter-paiement-paragraphe', 'btn-valider-paiement-paragraphes', 'inscription_paiement_paragraphes_json');
    initSuppressionParagraphesSimples();
    initTarifsLignes();
    initRefreshApercu();
    initSauvegardeFinale();
  });
})();