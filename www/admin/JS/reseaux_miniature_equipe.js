/* reseaux_miniature_equipe.js — générateur Miniature Par Équipe */
/* ===== Générateur miniatures « Par équipe » ===== */
(function () {
  'use strict';
  const W = 1536, H = 1024;
  const FONDS_DIR = window.SITE_URL + '/metadonnee/Image/Fond/';
  const BLANC = '#f5f5f5', FONCE = '#241a08', OMBRE = 'rgba(0,0,0,0.55)';

  const Y_EQUIPE = 205, Y_DIVISION = 379, Y_BANDEAU = 495, Y_EQUIPES = 648, Y_JOUEURS = 815;

  const canvas = document.getElementById('mini-canvas');
  const ctx = canvas.getContext('2d');
  const cacheFonds = {};

  function equipeNum() {
    let n = parseInt((document.getElementById('f-equipe').value || '1'), 10);
    if (isNaN(n) || n < 1) n = 1;
    if (n > 6) n = 6;
    return n;
  }

  function chargerFond(fichier) {
    return new Promise((resolve, reject) => {
      if (cacheFonds[fichier]) return resolve(cacheFonds[fichier]);
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => { cacheFonds[fichier] = img; resolve(img); };
      img.onerror = reject;
      img.src = FONDS_DIR + fichier;
    });
  }

  /* --- Dégradé doré métallique vertical, calé sur la hauteur du texte --- */
  function degradeOr(cy, hauteur) {
    const g = ctx.createLinearGradient(0, cy - hauteur / 2, 0, cy + hauteur / 2);
    g.addColorStop(0.00, '#fff0b4');
    g.addColorStop(0.28, '#f7cd5a');
    g.addColorStop(0.50, '#d6a028');
    g.addColorStop(0.60, '#ffe896');
    g.addColorStop(0.80, '#c68c1e');
    g.addColorStop(1.00, '#8a5f14');
    return g;
  }

  /* --- Texte métallique : ombre portée + contour foncé + remplissage dégradé + reflet --- */
  function texteMetal(texte, cx, cy, taille, align) {
    ctx.font = taille + 'px Anton';
    ctx.textAlign = align || 'center';
    ctx.textBaseline = 'middle';

    // 1. ombre portée douce
    ctx.save();
    ctx.shadowColor = 'rgba(0,0,0,0.6)';
    ctx.shadowBlur = 12;
    ctx.shadowOffsetX = 0;
    ctx.shadowOffsetY = 6;
    ctx.fillStyle = 'rgba(0,0,0,0.35)';
    ctx.fillText(texte, cx, cy);
    ctx.restore();

    // 2. contour foncé (donne du relief et détache du fond)
    ctx.lineJoin = 'round';
    ctx.lineWidth = Math.max(3, taille * 0.045);
    ctx.strokeStyle = '#3a2705';
    ctx.strokeText(texte, cx, cy);

    // 3. remplissage dégradé doré
    ctx.fillStyle = degradeOr(cy, taille * 1.05);
    ctx.fillText(texte, cx, cy);

    // 4. fin liseré clair en haut (reflet)
    ctx.save();
    ctx.lineWidth = Math.max(1, taille * 0.012);
    ctx.strokeStyle = 'rgba(255,248,214,0.5)';
    ctx.strokeText(texte, cx, cy - taille * 0.012);
    ctx.restore();
  }

  function taillePourLargeur(texte, maxW, tMax, tMin) {
    let s = tMax;
    while (s > tMin) { ctx.font = s + 'px Anton'; if (ctx.measureText(texte).width <= maxW) return s; s -= 2; }
    return tMin;
  }

  function texteSimple(texte, cx, cy, font, couleur) {
    ctx.font = font; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillStyle = OMBRE; ctx.fillText(texte, cx + 2, cy + 3);
    ctx.fillStyle = couleur; ctx.fillText(texte, cx, cy);
  }

  function lireValeurs() {
    const n = equipeNum();
    const info = window.FONDS_PAR_EQUIPE[n] || window.FONDS_PAR_EQUIPE[1];
    return {
      equipe: n,
      fichier: info.fichier,
      fondClair: !!info.clair,
      division: (document.getElementById('f-division').value || '').trim().toUpperCase(),
      phase: document.getElementById('f-phase').value,
      journee: document.getElementById('f-journee').value,
      adversaire: (document.getElementById('f-adversaire').value || '').trim().toUpperCase(),
      j1nom: (document.getElementById('f-j1-nom').value || '').trim(),
      j1pts: (document.getElementById('f-j1-pts').value || '').trim(),
      j2nom: (document.getElementById('f-j2-nom').value || '').trim(),
      j2pts: (document.getElementById('f-j2-pts').value || '').trim(),
    };
  }

  function majFondInfo(n) {
    const lib = window.LIBELLES_FONDS[n] || '?';
    document.getElementById('fond-info').textContent = 'Fond : ' + lib + ' (équipe ' + n + ')';
  }

  async function dessiner() {
    const v = lireValeurs();
    majFondInfo(v.equipe);
    const couleurEquipes = v.fondClair ? FONCE : BLANC;

    let fond;
    try { fond = await chargerFond(v.fichier); }
    catch (e) { console.error('Fond introuvable :', v.fichier); return; }

    ctx.clearRect(0, 0, W, H);
    ctx.drawImage(fond, 0, 0, W, H);

    // 1. Titre ÉQUIPE X — métallique
    const titre = 'ÉQUIPE ' + v.equipe;
    const tEq = taillePourLargeur(titre, 900, 150, 70);
    texteMetal(titre, W / 2, Y_EQUIPE, tEq);

    // 2. Division — métallique, centrée entre les traits dorés
    if (v.division) texteMetal(v.division, W / 2, Y_DIVISION, 72);

    // 3. Bandeau PHASE X • JY (inchangé)
    texteSimple('PHASE ' + v.phase + '  •  J' + v.journee, W / 2, Y_BANDEAU, "60px 'Barlow Condensed'", '#f0be37');

    // 4. Noms d'équipe (écart VS augmenté)
    dessinerEquipes('BRUNOY', v.adversaire || '—', couleurEquipes);

    // 5. Joueurs (inchangé)
    dessinerJoueurs(v);
  }

  function dessinerEquipes(gauche, droite, couleurNoms) {
    const vs = 'VS';
    const gap = 80;           // écart augmenté (était 50)
    const maxTotal = 1120;
    let size = 130, wg, wd, wv, total;
    while (size > 60) {
      const sVs = Math.round(size * 0.7);
      ctx.font = size + 'px Anton'; wg = ctx.measureText(gauche).width; wd = ctx.measureText(droite).width;
      ctx.font = sVs + 'px Anton'; wv = ctx.measureText(vs).width;
      total = wg + gap + wv + gap + wd;
      if (total <= maxTotal) break;
      size -= 4;
    }
    const sVs = Math.round(size * 0.7);
    let x = W / 2 - total / 2;
    const cxG = x + wg / 2;
    const cxV = x + wg + gap + wv / 2;
    const cxD = x + wg + gap + wv + gap + wd / 2;

    // noms d'équipe : blanc (ou foncé sur fond clair) avec ombre + léger contour
    dessinerNomEquipe(gauche, cxG, Y_EQUIPES, size, couleurNoms);
    // VS métallique doré
    texteMetal(vs, cxV, Y_EQUIPES, sVs);
    dessinerNomEquipe(droite, cxD, Y_EQUIPES, size, couleurNoms);
  }

  function dessinerNomEquipe(texte, cx, cy, taille, couleur) {
    ctx.font = taille + 'px Anton'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    // ombre portée
    ctx.save();
    ctx.shadowColor = 'rgba(0,0,0,0.55)'; ctx.shadowBlur = 10; ctx.shadowOffsetY = 5;
    ctx.fillStyle = 'rgba(0,0,0,0.30)'; ctx.fillText(texte, cx, cy);
    ctx.restore();
    // contour discret
    ctx.lineJoin = 'round'; ctx.lineWidth = Math.max(2, taille * 0.02);
    ctx.strokeStyle = (couleur === BLANC) ? 'rgba(20,20,20,0.55)' : 'rgba(255,255,255,0.4)';
    ctx.strokeText(texte, cx, cy);
    ctx.fillStyle = couleur; ctx.fillText(texte, cx, cy);
  }

  function dessinerJoueurs(v) {
    const OR = '#f0be37';
    const j1 = (v.j1nom + (v.j1pts ? ' ' + v.j1pts : '')).trim();
    const j2 = (v.j2nom + (v.j2pts ? ' ' + v.j2pts : '')).trim();
    const contre = 'contre', gap = 40, maxTotal = 1180;
    let size = 52, w1, w2, wc, total;
    while (size > 28) {
      ctx.font = "600 " + size + "px 'Barlow Condensed'"; w1 = ctx.measureText(j1).width; w2 = ctx.measureText(j2).width;
      ctx.font = "500 " + Math.round(size * 0.72) + "px 'Barlow Condensed'"; wc = ctx.measureText(contre).width;
      total = w1 + gap + wc + gap + w2;
      if (total <= maxTotal) break;
      size -= 2;
    }
    const sC = Math.round(size * 0.72);
    let x = W / 2 - total / 2;
    ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
    ctx.font = "600 " + size + "px 'Barlow Condensed'";
    ctx.fillStyle = OMBRE; ctx.fillText(j1, x + 2, Y_JOUEURS + 3);
    ctx.fillStyle = OR; ctx.fillText(j1, x, Y_JOUEURS); x += w1 + gap;
    ctx.font = "500 " + sC + "px 'Barlow Condensed'";
    ctx.fillStyle = '#d2d2d2'; ctx.fillText(contre, x, Y_JOUEURS); x += wc + gap;
    ctx.font = "600 " + size + "px 'Barlow Condensed'";
    ctx.fillStyle = OMBRE; ctx.fillText(j2, x + 2, Y_JOUEURS + 3);
    ctx.fillStyle = OR; ctx.fillText(j2, x, Y_JOUEURS);
  }

  function telecharger() {
    const v = lireValeurs();
    const nom = 'Equipe' + v.equipe + '_Brunoy_vs_' +
                (v.adversaire || 'adversaire').replace(/\s+/g, '_') + '.png';
    ReseauxCommun.telechargerCanvas(canvas, nom);
  }

  function init() {
    const ids = ['f-equipe','f-division','f-phase','f-journee','f-adversaire',
                 'f-j1-nom','f-j1-pts','f-j2-nom','f-j2-pts'];
    ids.forEach(id => {
      const el = document.getElementById(id);
      el.addEventListener('input', dessiner);
      el.addEventListener('change', dessiner);
    });
    document.getElementById('btn-telecharger').addEventListener('click', telecharger);
    ReseauxCommun.auChargementPolices(['130px Anton', "600 52px 'Barlow Condensed'"], dessiner);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();