<?php
// ============================================================
//  config.php — Configuration centrale CTT Brunoy
//  À placer à la RACINE du site (ctt_brunoy/)
//
//  VERSION PUBLIQUE (dépôt GitHub)
//  -------------------------------
//  Toutes les valeurs sensibles de ce fichier (identifiants de la base
//  OVH, empreinte du mot de passe commun, secret du module tournoi) ont
//  été remplacées par des valeurs fictives entre chevrons, du type
//  '<NOM_DE_LA_BASE>'. Le reste du fichier est identique à la version
//  en production. Pour faire tourner le site :
//    1. remplacer chaque valeur '<...>' par la vraie valeur ;
//    2. ne jamais recommiter ce fichier une fois rempli (le plus simple
//       est de le garder en local et de ne publier que cette version).
// ============================================================
//
//  DÉTECTION AUTOMATIQUE DE L'ENVIRONNEMENT
//  ----------------------------------------
//  Ce fichier est le MÊME en local (WAMP) et en production (OVH).
//  Il détecte tout seul où il tourne d'après le nom d'hôte :
//    - localhost / 127.0.0.1 / *.local   => environnement DEV (WAMP)
//    - tout le reste (ctt-brunoy.fr)      => environnement PROD (OVH)
//  Plus besoin de commenter/décommenter quoi que ce soit avant de
//  publier : tu déposes le même config.php des deux côtés.
// ============================================================

// --- Détection de l'hôte -------------------------------------
$__host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
$__host = strtolower(explode(':', $__host)[0]); // enlève un éventuel :port

$__est_local = (
    $__host === 'localhost'
    || $__host === '127.0.0.1'
    || $__host === '::1'
    || substr($__host, -6) === '.local'   // ex : ctt.local
    || substr($__host, -4) === '.test'    // ex : ctt.test
);

define('DEV_MODE', $__est_local);

if (DEV_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// --- Base de données -----------------------------------------
if (DEV_MODE) {
    // ---- WAMP local ----
    // Adapte ces 4 valeurs à ta config WAMP si besoin.
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'ctt_brunoy');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // ---- OVH production ----
    // Valeurs fournies par OVH dans l'espace client (Hébergement >
    // Bases de données). Retirées de la version publique : à remplir
    // uniquement sur le serveur.
    define('DB_HOST', '<HOTE_MYSQL>');          // ex : xxxxx.mysql.db
    define('DB_NAME', '<NOM_DE_LA_BASE>');
    define('DB_USER', '<UTILISATEUR_MYSQL>');
    define('DB_PASS', '<MOT_DE_PASSE_MYSQL>');
}
define('DB_CHARSET', 'utf8mb4');

// --- Constantes site -----------------------------------------
// SITE_URL s'adapte : en local il faut le chemin complet vers ton
// dossier dans www/ (sinon les liens SITE_URL/... et surtout les
// fonds du générateur de miniatures pointeraient vers la prod, ce qui
// casse l'export canvas à cause du cross-origin).
//
//  >>> ADAPTE 'ctt_brunoy' au nom RÉEL de ton dossier dans C:\wamp64\www\ <<<
if (DEV_MODE) {
    define('SITE_URL', 'http://localhost/ctt_brunoy');
} else {
    define('SITE_URL', 'https://ctt-brunoy.fr');
}
define('SITE_NOM',  'Club de Tennis de Table de Brunoy');
define('SITE_ABREV','CTT Brunoy');

// --- Mot de passe COMMUN de validation des enregistrements ----
// Différent du mot de passe personnel de connexion de chaque admin
// (celui-ci est stocké haché dans la table `admins`).
// Ce mot de passe-ci est partagé par toute l'équipe et demandé en
// confirmation avant tout enregistrement en base depuis l'admin
// (textes_accueil.php, textes_creneaux.php, etc.).
//
// Seule l'EMPREINTE bcrypt est stockée ici, jamais le mot de passe en
// clair. L'empreinte réelle a été retirée de la version publique. Pour
// en générer une :
//   php -r "echo password_hash('votre-mot-de-passe', PASSWORD_DEFAULT), PHP_EOL;"
// puis coller le résultat (qui commence par $2y$) à la place de la valeur
// ci-dessous. Tant que la valeur fictive est en place, password_verify()
// échoue toujours : aucune modification ne peut être enregistrée.
define('MDP_PUBLICATION_HASH', '<EMPREINTE_BCRYPT_DU_MOT_DE_PASSE_COMMUN>');

// --- Secret partagé du module tournoi (tournoi/api.php) --------
// Clé envoyée par le logiciel de tournoi (PC de la table de marque) dans
// l'en-tête X-Tournoi-Cle pour les actions réservées au PC (ecrire,
// pull_saisies, purger_saisies). Doit être identique des deux côtés.
// Valeur réelle retirée de la version publique : choisir une chaîne
// longue et aléatoire (32 caractères ou plus).
define('TOURNOI_SECRET', '<SECRET_PARTAGE_TOURNOI>');

