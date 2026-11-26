<?php
// admin/Page/textes_creneaux.php — Gestion des créneaux, encadrants et textes de la page publique
// Toutes les modifications (horaires, encadrants, textes) sont d'abord validées localement
// (côté navigateur) puis envoyées en une seule fois, après confirmation par mot de passe,
// via l'action "appliquer". Rien n'est écrit en base avant cette confirmation.
require_once '../includes/auth.php';
$admin_page_active = 'textes';

$pdo = getDB();

const JOURS_SEMAINE = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

// Photos d'encadrants ET fichier horaires : même dossier que le reste des
// images "officielles" du site (c'est aussi là que vit Encadrants.png,
// l'image par défaut utilisée quand un encadrant n'a pas de photo).
const DOSSIER_PHOTOS_ENCADRANTS = __DIR__ . '/../../metadonnee/Image/Officiels/';
const URL_PHOTOS_ENCADRANTS     = 'metadonnee/Image/Officiels/';
const DOSSIER_FICHIERS_CRENEAUX = __DIR__ . '/../../metadonnee/Image/Officiels/';
const URL_FICHIERS_CRENEAUX     = 'metadonnee/Image/Officiels/';

// Photo par défaut d'un encadrant : ne JAMAIS la supprimer du disque,
// même si elle apparaît comme "ancienne valeur" lors d'un remplacement.
const PHOTO_ENCADRANT_DEFAUT = 'metadonnee/Image/Officiels/Encadrants.png';

const EXT_IMAGE_AUTORISEES   = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
const EXT_HORAIRE_AUTORISEES = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
const TAILLE_MAX_UPLOAD      = 2 * 1024 * 1024; // 2 Mo

const TEXTES_AUTORISES = ['creneaux_titre', 'creneaux_fichier_horaire'];

/** Vérifie qu'une clé de texte est autorisée (titre fixe, ou un paragraphe d'intro creneaux_intro_pN) */
function texteAutorise(string $cle): bool
{
    return in_array($cle, TEXTES_AUTORISES, true) || preg_match('/^creneaux_intro_p\d+$/', $cle);
}

/** Sauvegarde un fichier uploadé dans $dossier et renvoie le chemin relatif (depuis la racine du site) */
function enregistrerUpload(array $fichier, string $dossier, string $urlRelative, array $extAutorisees): string
{
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erreur lors du téléversement du fichier.');
    }
    if ($fichier['size'] > TAILLE_MAX_UPLOAD) {
        throw new Exception('Le fichier dépasse la taille maximale autorisée (2 Mo).');
    }

    $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extAutorisees, true)) {
        throw new Exception('Format de fichier non autorisé (' . implode(', ', $extAutorisees) . ').');
    }

    if (!is_dir($dossier)) {
        mkdir($dossier, 0755, true);
    }

    $nomFichier = uniqid('f_', true) . '.' . $ext;
    if (!move_uploaded_file($fichier['tmp_name'], $dossier . $nomFichier)) {
        throw new Exception('Impossible d\'enregistrer le fichier sur le serveur.');
    }

    return $urlRelative . $nomFichier;
}

/**
 * Supprime du disque un fichier précédemment uploadé (photo encadrant,
 * fichier horaires...), à appeler quand il est remplacé ou que
 * l'élément associé est supprimé. Sécurisé : ne supprime jamais en
 * dehors du site, ne supprime jamais l'image par défaut, et ne fait
 * rien si le chemin est vide.
 */
function supprimerFichierUploade(string $cheminRelatif, string $defautAEviter = ''): void
{
    $cheminRelatif = trim($cheminRelatif);
    if ($cheminRelatif === '' || $cheminRelatif === $defautAEviter) {
        return;
    }
    $racine = realpath(__DIR__ . '/../../');
    $chemin = realpath($racine . '/' . $cheminRelatif);
    if ($racine && $chemin && str_starts_with($chemin, $racine) && is_file($chemin)) {
        @unlink($chemin);
    }
}

// getTexteAdmin() est fournie globalement par admin/includes/textes.php

function sauverTexteCreneaux(PDO $pdo, string $cle, string $contenu): void
{
    sauverTexte($pdo, 'creneaux', $cle, $contenu);
}

