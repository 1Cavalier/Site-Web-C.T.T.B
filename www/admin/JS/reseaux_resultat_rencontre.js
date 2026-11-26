/* reseaux_resultat_rencontre.js — générateur Résultat rencontre */
/* ===== Visuel « Résultat rencontre » ===== */
(function () {
  'use strict';
  const S = 1080;
  const canvas = document.getElementById('rr-canvas');
  const ctx = canvas.getContext('2d');

  const COUL = {
    vert:  '#3cd26e', rouge: '#eb4646', jaune: '#f0cd3c',
    gris:  '#96a0af', blanc: '#f0f4ff'
  };
  const BLANC='#f0f4ff', JAUNE='#f0cd3c', ADV='#b4c3dc';

  let lignesData = [];  // résultats de la journée, avec genre modifiable

  /* ---------- couleurs d'une ligne : [Brunoy, Adverse] ----------
     statut (table competition_resultats) : joue | forfait_adversaire |
     forfait_nous — forfait = gris, statut inattendu = blanc. */
  function couleursLigne(l) {
    if (l.statut === 'forfait_adversaire' || l.statut === 'forfait_nous') return [COUL.gris, COUL.gris];
    if (l.statut !== 'joue' || l.scoreNous == null || l.scoreAdv == null) return [COUL.blanc, COUL.blanc];
    if (l.scoreNous > l.scoreAdv) return [COUL.vert, COUL.rouge];
    if (l.scoreNous < l.scoreAdv) return [COUL.rouge, COUL.vert];
    return [COUL.jaune, COUL.jaune];
  }
  // couleur "principale" (côté Brunoy) pour barre + division + pastille liste
  function couleurLigne(l) { return couleursLigne(l)[0]; }

  /* Score affichable : forfait sans score saisi → "F" pour l'équipe forfait, "–" sinon */
  function scoreTxt(l, cote) {
    const v = cote === 'nous' ? l.scoreNous : l.scoreAdv;
    if (v != null) return String(v);
    const forfaitDeCeCote = (cote === 'nous' && l.statut === 'forfait_nous')
                         || (cote === 'adv' && l.statut === 'forfait_adversaire');
    return forfaitDeCeCote ? 'F' : '–';
  }

  function libelleStatut(l) {
    if (l.statut === 'forfait_adversaire') return 'Forfait adverse';
    if (l.statut === 'forfait_nous')       return 'Forfait Brunoy';
    return '';
  }

  /* ---------- rendu principal ---------- */
  function dessiner() {
    window.ReseauxCommun.fondInstagram(ctx, S);
    ctx.textAlign='center'; ctx.textBaseline='middle';

    // Titre
    let ts = fit('CHAMPIONNAT PAR ÉQUIPE', 880, 64, 30, 'Anton');
    ctx.font = ts + 'px Anton'; ctx.fillStyle = BLANC;
    ctx.fillText('CHAMPIONNAT PAR ÉQUIPE', S/2, 80);

    // Sous-titre journée/phase
    const ph = document.getElementById('rr-phase').value;
    const jo = document.getElementById('rr-journee').value;
    ctx.font = "700 30px 'Barlow Condensed'"; ctx.fillStyle = JAUNE;
    ctx.fillText('JOURNÉE ' + jo + '  ·  PHASE ' + ph, S/2, 134);
    ctx.strokeStyle = JAUNE; ctx.lineWidth = 3;
    ctx.beginPath(); ctx.moveTo(S/2-110,160); ctx.lineTo(S/2+110,160); ctx.stroke();

    if (!lignesData.length) {
      ctx.font = "500 30px 'Barlow Condensed'"; ctx.fillStyle = '#7a90b5';
      ctx.fillText('Aucun résultat pour cette journée', S/2, S/2);
      hashtags();
      return;
    }

    const masc = lignesData.filter(l=>l.genre==='M');
    const fem  = lignesData.filter(l=>l.genre==='F');
    const nb = masc.length + fem.length;

    // Espacement vertical adaptatif
    const zoneHaut = 250, zoneBas = S - 95, inter = 40;
    const nbEntetes = (masc.length?1:0) + (fem.length?1:0);
    const pas = Math.min(96, Math.max(58,
        Math.floor((zoneBas - zoneHaut - inter - nbEntetes*40) / Math.max(1, nb))));

    let y = zoneHaut;
    if (masc.length) {
      entete('MASCULIN', '#96b0d2', y); y += Math.round(pas*0.8);
      masc.forEach(l=>{ ligne(l, y, pas); y += pas; });
      y += inter/2;
    }
    if (fem.length) {
      entete('FÉMININ', '#5aa0d2', y); y += Math.round(pas*0.8);
      fem.forEach(l=>{ ligne(l, y, pas); y += pas; });
    }

    hashtags();
  }

  function hashtags() {
    ctx.font = "500 24px 'Barlow Condensed'"; ctx.fillStyle = '#7890b5';
    ctx.textAlign='center'; ctx.textBaseline='middle';
    ctx.fillText('#CTTBrunoy · #TennisDeTable · #Brunoy · #ChampionnatParEquipe', S/2, S-45);
  }

  // Colonnes (calées pour tenir dans le cadre)
  const X_TIRET=S/2, DECAL_SCORE=26, X_DIV=180, X_BARRE=150, X_ADV=S/2+150, ADV_MAXW=280;

  function entete(titre, couleur, y) {
    ctx.font = "700 28px 'Barlow Condensed'"; ctx.fillStyle = couleur; ctx.textAlign='center'; ctx.textBaseline='middle';
    ctx.fillText(titre, X_TIRET, y);
    const tw = ctx.measureText(titre).width;
    ctx.strokeStyle = 'rgba(80,110,160,0.6)'; ctx.lineWidth = 2;
    ctx.beginPath(); ctx.moveTo(X_TIRET-tw/2-120,y); ctx.lineTo(X_TIRET-tw/2-25,y); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(X_TIRET+tw/2+25,y); ctx.lineTo(X_TIRET+tw/2+120,y); ctx.stroke();
  }

  function ligne(l, y, h) {
    const [cb, ca] = couleursLigne(l);
    const hh = Math.min(Math.floor(h/2)-6, 34);
    // barre couleur (côté Brunoy)
    ctx.fillStyle = cb; roundRect(X_BARRE, y-hh, 9, hh*2, 4); ctx.fill();
    // pastille division
    ctx.fillStyle = 'rgba(0,0,0,0.42)'; roundRect(X_DIV, y-33, 62, 66, 9); ctx.fill();
    ctx.font = "700 28px 'Barlow Condensed'"; ctx.fillStyle = cb; ctx.textAlign='center'; ctx.textBaseline='middle';
    ctx.fillText(l.division || '—', X_DIV+31, y);
    // nom Brunoy (Anton), juste après la pastille
    ctx.font = "44px Anton"; ctx.fillStyle = BLANC; ctx.textAlign='left';
    ctx.fillText(l.nom, X_DIV+82, y);
    // tiret centré sur l'axe + scores de part et d'autre
    ctx.font = "50px Anton"; ctx.fillStyle = '#d2dceb'; ctx.textAlign='center';
    ctx.fillText('-', X_TIRET, y);
    ctx.font = "56px Anton";
    ctx.textAlign='right'; ctx.fillStyle = cb; ctx.fillText(scoreTxt(l, 'nous'), X_TIRET-DECAL_SCORE, y);
    ctx.textAlign='left';  ctx.fillStyle = ca; ctx.fillText(scoreTxt(l, 'adv'),  X_TIRET+DECAL_SCORE, y);
    // adversaire en Anton, auto-shrink
    let sa = 44;
    ctx.font = sa+"px Anton";
    while (ctx.measureText(l.adversaire).width > ADV_MAXW && sa > 24) { sa-=2; ctx.font=sa+"px Anton"; }
    ctx.fillStyle = BLANC; ctx.textAlign='left';
    ctx.fillText(l.adversaire, X_ADV, y);
  }

  function roundRect(x,y,w,h,r){ window.ReseauxCommun.roundRect(ctx,x,y,w,h,r); }
  function fit(t,maxW,smax,smin,fam){ let s=smax; while(s>smin){ ctx.font=s+'px '+fam; if(ctx.measureText(t).width<=maxW) return s; s-=2; } return smin; }

  /* ---------- chargement des résultats (AJAX) ---------- */
  function chargerResultats() {
    const phase = document.getElementById('rr-phase').value;
    const journee = document.getElementById('rr-journee').value;
    if (!phase || !journee) return;
    fetch(SITE_URL + '/admin/reseaux_resultat_rencontre.php?action=resultats&phase=' + phase + '&journee=' + journee)
      .then(r=>r.json())
      .then(data=>{
        lignesData = data.ok ? data.lignes : [];
        rendreListe();
        document.getElementById('btn-telecharger').disabled = lignesData.length === 0;
        dessiner();
      })
      .catch(()=>{ lignesData=[]; rendreListe(); dessiner(); });
  }

  /* ---------- liste éditable (toggle M/F) ---------- */
  function rendreListe() {
    const box = document.getElementById('rr-lignes');
    box.innerHTML = '';
    if (!lignesData.length) {
      box.innerHTML = '<div class="rr-vide">Aucun résultat joué pour cette journée.</div>';
      return;
    }
    lignesData.forEach((l, i) => {
      const c = couleurLigne(l); // déjà une couleur hexadécimale
      const row = document.createElement('div');
      row.className = 'rr-ligne';
      row.innerHTML =
        '<span class="rr-pastille-coul" style="background:'+c+'"></span>' +
        '<div class="rr-info"><strong>'+escapeHtml(l.division)+' · '+escapeHtml(l.nom)+'</strong>' +
        '<span>'+scoreTxt(l,'nous')+' – '+scoreTxt(l,'adv')+'  vs  '+escapeHtml(l.adversaire)+
        (libelleStatut(l) ? '  ('+libelleStatut(l)+')' : '')+'</span></div>' +
        '<div class="rr-mf">' +
        '<button data-i="'+i+'" data-g="M" class="'+(l.genre==='M'?'actif':'')+'">M</button>' +
        '<button data-i="'+i+'" data-g="F" class="'+(l.genre==='F'?'actif':'')+'">F</button>' +
        '</div>';
      box.appendChild(row);
    });
    box.querySelectorAll('.rr-mf button').forEach(b=>{
      b.addEventListener('click', ()=>{
        lignesData[+b.dataset.i].genre = b.dataset.g;
        rendreListe(); dessiner();
      });
    });
  }

  function escapeHtml(s){ return window.ReseauxCommun.escapeHtml(s); }

  /* ---------- sélecteurs phase/journée ---------- */
  function initSelecteurs() {
    const selP = document.getElementById('rr-phase');
    const phases = Object.keys(window.JOURNEES_PAR_PHASE).sort();
    if (!phases.length) { selP.innerHTML = '<option>—</option>'; return; }
    selP.innerHTML = phases.map(p=>'<option value="'+p+'">Phase '+p+'</option>').join('');
    majJournees();
    selP.addEventListener('change', ()=>{ majJournees(); chargerResultats(); });
    document.getElementById('rr-journee').addEventListener('change', chargerResultats);
  }
  function majJournees() {
    const p = document.getElementById('rr-phase').value;
    const selJ = document.getElementById('rr-journee');
    const js = (window.JOURNEES_PAR_PHASE[p] || []);
    selJ.innerHTML = js.map(j=>'<option value="'+j+'">J'+j+'</option>').join('');
  }

  function telecharger() {
    const p=document.getElementById('rr-phase').value, j=document.getElementById('rr-journee').value;
    ReseauxCommun.telechargerCanvas(canvas, 'Resultats_Phase'+p+'_J'+j+'.png');
  }

  function init() {
    initSelecteurs();
    document.getElementById('btn-telecharger').addEventListener('click', telecharger);
    const start = ()=>{ chargerResultats(); };
    ReseauxCommun.auChargementPolices(['60px Anton', "700 40px 'Barlow Condensed'"], start);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();