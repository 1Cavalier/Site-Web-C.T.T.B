/* ============================================================
   admin/JS/evenements.js — Logique JS de admin/evenements.php
   (Gestion des ACTUALITÉS — tables `annonces` + `annonce_blocs`)
   ============================================================ */

const AJAX = window.SITE_URL + '/admin/evenements.php';
let modeAjout = false;
let compteurBlocs = 0; // identifiant unique croissant pour chaque bloc créé

// ----------------------------------------------------------------
// Blocs de contenu : texte / tableau / lien, ordre libre
// ----------------------------------------------------------------
const blocsListe  = document.getElementById('blocs-liste');
const blocsChoix  = document.getElementById('blocs-choix');
const btnNouvellePartie = document.getElementById('btn-nouvelle-partie');

btnNouvellePartie.addEventListener('click', () => {
  blocsChoix.hidden = !blocsChoix.hidden;
});

blocsChoix.addEventListener('click', (e) => {
  const btn = e.target.closest('.btn-choix-bloc');
  if (!btn) return;
  ajouterBloc(btn.dataset.type);
  blocsChoix.hidden = true;
});

function creerCarteBloc(type) {
  const idBloc = ++compteurBlocs;
  const carte = document.createElement('div');
  carte.className = 'bloc-carte';
  carte.dataset.blocId = idBloc;
  carte.dataset.type = type;

  const libellesType = { texte: 'Texte', tableau: 'Tableau', lien: 'Lien' };
  let corpsHtml = '';

  if (type === 'texte') {
    corpsHtml = `<textarea class="bloc-texte" rows="3" placeholder="Texte du paragraphe..."></textarea>`;
  } else if (type === 'lien') {
    corpsHtml = `
      <input type="url" class="bloc-lien-url" placeholder="https://exemple.fr">
      <input type="text" class="bloc-lien-libelle" placeholder='Texte du bouton (défaut : "En savoir plus")'>
    `;
  } else if (type === 'tableau') {
    corpsHtml = `
      <div class="tableau-controles">
        <label class="tableau-controles-label">Colonnes <input type="number" class="tableau-cols" min="0" max="8" value="0"></label>
        <label class="tableau-controles-label">Lignes <input type="number" class="tableau-lignes" min="0" max="20" value="0"></label>
      </div>
      <div class="tableau-apercu"></div>
    `;
  }

  carte.innerHTML = `
    <div class="bloc-carte-entete">
      <span class="bloc-carte-type">${libellesType[type]}</span>
      <button class="btn-retirer-ligne bloc-retirer" type="button" title="Retirer ce bloc">✕</button>
    </div>
    <div class="bloc-carte-corps">${corpsHtml}</div>
  `;

  carte.querySelector('.bloc-retirer').addEventListener('click', () => carte.remove());

  if (type === 'tableau') {
    initTableauBloc(carte);
  }

  return carte;
}

function ajouterBloc(type, donnees = null) {
  const carte = creerCarteBloc(type);
  blocsListe.appendChild(carte);

  if (!donnees) return;

  if (type === 'texte') {
    carte.querySelector('.bloc-texte').value = donnees.contenu || '';
  } else if (type === 'lien') {
    carte.querySelector('.bloc-lien-url').value = donnees.contenu || '';
    carte.querySelector('.bloc-lien-libelle').value = donnees.legende || '';
  } else if (type === 'tableau') {
    chargerTableauBloc(carte, donnees.contenu);
  }
}

// ---- Constructeur de tableau, scopé à SA carte (plusieurs tableaux possibles) ----
function initTableauBloc(carte) {
  carte._tableauDonnees = [];
  const colsInput   = carte.querySelector('.tableau-cols');
  const lignesInput = carte.querySelector('.tableau-lignes');
  const apercuDiv    = carte.querySelector('.tableau-apercu');

  function redessiner() {
    const nbCols   = Math.max(0, parseInt(colsInput.value, 10) || 0);
    const nbLignes = Math.max(0, parseInt(lignesInput.value, 10) || 0);

    const nouveau = [];
    for (let l = 0; l < nbLignes; l++) {
      const ligneExistante = carte._tableauDonnees[l] || [];
      const ligne = [];
      for (let c = 0; c < nbCols; c++) ligne.push(ligneExistante[c] ?? '');
      nouveau.push(ligne);
    }
    carte._tableauDonnees = nouveau;

    apercuDiv.innerHTML = '';
    if (nbCols === 0 || nbLignes === 0) return;

    const table = document.createElement('table');
    table.className = 'tableau-edition';
    for (let l = 0; l < nbLignes; l++) {
      const tr = document.createElement('tr');
      for (let c = 0; c < nbCols; c++) {
        const td = document.createElement('td');
        const input = document.createElement('input');
        input.type = 'text';
        input.value = carte._tableauDonnees[l][c];
        input.addEventListener('input', () => { carte._tableauDonnees[l][c] = input.value; });
        td.appendChild(input);
        tr.appendChild(td);
      }
      table.appendChild(tr);
    }
    apercuDiv.appendChild(table);
  }

  colsInput.addEventListener('input', redessiner);
  lignesInput.addEventListener('input', redessiner);
  carte._redessinerTableau = redessiner;
}

