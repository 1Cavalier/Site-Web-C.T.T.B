# Site du CTT Brunoy

Site web officiel du Club de Tennis de Table de Brunoy, avec un espace d'administration complet qui permet aux bénévoles du club de mettre à jour tous les contenus sans toucher au code. PHP 8 sans framework, MySQL, JavaScript natif.

Site en ligne : [ctt-brunoy.fr](https://ctt-brunoy.fr)

## Contexte

Projet personnel réalisé seul par Quentin Soumet pour le club de tennis de table de Brunoy (Essonne), en parallèle du M1. Le site remplace l'ancien site du club et est en production chez OVH (hébergement mutualisé). [À COMPLÉTER : période de réalisation, ex. 2025-2026]

Le dossier `www/tournoi/` contient la partie web du logiciel de gestion de tournoi par équipes, publié dans un dépôt séparé ([table-tennis-tournament-manager](https://github.com/1Cavalier/table-tennis-tournament-manager)).

## Fonctionnalités

### Site public

- **Accueil** : présentation du club, cartes de mise en avant, historique, sponsors.
- **Créneaux** : tableau des entraînements par jour (version mobile dédiée), fiches des encadrants, téléchargement du planning.
- **Inscription** : étapes d'adhésion en frise, tarifs, cas médicaux (certificat, questionnaire).
- **Boutique** : articles du club (maillots, etc.) avec galerie de miniatures.
- **Calendrier** : calendrier interactif (FullCalendar) filtrable par catégorie, export `.ics` des événements à venir (Google Agenda, Outlook, téléphone), purge automatique des événements de plus de deux ans sans tâche planifiée.
- **Compétition** : équipes du championnat, classements de poule et résultats par phase et par journée, commentaires des joueurs.
- **Événements** : dernières actualités (blocs texte, tableau, lien) et articles détaillés avec chargement progressif.
- **Galerie** : photos par saison et par catégorie, recherche, pagination, visionneuse avec téléchargement.
- **Règlement intérieur**, **Contact** (carte intégrée), **Mentions légales**, **Politique de confidentialité** (sommaire avec suivi du défilement).
- Référencement : balises Open Graph, `sitemap.xml`, `robots.txt`, favicons.

### Espace d'administration (`www/admin/`)

- Connexion par compte personnel (mot de passe haché, régénération de l'identifiant de session, pause anti-force brute).
- Deux rôles : `admin` et `superadmin`. Les pages réservées sont bloquées côté serveur, pas seulement masquées dans le menu.
- Toute écriture en base demande en plus un **mot de passe commun de validation** partagé par l'équipe.
- **Éditeurs de textes** pour les douze pages publiques, avec **aperçu en direct** : les modifications sont gardées en brouillon de session et affichées dans la vraie page (`?brouillon=1`) avant d'être publiées.
- Gestion du calendrier, des créneaux et encadrants, des équipes, classements et résultats, des actualités, des articles (éditeur par blocs), de la galerie et des sponsors, avec téléversement d'images.
- **Générateurs de visuels pour les réseaux sociaux** (canvas) : miniatures YouTube « Tournoi » et « Par équipe », visuels Instagram « Résultat rencontre » et « Barrage », préremplis depuis les résultats en base.

### Module tournoi (`www/tournoi/`)

- API JSON qui sert de boîte aux lettres entre le logiciel de tournoi (PC de la table de marque) et le serveur.
- Application mobile pour les capitaines : connexion, suivi de la rencontre, saisie des scores. Le côté de l'équipe est toujours déduit de l'état publié par le PC, jamais de ce qu'envoie le téléphone.

## Technologies

| Domaine | Choix |
| --- | --- |
| Serveur | PHP 8.1 ou plus (PDO, requêtes préparées, sessions sécurisées) |
| Base de données | MySQL 8 / MariaDB (utf8mb4) |
| Front | HTML, CSS (un fichier par page), JavaScript natif sans framework |
| Bibliothèque | FullCalendar 6 (CDN) pour le calendrier |
| Polices | Google Fonts (Montserrat, Open Sans, etc.) |
| Hébergement | OVH mutualisé, Apache (`.htaccess`) ; WAMP en local |

Volume : environ 51 fichiers PHP (11 000 lignes), 33 fichiers JavaScript (7 400 lignes) et 44 feuilles CSS (9 300 lignes).

## Structure du projet

```
ctt-brunoy-website/
├── database/
│   └── schema.sql              Structure de la base (20 tables, sans données)
├── docs/
│   └── screenshots/            Captures d'écran pour ce README
├── www/                        Racine du site, déposée telle quelle sur le serveur
│   ├── config.php              Configuration (valeurs sensibles remplacées)
│   ├── htaccess                À renommer en .htaccess sur le serveur
│   ├── index.php, creneaux.php, inscription.php, boutique.php,
│   │   calendrier.php, competition.php, evenements.php, article.php,
│   │   galerie.php, reglement.php, contact.php, mention-legale.php,
│   │   politique-confidentialite.php          Pages publiques
│   ├── includes/               Navigation, pied de page, fonctions communes
│   ├── metadonnee/
│   │   ├── CSS/                Feuilles de style publiques
│   │   ├── JS/                 Scripts publics
│   │   └── Image/              Logos, fonds, icônes (contenus téléversés exclus)
│   ├── admin/
│   │   ├── *.php               Tableau de bord, calendrier, compétition,
│   │   │                       articles, actualités, galerie, sponsors,
│   │   │                       générateurs réseaux sociaux
│   │   ├── Page/               Éditeurs de textes, un par page publique
│   │   ├── includes/           Authentification, menu, modale mot de passe
│   │   ├── CSS/                Styles de l'administration
│   │   └── JS/                 Scripts de l'administration
│   ├── tournoi/                API et application mobile des capitaines
│   ├── robots.txt
│   └── sitemap.xml
├── .gitignore
├── .gitattributes
├── LICENSE
└── README.md
```

## Installation et prérequis

Prérequis : PHP 8.1 ou plus avec l'extension `pdo_mysql`, MySQL 8 ou MariaDB 10.5 ou plus. En local, WAMP (Windows) ou n'importe quel serveur Apache + PHP + MySQL convient.

1. Cloner le dépôt et placer le contenu de `www/` dans le dossier servi par Apache, par exemple `C:\wamp64\www\ctt_brunoy\`.
2. Créer une base `ctt_brunoy` (interclassement `utf8mb4_unicode_ci`) puis importer la structure :
   ```bash
   mysql -u root -p ctt_brunoy < database/schema.sql
   ```
3. Ouvrir `www/config.php` :
   - en local, les identifiants WAMP par défaut (`root`, mot de passe vide) sont déjà en place ; adapter `SITE_URL` au nom du dossier ;
   - générer l'empreinte du mot de passe commun et la coller dans `MDP_PUBLICATION_HASH` :
     ```bash
     php -r "echo password_hash('mot-de-passe-commun', PASSWORD_DEFAULT), PHP_EOL;"
     ```
4. Créer un premier compte administrateur (requête donnée en fin de `database/schema.sql`).

Le site détecte seul s'il tourne en local (`localhost`, `127.0.0.1`, `*.local`, `*.test`) ou en production, et choisit les bons identifiants, l'affichage des erreurs et l'URL de base. Le même `config.php` sert donc des deux côtés.

### Mise en production (OVH)

1. Remplir les valeurs `<...>` de la branche production de `config.php` (hôte, base, utilisateur, mot de passe MySQL fournis par OVH) et `TOURNOI_SECRET`.
2. Déposer le contenu de `www/` à la racine de l'hébergement, puis renommer `htaccess` en `.htaccess` (redirection HTTPS et en-têtes de sécurité).
3. Importer `database/schema.sql` via phpMyAdmin.

## Utilisation

- Site public : `http://localhost/ctt_brunoy/`
- Administration : `http://localhost/ctt_brunoy/admin/` (identifiant et mot de passe du compte créé à l'étape 4)
- Module tournoi : `http://localhost/ctt_brunoy/tournoi/` ; test rapide de l'API :
  ```bash
  curl "http://localhost/ctt_brunoy/tournoi/api.php?action=ping"
  # {"ok":true,"serveur":"tournoi","heure":"2026-11-26T17:00:00+01:00"}
  ```

Avec une base vide, les pages publiques s'affichent sans contenu : tout se remplit ensuite depuis l'administration.

## Captures d'écran

Les captures sont à placer dans `docs/screenshots/`.

| Page | Fichier |
| --- | --- |
| Accueil | `docs/screenshots/accueil.png` [À COMPLÉTER] |
| Calendrier | `docs/screenshots/calendrier.png` [À COMPLÉTER] |
| Compétition | `docs/screenshots/competition.png` [À COMPLÉTER] |
| Admin, éditeur de textes avec aperçu | `docs/screenshots/admin-textes.png` [À COMPLÉTER] |
| Admin, générateur de miniature | `docs/screenshots/admin-miniature.png` [À COMPLÉTER] |

Les captures ne doivent montrer ni photo d'adhérent ni donnée personnelle.

## Notes sur cette version

Cette version publique diffère de la version en production sur les points suivants :

- **Données sensibles retirées** : identifiants de la base OVH, empreinte du mot de passe commun et secret du module tournoi sont remplacés par des valeurs fictives `<...>` dans `config.php`, avec une explication en commentaire. Le secret du module tournoi, auparavant écrit dans `tournoi/api.php`, est désormais lu depuis `config.php`.
- **Contenus privés retirés** : photos des articles, de la galerie et des annonces, logos des sponsors, photos et documents du club (planning, règlement en PDF, visuels boutique). Les dossiers d'upload restent présents (vides) et sont exclus par le `.gitignore`.
- **Correction de sécurité du module tournoi** : l'action `saisir` faisait confiance au côté (`A` ou `B`) envoyé par le téléphone, ce qui permettait à un capitaine de saisir le score à la place de l'adversaire. Le côté est maintenant déduit de l'état publié par le PC, les scores sont bornés et les sessions expirées sont purgées à chaque connexion (même correction que dans le dépôt du logiciel de tournoi).
- Suppression d'un script mort (`admin/JS/galerie.js`, ancienne version de `admin_Galerie.js`), ajout d'en-têtes de fichiers manquants, correction de noms de fichiers erronés dans des commentaires, remplacement des émoticônes de l'interface par du texte ou des symboles typographiques.
- Ajout du schéma `database/schema.sql`, reconstitué à partir des requêtes du code.

## Pistes d'amélioration

- Sortir les identifiants dans un fichier `config.local.php` non versionné, chargé par `config.php`.
- Ajouter un jeton CSRF aux formulaires de l'administration (la protection repose aujourd'hui sur les cookies `SameSite=Strict` et le mot de passe commun).
- Limiter les tentatives de connexion par adresse IP au lieu d'une simple pause d'une seconde.
- Refuser le format SVG pour les logos de sponsors, ou le nettoyer à l'envoi.
- Ajouter quelques tests automatisés (PHPUnit) sur les fonctions de `includes/helpers.php` et la validation des résultats de compétition.
- Compresser les images de fond (plus de 30 Mo au total) en WebP ou AVIF.

## Auteur

Quentin Soumet ([GitHub](https://github.com/1Cavalier))

## Licence

Le code source est distribué sous licence MIT (voir [LICENSE](LICENSE)).

Le nom, le logo et l'identité visuelle du CTT Brunoy appartiennent au club et ne sont pas couverts par cette licence. [À COMPLÉTER : provenance des images de fond et des illustrations de catégories, si elles viennent d'une banque d'images]
