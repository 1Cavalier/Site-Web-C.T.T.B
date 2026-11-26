/* ============================================================
   admin_creneaux.js — Logique JS de admin/Page/textes_creneaux.php
   Toutes les modifications (créneaux, encadrants, textes) sont
   stockées localement (DOM + variables JS) et ne sont envoyées au
   serveur qu'au clic sur "Enregistrer toutes les modifications",
   après confirmation par mot de passe.
   ============================================================ */

const AJAX = window.SITE_URL + '/admin/Page/textes_creneaux.php';

// ----------------------------------------------------------------
// Sidebar rétractable
// ----------------------------------------------------------------
// Sidebar : voir admin/JS/admin_layout.js (commun à toutes les pages admin)

// toast() : fournie globalement par admin/JS/admin_commun.js

// ----------------------------------------------------------------
// Appel AJAX générique
// ----------------------------------------------------------------
async function postAction(data) {
  const fd = new FormData();
  Object.entries(data).forEach(([k, v]) => fd.append(k, v));
  const res  = await fetch(AJAX, { method: 'POST', body: fd });
  const json = await res.json();
  return json;
}

async function postUpload(action, fichier) {
  const fd = new FormData();
  fd.append('action', action);
  fd.append('fichier', fichier);
  const res  = await fetch(AJAX, { method: 'POST', body: fd });
  const json = await res.json();
  if (!json.ok) throw new Error(json.erreur || 'Erreur d\'envoi');
  return json;
}

// ----------------------------------------------------------------
// Onglets
// ----------------------------------------------------------------
document.querySelectorAll('.cr-onglet').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.cr-onglet').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.cr-panneau').forEach(p => p.hidden = true);
    btn.classList.add('active');
    document.getElementById(btn.dataset.cible).hidden = false;
  });
});

// ----------------------------------------------------------------
// Helpers modale générique
// ----------------------------------------------------------------
function ouvrirModale(id) { document.getElementById(id).hidden = false; }
function fermerModale(id) { document.getElementById(id).hidden = true; }

// ----------------------------------------------------------------
// État local : ce qui a été supprimé (ids réels uniquement)
// ----------------------------------------------------------------
const creneauxSupprimes   = [];
const encadrantsSupprimes = [];
const textesValides       = {}; // { cle: contenu }
const textesSupprimes     = []; // [cle, ...] paragraphes retirés (existants en base)

let compteurTmp = 0;
function idTemporaire() { return 'tmp_' + (++compteurTmp); }

// ==================================================================
//  CRÉNEAUX
// ==================================================================
const modaleCreneau         = document.getElementById('modale-creneau');
const titreModaleCreneau    = document.getElementById('titre-modale-creneau');
const champCreneauId        = document.getElementById('creneau-id');
const champCreneauJour      = document.getElementById('creneau-jour');
const champCreneauPublic    = document.getElementById('creneau-public');
const champCreneauDebut     = document.getElementById('creneau-debut');
const champCreneauFin       = document.getElementById('creneau-fin');
const champCreneauEncadrant = document.getElementById('creneau-encadrant');
const champCreneauActif     = document.getElementById('creneau-actif');
const erreurCreneau         = document.getElementById('creneau-erreur');
const tableCreneauxBody     = document.querySelector('#table-creneaux tbody');

function ouvrirModaleCreneau(tr) {
  erreurCreneau.hidden = true;
  if (tr) {
    titreModaleCreneau.textContent = 'Modifier le créneau';
    champCreneauId.value        = tr.dataset.id;
    champCreneauJour.value      = tr.dataset.jour;
    champCreneauPublic.value    = tr.dataset.public;
    champCreneauDebut.value     = tr.dataset.debut;
    champCreneauFin.value       = tr.dataset.fin;
    champCreneauEncadrant.value = tr.dataset.encadrant;
    champCreneauActif.checked   = tr.dataset.actif === '1';
  } else {
    titreModaleCreneau.textContent = 'Ajouter un créneau';
    champCreneauId.value = '';
    champCreneauPublic.value = '';
    champCreneauDebut.value = '';
    champCreneauFin.value = '';
    champCreneauEncadrant.value = '';
    champCreneauActif.checked = true;
  }
  modaleCreneau.dataset.editTr = tr ? '1' : '';
  ouvrirModale('modale-creneau');
}