function chargerTableauBloc(carte, json) {
  try {
    const parsed = JSON.parse(json || '[]');
    if (Array.isArray(parsed)) carte._tableauDonnees = parsed;
  } catch { /* JSON invalide, on ignore */ }
  carte.querySelector('.tableau-lignes').value = carte._tableauDonnees.length;
  carte.querySelector('.tableau-cols').value = carte._tableauDonnees[0]?.length || 0;
  carte._redessinerTableau();
}

function viderBlocsListe() {
  blocsListe.innerHTML = '';
  compteurBlocs = 0;
}

function chargerBlocs(blocs) {
  viderBlocsListe();
  (blocs || []).forEach(b => ajouterBloc(b.type, b));
}

/** Lit l'état actuel de tous les blocs affichés, dans leur ordre visuel. */
function recupererBlocs() {
  return Array.from(blocsListe.children).map(carte => {
    const type = carte.dataset.type;
    if (type === 'texte') {
      return { type: 'texte', contenu: carte.querySelector('.bloc-texte').value.trim(), legende: '' };
    }
    if (type === 'lien') {
      return {
        type: 'lien',
        contenu: carte.querySelector('.bloc-lien-url').value.trim(),
        legende: carte.querySelector('.bloc-lien-libelle').value.trim(),
      };
    }
    // tableau
    const donnees = carte._tableauDonnees || [];
    const aDuContenu = donnees.some(l => l.some(c => (c || '').trim() !== ''));
    return { type: 'tableau', contenu: aDuContenu ? JSON.stringify(donnees) : '', legende: '' };
  }).filter(b => (b.type === 'tableau' ? b.contenu !== '' : b.contenu !== ''));
}

// ----------------------------------------------------------------
// Upload image (optionnelle)
// ----------------------------------------------------------------
const zone        = document.getElementById('image-upload-zone');
const fileInput   = document.getElementById('image-file-input');
const previewImg  = document.getElementById('image-upload-img');
const placeholder = document.getElementById('image-upload-placeholder');
const statutEl    = document.getElementById('image-upload-statut');
const btnRetirerImage = document.getElementById('btn-retirer-image');

zone.addEventListener('click', () => fileInput.click());
zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('image-upload-zone--survol'); });
zone.addEventListener('dragleave', () => zone.classList.remove('image-upload-zone--survol'));
zone.addEventListener('drop', e => {
  e.preventDefault();
  zone.classList.remove('image-upload-zone--survol');
  if (e.dataTransfer.files.length) uploaderImage(e.dataTransfer.files[0]);
});
fileInput.addEventListener('change', () => {
  if (fileInput.files.length) uploaderImage(fileInput.files[0]);
});

async function uploaderImage(fichier) {
  statutEl.hidden = false;
  statutEl.className = 'image-upload-statut';
  statutEl.textContent = '⏳ Envoi en cours...';

  const fd = new FormData();
  fd.append('action', 'upload_image');
  fd.append('image', fichier);

  try {
    const r = await fetch(AJAX, { method: 'POST', body: fd });
    const d = await r.json();
    if (d.ok) {
      afficherImage(d.chemin);
      statutEl.className = 'image-upload-statut image-upload-statut--ok';
      statutEl.textContent = '✓ Image envoyée';
    } else {
      statutEl.className = 'image-upload-statut image-upload-statut--err';
      statutEl.textContent = '✗ ' + (d.msg || 'Erreur');
    }
  } catch {
    statutEl.className = 'image-upload-statut image-upload-statut--err';
    statutEl.textContent = '✗ Erreur réseau';
  }
}

function afficherImage(chemin) {
  document.getElementById('form-image').value = chemin;
  if (chemin) {
    previewImg.src = window.SITE_URL + '/' + chemin;
    previewImg.hidden = false;
    placeholder.hidden = true;
    btnRetirerImage.hidden = false;
  } else {
    previewImg.hidden = true;
    placeholder.hidden = false;
    btnRetirerImage.hidden = true;
  }
}

btnRetirerImage.addEventListener('click', () => {
  afficherImage('');
  statutEl.hidden = true;
});

// ----------------------------------------------------------------
// Modale mot de passe commun : voir admin/JS/admin_commun.js
// ----------------------------------------------------------------

// Ajouter
document.getElementById('btn-ajouter-annonce').addEventListener('click', () => {
  modeAjout = true;
  document.querySelectorAll('.annonce-item').forEach(i => i.classList.remove('annonce-item--actif'));

  document.getElementById('form-id').value = '';
  document.getElementById('form-categorie').value = document.getElementById('form-categorie').options[0]?.value || '';
  document.getElementById('form-titre').value = '';
  document.getElementById('form-date').value = new Date().toISOString().slice(0, 10);
  afficherImage('');
  statutEl.hidden = true;
  viderBlocsListe();
  ajouterBloc('texte'); // un premier bloc texte vide, pratique par défaut
  blocsChoix.hidden = true;
  document.getElementById('form-erreur').hidden = true;

  document.getElementById('form-titre-h2').textContent = 'Ajouter une actualité';
  document.getElementById('form-vide').hidden = true;
  document.getElementById('annonces-form').hidden = false;
  document.getElementById('form-titre').focus();
});

