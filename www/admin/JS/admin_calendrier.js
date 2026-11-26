/* ============================================================
   admin/JS/admin_calendrier.js — Logique JS de admin/calendrier.php
   (gestion des événements : ajout, modification, suppression).
   Ne pas confondre avec admin/JS/textes_calendrier.js (titre + intro
   de la page publique, page séparée). Même squelette que
   admin_Galerie.js, sans upload d'image.
   ============================================================ */

const AJAX = window.SITE_URL + '/admin/calendrier.php';
let modeAjout = false;

// Sidebar : voir admin/JS/admin_layout.js (commun à toutes les pages admin)

// ----------------------------------------------------------------
// Toute la journée : affiche/masque les champs heure
// ----------------------------------------------------------------
const caseTouteJournee = document.getElementById('form-toute-journee');
const blocHeureDebut   = document.getElementById('form-heure-debut-bloc');
const blocHeureFin     = document.getElementById('form-heure-fin-bloc');

function majAffichageHeures() {
  const masquer = caseTouteJournee.checked;
  blocHeureDebut.hidden = masquer;
  blocHeureFin.hidden   = masquer;
}
caseTouteJournee.addEventListener('change', majAffichageHeures);

// ----------------------------------------------------------------
// Garde-fou : si un élément essentiel manque, la page et le JS ne
// sont pas de la même version (voir admin_Galerie.js pour le même principe).
// ----------------------------------------------------------------
const elementsRequis = {
  'form-toute-journee': caseTouteJournee, 'form-heure-debut-bloc': blocHeureDebut, 'form-heure-fin-bloc': blocHeureFin,
  'form-titre': document.getElementById('form-titre'), 'form-categorie': document.getElementById('form-categorie'),
  'form-date-debut': document.getElementById('form-date-debut'), 'form-date-fin': document.getElementById('form-date-fin'),
};
const manquants = Object.keys(elementsRequis).filter(k => !elementsRequis[k]);
if (manquants.length) {
  console.error('admin_calendrier.js : éléments introuvables dans la page (' + manquants.join(', ') + '). admin/calendrier.php et admin_calendrier.js/css ne sont probablement pas de la même version — vérifie que les 3 fichiers ont bien été remplacés ensemble, puis vide le cache (Ctrl+F5).');
}

// ----------------------------------------------------------------
// Modale mot de passe commun : voir admin/JS/admin_commun.js
// (fournit toast() et demanderMotDePasse(callback) globalement)
// ----------------------------------------------------------------

function reinitialiserFormulaire() {
  if (manquants.length) { console.error('admin_calendrier.js : formulaire non initialisé (voir message ci-dessus).'); return; }
  document.getElementById('form-id').value          = '';
  document.getElementById('form-titre').value       = '';
  document.getElementById('form-soustitre').value   = '';
  document.getElementById('form-lieu').value        = '';
  document.getElementById('form-categorie').value   = document.getElementById('form-categorie').options[0].value;
  document.getElementById('form-date-debut').value  = '';
  document.getElementById('form-heure-debut').value = '09:00';
  document.getElementById('form-date-fin').value    = '';
  document.getElementById('form-heure-fin').value   = '';
  caseTouteJournee.checked = false;
  majAffichageHeures();
  document.getElementById('form-erreur').hidden = true;
}

// Ajouter
document.getElementById('btn-ajouter-evenement').addEventListener('click', () => {
  modeAjout = true;
  document.querySelectorAll('.evt-item').forEach(i => i.classList.remove('evt-item--actif'));
  reinitialiserFormulaire();
  document.getElementById('form-titre-page').textContent = 'Ajouter un événement';
  document.getElementById('evenements-form-vide').hidden = true;
  document.getElementById('evenements-form').hidden = false;
  document.getElementById('form-titre').focus();
});

// Modifier / sélectionner un événement
function ouvrirEditionEvenement(item) {
  if (manquants.length) { console.error('admin_calendrier.js : édition impossible (voir message ci-dessus).'); return; }
  modeAjout = false;

  document.querySelectorAll('.evt-item').forEach(i => i.classList.remove('evt-item--actif'));
  item.classList.add('evt-item--actif');

  document.getElementById('form-id').value          = item.dataset.id;
  document.getElementById('form-titre').value       = item.dataset.titre;
  document.getElementById('form-soustitre').value   = item.dataset.soustitre;
  document.getElementById('form-lieu').value        = item.dataset.lieu;
  document.getElementById('form-categorie').value   = item.dataset.categorie;
  document.getElementById('form-date-debut').value  = item.dataset.dateDebut;
  document.getElementById('form-heure-debut').value = item.dataset.heureDebut || '09:00';
  document.getElementById('form-date-fin').value    = item.dataset.dateFin || '';
  document.getElementById('form-heure-fin').value   = item.dataset.heureFin || '';
  caseTouteJournee.checked = item.dataset.touteJournee === '1';
  majAffichageHeures();
  document.getElementById('form-erreur').hidden = true;

  document.getElementById('form-titre-page').textContent = 'Modifier l\'événement';
  document.getElementById('evenements-form-vide').hidden = true;
  document.getElementById('evenements-form').hidden = false;
}

