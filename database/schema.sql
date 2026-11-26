-- ============================================================
--  schema.sql — Structure de la base MySQL / MariaDB du site CTT Brunoy
--
--  Structure seule, sans aucune donnée réelle (adhérents, résultats,
--  comptes...). Reconstituée à partir des requêtes SQL du code PHP :
--  les noms de tables et de colonnes sont exacts, les types et tailles
--  sont choisis pour correspondre à l'usage qui en est fait. En cas
--  d'écart avec la base en production, l'export phpMyAdmin
--  "Structure seulement" de la vraie base fait foi.
--
--  Import :
--    mysql -u root -p ctt_brunoy < database/schema.sql
--  (ou onglet "Importer" de phpMyAdmin, base ctt_brunoy déjà créée)
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
--  Administration
-- ------------------------------------------------------------

-- Comptes de l'espace d'administration. Le mot de passe personnel est
-- stocké haché (password_hash). Le rôle 'superadmin' donne accès aux
-- pages listées dans ADMIN_PAGES_SUPERADMIN (config.php).
CREATE TABLE IF NOT EXISTS admins (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login               VARCHAR(50)  NOT NULL,
    password_hash       VARCHAR(255) NOT NULL,
    role                ENUM('admin', 'superadmin') NOT NULL DEFAULT 'admin',
    derniere_connexion  DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Textes éditables de toutes les pages publiques (clé -> contenu).
-- format : 'texte' pour une valeur simple, 'liste_json' pour une liste
-- ou un objet encodé en JSON (cartes, lignes, encadrants...).
CREATE TABLE IF NOT EXISTS textes (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    page     VARCHAR(50)  NOT NULL,
    cle      VARCHAR(100) NOT NULL,
    label    VARCHAR(255) NOT NULL,
    contenu  MEDIUMTEXT   NOT NULL,
    format   VARCHAR(20)  NOT NULL DEFAULT 'texte',
    PRIMARY KEY (id),
    UNIQUE KEY uq_textes_cle (cle),
    KEY idx_textes_page (page)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Contenus du site
-- ------------------------------------------------------------

-- Créneaux d'entraînement (page Créneaux).
CREATE TABLE IF NOT EXISTS creneaux (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ordre            INT          NOT NULL DEFAULT 0,
    jour             ENUM('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche') NOT NULL,
    public_concerne  VARCHAR(150) NOT NULL,
    heure_debut      TIME         NOT NULL,
    heure_fin        TIME         NOT NULL,
    encadrant        VARCHAR(150) NOT NULL,
    actif            TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Événements du calendrier. Les catégories doivent rester alignées
-- avec CATEGORIES_CALENDRIER (config.php).
CREATE TABLE IF NOT EXISTS calendrier (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre          VARCHAR(200) NOT NULL,
    soustitre      VARCHAR(255) NULL,
    lieu           VARCHAR(255) NULL,
    categorie      ENUM('evenement','vacances','stage','indiv','competition_equipe',
                        'competition_bruger','competition_jeune',
                        'competition_adulte_jeune','tournoi_payant') NOT NULL,
    date_debut     DATETIME     NOT NULL,
    date_fin       DATETIME     NULL,
    toute_journee  TINYINT(1)   NOT NULL DEFAULT 0,
    actif          TINYINT(1)   NOT NULL DEFAULT 1,
    modifie_par    INT UNSIGNED NULL,
    PRIMARY KEY (id),
    KEY idx_calendrier_dates (date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Photos de la galerie, classées par saison (annee_debut = annee_fin = 0
-- pour la saison spéciale "Souvenirs passés"). Les catégories doivent
-- rester alignées avec CATEGORIES_GALERIE (config.php).
CREATE TABLE IF NOT EXISTS galerie (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre            VARCHAR(200) NOT NULL,
    description      TEXT         NULL,
    categorie        ENUM('Tournoi', 'Vie du Club', 'Stage') NOT NULL,
    annee_debut      SMALLINT UNSIGNED NOT NULL,
    annee_fin        SMALLINT UNSIGNED NOT NULL,
    image            VARCHAR(255) NOT NULL,
    ordre_affichage  INT          NOT NULL DEFAULT 0,
    actif            TINYINT(1)   NOT NULL DEFAULT 1,
    modifie_par      INT UNSIGNED NULL,
    PRIMARY KEY (id),
    KEY idx_galerie_saison (annee_debut, annee_fin, ordre_affichage)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sponsors (accueil + pied de page).
CREATE TABLE IF NOT EXISTS sponsors (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom              VARCHAR(150) NOT NULL,
    logo_url         VARCHAR(255) NULL,
    site_web         VARCHAR(255) NULL,
    ordre_affichage  INT          NOT NULL DEFAULT 0,
    actif            TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Articles (page Événements, bloc "Nos articles") et leurs blocs de
-- contenu ordonnés. Types de blocs : sous_titre, paragraphe, image, lien.
CREATE TABLE IF NOT EXISTS articles (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre             VARCHAR(200) NOT NULL,
    sous_titre        VARCHAR(255) NULL,
    categorie         VARCHAR(30)  NOT NULL,          -- clé de CATEGORIES_ARTICLES
    date_publication  DATE         NOT NULL,
    actif             TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS article_blocs (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    article_id  INT UNSIGNED NOT NULL,
    position    INT          NOT NULL,
    type        ENUM('sous_titre', 'paragraphe', 'image', 'lien') NOT NULL,
    contenu     TEXT         NOT NULL,
    legende     VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_article_blocs_article (article_id, position),
    CONSTRAINT fk_article_blocs_article FOREIGN KEY (article_id)
        REFERENCES articles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Annonces (page Événements, bloc "Dernières actualités") et leurs blocs.
-- Types de blocs : texte, tableau (JSON), lien.
CREATE TABLE IF NOT EXISTS annonces (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre             VARCHAR(200) NOT NULL,
    categorie         VARCHAR(40)  NOT NULL,          -- clé de CATEGORIES_ANNONCES
    image             VARCHAR(255) NULL,
    date_publication  DATE         NOT NULL,
    actif             TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS annonce_blocs (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    annonce_id  INT UNSIGNED NOT NULL,
    position    INT          NOT NULL,
    type        ENUM('texte', 'tableau', 'lien') NOT NULL,
    contenu     MEDIUMTEXT   NOT NULL,
    legende     VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_annonce_blocs_annonce (annonce_id, position),
    CONSTRAINT fk_annonce_blocs_annonce FOREIGN KEY (annonce_id)
        REFERENCES annonces (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Compétition par équipes (championnat, 2 phases par saison)
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS competition_equipes (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_interne      VARCHAR(100) NOT NULL,           -- ex : "Équipe 1"
    nom_officiel     VARCHAR(100) NOT NULL,           -- nom FFTT, ex : "BRUNOY CTT 1"
    ordre_affichage  INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Division d'une équipe pour une phase (montée/descente entre phases).
CREATE TABLE IF NOT EXISTS competition_equipe_phase (
    equipe_id  INT UNSIGNED NOT NULL,
    phase      TINYINT UNSIGNED NOT NULL,             -- 1 ou 2
    division   VARCHAR(100) NOT NULL,
    PRIMARY KEY (equipe_id, phase),
    CONSTRAINT fk_equipe_phase_equipe FOREIGN KEY (equipe_id)
        REFERENCES competition_equipes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rencontres d'une équipe, une ligne par journée.
CREATE TABLE IF NOT EXISTS competition_resultats (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    equipe_id         INT UNSIGNED NOT NULL,
    phase             TINYINT UNSIGNED NOT NULL,
    journee           TINYINT UNSIGNED NOT NULL,
    statut            ENUM('a_venir', 'joue', 'forfait_adversaire', 'forfait_nous', 'exempt')
                      NOT NULL DEFAULT 'a_venir',
    adversaire        VARCHAR(100) NOT NULL DEFAULT '',
    score_nous        TINYINT UNSIGNED NULL,
    score_adversaire  TINYINT UNSIGNED NULL,
    PRIMARY KEY (id),
    KEY idx_resultats_equipe (equipe_id, phase, journee),
    CONSTRAINT fk_resultats_equipe FOREIGN KEY (equipe_id)
        REFERENCES competition_equipes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Classement de la poule d'une équipe pour une phase.
CREATE TABLE IF NOT EXISTS competition_classement (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    equipe_id         INT UNSIGNED NOT NULL,
    phase             TINYINT UNSIGNED NOT NULL,
    place             TINYINT UNSIGNED NOT NULL,
    nom_club          VARCHAR(100) NOT NULL,
    est_notre_equipe  TINYINT(1)   NOT NULL DEFAULT 0,
    points            SMALLINT     NOT NULL DEFAULT 0,
    victoires         TINYINT UNSIGNED NOT NULL DEFAULT 0,
    nuls              TINYINT UNSIGNED NOT NULL DEFAULT 0,
    defaites          TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_classement_equipe (equipe_id, phase, place),
    CONSTRAINT fk_classement_equipe FOREIGN KEY (equipe_id)
        REFERENCES competition_equipes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Commentaires de joueurs sur une rencontre disputée.
CREATE TABLE IF NOT EXISTS competition_commentaires (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    equipe_id  INT UNSIGNED NOT NULL,
    phase      TINYINT UNSIGNED NOT NULL,
    journee    TINYINT UNSIGNED NOT NULL,
    joueur     VARCHAR(100) NOT NULL,
    texte      TEXT         NOT NULL,
    PRIMARY KEY (id),
    KEY idx_commentaires_rencontre (equipe_id, phase, journee),
    CONSTRAINT fk_commentaires_equipe FOREIGN KEY (equipe_id)
        REFERENCES competition_equipes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Module tournoi (tournoi/api.php) : liaison avec le logiciel de
--  gestion de tournoi installé sur le PC de la table de marque.
-- ------------------------------------------------------------

-- Boîte aux lettres clé -> valeur (état JSON publié par le PC).
CREATE TABLE IF NOT EXISTS tournoi_kv (
    cle     VARCHAR(100) NOT NULL,
    valeur  MEDIUMTEXT   NOT NULL,
    maj_le  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (cle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comptes des capitaines d'équipe (mot de passe haché).
CREATE TABLE IF NOT EXISTS tournoi_capitaines (
    identifiant    VARCHAR(50)  NOT NULL,
    mdp_hash       VARCHAR(255) NOT NULL DEFAULT '',
    equipe_numero  INT          NULL,
    PRIMARY KEY (identifiant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions des capitaines (jeton aléatoire de 64 caractères hexadécimaux).
CREATE TABLE IF NOT EXISTS tournoi_sessions (
    jeton        CHAR(64)    NOT NULL,
    identifiant  VARCHAR(50) NOT NULL,
    expire_le    DATETIME    NOT NULL,
    PRIMARY KEY (jeton),
    KEY idx_sessions_expiration (expire_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Scores saisis par les capitaines, en attente de relevé par le PC.
CREATE TABLE IF NOT EXISTS tournoi_saisies (
    id_rencontre    VARCHAR(64) NOT NULL,
    index_match     INT         NOT NULL,
    cote_capitaine  CHAR(1)     NOT NULL,            -- 'A' ou 'B'
    score_a         INT         NOT NULL,
    score_b         INT         NOT NULL,
    PRIMARY KEY (id_rencontre, index_match, cote_capitaine)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Premier compte administrateur
-- ------------------------------------------------------------
-- Aucun compte n'est fourni. Pour en créer un, générer l'empreinte :
--   php -r "echo password_hash('mot-de-passe-choisi', PASSWORD_DEFAULT), PHP_EOL;"
-- puis exécuter :
--   INSERT INTO admins (login, password_hash, role)
--   VALUES ('admin', '<EMPREINTE_GENEREE>', 'superadmin');