function construireLigneCreneau(id) {
  const tr = document.createElement('tr');
  tr.dataset.id = id;
  tr.innerHTML = `
    <td class="cr-reorder">
      <button class="cr-btn-icone" data-action="up" type="button" title="Monter">▲</button>
      <button class="cr-btn-icone" data-action="down" type="button" title="Descendre">▼</button>
    </td>
    <td class="cr-cell-jour"></td>
    <td class="cr-cell-public"></td>
    <td class="cr-cell-horaire"></td>
    <td class="cr-cell-encadrant"></td>
    <td class="cr-cell-actif"></td>
    <td class="cr-actions">
      <button class="admin-btn-lien" data-action="edit-creneau" type="button">Modifier</button>
      <button class="admin-btn-lien admin-btn-danger" data-action="delete-creneau" type="button">Supprimer</button>
    </td>`;
  return tr;
}

function remplirLigneCreneau(tr, d) {
  tr.dataset.jour      = d.jour;
  tr.dataset.public    = d.public;
  tr.dataset.debut     = d.debut;
  tr.dataset.fin       = d.fin;
  tr.dataset.encadrant = d.encadrant;
  tr.dataset.actif     = d.actif ? '1' : '0';

  tr.querySelector('.cr-cell-jour').textContent      = d.jour;
  tr.querySelector('.cr-cell-public').textContent    = d.public;
  tr.querySelector('.cr-cell-horaire').textContent   = `${d.debut} – ${d.fin}`;
  tr.querySelector('.cr-cell-encadrant').textContent = d.encadrant;
  tr.querySelector('.cr-cell-actif').textContent     = d.actif ? '✓' : '—';
  tr.classList.add('cr-ligne-modifiee');
}

document.getElementById('btn-nouveau-creneau').addEventListener('click', () => ouvrirModaleCreneau(null));
document.getElementById('creneau-annuler').addEventListener('click', () => fermerModale('modale-creneau'));

document.getElementById('creneau-sauver').addEventListener('click', () => {
  if (!champCreneauPublic.value.trim() || !champCreneauDebut.value || !champCreneauFin.value || !champCreneauEncadrant.value.trim()) {
    erreurCreneau.textContent = 'Tous les champs sont obligatoires.';
    erreurCreneau.hidden = false;
    return;
  }

  const donnees = {
    jour: champCreneauJour.value,
    public: champCreneauPublic.value.trim(),
    debut: champCreneauDebut.value,
    fin: champCreneauFin.value,
    encadrant: champCreneauEncadrant.value.trim(),
    actif: champCreneauActif.checked,
  };

  if (champCreneauId.value) {
    const tr = tableCreneauxBody.querySelector(`tr[data-id="${champCreneauId.value}"]`);
    if (tr) remplirLigneCreneau(tr, donnees);
  } else {
    const tr = construireLigneCreneau(idTemporaire());
    remplirLigneCreneau(tr, donnees);
    tableCreneauxBody.appendChild(tr);
  }

  toast('Créneau validé (pas encore enregistré)', 'ok');
  fermerModale('modale-creneau');
});

tableCreneauxBody.addEventListener('click', e => {
  const btn = e.target.closest('button');
  if (!btn) return;
  const tr = btn.closest('tr');

  if (btn.dataset.action === 'edit-creneau') {
    ouvrirModaleCreneau(tr);
  }

  if (btn.dataset.action === 'delete-creneau') {
    demanderConfirmation('Supprimer ce créneau ? (effectif seulement après enregistrement final)', () => {
      if (!tr.dataset.id.startsWith('tmp_')) {
        creneauxSupprimes.push(tr.dataset.id);
      }
      tr.remove();
      toast('Créneau marqué pour suppression', 'ok');
    });
  }

  if (btn.dataset.action === 'up' || btn.dataset.action === 'down') {
    const voisin = btn.dataset.action === 'up' ? tr.previousElementSibling : tr.nextElementSibling;
    if (voisin) {
      if (btn.dataset.action === 'up') tr.parentNode.insertBefore(tr, voisin);
      else tr.parentNode.insertBefore(voisin, tr);
    }
  }
});