/** Valide et normalise un créneau reçu du client. Lève une Exception si invalide. */
function validerCreneau(array $c): array
{
    $jour      = trim((string) ($c['jour'] ?? ''));
    $public    = trim((string) ($c['public_concerne'] ?? ''));
    $debut     = trim((string) ($c['heure_debut'] ?? ''));
    $fin       = trim((string) ($c['heure_fin'] ?? ''));
    $encadrant = trim((string) ($c['encadrant'] ?? ''));

    if (!in_array($jour, JOURS_SEMAINE, true)) {
        throw new Exception('Jour invalide pour un créneau.');
    }
    if ($public === '' || $debut === '' || $fin === '' || $encadrant === '') {
        throw new Exception('Un créneau a des champs manquants.');
    }

    return [
        'id'              => isset($c['id']) && ctype_digit((string) $c['id']) ? (int) $c['id'] : null,
        'jour'            => $jour,
        'public_concerne' => $public,
        'heure_debut'     => $debut,
        'heure_fin'       => $fin,
        'encadrant'       => $encadrant,
        'actif'           => !empty($c['actif']) ? 1 : 0,
        'ordre'           => (int) ($c['ordre'] ?? 0),
    ];
}

/** Valide et normalise un encadrant reçu du client. Lève une Exception si invalide. */
function validerEncadrant(array $e): array
{
    $prenom = trim((string) ($e['prenom'] ?? ''));
    $nom    = trim((string) ($e['nom'] ?? ''));
    $role   = trim((string) ($e['role'] ?? ''));

    if ($prenom === '' || $nom === '' || $role === '') {
        throw new Exception('Un encadrant a des champs manquants.');
    }

    return [
        'id'     => isset($e['id']) && ctype_digit((string) $e['id']) ? (int) $e['id'] : null,
        'prenom' => $prenom,
        'nom'    => $nom,
        'role'   => $role,
        'photo'  => trim((string) ($e['photo'] ?? '')) ?: null,
        'actif'  => !empty($e['actif']) ? 1 : 0,
        'ordre'  => (int) ($e['ordre'] ?? 0),
    ];
}

// ====================================================================
//  ENCADRANTS — stockés en JSON dans `textes` (cle = 'creneaux_encadrants'),
//  et non plus dans une table dédiée (supprimée lors du nettoyage de la BDD).
//  Les fonctions ci-dessous reproduisent le comportement qu'avait la table
//  (id auto-incrémenté, CRUD) mais directement sur le tableau JSON.
// ====================================================================
const CLE_ENCADRANTS = 'creneaux_encadrants';

/** Lit la liste actuelle des encadrants (tableau JSON, jamais filtré). */
function getEncadrants(PDO $pdo): array
{
    return getTexteAdminJson($pdo, CLE_ENCADRANTS, []);
}

/** Enregistre la liste complète des encadrants en base (JSON). */
function sauverEncadrants(PDO $pdo, array $encadrants): void
{
    sauverTexteJson($pdo, 'creneaux', CLE_ENCADRANTS, $encadrants, 'Créneaux — Liste des encadrants');
}

