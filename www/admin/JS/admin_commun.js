/* ============================================================
   admin_commun.js — Fonctions communes à TOUTES les pages admin
   qui ont une modale mot de passe + un toast (sponsors.php et
   chaque Page/textes_X.php). À charger AVANT le script propre à
   la page (textes_contact.js, sponsors.js, etc.), qui suppose que
   toast() et demanderMotDePasse() existent déjà globalement.

   Avant, ce fichier n'existait pas : toast() était réimplémentée
   à l'identique dans 6 fichiers, et la logique d'ouverture/validation
   de la modale mot de passe dans 9 fichiers.
   ============================================================ */

/**
 * Affiche un message éphémère en bas de l'écran.
 * @param {string} msg
 * @param {'ok'|'err'} type
 */
function toast(msg, type = 'ok') {
  const el = document.getElementById('toast');
  if (!el) return;
  el.textContent = msg;
  el.className   = 'toast toast--show toast--' + (type === 'ok' ? 'ok' : 'err');
  clearTimeout(toast._t);
  toast._t = setTimeout(() => el.classList.remove('toast--show'), 3000);
}

/**
 * Ouvre la modale mot de passe commune (#modale-mdp) et exécute
 * `callback(mdp)` une fois "Confirmer" cliqué. Le callback doit
 * renvoyer (ou résoudre vers) :
 *   - true  : succès, OU erreur métier déjà affichée ailleurs (toast,
 *             message dans un formulaire...) → la modale se ferme.
 *   - false : mot de passe incorrect → la modale reste ouverte avec
 *             le message d'erreur standard.
 * Si le callback lève une exception, un message "Erreur réseau" est
 * affiché et la modale reste ouverte.
 *
 * Usage :
 *   demanderMotDePasse(async (mdp) => {
 *     const r = await fetch(AJAX, { method: 'POST', body: ... });
 *     const d = await r.json();
 *     if (d.ok) { toast('Enregistré', 'ok'); return true; }
 *     if ((d.msg || '').includes('Mot de passe')) return false;
 *     toast(d.msg || 'Erreur', 'err');
 *     return true;
 *   });
 */
let _mdpCallbackActif = null;

function demanderMotDePasse(callback) {
  const modale = document.getElementById('modale-mdp');
  if (!modale) return;
  _mdpCallbackActif = callback;
  document.getElementById('mdp-confirm').value = '';
  document.getElementById('modale-erreur').hidden = true;
  modale.hidden = false;
  setTimeout(() => document.getElementById('mdp-confirm').focus(), 100);
}

document.addEventListener('DOMContentLoaded', () => {
  const modale     = document.getElementById('modale-mdp');
  const btnAnnuler = document.getElementById('modale-annuler');
  const btnValider = document.getElementById('modale-valider');
  const input      = document.getElementById('mdp-confirm');
  if (!modale || !btnAnnuler || !btnValider || !input) return; // page sans modale mdp

  const texteBoutonInitial = btnValider.textContent;

  btnAnnuler.addEventListener('click', () => {
    _mdpCallbackActif = null;
    modale.hidden = true;
  });

  input.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') btnValider.click();
  });

  btnValider.addEventListener('click', async () => {
    const mdp = input.value;
    const erreurEl = document.getElementById('modale-erreur');

    if (!mdp) {
      erreurEl.textContent = 'Mot de passe requis.';
      erreurEl.hidden = false;
      return;
    }
    if (!_mdpCallbackActif) return;

    btnValider.disabled = true;
    btnValider.textContent = '⏳ Confirmation...';

    try {
      const ok = await _mdpCallbackActif(mdp);
      if (ok) {
        modale.hidden = true;
        _mdpCallbackActif = null;
      } else {
        erreurEl.textContent = 'Mot de passe incorrect.';
        erreurEl.hidden = false;
      }
    } catch {
      erreurEl.textContent = 'Erreur réseau.';
      erreurEl.hidden = false;
    }

    btnValider.disabled = false;
    btnValider.textContent = texteBoutonInitial;
  });
});
