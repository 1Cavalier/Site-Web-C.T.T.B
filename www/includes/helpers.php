<?php
// ============================================================
//  includes/helpers.php — Fonctions communes aux pages publiques
//  Centralise la lecture de la table `textes` (anciennement
//  `textes_page`) pour éviter de redéfinir les mêmes fonctions
//  dans index.php, creneaux.php, inscription.php, boutique.php...
// ============================================================

/**
 * Lit une clé texte simple en base, avec valeur par défaut si absente.
 * Si un brouillon (aperçu admin non publié) contient cette clé, il
 * est prioritaire sur la base.
 */
function getTexte(PDO $pdo, string $cle, string $defaut = '', ?array $brouillon = null): string
{
    if ($brouillon !== null && isset($brouillon['textes'][$cle])) {
        return $brouillon['textes'][$cle];
    }
    $stmt = $pdo->prepare('SELECT contenu FROM textes WHERE cle = ?');
    $stmt->execute([$cle]);
    $row = $stmt->fetch();
    return $row ? $row['contenu'] : $defaut;
}

/**
 * Lit une clé JSON (liste/objet dynamique) en base, avec valeur par
 * défaut si absente ou invalide. Même priorité brouillon que getTexte().
 */
function getTexteJson(PDO $pdo, string $cle, array $defaut = [], ?array $brouillon = null): array
{
    if ($brouillon !== null && isset($brouillon['textes'][$cle])) {
        $val = json_decode((string) $brouillon['textes'][$cle], true);
        return is_array($val) ? $val : $defaut;
    }
    $brut = getTexte($pdo, $cle, '');
    if ($brut === '') {
        return $defaut;
    }
    $val = json_decode($brut, true);
    return is_array($val) ? $val : $defaut;
}

/**
 * Récupère toutes les lignes de `textes` dont la clé correspond à un
 * motif LIKE (ex: "accueil_carte%_titre"), triées par clé.
 */
function getTextesParMotif(PDO $pdo, string $motifLike): array
{
    $stmt = $pdo->prepare('SELECT cle, contenu FROM textes WHERE cle LIKE ? ORDER BY cle');
    $stmt->execute([$motifLike]);
    return $stmt->fetchAll();
}

/**
 * Charge le brouillon admin (aperçu non publié) pour une page donnée,
 * si et seulement si : l'URL contient ?brouillon=1, une session admin
 * valide existe, ET un brouillon a bien été préparé pour cette page
 * (clé de session "{$clePage}_brouillon", écrite par l'admin via
 * l'action "brouillon" de Page/textes_{$clePage}.php).
 *
 * Retourne directement le tableau à passer en 4e argument de getTexte()
 * / getTexteJson() (null si aucun brouillon actif). N'affecte jamais un
 * visiteur normal : sans session admin, retourne toujours null.
 *
 * Usage dans une page publique :
 *   $brouillon = chargerBrouillon('creneaux');
 *   $texte = getTexte($pdo, 'creneaux_titre', '', $brouillon);
 */
function chargerBrouillon(string $clePage): ?array
{
    if (empty($_GET['brouillon'])) {
        return null;
    }
    startSecureSession();
    $cleSession = $clePage . '_brouillon';
    if (!empty($_SESSION['admin_id']) && !empty($_SESSION[$cleSession])) {
        return $_SESSION[$cleSession];
    }
    return null;
}

/**
 * Formate une ligne de texte libre saisie depuis l'admin :
 * - échappe le HTML (sécurité)
 * - "**texte**" devient <strong>texte</strong>
 * - toute adresse e-mail détectée devient un lien mailto: cliquable
 * Utilisé par contact.php, mention-legale.php, politique-confidentialite.php.
 */
function formaterLigne(string $ligne): string
{
    $html = e($ligne);
    $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
    $html = preg_replace_callback(
        '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/',
        fn($m) => '<a href="mailto:' . $m[0] . '">' . $m[0] . '</a>',
        $html
    );
    return $html;
}

/**
 * Transforme un texte multi-paragraphes (paragraphes séparés par une
 * ligne vide dans le champ admin) en plusieurs balises <p>, chacune
 * passée par formaterLigne() pour le gras / les e-mails cliquables.
 */
function paragraphesTexte(string $texte): string
{
    $blocs = preg_split('/\n\s*\n/', trim($texte));
    $html  = '';
    foreach ($blocs as $bloc) {
        $bloc = trim($bloc);
        if ($bloc === '') continue;
        $html .= '<p>' . nl2br(formaterLigne($bloc)) . '</p>';
    }
    return $html;
}

