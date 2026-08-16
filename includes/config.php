<?php
ob_start(); // Output buffering

// ========== KONFIGURASI SESSION UNTUK 2 MINGGU ==========
// Set session cookie parameters SEBELUM session_start()
$sessionLifetime = 60 * 60 * 24 * 14; // 2 minggu dalam detik

session_set_cookie_params([
    'lifetime' => $sessionLifetime,
    'path' => '/',
    'domain' => '', // Biarkan kosong untuk domain saat ini
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // Auto detect HTTPS
    'httponly' => true, // Mencegah akses JavaScript ke cookie session
    'samesite' => 'Lax' // Proteksi CSRF
]);

// Set PHP session configuration
ini_set('session.gc_maxlifetime', $sessionLifetime); // Max umur data session di server
ini_set('session.cookie_lifetime', $sessionLifetime); // Umur cookie session

// Mulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-refresh session untuk mencegah garbage collector menghapus session aktif
if (isset($_SESSION['admin'])) {
    // Jika sudah login, update last activity
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
    }
    
    // OPSIONAL: Idle timeout 30 menit (keamanan ekstra)
    // Hapus komentar di bawah jika ingin auto logout setelah tidak aktif 30 menit
    /*
    $idleTimeout = 30 * 60; // 30 menit
    if (time() - $_SESSION['last_activity'] > $idleTimeout) {
        // Tidak aktif terlalu lama, logout otomatis
        session_unset();
        session_destroy();
        header('Location: ../login/');
        exit;
    }
    */
    $_SESSION['last_activity'] = time();
    
    // Regenerasi session ID secara periodik (setiap 24 jam)
    if (!isset($_SESSION['last_regeneration'])) {
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 60 * 60 * 24) { // 24 jam
        session_regenerate_id(true); // Ganti session ID untuk keamanan
        $_SESSION['last_regeneration'] = time();
    }
}

// ========== KONFIGURASI DATABASE ==========
define('DB_HOST', 'localhost'); 
define('DB_NAME', 'biwhffga_kos');
define('DB_USER', 'biwhffga_isa');
define('DB_PASS', 'Adadeh123456!!');
define('DB_CHAR', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHAR;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}
?>