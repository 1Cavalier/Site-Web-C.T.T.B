/* ============================================================
   admin_sponsors.js — Logique JS de la page sponsors.php
   ============================================================ */

const AJAX = window.SITE_URL + '/admin/sponsors.php';
let modeAjout = false;

// Sidebar
// Sidebar : voir admin/JS/admin_layout.js (commun à toutes les pages admin)

// ---- Upload logo ----
const zone        = document.getElementById('logo-upload-zone');
const fileInput   = document.getElementById('logo-file-input');
const previewImg  = document.getElementById('logo-upload-img');
const placeholder = document.getElementById('logo-upload-placeholder');
const statutEl    = document.getElementById('logo-upload-statut');

zone.addEventListener('click', () => fileInput.click());

zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('logo-upload-zone--survol'); });
zone.addEventListener('dragleave', () => zone.classList.remove('logo-upload-zone--survol'));
zone.addEventListener('drop', e => {
  e.preventDefault();
  zone.classList.remove('logo-upload-zone--survol');
  if (e.dataTransfer.files.length) uploaderLogo(e.dataTransfer.files[0]);
});

fileInput.addEventListener('change', () => {
  if (fileInput.files.length) uploaderLogo(fileInput.files[0]);
});

async function uploaderLogo(fichier) {
  statutEl.hidden = false;
  statutEl.className = 'logo-upload-statut';
  statutEl.textContent = '⏳ Envoi en cours...';

  const fd = new FormData();
  fd.append('action', 'upload_logo');
  fd.append('logo', fichier);

  try {
    const r = await fetch(AJAX, { method: 'POST', body: fd });
    const d = await r.json();
    if (d.ok) {
      document.getElementById('form-logo').value = d.chemin;
      previewImg.src    = window.SITE_URL + '/' + d.chemin;
      previewImg.hidden = false;
      placeholder.hidden = true;
      statutEl.className  = 'logo-upload-statut logo-upload-statut--ok';
      statutEl.textContent = '✓ Logo envoyé';
    } else {
      statutEl.className  = 'logo-upload-statut logo-upload-statut--err';
      statutEl.textContent = '✗ ' + (d.msg || 'Erreur');
    }
  } catch {
    statutEl.className  = 'logo-upload-statut logo-upload-statut--err';
    statutEl.textContent = '✗ Erreur réseau';
  }
}

// ----------------------------------------------------------------
// Modale mot de passe commun : voir admin/JS/admin_commun.js
// (fournit toast() et demanderMotDePasse(callback) globalement)
// ----------------------------------------------------------------

// Ajouter
document.getElementById('btn-ajouter-sponsor').addEventListener('click', () => {
  modeAjout = true;
  document.querySelectorAll('.sponsor-item').forEach(i => i.classList.remove('sponsor-item--actif'));
  document.getElementById('form-id').value    = '';
  document.getElementById('form-nom').value   = '';
  document.getElementById('form-logo').value  = '';
  document.getElementById('form-site').value  = '';
  document.getElementById('form-erreur').hidden = true;
  previewImg.hidden  = true;
  previewImg.src     = '';
  placeholder.hidden = false;
  statutEl.hidden     = true;
  document.getElementById('form-titre').textContent = 'Ajouter un sponsor';
  document.getElementById('sponsors-form').hidden = false;
  document.getElementById('sponsors-form-col').classList.add('mode-edition');
  document.getElementById('form-nom').focus();
});

// Modifier / sélectionner un sponsor
function ouvrirEditionSponsor(item) {
  modeAjout = false;

  document.querySelectorAll('.sponsor-item').forEach(i => i.classList.remove('sponsor-item--actif'));
  item.classList.add('sponsor-item--actif');

  document.getElementById('form-id').value   = item.dataset.id;
  document.getElementById('form-nom').value  = item.dataset.nom;
  document.getElementById('form-logo').value = item.dataset.logo;
  document.getElementById('form-site').value = item.dataset.site;
  document.getElementById('form-erreur').hidden = true;
  if (statutEl) statutEl.hidden = true;

  const logo = item.dataset.logo;
  if (logo) {
    previewImg.src     = window.SITE_URL + '/' + logo;
    previewImg.hidden  = false;
    placeholder.hidden = true;
  } else {
    previewImg.hidden  = true;
    placeholder.hidden = false;
  }

  document.getElementById('form-titre').textContent = 'Modifier le sponsor';
  document.getElementById('sponsors-form').hidden = false;
  document.getElementById('sponsors-form-col').classList.add('mode-edition');
}

// Clic sur un sponsor de la liste (hors boutons Modifier / Supprimer) → ouvre son édition.
// C'était le bug : avant, seul le clic sur le crayon fonctionnait.
document.getElementById('sponsors-liste').addEventListener('click', e => {
  const item = e.target.closest('.sponsor-item');
  if (!item) return;
  if (e.target.closest('.sp-btn-modifier, .sp-btn-supprimer')) return; // gérés par leurs propres handlers
  ouvrirEditionSponsor(item);
});

document.getElementById('sponsors-liste').addEventListener('click', e => {
  const btn = e.target.closest('.sp-btn-modifier');
  if (!btn) return;
  e.stopPropagation();
  ouvrirEditionSponsor(btn.closest('.sponsor-item'));
});

// Supprimer
document.getElementById('sponsors-liste').addEventListener('click', e => {
  const btn = e.target.closest('.sp-btn-supprimer');
  if (!btn) return;
  e.stopPropagation();
  const item = btn.closest('.sponsor-item');
  if (!confirm(`Supprimer "${item.dataset.nom}" ?`)) return;

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', 'supprimer');
    fd.append('id', item.dataset.id);
    fd.append('mdp_confirm', mdp);
    const d = await (await fetch(AJAX, { method: 'POST', body: fd })).json();
    if (d.ok) { item.remove(); toast('✓ Supprimé', 'ok'); return true; }
    if ((d.msg || '').includes('Mot de passe')) return false;
    toast('✗ ' + (d.msg || 'Erreur'), 'err');
    return true; // ferme la modale, l'erreur métier est déjà affichée en toast
  });
});

// Sauvegarder (ajout ou modification)
document.getElementById('sp-sauver').addEventListener('click', () => {
  const nom   = document.getElementById('form-nom').value.trim();
  const logo  = document.getElementById('form-logo').value.trim();
  const site  = document.getElementById('form-site').value.trim();
  const id    = document.getElementById('form-id').value;
  const errEl = document.getElementById('form-erreur');
  if (!nom) { errEl.textContent = 'Le nom est obligatoire.'; errEl.hidden = false; return; }
  errEl.hidden = true;

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', modeAjout ? 'ajouter' : 'modifier');
    fd.append('nom', nom); fd.append('logo_url', logo); fd.append('site_web', site);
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
    return true; // ferme la modale, l'erreur métier est affichée dans le formulaire
  });
});

document.getElementById('sp-annuler').addEventListener('click', fermerForm);
function fermerForm() {
  document.getElementById('sponsors-form').hidden = true;
  document.getElementById('sponsors-form-col').classList.remove('mode-edition');
}

// ---- Sélection automatique du premier sponsor au chargement ----
const premierItem = document.querySelector('#sponsors-liste .sponsor-item');
if (premierItem) ouvrirEditionSponsor(premierItem);

// toast() : voir admin/JS/admin_commun.js