// Clic sur un événement de la liste (hors boutons Modifier / Supprimer) → ouvre son édition
document.getElementById('evenements-liste').addEventListener('click', e => {
  const item = e.target.closest('.evt-item');
  if (!item) return;
  if (e.target.closest('.evt-btn-modifier, .evt-btn-supprimer')) return;
  ouvrirEditionEvenement(item);
});

document.getElementById('evenements-liste').addEventListener('click', e => {
  const btn = e.target.closest('.evt-btn-modifier');
  if (!btn) return;
  e.stopPropagation();
  ouvrirEditionEvenement(btn.closest('.evt-item'));
});

// Supprimer
document.getElementById('evenements-liste').addEventListener('click', e => {
  const btn = e.target.closest('.evt-btn-supprimer');
  if (!btn) return;
  e.stopPropagation();
  const item = btn.closest('.evt-item');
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
document.getElementById('evt-sauver').addEventListener('click', () => {
  const titre        = document.getElementById('form-titre').value.trim();
  const soustitre     = document.getElementById('form-soustitre').value.trim();
  const lieu          = document.getElementById('form-lieu').value.trim();
  const categorie     = document.getElementById('form-categorie').value;
  const touteJournee  = caseTouteJournee.checked;
  const dateDebut     = document.getElementById('form-date-debut').value;
  const heureDebut    = document.getElementById('form-heure-debut').value;
  const dateFin       = document.getElementById('form-date-fin').value;
  const heureFin      = document.getElementById('form-heure-fin').value;
  const id            = document.getElementById('form-id').value;
  const errEl         = document.getElementById('form-erreur');

  if (!titre)     { errEl.textContent = 'Le titre est obligatoire.'; errEl.hidden = false; return; }
  if (!dateDebut) { errEl.textContent = 'La date de début est obligatoire.'; errEl.hidden = false; return; }
  if (dateFin && dateFin < dateDebut) { errEl.textContent = 'La date de fin doit être après la date de début.'; errEl.hidden = false; return; }
  errEl.hidden = true;

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', modeAjout ? 'ajouter' : 'modifier');
    fd.append('titre', titre);
    fd.append('soustitre', soustitre);
    fd.append('lieu', lieu);
    fd.append('categorie', categorie);
    fd.append('toute_journee', touteJournee ? '1' : '');
    fd.append('date_debut', dateDebut);
    fd.append('heure_debut', heureDebut);
    fd.append('date_fin', dateFin);
    fd.append('heure_fin', heureFin);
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

document.getElementById('evt-annuler').addEventListener('click', fermerForm);
function fermerForm() {
  document.querySelectorAll('.evt-item').forEach(i => i.classList.remove('evt-item--actif'));
  document.getElementById('evenements-form').hidden = true;
  document.getElementById('evenements-form-vide').hidden = false;
}

// ----------------------------------------------------------------
// Filtres de la liste (texte / mois / catégorie) — purement
// cosmétique côté admin, aucun impact sur la base de données.
// ----------------------------------------------------------------
const filtreTexte     = document.getElementById('evt-filtre-texte');
const filtreMois      = document.getElementById('evt-filtre-mois');
const filtreCategorie = document.getElementById('evt-filtre-categorie');

function normaliser(str) {
  return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
}

function appliquerFiltresListe() {
  const texte = normaliser(filtreTexte.value.trim());
  const mois = filtreMois.value;
  const categorie = filtreCategorie.value;

  document.querySelectorAll('.evt-item').forEach(item => {
    const okTexte = !texte || normaliser(item.dataset.titre).includes(texte);
    const okMois = !mois || item.dataset.mois === mois;
    const okCategorie = !categorie || item.dataset.categorie === categorie;
    item.hidden = !(okTexte && okMois && okCategorie);
  });

  document.querySelectorAll('[data-groupe-mois]').forEach(titreMois => {
    let el = titreMois.nextElementSibling;
    let visible = false;
    while (el && el.classList && el.classList.contains('evt-item')) {
      if (!el.hidden) visible = true;
      el = el.nextElementSibling;
    }
    titreMois.hidden = !visible;
  });
}

filtreTexte.addEventListener('input', appliquerFiltresListe);
filtreMois.addEventListener('change', appliquerFiltresListe);
filtreCategorie.addEventListener('change', appliquerFiltresListe);

// toast() : voir admin/JS/admin_commun.js
