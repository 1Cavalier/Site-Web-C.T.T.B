/* ============================================================
   admin/JS/admin_Galerie.js — Logique JS de admin/galerie.php
   (gestion des photos : ajout, modification, suppression).
   Ne pas confondre avec admin/JS/textes_galerie.js (titre + intro
   de la page publique, page séparée).
   ============================================================ */

const AJAX = window.SITE_URL + '/admin/galerie.php';
let modeAjout = false;

// Sidebar : voir admin/JS/admin_layout.js (commun à toutes les pages admin)

/** Une saison valide est soit "AAAA-AAAA", soit la valeur spéciale "sans date précise". */
function saisonValide(s) {
  return /^\d{4}-\d{4}$/.test(s) || s === window.SAISON_SOUVENIR_CLE;
}

// ----------------------------------------------------------------
// Saison : select "existante" + bloc "nouvelle saison"
// ----------------------------------------------------------------
const saisonSelect   = document.getElementById('form-saison-select');
const saisonNouvelle = document.getElementById('form-saison-nouvelle');
const anneeDebutInp  = document.getElementById('form-annee-debut');
const anneeFinInp    = document.getElementById('form-annee-fin');

function majAffichageSaison() {
  saisonNouvelle.hidden = saisonSelect.value !== '';
}
saisonSelect.addEventListener('change', majAffichageSaison);

// Auto-complète l'année de fin (saison = année scolaire consécutive)
anneeDebutInp.addEventListener('input', () => {
  if (anneeDebutInp.value && !anneeFinInp.value) {
    anneeFinInp.value = parseInt(anneeDebutInp.value, 10) + 1;
  }
});

/** Renvoie la saison actuellement sélectionnée/saisie, ou '' si incomplète. */
function saisonActuelle() {
  if (saisonSelect.value !== '') return saisonSelect.value;
  const debut = anneeDebutInp.value.trim();
  const fin   = anneeFinInp.value.trim();
  if (!debut || !fin) return '';
  return `${debut}-${fin}`;
}

// ----------------------------------------------------------------
// Photo — bloc "Image actuelle" (lecture seule) + bloc "Remplacer"
// (zone de dépôt). Uploader une nouvelle image ne supprime le fichier
// physique de l'ancienne QUE lors de la validation finale (action
// "modifier" côté serveur) — jamais avant confirmation du mot de passe.
// ----------------------------------------------------------------
const blocActuelle    = document.getElementById('photo-bloc-actuelle');
const imgActuelle     = document.getElementById('photo-actuelle-img');
const labelRemplacer  = document.getElementById('photo-bloc-remplacer-label');

const zone        = document.getElementById('photo-upload-zone');
const fileInput   = document.getElementById('photo-file-input');
const previewImg  = document.getElementById('photo-upload-img');
const placeholder = document.getElementById('photo-upload-placeholder');
const statutEl    = document.getElementById('photo-upload-statut');

// Si un élément essentiel manque, admin/galerie.php et admin_Galerie.js ne
// sont pas de la même version (fichier oublié lors du remplacement, ou
// cache navigateur). Sans ce garde-fou, le clic sur une photo plante en
// silence dès la première ligne qui touche l'élément manquant, et plus
// rien ne se passe à l'écran sans aucun indice — d'où ce message explicite.
const elementsRequisPhoto = {
  'photo-bloc-actuelle': blocActuelle, 'photo-actuelle-img': imgActuelle,
  'photo-bloc-remplacer-label': labelRemplacer, 'photo-edit-grille': document.getElementById('photo-edit-grille'),
  'photo-upload-zone': zone, 'photo-file-input': fileInput, 'photo-upload-img': previewImg,
  'photo-upload-placeholder': placeholder, 'photo-upload-statut': statutEl,
};
const manquantsPhoto = Object.keys(elementsRequisPhoto).filter(k => !elementsRequisPhoto[k]);
if (manquantsPhoto.length) {
  console.error('admin_Galerie.js : éléments introuvables dans la page (' + manquantsPhoto.join(', ') + '). admin/galerie.php et admin_Galerie.js/css ne sont probablement pas de la même version — vérifie que les 3 fichiers ont bien été remplacés ensemble, puis vide le cache (Ctrl+F5).');
}

zone.addEventListener('click', () => fileInput.click());

zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('photo-upload-zone--survol'); });
zone.addEventListener('dragleave', () => zone.classList.remove('photo-upload-zone--survol'));
zone.addEventListener('drop', e => {
  e.preventDefault();
  zone.classList.remove('photo-upload-zone--survol');
  if (e.dataTransfer.files.length) uploaderPhoto(e.dataTransfer.files[0]);
});

fileInput.addEventListener('change', () => {
  if (fileInput.files.length) uploaderPhoto(fileInput.files[0]);
});

