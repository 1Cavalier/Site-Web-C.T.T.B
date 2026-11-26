// admin/JS/textes_boutique.js
// Onglets, brouillon en session (aperçu live), éditeur d'articles avec
// blocs dynamiques (tailles / tableau / texte) et images, sauvegarde
// finale groupée confirmée par mot de passe. Rien n'est écrit en base
// avant "Enregistrer toutes les modifications".

const AJAX = 'textes_boutique.php';

// État local accumulé : c'est ce qui est envoyé à chaque "brouillon"/"appliquer"
const textesState = {};

// Pré-remplissage avec les valeurs actuellement affichées dans les champs
document.querySelectorAll('.cr-champ[data-cle]').forEach(champ => {
  const cle   = champ.dataset.cle;
  const input = champ.querySelector('input, textarea');
  if (input) textesState[cle] = input.value;
});

let articlesState = JSON.parse(JSON.stringify(window.ARTICLES_INIT || []));
textesState['boutique_articles_json'] = JSON.stringify(articlesState);

let paiementLignesState = JSON.parse(JSON.stringify(window.PAIEMENT_LIGNES_INIT || []));
textesState['boutique_paiement_liste_json'] = JSON.stringify(paiementLignesState);

// toast() : fournie globalement par admin/JS/admin_commun.js

// ----------------------------------------------------------------
// Onglets
// ----------------------------------------------------------------
document.querySelectorAll('.cr-onglet').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.cr-onglet').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.cr-panneau').forEach(p => p.hidden = true);
    btn.classList.add('active');
    document.getElementById(btn.dataset.cible).hidden = false;
    if (btn.dataset.cible === 'onglet-paiement' && typeof rendrePaiementLignes === 'function') {
      rendrePaiementLignes();
    }
  });
});

// ----------------------------------------------------------------
// Brouillon (envoi de tout textesState, rafraîchit l'aperçu)
// ----------------------------------------------------------------
function envoyerBrouillon(callback) {
  const fd = new FormData();
  fd.append('action', 'brouillon');
  fd.append('textes', JSON.stringify(textesState));

  fetch(AJAX, { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) { toast(data.msg || 'Erreur', 'err'); return; }
      rafraichirApercu();
      if (callback) callback();
    })
    .catch(() => toast('Erreur réseau', 'err'));
}

function rafraichirApercu() {
  const iframe = document.getElementById('apercu-boutique');
  iframe.src = window.SITE_URL + '/boutique.php?apercu=1&brouillon=1&t=' + Date.now();
}

document.getElementById('btn-refresh-apercu').addEventListener('click', rafraichirApercu);

// ----------------------------------------------------------------
// Champs simples (onglets Introduction / Paiement)
// ----------------------------------------------------------------
document.querySelectorAll('[data-action="valider-texte"]').forEach(btn => {
  btn.addEventListener('click', () => {
    const cle    = btn.dataset.cle;
    const source = document.getElementById(btn.dataset.source);
    textesState[cle] = source.value;
    envoyerBrouillon(() => toast('Champ validé'));
  });
});

// ----------------------------------------------------------------
// Articles — rendu de la liste
// ----------------------------------------------------------------
const conteneurArticles = document.getElementById('ab-articles');

