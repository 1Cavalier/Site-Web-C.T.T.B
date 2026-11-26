/* ============================================================
   metadonnee/JS/calendrier.js — Logique de la page calendrier.php
   Fusionne ce qui était 3 fichiers séparés dans l'ancienne version
   (Calendrier.js, FiltresCalendrier.js, ProchainEvent.js) : init de
   FullCalendar, filtres par catégorie, boîte "prochain événement"
   et boîte "événement sélectionné". Les événements sont injectés
   directement par calendrier.php dans window.CALENDRIER_EVENTS
   (pas d'appel AJAX séparé : volume réaliste pour un club).
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {
  const calendarEl = document.getElementById('cal-calendrier');
  if (!calendarEl) return;

  const evenements = Array.isArray(window.CALENDRIER_EVENTS) ? window.CALENDRIER_EVENTS : [];

  // ----------------------------------------------------------------
  // Filtres par catégorie — déclarés AVANT le calendrier car
  // eventDidMount (appelé pendant calendar.render()) les utilise déjà.
  // Les déclarer plus bas provoquait un ReferenceError (temporal dead
  // zone) qui interrompait le rendu des événements : d'où l'écran vide
  // alors que les données étaient bien présentes en base.
  // ----------------------------------------------------------------
  const cases = document.querySelectorAll('.cal-filtre-case');

  function categoriesActives() {
    const actives = new Set();
    cases.forEach((c) => { if (c.checked) actives.add(c.dataset.cat); });
    return actives;
  }

  function appliquerFiltreSurElement(el, cat) {
    const actives = categoriesActives();
    el.hidden = !actives.has(cat);
  }

  function appliquerFiltresATous() {
    document.querySelectorAll('#cal-calendrier .fc-event').forEach((el) => {
      appliquerFiltreSurElement(el, el.getAttribute('data-cat') || '');
    });
  }

  // ----------------------------------------------------------------
  // Init FullCalendar
  // ----------------------------------------------------------------
  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    locale: 'fr',
    firstDay: 1,
    eventDisplay: 'block',
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,timeGridWeek,timeGridDay',
    },
    buttonText: {
      today: "Aujourd'hui",
      month: 'Mois',
      week: 'Semaine',
      day: 'Jour',
    },
    dayMaxEvents: 3,
    contentHeight: 'auto',
    height: 'auto',
    events: evenements,

    eventClick: function (info) {
      afficherSelection(info.event);
    },

    eventDidMount: function (info) {
      const couleur = info.event.extendedProps.couleur;
      if (couleur) {
        info.el.style.backgroundColor = couleur;
        info.el.style.borderLeft = `4px solid ${couleur}`;
        info.el.style.color = '#fff';
        const point = info.el.querySelector('.fc-daygrid-event-dot');
        if (point) point.style.display = 'none';
      }
      info.el.setAttribute('data-cat', info.event.extendedProps.categorie || '');
      appliquerFiltreSurElement(info.el, info.event.extendedProps.categorie || '');
    },
  });

  calendar.render();
  window.calendrierClub = calendar; // exposé pour debug éventuel

  // ----------------------------------------------------------------
  // Sélecteur de vue mobile (remplace Mois/Semaine/Jour sur petit écran)
  // ----------------------------------------------------------------
  if (window.innerWidth <= 768) {
    const select = document.createElement('select');
    select.className = 'fc-mobile-view-select';
    select.innerHTML = `
      <option value="dayGridMonth">Mois</option>
      <option value="timeGridWeek">Semaine</option>
      <option value="timeGridDay">Jour</option>
    `;
    select.addEventListener('change', () => calendar.changeView(select.value));
    const toolbar = calendarEl.querySelector('.fc-header-toolbar');
    if (toolbar) toolbar.appendChild(select);
  }

  // ----------------------------------------------------------------
  // Utilitaire (échappement HTML simple, même pattern que competition.js
  // et evenements.js) : les valeurs event.title/soustitre/lieu/catLabel
  // viennent de saisies admin et étaient injectées brutes dans innerHTML
  // ci-dessous — corrigé pour éviter tout risque d'injection HTML/JS.
  // ----------------------------------------------------------------
  function escapeHtml(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }

  // ----------------------------------------------------------------
  // Boîte "Événement sélectionné"
  // ----------------------------------------------------------------
  function formaterDate(date, toutJour) {
    return new Intl.DateTimeFormat('fr-FR', {
      dateStyle: 'full',
      timeStyle: toutJour ? undefined : 'short',
    }).format(date);
  }

  function afficherSelection(event) {
    const boite = document.getElementById('cal-selection');
    if (!boite) return;
    const props = event.extendedProps || {};
    boite.innerHTML = `
      <h2>Événement sélectionné</h2>
      ${props.categorieLabel ? `<span class="cal-event-badge" style="background:${escapeHtml(props.couleur || '#6b7280')}">${escapeHtml(props.categorieLabel)}</span>` : ''}
      <p><strong>${escapeHtml(event.title)}</strong></p>
      ${props.soustitre ? `<p>${escapeHtml(props.soustitre)}</p>` : ''}
      ${props.lieu ? `<p class="cal-event-detail-ligne">Lieu : ${escapeHtml(props.lieu)}</p>` : ''}
      <p class="cal-event-detail-ligne">Date : ${formaterDate(event.start, event.allDay)}</p>
    `;
  }

  // ----------------------------------------------------------------
  // Boîte "Prochain événement" (ignore les vacances scolaires, comme
  // dans l'ancienne version : ce ne sont pas vraiment des "événements"
  // à venir au sens agenda du club)
  // ----------------------------------------------------------------
  function afficherProchainEvenement() {
    const boite = document.getElementById('cal-prochain');
    if (!boite) return;
    const maintenant = new Date();

    const prochains = calendar.getEvents()
      .filter((ev) => ev.start > maintenant && (ev.extendedProps.categorie || '') !== 'vacances')
      .sort((a, b) => a.start - b.start);

    const prochain = prochains[0];
    if (!prochain) {
      boite.innerHTML = `<h2>Prochain événement</h2><p class="cal-box-vide">Aucun événement à venir pour le moment.</p>`;
      return;
    }

    const props = prochain.extendedProps || {};
    boite.innerHTML = `
      <h2>Prochain événement</h2>
      ${props.categorieLabel ? `<span class="cal-event-badge" style="background:${escapeHtml(props.couleur || '#6b7280')}">${escapeHtml(props.categorieLabel)}</span>` : ''}
      <p><strong>${escapeHtml(prochain.title)}</strong></p>
      ${props.soustitre ? `<p>${escapeHtml(props.soustitre)}</p>` : ''}
      ${props.lieu ? `<p class="cal-event-detail-ligne">Lieu : ${escapeHtml(props.lieu)}</p>` : ''}
      <p class="cal-event-detail-ligne">Date : ${formaterDate(prochain.start, prochain.allDay)}</p>
    `;
  }

  afficherProchainEvenement();
  setInterval(afficherProchainEvenement, 60000);

  // ----------------------------------------------------------------
  // Filtres par catégorie — écouteurs de changement (la logique de
  // calcul/masquage est déclarée plus haut, avant le calendrier)
  // ----------------------------------------------------------------
  cases.forEach((c) => c.addEventListener('change', appliquerFiltresATous));
  calendar.on('eventsSet', appliquerFiltresATous);

  // ----------------------------------------------------------------
  // Téléchargement .ics des événements filtrés (case sous les filtres)
  // ----------------------------------------------------------------
  const compteurEl      = document.getElementById('cal-telecharger-compte');
  const selectFormat    = document.getElementById('cal-select-format');
  const btnTelecharger  = document.getElementById('cal-btn-telecharger');

  function evenementsFiltres() {
    const actives = categoriesActives();
    return evenements.filter((ev) => {
      const okCategorie = actives.has((ev.extendedProps && ev.extendedProps.categorie) || '');
      return okCategorie && !estTermine(ev);
    });
  }

  /**
   * Un événement est considéré "terminé" (donc exclu du téléchargement)
   * si son JOUR de fin (ou de début, s'il n'a pas de fin) est strictement
   * avant aujourd'hui. Comparaison au jour près (pas à l'heure près) :
   * un événement d'aujourd'hui reste téléchargeable même s'il a déjà
   * commencé. Le calendrier affiché, lui, continue de montrer tout
   * l'historique — seule l'exportation .ics est limitée, pour éviter de
   * télécharger des dizaines de dates passées inutiles.
   */
  function estTermine(ev) {
    const debutAujourdhui = new Date();
    debutAujourdhui.setHours(0, 0, 0, 0);

    const refIso = ev.end || ev.start;
    const refDate = new Date(refIso);

    if (ev.allDay) {
      // Pour un "toute la journée", la fin stockée est déjà EXCLUSIVE
      // (lendemain du dernier jour réel) : terminé si cette date <= aujourd'hui.
      return refDate <= debutAujourdhui;
    }

    const refJourSeul = new Date(refDate);
    refJourSeul.setHours(0, 0, 0, 0);
    return refJourSeul < debutAujourdhui;
  }

  function majCompteurTelecharger() {
    if (compteurEl) compteurEl.textContent = evenementsFiltres().length;
  }
  majCompteurTelecharger();
  cases.forEach((c) => c.addEventListener('change', majCompteurTelecharger));

  /** Échappe les caractères spéciaux ICS (virgule, point-virgule, retour à la ligne). */
  function echapperIcs(texte) {
    return String(texte || '')
      .replace(/\\/g, '\\\\')
      .replace(/;/g, '\\;')
      .replace(/,/g, '\\,')
      .replace(/\r?\n/g, '\\n');
  }

  /** "2026-07-04" -> "20260704" (pour DTSTART/DTEND en toute-journée). */
  function dateIcsJour(dateIso) {
    return dateIso.slice(0, 10).replace(/-/g, '');
  }

  /** "2026-07-04T09:00:00" -> "20260704T090000" (pour un événement avec heure). */
  function dateIcsHeure(dateIso) {
    const d = new Date(dateIso);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}${pad(d.getMonth() + 1)}${pad(d.getDate())}T${pad(d.getHours())}${pad(d.getMinutes())}${pad(d.getSeconds())}`;
  }

  /** Ajoute un jour à une date "AAAA-MM-JJ" (DTEND exclusif requis par la norme ICS pour le "toute la journée"). */
  function lendemainIso(dateIso) {
    const d = new Date(dateIso.slice(0, 10) + 'T00:00:00');
    d.setDate(d.getDate() + 1);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  }

  /** Ajoute `heures` à un datetime local "AAAA-MM-JJTHH:MM:SS" (durée par défaut si aucune fin renseignée). */
  function ajouterHeureIso(dateIso, heures) {
    const d = new Date(dateIso);
    d.setHours(d.getHours() + heures);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
  }

  function genererIcs(liste) {
    const lignes = [
      'BEGIN:VCALENDAR',
      'VERSION:2.0',
      'PRODID:-//CTT Brunoy//Calendrier//FR',
      'CALSCALE:GREGORIAN',
      'METHOD:PUBLISH',
    ];

    const maintenantUtc = new Date();
    const pad2 = (n) => String(n).padStart(2, '0');
    const dtstamp = `${maintenantUtc.getUTCFullYear()}${pad2(maintenantUtc.getUTCMonth() + 1)}${pad2(maintenantUtc.getUTCDate())}T${pad2(maintenantUtc.getUTCHours())}${pad2(maintenantUtc.getUTCMinutes())}${pad2(maintenantUtc.getUTCSeconds())}Z`;

    liste.forEach((ev) => {
      const props = ev.extendedProps || {};
      lignes.push('BEGIN:VEVENT');
      lignes.push(`UID:evt-${ev.id}@ctt-brunoy.fr`);
      lignes.push(`DTSTAMP:${dtstamp}`);

      if (ev.allDay) {
        lignes.push(`DTSTART;VALUE=DATE:${dateIcsJour(ev.start)}`);
        const finExclusive = ev.end ? dateIcsJour(ev.end) : dateIcsJour(lendemainIso(ev.start));
        lignes.push(`DTEND;VALUE=DATE:${finExclusive}`);
      } else {
        lignes.push(`DTSTART:${dateIcsHeure(ev.start)}`);
        if (ev.end) {
          lignes.push(`DTEND:${dateIcsHeure(ev.end)}`);
        } else {
          lignes.push('DURATION:PT1H'); // durée par défaut si aucune heure de fin renseignée
        }
      }

      lignes.push(`SUMMARY:${echapperIcs(ev.title)}`);
      if (props.lieu) lignes.push(`LOCATION:${echapperIcs(props.lieu)}`);
      if (props.soustitre) lignes.push(`DESCRIPTION:${echapperIcs(props.soustitre)}`);
      lignes.push('END:VEVENT');
    });

    lignes.push('END:VCALENDAR');
    return lignes.join('\r\n');
  }

  function declencherTelechargement(nomFichier, contenu) {
    const blob = new Blob([contenu], { type: 'text/calendar;charset=utf-8' });
    const url  = URL.createObjectURL(blob);
    const lien = document.createElement('a');
    lien.href = url;
    lien.download = nomFichier;
    document.body.appendChild(lien);
    lien.click();
    document.body.removeChild(lien);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  /** Construit le lien "Google Agenda" pré-rempli pour un seul événement. */
  function construireLienGoogle(ev) {
    const props = ev.extendedProps || {};
    let datesParam;

    if (ev.allDay) {
      const debut = dateIcsJour(ev.start);
      const finExclusive = ev.end ? dateIcsJour(ev.end) : dateIcsJour(lendemainIso(ev.start));
      datesParam = `${debut}/${finExclusive}`;
    } else {
      const debut = dateIcsHeure(ev.start);
      const fin = ev.end ? dateIcsHeure(ev.end) : dateIcsHeure(ajouterHeureIso(ev.start, 1));
      datesParam = `${debut}/${fin}`;
    }

    const params = new URLSearchParams({
      action: 'TEMPLATE',
      text: ev.title || '',
      dates: datesParam,
      details: props.soustitre || '',
      location: props.lieu || '',
    });
    return `https://www.google.com/calendar/render?${params.toString()}`;
  }

  // Google Agenda n'a pas d'import groupé sans compte développeur : chaque
  // événement s'ouvre dans son propre onglet, à valider par la personne.
  // Au-delà de ce nombre, on recommande le fichier .ics à la place.
  const MAX_ONGLETS_GOOGLE = 10;

  function ouvrirDansGoogleAgenda(liste) {
    if (liste.length > MAX_ONGLETS_GOOGLE) {
      alert(`Trop d'événements (${liste.length}) pour Google Agenda en ouverture directe (max ${MAX_ONGLETS_GOOGLE} à la fois). Utilisez plutôt le fichier .ics, qui les importe tous en une fois.`);
      return;
    }
    if (liste.length > 1) {
      const confirme = confirm(`Cela va ouvrir ${liste.length} onglets (un par événement) à valider un par un dans Google Agenda. Continuer ?`);
      if (!confirme) return;
    }
    liste.forEach((ev, i) => {
      setTimeout(() => window.open(construireLienGoogle(ev), '_blank'), i * 250);
    });
  }

  if (btnTelecharger) {
    btnTelecharger.addEventListener('click', () => {
      const liste = evenementsFiltres();
      if (!liste.length) {
        alert('Aucun événement à télécharger avec les filtres actuels.');
        return;
      }

      if (selectFormat && selectFormat.value === 'google') {
        ouvrirDansGoogleAgenda(liste);
      } else {
        declencherTelechargement('calendrier-ctt-brunoy.ics', genererIcs(liste));
      }
    });
  }
});