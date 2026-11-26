/* ============================================================
   admin/JS/articles.js — Logique JS de admin/articles.php
   (Gestion des ARTICLES — tables `articles` + `article_blocs`)
   ============================================================ */

const AJAX = window.SITE_URL + '/admin/articles.php';
let modeAjout = false;
let compteurBlocs = 0;

const blocsListe = document.getElementById('blocs-liste');
const blocsChoix = document.getElementById('blocs-choix');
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

const libellesType = {
  sous_titre: 'Sous-titre',
  paragraphe: 'Texte',
  image:      'Image',
  lien:       'Lien',
};

function creerCarteBloc(type) {
  const idBloc = ++compteurBlocs;
  const carte = document.createElement('div');
  carte.className = 'bloc-carte';
  carte.dataset.blocId = idBloc;
  carte.dataset.type = type;

  let corpsHtml = '';
  if (type === 'sous_titre') {
    corpsHtml = `<input type="text" class="bloc-sous-titre" placeholder="Texte du sous-titre...">`;
  } else if (type === 'paragraphe') {
    corpsHtml = `<textarea class="bloc-texte" rows="4" placeholder="Texte du paragraphe..."></textarea>`;
  } else if (type === 'lien') {
    corpsHtml = `
      <input type="url" class="bloc-lien-url" placeholder="https://exemple.fr">
      <input type="text" class="bloc-lien-libelle" placeholder='Texte du bouton (défaut : "En savoir plus")'>
    `;
  } else if (type === 'image') {
    corpsHtml = `
      <div class="image-upload-zone bloc-image-zone" tabindex="0" role="button" aria-label="Choisir une image">
        <img class="image-upload-img bloc-image-preview" src="" alt="" hidden>
        <div class="image-upload-placeholder bloc-image-placeholder">
          <span>+</span>
          <p>Cliquez ou déposez une image ici</p>
          <small>JPG, PNG, WEBP — 4 Mo max</small>
        </div>
        <input type="file" class="bloc-image-input" accept=".jpg,.jpeg,.png,.webp,.avif" hidden>
      </div>
      <input type="hidden" class="bloc-image-chemin" value="">
      <div class="image-upload-statut bloc-image-statut" hidden></div>
      <input type="text" class="bloc-image-legende" placeholder="Texte alternatif de l'image (optionnel)">
    `;
  }

  carte.innerHTML = `
    <div class="bloc-carte-entete">
      <span class="bloc-carte-type">${libellesType[type]}</span>
      <button class="bloc-retirer" type="button" title="Retirer ce bloc">✕</button>
    </div>
    <div class="bloc-carte-corps">${corpsHtml}</div>
  `;

  carte.querySelector('.bloc-retirer').addEventListener('click', () => carte.remove());

  if (type === 'image') {
    initUploadImageBloc(carte);
  }

  return carte;
}

function ajouterBloc(type, donnees = null) {
  const carte = creerCarteBloc(type);
  blocsListe.appendChild(carte);
  if (!donnees) return;

  if (type === 'sous_titre') {
    carte.querySelector('.bloc-sous-titre').value = donnees.contenu || '';
  } else if (type === 'paragraphe') {
    carte.querySelector('.bloc-texte').value = donnees.contenu || '';
  } else if (type === 'lien') {
    carte.querySelector('.bloc-lien-url').value = donnees.contenu || '';
    carte.querySelector('.bloc-lien-libelle').value = donnees.legende || '';
  } else if (type === 'image') {
    afficherImageBloc(carte, donnees.contenu || '');
    carte.querySelector('.bloc-image-legende').value = donnees.legende || '';
  }
}

// ---- Upload d'image, scopé à SA carte (plusieurs zones possibles) ----
function afficherImageBloc(carte, chemin) {
  const cheminInput = carte.querySelector('.bloc-image-chemin');
  const preview      = carte.querySelector('.bloc-image-preview');
  const placeholder  = carte.querySelector('.bloc-image-placeholder');

  cheminInput.value = chemin;
  if (chemin) {
    preview.src = window.SITE_URL + '/' + chemin;
    preview.hidden = false;
    placeholder.hidden = true;
  } else {
    preview.hidden = true;
    placeholder.hidden = false;
  }
}

function initUploadImageBloc(carte) {
  const zone       = carte.querySelector('.bloc-image-zone');
  const fileInput  = carte.querySelector('.bloc-image-input');
  const statutEl   = carte.querySelector('.bloc-image-statut');

  zone.addEventListener('click', () => fileInput.click());
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('image-upload-zone--survol'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('image-upload-zone--survol'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('image-upload-zone--survol');
    if (e.dataTransfer.files.length) uploaderImageBloc(carte, e.dataTransfer.files[0]);
  });
  fileInput.addEventListener('change', () => {
    if (fileInput.files.length) uploaderImageBloc(carte, fileInput.files[0]);
  });

  async function uploaderImageBloc(carte, fichier) {
    statutEl.hidden = false;
    statutEl.className = 'image-upload-statut bloc-image-statut';
    statutEl.textContent = '⏳ Envoi en cours...';

    const fd = new FormData();
    fd.append('action', 'upload_image');
    fd.append('image', fichier);

    try {
      const r = await fetch(AJAX, { method: 'POST', body: fd });
      const d = await r.json();
      if (d.ok) {
        afficherImageBloc(carte, d.chemin);
        statutEl.className = 'image-upload-statut bloc-image-statut image-upload-statut--ok';
        statutEl.textContent = '✓ Image envoyée';
      } else {
        statutEl.className = 'image-upload-statut bloc-image-statut image-upload-statut--err';
        statutEl.textContent = '✗ ' + (d.msg || 'Erreur');
      }
    } catch {
      statutEl.className = 'image-upload-statut bloc-image-statut image-upload-statut--err';
      statutEl.textContent = '✗ Erreur réseau';
    }
  }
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
    if (type === 'sous_titre') {
      return { type, contenu: carte.querySelector('.bloc-sous-titre').value.trim(), legende: '' };
    }
    if (type === 'paragraphe') {
      return { type, contenu: carte.querySelector('.bloc-texte').value.trim(), legende: '' };
    }
    if (type === 'lien') {
      return {
        type,
        contenu: carte.querySelector('.bloc-lien-url').value.trim(),
        legende: carte.querySelector('.bloc-lien-libelle').value.trim(),
      };
    }
    // image
    return {
      type,
      contenu: carte.querySelector('.bloc-image-chemin').value.trim(),
      legende: carte.querySelector('.bloc-image-legende').value.trim(),
    };
  }).filter(b => b.contenu !== '');
}