/** Calcule le prochain id disponible (équivalent de l'auto-increment SQL). */
function prochainIdEncadrant(array $encadrants): int
{
    $max = 0;
    foreach ($encadrants as $e) {
        $max = max($max, (int) ($e['id'] ?? 0));
    }
    return $max + 1;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        switch ($_POST['action']) {

            // ---------- UPLOADS (immédiats : on a besoin du chemin pour l'aperçu) ----------
            case 'upload_photo': {
                if (empty($_FILES['fichier'])) throw new Exception('Aucun fichier reçu.');
                $chemin = enregistrerUpload($_FILES['fichier'], DOSSIER_PHOTOS_ENCADRANTS, URL_PHOTOS_ENCADRANTS, EXT_IMAGE_AUTORISEES);
                $_SESSION['creneaux_uploads_temp'][] = $chemin; // suivi pour nettoyage si jamais appliqué
                echo json_encode(['ok' => true, 'chemin' => $chemin]);
                break;
            }

            case 'upload_horaire': {
                if (empty($_FILES['fichier'])) throw new Exception('Aucun fichier reçu.');
                $chemin = enregistrerUpload($_FILES['fichier'], DOSSIER_FICHIERS_CRENEAUX, URL_FICHIERS_CRENEAUX, EXT_HORAIRE_AUTORISEES);
                $_SESSION['creneaux_uploads_temp'][] = $chemin; // suivi pour nettoyage si jamais appliqué
                echo json_encode(['ok' => true, 'chemin' => $chemin]);
                break;
            }

            // ---------- BROUILLON (aperçu non publié, stocké en session) ----------
            case 'brouillon': {
                $_SESSION['creneaux_brouillon'] = [
                    'creneaux'   => json_decode($_POST['creneaux'] ?? '[]', true) ?: [],
                    'encadrants' => json_decode($_POST['encadrants'] ?? '[]', true) ?: [],
                    'textes'     => json_decode($_POST['textes'] ?? '{}', true) ?: [],
                ];
                echo json_encode(['ok' => true]);
                break;
            }

            // ---------- APPLICATION GROUPÉE (seule action qui écrit en base) ----------
            case 'appliquer': {
                $mdp_confirm = trim($_POST['mdp_confirm'] ?? '');
                // Mot de passe COMMUN de validation (différent du mot de passe
                // personnel de connexion de chaque admin), défini dans config.php.
                if (!defined('MDP_PUBLICATION_HASH') || !password_verify($mdp_confirm, MDP_PUBLICATION_HASH)) {
                    echo json_encode(['ok' => false, 'msg' => 'Mot de passe incorrect.']);
                    exit;
                }

                $creneaux            = json_decode($_POST['creneaux'] ?? '[]', true) ?: [];
                $creneauxSupprimer   = json_decode($_POST['creneaux_supprimer'] ?? '[]', true) ?: [];
                $encadrants          = json_decode($_POST['encadrants'] ?? '[]', true) ?: [];
                $encadrantsSupprimer = json_decode($_POST['encadrants_supprimer'] ?? '[]', true) ?: [];
                $textes              = json_decode($_POST['textes'] ?? '{}', true) ?: [];

                $pdo->beginTransaction();
                try {
                    foreach ($creneauxSupprimer as $id) {
                        $pdo->prepare('DELETE FROM creneaux WHERE id = ?')->execute([(int) $id]);
                    }
                    foreach ($creneaux as $c) {
                        $c = validerCreneau($c);
                        if ($c['id']) {
                            $stmt = $pdo->prepare(
                                'UPDATE creneaux SET jour=?, public_concerne=?, heure_debut=?, heure_fin=?, encadrant=?, actif=?, ordre=? WHERE id=?'
                            );
                            $stmt->execute([$c['jour'], $c['public_concerne'], $c['heure_debut'], $c['heure_fin'], $c['encadrant'], $c['actif'], $c['ordre'], $c['id']]);
                        } else {
                            $stmt = $pdo->prepare(
                                'INSERT INTO creneaux (ordre, jour, public_concerne, heure_debut, heure_fin, encadrant, actif) VALUES (?,?,?,?,?,?,?)'
                            );
                            $stmt->execute([$c['ordre'], $c['jour'], $c['public_concerne'], $c['heure_debut'], $c['heure_fin'], $c['encadrant'], $c['actif']]);
                        }
                    }

                    // --- Encadrants : on repart de la liste actuelle en base,
                    // on retire les supprimés, on met à jour/ajoute le reste,
                    // puis on réenregistre le tableau JSON complet en une fois.
                    $encadrantsActuels = getEncadrants($pdo);
                    $parId = [];
                    foreach ($encadrantsActuels as $e) {
                        if (isset($e['id'])) $parId[(int) $e['id']] = $e;
                    }

                    foreach ($encadrantsSupprimer as $id) {
                        $id = (int) $id;
                        if (isset($parId[$id]['photo']) && $parId[$id]['photo']) {
                            supprimerFichierUploade((string) $parId[$id]['photo'], PHOTO_ENCADRANT_DEFAUT);
                        }
                        unset($parId[$id]);
                    }

                    foreach ($encadrants as $enc) {
                        $enc = validerEncadrant($enc);
                        if ($enc['id'] && isset($parId[$enc['id']])) {
                            $ancienPhoto = $parId[$enc['id']]['photo'] ?? null;
                            if ($ancienPhoto && $ancienPhoto !== $enc['photo']) {
                                supprimerFichierUploade((string) $ancienPhoto, PHOTO_ENCADRANT_DEFAUT);
                            }
                            $parId[$enc['id']] = $enc;
                        } else {
                            $enc['id']      = prochainIdEncadrant(array_values($parId));
                            $parId[$enc['id']] = $enc;
                        }
                    }

                    sauverEncadrants($pdo, array_values($parId));

                    $textesSupprimer = json_decode($_POST['textes_supprimer'] ?? '[]', true) ?: [];
                    foreach ($textesSupprimer as $cle) {
                        if (!texteAutorise($cle) || $cle === 'creneaux_titre') continue;
                        $pdo->prepare('DELETE FROM textes WHERE cle = ?')->execute([$cle]);
                    }

                    // Fichier horaires : si remplacé par un nouveau, on supprime
                    // l'ancien du disque pour ne pas laisser de fichier orphelin.
                    if (isset($textes['creneaux_fichier_horaire'])) {
                        $ancienHoraire   = getTexteAdmin($pdo, 'creneaux_fichier_horaire', '');
                        $nouveauHoraire  = trim((string) $textes['creneaux_fichier_horaire']);
                        if ($ancienHoraire !== '' && $ancienHoraire !== $nouveauHoraire) {
                            supprimerFichierUploade($ancienHoraire);
                        }
                    }

                    foreach ($textes as $cle => $contenu) {
                        if (!texteAutorise($cle)) continue;
                        sauverTexteCreneaux($pdo, $cle, trim((string) $contenu));
                    }

                    $pdo->commit();
                    unset($_SESSION['creneaux_brouillon']);
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    throw $e;
                }

                echo json_encode(['ok' => true]);
                break;
            }

            default:
                throw new Exception('Action inconnue.');
        }
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'erreur' => $e->getMessage()]);
    }
    exit;
}

