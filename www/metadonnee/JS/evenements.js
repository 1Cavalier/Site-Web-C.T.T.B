// metadonnee/JS/evenements.js
// Page publique Événements — bloc "Dernières actualités".
// Toutes les annonces sont déjà présentes en HTML (liste) et en JSON
// (window.ANNONCES) : aucun rechargement de page, tout se joue en JS.

(function () {
  'use strict';

  const liste       = document.getElementById('annonces-liste');
  const detailCol    = document.getElementById('annonces-detail');
  const filtreSelect = document.getElementById('annonces-filtre-categorie');
  const annonces      = window.ANNONCES || [];

  const annoncesDisponibles = liste && detailCol && annonces.length > 0;

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str == null ? '' : String(str);
    return div.innerHTML;
  }

  function paragraphesHtml(contenu) {
    return String(contenu || '')
      .split(/\n\s*\n/)
      .filter(function (p) { return p.trim() !== ''; })
      .map(function (p) { return '<p>' + escapeHtml(p).replace(/\n/g, '<br>') + '</p>'; })
      .join('');
  }

  function tableauHtml(tableau) {
    if (!tableau || !Array.isArray(tableau) || tableau.length === 0) return '';
    let html = '<div class="annonce-detail-tableau-wrap"><table class="annonce-detail-tableau">';
    tableau.forEach(function (ligne) {
      html += '<tr>';
      (ligne || []).forEach(function (cellule) {
        html += '<td>' + escapeHtml(cellule) + '</td>';
      });
      html += '</tr>';
    });
    html += '</table></div>';
    return html;
  }

  function blocsHtml(blocs) {
    return (blocs || []).map(function (bloc) {
      if (bloc.type === 'texte') {
        return '<div class="annonce-detail-contenu">' + paragraphesHtml(bloc.contenu) + '</div>';
      }
      if (bloc.type === 'tableau') {
        return tableauHtml(bloc.contenu);
      }
      if (bloc.type === 'lien') {
        const libelle = bloc.legende ? escapeHtml(bloc.legende) : 'En savoir plus';
        return '<a class="btn btn-outline annonce-detail-lien" href="' + escapeHtml(bloc.contenu) + '" target="_blank" rel="noopener">' + libelle + '</a>';
      }
      return '';
    }).join('');
  }

  function afficherDetail(index) {
    const an = annonces[index];
    if (!an) return;

    let html = '';
    html += '<span class="annonce-detail-badge" style="background-color:' + an.catCouleur + '1a; color:' + an.catCouleur + ';">'
          + escapeHtml(an.catLabel) + '</span>';
    if (an.image) {
      html += '<img class="annonce-detail-image" src="' + escapeHtml(an.image) + '" alt="">';
    }
    html += '<h3 class="annonce-detail-titre">' + escapeHtml(an.titre) + '</h3>';
    html += blocsHtml(an.blocs);

    detailCol.innerHTML = html;
  }

  function activerItem(item) {
    liste.querySelectorAll('.annonce-item').forEach(function (el) {
      el.classList.remove('active');
      el.setAttribute('aria-pressed', 'false');
    });
    item.classList.add('active');
    item.setAttribute('aria-pressed', 'true');
    afficherDetail(parseInt(item.dataset.index, 10));
  }

  if (annoncesDisponibles) {
    liste.addEventListener('click', function (e) {
      const item = e.target.closest('.annonce-item');
      if (!item) return;
      activerItem(item);
    });

    if (filtreSelect) {
      filtreSelect.addEventListener('change', function () {
        const valeur = filtreSelect.value;
        const items = Array.from(liste.querySelectorAll('.annonce-item'));
        let premierVisible = null;

        items.forEach(function (item) {
          const correspond = valeur === '' || item.dataset.categorie === valeur;
          item.classList.toggle('annonce-item--masquee', !correspond);
          if (correspond && !premierVisible) {
            premierVisible = item;
          }
        });

        // Si l'annonce actuellement affichée disparaît du filtre, on bascule
        // automatiquement sur la première annonce visible restante.
        const actif = liste.querySelector('.annonce-item.active');
        const actifMasque = actif && actif.classList.contains('annonce-item--masquee');
        if ((!actif || actifMasque) && premierVisible) {
          activerItem(premierVisible);
        }
      });
    }

    // Affichage initial : la première annonce (la plus récente) est déjà
    // marquée "active" côté PHP, on affiche simplement son détail.
    afficherDetail(0);
  }

  // --- Bloc "Nos articles" : filtre catégorie ----------------------
  // Pagination SQL oblige, le plus simple et le plus fiable est de
  // recharger la page avec le filtre en paramètre d'URL (reset propre
  // de l'offset), plutôt que de re-simuler la pagination en JS.
  const filtreArticles = document.getElementById('articles-filtre-categorie');
  const ARTICLES_PAR_LOT = window.ARTICLES_PAR_LOT || 4; // repli si jamais non exposé
  if (filtreArticles) {
    filtreArticles.addEventListener('change', function () {
      const params = new URLSearchParams(window.location.search);
      if (filtreArticles.value) {
        params.set('categorie', filtreArticles.value);
      } else {
        params.delete('categorie');
      }
      window.location.href = 'evenements.php?' + params.toString() + '#nos-articles';
    });
  }

  // --- Bloc "Nos articles" : bouton "En voir plus" (chargement AJAX,
  // 4 articles supplémentaires à chaque clic, dans la catégorie
  // actuellement filtrée) -------------------------------------------
  const grilleArticles = document.getElementById('articles-grille');
  const boutonVoirPlus = document.getElementById('articles-voir-plus');

  if (boutonVoirPlus && grilleArticles) {
    boutonVoirPlus.addEventListener('click', function () {
      const offset    = parseInt(boutonVoirPlus.dataset.offset, 10) || 0;
      const categorie = boutonVoirPlus.dataset.categorie || '';
      boutonVoirPlus.disabled = true;
      boutonVoirPlus.textContent = 'Chargement…';

      const url = 'evenements.php?ajax=articles&offset=' + offset
                + '&categorie=' + encodeURIComponent(categorie);

      fetch(url)
        .then(function (reponse) { return reponse.text(); })
        .then(function (html) {
          const nbCartesAvant = grilleArticles.children.length;
          grilleArticles.insertAdjacentHTML('beforeend', html);
          const nbCartesAjoutees = grilleArticles.children.length - nbCartesAvant;

          boutonVoirPlus.disabled = false;
          boutonVoirPlus.textContent = 'En voir plus';

          if (nbCartesAjoutees < ARTICLES_PAR_LOT) {
            // Moins de ARTICLES_PAR_LOT cartes reçues : il n'y a plus rien à charger après.
            boutonVoirPlus.remove();
          } else {
            boutonVoirPlus.dataset.offset = offset + ARTICLES_PAR_LOT;
          }
        })
        .catch(function () {
          boutonVoirPlus.disabled = false;
          boutonVoirPlus.textContent = 'En voir plus';
        });
    });
  }
})();