// admin/JS/textes_reglement.js
// Logique JS de admin/Page/textes_reglement.php : édition des 7 sections
// du règlement intérieur (icône, titre, paragraphes), brouillon en session
// pour l'aperçu live, puis enregistrement groupé protégé par le mot de
// passe commun (demanderMotDePasse() de admin_commun.js).

(function () {
  'use strict';

  const brouillon = {};
  const sectionsInit = window.SECTIONS_INIT || [];

  // ============================================================
  // OUTILS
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
    const iframe = document.getElementById('apercu-reglement');
    if (!iframe) return;
    const base = iframe.src.split('&t=')[0];
    iframe.src = base + '&t=' + Date.now();
  }

  function envoyerBrouillon(callback) {
    const params = new URLSearchParams();
    params.set('action', 'brouillon');
    params.set('textes', JSON.stringify(brouillon));
    fetch(window.location.pathname, {
      method : 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body   : params.toString(),
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.ok) {
          rafraichirApercu();
          if (callback) callback();
        } else {
          afficherToast('Erreur : ' + (data.erreur || ''), false);
        }
      })
      .catch(() => afficherToast('Erreur réseau', false));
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
  // 2. CHAMPS SIMPLES (titre page + intro texte)
  //    Un listener direct par bouton, comme boutique/inscription
  // ============================================================
  document.querySelectorAll('[data-action="valider-texte"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const cle    = btn.dataset.cle;
      const source = document.getElementById(btn.dataset.source);
      if (!cle || !source) return;
      brouillon[cle] = source.value;
      envoyerBrouillon(() => afficherToast('Champ validé ✓', true));
    });
  });

  // ============================================================
  // 3. SECTIONS
  // ============================================================
  const selectSection    = document.getElementById('select-section');
  const inputIcone       = document.getElementById('section-icone');
  const inputTitre       = document.getElementById('section-titre');
  const listeParagraphes = document.getElementById('liste-paragraphes');
  const btnAjouter       = document.getElementById('btn-ajouter-paragraphe');

  if (!selectSection) return; // sécurité si l'onglet sections est absent

  // --- Paragraphes ---
  function afficherParagraphes(paragraphes) {
    listeParagraphes.innerHTML = '';
    paragraphes.forEach((texte) => listeParagraphes.appendChild(creerLigne(texte)));
    numerotation();
  }

  function creerLigne(texte) {
    const div = document.createElement('div');
    div.className = 'reg-para-ligne';

    const num = document.createElement('span');
    num.className = 'reg-para-num';

    const ta = document.createElement('textarea');
    ta.className = 'reg-para-textarea';
    ta.value = texte;
    ta.rows  = 3;

    const btnSuppr = document.createElement('button');
    btnSuppr.className   = 'reg-para-suppr';
    btnSuppr.type        = 'button';
    btnSuppr.title       = 'Supprimer ce paragraphe';
    btnSuppr.textContent = '✕';
    btnSuppr.addEventListener('click', () => { div.remove(); numerotation(); });

    div.appendChild(num);
    div.appendChild(ta);
    div.appendChild(btnSuppr);
    return div;
  }

  function numerotation() {
    listeParagraphes.querySelectorAll('.reg-para-num').forEach((el, i) => {
      el.textContent = (i + 1) + '.';
    });
  }

  // --- Charger une section ---
  function chargerSection(n) {
    const s = sectionsInit.find((x) => x.n === n);
    if (!s) return;
    inputIcone.value = brouillon[`reglement_section_${n}_icone`] ?? s.icone;
    inputTitre.value = brouillon[`reglement_section_${n}_titre`] ?? s.titre;

    let paragraphes = [];
    try { paragraphes = JSON.parse(brouillon[`reglement_section_${n}_paragraphes`] ?? '[]'); } catch (_) {}
    if (!paragraphes.length) paragraphes = s.paragraphes || [];
    afficherParagraphes(paragraphes);
  }

  function sauvegarderParagraphesEnCours() {
    const nPrec = parseInt(selectSection.dataset.precedent || '1', 10);
    const paragraphes = Array.from(listeParagraphes.querySelectorAll('.reg-para-textarea'))
      .map((ta) => ta.value.trim());
    brouillon[`reglement_section_${nPrec}_paragraphes`] = JSON.stringify(paragraphes);
  }

  // --- Bouton ajouter paragraphe ---
  btnAjouter.addEventListener('click', () => {
    listeParagraphes.appendChild(creerLigne(''));
    numerotation();
    const tas = listeParagraphes.querySelectorAll('.reg-para-textarea');
    tas[tas.length - 1]?.focus();
  });

  // --- Bouton valider icône ---
  document.querySelector('[data-action="valider-icone"]').addEventListener('click', () => {
    const n = parseInt(selectSection.value, 10);
    brouillon[`reglement_section_${n}_icone`] = inputIcone.value;
    const opt = selectSection.querySelector(`option[value="${n}"]`);
    if (opt) opt.textContent = inputIcone.value + ' ' + inputTitre.value;
    envoyerBrouillon(() => afficherToast('Icône validée ✓', true));
  });

  // --- Bouton valider titre ---
  document.querySelector('[data-action="valider-titre"]').addEventListener('click', () => {
    const n = parseInt(selectSection.value, 10);
    brouillon[`reglement_section_${n}_titre`] = inputTitre.value;
    const opt = selectSection.querySelector(`option[value="${n}"]`);
    if (opt) opt.textContent = inputIcone.value + ' ' + inputTitre.value;
    envoyerBrouillon(() => afficherToast('Titre validé ✓', true));
  });

  // --- Bouton valider paragraphes ---
  document.querySelector('[data-action="valider-paragraphes"]').addEventListener('click', () => {
    const n = parseInt(selectSection.value, 10);
    const paragraphes = Array.from(listeParagraphes.querySelectorAll('.reg-para-textarea'))
      .map((ta) => ta.value.trim())
      .filter(Boolean);
    brouillon[`reglement_section_${n}_paragraphes`] = JSON.stringify(paragraphes);
    envoyerBrouillon(() => afficherToast('Paragraphes validés ✓', true));
  });

  // --- Changement de section ---
  selectSection.addEventListener('change', () => {
    sauvegarderParagraphesEnCours();
    const n = parseInt(selectSection.value, 10);
    selectSection.dataset.precedent = n;
    chargerSection(n);
  });

  // Initialisation
  selectSection.dataset.precedent = selectSection.value;
  chargerSection(parseInt(selectSection.value, 10));

  // ============================================================
  // 4. REFRESH APERÇU
  // ============================================================
  document.getElementById('btn-refresh-apercu')?.addEventListener('click', rafraichirApercu);

  // ============================================================
  // 5. SAUVEGARDE FINALE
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
        params.set('action',      'appliquer');
        params.set('textes',      JSON.stringify(brouillon));
        params.set('mdp_confirm', mdp);

        const data = await (await fetch(window.location.pathname, {
          method : 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body   : params.toString(),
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

})();