// ====================================================================
//  NETTOYAGE DES FICHIERS UPLOADÉS PUIS JAMAIS RÉELLEMENT UTILISÉS
//  (photo/horaire envoyés pour l'aperçu, puis modification annulée
//  ou page quittée sans cliquer sur "Enregistrer"). Appelé à chaque
//  chargement de la page : sans effet si rien à nettoyer.
// ====================================================================
function nettoyerUploadsAbandonnes(PDO $pdo): void
{
    if (empty($_SESSION['creneaux_uploads_temp'])) {
        return;
    }

    $photosUtilisees = array_filter(array_column(getEncadrants($pdo), 'photo'));
    $horaireActuel = getTexteAdmin($pdo, 'creneaux_fichier_horaire', '');

    foreach ($_SESSION['creneaux_uploads_temp'] as $chemin) {
        $encoreUtilise = in_array($chemin, $photosUtilisees, true) || $chemin === $horaireActuel;
        if (!$encoreUtilise) {
            supprimerFichierUploade($chemin, PHOTO_ENCADRANT_DEFAUT);
        }
    }

    $_SESSION['creneaux_uploads_temp'] = [];
}

// ====================================================================
//  DONNÉES POUR L'AFFICHAGE INITIAL
// ====================================================================
nettoyerUploadsAbandonnes($pdo);

$creneaux   = $pdo->query('SELECT * FROM creneaux ORDER BY ordre, id')->fetchAll();
$encadrants = getEncadrants($pdo);
usort($encadrants, fn($a, $b) => ($a['ordre'] ?? 0) <=> ($b['ordre'] ?? 0));

$texte_titre     = getTexteAdmin($pdo, 'creneaux_titre', '');