// --- Catégories des annonces (page Événements, bloc actualités) --
// Taxonomie fixe (même logique que CATEGORIES_CALENDRIER) : couleur +
// libellé par catégorie. La colonne `annonces.categorie` référence ces clés.
define('CATEGORIES_ANNONCES', [
    'ouverture_vacances' => [
        'label'   => 'Ouverture vacances',
        'couleur' => '#1D9E75', // vert-succes
    ],
    'fermeture_exceptionnelle' => [
        'label'   => 'Fermeture exceptionnelle',
        'couleur' => '#E24B4A', // rouge-erreur
    ],
    'stage_vacances' => [
        'label'   => 'Stage Vacances',
        'couleur' => '#2563eb', // bleu-bouton
    ],
    'information' => [
        'label'   => 'Information',
        'couleur' => '#7c3aed', // violet
    ],
    'autre' => [
        'label'   => 'Autre',
        'couleur' => '#6b7280', // gris-texte
    ],
]);

// --- Catégories du calendrier (page Calendrier, public ET admin) -----
// Taxonomie fixe (enum en base, colonne `calendrier.categorie`) : libellé +
// couleur. Centralisée ici pour n'être définie qu'à un seul endroit —
// avant, dupliquée à l'identique dans calendrier.php ET admin/calendrier.php.
// Si tu ajoutes une catégorie, ajoute-la uniquement ici (+ dans l'ENUM SQL
// de la colonne calendrier.categorie, voir database/schema.sql).
define('CATEGORIES_CALENDRIER', [
    'evenement'                => ['label' => 'Événement',                     'couleur' => '#c7b40a'],
    'vacances'                 => ['label' => 'Vacances scolaires',            'couleur' => '#ce0e0e'],
    'stage'                    => ['label' => 'Stage',                         'couleur' => '#cf6807'],
    'indiv'                    => ['label' => 'Indiv',                         'couleur' => '#3ab41c'],
    'competition_equipe'       => ['label' => 'Compétition par Équipe',        'couleur' => '#0eb17a'],
    'competition_bruger'       => ['label' => 'Compétition Bruger',            'couleur' => '#1491e4'],
    'competition_jeune'        => ['label' => 'Compétition Jeune',             'couleur' => '#1714c2'],
    'competition_adulte_jeune' => ['label' => 'Compétition Adultes et Jeunes', 'couleur' => '#650cad'],
    'tournoi_payant'           => ['label' => 'Compétition Payante',           'couleur' => '#c90a90'],
]);

// --- Catégories des articles (page Événements, bloc "Nos articles") ---
// Taxonomie fixe. Chaque catégorie a une image d'illustration générique
// (affichée sur la carte de la liste, pas une photo propre à l'article).
// Dépose les 4 images dans metadonnee/Image/Article/Categorie/ sous ces noms exacts.
define('CATEGORIES_ARTICLES', [
    'tournoi_club' => [
        'label' => 'Tournoi du Club',
        'image' => 'metadonnee/Image/Article/Categorie/tournoi_club.png',
    ],
    'competition' => [
        'label' => 'Compétition',
        'image' => 'metadonnee/Image/Article/Categorie/competition.png',
    ],
    'vie_club' => [
        'label' => 'Vie du Club',
        'image' => 'metadonnee/Image/Article/Categorie/vie_club.png',
    ],
    'stage' => [
        'label' => 'Stage',
        'image' => 'metadonnee/Image/Article/Categorie/stage.png',
    ],
]);

// --- Pages admin réservées au super-admin (Quentin) -------------------
// Clés correspondant à $admin_page_active (voir admin/includes/sidebar.php
// et le haut de chaque admin/*.php). Une page listée ici : (1) disparaît
// du menu pour les comptes 'admin', et (2) refuse l'accès direct par URL
// même en tapant le lien à la main (vérifié côté serveur dans
// admin/includes/auth.php, PAS juste masqué côté affichage).
// Pour réserver un nouvel onglet à Quentin plus tard (ex: 'reseaux' quand
// la page Réseaux Sociaux existera), ajoute simplement sa clé ici — rien
// d'autre à toucher dans le code.
define('ADMIN_PAGES_SUPERADMIN', [
    'reseaux',
]);

// --- Catégories et saisons de la galerie photo (public ET admin) -----
// Taxonomie fixe (enum en base, colonne `galerie.categorie`) + identifiant
// technique de la saison spéciale "sans date précise" (annee_debut =
// annee_fin = 0 en base). Centralisées ici : avant dupliquées à l'identique
// dans galerie.php ET admin/galerie.php.
define('CATEGORIES_GALERIE', ['Tournoi', 'Vie du Club', 'Stage']);
define('SAISON_SOUVENIR_CLE', 'Souvenirs-passes');
define('SAISON_SOUVENIR_LABEL', 'Souvenirs passés');

// --- Connexion PDO (singleton) --------------------------------
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            if (DEV_MODE) {
                die('<pre>Erreur BDD : ' . htmlspecialchars($e->getMessage()) . '</pre>');
            } else {
                http_response_code(500);
                die('Erreur serveur. Veuillez réessayer plus tard.');
            }
        }
    }
    return $pdo;
}
// --- Session sécurisée ---------------------------------------
// Appelée automatiquement pour les pages admin
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !DEV_MODE,   // HTTPS uniquement en prod
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}
// --- Helper : redirection propre -----------------------------
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}
// --- Helper : sécuriser une sortie HTML ----------------------
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}