// Modifier / sélectionner une actualité
function ouvrirEditionAnnonce(item) {
  modeAjout = false;
  document.querySelectorAll('.annonce-item').forEach(i => i.classList.remove('annonce-item--actif'));
  item.classList.add('annonce-item--actif');

  document.getElementById('form-id').value = item.dataset.id;
  document.getElementById('form-categorie').value = item.dataset.categorie;
  document.getElementById('form-titre').value = item.dataset.titre;
  document.getElementById('form-date').value = item.dataset.date;
  afficherImage(item.dataset.image);
  statutEl.hidden = true;

  let blocs = [];
  try { blocs = JSON.parse(item.dataset.blocs || '[]'); } catch { /* ignore */ }
  chargerBlocs(blocs);
  blocsChoix.hidden = true;

  document.getElementById('form-erreur').hidden = true;

  document.getElementById('form-titre-h2').textContent = "Modifier l'actualité";
  document.getElementById('form-vide').hidden = true;
  document.getElementById('annonces-form').hidden = false;
}

document.getElementById('annonces-liste').addEventListener('click', e => {
  const item = e.target.closest('.annonce-item');
  if (!item) return;
  if (e.target.closest('.an-btn-modifier, .an-btn-supprimer')) return;
  ouvrirEditionAnnonce(item);
});

document.getElementById('annonces-liste').addEventListener('click', e => {
  const btn = e.target.closest('.an-btn-modifier');
  if (!btn) return;
  e.stopPropagation();
  ouvrirEditionAnnonce(btn.closest('.annonce-item'));
});

// Supprimer
document.getElementById('annonces-liste').addEventListener('click', e => {
  const btn = e.target.closest('.an-btn-supprimer');
  if (!btn) return;
  e.stopPropagation();
  const item = btn.closest('.annonce-item');
  if (!confirm(`Supprimer "${item.dataset.titre}" ?`)) return;

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', 'supprimer');
    fd.append('id', item.dataset.id);
    fd.append('mdp_confirm', mdp);
    const d = await (await fetch(AJAX, { method: 'POST', body: fd })).json();
    if (d.ok) {
      item.remove();
      toast('✓ Supprimé', 'ok');
      if (!document.querySelector('.annonce-item')) {
        document.getElementById('annonces-form').hidden = true;
        document.getElementById('form-vide').hidden = false;
      }
      return true;
    }
    if ((d.msg || '').includes('Mot de passe')) return false;
    toast('✗ ' + (d.msg || 'Erreur'), 'err');
    return true;
  });
});

// Sauvegarder (ajout ou modification)
document.getElementById('an-sauver').addEventListener('click', () => {
  const categorie = document.getElementById('form-categorie').value;
  const titre     = document.getElementById('form-titre').value.trim();
  const date      = document.getElementById('form-date').value;
  const image     = document.getElementById('form-image').value.trim();
  const id        = document.getElementById('form-id').value;
  const errEl     = document.getElementById('form-erreur');
  const blocs     = recupererBlocs();

  if (!titre) { errEl.textContent = 'Le titre est obligatoire.'; errEl.hidden = false; return; }
  if (blocs.length === 0) { errEl.textContent = 'Ajoutez au moins un bloc de contenu (texte, tableau ou lien).'; errEl.hidden = false; return; }
  errEl.hidden = true;

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', modeAjout ? 'ajouter' : 'modifier');
    fd.append('categorie', categorie);
    fd.append('titre', titre);
    fd.append('date_publication', date);
    fd.append('image', image);
    fd.append('blocs_json', JSON.stringify(blocs));
    fd.append('mdp_confirm', mdp);
    if (!modeAjout) fd.append('id', id);

    const d = await (await fetch(AJAX, { method: 'POST', body: fd })).json();
    if (d.ok) {
      toast(`✓ ${modeAjout ? 'Ajoutée' : 'Modifiée'}`, 'ok');
      setTimeout(() => location.reload(), 700);
      return true;
    }
    if ((d.msg || '').includes('Mot de passe')) return false;
    errEl.textContent = d.msg || 'Erreur.';
    errEl.hidden = false;
    return true;
  });
});

document.getElementById('an-annuler').addEventListener('click', fermerForm);
function fermerForm() {
  document.getElementById('annonces-form').hidden = true;
  document.getElementById('form-vide').hidden = false;
  document.querySelectorAll('.annonce-item').forEach(i => i.classList.remove('annonce-item--actif'));
}

// toast() et demanderMotDePasse() : voir admin/JS/admin_commun.js