// ----------------------------------------------------------------
// Modale mot de passe commun : voir admin/JS/admin_commun.js
// ----------------------------------------------------------------

// Ajouter
document.getElementById('btn-ajouter-article').addEventListener('click', () => {
  modeAjout = true;
  document.querySelectorAll('.article-carte-admin').forEach(i => i.classList.remove('article-carte-admin--actif'));

  document.getElementById('form-id').value = '';
  document.getElementById('form-categorie').value = document.getElementById('form-categorie').options[0]?.value || '';
  document.getElementById('form-titre').value = '';
  document.getElementById('form-sous-titre').value = '';
  document.getElementById('form-date').value = new Date().toISOString().slice(0, 10);
  viderBlocsListe();
  ajouterBloc('paragraphe');
  blocsChoix.hidden = true;
  document.getElementById('form-erreur').hidden = true;

  document.getElementById('form-titre-h2').textContent = 'Ajouter un article';
  document.getElementById('form-vide').hidden = true;
  document.getElementById('articles-form').hidden = false;
  document.getElementById('form-titre').focus();
});

// Modifier / sélectionner un article
function ouvrirEditionArticle(item) {
  modeAjout = false;
  document.querySelectorAll('.article-carte-admin').forEach(i => i.classList.remove('article-carte-admin--actif'));
  item.classList.add('article-carte-admin--actif');

  document.getElementById('form-id').value = item.dataset.id;
  document.getElementById('form-categorie').value = item.dataset.categorie;
  document.getElementById('form-titre').value = item.dataset.titre;
  document.getElementById('form-sous-titre').value = item.dataset.sousTitre;
  document.getElementById('form-date').value = item.dataset.date;

  let blocs = [];
  try { blocs = JSON.parse(item.dataset.blocs || '[]'); } catch { /* ignore */ }
  chargerBlocs(blocs);
  blocsChoix.hidden = true;

  document.getElementById('form-erreur').hidden = true;
  document.getElementById('form-titre-h2').textContent = "Modifier l'article";
  document.getElementById('form-vide').hidden = true;
  document.getElementById('articles-form').hidden = false;
}

document.getElementById('articles-liste').addEventListener('click', e => {
  const item = e.target.closest('.article-carte-admin');
  if (!item) return;
  if (e.target.closest('.an-btn-modifier, .an-btn-supprimer')) return;
  ouvrirEditionArticle(item);
});

document.getElementById('articles-liste').addEventListener('click', e => {
  const btn = e.target.closest('.an-btn-modifier');
  if (!btn) return;
  e.stopPropagation();
  ouvrirEditionArticle(btn.closest('.article-carte-admin'));
});

// Supprimer
document.getElementById('articles-liste').addEventListener('click', e => {
  const btn = e.target.closest('.an-btn-supprimer');
  if (!btn) return;
  e.stopPropagation();
  const item = btn.closest('.article-carte-admin');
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
      if (!document.querySelector('.article-carte-admin')) {
        document.getElementById('articles-form').hidden = true;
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
  const categorie  = document.getElementById('form-categorie').value;
  const titre      = document.getElementById('form-titre').value.trim();
  const sousTitre  = document.getElementById('form-sous-titre').value.trim();
  const date       = document.getElementById('form-date').value;
  const id         = document.getElementById('form-id').value;
  const errEl      = document.getElementById('form-erreur');
  const blocs      = recupererBlocs();

  if (!titre) { errEl.textContent = 'Le titre est obligatoire.'; errEl.hidden = false; return; }
  if (blocs.length === 0) { errEl.textContent = 'Ajoutez au moins un bloc de contenu.'; errEl.hidden = false; return; }
  errEl.hidden = true;

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', modeAjout ? 'ajouter' : 'modifier');
    fd.append('categorie', categorie);
    fd.append('titre', titre);
    fd.append('sous_titre', sousTitre);
    fd.append('date_publication', date);
    fd.append('blocs_json', JSON.stringify(blocs));
    fd.append('mdp_confirm', mdp);
    if (!modeAjout) fd.append('id', id);

    const d = await (await fetch(AJAX, { method: 'POST', body: fd })).json();
    if (d.ok) {
      toast(`✓ ${modeAjout ? 'Ajouté' : 'Modifié'}`, 'ok');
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
  document.getElementById('articles-form').hidden = true;
  document.getElementById('form-vide').hidden = false;
  document.querySelectorAll('.article-carte-admin').forEach(i => i.classList.remove('article-carte-admin--actif'));
}

// toast() et demanderMotDePasse() : voir admin/JS/admin_commun.js