// ==================================================================
//  ENCADRANTS
// ==================================================================
const champEncadrantId     = document.getElementById('encadrant-id');
const champEncadrantPhoto  = document.getElementById('encadrant-photo');
const champEncadrantPrenom = document.getElementById('encadrant-prenom');
const champEncadrantNom    = document.getElementById('encadrant-nom');
const champEncadrantRole   = document.getElementById('encadrant-role');
const champEncadrantActif  = document.getElementById('encadrant-actif');
const titreModaleEncadrant = document.getElementById('titre-modale-encadrant');
const erreurEncadrant      = document.getElementById('encadrant-erreur');
const photoApercu          = document.getElementById('photo-apercu');
const photoPlaceholder     = document.getElementById('photo-placeholder');
const listeEncadrants      = document.getElementById('liste-encadrants');

function ouvrirModaleEncadrant(article) {
  erreurEncadrant.hidden = true;
  if (article) {
    titreModaleEncadrant.textContent = 'Modifier l\'encadrant';
    champEncadrantId.value      = article.dataset.id;
    champEncadrantPrenom.value  = article.dataset.prenom;
    champEncadrantNom.value     = article.dataset.nom;
    champEncadrantRole.value    = article.dataset.role;
    champEncadrantActif.checked = article.dataset.actif === '1';
    champEncadrantPhoto.value   = article.dataset.photo || '';
    if (article.dataset.photo) {
      photoApercu.src = window.SITE_URL + '/' + article.dataset.photo;
      photoApercu.hidden = false;
      photoPlaceholder.hidden = true;
    } else {
      photoApercu.hidden = true;
      photoPlaceholder.hidden = false;
    }
  } else {
    titreModaleEncadrant.textContent = 'Ajouter un encadrant';
    champEncadrantId.value = '';
    champEncadrantPrenom.value = '';
    champEncadrantNom.value = '';
    champEncadrantRole.value = '';
    champEncadrantPhoto.value = '';
    champEncadrantActif.checked = true;
    photoApercu.hidden = true;
    photoPlaceholder.hidden = false;
  }
  ouvrirModale('modale-encadrant');
}

function construireCarteEncadrant(id) {
  const art = document.createElement('article');
  art.className = 'cr-carte-encadrant';
  art.dataset.id = id;
  art.innerHTML = `
    <img class="cr-carte-encadrant-photo" src="" alt="">
    <div class="cr-carte-encadrant-corps">
      <strong class="cr-carte-encadrant-nom"></strong>
      <span class="cr-carte-encadrant-role"></span>
    </div>
    <div class="cr-carte-encadrant-actions">
      <button class="admin-btn-lien" data-action="edit-encadrant" type="button">Modifier</button>
      <button class="admin-btn-lien admin-btn-danger" data-action="delete-encadrant" type="button">Supprimer</button>
    </div>`;
  return art;
}

function remplirCarteEncadrant(art, d) {
  art.dataset.prenom = d.prenom;
  art.dataset.nom    = d.nom;
  art.dataset.role   = d.role;
  art.dataset.photo  = d.photo || '';
  art.dataset.actif  = d.actif ? '1' : '0';

  art.querySelector('.cr-carte-encadrant-photo').src = d.photo
    ? window.SITE_URL + '/' + d.photo
    : window.SITE_URL + '/metadonnee/Image/Officiels/Encadrants.png';
  art.querySelector('.cr-carte-encadrant-nom').textContent = `${d.prenom} ${d.nom}`;
  art.querySelector('.cr-carte-encadrant-role').textContent = d.role;
  art.classList.add('cr-ligne-modifiee');
}

document.getElementById('btn-nouvel-encadrant').addEventListener('click', () => ouvrirModaleEncadrant(null));
document.getElementById('encadrant-annuler').addEventListener('click', () => fermerModale('modale-encadrant'));

document.getElementById('zone-upload-photo').addEventListener('click', () => {
  document.getElementById('input-photo').click();
});
document.getElementById('input-photo').addEventListener('change', async e => {
  if (!e.target.files.length) return;
  try {
    const json = await postUpload('upload_photo', e.target.files[0]);
    champEncadrantPhoto.value = json.chemin;
    photoApercu.src = window.SITE_URL + '/' + json.chemin;
    photoApercu.hidden = false;
    photoPlaceholder.hidden = true;
  } catch (err) {
    toast(err.message, 'err');
  }
});

