<?php
// File: logout-public.php
session_start();

// Hapus semua session
session_destroy();

// Hapus cookie session jika ada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Redirect ke halaman verifikasi password
header('Location: verify-password.php');
exit;
?>