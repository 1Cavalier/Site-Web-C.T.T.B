/* ============================================================
   reseaux_commun.js
   Helpers PARTAGÉS par les générateurs d'images réseaux.
   Exposés sous window.ReseauxCommun.
   - fondInstagram(ctx, S) : dégradé bleu + éclats (visuels carrés)
   - fondInstagramStylise(ctx, S) : fond stylisé (stries, trames) pour Barrage
   - telechargerCanvas(canvas, nomFichier)
   - escapeHtml(s)
   ============================================================ */
(function () {
  'use strict';

  /* --- Fond carré Instagram : dégradé radial bleu + éclats aux coins --- */
  function fondInstagram(ctx, S) {
    const g = ctx.createRadialGradient(S/2, S/2, 60, S/2, S/2, S * 0.75);
    g.addColorStop(0, '#12234a');
    g.addColorStop(1, '#080f2c');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, S, S);

    const B1 = 'rgba(30,70,180,1)', B2 = 'rgba(20,45,120,1)', B3 = 'rgba(40,90,210,0.9)';
    function tri(pts, fill) {
      ctx.fillStyle = fill; ctx.beginPath();
      ctx.moveTo(pts[0][0], pts[0][1]);
      for (let i = 1; i < pts.length; i++) ctx.lineTo(pts[i][0], pts[i][1]);
      ctx.closePath(); ctx.fill();
    }
    [{ox:0,oy:0,sx:1,sy:1},{ox:S,oy:0,sx:-1,sy:1},{ox:0,oy:S,sx:1,sy:-1},{ox:S,oy:S,sx:-1,sy:-1}].forEach(c => {
      const X = v => c.ox + c.sx * v, Y = v => c.oy + c.sy * v;
      tri([[X(0),Y(0)],[X(230),Y(0)],[X(0),Y(180)]], B2);
      tri([[X(0),Y(0)],[X(150),Y(0)],[X(0),Y(120)]], B1);
      tri([[X(60),Y(0)],[X(240),Y(0)],[X(120),Y(150)]], B3);
    });
  }

  /* --- Fond stylisé (Barrage) : dégradé sombre + stries + trames de points --- */
  function fondInstagramStylise(ctx, S) {
    const g = ctx.createLinearGradient(0, 0, 0, S);
    g.addColorStop(0, '#0f1a3c');
    g.addColorStop(1, '#080f26');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, S, S);

    // stries diagonales (coins haut-gauche & bas-droit)
    ctx.save();
    ctx.strokeStyle = 'rgba(40,90,200,0.30)';
    ctx.lineWidth = 8;
    for (let i = -2; i < 10; i++) {
      const x = i * 46;
      ctx.beginPath(); ctx.moveTo(x - 120, -40); ctx.lineTo(x + 260, 380); ctx.stroke();
      ctx.beginPath(); ctx.moveTo(S - x + 120, S + 40); ctx.lineTo(S - x - 260, S - 380); ctx.stroke();
    }
    ctx.restore();

    // trames de points
    function trame(ox, oy) {
      ctx.fillStyle = 'rgba(60,110,210,0.32)';
      for (let r = 0; r < 7; r++)
        for (let c = 0; c < 10; c++) {
          ctx.beginPath(); ctx.arc(ox + c * 17, oy + r * 17, 1.8, 0, 7); ctx.fill();
        }
    }
    trame(60, 300);
    trame(S - 230, S - 420);

    // éclats bleus discrets aux coins
    function tri(pts, fill) {
      ctx.fillStyle = fill; ctx.beginPath();
      ctx.moveTo(pts[0][0], pts[0][1]);
      for (let i = 1; i < pts.length; i++) ctx.lineTo(pts[i][0], pts[i][1]);
      ctx.closePath(); ctx.fill();
    }
    const B1 = 'rgba(38,80,180,0.85)', B2 = 'rgba(28,55,130,0.75)';
    [{ox:0,oy:0,sx:1,sy:1},{ox:S,oy:0,sx:-1,sy:1},{ox:0,oy:S,sx:1,sy:-1},{ox:S,oy:S,sx:-1,sy:-1}].forEach(c => {
      const X = v => c.ox + c.sx * v, Y = v => c.oy + c.sy * v;
      tri([[X(0),Y(0)],[X(210),Y(0)],[X(0),Y(150)]], B2);
      tri([[X(0),Y(0)],[X(120),Y(0)],[X(0),Y(90)]], B1);
    });
  }

  /* --- Rectangle arrondi (helper canvas) --- */
  function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  /* --- Téléchargement du canvas en PNG --- */
  function telechargerCanvas(canvas, nomFichier) {
    canvas.toBlob(function (blob) {
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = nomFichier;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(a.href);
    }, 'image/png');
  }

  /* --- Échappement HTML (pour les listes éditables) --- */
  function escapeHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, c =>
      ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  }

  /* --- Attente du chargement des polices avant premier rendu --- */
  function auChargementPolices(polices, callback) {
    if (document.fonts && document.fonts.ready) {
      polices.forEach(p => { try { document.fonts.load(p); } catch (e) {} });
      document.fonts.ready.then(callback);
    } else {
      callback();
    }
  }

  window.ReseauxCommun = {
    fondInstagram,
    fondInstagramStylise,
    roundRect,
    telechargerCanvas,
    escapeHtml,
    auChargementPolices,
  };
})();