$introParagraphes = [];
$rowsIntro = $pdo->query("SELECT cle, contenu FROM textes WHERE cle LIKE 'creneaux_intro_p%' ORDER BY cle")->fetchAll();
foreach ($rowsIntro as $r) {
    if (preg_match('/^creneaux_intro_p(\d+)$/', $r['cle'], $m)) {
        $introParagraphes[(int) $m[1]] = $r['contenu'];
    }
}
if (!$introParagraphes) {
    $ancien = getTexteAdmin($pdo, 'creneaux_intro', '');
    if ($ancien !== '') $introParagraphes[1] = $ancien;
}
ksort($introParagraphes);
if (!$introParagraphes) $introParagraphes[1] = '';
$fichier_horaire = getTexteAdmin($pdo, 'creneaux_fichier_horaire', '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Créneaux_Texte — Admin CTT Brunoy</title>

  <!-- Favicons -->
  <link rel="icon" href="../../metadonnee/Image/Officiels/Logo_32p.png" sizes="32x32" type="image/png">
  <link rel="icon" href="../../metadonnee/Image/Officiels/Logo_48p.png" sizes="48x48" type="image/png">
  <link rel="icon" href="../../metadonnee/Image/Officiels/Logo_192.png" sizes="192x192" type="image/png">
  <link rel="icon" href="../../metadonnee/Image/Officiels/Logo_512.png" sizes="512x512" type="image/png">
  <link rel="apple-touch-icon" href="../../metadonnee/Image/Officiels/apple-touch-icon.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Open+Sans:wght@400&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= SITE_URL ?>/metadonnee/CSS/global.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_layout.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_commun.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/CSS/admin_creneaux.css?v=5">
</head>
<body class="admin-page">
<div class="admin-layout">

  <?php include '../includes/sidebar.php'; ?>

  <main class="admin-contenu">
    <header class="admin-topbar">
      <a href="../textes.php" class="topbar-retour">‹ Textes des pages</a>
      <h1>Créneaux</h1>
      <p></p>
    </header>

    <div class="cr-layout">
    <div class="cr-edition">

    <!-- Onglets -->
    <nav class="cr-onglets" role="tablist">
      <button class="cr-onglet active" data-cible="onglet-horaires" type="button">Horaires</button>
      <button class="cr-onglet" data-cible="onglet-encadrants" type="button">Encadrants</button>
      <button class="cr-onglet" data-cible="onglet-textes" type="button">Texte de la page</button>
    </nav>

    <!-- ============================================================
         ONGLET HORAIRES
         ============================================================ -->
    <section id="onglet-horaires" class="cr-panneau">

      <div class="cr-liste-entete">
        <p class="cr-aide">L'ordre détermine le regroupement automatique des jours identiques qui se suivent. Rien n'est enregistré tant que tu n'as pas cliqué sur « Enregistrer toutes les modifications » en bas de page.</p>
        <button class="admin-btn-primaire" id="btn-nouveau-creneau" type="button">+ Ajouter un créneau</button>
      </div>

      <div class="cr-table-conteneur">
        <table class="cr-table" id="table-creneaux">
          <thead>
            <tr>
              <th></th>
              <th>Jour</th>
              <th>Public concerné</th>
              <th>Horaires</th>
              <th>Encadrement</th>
              <th>Actif</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($creneaux as $c): ?>
            <tr data-id="<?= (int) $c['id'] ?>"
                data-jour="<?= e($c['jour']) ?>"
                data-public="<?= e($c['public_concerne']) ?>"
                data-debut="<?= e(substr($c['heure_debut'], 0, 5)) ?>"
                data-fin="<?= e(substr($c['heure_fin'], 0, 5)) ?>"
                data-encadrant="<?= e($c['encadrant']) ?>"
                data-actif="<?= (int) $c['actif'] ?>">
              <td class="cr-reorder">
                <button class="cr-btn-icone" data-action="up" type="button" title="Monter">▲</button>
                <button class="cr-btn-icone" data-action="down" type="button" title="Descendre">▼</button>
              </td>
              <td class="cr-cell-jour"><?= e($c['jour']) ?></td>
              <td class="cr-cell-public"><?= e($c['public_concerne']) ?></td>
              <td class="cr-cell-horaire"><?= e(substr($c['heure_debut'], 0, 5)) ?> – <?= e(substr($c['heure_fin'], 0, 5)) ?></td>
              <td class="cr-cell-encadrant"><?= e($c['encadrant']) ?></td>
              <td class="cr-cell-actif"><?= $c['actif'] ? '✓' : '—' ?></td>
              <td class="cr-actions">
                <button class="admin-btn-lien" data-action="edit-creneau" type="button">Modifier</button>
                <button class="admin-btn-lien admin-btn-danger" data-action="delete-creneau" type="button">Supprimer</button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ============================================================
         ONGLET ENCADRANTS
         ============================================================ -->
    <section id="onglet-encadrants" class="cr-panneau" hidden>

      <div class="cr-liste-entete">
        <p class="cr-aide">Photo carrée recommandée. Si aucune photo n'est ajoutée, une icône générique sera affichée.</p>
        <button class="admin-btn-primaire" id="btn-nouvel-encadrant" type="button">+ Ajouter un encadrant</button>
      </div>

      <div class="cr-cartes-encadrants" id="liste-encadrants">
        <?php foreach ($encadrants as $enc): ?>
        <article class="cr-carte-encadrant"
                 data-id="<?= (int) ($enc['id'] ?? 0) ?>"
                 data-prenom="<?= e($enc['prenom']) ?>"
                 data-nom="<?= e($enc['nom']) ?>"
                 data-role="<?= e($enc['role']) ?>"
                 data-photo="<?= e($enc['photo'] ?? '') ?>"
                 data-actif="<?= (int) $enc['actif'] ?>">
          <img class="cr-carte-encadrant-photo" src="<?= SITE_URL ?>/<?= e($enc['photo'] ?: 'metadonnee/Image/Officiels/Encadrants.png') ?>" alt="">
          <div class="cr-carte-encadrant-corps">
            <strong class="cr-carte-encadrant-nom"><?= e($enc['prenom']) ?> <?= e($enc['nom']) ?></strong>
            <span class="cr-carte-encadrant-role"><?= e($enc['role']) ?></span>
          </div>
          <div class="cr-carte-encadrant-actions">
            <button class="admin-btn-lien" data-action="edit-encadrant" type="button">Modifier</button>
            <button class="admin-btn-lien admin-btn-danger" data-action="delete-encadrant" type="button">Supprimer</button>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- ============================================================
         ONGLET TEXTES
         ============================================================ -->
    <section id="onglet-textes" class="cr-panneau" hidden>

      <div class="cr-champ" data-cle="creneaux_titre">
        <label for="champ-titre">Titre de la page</label>
        <input type="text" id="champ-titre" value="<?= e($texte_titre) ?>">
        <div class="ed-btn-row"><button class="admin-btn-primaire" data-action="valider-texte" data-cle="creneaux_titre" data-source="champ-titre" type="button">✓ Valider</button></div>
      </div>

      <label class="cr-soustitre-champ">Texte d'introduction (un ou plusieurs paragraphes)</label>
      <div id="intro-paragraphes">
      <?php foreach ($introParagraphes as $n => $texte): $cle = "creneaux_intro_p{$n}"; ?>
      <div class="cr-champ" data-cle="<?= e($cle) ?>" data-existant="1">
        <label>Paragraphe <?= $n ?></label>
        <textarea id="champ-<?= e($cle) ?>" rows="4"><?= e($texte) ?></textarea>
        <div class="ed-btn-row">
          <button class="admin-btn-primaire" data-action="valider-texte" data-cle="<?= e($cle) ?>" data-source="champ-<?= e($cle) ?>" type="button">✓ Valider</button>
          <button class="admin-btn-lien admin-btn-danger" data-action="supprimer-paragraphe" type="button">Supprimer ce paragraphe</button>
        </div>
      </div>
      <?php endforeach; ?>
      </div>

      <button class="ed-btn-add" id="btn-ajouter-paragraphe" type="button">+ Ajouter un paragraphe</button>

      <div class="cr-champ">
        <label>Fichier horaires téléchargeable (image ou PDF)</label>
        <div class="cr-upload-zone" id="zone-upload-horaire" tabindex="0" role="button">
          <span id="texte-fichier-horaire"><?= $fichier_horaire !== '' ? e($fichier_horaire) : 'Cliquez ou déposez un fichier ici' ?></span>
        </div>
        <input type="file" id="input-fichier-horaire" accept=".jpg,.jpeg,.png,.webp,.pdf" hidden>
        <input type="hidden" id="champ-fichier-horaire" value="<?= e($fichier_horaire) ?>" data-cle="creneaux_fichier_horaire">
        <p class="cr-aide">Le fichier est envoyé immédiatement sur le serveur, mais le lien n'est associé à la page qu'après « Enregistrer toutes les modifications ».</p>
      </div>

    </section>

    <!-- Barre de sauvegarde groupée (collante en bas de la colonne édition) -->
    <div class="cr-barre-enregistrer">
      <button id="btn-refresh-apercu" class="admin-btn-secondaire" type="button">⟳ Rafraîchir l'aperçu</button>
      <button id="btn-enregistrer-tout" class="admin-btn-primaire" type="button">Enregistrer toutes les modifications</button>
    </div>

    </div>

    <!-- ============================================================
         APERÇU EN DIRECT (colonne collante)
         ============================================================ -->
    <div class="cr-apercu">
      <p class="cr-apercu-titre">Aperçu en direct</p>
      <iframe id="apercu-creneaux" src="<?= SITE_URL ?>/creneaux.php?apercu=1&brouillon=1" title="Aperçu créneaux"></iframe>
    </div>

    </div>

  </main>
</div>

<!-- ============================================================
     MODALE — Créneau (ajout / édition, validation locale uniquement)
     ============================================================ -->
<div class="admin-modale-overlay" id="modale-creneau" hidden>
  <div class="admin-modale">
    <h2 id="titre-modale-creneau">Ajouter un créneau</h2>
    <input type="hidden" id="creneau-id" value="">

    <div class="cr-champ">
      <label for="creneau-jour">Jour</label>
      <select id="creneau-jour">
        <?php foreach (JOURS_SEMAINE as $j): ?>
        <option value="<?= e($j) ?>"><?= e($j) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="cr-champ">
      <label for="creneau-public">Public concerné</label>
      <input type="text" id="creneau-public" placeholder="Ex : Adultes Loisir">
    </div>

    <div class="cr-champ-ligne">
      <div class="cr-champ">
        <label for="creneau-debut">Heure de début</label>
        <input type="time" id="creneau-debut">
      </div>
      <div class="cr-champ">
        <label for="creneau-fin">Heure de fin</label>
        <input type="time" id="creneau-fin">
      </div>
    </div>

    <div class="cr-champ">
      <label for="creneau-encadrant">Encadrement</label>
      <input type="text" id="creneau-encadrant" placeholder="Ex : Benjamin SABBAH">
    </div>

    <label class="cr-checkbox">
      <input type="checkbox" id="creneau-actif" checked> Visible sur le site
    </label>

    <div id="creneau-erreur" class="admin-erreur" hidden></div>

    <div class="admin-modale-actions">
      <button class="admin-btn-secondaire" id="creneau-annuler" type="button">Annuler</button>
      <button class="admin-btn-primaire" id="creneau-sauver" type="button">✓ Valider</button>
    </div>
  </div>
</div>

<!-- ============================================================
     MODALE — Encadrant (ajout / édition, validation locale uniquement)
     ============================================================ -->
<div class="admin-modale-overlay" id="modale-encadrant" hidden>
  <div class="admin-modale">
    <h2 id="titre-modale-encadrant">Ajouter un encadrant</h2>
    <input type="hidden" id="encadrant-id" value="">
    <input type="hidden" id="encadrant-photo" value="">

    <div class="cr-upload-zone" id="zone-upload-photo" tabindex="0" role="button">
      <img id="photo-apercu" src="" alt="" hidden>
      <span id="photo-placeholder">Cliquez pour ajouter une photo</span>
    </div>
    <input type="file" id="input-photo" accept=".jpg,.jpeg,.png,.webp" hidden>

    <div class="cr-champ-ligne">
      <div class="cr-champ">
        <label for="encadrant-prenom">Prénom</label>
        <input type="text" id="encadrant-prenom">
      </div>
      <div class="cr-champ">
        <label for="encadrant-nom">Nom</label>
        <input type="text" id="encadrant-nom">
      </div>
    </div>

    <div class="cr-champ">
      <label for="encadrant-role">Rôle</label>
      <input type="text" id="encadrant-role" placeholder="Ex : Entraînement Jeunes">
    </div>

    <label class="cr-checkbox">
      <input type="checkbox" id="encadrant-actif" checked> Visible sur le site
    </label>

    <div id="encadrant-erreur" class="admin-erreur" hidden></div>

    <div class="admin-modale-actions">
      <button class="admin-btn-secondaire" id="encadrant-annuler" type="button">Annuler</button>
      <button class="admin-btn-primaire" id="encadrant-sauver" type="button">✓ Valider</button>
    </div>
  </div>
</div>

<!-- ============================================================
     MODALE — Confirmation de suppression (locale)
     ============================================================ -->
<div class="admin-modale-overlay" id="modale-confirmation" hidden>
  <div class="admin-modale admin-modale--petite">
    <h2>Confirmer la suppression</h2>
    <p id="confirmation-texte">Supprimer cet élément ?</p>
    <div class="admin-modale-actions">
      <button class="admin-btn-secondaire" id="confirmation-annuler" type="button">Annuler</button>
      <button class="admin-btn-danger" id="confirmation-valider" type="button">Supprimer</button>
    </div>
  </div>
</div>

<!-- ============================================================
     MODALE — Mot de passe (seule action qui écrit en base)
     ============================================================ -->
<?php include '../includes/modale_mdp.php'; ?>

<div id="toast" class="toast" role="alert"></div>

<script>window.SITE_URL = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/admin/JS/admin_layout.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/admin_commun.js" defer></script>
<script src="<?= SITE_URL ?>/admin/JS/textes_creneaux.js?v=4" defer></script>
</body>
</html>