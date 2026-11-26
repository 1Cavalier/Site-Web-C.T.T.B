<?php
// ============================================================
//  admin/includes/textes.php — Lecture/écriture centralisée de
//  la table `textes` pour toutes les pages admin (Page/textes_*.php).
//  Remplace les fonctions getTexteAdmin()/sauverTexte() qui étaient
//  dupliquées et pointaient encore sur l'ancienne table `textes_page`.
// ============================================================

/** Lit une clé texte simple. */
function getTexteAdmin(PDO $pdo, string $cle, string $defaut = ''): string
{
    $stmt = $pdo->prepare('SELECT contenu FROM textes WHERE cle = ?');
    $stmt->execute([$cle]);
    $row = $stmt->fetch();
    return $row ? $row['contenu'] : $defaut;
}

/** Lit une clé JSON (liste/objet dynamique). */
function getTexteAdminJson(PDO $pdo, string $cle, array $defaut = []): array
{
    $brut = getTexteAdmin($pdo, $cle, '');
    if ($brut === '') {
        return $defaut;
    }
    $val = json_decode($brut, true);
    return is_array($val) ? $val : $defaut;
}

/** Récupère toutes les lignes dont la clé correspond à un motif LIKE. */
function getTextesAdminParMotif(PDO $pdo, string $motifLike): array
{
    $stmt = $pdo->prepare('SELECT cle, contenu FROM textes WHERE cle LIKE ? ORDER BY cle');
    $stmt->execute([$motifLike]);
    return $stmt->fetchAll();
}

/**
 * Enregistre (insert ou update) une clé texte simple.
 * $page sert à classer la clé dans l'admin (ex: 'accueil', 'creneaux').
 * $label est le nom lisible affiché en base ; à défaut, on réutilise la clé.
 */
function sauverTexte(PDO $pdo, string $page, string $cle, string $contenu, ?string $label = null, string $format = 'texte'): void
{
    $label = $label ?? $cle;
    $stmt = $pdo->prepare(
        'INSERT INTO textes (page, cle, label, contenu, format) VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE contenu = ?, format = ?'
    );
    $stmt->execute([$page, $cle, $label, $contenu, $format, $contenu, $format]);
}

/** Raccourci pour enregistrer une clé JSON (liste/objet dynamique). */
function sauverTexteJson(PDO $pdo, string $page, string $cle, array $valeur, ?string $label = null): void
{
    sauverTexte($pdo, $page, $cle, json_encode($valeur, JSON_UNESCAPED_UNICODE), $label, 'liste_json');
}

/** Supprime une clé texte. */
function supprimerTexte(PDO $pdo, string $cle): void
{
    $pdo->prepare('DELETE FROM textes WHERE cle = ?')->execute([$cle]);
}