document.getElementById('encadrant-sauver').addEventListener('click', () => {
  if (!champEncadrantPrenom.value.trim() || !champEncadrantNom.value.trim() || !champEncadrantRole.value.trim()) {
    erreurEncadrant.textContent = 'Prénom, nom et rôle sont obligatoires.';
    erreurEncadrant.hidden = false;
    return;
  }

  const donnees = {
    prenom: champEncadrantPrenom.value.trim(),
    nom: champEncadrantNom.value.trim(),
    role: champEncadrantRole.value.trim(),
    photo: champEncadrantPhoto.value,
    actif: champEncadrantActif.checked,
  };

  if (champEncadrantId.value) {
    const art = listeEncadrants.querySelector(`[data-id="${champEncadrantId.value}"]`);
    if (art) remplirCarteEncadrant(art, donnees);
  } else {
    const art = construireCarteEncadrant(idTemporaire());
    remplirCarteEncadrant(art, donnees);
    listeEncadrants.appendChild(art);
  }

  toast('Encadrant validé (pas encore enregistré)', 'ok');
  fermerModale('modale-encadrant');
});

listeEncadrants.addEventListener('click', e => {
  const btn = e.target.closest('button');
  if (!btn) return;
  const art = btn.closest('article');

  if (btn.dataset.action === 'edit-encadrant') {
    ouvrirModaleEncadrant(art);
  }

  if (btn.dataset.action === 'delete-encadrant') {
    demanderConfirmation('Supprimer cet encadrant ? (effectif seulement après enregistrement final)', () => {
      if (!art.dataset.id.startsWith('tmp_')) {
        encadrantsSupprimes.push(art.dataset.id);
      }
      art.remove();
      toast('Encadrant marqué pour suppression', 'ok');
    });
  }
});

// ==================================================================
//  TEXTES DE LA PAGE
// ==================================================================
const ongletTextes      = document.getElementById('onglet-textes');
const introParagraphes   = document.getElementById('intro-paragraphes');

function prochainIndexParagraphe() {
  const indices = [...introParagraphes.querySelectorAll('[data-cle]')]
    .map(el => parseInt(el.dataset.cle.replace('creneaux_intro_p', ''), 10))
    .filter(n => !isNaN(n));
  return indices.length ? Math.max(...indices) + 1 : 1;
}

document.getElementById('btn-ajouter-paragraphe').addEventListener('click', () => {
  const n   = prochainIndexParagraphe();
  const cle = `creneaux_intro_p${n}`;
  const div = document.createElement('div');
  div.className = 'cr-champ';
  div.dataset.cle = cle;
  div.innerHTML = `
    <label>Paragraphe ${n}</label>
    <textarea id="champ-${cle}" rows="4"></textarea>
    <div class="ed-btn-row">
      <button class="admin-btn-primaire" data-action="valider-texte" data-cle="${cle}" data-source="champ-${cle}" type="button">✓ Valider</button>
      <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe" type="button">Supprimer ce paragraphe</button>
    </div>`;
  introParagraphes.appendChild(div);
});

// Délégation : fonctionne aussi pour les paragraphes ajoutés dynamiquement
ongletTextes.addEventListener('click', e => {
  const btn = e.target.closest('button');
  if (!btn) return;

  if (btn.dataset.action === 'valider-texte') {
    const source = document.getElementById(btn.dataset.source);
    textesValides[btn.dataset.cle] = source.value;
    toast('Texte validé (pas encore enregistré)', 'ok');
    rafraichirApercu();
  }

  if (btn.dataset.action === 'supprimer-paragraphe') {
    const champ = btn.closest('.cr-champ');
    demanderConfirmation('Supprimer ce paragraphe ? (effectif seulement après enregistrement final)', () => {
      if (champ.dataset.existant === '1') {
        textesSupprimes.push(champ.dataset.cle);
      }
      delete textesValides[champ.dataset.cle];
      champ.remove();
      toast('Paragraphe marqué pour suppression', 'ok');
    });
  }
});

document.getElementById('zone-upload-horaire').addEventListener('click', () => {
  document.getElementById('input-fichier-horaire').click();
});
document.getElementById('input-fichier-horaire').addEventListener('change', async e => {
  if (!e.target.files.length) return;
  try {
    const json = await postUpload('upload_horaire', e.target.files[0]);
    document.getElementById('texte-fichier-horaire').textContent = json.chemin;
    const champ = document.getElementById('champ-fichier-horaire');
    champ.value = json.chemin;
    textesValides[champ.dataset.cle] = json.chemin;
    toast('Fichier envoyé — sera lié à la page après enregistrement', 'ok');
  } catch (err) {
    toast(err.message, 'err');
  }
});