async function uploaderPhoto(fichier) {
  const saison = saisonActuelle();
  const errEl  = document.getElementById('form-erreur');

  if (!saisonValide(saison)) {
    errEl.textContent = "Choisissez d'abord une saison complète (existante, nouvelle, ou \"Souvenirs passés\") avant d'envoyer la photo.";
    errEl.hidden = false;
    return;
  }
  errEl.hidden = true;

  statutEl.hidden = false;
  statutEl.className = 'photo-upload-statut';
  statutEl.textContent = '⏳ Envoi en cours...';

  const fd = new FormData();
  fd.append('action', 'upload_photo');
  fd.append('saison', saison);
  fd.append('image', fichier);

  try {
    const r = await fetch(AJAX, { method: 'POST', body: fd });
    const d = await r.json();
    if (d.ok) {
      document.getElementById('form-image').value = d.chemin;
      previewImg.src      = window.SITE_URL + '/' + d.chemin;
      previewImg.hidden   = false;
      placeholder.hidden  = true;
      statutEl.className   = 'photo-upload-statut photo-upload-statut--ok';
      statutEl.textContent = '✓ Nouvelle photo envoyée — elle remplacera l\'ancienne une fois les modifications validées';
      labelRemplacer.textContent = 'Nouvelle image (en attente de validation)';
    } else {
      statutEl.className   = 'photo-upload-statut photo-upload-statut--err';
      statutEl.textContent = '✗ ' + (d.msg || 'Erreur');
    }
  } catch {
    statutEl.className   = 'photo-upload-statut photo-upload-statut--err';
    statutEl.textContent = '✗ Erreur réseau';
  }
}

// ----------------------------------------------------------------
// Modale mot de passe commun : voir admin/JS/admin_commun.js
// (fournit toast() et demanderMotDePasse(callback) globalement)
// ----------------------------------------------------------------

function reinitialiserFormulaire() {
  if (manquantsPhoto.length) { console.error('admin_Galerie.js : formulaire non initialisé (voir message ci-dessus).'); return; }
  document.getElementById('form-id').value          = '';
  document.getElementById('form-titre').value       = '';
  document.getElementById('form-description').value = '';
  document.getElementById('form-categorie').value   = document.getElementById('form-categorie').options[0].value;
  document.getElementById('form-image').value       = '';
  saisonSelect.value = '';
  anneeDebutInp.value = '';
  anneeFinInp.value   = '';
  majAffichageSaison();
  document.getElementById('form-erreur').hidden = true;

  // Mode ajout : pas d'image actuelle, uniquement la zone de dépôt
  blocActuelle.hidden = true;
  document.getElementById('photo-edit-grille').classList.add('photo-edit-grille--pleine-largeur');
  labelRemplacer.textContent = 'Déposer une image ici';
  previewImg.hidden   = true;
  previewImg.src      = '';
  placeholder.hidden  = false;
  statutEl.hidden     = true;
}

// Ajouter
document.getElementById('btn-ajouter-photo').addEventListener('click', () => {
  modeAjout = true;
  document.querySelectorAll('.photo-item').forEach(i => i.classList.remove('photo-item--actif'));
  reinitialiserFormulaire();
  document.getElementById('form-titre-page').textContent = 'Ajouter une photo';
  document.getElementById('photos-form-vide').hidden = true;
  document.getElementById('photos-form').hidden = false;
  document.getElementById('form-titre').focus();
});

// Modifier / sélectionner une photo
function ouvrirEditionPhoto(item) {
  if (manquantsPhoto.length) { console.error('admin_Galerie.js : édition impossible (voir message ci-dessus).'); return; }
  modeAjout = false;

  document.querySelectorAll('.photo-item').forEach(i => i.classList.remove('photo-item--actif'));
  item.classList.add('photo-item--actif');

  document.getElementById('form-id').value          = item.dataset.id;
  document.getElementById('form-titre').value       = item.dataset.titre;
  document.getElementById('form-description').value = item.dataset.description;
  document.getElementById('form-categorie').value   = item.dataset.categorie;
  document.getElementById('form-image').value       = item.dataset.image;
  document.getElementById('form-erreur').hidden = true;
  statutEl.hidden = true;

  // Pré-sélectionne la saison existante correspondante
  const saison = item.dataset.saison;
  const optionExistante = Array.from(saisonSelect.options).some(o => o.value === saison);
  if (optionExistante) {
    saisonSelect.value = saison;
    anneeDebutInp.value = '';
    anneeFinInp.value   = '';
  } else {
    // Cas rare (saison qui n'apparaît plus dans la liste) : on la remet en "nouvelle saison"
    saisonSelect.value = '';
    const [d, f] = saison.split('-');
    anneeDebutInp.value = d || '';
    anneeFinInp.value   = f || '';
  }
  majAffichageSaison();

  // Bloc "Image actuelle" affiché, bloc "Remplacer" vide (dépôt optionnel)
  const image = item.dataset.image;
  if (image) {
    imgActuelle.src    = window.SITE_URL + '/' + image;
    blocActuelle.hidden = false;
    document.getElementById('photo-edit-grille').classList.remove('photo-edit-grille--pleine-largeur');
  } else {
    blocActuelle.hidden = true;
    document.getElementById('photo-edit-grille').classList.add('photo-edit-grille--pleine-largeur');
  }
  labelRemplacer.textContent = 'Remplacer l\'image par';
  previewImg.hidden  = true;
  previewImg.src     = '';
  placeholder.hidden = false;

  document.getElementById('form-titre-page').textContent = 'Modifier la photo';
  document.getElementById('photos-form-vide').hidden = true;
  document.getElementById('photos-form').hidden = false;
}