function rendreArticles() {
  conteneurArticles.innerHTML = '';

  articlesState.forEach((article, index) => {
    const carte = document.createElement('div');
    carte.className = 'cr-carte-groupe cr-carte-article';

    carte.innerHTML = `
      <div class="cr-carte-groupe-entete cr-carte-label-row">
        <input type="text" class="cr-input-titre-carte ab-champ-nom" placeholder="Nom de l'article" value="${echapper(article.nom || '')}">
        <button class="ed-btn-del-carte" type="button" title="Supprimer cet article">&#10005;</button>
      </div>

      <div class="ab-ligne-champs">
        <div class="form-groupe">
          <label>Libellé court <small>(ex. « Maillot »)</small></label>
          <input type="text" class="ab-champ-label-court" value="${echapper(article.label_court || '')}">
        </div>
        <div class="form-groupe form-groupe--etroit">
          <label>Prix (€)</label>
          <input type="text" class="ab-champ-prix" value="${echapper(String(article.prix ?? 0).replace('.', ','))}">
        </div>
        <div class="form-groupe form-groupe--etroit">
          <label>Ordre</label>
          <input type="number" class="ab-champ-ordre" value="${article.ordre ?? 0}">
        </div>
      </div>

      <div class="form-groupe">
        <label>Lien HelloAsso <small>(optionnel)</small></label>
        <input type="url" class="ab-champ-lien" value="${echapper(article.lien_helloasso || '')}" placeholder="https://www.helloasso.com/...">
      </div>

      <div class="form-groupe">
        <label>Images <small>(jusqu'à 4, la 1ère est l'image principale)</small></label>
        <div class="ab-images"></div>
      </div>

      <div class="form-groupe">
        <label>Blocs de contenu</label>
        <div class="ab-blocs"></div>
        <div class="ab-ajout-bloc">
          <button type="button" class="btn-outline btn-petit" data-ajouter-bloc="tailles">+ Liste de tailles</button>
          <button type="button" class="btn-outline btn-petit" data-ajouter-bloc="tableau">+ Tableau caractéristiques</button>
          <button type="button" class="btn-outline btn-petit" data-ajouter-bloc="texte">+ Paragraphe libre</button>
        </div>
      </div>
    `;

    carte.querySelector('.ab-champ-nom').addEventListener('input', e => { article.nom = e.target.value; });
    carte.querySelector('.ab-champ-label-court').addEventListener('input', e => { article.label_court = e.target.value; });
    carte.querySelector('.ab-champ-prix').addEventListener('input', e => { article.prix = parseFloat(e.target.value.replace(',', '.')) || 0; });
    carte.querySelector('.ab-champ-ordre').addEventListener('input', e => { article.ordre = parseInt(e.target.value, 10) || 0; });
    carte.querySelector('.ab-champ-lien').addEventListener('input', e => { article.lien_helloasso = e.target.value; });

    carte.querySelector('.ed-btn-del-carte').addEventListener('click', () => {
      if (!confirm('Supprimer cet article ?')) return;
      (article.images || []).forEach(img => supprimerFichier(img));
      articlesState.splice(index, 1);
      rendreArticles();
    });

    rendreImages(carte.querySelector('.ab-images'), article);
    rendreBlocs(carte.querySelector('.ab-blocs'), article);

    carte.querySelectorAll('[data-ajouter-bloc]').forEach(btn => {
      btn.addEventListener('click', () => {
        const type = btn.dataset.ajouterBloc;
        let nouveauBloc;
        if (type === 'tailles') nouveauBloc = { type: 'tailles', titre: 'Liste de tailles disponibles', valeurs: [] };
        if (type === 'tableau') nouveauBloc = { type: 'tableau', lignes: [] };
        if (type === 'texte')   nouveauBloc = { type: 'texte', contenu: '' };
        article.blocs = article.blocs || [];
        article.blocs.push(nouveauBloc);
        rendreBlocs(carte.querySelector('.ab-blocs'), article);
      });
    });

    conteneurArticles.appendChild(carte);
  });
}

// ----------------------------------------------------------------
// Images (jusqu'à 4 slots par article)
// ----------------------------------------------------------------
function rendreImages(conteneur, article) {
  conteneur.innerHTML = '';
  article.images = article.images || [];

  const nbSlots = Math.min(Math.max(article.images.length + (article.images.length < 4 ? 1 : 0), 1), 4);

  for (let i = 0; i < nbSlots; i++) {
    const chemin = article.images[i] || '';
    const slot = document.createElement('div');
    slot.className = 'ab-image-slot' + (chemin ? '' : ' ab-image-slot--vide');

    if (chemin) {
      slot.innerHTML = `<img src="${window.CHEMIN_SITE}${chemin}" alt=""><button type="button" class="ab-image-retirer">&times;</button>`;
      slot.querySelector('.ab-image-retirer').addEventListener('click', (e) => {
        e.stopPropagation();
        if (!confirm('Retirer cette image ?')) return;
        supprimerFichier(chemin);
        article.images.splice(i, 1);
        rendreImages(conteneur, article);
      });
    } else {
      slot.innerHTML = `<span class="ab-image-plus">+</span><input type="file" accept=".jpg,.jpeg,.png,.webp,.avif" hidden>`;
      const input = slot.querySelector('input');
      slot.addEventListener('click', () => input.click());
      input.addEventListener('change', () => {
        if (input.files[0]) uploaderImage(input.files[0], article, i, conteneur);
      });
    }
    conteneur.appendChild(slot);
  }
}

