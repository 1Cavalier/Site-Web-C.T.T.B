/* reseaux_miniature_tournoi.js — générateur Miniature Tournoi */
/* ===== Générateur miniature « Tournoi » ===== */
(function () {
  'use strict';
  const W = 1536, H = 1024;
  const FOND = window.SITE_URL + '/metadonnee/Image/Fond/Miniature.png';
  const VERT = '#8cd219', BLANC = '#f5f5f5', FONCE = '#0a1928', OMBRE = 'rgba(0,0,0,0.55)';

  // Positions calées sur Miniature.png
  const Y_TABLEAU = 510;   // entre les traits verts et le bandeau
  const Y_BANDEAU = 660;   // centre optique dans le bandeau
  const Y_NOMS    = 852;
  const Y_POINTS  = 924;

  const TITRE_MAX = 132;   // taille max du titre (px)

  const canvas = document.getElementById('mini-canvas');
  const ctx = canvas.getContext('2d');
  let fondImg = null;

  function chargerFond() {
    return new Promise((resolve, reject) => {
      if (fondImg) return resolve(fondImg);
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => { fondImg = img; resolve(img); };
      img.onerror = reject;
      img.src = FOND;
    });
  }

  function largeurAnton(t, s) { ctx.font = s + 'px Anton'; return ctx.measureText(t).width; }
  function taillePourLargeur(t, maxW, tMax, tMin) {
    let s = tMax;
    while (s > tMin) { if (largeurAnton(t, s) <= maxW) return s; s -= 2; }
    return tMin;
  }

  function texteBlanc(t, cx, cy, s, align) {
    ctx.font = s + 'px Anton'; ctx.textAlign = align || 'center'; ctx.textBaseline = 'middle';
    ctx.save();
    ctx.shadowColor = 'rgba(0,0,0,0.6)'; ctx.shadowBlur = 12; ctx.shadowOffsetY = 6;
    ctx.fillStyle = 'rgba(0,0,0,0.35)'; ctx.fillText(t, cx, cy);
    ctx.restore();
    ctx.lineJoin = 'round'; ctx.lineWidth = Math.max(2, s * 0.02);
    ctx.strokeStyle = 'rgba(10,20,35,0.5)'; ctx.strokeText(t, cx, cy);
    ctx.fillStyle = BLANC; ctx.fillText(t, cx, cy);
  }
  function texteVert(t, cx, cy, s, align) {
    ctx.font = s + 'px Anton'; ctx.textAlign = align || 'center'; ctx.textBaseline = 'middle';
    ctx.fillStyle = OMBRE; ctx.fillText(t, cx + 2, cy + 3);
    ctx.fillStyle = VERT; ctx.fillText(t, cx, cy);
  }
  function texteFonce(t, cx, cy, s) {
    ctx.font = s + 'px Anton'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillStyle = FONCE; ctx.fillText(t, cx, cy);
  }

  function lireValeurs() {
    return {
      t1: (document.getElementById('f-tournoi1').value || '').trim().toUpperCase(),
      t2: (document.getElementById('f-tournoi2').value || '').trim().toUpperCase(),
      tableau: (document.getElementById('f-tableau').value || '').trim(),
      tableauPrefix: document.getElementById('f-tableau-prefix').checked,
      moment: (document.getElementById('f-moment').value || '').trim().toUpperCase(),
      j1nom: (document.getElementById('f-j1-nom').value || '').trim(),
      j1pts: (document.getElementById('f-j1-pts').value || '').trim(),
      j2nom: (document.getElementById('f-j2-nom').value || '').trim(),
      j2pts: (document.getElementById('f-j2-pts').value || '').trim(),
    };
  }

  function dessinerTitre(l1, l2) {
    const maxW = 1240;
    if (l2) {
      // 2 lignes : même taille pour les deux, plafonnée
      const s = Math.min(TITRE_MAX, taillePourLargeur(l1, maxW, TITRE_MAX, 50),
                                    taillePourLargeur(l2, maxW, TITRE_MAX, 50));
      const interligne = s + 14;
      const centre = 250;
      texteBlanc(l1, W / 2, centre - interligne / 2, s);
      texteBlanc(l2, W / 2, centre + interligne / 2, s);
    } else {
      const s = Math.min(TITRE_MAX, taillePourLargeur(l1, maxW, TITRE_MAX, 50));
      texteBlanc(l1, W / 2, 250, s);
    }
  }

  async function dessiner() {
    const v = lireValeurs();
    let fond;
    try { fond = await chargerFond(); }
    catch (e) { console.error('Fond introuvable : Miniature.png'); return; }

    ctx.clearRect(0, 0, W, H);
    ctx.drawImage(fond, 0, 0, W, H);

    // 1. Titre (1 ou 2 lignes selon remplissage)
    dessinerTitre(v.t1 || 'TOURNOI', v.t2);

    // 2. Tableau (vert, sur les traits) — préfixe optionnel
    if (v.tableau) {
      const txt = (v.tableauPrefix ? 'TABLEAU ' : '') + v.tableau.toUpperCase();
      const s = taillePourLargeur(txt, 600, 50, 26);
      texteVert(txt, W / 2, Y_TABLEAU, s);
    }

    // 3. Moment (foncé, centré dans le bandeau, un peu plus gros)
    if (v.moment) {
      const s = taillePourLargeur(v.moment, 1020, 90, 40);
      texteFonce(v.moment, W / 2, Y_BANDEAU, s);
    }

    // 4. Joueurs empilés
    dessinerJoueurs(v);
  }

  function dessinerJoueurs(v) {
    const contre = 'contre';
    const gap = 155, maxTotal = 1340;  // écart nettement augmenté
    let sNom = 58, w1, w2, wc, total;
    while (sNom > 34) {
      ctx.font = "700 " + sNom + "px 'Barlow Condensed'";
      w1 = ctx.measureText(v.j1nom || '—').width;
      w2 = ctx.measureText(v.j2nom || '—').width;
      ctx.font = "500 " + Math.round(sNom * 0.7) + "px 'Barlow Condensed'";
      wc = ctx.measureText(contre).width;
      total = w1 + gap + wc + gap + w2;
      if (total <= maxTotal) break;
      sNom -= 2;
    }
    const sPts = Math.round(sNom * 0.95);
    const sC = Math.round(sNom * 0.68);
    let x = W / 2 - total / 2;

    dessinerNomJoueur(v.j1nom || '—', x, sNom);
    if (v.j1pts) texteVert(v.j1pts, x + w1 / 2, Y_POINTS, sPts);
    x += w1 + gap;

    // contre : remonté (aligné sur la ligne des noms, pas au milieu)
    ctx.font = "500 " + sC + "px 'Barlow Condensed'";
    ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
    ctx.fillStyle = '#cfd3d6';
    ctx.fillText(contre, x, Y_NOMS - 4);
    x += wc + gap;

    dessinerNomJoueur(v.j2nom || '—', x, sNom);
    if (v.j2pts) texteVert(v.j2pts, x + w2 / 2, Y_POINTS, sPts);
  }

  function dessinerNomJoueur(t, x, s) {
    ctx.font = "700 " + s + "px 'Barlow Condensed'";
    ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
    ctx.save();
    ctx.shadowColor = 'rgba(0,0,0,0.55)'; ctx.shadowBlur = 8; ctx.shadowOffsetY = 4;
    ctx.fillStyle = 'rgba(0,0,0,0.3)'; ctx.fillText(t, x, Y_NOMS);
    ctx.restore();
    ctx.fillStyle = BLANC; ctx.fillText(t, x, Y_NOMS);
  }

  function telecharger() {
    const v = lireValeurs();
    const base = ((v.t1 + '_' + v.t2).trim() || 'tournoi').replace(/\s+/g, '_');
    const nom = 'Tournoi_' + base + '_' + (v.moment || '').replace(/\s+/g, '_') + '.png';
    ReseauxCommun.telechargerCanvas(canvas, nom);
  }

  function init() {
    const ids = ['f-tournoi1','f-tournoi2','f-tableau','f-tableau-prefix','f-moment',
                 'f-j1-nom','f-j1-pts','f-j2-nom','f-j2-pts'];
    ids.forEach(id => {
      const el = document.getElementById(id);
      el.addEventListener('input', dessiner);
      el.addEventListener('change', dessiner);
    });
    document.getElementById('btn-telecharger').addEventListener('click', telecharger);
    ReseauxCommun.auChargementPolices(['130px Anton', "700 58px 'Barlow Condensed'"], dessiner);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();