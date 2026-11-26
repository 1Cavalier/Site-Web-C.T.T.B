/* ============================================================
   textes_accueil.js — Logique JS de admin/Page/textes_accueil.php
   Toutes les modifications (titres, cartes, paragraphes) sont
   stockées localement (DOM) et ne sont envoyées au serveur qu'au
   clic sur "Enregistrer toutes les modifications", après
   confirmation par mot de passe. Même logique que textes_creneaux.js.
   ============================================================ */

const AJAX = window.SITE_URL + '/admin/Page/textes_accueil.php';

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
// État local
// ----------------------------------------------------------------
const textesValides   = {}; // { cle: contenu } — validés localement, pas encore enregistrés
const textesSupprimes  = []; // [cle, ...] paragraphes existants retirés

// ==================================================================
//  VALIDATION D'UN CHAMP TEXTE (titre, sous-titre, carte, paragraphe)
// ==================================================================
document.addEventListener('click', e => {
  const btn = e.target.closest('[data-action="valider-texte"]');
  if (!btn) return;
  const source = document.getElementById(btn.dataset.source);
  textesValides[btn.dataset.cle] = source.value;
  toast('Texte validé (pas encore enregistré)', 'ok');
  rafraichirApercu();
});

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
//  PARAGRAPHES D'HISTOIRE (ajout / suppression)
// ==================================================================
const ongletHistoire     = document.getElementById('onglet-histoire');
const histoireParagraphes = document.getElementById('histoire-paragraphes');

function prochainIndexParagraphe() {
  const indices = [...histoireParagraphes.querySelectorAll('[data-cle]')]
    .map(el => parseInt(el.dataset.cle.replace('accueil_histoire_p', ''), 10))
    .filter(n => !isNaN(n));
  return indices.length ? Math.max(...indices) + 1 : 1;
}

document.getElementById('btn-ajouter-paragraphe').addEventListener('click', () => {
  const n   = prochainIndexParagraphe();
  const cle = `accueil_histoire_p${n}`;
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
  const btnAjouter = document.getElementById('btn-ajouter-paragraphe');
  histoireParagraphes.insertBefore(div, btnAjouter); // le bouton reste toujours en dernière case de la grille
  div.querySelector('textarea').focus();
});

// Délégation : fonctionne aussi pour les paragraphes ajoutés dynamiquement
ongletHistoire.addEventListener('click', e => {
  const btn = e.target.closest('button');
  if (!btn) return;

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

/**
 * Lit l'état ACTUEL de tous les champs texte de la page (titres,
 * sous-titre, cartes encore présentes, paragraphes encore présents),
 * peu importe si leur bouton "Valider" a été cliqué ou non. Garantit
 * qu'ajouter/modifier un champ ne fait jamais disparaître les autres
 * au moment de l'aperçu ou de l'enregistrement.
 */
function recupererTextesDOM() {
  const out = {};
  document.querySelectorAll('#onglet-presentation [data-cle], #onglet-histoire [data-cle]').forEach(el => {
    const champ = el.querySelector('input[type="text"], textarea');
    if (champ) out[el.dataset.cle] = champ.value;
  });
  return out;
}

// ==================================================================
//  BROUILLON (aperçu non publié, stocké côté serveur en session)
// ==================================================================
async function synchroniserBrouillon() {
  try {
    await postAction({
      action: 'brouillon',
      textes: JSON.stringify(recupererTextesDOM()),
    });
  } catch (e) {
    // Silencieux : l'aperçu n'est qu'un confort, pas une opération critique.
  }
}

// Masque la navigation dans l'aperçu (mais conserve le footer / les sponsors).
// Le site public ne fournit pas (encore) de mode "sans nav" dédié : on retire
// donc l'élément de navigation directement dans le document de l'iframe
// (même origine, donc accessible en JS).
function masquerNavApercu() {
  const iframe = document.getElementById('apercu-accueil');
  try {
    const doc = iframe.contentDocument;
    if (!doc) return;
    const nav = doc.querySelector('header, nav, .navbar, .site-nav, .main-nav, .header-principal');
    if (nav) nav.style.display = 'none';
  } catch (e) {
    // Si jamais le document n'est pas accessible (autre origine), on laisse tel quel.
  }
}

document.getElementById('apercu-accueil').addEventListener('load', masquerNavApercu);

async function rafraichirApercu() {
  await synchroniserBrouillon();
  const iframe = document.getElementById('apercu-accueil');
  iframe.src = window.SITE_URL + '/index.php?apercu=1&brouillon=1&_=' + Date.now();
}

document.getElementById('btn-refresh-apercu').addEventListener('click', async () => {
  const btn = document.getElementById('btn-refresh-apercu');
  btn.disabled = true;
  await rafraichirApercu();
  btn.disabled = false;
});

// ==================================================================
//  ENREGISTREMENT GROUPÉ (mot de passe) — voir admin/JS/admin_commun.js
// ==================================================================
document.getElementById('btn-enregistrer-tout').addEventListener('click', () => {
  demanderMotDePasse(async (mdp) => {
    const json = await postAction({
      action: 'appliquer',
      mdp_confirm: mdp,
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