/**
 * Formatage riche pour un texte libre saisi depuis l'admin, SÛR : le HTML
 * est d'abord entièrement échappé, puis on ne réinjecte que nos propres
 * balises. Gère les liens Markdown [libellé](url), les URLs nues, le gras
 * **texte** et les retours à la ligne. Seules les URL http(s)/mailto sont
 * acceptées (anti-javascript:). Utilisé par inscription.php.
 */
function formaterRichTexte(string $texte): string
{
    $html = e($texte);

    $jetons = [];
    $poser = function (string $url, string $libelle) use (&$jetons): string {
        $i = count($jetons);
        $jetons[$i] = '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . $libelle . '</a>';
        return "\x00LIEN{$i}\x00";
    };

    $html = preg_replace_callback(
        '/\[([^\]]+)\]\((https?:\/\/[^\s)]+|mailto:[^\s)]+)\)/',
        fn($m) => $poser($m[2], $m[1]),
        $html
    );
    $html = preg_replace_callback(
        '/(https?:\/\/[^\s<)]+)/',
        fn($m) => $poser($m[1], $m[1]),
        $html
    );
    $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
    $html = nl2br($html, false);
    $html = preg_replace_callback('/\x00LIEN(\d+)\x00/', fn($m) => $jetons[(int) $m[1]] ?? '', $html);

    return $html;
}

/**
 * Récupère une série de paragraphes numérotés (ex: clés "creneaux_intro_p1",
 * "creneaux_intro_p2"...) triés par numéro, en tenant compte du brouillon.
 * Utilisé partout où l'admin peut librement ajouter/retirer des paragraphes
 * (accueil > histoire, créneaux > intro...).
 *
 * $prefixe doit inclure le "_p" final, ex: "accueil_histoire_p".
 */
function getParagraphesNumerotes(PDO $pdo, string $prefixe, ?array $brouillon = null): array
{
    $paras = [];
    if ($brouillon !== null && !empty($brouillon['textes']) && is_array($brouillon['textes'])) {
        foreach ($brouillon['textes'] as $cle => $contenu) {
            if (preg_match('/^' . preg_quote($prefixe, '/') . '(\d+)$/', $cle, $m)) {
                $paras[(int) $m[1]] = $contenu;
            }
        }
    }
    if (!$paras) {
        $rows = getTextesParMotif($pdo, $prefixe . '%');
        foreach ($rows as $r) {
            if (preg_match('/^' . preg_quote($prefixe, '/') . '(\d+)$/', $r['cle'], $m)) {
                $paras[(int) $m[1]] = $r['contenu'];
            }
        }
    }
    ksort($paras);
    return array_values($paras);
}

/**
 * Clé technique "AAAA-AAAA" (ou SAISON_SOUVENIR_CLE) à partir de deux
 * années. Utilisé par galerie.php et admin/galerie.php.
 */
function saisonCle(int $anneeDebut, int $anneeFin): string
{
    if ($anneeDebut === 0 && $anneeFin === 0) return SAISON_SOUVENIR_CLE;
    return $anneeDebut . '-' . $anneeFin;
}

/** Libellé lisible d'une clé de saison (gère le cas spécial "Souvenirs passés"). */
function saisonLabel(string $cle): string
{
    return $cle === SAISON_SOUVENIR_CLE ? SAISON_SOUVENIR_LABEL : $cle;
}

/** Classe CSS courte associée à une catégorie de galerie (pour les badges/pastilles). */
function slugCategorie(string $categorie): string
{
    return match ($categorie) {
        'Tournoi'      => 'tournoi',
        'Vie du Club'  => 'vie-club',
        'Stage'        => 'stage',
        default        => 'autre',
    };
}

/**
 * Supprime définitivement les événements du calendrier terminés depuis
 * plus de 2 ans (date_fin, ou date_debut si l'événement n'a pas de date
 * de fin, antérieure à aujourd'hui - 2 ans). Purge la table petit à petit
 * au fil du temps SANS cron ni EVENT MySQL (souvent indisponibles en
 * hébergement mutualisé) : appelée simplement à chaque affichage de
 * calendrier.php (public ET admin). Requête légère et indexée
 * (idx_calendrier_dates) : sans effet la grande majorité des visites,
 * puisqu'il n'y a rien à supprimer la plupart du temps.
 * Volontairement silencieuse en cas d'échec : une page ne doit jamais
 * planter à cause d'une tâche de maintenance annexe.
 */
function purgerAnciensEvenementsCalendrier(PDO $pdo): void
{
    try {
        $pdo->exec(
            'DELETE FROM calendrier
             WHERE COALESCE(date_fin, date_debut) < (NOW() - INTERVAL 2 YEAR)'
        );
    } catch (Throwable $e) {
        // Silencieux : purge annexe, ne doit jamais casser l'affichage de la page.
    }
}