// Clic sur une photo de la liste (hors boutons Modifier / Supprimer) → ouvre son édition
document.getElementById('photos-liste').addEventListener('click', e => {
  const item = e.target.closest('.photo-item');
  if (!item) return;
  if (e.target.closest('.ph-btn-modifier, .ph-btn-supprimer')) return;
  ouvrirEditionPhoto(item);
});

document.getElementById('photos-liste').addEventListener('click', e => {
  const btn = e.target.closest('.ph-btn-modifier');
  if (!btn) return;
  e.stopPropagation();
  ouvrirEditionPhoto(btn.closest('.photo-item'));
});

// Supprimer
document.getElementById('photos-liste').addEventListener('click', e => {
  const btn = e.target.closest('.ph-btn-supprimer');
  if (!btn) return;
  e.stopPropagation();
  const item = btn.closest('.photo-item');
  if (!confirm(`Supprimer "${item.dataset.titre}" ?`)) return;

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', 'supprimer');
    fd.append('id', item.dataset.id);
    fd.append('mdp_confirm', mdp);
    const d = await (await fetch(AJAX, { method: 'POST', body: fd })).json();
    if (d.ok) { item.remove(); toast('✓ Supprimé', 'ok'); return true; }
    if ((d.msg || '').includes('Mot de passe')) return false;
    toast('✗ ' + (d.msg || 'Erreur'), 'err');
    return true;
  });
});

// Sauvegarder (ajout ou modification)
document.getElementById('ph-sauver').addEventListener('click', () => {
  const titre       = document.getElementById('form-titre').value.trim();
  const description = document.getElementById('form-description').value.trim();
  const categorie   = document.getElementById('form-categorie').value;
  const image       = document.getElementById('form-image').value.trim();
  const saison      = saisonActuelle();
  const id          = document.getElementById('form-id').value;
  const errEl       = document.getElementById('form-erreur');

  if (!titre)              { errEl.textContent = 'Le titre est obligatoire.'; errEl.hidden = false; return; }
  if (!saisonValide(saison)) { errEl.textContent = 'Choisissez une saison complète.'; errEl.hidden = false; return; }
  if (!image)              { errEl.textContent = 'Une photo est obligatoire.'; errEl.hidden = false; return; }
  errEl.hidden = true;

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', modeAjout ? 'ajouter' : 'modifier');
    fd.append('titre', titre);
    fd.append('description', description);
    fd.append('categorie', categorie);
    fd.append('saison', saison);
    fd.append('image', image);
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

document.getElementById('ph-annuler').addEventListener('click', fermerForm);
function fermerForm() {
  document.querySelectorAll('.photo-item').forEach(i => i.classList.remove('photo-item--actif'));
  document.getElementById('photos-form').hidden = true;
  document.getElementById('photos-form-vide').hidden = false;
}

// ----------------------------------------------------------------
// Filtres de la liste (texte / saison / catégorie) — purement
// cosmétique côté admin, aucun impact sur la base de données.
// ----------------------------------------------------------------
const filtreTexte     = document.getElementById('photos-filtre-texte');
const filtreSaison    = document.getElementById('photos-filtre-saison');
const filtreCategorie = document.getElementById('photos-filtre-categorie');

function normaliser(str) {
  return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
}

function appliquerFiltresListe() {
  const texte = normaliser(filtreTexte.value.trim());
  const saison = filtreSaison.value;
  const categorie = filtreCategorie.value;

  document.querySelectorAll('.photo-item').forEach(item => {
    const okTexte = !texte || normaliser(item.dataset.titre).includes(texte);
    const okSaison = !saison || item.dataset.saison === saison;
    const okCategorie = !categorie || item.dataset.categorie === categorie;
    item.hidden = !(okTexte && okSaison && okCategorie);
  });

  document.querySelectorAll('[data-groupe-saison]').forEach(titreSaison => {
    let el = titreSaison.nextElementSibling;
    let visible = false;
    while (el && el.classList && el.classList.contains('photo-item')) {
      if (!el.hidden) visible = true;
      el = el.nextElementSibling;
    }
    titreSaison.hidden = !visible;
  });
}

filtreTexte.addEventListener('input', appliquerFiltresListe);
filtreSaison.addEventListener('change', appliquerFiltresListe);
filtreCategorie.addEventListener('change', appliquerFiltresListe);

// toast() : voir admin/JS/admin_commun.js