/**
 * Lit l'état ACTUEL de tous les champs texte (titre + chaque paragraphe encore
 * présent dans le formulaire), peu importe si leur bouton "Valider" a été
 * cliqué ou non. Garantit qu'ajouter/modifier un paragraphe ne fait jamais
 * disparaître les autres au moment de l'aperçu ou de l'enregistrement.
 */
function recupererTextesDOM() {
  const out = {};
  ongletTextes.querySelectorAll('[data-cle]').forEach(el => {
    const champ = el.querySelector('input[type="text"], textarea');
    if (champ) out[el.dataset.cle] = champ.value;
  });
  const champHoraire = document.getElementById('champ-fichier-horaire');
  if (champHoraire && champHoraire.value) {
    out[champHoraire.dataset.cle] = champHoraire.value;
  }
  return out;
}

// ==================================================================
//  CONFIRMATION GÉNÉRIQUE (locale, pas d'appel serveur)
// ==================================================================
let actionConfirmee = null;

function demanderConfirmation(texte, callback) {
  document.getElementById('confirmation-texte').textContent = texte;
  actionConfirmee = callback;
  ouvrirModale('modale-confirmation');
}

document.getElementById('confirmation-annuler').addEventListener('click', () => {
  actionConfirmee = null;
  fermerModale('modale-confirmation');
});

document.getElementById('confirmation-valider').addEventListener('click', () => {
  if (actionConfirmee) actionConfirmee();
  actionConfirmee = null;
  fermerModale('modale-confirmation');
});

// ==================================================================
//  BROUILLON (aperçu non publié, stocké côté serveur en session)
// ==================================================================
async function synchroniserBrouillon() {
  try {
    await postAction({
      action: 'brouillon',
      creneaux: JSON.stringify(recupererCreneauxDOM()),
      encadrants: JSON.stringify(recupererEncadrantsDOM()),
      textes: JSON.stringify(recupererTextesDOM()),
    });
  } catch (e) {
    // Silencieux : l'aperçu n'est qu'un confort, pas une opération critique.
  }
}

async function rafraichirApercu() {
  await synchroniserBrouillon();
  const iframe = document.getElementById('apercu-creneaux');
  iframe.src = window.SITE_URL + '/creneaux.php?apercu=1&brouillon=1&_=' + Date.now();
}

document.getElementById('btn-refresh-apercu').addEventListener('click', async () => {
  const btn = document.getElementById('btn-refresh-apercu');
  btn.disabled = true;
  await rafraichirApercu();
  btn.disabled = false;
});

// ==================================================================
//  ENREGISTREMENT GROUPÉ (mot de passe)
// ==================================================================
function recupererCreneauxDOM() {
  return [...tableCreneauxBody.querySelectorAll('tr')].map((tr, index) => ({
    id: tr.dataset.id.startsWith('tmp_') ? null : tr.dataset.id,
    jour: tr.dataset.jour,
    public_concerne: tr.dataset.public,
    heure_debut: tr.dataset.debut,
    heure_fin: tr.dataset.fin,
    encadrant: tr.dataset.encadrant,
    actif: tr.dataset.actif === '1',
    ordre: index,
  }));
}

function recupererEncadrantsDOM() {
  return [...listeEncadrants.querySelectorAll('.cr-carte-encadrant')].map((art, index) => ({
    id: art.dataset.id.startsWith('tmp_') ? null : art.dataset.id,
    prenom: art.dataset.prenom,
    nom: art.dataset.nom,
    role: art.dataset.role,
    photo: art.dataset.photo,
    actif: art.dataset.actif === '1',
    ordre: index,
  }));
}

document.getElementById('btn-enregistrer-tout').addEventListener('click', () => {
  demanderMotDePasse(async (mdp) => {
    const json = await postAction({
      action: 'appliquer',
      mdp_confirm: mdp,
      creneaux: JSON.stringify(recupererCreneauxDOM()),
      creneaux_supprimer: JSON.stringify(creneauxSupprimes),
      encadrants: JSON.stringify(recupererEncadrantsDOM()),
      encadrants_supprimer: JSON.stringify(encadrantsSupprimes),
      textes: JSON.stringify(recupererTextesDOM()),
      textes_supprimer: JSON.stringify(textesSupprimes),
    });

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