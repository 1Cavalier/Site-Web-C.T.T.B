/* reseaux_barrage.js — générateur Barrage */
/* ===== Visuel « Barrage » ===== */
(function () {
  'use strict';
  const S = 1080, MAX = 6;
  const canvas = document.getElementById('br-canvas');
  const ctx = canvas.getContext('2d');

  const BLANC='#f0f4ff', BLEU='#3c82f0', JAUNE='#f0cd3c';
  const VERT='#2dbe5f', ROUGE='#e13737', GRIS='#96a0af';

  // état : liste des barrages saisis
  let barrages = [
    { divB:'D1', nomB:'BRUNOY 1', sn:17, sa:25, dep:'', nomA:'ST MICHEL 1', divA:'PR', genre:'M' },
    { divB:'D3', nomB:'BRUNOY 3', sn:26, sa:16, dep:'', nomA:'VERRIÈRES 4', divA:'D4', genre:'M' },
  ];

  /* ---------- couleurs d'un barrage ---------- */
  function couleursBarrage(b) {
    const sn=+b.sn, sa=+b.sa;
    if (sn > sa) return { cb:VERT, ca:ROUGE, pB:'', pA:'' };
    if (sn < sa) return { cb:ROUGE, ca:VERT, pB:'', pA:'' };
    // égalité + départage
    if (b.dep === 'B') return { cb:JAUNE, ca:JAUNE, pB:'+', pA:'-' };
    if (b.dep === 'A') return { cb:JAUNE, ca:JAUNE, pB:'-', pA:'+' };
    return { cb:JAUNE, ca:JAUNE, pB:'', pA:'' };
  }

  /* ---------- rendu ---------- */
  function dessiner() {
    window.ReseauxCommun.fondInstagramStylise(ctx, S);
    ctx.textAlign='center'; ctx.textBaseline='middle';

    // Titre 2 lignes avec ombre
    ctx.font = '104px Anton';
    ctx.fillStyle='rgba(0,0,0,0.55)'; ctx.fillText('CHAMPIONNAT', S/2+3, 124);
    ctx.fillStyle = BLANC; ctx.fillText('CHAMPIONNAT', S/2, 120);
    ctx.fillStyle='rgba(0,0,0,0.55)'; ctx.fillText('PAR ÉQUIPE', S/2+3, 222);
    ctx.fillStyle = BLEU; ctx.fillText('PAR ÉQUIPE', S/2, 218);

    // bandeau BARRAGE : biseau + glow + dégradé + reflet
    const by=316, bw2=150, bh=44, sk2=32;
    const P = [[S/2-bw2-sk2,by-bh/2],[S/2+bw2,by-bh/2],[S/2+bw2+sk2,by+bh/2],[S/2-bw2,by+bh/2]];
    function pathP(){ ctx.beginPath(); ctx.moveTo(P[0][0],P[0][1]); for(let i=1;i<P.length;i++) ctx.lineTo(P[i][0],P[i][1]); ctx.closePath(); }
    ctx.save();
    ctx.shadowColor='rgba(40,120,255,0.9)'; ctx.shadowBlur=20;
    ctx.fillStyle='rgba(40,110,240,1)'; pathP(); ctx.fill();
    ctx.restore();
    // dégradé bleu
    const gb = ctx.createLinearGradient(0,by-bh/2,0,by+bh/2);
    gb.addColorStop(0,'#4b8cff'); gb.addColorStop(1,'#1e5ad0');
    ctx.fillStyle=gb; pathP(); ctx.fill();
    ctx.strokeStyle='rgba(120,175,255,0.95)'; ctx.lineWidth=2; pathP(); ctx.stroke();
    // reflet clair en haut
    ctx.strokeStyle='rgba(180,215,255,0.5)'; ctx.lineWidth=2;
    ctx.beginPath(); ctx.moveTo(S/2-bw2-sk2+14,by-bh/2+3); ctx.lineTo(S/2+bw2+8,by-bh/2+3); ctx.stroke();
    ctx.fillStyle = BLANC; ctx.font = '34px Anton'; ctx.textAlign='center'; ctx.textBaseline='middle';
    ctx.fillText('BARRAGE', S/2, by);

    const masc = barrages.filter(b=>b.genre==='M');
    const fem  = barrages.filter(b=>b.genre==='F');
    const nb = masc.length + fem.length;

    // zone lignes descendue pour laisser respirer les sous-titres
    const zoneHaut = 420, zoneBas = S - 90;
    const pasBloc = Math.min(118, Math.max(80, Math.floor((zoneBas - zoneHaut - 100) / Math.max(1, nb))));

    let y = zoneHaut;
    // en-tête BARRAGE
    ctx.fillStyle = BLEU; ctx.font = "700 34px 'Barlow Condensed'"; ctx.textAlign='center';
    ctx.fillText('BARRAGE', S/2, y);
    ligneDeco(S/2, y);
    y += 44;

    if (masc.length) {
      ctx.fillStyle = '#78a0dc'; ctx.font = "700 26px 'Barlow Condensed'";
      ctx.fillText('MASCULIN', S/2, y); y += 72;
      masc.forEach(b=>{ bloc(b, y, pasBloc); y += pasBloc; });
      y += 14;
    }
    if (fem.length) {
      ctx.fillStyle = '#5aa0d2'; ctx.font = "700 26px 'Barlow Condensed'";
      ctx.fillText('FÉMININ', S/2, y); y += 72;
      fem.forEach(b=>{ bloc(b, y, pasBloc); y += pasBloc; });
    }

    if (!nb) {
      ctx.fillStyle = '#7a90b5'; ctx.font = "500 30px 'Barlow Condensed'";
      ctx.fillText('Ajoute un barrage pour commencer', S/2, S/2);
    }

    ctx.fillStyle = '#7890b5'; ctx.font = "500 24px 'Barlow Condensed'"; ctx.textAlign='center';
    ctx.fillText('#CTTBrunoy    #TennisDeTable    #ChampionnatParEquipe', S/2, S-45);
  }

  function ligneDeco(cx, y) {
    ctx.font = "700 34px 'Barlow Condensed'";
    const tw = ctx.measureText('BARRAGE').width;
    ctx.strokeStyle = 'rgba(70,120,200,0.6)'; ctx.lineWidth = 2;
    ctx.beginPath(); ctx.moveTo(cx-tw/2-95,y); ctx.lineTo(cx-tw/2-25,y); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(cx+tw/2+25,y); ctx.lineTo(cx+tw/2+95,y); ctx.stroke();
    // petits losanges aux extrémités
    ctx.fillStyle='rgba(90,140,220,0.85)';
    [cx-tw/2-108, cx+tw/2+108].forEach(px=>{ ctx.beginPath(); ctx.moveTo(px,y-4); ctx.lineTo(px+4,y); ctx.lineTo(px,y+4); ctx.lineTo(px-4,y); ctx.closePath(); ctx.fill(); });
  }

  function bloc(b, y, pas) {
    const { cb, ca, pB, pA } = couleursBarrage(b);
    const H = Math.min(92, pas - 26);
    const xg = 60, xd = S - 60, sk = 26, bw = 140;

    // fond du bloc + bordure
    ctx.fillStyle = 'rgba(14,24,54,0.94)';
    roundRect(xg, y-H/2, xd-xg, H, 12); ctx.fill();
    ctx.strokeStyle = 'rgba(45,80,155,0.8)'; ctx.lineWidth = 2;
    roundRect(xg, y-H/2, xd-xg, H, 12); ctx.stroke();
    // liseré supérieur lumineux
    ctx.strokeStyle='rgba(70,120,200,0.5)'; ctx.lineWidth=2;
    ctx.beginPath(); ctx.moveTo(xg+bw, y-H/2+2); ctx.lineTo(xd-bw, y-H/2+2); ctx.stroke();

    // badge gauche (division Brunoy)
    ctx.fillStyle = cb;
    ctx.beginPath();
    ctx.moveTo(xg, y-H/2); ctx.lineTo(xg+bw, y-H/2); ctx.lineTo(xg+bw-sk, y+H/2); ctx.lineTo(xg, y+H/2); ctx.closePath(); ctx.fill();
    // badge droit (division adverse)
    ctx.fillStyle = ca;
    ctx.beginPath();
    ctx.moveTo(xd-bw+sk, y-H/2); ctx.lineTo(xd, y-H/2); ctx.lineTo(xd, y+H/2); ctx.lineTo(xd-bw, y+H/2); ctx.closePath(); ctx.fill();

    // reflets clairs sur le haut des badges
    ctx.strokeStyle='rgba(255,255,255,0.28)'; ctx.lineWidth=2;
    ctx.beginPath(); ctx.moveTo(xg+8, y-H/2+4); ctx.lineTo(xg+bw-6, y-H/2+4); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(xd-bw+sk+6, y-H/2+4); ctx.lineTo(xd-8, y-H/2+4); ctx.stroke();
    ctx.fillStyle = BLANC; ctx.font = '46px Anton'; ctx.textAlign='center'; ctx.textBaseline='middle';
    ctx.fillText(b.divB, xg+bw/2-sk/2, y);
    ctx.fillText(b.divA, xd-bw/2+sk/2, y);

    // séparateurs verticaux fins encadrant la zone score
    ctx.strokeStyle = 'rgba(60,90,160,0.5)'; ctx.lineWidth = 2;
    ctx.beginPath(); ctx.moveTo(S/2-140, y-H/2+14); ctx.lineTo(S/2-140, y+H/2-14); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(S/2+140, y-H/2+14); ctx.lineTo(S/2+140, y+H/2-14); ctx.stroke();

    // nom Brunoy (Anton)
    ctx.font = "34px Anton"; ctx.fillStyle = BLANC; ctx.textAlign='left';
    ctx.fillText(b.nomB, xg+bw+22, y);

    // score centré sur l'axe
    const cx = S/2;
    ctx.font = '42px Anton'; ctx.fillStyle = '#d2dceb'; ctx.textAlign='center';
    ctx.fillText('-', cx, y);
    ctx.font = '48px Anton';
    ctx.textAlign='right'; ctx.fillStyle = cb; ctx.fillText(pB + b.sn, cx-26, y);
    ctx.textAlign='left';  ctx.fillStyle = ca; ctx.fillText(b.sa + pA, cx+26, y);

    // adversaire (Anton, même écriture que Brunoy, auto-shrink)
    let s = 34; ctx.font = s+"px Anton";
    const maxW = (xd - bw - 22) - (S/2 + 155);
    while (ctx.measureText(b.nomA).width > maxW && s > 20) { s-=2; ctx.font = s+"px Anton"; }
    ctx.fillStyle = BLANC; ctx.textAlign='right';
    ctx.fillText(b.nomA, xd-bw-22, y);
  }

  function roundRect(x,y,w,h,r){ window.ReseauxCommun.roundRect(ctx,x,y,w,h,r); }

  /* ---------- formulaire ---------- */
  function rendreForm() {
    const box = document.getElementById('br-liste');
    box.innerHTML = '';
    barrages.forEach((b, i) => {
      const c = document.createElement('div');
      c.className = 'br-carte';
      c.innerHTML =
        '<button class="br-suppr" data-suppr="'+i+'" title="Supprimer">✕</button>' +
        '<h4>Barrage '+(i+1)+'</h4>' +
        '<div class="br-grid">' +
          '<div class="br-champ"><label>Division Brunoy</label><input data-i="'+i+'" data-k="divB" value="'+esc(b.divB)+'" maxlength="4"></div>' +
          '<div class="br-champ"><label>Équipe Brunoy</label><input data-i="'+i+'" data-k="nomB" value="'+esc(b.nomB)+'"></div>' +
        '</div>' +
        '<div class="br-scores" style="margin-top:10px;">' +
          '<div class="br-champ"><label>Score Brunoy</label><input data-i="'+i+'" data-k="sn" value="'+esc(b.sn)+'" inputmode="numeric" maxlength="2"></div>' +
          '<div class="tiret">-</div>' +
          '<div class="br-champ"><label>Score adverse</label><input data-i="'+i+'" data-k="sa" value="'+esc(b.sa)+'" inputmode="numeric" maxlength="2"></div>' +
        '</div>' +
        '<div class="br-grid" style="margin-top:10px;">' +
          '<div class="br-champ"><label>Équipe adverse</label><input data-i="'+i+'" data-k="nomA" value="'+esc(b.nomA)+'"></div>' +
          '<div class="br-champ"><label>Division adverse</label><input data-i="'+i+'" data-k="divA" value="'+esc(b.divA)+'" maxlength="4"></div>' +
        '</div>' +
        '<div class="br-dep">' +
          '<label>En cas d\'\u00e9galit\u00e9, qui gagne le d\u00e9partage ?' +
          '<select data-i="'+i+'" data-k="dep">' +
            '<option value="" '+(b.dep===''?'selected':'')+'>— (pas d\'\u00e9galit\u00e9)</option>' +
            '<option value="B" '+(b.dep==='B'?'selected':'')+'>Brunoy (+)</option>' +
            '<option value="A" '+(b.dep==='A'?'selected':'')+'>Adversaire (+)</option>' +
          '</select></label>' +
        '</div>' +
        '<div class="br-mf"><span>Genre :</span>' +
          '<button data-mf="'+i+'" data-g="M" class="'+(b.genre==='M'?'actif':'')+'">Masculin</button>' +
          '<button data-mf="'+i+'" data-g="F" class="'+(b.genre==='F'?'actif':'')+'">Féminin</button>' +
        '</div>';
      box.appendChild(c);
    });

    box.querySelectorAll('input[data-k], select[data-k]').forEach(el=>{
      el.addEventListener('input', ()=>{
        const i=+el.dataset.i, k=el.dataset.k;
        barrages[i][k] = el.value;
        dessiner();
      });
    });
    box.querySelectorAll('[data-mf]').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        barrages[+btn.dataset.mf].genre = btn.dataset.g;
        rendreForm(); dessiner();
      });
    });
    box.querySelectorAll('[data-suppr]').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        barrages.splice(+btn.dataset.suppr, 1);
        rendreForm(); dessiner();
      });
    });
    document.getElementById('btn-ajouter').disabled = barrages.length >= MAX;
  }

  function esc(s){ return window.ReseauxCommun.escapeHtml(s); }

  function ajouter() {
    if (barrages.length >= MAX) return;
    barrages.push({ divB:'D1', nomB:'BRUNOY X', sn:0, sa:0, dep:'', nomA:'ADVERSAIRE', divA:'D2', genre:'M' });
    rendreForm(); dessiner();
  }

  function telecharger() {
    ReseauxCommun.telechargerCanvas(canvas, 'Barrage.png');
  }

  function init() {
    document.getElementById('btn-ajouter').addEventListener('click', ajouter);
    document.getElementById('btn-telecharger').addEventListener('click', telecharger);
    rendreForm();
    ReseauxCommun.auChargementPolices(['86px Anton', "700 34px 'Barlow Condensed'"], dessiner);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();