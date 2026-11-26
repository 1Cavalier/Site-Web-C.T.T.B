<?php
// admin/logout.php
require_once dirname(__DIR__) . '/config.php';
startSecureSession();

// Détruire proprement la session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']
    );
}
session_destroy();

redirect(SITE_URL . '/admin/login.php');