function uploaderImage(fichier, article, index, conteneur) {
  const fd = new FormData();
  fd.append('action', 'upload_image');
  fd.append('image', fichier);

  toast("Envoi de l'image...", 'info');
  fetch(AJAX, { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) { toast(data.msg || 'Erreur upload', 'err'); return; }
      article.images[index] = data.chemin;
      rendreImages(conteneur, article);
      toast('Image ajoutée');
    })
    .catch(() => toast('Erreur réseau', 'err'));
}

function supprimerFichier(chemin) {
  if (!chemin) return;
  const fd = new FormData();
  fd.append('action', 'supprimer_image');
  fd.append('chemin', chemin);
  fetch(AJAX, { method: 'POST', body: fd });
}

// ----------------------------------------------------------------
// Blocs de contenu (tailles / tableau / texte)
// ----------------------------------------------------------------
function rendreBlocs(conteneur, article) {
  conteneur.innerHTML = '';
  article.blocs = article.blocs || [];

  article.blocs.forEach((bloc, index) => {
    const carteBloc = document.createElement('div');
    carteBloc.className = 'ab-bloc';

    const entete = document.createElement('div');
    entete.className = 'ab-bloc-entete';
    entete.innerHTML = `
      <span class="ab-bloc-type">${libelleType(bloc.type)}</span>
      <span class="ab-bloc-actions">
        <button type="button" class="ab-bloc-btn" data-monter title="Monter">↑</button>
        <button type="button" class="ab-bloc-btn" data-descendre title="Descendre">↓</button>
        <button type="button" class="ab-bloc-btn ab-bloc-btn--del" data-retirer title="Retirer">&times;</button>
      </span>
    `;
    entete.querySelector('[data-monter]').addEventListener('click', () => {
      if (index === 0) return;
      [article.blocs[index - 1], article.blocs[index]] = [article.blocs[index], article.blocs[index - 1]];
      rendreBlocs(conteneur, article);
    });
    entete.querySelector('[data-descendre]').addEventListener('click', () => {
      if (index === article.blocs.length - 1) return;
      [article.blocs[index + 1], article.blocs[index]] = [article.blocs[index], article.blocs[index + 1]];
      rendreBlocs(conteneur, article);
    });
    entete.querySelector('[data-retirer]').addEventListener('click', () => {
      article.blocs.splice(index, 1);
      rendreBlocs(conteneur, article);
    });
    carteBloc.appendChild(entete);

    const corps = document.createElement('div');
    corps.className = 'ab-bloc-corps';

    if (bloc.type === 'tailles') {
      corps.innerHTML = `
        <input type="text" class="ab-bloc-titre" placeholder="Titre (ex. Liste de tailles disponibles)" value="${echapper(bloc.titre || '')}">
        <div class="ab-tailles-liste"></div>
        <button type="button" class="btn-outline btn-petit" data-ajouter-taille>+ Taille</button>
      `;
      corps.querySelector('.ab-bloc-titre').addEventListener('input', e => { bloc.titre = e.target.value; });

      const listeTailles = corps.querySelector('.ab-tailles-liste');
      const rendreTailles = () => {
        listeTailles.innerHTML = '';
        bloc.valeurs.forEach((val, i) => {
          const chip = document.createElement('span');
          chip.className = 'ab-chip';
          chip.innerHTML = `<input type="text" value="${echapper(val)}" size="4"><button type="button">&times;</button>`;
          chip.querySelector('input').addEventListener('input', e => { bloc.valeurs[i] = e.target.value; });
          chip.querySelector('button').addEventListener('click', () => { bloc.valeurs.splice(i, 1); rendreTailles(); });
          listeTailles.appendChild(chip);
        });
      };
      rendreTailles();
      corps.querySelector('[data-ajouter-taille]').addEventListener('click', () => { bloc.valeurs.push(''); rendreTailles(); });
    }

    if (bloc.type === 'tableau') {
      corps.innerHTML = `<div class="ab-tableau-lignes"></div><button type="button" class="btn-outline btn-petit" data-ajouter-ligne>+ Ligne</button>`;
      const listeLignes = corps.querySelector('.ab-tableau-lignes');
      const rendreLignes = () => {
        listeLignes.innerHTML = '';
        bloc.lignes.forEach((ligne, i) => {
          const row = document.createElement('div');
          row.className = 'ab-tableau-ligne';
          row.innerHTML = `
            <input type="text" placeholder="Label (ex. Manche)" value="${echapper(ligne.label || '')}">
            <input type="text" placeholder="Valeur (ex. Concave)" value="${echapper(ligne.valeur || '')}">
            <button type="button">&times;</button>
          `;
          const [inputLabel, inputValeur] = row.querySelectorAll('input');
          inputLabel.addEventListener('input', e => { ligne.label = e.target.value; });
          inputValeur.addEventListener('input', e => { ligne.valeur = e.target.value; });
          row.querySelector('button').addEventListener('click', () => { bloc.lignes.splice(i, 1); rendreLignes(); });
          listeLignes.appendChild(row);
        });
      };
      rendreLignes();
      corps.querySelector('[data-ajouter-ligne]').addEventListener('click', () => { bloc.lignes.push({ label: '', valeur: '' }); rendreLignes(); });
    }

    if (bloc.type === 'texte') {
      corps.innerHTML = `<textarea rows="3" placeholder="Texte libre...">${echapper(bloc.contenu || '')}</textarea>`;
      corps.querySelector('textarea').addEventListener('input', e => { bloc.contenu = e.target.value; });
    }

    carteBloc.appendChild(corps);
    conteneur.appendChild(carteBloc);
  });
}

