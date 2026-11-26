<?php
// admin/includes/auth.php
// À inclure EN PREMIER dans chaque page admin
// Vérifie que l'admin est connecté, sinon redirige vers login

require_once dirname(__DIR__, 2) . '/config.php';
require_once __DIR__ . '/textes.php';
startSecureSession();

if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_login'])) {
    redirect(SITE_URL . '/admin/login.php');
}

// Régénérer l'ID de session toutes les 30 min (sécurité)
if (empty($_SESSION['last_regen']) || time() - $_SESSION['last_regen'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regen'] = time();
}

// Variables disponibles dans toutes les pages admin
$admin_login = $_SESSION['admin_login'];
$admin_role  = $_SESSION['admin_role'] ?? 'admin';
$admin_est_superadmin = ($admin_role === 'superadmin');

/**
 * À appeler juste après avoir défini $admin_page_active, EN HAUT de
 * chaque page admin, avant toute lecture/écriture en base. Bloque
 * l'accès direct par URL à une page listée dans ADMIN_PAGES_SUPERADMIN
 * pour un compte qui n'est pas super-admin (redirection propre, pas
 * juste un lien caché dans le menu — un lien caché ne protège rien si
 * quelqu'un tape l'URL directement ou la garde en favori).
 */
function verifierAccesAdmin(string $pageActive): void
{
    global $admin_est_superadmin;
    if (in_array($pageActive, ADMIN_PAGES_SUPERADMIN, true) && !$admin_est_superadmin) {
        http_response_code(403);
        require dirname(__DIR__) . '/403.php';
        exit;
    }
}