function libelleType(type) {
  if (type === 'tailles') return 'Liste de tailles';
  if (type === 'tableau') return 'Tableau de caractéristiques';
  if (type === 'texte')   return 'Paragraphe libre';
  return type;
}

function echapper(str) {
  return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

document.getElementById('ab-btn-ajouter-article').addEventListener('click', () => {
  articlesState.push({
    nom: '', label_court: '', prix: 0, ordre: articlesState.length + 1,
    lien_helloasso: '', images: [], blocs: [],
  });
  rendreArticles();
});

document.getElementById('ab-btn-valider-articles').addEventListener('click', () => {
  textesState['boutique_articles_json'] = JSON.stringify(articlesState);
  envoyerBrouillon(() => toast('Articles validés'));
});

rendreArticles();

// ----------------------------------------------------------------
// Lignes de paiement (texte libre + lien optionnel)
// ----------------------------------------------------------------
const conteneurPaiementLignes = document.getElementById('ab-paiement-lignes');

function rendrePaiementLignes() {
  conteneurPaiementLignes.innerHTML = '';

  // Liens déjà connus (ceux enregistrés sur les articles), pour le menu déroulant
  const liensConnus = articlesState
    .filter(a => a.lien_helloasso && a.lien_helloasso.trim() !== '')
    .map(a => ({ label: a.nom || a.label_court || 'Article', url: a.lien_helloasso.trim() }));

  paiementLignesState.forEach((ligne, index) => {
    const row = document.createElement('div');
    row.className = 'ab-paiement-ligne';

    const estConnu = liensConnus.some(l => l.url === ligne.lien_url);
    const estPersonnalise = !!ligne.lien_url && !estConnu;

    let optionsHtml = '<option value="">— Aucun lien —</option>';
    liensConnus.forEach(l => {
      const selected = ligne.lien_url === l.url ? ' selected' : '';
      optionsHtml += `<option value="${echapper(l.url)}"${selected}>${echapper(l.label)} (${echapper(l.url)})</option>`;
    });
    optionsHtml += `<option value="__custom__"${estPersonnalise ? ' selected' : ''}>Personnalisé (saisir une URL)…</option>`;

    row.innerHTML = `
      <textarea class="ab-pl-texte" rows="2" placeholder="Texte de la ligne (ex. Maillot : Paiement par chèque...)">${echapper(ligne.texte || '')}</textarea>
      <div class="ab-pl-lien-row">
        <select class="ab-pl-lien-select">${optionsHtml}</select>
        <input type="text" class="ab-pl-lien-texte" placeholder="Texte du lien (ex. cliquer ici !)" value="${echapper(ligne.lien_texte || '')}">
      </div>
      <input type="url" class="ab-pl-lien-url-custom" placeholder="URL personnalisée" value="${echapper(estPersonnalise ? ligne.lien_url : '')}" ${estPersonnalise ? '' : 'hidden'}>
      <button type="button" class="ab-bloc-btn ab-bloc-btn--del" title="Supprimer cette ligne">&times;</button>
    `;

    const selectLien   = row.querySelector('.ab-pl-lien-select');
    const inputCustom  = row.querySelector('.ab-pl-lien-url-custom');

    row.querySelector('.ab-pl-texte').addEventListener('input', e => { ligne.texte = e.target.value; });
    row.querySelector('.ab-pl-lien-texte').addEventListener('input', e => { ligne.lien_texte = e.target.value; });

    selectLien.addEventListener('change', () => {
      if (selectLien.value === '__custom__') {
        inputCustom.hidden = false;
        inputCustom.value = '';
        ligne.lien_url = '';
        inputCustom.focus();
      } else {
        inputCustom.hidden = true;
        ligne.lien_url = selectLien.value;
      }
    });

    inputCustom.addEventListener('input', e => { ligne.lien_url = e.target.value; });

    row.querySelector('button').addEventListener('click', () => {
      paiementLignesState.splice(index, 1);
      rendrePaiementLignes();
    });
    conteneurPaiementLignes.appendChild(row);
  });
}

document.getElementById('ab-btn-ajouter-ligne-paiement').addEventListener('click', () => {
  paiementLignesState.push({ texte: '', lien_texte: 'cliquer ici !', lien_url: '' });
  rendrePaiementLignes();
});

document.getElementById('ab-btn-valider-paiement-lignes').addEventListener('click', () => {
  textesState['boutique_paiement_liste_json'] = JSON.stringify(paiementLignesState);
  envoyerBrouillon(() => toast('Lignes de paiement validées'));
});

rendrePaiementLignes();

// ----------------------------------------------------------------
// Sauvegarde finale (modale mot de passe) — voir admin/JS/admin_commun.js
// ----------------------------------------------------------------
document.getElementById('btn-enregistrer-tout').addEventListener('click', () => {
  // S'assure que les articles et lignes de paiement en cours d'édition sont bien dans textesState
  textesState['boutique_articles_json'] = JSON.stringify(articlesState);
  textesState['boutique_paiement_liste_json'] = JSON.stringify(paiementLignesState);

  demanderMotDePasse(async (mdp) => {
    const fd = new FormData();
    fd.append('action', 'appliquer');
    fd.append('mdp_confirm', mdp);
    fd.append('textes', JSON.stringify(textesState));

    const data = await (await fetch(AJAX, { method: 'POST', body: fd })).json();

    if (!data.ok) {
      if ((data.msg || '').includes('Mot de passe')) return false;
      toast(data.msg || 'Erreur lors de la sauvegarde.', 'err');
      return true;
    }

    toast('Modifications enregistrées');
    rafraichirApercu();
    return true;
  });
});