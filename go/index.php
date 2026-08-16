<?php
// --- CONFIGURATION START ---
$configured = true;
$dbType = 'sqlite'; // Database type: 'sqlite', 'mysql', or 'pgsql'
$dbHost = 'localhost';
$dbName = 'url_shortener';
$dbUser = 'root';
$dbPass = '';
$dbPort = ''; // Optional: MySQL default 3306, PostgreSQL default 5432

// Customize App Appearance
$appTitle = 'URL Shortener'; // Nama Aplikasi
$appLogo = 'logo.png';       // Variabel tetap ada agar tidak error, tapi tidak akan dirender
$appFavicon = 'favicon.ico'; // Nama file favicon (harus ada di folder yang sama)
$appLang = 'en';             // Language: 'en' or 'id'

// Database Optimization Settings
$enableIndexes = true;        // Enable automatic index creation (recommended: true)
$dataRetentionDays = 365;     // Keep visit data for X days (0 = keep forever, recommended: 365)
$enableDailySummary = true;   // Enable daily statistics summary table (recommended: true for >100K visits)
$autoArchiveOldData = false;  // Automatically archive old data (recommended: true for >1M visits)

// API Settings
$apiEnabled = true;
$apiAllowedUserAgents = 'google,Sheets,googlebot,Mozilla'; // Default allowed user agents
$apiAllowedIPs = ''; // Comma separated IPs, empty means all IPs allowed
$apiTokenExpiry = 3600; // Token lifetime in seconds (default 1 hour)
$apiAuthType = 'auto'; // Authentication Type: 'api_key', 'jwt', 'paseto', 'auto' (detect)
$apiSecret = 'c31a3c76e2ce13729fe135c73e595e07ce374d97a466736c98ef6b0ab617dc8b'; // Secret key for JWT/PASETO
// --- CONFIGURATION END ---

// --- TOKEN HELPERS ---
if (!class_exists('SimpleJWT')) {
class SimpleJWT {
    public static function encode($payload, $secret) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode($payload);
        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $secret, true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    public static function decode($jwt, $secret) {
        $parts = explode('.', $jwt);
        if (count($parts) != 3) return null;
        $header = $parts[0];
        $payload = $parts[1];
        $signatureProvided = $parts[2];
        $signature = hash_hmac('sha256', $header . "." . $payload, $secret, true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        if (!hash_equals($base64UrlSignature, $signatureProvided)) return null;
        return json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $payload)), true);
    }
}
}

if (!class_exists('SimplePaseto')) {
class SimplePaseto {
    // v2.local Implementation (Requires Sodium)
    public static function encode($payload, $secret) {
        if (!function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt')) return null;
        
        // Convert hex secret to binary if needed
        if (strlen($secret) === 64 && ctype_xdigit($secret)) {
            $secret = hex2bin($secret);
        }

        $header = 'v2.local.';
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $message = json_encode($payload);
        $ad = $header; // Footer is empty
        $footer = '';
        
        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
            $message,
            $ad,
            $nonce,
            $secret
        );
        
        return $header . str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($nonce . $ciphertext . $footer));
    }

    public static function decode($token, $secret) {
         if (!function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_decrypt')) return null;

        // Convert hex secret to binary if needed
        if (strlen($secret) === 64 && ctype_xdigit($secret)) {
            $secret = hex2bin($secret);
        }

        $parts = explode('.', $token);
        if (count($parts) < 3 || $parts[0] !== 'v2' || $parts[1] !== 'local') return null;
        
        $payload = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[2]));
        $nonce = substr($payload, 0, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ciphertext = substr($payload, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        
        $footer = isset($parts[3]) ? base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[3])) : '';
        $header = 'v2.local.';
        $ad = $header . $footer;
        
        $decrypted = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($ciphertext, $ad, $nonce, $secret);
        return $decrypted ? json_decode($decrypted, true) : null;
    }
}
}


// --- TRANSLATIONS ---
if (!function_exists('getTranslations')) {
function getTranslations() {
    return [
        'en' => [
            'setup_wizard' => 'Setup Wizard',
            'setup_config' => 'Initial Configuration Setup',
            'select_theme' => 'Select Theme',
            'db_type' => 'Database Type',
            'sqlite_opt' => 'SQLite (No Setup)',
            'mysql_opt' => 'MySQL / MariaDB',
            'db_host' => 'Database Host',
            'db_name' => 'Database Name',
            'db_user' => 'Database User',
            'db_pass' => 'Database Password',
            'save_install' => 'Save & Install',
            'login' => 'Login',
            'register' => 'Register',
            'username' => 'Username',
            'password' => 'Password',
            'login_btn' => 'Login',
            'dashboard' => 'Dashboard',
            'logout' => 'Logout',
            'shorten_url' => 'Shorten URL',
            'long_url' => 'Long URL',
            'short_code' => 'Custom Short Code (Optional)',
            'shorten_btn' => 'Shorten',
            'my_urls' => 'My URLs',
            'search' => 'Search URL...',
            'original_url' => 'Original URL',
            'short_url' => 'Short URL',
            'views' => 'Views',
            'created' => 'Created',
            'actions' => 'Actions',
            'stats' => 'Stats',
            'delete' => 'Delete',
            'edit' => 'Edit',
            'copy' => 'Copy',
            'next' => 'Next',
            'prev' => 'Prev',
            'error_404' => 'URL Not Found',
            'error_title' => 'Error',
            'error_csrf' => 'Invalid CSRF Token',
            'stats_title' => 'Link Statistics',
            'target' => 'Target',
            'total_clicks' => 'Total Clicks',
            'unique_clicks' => 'Unique Clicks',
            'top_country' => 'Top Country',
            'main_device' => 'Main Device',
            'click_trend' => 'Click Trend (Daily)',
            'traffic_source' => 'Traffic Source',
            'location_country' => 'Location (Country)',
            'operating_system' => 'Operating System',
            'browser' => 'Browser',
            'visit_history' => 'Visit History (Last 50)',
            'time' => 'Time',
            'location' => 'Location',
            'source' => 'Source',
            'visitors' => 'Visitors',
            'click_count' => 'Click Count',
            'download_qr' => 'Download QR',
            'link_copied' => 'Link copied',
            'copy_failed' => 'Copy failed',
            'reset' => 'Reset',
            'register' => 'Register',
            'register_btn' => 'Register',
            'have_account' => 'Already have an account?',
            'username_col' => 'Username',
            'action_col' => 'Action',
            'api_title' => 'API Settings',
            'api_enabled' => 'Enable API',
            'api_secret' => 'API Secret Key',
            'api_allowed_ua' => 'Allowed User Agents',
            'api_allowed_ips' => 'Allowed IP Whitelist',
            'api_expiry' => 'Token Expiry (seconds)',
            'api_usage_url' => 'API Usage Example',
            'api_test' => 'Test API',
            'api_manage' => 'Manage API',
            'your_api_key' => 'Your Personal API Key',
            'confirm_regen_key' => 'Are you sure you want to regenerate your API Key? All your old static links will stop working!',
            'regen_key_btn' => 'Regenerate API Key',
            'api_auth_auto' => 'Auto (Detect)',
            'global_api_settings' => 'Global API Restrictions',
            'example_token_url' => 'Usage URL (Dynamic Token)',
            'example_session_url' => 'Usage URL (Active Session)',
            'session_url_help' => 'This link only works while you are logged in this browser.'
        ],
        'id' => [
            'setup_wizard' => 'Wizard Instalasi',
            'setup_config' => 'Konfigurasi Awal',
            'select_theme' => 'Pilih Tema',
            'db_type' => 'Tipe Database',
            'sqlite_opt' => 'SQLite (Tanpa Setup)',
            'mysql_opt' => 'MySQL / MariaDB',
            'db_host' => 'Host Database',
            'db_name' => 'Nama Database',
            'db_user' => 'User Database',
            'db_pass' => 'Password Database',
            'save_install' => 'Simpan & Instal',
            'login' => 'Masuk',
            'register' => 'Daftar',
            'username' => 'Username',
            'password' => 'Password',
            'login_btn' => 'Masuk',
            'dashboard' => 'Dashboard',
            'logout' => 'Keluar',
            'shorten_url' => 'Pendekkan URL',
            'long_url' => 'URL Panjang',
            'short_code' => 'Kode Kustom (Opsional)',
            'shorten_btn' => 'Pendekkan',
            'my_urls' => 'URL Saya',
            'search' => 'Cari URL...',
            'original_url' => 'URL Asli',
            'short_url' => 'URL Pendek',
            'views' => 'Dilihat',
            'created' => 'Dibuat',
            'actions' => 'Aksi',
            'stats' => 'Statistik',
            'delete' => 'Hapus',
            'edit' => 'Edit',
            'copy' => 'Salin',
            'next' => 'Lanjut',
            'prev' => 'Kembali',
            'error_404' => 'URL Tidak Ditemukan',
            'error_title' => 'Galat',
            'error_csrf' => 'Token CSRF Tidak Valid',
            'stats_title' => 'Statistik Link',
            'target' => 'Target',
            'total_clicks' => 'Total Klik',
            'unique_clicks' => 'Klik Unik',
            'top_country' => 'Negara Teratas',
            'main_device' => 'Perangkat Utama',
            'click_trend' => 'Tren Klik (Harian)',
            'traffic_source' => 'Sumber Trafik',
            'location_country' => 'Lokasi (Negara)',
            'operating_system' => 'Sistem Operasi',
            'browser' => 'Browser',
            'visit_history' => 'Riwayat Kunjungan (Terakhir 50)',
            'time' => 'Waktu',
            'location' => 'Lokasi',
            'source' => 'Sumber',
            'visitors' => 'Pengunjung',
            'click_count' => 'Jumlah Klik',
            'download_qr' => 'Download QR',
            'link_copied' => 'Link berhasil disalin',
            'copy_failed' => 'Gagal menyalin',
            'reset' => 'Reset',
            'register' => 'Registrasi',
            'register_btn' => 'Daftar',
            'have_account' => 'Sudah punya akun?',
            'username_col' => 'Username',
            'action_col' => 'Aksi',
            'api_title' => 'Pengaturan API',
            'api_enabled' => 'Aktifkan API',
            'api_secret' => 'Kunci Rahasia API',
            'api_allowed_ua' => 'User Agent yang Diizinkan',
            'api_allowed_ips' => 'IP Whitelist yang Diizinkan',
            'api_expiry' => 'Masa Berlaku Token (detik)',
            'api_usage_url' => 'Contoh URL API',
            'api_test' => 'Test API',
            'api_manage' => 'Kelola API',
            'your_api_key' => 'Kunci API Pribadi Anda',
            'confirm_regen_key' => 'Yakin ingin meregenerasi kunci API Anda? Semua link statis lama Anda tidak akan berfungsi lagi!',
            'regen_key_btn' => 'Regenerasi Kunci API',
            'api_auth_auto' => 'Auto (Deteksi)',
            'global_api_settings' => 'Pembatasan API Global',
            'example_token_url' => 'URL Siap Pakai (Token Dinamis)',
            'example_session_url' => 'URL Siap Pakai (Sesi Aktif)',
            'session_url_help' => 'Link ini hanya berfungsi selama Anda login di browser ini.'
        ]
    ];
}
}

// Helper for Translation
if (!function_exists('__')) {
    function __($key) {
        global $appLang;
        static $translations = null;
        if ($translations === null) {
            $translations = getTranslations();
        }
        return $translations[$appLang][$key] ?? ($translations['en'][$key] ?? $key);
    }
}

// Helper for Theme CSS (SADERA THEME OVERRIDE)
if (!function_exists('renderThemeCss')) {
function renderThemeCss() {
    echo "<style>
            @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
            
            :root {
                --bg-body: #1a1a1a;
                --bg-gradient: radial-gradient(circle at top right, #2b1f1a, #1a1a1a);
                --card-bg: rgba(0, 0, 0, 0.4);
                --primary-dark: #f8f6f3;
                --accent: #ad6c4e;
                --accent-hover: #c27a58;
                --text-main: #e0e0e0;
                --text-muted: #a0a0a0;
                --border: rgba(255, 255, 255, 0.15);
                --success: #4ade80;
                --danger: #ff6b6b;
                --warning: #fcd34d;
            }

            body { 
                font-family: 'Poppins', sans-serif !important; 
                background-color: var(--bg-body) !important;
                background-image: var(--bg-gradient) !important;
                background-attachment: fixed !important;
                color: var(--text-main) !important; 
                transition: all 0.3s ease; 
                min-height: 100vh; 
            }
            
            /* Transparent Heros */
            .hero.is-light, .hero.is-danger, .hero { background: transparent !important; color: var(--text-main); }
            
            /* Sadéra Cards / Boxes */
            .box, .card, .modal-card-body, .modal-content { 
                background: var(--card-bg) !important; 
                color: var(--text-main) !important; 
                box-shadow: 0 15px 40px rgba(0,0,0,0.5) !important; 
                border: 1px solid var(--border) !important; 
                border-radius: 16px !important; 
                backdrop-filter: blur(10px);
            }
            .modal-card-head { 
                background: var(--bg-body) !important;
                border-bottom: 1px solid var(--border) !important; 
                border-top: none; border-left: none; border-right: none; 
            }
            .modal-card-title { color: var(--primary-dark) !important; font-weight: 600; }
            .delete { background-color: rgba(255,255,255,0.1); }
            .delete:hover { background-color: rgba(255,255,255,0.3); }
            
            /* Typography */
            .title { color: var(--primary-dark) !important; font-weight: 600; letter-spacing: 0.5px; }
            .subtitle, .heading { color: var(--text-muted) !important; font-weight: 400; }
            .label { color: var(--text-muted) !important; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;}
            
            /* Forms & Inputs */
            .input, .textarea, .select select { 
                background-color: rgba(0,0,0,0.5) !important; 
                color: var(--text-main) !important; 
                border-color: var(--border) !important; 
                box-shadow: none !important; 
                border-radius: 8px !important; 
                font-family: 'Poppins', sans-serif !important;
            }
            .input:focus, .textarea:focus, .select select:focus { 
                border-color: var(--accent) !important; 
                box-shadow: 0 0 0 0.125em rgba(173, 108, 78, 0.25) !important; 
            }
            .input::placeholder, .textarea::placeholder { color: var(--text-muted); opacity: 0.5; }
            
            /* Buttons */
            .button { box-shadow: none !important; border-radius: 8px !important; font-weight: 600 !important; transition: all 0.3s !important; border: none !important; font-family: 'Poppins', sans-serif !important;}
            .button.is-primary, .button.is-info, .button.is-link { background-color: var(--accent) !important; color: #fff !important; }
            .button.is-primary:hover, .button.is-info:hover, .button.is-link:hover { background-color: var(--accent-hover) !important; transform: translateY(-2px); }
            .button.is-light { background-color: rgba(255,255,255,0.05) !important; border: 1px solid var(--border) !important; color: var(--text-main) !important; }
            .button.is-light:hover { background-color: rgba(255,255,255,0.15) !important; color: var(--accent) !important; border-color: var(--accent) !important; transform: translateY(-2px); }
            .button.has-text-danger { color: var(--danger) !important; }
            .button.is-danger { background-color: rgba(220,38,38,0.1) !important; color: var(--danger) !important; border: 1px solid rgba(220,38,38,0.3) !important; }
            .button.is-danger:hover { background-color: var(--danger) !important; color: #fff !important; }

            /* Notifications */
            .notification { background: rgba(0,0,0,0.5) !important; border: 1px solid var(--border) !important; backdrop-filter: blur(5px); color: var(--text-main) !important;}
            .notification.is-success { border-color: var(--success) !important; color: var(--success) !important; }
            .notification.is-danger { border-color: var(--danger) !important; color: var(--danger) !important; }
            .notification.is-warning { border-color: var(--warning) !important; color: var(--warning) !important; }
            
            /* Tables */
            .table { background-color: transparent !important; color: var(--text-main) !important; }
            .table thead td, .table thead th { color: var(--accent) !important; border-bottom: 2px solid var(--border) !important; font-weight: 600; font-size: 0.75rem; letter-spacing: 0.5px; text-transform: uppercase;}
            .table.is-striped tbody tr:not(.is-selected):nth-child(even) { background-color: rgba(255,255,255, 0.02) !important; }
            .table.is-hoverable tbody tr:not(.is-selected):hover { background-color: rgba(255,255,255, 0.06) !important; }
            .table td, .table th { border-bottom: 1px solid var(--border) !important; border-top: none; border-left: none; border-right: none; color: var(--text-main); vertical-align: middle; }
            
            /* Links */
            a { color: var(--accent); font-weight: 500; text-decoration: none; transition: color 0.2s; }
            a:hover { color: var(--accent-hover); text-decoration: underline; }
            
            /* Tags & Pagination */
            .tag { background: rgba(255,255,255,0.1) !important; color: var(--text-main) !important; border: 1px solid var(--border); }
            .tabs a { border-bottom-color: var(--border) !important; color: var(--text-muted) !important; }
            .tabs li.is-active a { border-bottom-color: var(--accent) !important; color: var(--accent) !important; }
            .pagination-link, .pagination-previous, .pagination-next { background: rgba(0,0,0,0.5) !important; border-color: var(--border) !important; color: var(--text-main) !important; border-radius: 8px;}
            .pagination-link.is-current { background: var(--accent) !important; border-color: var(--accent) !important; color: #fff !important; }
            .pagination-link:hover, .pagination-previous:hover, .pagination-next:hover { background: rgba(255,255,255,0.1) !important; border-color: var(--accent) !important; color: var(--accent) !important;}
            
            /* Sadéra Topbar */
            .sadera-topbar {
                background: rgba(26, 26, 26, 0.9);
                backdrop-filter: blur(10px);
                padding: 15px 30px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                border-bottom: 1px solid var(--border);
                margin-bottom: 30px;
                position: sticky;
                top: 0;
                z-index: 99;
            }
            .sadera-brand { display: flex; align-items: center; gap: 15px; }
            .sadera-logo { height: 35px; filter: brightness(0) invert(1) drop-shadow(0 2px 4px rgba(0,0,0,0.5)); transition: transform 0.3s; }
            .sadera-logo:hover { transform: scale(1.05); }
            .sadera-divider { height: 24px; width: 1px; background: var(--border); }
            .sadera-text { font-weight: 600; color: var(--accent); letter-spacing: 2px; font-size: 14px; text-transform: uppercase; }
            
            .sadera-nav-links { display: flex; gap: 10px; align-items: center; }
            .sadera-nav-links a { color: var(--text-muted); text-decoration: none; font-weight: 500; font-size: 12px; padding: 8px 14px; border-radius: 6px; transition: 0.3s; }
            .sadera-nav-links a:hover { background: rgba(255,255,255,0.05); color: var(--text-main); }
            .sadera-nav-links a.active { color: #fff; background: var(--accent); box-shadow: 0 4px 10px rgba(173, 108, 78, 0.2); }
            .sadera-nav-links a.btn-logout { border: 1px solid var(--border); color: var(--danger) !important; font-weight: 600 !important; }

            @media screen and (max-width: 768px) {
                .sadera-topbar { flex-direction: column; gap: 15px; padding: 15px; }
                .sadera-nav-links { flex-wrap: wrap; justify-content: center; }
                
                .table.is-responsive-cards thead { display: none; }
                .table.is-responsive-cards tbody tr { display: block; margin-bottom: 1rem; border: 1px solid var(--border); border-radius: 12px; padding: 1rem; background: var(--card-bg); }
                .table.is-responsive-cards tbody td { display: flex; justify-content: space-between; align-items: center; border: none !important; padding: 0.5rem 0; text-align: right; background: transparent; color: var(--text-main); border-bottom: 1px dashed var(--border) !important; }
                .table.is-responsive-cards tbody td:before { content: attr(data-label); font-weight: 600; color: var(--primary-dark); text-align: left; font-size: 0.8rem; text-transform: uppercase; opacity: 0.7;}
                .table.is-responsive-cards tbody td:last-child { border-bottom: none !important; justify-content: flex-end;}
            }
          </style>";
}
}

if (!function_exists('renderThemeScript')) {
function renderThemeScript() {
    // Blanked out, since Sadéra Theme is fixed.
    echo "<script></script>";
}
}

// Helper for Error Pages (Early Declaration)
if (!function_exists('renderErrorPage')) {
function renderErrorPage($title, $message, $showRetry = false) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'><title>" . __('error_title') . " - $title</title>";
    echo "<link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css'>";
    echo "<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>";
    renderThemeCss();
    renderThemeScript();
    echo "<style>body { display: flex; align-items: center; justify-content: center; }</style>";
    echo "</head><body>";
    echo "<div class='container'><div class='columns is-centered'><div class='column is-6'>";
    echo "<div class='box has-text-centered p-6'>";
    echo "<div class='icon is-large has-text-danger mb-4'><i class='fas fa-exclamation-triangle fa-3x'></i></div>";
    echo "<h1 class='title is-4'>$title</h1>";
    echo "<p class='subtitle is-6'>$message</p>";
    if ($showRetry) {
        echo "<a href='" . $_SERVER['REQUEST_URI'] . "' class='button is-primary mt-4'>Coba Lagi</a>";
    }
    echo "</div></div></div></div>";
    echo "</body></html>";
    exit;
}
}

// PHP CLI Server Static File Handling
if (php_sapi_name() === 'cli-server') {
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    // Skip static file handling for API routes - let PHP handle them
    // Check if path does NOT start with /api (with or without BASE_PATH)
    $isApiPath = (strpos($requestUri, '/api') !== false && strpos($requestUri, '/api') < 5);
    if (!$isApiPath) {
        $file = __DIR__ . $requestUri;
        if (is_file($file)) {
            return false;
        }
    }
}

// Determine BASE_PATH
$scriptPath = $_SERVER['SCRIPT_NAME'];
$basePath = dirname($scriptPath);
$basePath = str_replace('\\', '/', $basePath);
if ($basePath === '/') {
    $basePath = '';
} else {
    $basePath = rtrim($basePath, '/');
}
define('BASE_PATH', $basePath);

// --- SETUP WIZARD LOGIC ---
if (!$configured) {
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $type = $_POST['db_type'] ?? 'sqlite';
        $host = $_POST['db_host'] ?? 'localhost';
        $name = $_POST['db_name'] ?? 'url_shortener';
        $user = $_POST['db_user'] ?? 'root';
        $pass = $_POST['db_pass'] ?? '';
        $port = $_POST['db_port'] ?? '';

        // Test Connection
        try {
            if ($type === 'mysql') {
                $portStr = $port ?: '3306';
                $dsn = "mysql:host=$host;port=$portStr;dbname=$name;charset=utf8mb4";
                try {
                    $pdoTest = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                } catch (PDOException $e) {
                    if ($e->getCode() == 1049) { // Unknown database
                        $dsnNoDb = "mysql:host=$host;port=$portStr;charset=utf8mb4";
                        $pdoTest = new PDO($dsnNoDb, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                        $pdoTest->exec("CREATE DATABASE IF NOT EXISTS `$name`");
                        $dsn = "mysql:host=$host;port=$portStr;dbname=$name;charset=utf8mb4";
                        $pdoTest = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    } else {
                        throw $e;
                    }
                }
            } elseif ($type === 'pgsql') {
                $portStr = $port ?: '5432';
                $dsn = "pgsql:host=$host;port=$portStr;dbname=$name";
                try {
                    $pdoTest = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                } catch (PDOException $e) {
                    // Try to create database if it doesn't exist
                    if (strpos($e->getMessage(), 'does not exist') !== false) {
                        $dsnNoDb = "pgsql:host=$host;port=$portStr;dbname=postgres";
                        $pdoTest = new PDO($dsnNoDb, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                        $pdoTest->exec("CREATE DATABASE $name");
                        $dsn = "pgsql:host=$host;port=$portStr;dbname=$name";
                        $pdoTest = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    } else {
                        throw $e;
                    }
                }
            } else {
                // SQLite
                $dbFile = __DIR__ . '/url_shortener.sqlite';
                if (!is_writable(__DIR__)) {
                   throw new Exception("Directory tidak writable. Tidak bisa membuat file SQLite.");
                }
            }

            // Connection is OK. Update this file dynamically.
            $content = file_get_contents(__FILE__);
            
            $updates = [
                'configured' => 'true',
                'dbType' => "'" . addslashes($type) . "'",
                'dbHost' => "'" . addslashes($host) . "'",
                'dbName' => "'" . addslashes($name) . "'",
                'dbUser' => "'" . addslashes($user) . "'",
                'dbPass' => "'" . addslashes($pass) . "'",
                'dbPort' => "'" . addslashes($port) . "'"
            ];

            $newContent = $content;
            foreach ($updates as $key => $val) {
                $pattern = '/\$' . $key . '\s*=\s*.*?;/';
                $newContent = preg_replace($pattern, '$' . $key . ' = ' . $val . ';', $newContent);
            }

            if ($newContent === null || $newContent === $content) {
                throw new Exception("Gagal mengupdate konfigurasi file.");
            }

            if (file_put_contents(__FILE__, $newContent) === false) {
                throw new Exception("Gagal menulis ke file index.php.");
            }

            // Redirect to self
            header('Location: ' . BASE_PATH . '/');
            exit;

        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }

    // Render Setup Form
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'><title>" . __('setup_wizard') . "</title>";
    echo "<link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css'>";
    echo "<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>";
    renderThemeCss();
    renderThemeScript();
    echo "</head><body>";
    echo "<section class='hero is-fullheight'>";
    echo "<div class='hero-body'><div class='container'><div class='columns is-centered'><div class='column is-5'>";
    echo "<div class='box'>";
    echo "<div class='has-text-centered mb-5'>";
    echo "<h1 class='title is-4 mt-3'>$appTitle</h1><p class='subtitle is-6'>" . __('setup_config') . "</p>";
    echo "</div>";
    
    if ($error) echo "<div class='notification is-danger'>$error</div>";

    echo "<form method='post'>";
    echo "<div class='field'><label class='label'>" . __('db_type') . "</label><div class='control'>";
    echo "<div class='select is-fullwidth'><select name='db_type' id='dbType' onchange='toggleFields()'>";
    echo "<option value='sqlite'>" . __('sqlite_opt') . "</option><option value='mysql'>" . __('mysql_opt') . "</option><option value='pgsql'>PostgreSQL</option>";
    echo "</select></div></div></div>";

    echo "<div id='mysqlFields' style='display:none;'>";
    echo "<div class='field'><label class='label'>" . __('db_host') . "</label><div class='control has-icons-left'><input class='input' type='text' name='db_host' value='localhost'><span class='icon is-small is-left'><i class='fas fa-server'></i></span></div></div>";
    echo "<div class='field'><label class='label'>" . __('db_name') . "</label><div class='control has-icons-left'><input class='input' type='text' name='db_name' value='url_shortener'><span class='icon is-small is-left'><i class='fas fa-database'></i></span></div></div>";
    echo "<div class='field'><label class='label'>" . __('db_user') . "</label><div class='control has-icons-left'><input class='input' type='text' name='db_user' value='root'><span class='icon is-small is-left'><i class='fas fa-user'></i></span></div></div>";
    echo "<div class='field'><label class='label'>" . __('db_pass') . "</label><div class='control has-icons-left'><input class='input' type='password' name='db_pass'><span class='icon is-small is-left'><i class='fas fa-key'></i></span></div></div>";
    echo "<div class='field'><label class='label'>Port (Optional)</label><div class='control has-icons-left'><input class='input' type='text' name='db_port' placeholder='3306 for MySQL, 5432 for PostgreSQL'><span class='icon is-small is-left'><i class='fas fa-plug'></i></span></div></div>";
    echo "</div>";

    echo "<div class='field mt-5'><button class='button is-primary is-fullwidth' type='submit'>" . __('save_install') . "</button></div>";
    echo "</form>";
    
    echo "</div></div></div></div></div></section>";
    
    echo "<script>
    function toggleFields() {
        var type = document.getElementById('dbType').value;
        document.getElementById('mysqlFields').style.display = (type === 'mysql' || type === 'pgsql') ? 'block' : 'none';
    }
    </script>";
    
    echo "</body></html>";
    exit;
}

if ($dbType === 'mysql') {
    $port = $dbPort ?: '3306';
    $dsn = "mysql:host=$dbHost;port=$port;dbname=$dbName;charset=utf8mb4";
    $user = $dbUser;
    $pass = $dbPass;
} elseif ($dbType === 'pgsql') {
    $port = $dbPort ?: '5432';
    $dsn = "pgsql:host=$dbHost;port=$port;dbname=$dbName";
    $user = $dbUser;
    $pass = $dbPass;
} elseif ($dbType === 'sqlite') {
    $dbFile = __DIR__ . '/url_shortener.sqlite';
    $dsn = "sqlite:$dbFile";
    $user = null;
    $pass = null;
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user ?? null, $pass ?? null, $options);

    // Buat tabel users
    if ($dbType === 'mysql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password TEXT NOT NULL,
            is_admin INTEGER DEFAULT 0,
            force_change_password INTEGER DEFAULT 0
        );");
    } elseif ($dbType === 'pgsql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password TEXT NOT NULL,
            is_admin INTEGER DEFAULT 0,
            force_change_password INTEGER DEFAULT 0
        );");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) NOT NULL UNIQUE,
            password TEXT NOT NULL,
            is_admin INTEGER DEFAULT 0,
            force_change_password INTEGER DEFAULT 0
        );");
    }

    // Migration: Add columns if not exists
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN force_change_password INTEGER DEFAULT 0");
    } catch (Exception $e) {}
    
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_admin INTEGER DEFAULT 0");
        $pdo->exec("UPDATE users SET is_admin = 1 WHERE username = 'admin'");
    } catch (Exception $e) {}

    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN api_key VARCHAR(64)");
    } catch (Exception $e) {}
    
    // Ensure all users have an api_key
    $stmt = $pdo->query("SELECT id FROM users WHERE api_key IS NULL OR api_key = ''");
    $usersWithoutKey = $stmt->fetchAll();
    foreach ($usersWithoutKey as $u) {
        $key = bin2hex(random_bytes(16));
        $pdo->prepare("UPDATE users SET api_key = ? WHERE id = ?")->execute([$key, $u['id']]);
    }

    // Buat tabel urls
    if ($dbType === 'mysql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS urls (
            id INT AUTO_INCREMENT PRIMARY KEY,
            long_url TEXT NOT NULL,
            short_code VARCHAR(50) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            user_id INTEGER DEFAULT 1,
            INDEX idx_user_id (user_id),
            INDEX idx_short_code (short_code)
        );");
    } elseif ($dbType === 'pgsql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS urls (
            id SERIAL PRIMARY KEY,
            long_url TEXT NOT NULL,
            short_code VARCHAR(50) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            user_id INTEGER DEFAULT 1
        );");
        // Create indexes separately for PostgreSQL
        try {
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_urls_user_id ON urls(user_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_urls_short_code ON urls(short_code)");
        } catch (Exception $e) {}
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS urls (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            long_url TEXT NOT NULL,
            short_code VARCHAR(50) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            user_id INTEGER DEFAULT 1
        );");
        // Create indexes for SQLite
        try {
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_urls_user_id ON urls(user_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_urls_short_code ON urls(short_code)");
        } catch (Exception $e) {}
    }

    // Migration: Add user_id to urls if not exists
    try {
        $pdo->exec("ALTER TABLE urls ADD COLUMN user_id INTEGER DEFAULT 1");
    } catch (Exception $e) {}

    // Buat tabel visits (Statistik) dengan optimasi
    if ($dbType === 'mysql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS visits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            url_id INTEGER,
            ip_address VARCHAR(45),
            country VARCHAR(100),
            city VARCHAR(100),
            user_agent TEXT,
            referrer TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_url_id (url_id),
            INDEX idx_created_at (created_at),
            INDEX idx_ip_address (ip_address),
            INDEX idx_url_date (url_id, created_at),
            FOREIGN KEY(url_id) REFERENCES urls(id) ON DELETE CASCADE
        );");
    } elseif ($dbType === 'pgsql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS visits (
            id SERIAL PRIMARY KEY,
            url_id INTEGER,
            ip_address VARCHAR(45),
            country VARCHAR(100),
            city VARCHAR(100),
            user_agent TEXT,
            referrer TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(url_id) REFERENCES urls(id) ON DELETE CASCADE
        );");
        // Create indexes for PostgreSQL
        if ($enableIndexes) {
            try {
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_url_id ON visits(url_id)");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_created_at ON visits(created_at)");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_ip_address ON visits(ip_address)");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_url_date ON visits(url_id, created_at)");
            } catch (Exception $e) {}
        }
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS visits (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            url_id INTEGER,
            ip_address VARCHAR(45),
            country VARCHAR(100),
            city VARCHAR(100),
            user_agent TEXT,
            referrer TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(url_id) REFERENCES urls(id) ON DELETE CASCADE
        );");
        // Create indexes for SQLite
        if ($enableIndexes) {
            try {
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_url_id ON visits(url_id)");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_created_at ON visits(created_at)");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_ip_address ON visits(ip_address)");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visits_url_date ON visits(url_id, created_at)");
            } catch (Exception $e) {}
        }
    }

    // Buat tabel daily_stats untuk summary (jika enabled)
    if ($enableDailySummary) {
        if ($dbType === 'mysql') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS daily_stats (
                id INT AUTO_INCREMENT PRIMARY KEY,
                url_id INT,
                stat_date DATE,
                total_clicks INT DEFAULT 0,
                unique_visitors INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_url_date (url_id, stat_date),
                INDEX idx_stat_date (stat_date),
                INDEX idx_url_id (url_id),
                FOREIGN KEY(url_id) REFERENCES urls(id) ON DELETE CASCADE
            );");
        } elseif ($dbType === 'pgsql') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS daily_stats (
                id SERIAL PRIMARY KEY,
                url_id INTEGER,
                stat_date DATE,
                total_clicks INTEGER DEFAULT 0,
                unique_visitors INTEGER DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (url_id, stat_date),
                FOREIGN KEY(url_id) REFERENCES urls(id) ON DELETE CASCADE
            );");
            try {
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_daily_stats_date ON daily_stats(stat_date)");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_daily_stats_url ON daily_stats(url_id)");
            } catch (Exception $e) {}
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS daily_stats (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                url_id INTEGER,
                stat_date DATE,
                total_clicks INTEGER DEFAULT 0,
                unique_visitors INTEGER DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (url_id, stat_date),
                FOREIGN KEY(url_id) REFERENCES urls(id) ON DELETE CASCADE
            );");
            try {
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_daily_stats_date ON daily_stats(stat_date)");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_daily_stats_url ON daily_stats(url_id)");
            } catch (Exception $e) {}
        }
    }

    // Auto cleanup old data (jika enabled)
    if ($autoArchiveOldData && $dataRetentionDays > 0) {
        try {
            if ($dbType === 'mysql') {
                $pdo->exec("DELETE FROM visits WHERE created_at < DATE_SUB(NOW(), INTERVAL $dataRetentionDays DAY)");
            } elseif ($dbType === 'pgsql') {
                $pdo->exec("DELETE FROM visits WHERE created_at < NOW() - INTERVAL '$dataRetentionDays days'");
            } else {
                $pdo->exec("DELETE FROM visits WHERE created_at < datetime('now', '-$dataRetentionDays days')");
            }
        } catch (Exception $e) {}
    }

    // Tambah pengguna admin jika belum ada
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    if ($stmt->fetchColumn() == 0) {
        // Default password: admin
        $hashedPassword = password_hash('admin', PASSWORD_BCRYPT);
        // Force change password = 1, is_admin = 1
        $pdo->prepare("INSERT INTO users (username, password, force_change_password, is_admin) VALUES (?, ?, 1, 1)")->execute(['admin', $hashedPassword]);
    }
} catch (PDOException $e) {
    renderErrorPage("Gagal Koneksi Database", "Tidak dapat terhubung ke database. Pastikan konfigurasi benar.<br>Error: " . htmlspecialchars($e->getMessage()), true);
}

// Fungsi Generate Kode Unik
function generateCode($length = 6) {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length);
}

// Mendapatkan URL Basis Dinamis
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https" : "http";
    return $protocol . "://" . $_SERVER['HTTP_HOST'];
}

// Fungsi Geo Location Sederhana (Timeout Cepat)
function getGeoLocation($ip) {
    if ($ip === '127.0.0.1' || $ip === '::1') {
        return ['country' => 'Localhost', 'city' => 'Localhost'];
    }
    
    // Gunakan ip-api.com (Gratis, non-SSL ok)
    $url = "http://ip-api.com/json/$ip?fields=country,city";
    
    $ctx = stream_context_create(['http' => ['timeout' => 1]]); // Timeout 1 detik
    $json = @file_get_contents($url, false, $ctx);
    
    if ($json) {
        $data = json_decode($json, true);
        if ($data) {
            return [
                'country' => $data['country'] ?? 'Unknown',
                'city' => $data['city'] ?? 'Unknown'
            ];
        }
    }
    
    return ['country' => 'Unknown', 'city' => 'Unknown'];
}

// Routing Sederhana
// Secure Session
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']), // True if HTTPS
    'httponly' => true,
    'samesite' => 'Strict'
]);
session_start();

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!function_exists('csrfField')) {
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}
}

if (!function_exists('validateCsrf')) {
function validateCsrf() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die(__('error_csrf'));
    }
}
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Helper untuk render view sederhana
function renderHeader($title) {
    global $appFavicon; // Access global config
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'><title>$title</title>";
    if (file_exists(__DIR__ . '/' . $appFavicon)) {
        echo "<link rel='icon' href='" . BASE_PATH . "/$appFavicon' type='image/x-icon'>";
    }
    echo "<link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css'>";
    echo "<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>";
    echo "<script src='https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js'></script>";
    renderThemeCss();
    renderThemeScript();
    echo "</head><body>";
}


function renderFooter() {
    echo "</body></html>";
}

if (!function_exists('jsonResponse')) {
    function jsonResponse($code, $message, $data = []) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(array_merge(['status' => $code, 'message' => $message], $data));
        exit;
    }
}

if (!function_exists('handleApiRequest')) {
function handleApiRequest() {
    global $pdo, $apiEnabled, $apiAllowedUserAgents, $apiAllowedIPs, $apiTokenExpiry, $apiAuthType, $apiSecret, $appTitle;

    // 1. Global Checks
    if (!$apiEnabled) jsonResponse(403, "API is disabled.");

    $method = $_SERVER['REQUEST_METHOD'];
    $path = str_replace(BASE_PATH, '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)); // e.g., /api/login

    // 2. Public Endpoints (no IP/auth required)
    if ($path === '/api/login' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $payload = ['sub' => $user['id'], 'name' => $user['username'], 'role' => ($user['is_admin'] ? 'admin' : 'user')];
            $token = null;
            if ($apiAuthType === 'jwt') {
                $token = SimpleJWT::encode($payload, $apiSecret);
            } elseif ($apiAuthType === 'paseto') {
                $token = SimplePaseto::encode($payload, $apiSecret);
            } else {
                jsonResponse(400, "Token auth is not enabled. Use API Key.");
            }
            jsonResponse(200, "Login successful", ['token' => $token, 'type' => $apiAuthType]);
        }
        jsonResponse(401, "Invalid credentials");
    }

    // Serve api-docs.json (public endpoint) with Auto-Generation
    if ($path === '/api-docs.json' && $method === 'GET') {
        $docsFile = __DIR__ . '/api-docs.json';
        
        // Auto-generate if missing or outdated
        if (!file_exists($docsFile) || filemtime(__FILE__) > filemtime($docsFile)) {
            $baseUrl = getBaseUrl() . BASE_PATH;
            $spec = [
                "openapi" => "3.0.0",
                "info" => [
                    "title" => $appTitle . " API",
                    "version" => "1.0.0",
                    "description" => "RESTful API for URL Shortener with JWT/PASETO authentication"
                ],
                "servers" => [
                    ["url" => $baseUrl, "description" => "Current Server"]
                ],
                "components" => [
                    "securitySchemes" => [
                        "bearerAuth" => [
                            "type" => "http",
                            "scheme" => "bearer",
                            "bearerFormat" => strtoupper($apiAuthType),
                            "description" => "Use JWT or PASETO token from /api/login"
                        ]
                    ],
                    "schemas" => [
                        "LoginRequest" => [
                            "type" => "object",
                            "required" => ["username", "password"],
                            "properties" => [
                                "username" => ["type" => "string", "example" => "admin"],
                                "password" => ["type" => "string", "example" => "password"]
                            ]
                        ],
                        "LoginResponse" => [
                            "type" => "object",
                            "properties" => [
                                "status" => ["type" => "integer", "example" => 200],
                                "message" => ["type" => "string", "example" => "Login successful"],
                                "token" => ["type" => "string"],
                                "type" => ["type" => "string", "example" => "jwt"]
                            ]
                        ],
                        "URL" => [
                            "type" => "object",
                            "properties" => [
                                "id" => ["type" => "integer"],
                                "long_url" => ["type" => "string"],
                                "short_code" => ["type" => "string"],
                                "created_at" => ["type" => "string"],
                                "hits" => ["type" => "integer"]
                            ]
                        ]
                    ]
                ],
                "security" => [["bearerAuth" => []]],
                "paths" => [
                    "/api/login" => [
                        "post" => [
                            "summary" => "Login and get token",
                            "tags" => ["Authentication"],
                            "security" => [],
                            "requestBody" => [
                                "required" => true,
                                "content" => [
                                    "application/json" => [
                                        "schema" => ["\$ref" => "#/components/schemas/LoginRequest"]
                                    ]
                                ]
                            ],
                            "responses" => [
                                "200" => [
                                    "description" => "Login successful",
                                    "content" => [
                                        "application/json" => [
                                            "schema" => ["\$ref" => "#/components/schemas/LoginResponse"]
                                        ]
                                    ]
                                ],
                                "401" => ["description" => "Invalid credentials"]
                            ]
                        ]
                    ],
                    "/api/shorten" => [
                        "post" => [
                            "summary" => "Create short URL",
                            "tags" => ["URLs"],
                            "parameters" => [
                                ["in" => "query", "name" => "longurl", "required" => true, "schema" => ["type" => "string"], "example" => "https://google.com"],
                                ["in" => "query", "name" => "unique", "schema" => ["type" => "string"], "example" => "mycode"]
                            ],
                            "responses" => [
                                "200" => ["description" => "Short URL created (returns plain text URL)"]
                            ]
                        ]
                    ],
                    "/api/urls" => [
                        "get" => [
                            "summary" => "List user's URLs",
                            "tags" => ["URLs"],
                            "responses" => [
                                "200" => [
                                    "description" => "List of URLs",
                                    "content" => [
                                        "application/json" => [
                                            "schema" => [
                                                "type" => "object",
                                                "properties" => [
                                                    "status" => ["type" => "integer"],
                                                    "message" => ["type" => "string"],
                                                    "data" => [
                                                        "type" => "array",
                                                        "items" => ["\$ref" => "#/components/schemas/URL"]
                                                    ]
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ],
                    "/api/stats" => [
                        "get" => [
                            "summary" => "Get URL statistics",
                            "tags" => ["Statistics"],
                            "parameters" => [
                                ["in" => "query", "name" => "id", "required" => true, "schema" => ["type" => "integer"], "description" => "URL ID"]
                            ],
                            "responses" => [
                                "200" => [
                                    "description" => "Statistics data",
                                    "content" => [
                                        "application/json" => [
                                            "schema" => [
                                                "type" => "object",
                                                "properties" => [
                                                    "status" => ["type" => "integer"],
                                                    "message" => ["type" => "string"],
                                                    "data" => [
                                                        "type" => "object",
                                                        "properties" => [
                                                            "total" => ["type" => "integer"],
                                                            "unique_visits" => ["type" => "integer"]
                                                        ]
                                                    ]
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ],
                    "/api/update" => [
                        "post" => [
                            "summary" => "Update URL",
                            "tags" => ["URLs"],
                            "requestBody" => [
                                "required" => true,
                                "content" => [
                                    "application/json" => [
                                        "schema" => [
                                            "type" => "object",
                                            "required" => ["id", "long_url", "short_code"],
                                            "properties" => [
                                                "id" => ["type" => "integer"],
                                                "long_url" => ["type" => "string"],
                                                "short_code" => ["type" => "string"]
                                            ]
                                        ]
                                    ]
                                ]
                            ],
                            "responses" => [
                                "200" => ["description" => "URL updated"],
                                "400" => ["description" => "Update failed"]
                            ]
                        ]
                    ],
                    "/api/delete" => [
                        "post" => [
                            "summary" => "Delete URL",
                            "tags" => ["URLs"],
                            "requestBody" => [
                                "required" => true,
                                "content" => [
                                    "application/json" => [
                                        "schema" => [
                                            "type" => "object",
                                            "required" => ["id"],
                                            "properties" => [
                                                "id" => ["type" => "integer"]
                                            ]
                                        ]
                                    ]
                                ]
                            ],
                            "responses" => [
                                "200" => ["description" => "URL deleted"],
                                "400" => ["description" => "Delete failed"]
                            ]
                        ]
                    ]
                ]
            ];
            
            file_put_contents($docsFile, json_encode($spec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }

        if (file_exists($docsFile)) {
            header('Content-Type: application/json');
            readfile($docsFile);
            exit;
        }
        jsonResponse(404, "API documentation not found.");
    }


    // Swagger UI
    if ($path === '/api/docs' && $method === 'GET') {
        global $appFavicon;
        $specUrl = BASE_PATH . '/api-docs.json';
        echo '<!DOCTYPE html><html><head><title>API Docs</title><link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui.css"></head><body><div id="swagger-ui"></div><script src="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui-bundle.js"></script><script>window.onload = () => { window.ui = SwaggerUIBundle({ url: "' . $specUrl . '", dom_id: "#swagger-ui" }); }</script></body></html>';
        exit;
    }

    // IP Whitelist (for authenticated endpoints only)
    if (!empty($apiAllowedIPs)) {
        $allowedIPs = array_map('trim', explode(',', $apiAllowedIPs));
        if (!in_array($_SERVER['REMOTE_ADDR'], $allowedIPs)) jsonResponse(403, "Access Denied (IP).");
    }

    // 3. Authenticated Routes
    $user = null;

    // A. API Key (Legacy & Query Param)
    $tokenFromQuery = $_GET['ids'] ?? '';
    if (!empty($tokenFromQuery)) {
        // Legacy Logic reuse... simplified
        $stmt = $pdo->prepare("SELECT * FROM users WHERE api_key = ?");
        $stmt->execute([$tokenFromQuery]);
        $user = $stmt->fetch();
        if (!$user) {
            // Dynamic Token check (skipped for brevity in this router, we encourage Bearer now)
             jsonResponse(401, "Invalid API Key.");
        }
    }

    // B. Bearer Token (JWT/PASETO)
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';
    if (empty($user) && preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $bearerToken = $matches[1];
        if ($apiAuthType === 'jwt') {
            $decoded = SimpleJWT::decode($bearerToken, $apiSecret);
        } elseif ($apiAuthType === 'paseto') {
            $decoded = SimplePaseto::decode($bearerToken, $apiSecret);
        } elseif ($apiAuthType === 'auto') {
            // Auto detection: Check prefix for PASETO, otherwise try JWT
            if (strpos($bearerToken, 'v2.local.') === 0) {
                $decoded = SimplePaseto::decode($bearerToken, $apiSecret);
            } else {
                $decoded = SimpleJWT::decode($bearerToken, $apiSecret);
            }
            
            // Fallback: Check if it's a raw API Key passed as Bearer
            if (!$decoded) {
                 $stmt = $pdo->prepare("SELECT * FROM users WHERE api_key = ?");
                 $stmt->execute([$bearerToken]);
                 $user = $stmt->fetch();
            }
        } else {
             jsonResponse(400, "Bearer token not supported in '$apiAuthType' mode.");
        }

        if ($decoded && isset($decoded['sub'])) {
             $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
             $stmt->execute([$decoded['sub']]);
             $user = $stmt->fetch();
        }
    }

    if (!$user) jsonResponse(401, "Unauthorized (Missing or Invalid Token).");

    // 4. Methods
    
    // Shorten (POST/GET) - Compatible with old /api-shorten
    if (($path === '/api/shorten' || $path === '/api-shorten')) {
         $longUrl = $_REQUEST['longurl'] ?? '';
         $unique = $_REQUEST['unique'] ?? '';

         if (empty($longUrl) || !filter_var($longUrl, FILTER_VALIDATE_URL)) jsonResponse(400, "Invalid longurl");
         
         if (empty($unique)) $unique = generateCode();
         if (!preg_match('/^[a-zA-Z0-9\-_]+$/', $unique)) jsonResponse(400, "Invalid code format");

         // Check dupe
         $stmt = $pdo->prepare("SELECT COUNT(*) FROM urls WHERE short_code = ?");
         $stmt->execute([$unique]);
         if ($stmt->fetchColumn() > 0) jsonResponse(400, "Code already taken");

         $stmt = $pdo->prepare("INSERT INTO urls (long_url, short_code, user_id) VALUES (?, ?, ?)");
         $stmt->execute([$longUrl, $unique, $user['id']]);
         
         echo getBaseUrl() . BASE_PATH . "/" . $unique; // Plain text response for legacy compat
         exit;
    }

    // List URLs
    if ($path === '/api/urls' && $method === 'GET') {
        $stmt = $pdo->prepare("SELECT id, long_url, short_code, created_at, (SELECT COUNT(*) FROM visits WHERE url_id = urls.id) as hits FROM urls WHERE user_id = ? ORDER BY created_at DESC LIMIT 100");
        $stmt->execute([$user['id']]);
        jsonResponse(200, "OK", ['data' => $stmt->fetchAll()]);
    }

    // URL Stats
    if ($path === '/api/stats' && $method === 'GET') {
        $id = $_GET['id'] ?? 0;
        // Verify ownership
        $stmt = $pdo->prepare("SELECT * FROM urls WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user['id']]);
        if (!$stmt->fetch()) jsonResponse(404, "URL not found or access denied");

        $stmt = $pdo->prepare("SELECT COUNT(*) as total, COUNT(DISTINCT ip_address) as unique_visits FROM visits WHERE url_id = ?");
        $stmt->execute([$id]);
        $stats = $stmt->fetch();
        jsonResponse(200, "OK", ['data' => $stats]);
    }

    // Update URL
    if ($path === '/api/update' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? 0;
        $longUrl = $input['long_url'] ?? '';
        $shortCode = $input['short_code'] ?? '';

        if (!filter_var($longUrl, FILTER_VALIDATE_URL)) jsonResponse(400, "Invalid URL");

        $stmt = $pdo->prepare("UPDATE urls SET long_url = ?, short_code = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$longUrl, $shortCode, $id, $user['id']])) {
            jsonResponse(200, "Updated");
        }
        jsonResponse(400, "Update failed (Check ID/Ownership)");
    }

    // Delete URL
    if ($path === '/api/delete' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM urls WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$id, $user['id']])) {
             jsonResponse(200, "Deleted");
        }
        jsonResponse(400, "Delete failed");
    }

    // QR Code
    if ($path === '/api/qr' && $method === 'GET') {
         $short = $_GET['short_url'] ?? '';
         if (empty($short)) jsonResponse(400, "Missing short_url");
         // Use Google Charts API as fallback/primary for API to keep it simple JSON
         $qrUrl = "https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=" . urlencode($short);
         jsonResponse(200, "OK", ['qr_image_url' => $qrUrl]);
    }

    jsonResponse(404, "Endpoint not found: $path");
}
}

// 0. API Dispatcher
if (($uri !== BASE_PATH . '/api' && strpos($uri, BASE_PATH . '/api') === 0) || $uri === BASE_PATH . '/api-shorten' || $uri === BASE_PATH . '/api-docs.json') {
    handleApiRequest();
}

// 0.5 API Settings Page
if ($uri === BASE_PATH . '/api') {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || empty($_SESSION['is_admin'])) {
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    if ($method === 'POST') {
        validateCsrf();
        
        if (isset($_POST['regenerate_my_key'])) {
            $newKey = bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("UPDATE users SET api_key = ? WHERE id = ?");
            $stmt->execute([$newKey, $_SESSION['user_id']]);
            header('Location: ' . BASE_PATH . '/api?updated=1');
            exit;
        }

        if (isset($_POST['regenerate_secret'])) {
            $newSecret = bin2hex(random_bytes(32)); // 64 hex chars = 32 bytes
            $content = file_get_contents(__FILE__);
            $pattern = '/\$apiSecret\s*=\s*.*?;/';
            $content = preg_replace($pattern, "\$apiSecret = '" . $newSecret . "';", $content);
            file_put_contents(__FILE__, $content);
            header('Location: ' . BASE_PATH . '/api?updated=1');
            exit;
        }

        $enabled = isset($_POST['api_enabled']) ? 'true' : 'false';
        $uas = $_POST['api_allowed_ua'] ?? $apiAllowedUserAgents;
        $ips = $_POST['api_allowed_ips'] ?? $apiAllowedIPs;
        $expiry = $_POST['api_expiry'] ?? $apiTokenExpiry;
        $authType = $_POST['api_auth_type'] ?? $apiAuthType;

        // Self-modify config
        $content = file_get_contents(__FILE__);
        
        $configs = [
            'apiEnabled' => $enabled,
            'apiAllowedUserAgents' => "'" . addslashes($uas) . "'",
            'apiAllowedIPs' => "'" . addslashes($ips) . "'",
            'apiTokenExpiry' => (int)$expiry,
            'apiAuthType' => "'" . addslashes($authType) . "'"
        ];

        foreach ($configs as $key => $val) {
            $pattern = '/^\$' . $key . '\s*=\s*.*?;/m';
            $content = preg_replace($pattern, '$' . $key . ' = ' . $val . ';', $content);
        }

        file_put_contents(__FILE__, $content);
        header('Location: ' . BASE_PATH . '/api?updated=1');
        exit;
    }

    // Get current user's API key
    $stmt = $pdo->prepare("SELECT api_key FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUserKey = $stmt->fetchColumn();

    renderHeader(__('api_title'));
    
    // Sadera Topbar for API Settings
    echo "<nav class='sadera-topbar'>";
    echo "<div class='sadera-brand'>";
    echo "<img src='https://saderawisuda.my.id/login/admin/assets/img/logo.png' alt='Logo' class='sadera-logo'>";
    echo "<div class='sadera-divider'></div>";
    echo "<span class='sadera-text'>SADÉRA SHORTENER</span>";
    echo "</div>";
    echo "<div class='sadera-nav-links'>";
    echo "<a href='" . BASE_PATH . "/admin'>&larr; " . __('back_dashboard') . "</a>";
    echo "</div></nav>";

    echo "<section class='section pt-0'><div class='container'><div class='columns is-centered'><div class='column is-8'>";
    echo "<h1 class='title mb-5'>" . __('api_title') . "</h1>";
    
    if (isset($_GET['updated'])) echo "<div class='notification is-success'>Settings updated.</div>";

    // API Documentation Link
    echo "<div class='box mb-5'>";
    echo "<h3 class='title is-5'><i class='fas fa-book'></i> API Documentation</h3>";
    echo "<p class='mb-3'>View interactive API documentation with all available endpoints.</p>";
    echo "<a href='" . BASE_PATH . "/api/docs' target='_blank' class='button is-info'><span class='icon'><i class='fas fa-external-link-alt'></i></span><span>Open API Docs (Swagger UI)</span></a>";
    echo "</div>";

    // User's API Key Section
    echo "<div class='box mb-5'><h3 class='title is-5'>" . __('your_api_key') . "</h3>";
    echo "<div class='field has-addons'><div class='control is-expanded'><input class='input' type='text' value='$currentUserKey' readonly id='myApiKey'></div>";
    echo "<div class='control'><button class='button is-info' onclick='copyToClipboard(document.getElementById(\"myApiKey\").value)'>" . __('copy') . "</button></div></div>";
    echo "<form method='post' onsubmit='return confirm(\"" . __('confirm_regen_key') . "\")'><input type='hidden' name='regenerate_my_key' value='1'>";
    echo csrfField();
    echo "<button class='button is-light is-small mt-2' type='submit'>" . __('regen_key_btn') . "</button></form>";
    echo "</div>";

    // Global Admin Settings (Only shown to admin)
    echo "<div class='box mb-5'><h3 class='title is-5'>" . __('global_api_settings') . "</h3>";
    echo "<form method='post'>";
    echo csrfField();
    echo "<div class='field'><label class='checkbox'><input type='checkbox' name='api_enabled' " . ($apiEnabled ? 'checked' : '') . "> <span style='color: var(--text-main)'>" . __('api_enabled') . "</span></label></div>";
    
    // Auth Type Selection
    echo "<div class='field'><label class='label'>Authentication Type</label><div class='control'><div class='select is-fullwidth'><select name='api_auth_type'>";
    echo "<option value='auto'" . ($apiAuthType === 'auto' ? ' selected' : '') . ">" . __('api_auth_auto') . "</option>";
    echo "<option value='api_key'" . ($apiAuthType === 'api_key' ? ' selected' : '') . ">API Key (Legacy)</option>";
    echo "<option value='jwt'" . ($apiAuthType === 'jwt' ? ' selected' : '') . ">JWT (JSON Web Token)</option>";
    echo "<option value='paseto'" . ($apiAuthType === 'paseto' ? ' selected' : '') . ">PASETO (v2.local)</option>";
    echo "</select></div></div><p class='help'>Select authentication method for API endpoints. 'Auto' allows all methods simultaneously.</p></div>";

    echo "<div class='field'><label class='label'>" . __('api_allowed_ua') . "</label><div class='control'><input class='input' type='text' name='api_allowed_ua' value='$apiAllowedUserAgents'></div><p class='help'>Comma separated.</p></div>";
    echo "<div class='field'><label class='label'>" . __('api_allowed_ips') . "</label><div class='control'><input class='input' type='text' name='api_allowed_ips' value='$apiAllowedIPs'></div><p class='help'>Comma separated (empty for all).</p></div>";
    echo "<div class='field'><label class='label'>" . __('api_expiry') . "</label><div class='control'><input class='input' type='number' name='api_expiry' value='$apiTokenExpiry'></div></div>";
    echo "<div class='field mt-5'><button class='button is-primary is-fullwidth' type='submit'>" . __('save_settings') . "</button></div>";
    echo "</form>";
    echo "</div>";

    // Secret Key Management (for JWT/PASETO)
    echo "<div class='box mb-5'><h3 class='title is-5'>Secret Key (JWT/PASETO)</h3>";
    echo "<p class='mb-3'>This secret is used to sign and verify JWT/PASETO tokens. Keep it secure!</p>";
    echo "<div class='field has-addons'><div class='control is-expanded'><input class='input' type='password' value='$apiSecret' readonly id='apiSecretField'></div>";
    echo "<div class='control'><button class='button is-light' onclick='toggleSecret()'><i class='fas fa-eye' id='eyeIcon'></i></button></div>";
    echo "<div class='control'><button class='button is-info' onclick='copyToClipboard(document.getElementById(\"apiSecretField\").value)'>Copy</button></div></div>";
    echo "<form method='post' onsubmit='return confirm(\"Regenerate secret? This will invalidate all existing tokens!\")'><input type='hidden' name='regenerate_secret' value='1'>";
    echo csrfField();
    echo "<button class='button is-danger is-small mt-2' type='submit'><i class='fas fa-sync'></i> Regenerate Secret</button></form>";
    echo "</div>";

    // Example URL Section (Updated for JWT/PASETO)
    $baseUrl = getBaseUrl();
    
    if ($apiAuthType === 'jwt' || $apiAuthType === 'paseto' || $apiAuthType === 'auto') {
        // Generate example tokens
        $payload = ['sub' => $_SESSION['user_id'], 'name' => $_SESSION['username']];
        $pasetoToken = SimplePaseto::encode($payload, $apiSecret);
        $jwtToken = SimpleJWT::encode($payload, $apiSecret);
        
        $currentAuthTitle = ($apiAuthType === 'auto') ? 'Multi-Auth' : strtoupper($apiAuthType);
        echo "<div class='box'><h3 class='title is-5'>API Usage Example ($currentAuthTitle)</h3>";
        
        echo "<div class='tabs is-small is-boxed'>
                <ul>
                    <li class='is-active' id='tab-paseto'><a onclick='switchApiTab(\"paseto\")'>PASETO</a></li>
                    <li id='tab-jwt'><a onclick='switchApiTab(\"jwt\")'>JWT</a></li>
                    <li id='tab-apikey'><a onclick='switchApiTab(\"apikey\")'>API Key</a></li>
                </ul>
              </div>";

        // PASETO Content
        echo "<div id='content-paseto' class='api-example-content'>";
        echo "<label class='label is-small'>Example PASETO Token</label>";
        echo "<div class='field has-addons'><div class='control is-expanded'><input class='input is-small' id='tokenPaseto' value='$pasetoToken' readonly></div>";
        echo "<div class='control'><button class='button is-small is-info' onclick='copyToClipboard(document.getElementById(\"tokenPaseto\").value)'>Copy</button></div></div>";
        echo "<label class='label is-small mt-3'>CURL Example</label>";
        echo "<div class='field'><div class='control'><textarea class='textarea is-small' readonly rows='2'>curl -X POST '" . $baseUrl . BASE_PATH . "/api/shorten?longurl=https://google.com' -H 'Authorization: Bearer $pasetoToken'</textarea></div></div>";
        echo "</div>";

        // JWT Content
        echo "<div id='content-jwt' class='api-example-content' style='display:none;'>";
        echo "<label class='label is-small'>Example JWT Token</label>";
        echo "<div class='field has-addons'><div class='control is-expanded'><input class='input is-small' id='tokenJwt' value='$jwtToken' readonly></div>";
        echo "<div class='control'><button class='button is-small is-info' onclick='copyToClipboard(document.getElementById(\"tokenJwt\").value)'>Copy</button></div></div>";
        echo "<label class='label is-small mt-3'>CURL Example</label>";
        echo "<div class='field'><div class='control'><textarea class='textarea is-small' readonly rows='2'>curl -X POST '" . $baseUrl . BASE_PATH . "/api/shorten?longurl=https://google.com' -H 'Authorization: Bearer $jwtToken'</textarea></div></div>";
        echo "</div>";

        // API Key Content
        echo "<div id='content-apikey' class='api-example-content' style='display:none;'>";
        echo "<label class='label is-small'>Raw API Key</label>";
        echo "<div class='field has-addons'><div class='control is-expanded'><input class='input is-small' id='tokenApiKey' value='$currentUserKey' readonly></div>";
        echo "<div class='control'><button class='button is-small is-info' onclick='copyToClipboard(document.getElementById(\"tokenApiKey\").value)'>Copy</button></div></div>";
        echo "<label class='label is-small mt-3'>CURL Example (Bearer)</label>";
        echo "<div class='field'><div class='control'><textarea class='textarea is-small' readonly rows='2'>curl -X POST '" . $baseUrl . BASE_PATH . "/api/shorten?longurl=https://google.com' -H 'Authorization: Bearer $currentUserKey'</textarea></div></div>";
        echo "</div>";

        echo "<script>
        function switchApiTab(type) {
            document.querySelectorAll('.api-example-content').forEach(e => e.style.display = 'none');
            document.querySelectorAll('.tabs li').forEach(e => e.classList.remove('is-active'));
            document.getElementById('content-' + type).style.display = 'block';
            document.getElementById('tab-' + type).classList.add('is-active');
        }
        </script>";
        echo "</div>";
    } else {
        // Legacy API Key examples
        $ts = time();
        $hash = hash_hmac('sha256', (string)$ts, $currentUserKey);
        $testToken = base64_encode($ts . ":" . $hash);
        
        $exampleUrlToken = $baseUrl . BASE_PATH . "/api-shorten?ids=" . $testToken . "&longurl=https://google.com&unique=test" . rand(100,999);
        $exampleUrlSession = $baseUrl . BASE_PATH . "/api-shorten?longurl=https://google.com&unique=test_session" . rand(100,999);

        echo "<div class='box'><h3 class='title is-5'>" . __('api_usage_url') . "</h3>";
        
        echo "<label class='label is-small'>" . __('example_token_url') . "</label>";
        echo "<div class='field has-addons'><div class='control is-expanded'><input class='input is-small' id='apiExample' value='$exampleUrlToken' readonly></div>";
        echo "<div class='control'><button class='button is-small is-info' onclick='copyToClipboard(document.getElementById(\"apiExample\").value)'>" . __('copy') . "</button></div></div>";
        echo "<p class='help mb-3'>Token dynamic valid $apiTokenExpiry sec.</p>";

        echo "<label class='label is-small'>" . __('example_session_url') . "</label>";
        echo "<div class='field has-addons'><div class='control is-expanded'><input class='input is-small' id='apiExampleSession' value='$exampleUrlSession' readonly></div>";
        echo "<div class='control'><button class='button is-small is-info' onclick='copyToClipboard(document.getElementById(\"apiExampleSession\").value)'>" . __('copy') . "</button></div></div>";
        echo "<p class='help mb-3'>" . __('session_url_help') . "</p>";

        echo "<a href='$exampleUrlToken' target='_blank' class='button is-small is-link is-outlined'>" . __('api_test') . "</a>";
        echo "</div>";
    }

    echo "</div></div></div></section>";
    echo "<script>
    function copyToClipboard(text) { navigator.clipboard.writeText(text).then(() => { alert('" . __('link_copied') . "'); }); }
    function toggleSecret() {
        const field = document.getElementById('apiSecretField');
        const icon = document.getElementById('eyeIcon');
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    </script>";
    renderFooter();
    exit;
}

// ROUTING LOGIC

// 1. Logout
if ($uri === BASE_PATH . '/logout') {
    session_destroy();
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

// 2. Login
if ($uri === BASE_PATH . '/login') {
    // 2.1 Auto-redirect if already logged in
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
        header('Location: ' . BASE_PATH . '/admin');
        exit;
    }

    if ($method === 'POST') {
        validateCsrf();
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['logged_in'] = true;
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['is_admin'] = $user['is_admin'] ?? 0;

            // Cek force_change_password
            if (isset($user['force_change_password']) && $user['force_change_password'] == 1) {
                $_SESSION['force_change'] = true;
                header('Location: ' . BASE_PATH . '/change-password');
                exit;
            }

            header('Location: ' . BASE_PATH . '/admin');
            exit;
        } else {
            $error = "Username atau password salah.";
        }
    }

    renderHeader("Login");
    echo "<section class='hero is-fullheight'>";
    echo "<div class='hero-body'>";
    echo "<div class='container'>";
    echo "<div class='columns is-centered'>";
    echo "<div class='column is-5-tablet is-4-desktop is-4-widescreen'>";
    echo "<div class='box has-text-centered p-6'>";
    echo "<h1 class='title is-3 mb-2'>$appTitle</h1>";
    echo "<p class='subtitle has-text-centered mb-5'>" . __('login') . "</p>";
    if (isset($error)) echo "<div class='notification is-danger is-light'>$error</div>";
    echo "<form method='post'>";
    echo csrfField();
    echo "<div class='field'><label class='label has-text-left'>" . __('username') . "</label><div class='control has-icons-left'><input class='input' type='text' name='username' placeholder='" . __('username') . "' required><span class='icon is-small is-left'><i class='fas fa-user'></i></span></div></div>";
    echo "<div class='field'><label class='label has-text-left'>" . __('password') . "</label><div class='control has-icons-left'><input class='input' type='password' name='password' placeholder='" . __('password') . "' required><span class='icon is-small is-left'><i class='fas fa-lock'></i></span></div></div>";
    echo "<div class='field mt-5'><button class='button is-primary is-fullwidth' type='submit'>" . __('login_btn') . "</button></div>";
    echo "</form>";
    echo "</div>"; // box
    echo "</div>"; // column
    echo "</div>"; // columns
    echo "</div>"; // container
    echo "</div>"; // hero-body
    echo "</section>";
    renderFooter();
    exit;
}

// 2.5 Change Password (Force Change)
if ($uri === BASE_PATH . '/change-password') {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    $message = "";
    if ($method === 'POST') {
        validateCsrf();
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';
        
        if (strlen($newPass) < 6) {
            $message = "<div class='notification is-warning'>" . __('msg_pass_short') . "</div>";
        } elseif ($newPass !== $confirmPass) {
            $message = "<div class='notification is-danger'>" . __('msg_pass_mismatch') . "</div>";
        } else {
            $hashed = password_hash($newPass, PASSWORD_BCRYPT);
            // Update password and reset force_change_password
            $stmt = $pdo->prepare("UPDATE users SET password = ?, force_change_password = 0 WHERE username = ?");
            if ($stmt->execute([$hashed, $_SESSION['username']])) {
                unset($_SESSION['force_change']);
                $message = "<div class='notification is-success'>" . __('msg_pass_reset') . "</div><script>setTimeout(() => window.location.href='" . BASE_PATH . "/admin', 2000);</script>";
            } else {
                $message = "<div class='notification is-danger'>Fail.</div>";
            }
        }
    }

    renderHeader(__('change_pass'));
    echo "<section class='hero is-fullheight'>";
    echo "<div class='hero-body'>";
    echo "<div class='container'>";
    echo "<div class='columns is-centered'>";
    echo "<div class='column is-5-tablet is-4-desktop is-4-widescreen'>";
    echo "<div class='box p-6'>";
    echo "<h1 class='title has-text-centered'>" . __('change_pass') . "</h1>";
    echo "<p class='subtitle has-text-centered is-6 mb-5'>" . __('must_change_pass') . "</p>";
    if (!empty($message)) echo $message;
    echo "<form method='post'>";
    echo csrfField();
    echo "<div class='field'><label class='label'>" . __('new_pass') . "</label><div class='control'><input class='input' type='password' name='new_password' required></div></div>";
    echo "<div class='field'><label class='label'>" . __('confirm_pass') . "</label><div class='control'><input class='input' type='password' name='confirm_password' required></div></div>";
    echo "<div class='field mt-5'><button class='button is-primary is-fullwidth' type='submit'>" . __('save_pass') . "</button></div>";
    echo "</form>";
    echo "<div class='has-text-centered mt-4'><a href='" . BASE_PATH . "/logout'>" . __('logout') . "</a></div>";
    echo "</div>";
    echo "</div></div></div></div>";
    echo "</section>";
    renderFooter();
    exit;
}

// 3. Register 
if ($uri === BASE_PATH . '/register') {
    // Check if logged in
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    if ($method === 'POST') {
        validateCsrf();
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (strlen($password) < 6) {
            $error = __('msg_pass_short');
        } else {
            // Cek username
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $error = __('msg_username_taken');
            } else {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
                if ($stmt->execute([$username, $hashedPassword])) {
                    if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
                         header('Location: ' . BASE_PATH . '/users');
                    } else {
                         header('Location: ' . BASE_PATH . '/login');
                    }
                    exit;
                } else {
                    $error = __('msg_register_fail');
                }
            }
        }
    }

    renderHeader(__('register'));
    echo "<section class='hero is-fullheight'>";
    echo "<div class='hero-body'>";
    echo "<div class='container'>";
    echo "<div class='columns is-centered'>";
    echo "<div class='column is-5-tablet is-4-desktop is-4-widescreen'>";
    echo "<div class='box p-6'>";
    echo "<h1 class='title has-text-centered mb-5'>" . __('register') . "</h1>";
    if (isset($error)) echo "<div class='notification is-danger is-light'>$error</div>";
    echo "<form method='post'>";
    echo csrfField();
    echo "<div class='field'><label class='label'>" . __('username') . "</label><div class='control has-icons-left'><input class='input' type='text' name='username' placeholder='" . __('username') . "' required><span class='icon is-small is-left'><i class='fas fa-user'></i></span></div></div>";
    echo "<div class='field'><label class='label'>" . __('password') . "</label><div class='control has-icons-left'><input class='input' type='password' name='password' placeholder='" . __('password') . "' required><span class='icon is-small is-left'><i class='fas fa-lock'></i></span></div></div>";
    echo "<div class='field mt-5'><button class='button is-primary is-fullwidth' type='submit'>" . __('register_btn') . "</button></div>";
    echo "</form>";
    echo "<p class='has-text-centered mt-4'>" . __('have_account') . " <a href='" . BASE_PATH . "/login'>" . __('login') . "</a></p>";
    echo "</div>"; // box
    echo "</div>"; // column
    echo "</div>"; // columns
    echo "</div>"; // container
    echo "</div>"; // hero-body
    echo "</section>";
    renderFooter();
    exit;
}

// 3.5 Update URL
if ($uri === BASE_PATH . '/update') {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    if ($method === 'POST') {
        $id = $_POST['id'] ?? '';
        $longUrl = $_POST['long_url'] ?? '';
        $shortCode = $_POST['short_code'] ?? '';

        if (!empty($id) && filter_var($longUrl, FILTER_VALIDATE_URL) && !empty($shortCode)) {
            // Validasi karakter short_code
            if (!preg_match('/^[a-zA-Z0-9\-_]+$/', $shortCode)) {
                 // Ignore
            } else {
                // Cek duplikat short_code selain id ini
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM urls WHERE short_code = ? AND id != ?");
                $stmt->execute([$shortCode, $id]);
                if ($stmt->fetchColumn() > 0) {
                     // Handle error appropriately or redirect with error
                } else {
                    $stmt = $pdo->prepare("UPDATE urls SET long_url = ?, short_code = ? WHERE id = ?");
                    $stmt->execute([$longUrl, $shortCode, $id]);
                }
            }
        }
    }
    header('Location: ' . BASE_PATH . '/admin');
    exit;
}

// 3.6 Delete URL (Converted to POST)
if ($uri === BASE_PATH . '/delete') {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    if ($method === 'POST') {
        validateCsrf();
        $id = $_POST['id'] ?? '';
        if (!empty($id)) {
            $stmt = $pdo->prepare("DELETE FROM urls WHERE id = ?");
            $stmt->execute([$id]);
        }
    }
    header('Location: ' . BASE_PATH . '/admin');
    exit;
}

// 4. Statistics Page
if ($uri === BASE_PATH . '/stats') {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    $id = $_GET['id'] ?? '';
    if (empty($id)) {
        header('Location: ' . BASE_PATH . '/admin');
        exit;
    }

    // Get URL Info
    $stmt = $pdo->prepare("SELECT * FROM urls WHERE id = ?");
    $stmt->execute([$id]);
    $urlData = $stmt->fetch();

    if (!$urlData) {
        die("URL tidak ditemukan.");
    }

    // Get Visits Data
    $stmt = $pdo->prepare("SELECT * FROM visits WHERE url_id = ? ORDER BY created_at DESC");
    $stmt->execute([$id]);
    $visits = $stmt->fetchAll();

    // Aggregation Logic
    $totalClicks = count($visits);
    $uniqueClicks = count(array_unique(array_column($visits, 'ip_address')));
    
    // Time Distribution (Last 7 Days)
    $clicksByDate = [];
    $browsers = [];
    $os = [];
    $devices = [];
    $countries = [];
    $referrers = [];
    $cities = [];

    foreach ($visits as $v) {
        // Date
        $date = date('Y-m-d', strtotime($v['created_at']));
        $clicksByDate[$date] = ($clicksByDate[$date] ?? 0) + 1;

        // Country
        $c = $v['country'] ?: 'Unknown';
        $countries[$c] = ($countries[$c] ?? 0) + 1;
        
        // City
        $ct = $v['city'] ?: 'Unknown';
        $cities[$ct] = ($cities[$ct] ?? 0) + 1;

        // Referrer
        $ref = $v['referrer'] ?: 'Direct';
        // Simplify referrer (domain only)
        if ($ref !== 'Direct') {
            $parsedRef = parse_url($ref, PHP_URL_HOST);
            $ref = $parsedRef ?: 'Other';
        }
        $referrers[$ref] = ($referrers[$ref] ?? 0) + 1;

        // Simple UA Parsing
        $ua = $v['user_agent'] ?: '';
        
        // Browser
        if (strpos($ua, 'Firefox') !== false) $br = 'Firefox';
        elseif (strpos($ua, 'Chrome') !== false) $br = 'Chrome';
        elseif (strpos($ua, 'Safari') !== false) $br = 'Safari';
        elseif (strpos($ua, 'Edge') !== false) $br = 'Edge';
        elseif (strpos($ua, 'Opera') !== false) $br = 'Opera';
        else $br = 'Other';
        $browsers[$br] = ($browsers[$br] ?? 0) + 1;

        // OS
        if (strpos($ua, 'Windows') !== false) $sys = 'Windows';
        elseif (strpos($ua, 'Mac') !== false) $sys = 'MacOS';
        elseif (strpos($ua, 'Linux') !== false) $sys = 'Linux';
        elseif (strpos($ua, 'Android') !== false) $sys = 'Android';
        elseif (strpos($ua, 'iOS') !== false) $sys = 'iOS';
        else $sys = 'Other';
        $os[$sys] = ($os[$sys] ?? 0) + 1;

        // Device
        if (strpos($ua, 'Mobile') !== false || strpos($ua, 'Android') !== false || strpos($ua, 'iPhone') !== false) $dev = 'Mobile';
        else $dev = 'Desktop';
        $devices[$dev] = ($devices[$dev] ?? 0) + 1;
    }

    // Sort Data
    arsort($countries); arsort($cities); arsort($referrers); arsort($browsers); arsort($os);

    renderHeader(__('stats_title') . ": " . $urlData['short_code']);
    
    // Sadera Topbar for Stats
    echo "<nav class='sadera-topbar'>";
    echo "<div class='sadera-brand'>";
    echo "<img src='https://saderawisuda.my.id/login/admin/assets/img/logo.png' alt='Logo' class='sadera-logo'>";
    echo "<div class='sadera-divider'></div>";
    echo "<span class='sadera-text'>SADÉRA SHORTENER</span>";
    echo "</div>";
    echo "<div class='sadera-nav-links'>";
    echo "<a href='" . BASE_PATH . "/admin'>&larr; " . __('back_dashboard') . "</a>";
    echo "</div></nav>";

    // Inline Chart.js
    echo "<script src='https://cdn.jsdelivr.net/npm/chart.js'></script>";

    echo "<section class='section pt-0'>";
    echo "<div class='container'>";
    
    echo "<h1 class='title mb-2'>" . __('stats_title') . "</h1>";
    echo "<p class='subtitle mb-5'>" . __('target') . ": <a href='{$urlData['long_url']}' target='_blank'>{$urlData['long_url']}</a></p>";

    // Summary Cards (Minimalist adaptation)
    echo "<div class='columns is-multiline'>";
    echo "<div class='column is-3'><div class='box has-text-centered'><p class='heading'>" . __('total_clicks') . "</p><p class='title'>$totalClicks</p></div></div>";
    echo "<div class='column is-3'><div class='box has-text-centered'><p class='heading'>" . __('unique_clicks') . "</p><p class='title'>$uniqueClicks</p></div></div>";
    echo "<div class='column is-3'><div class='box has-text-centered'><p class='heading'>" . __('top_country') . "</p><p class='title'>" . (array_key_first($countries) ?? '-') . "</p></div></div>";
    echo "<div class='column is-3'><div class='box has-text-centered'><p class='heading'>" . __('main_device') . "</p><p class='title'>" . (array_key_first($devices) ?? '-') . "</p></div></div>";
    echo "</div>";

    // Charts Row 1
    echo "<div class='columns'>";
    
    // Timeline
    echo "<div class='column is-8'>";
    echo "<div class='box'><h3 class='title is-5 mb-4'>" . __('click_trend') . "</h3><canvas id='chartTimeline'></canvas></div>";
    echo "</div>";
    
    // Referrers
    echo "<div class='column is-4'>";
    echo "<div class='box'><h3 class='title is-5 mb-4'>" . __('traffic_source') . "</h3><canvas id='chartReferrers'></canvas></div>";
    echo "</div>";
    echo "</div>"; // columns

    // Charts Row 2
    echo "<div class='columns'>";
    // Geo
    echo "<div class='column is-4'>";
    echo "<div class='box'><h3 class='title is-5 mb-4'>" . __('location_country') . "</h3><canvas id='chartCountry'></canvas></div>";
    echo "</div>";
    // OS
    echo "<div class='column is-4'>";
    echo "<div class='box'><h3 class='title is-5 mb-4'>" . __('operating_system') . "</h3><canvas id='chartOS'></canvas></div>";
    echo "</div>";
    // Browser
    echo "<div class='column is-4'>";
    echo "<div class='box'><h3 class='title is-5 mb-4'>" . __('browser') . "</h3><canvas id='chartBrowser'></canvas></div>";
    echo "</div>";
    echo "</div>"; // columns
    
    
    // Raw Data Table (Last 50)
    echo "<div class='box mt-5'>";
    echo "<h3 class='title is-5 mb-4'>" . __('visit_history') . "</h3>";
    echo "<div class='table-container'>";
    echo "<table class='table is-striped is-fullwidth is-narrow'>";
    echo "<thead><tr><th>" . __('time') . "</th><th>IP</th><th>" . __('location') . "</th><th>OS/" . __('browser') . "</th><th>" . __('source') . "</th></tr></thead>";
    echo "<tbody>";
    $count = 0;
    foreach ($visits as $v) {
        if ($count++ >= 50) break;
        echo "<tr>";
        echo "<td>{$v['created_at']}</td>";
        echo "<td>" . substr($v['ip_address'], 0, -3) . "***" . "</td>"; // Mask IP
        echo "<td>{$v['city']}, {$v['country']}</td>";
        echo "<td><span class='tag is-light'>" . htmlspecialchars(substr($v['user_agent'], 0, 50)) . "...</span></td>";
        echo "<td>" . htmlspecialchars($v['referrer'] ?: '-') . "</td>";
        echo "</tr>";
    }
    echo "</tbody></table></div></div>";

    echo "</div></section>";

    // JSON Data for Charts
    $jsonDateLabels = json_encode(array_keys($clicksByDate));
    $jsonDateValues = json_encode(array_values($clicksByDate));
    $jsonRefLabels = json_encode(array_keys($referrers));
    $jsonRefValues = json_encode(array_values($referrers));
    $jsonCountryLabels = json_encode(array_keys($countries));
    $jsonCountryValues = json_encode(array_values($countries));
    $jsonOSLabels = json_encode(array_keys($os));
    $jsonOSValues = json_encode(array_values($os));
    $jsonBrowserLabels = json_encode(array_keys($browsers));
    $jsonBrowserValues = json_encode(array_values($browsers));

    echo "<script>
    const ctxTimeline = document.getElementById('chartTimeline').getContext('2d');
    new Chart(ctxTimeline, {
        type: 'line',
        data: {
            labels: $jsonDateLabels,
            datasets: [{
                label: '" . __('click_count') . "',
                data: $jsonDateValues,
                borderColor: '#ad6c4e',
                backgroundColor: 'rgba(173, 108, 78, 0.1)',
                borderWidth: 2,
                pointRadius: 3,
                tension: 0.1,
                fill: true
            }]
        }
    });

    const pieColors = ['#ad6c4e', '#c27a58', '#d99276', '#a0a0a0', '#404040'];

    const ctxRef = document.getElementById('chartReferrers').getContext('2d');
    new Chart(ctxRef, {
        type: 'doughnut',
        data: {
            labels: $jsonRefLabels,
            datasets: [{
                data: $jsonRefValues,
                backgroundColor: pieColors,
                borderWidth: 0
            }]
        }
    });

    const ctxCountry = document.getElementById('chartCountry').getContext('2d');
    new Chart(ctxCountry, {
        type: 'bar',
        data: {
            labels: $jsonCountryLabels,
            datasets: [{
                label: '" . __('visitors') . "',
                data: $jsonCountryValues,
                backgroundColor: '#ad6c4e',
                borderRadius: 4
            }]
        }
    });

    const ctxOS = document.getElementById('chartOS').getContext('2d');
    new Chart(ctxOS, {
        type: 'pie',
        data: {
            labels: $jsonOSLabels,
            datasets: [{
                data: $jsonOSValues,
                backgroundColor: pieColors,
                borderWidth: 0
            }]
        }
    });

    const ctxBrowser = document.getElementById('chartBrowser').getContext('2d');
    new Chart(ctxBrowser, {
        type: 'pie',
        data: {
            labels: $jsonBrowserLabels,
            datasets: [{
                data: $jsonBrowserValues,
                backgroundColor: pieColors,
                borderWidth: 0
            }]
        }
    });
    </script>";

    renderFooter();
    exit;
}

// 5. Admin Dashboard
if ($uri === BASE_PATH . '/admin') {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header('Location: ' . BASE_PATH . '/login');
        exit;
    }

    $username = $_SESSION['username'];
    $message = "";

    // Handle Create URL
    if ($method === 'POST') {
        validateCsrf();
        $longUrl = $_POST['long_url'] ?? '';
        $shortCode = $_POST['short_code'] ?? '';

        if (filter_var($longUrl, FILTER_VALIDATE_URL)) {
            if (empty($shortCode)) {
                $shortCode = generateCode();
            }

            // Validasi Karakter Short Code
            if (!preg_match('/^[a-zA-Z0-9\-_]+$/', $shortCode)) {
                $message = "<p style='color:var(--text-color); font-weight: 500;'>" . __('error_code_invalid') . " (Hanya huruf, angka, - dan _)</p>";
            } else {
                // Cek duplikat
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM urls WHERE short_code = ?");
                $stmt->execute([$shortCode]);
                if ($stmt->fetchColumn() > 0) {
                    $message = "<p style='color:var(--text-color); font-weight: 500;'>" . sprintf(__('error_code_used'), $shortCode) . "</p>";
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO urls (long_url, short_code, user_id) VALUES (?, ?, ?)");
                        $stmt->execute([$longUrl, $shortCode, $_SESSION['user_id']]);
                        $baseUrl = getBaseUrl();
                        $message = "<p style='color:var(--success); font-weight: 500;'>" . __('success_created') . " <a href='$baseUrl" . BASE_PATH . "/$shortCode' target='_blank'>$baseUrl" . BASE_PATH . "/$shortCode</a></p>";
                    } catch (Exception $e) {
                        $message = "<p style='color:var(--text-color); font-weight: 500;'>Error: " . $e->getMessage() . "</p>";
                    }
                }
            }
        } else {
            $message = "<p style='color:var(--text-color); font-weight: 500;'>" . __('error_invalid_url') . "</p>";
        }
    }

    // Tampilan Dashboard
    renderHeader($appTitle);
    
    // Sadera Topbar
    echo "<nav class='sadera-topbar'>";
    echo "<div class='sadera-brand'>";
    echo "<img src='https://saderawisuda.my.id/login/admin/assets/img/logo.png' alt='Logo' class='sadera-logo'>";
    echo "<div class='sadera-divider'></div>";
    echo "<span class='sadera-text'>SADÉRA SHORTENER</span>";
    echo "</div>";
    
    echo "<div class='sadera-nav-links'>";
    echo "<span style='color: var(--text-muted); margin-right:10px;'>Hi, $username</span>";
    if (!empty($_SESSION['is_admin'])) {
        echo "<a href='" . BASE_PATH . "/users'>" . __('manage_users') . "</a>";
        echo "<a href='" . BASE_PATH . "/api'>" . __('api_manage') . "</a>";
    }
    echo "<a href='" . BASE_PATH . "/logout' class='btn-logout'>" . __('logout') . "</a>";
    echo "</div></nav>";

    // Main Content
    echo "<section class='section pt-0'>";
    echo "<div class='container'>";
    
    echo "<div class='columns'>";
    echo "<div class='column is-8 is-offset-2'>";
    
    // Create URL Card
    echo "<div class='box mb-6'>";
    echo "<p class='title is-4 mb-4'>" . __('create_url') . "</p>";
    if(!empty($message)) echo "<div class='content mb-4'>$message</div>";
    echo "<form method='post'>";
    echo csrfField();
    echo "<div class='field has-addons'>";
    echo "<div class='control is-expanded'><input class='input' type='text' name='long_url' placeholder='" . __('long_url_ph') . "' required></div>";
    echo "<div class='control'><input class='input' type='text' name='short_code' placeholder='" . __('short_code_ph') . "'></div>";
    echo "<div class='control'><button class='button is-primary' type='submit'>" . __('shorten_btn') . "</button></div>";
    echo "</div>";
    echo "</form>";
    echo "</div>"; // card

    // Tabel Data dengan Pagination dan Search
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 5;
    $offset = ($page - 1) * $limit;
    $search = $_GET['q'] ?? '';

    // Ambil data (Filter by User)
    $sql = "SELECT *, 
            (SELECT COUNT(*) FROM visits WHERE visits.url_id = urls.id) as total_clicks,
            (SELECT COUNT(DISTINCT ip_address) FROM visits WHERE visits.url_id = urls.id) as unique_clicks
            FROM urls WHERE user_id = ?";
    $params = [$_SESSION['user_id']];
    
    if (!empty($search)) {
        $sql .= " AND (long_url LIKE ? OR short_code LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $sql .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $urls = $stmt->fetchAll();

    // Hitung total data untuk pagination (Filter by User)
    $sqlCount = "SELECT COUNT(*) FROM urls WHERE user_id = ?";
    $countParams = [$_SESSION['user_id']];
    if (!empty($search)) {
        $sqlCount .= " AND (long_url LIKE ? OR short_code LIKE ?)";
        $countParams[] = "%$search%";
        $countParams[] = "%$search%";
    }
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute($countParams);
    $totalRows = $stmtCount->fetchColumn();
    $totalPages = ceil($totalRows / $limit);

    echo "<div class='box'>";
    echo "<h2 class='title is-5 mb-4'>" . __('history') . "</h2>";
    
    // Search Bar
    echo "<form method='get' class='mb-5'>";
    echo "<div class='field has-addons'>";
    echo "<div class='control is-expanded'>";
    echo "<input class='input' type='text' name='q' placeholder='" . __('search_ph') . "' value='" . htmlspecialchars($search) . "'>";
    echo "</div>";
    echo "<div class='control'>";
    echo "<button class='button is-light' type='submit'><span class='icon'><i class='fas fa-search'></i></span></button>";
    echo "</div>";
    if (!empty($search)) {
        echo "<div class='control'>";
        echo "<a href='" . BASE_PATH . "/admin' class='button is-light'>" . __('reset') . "</a>";
        echo "</div>";
    }
    echo "</div>";
    echo "</form>";

    echo "<div class='table-container'>";
    echo "<table class='table is-hoverable is-fullwidth is-responsive-cards'>";
    echo "<thead><tr><th>" . __('original_url') . "</th><th>" . __('short_url') . "</th><th>Unique/Hits</th><th width='200'>" . __('actions') . "</th></tr></thead>";
    echo "<tbody>";
    foreach ($urls as $u) {
        $shortLink = getBaseUrl() . BASE_PATH . "/" . $u['short_code'];
        $longUrlDisplay = htmlspecialchars($u['long_url']);
        echo "<tr>";
        echo "<td data-label='URL Asli' style='max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;' title='$longUrlDisplay'>$longUrlDisplay</td>";
        echo "<td data-label='URL Pendek'><a href='$shortLink' target='_blank'>{$u['short_code']}</a></td>";
        echo "<td data-label='Unique/Hits'>" . ($u['unique_clicks'] ?? 0) . " / " . ($u['total_clicks'] ?? 0) . "</td>";
        echo "<td data-label='Aksi'>";
        // Action Buttons
        echo "<div class='buttons are-small'>";
        echo "<a class='button is-light' href='" . BASE_PATH . "/stats?id={$u['id']}' title='" . __('stats') . "'><i class='fas fa-chart-bar'></i></a>";
        echo "<button class='button is-light' onclick='openEditModal(\"{$u['id']}\", \"" . htmlspecialchars($u['long_url'], ENT_QUOTES) . "\", \"{$u['short_code']}\")' title='" . __('edit') . "'><i class='fas fa-edit'></i></button>";
        echo "<button class='button is-light' onclick='copyToClipboard(\"$shortLink\")' title='" . __('copy') . "'><i class='fas fa-copy'></i></button>";
        echo "<button class='button is-light' onclick='openQRModal(\"$shortLink\")' title='" . __('qr_code') . "'><i class='fas fa-qrcode'></i></button>";
        // Delete converted to Form
        echo "<form method='post' action='" . BASE_PATH . "/delete' style='display:inline;' onsubmit='return confirm(\"" . __('confirm_delete') . "\")'>";
        echo csrfField();
        echo "<input type='hidden' name='id' value='{$u['id']}'>";
        echo "<button class='button is-danger is-light has-text-danger' type='submit' title='" . __('delete') . "'><i class='fas fa-trash'></i></button>";
        echo "</form>";
        echo "</div>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</tbody>";
    echo "</table>";
    echo "</div>"; // table-container

    // Pagination Controls
    if ($totalPages > 1) {
        echo "<nav class='pagination is-centered mt-5' role='navigation' aria-label='pagination'>";
        $prevPage = $page - 1;
        $nextPage = $page + 1;
        $qParam = !empty($search) ? "&q=" . urlencode($search) : "";
        
        if ($page > 1) {
            echo "<a class='pagination-previous' href='?page=$prevPage$qParam'>" . __('prev') . "</a>";
        } else {
            echo "<a class='pagination-previous' disabled>" . __('prev') . "</a>";
        }
        
        if ($page < $totalPages) {
            echo "<a class='pagination-next' href='?page=$nextPage$qParam'>" . __('next') . "</a>";
        } else {
            echo "<a class='pagination-next' disabled>" . __('next') . "</a>";
        }
        
        echo "<ul class='pagination-list'>";
        echo "<li><a class='pagination-link is-current'>" . __('page') . " $page of $totalPages</a></li>";
        echo "</ul>";
        echo "</nav>";
    }

    echo "</div>"; // box
    
    echo "</div>"; // column
    echo "</div>"; // columns
    echo "</div>"; // container
    echo "</section>";

    // Modals
    // Edit Modal
    echo "<div id='editModal' class='modal'>";
    echo "<div class='modal-background' onclick='closeEditModal()'></div>";
    echo "<div class='modal-card'>";
    echo "<header class='modal-card-head'><p class='modal-card-title'>" . __('edit') . " URL</p><button class='delete' aria-label='close' onclick='closeEditModal()'></button></header>";
    echo "<section class='modal-card-body'>";
    echo "<form method='post' action='" . BASE_PATH . "/update'>";
    echo csrfField();
    echo "<input type='hidden' name='id' id='edit_id'>";
    echo "<div class='field'><label class='label'>" . __('original_url') . "</label><div class='control'><input class='input' type='text' name='long_url' id='edit_long_url' required></div></div>";
    echo "<div class='field'><label class='label'>" . __('short_url') . "</label><div class='control'><input class='input' type='text' name='short_code' id='edit_short_code' required></div></div>";
    echo "<div class='field mt-5'><button class='button is-primary is-fullwidth' type='submit'>" . __('save_pass') . "</button></div>";
    echo "</form>";
    echo "</section>";
    echo "</div>"; // modal-card
    echo "</div>"; // modal

    // QR Modal
    echo "<div id='qrModal' class='modal'>";
    echo "<div class='modal-background' onclick='closeQRModal()'></div>";
    echo "<div class='modal-content has-text-centered p-5 box' style='width: auto; display: inline-block;'>";
    echo "<h3 class='title is-5 mb-4'>" . __('qr_code') . "</h3>";
    echo "<div id='qrcode' style='display: flex; justify-content: center; background: white; padding: 10px; border-radius: 8px;'></div>";
    echo "<p class='mt-4 example-link is-size-7' style='word-break: break-all;' id='qrLinkText'></p>";
    echo "<button class='button is-light mt-4' onclick='downloadQR()'><span class='icon'><i class='fas fa-download'></i></span><span>" . __('download_qr') . "</span></button>";
    echo "</div>";
    echo "<button class='modal-close is-large' aria-label='close' onclick='closeQRModal()'></button>";
    echo "</div>";

    // Scripts
    echo "<script>
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('" . __('link_copied') . ": ' + text);
        }, (err) => {
            console.error('" . __('copy_failed') . ": ', err);
        });
    }

    function openEditModal(id, longUrl, shortCode) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_long_url').value = longUrl;
        document.getElementById('edit_short_code').value = shortCode;
        document.getElementById('editModal').classList.add('is-active');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.remove('is-active');
    }

    function openQRModal(url) {
        document.getElementById('qrcode').innerHTML = '';
        document.getElementById('qrLinkText').innerText = url;
        new QRCode(document.getElementById('qrcode'), {
            text: url,
            width: 160,
            height: 160,
            colorDark : '#000000',
            colorLight : '#ffffff'
        });
        document.getElementById('qrModal').classList.add('is-active');
    }

    function closeQRModal() {
        document.getElementById('qrModal').classList.remove('is-active');
    }

    function downloadQR() {
        const qrDiv = document.getElementById('qrcode');
        // QRCode.js usually renders an img or canvas. Check both.
        const img = qrDiv.querySelector('img');
        const canvas = qrDiv.querySelector('canvas');
        
        let url = '';
        if (img && img.src) {
            url = img.src;
        } else if (canvas) {
            url = canvas.toDataURL('image/png');
        }

        if (url) {
            const link = document.createElement('a');
            link.href = url;
            link.download = 'qrcode.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        } else {
            alert('QR Code belum siap/gagal digenerate.');
        }
    }
    </script>";
    
    renderFooter();
    exit;
}

// 6. User Management (Admin Only)
if ($uri === BASE_PATH . '/users') {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || empty($_SESSION['is_admin'])) {
        header('Location: ' . BASE_PATH . '/admin');
        exit;
    }

    $message = "";

    // Handle Actions
    if ($method === 'POST') {
        validateCsrf();
        $action = $_POST['action'] ?? '';
        $targetId = $_POST['user_id'] ?? '';

        if (!empty($targetId)) {
            if ($action === 'delete') {
                // Prevent self-delete
                if ($targetId == $_SESSION['user_id']) {
                    $message = "<div class='notification is-danger'>Tidak dapat menghapus akun sendiri.</div>";
                } else {
                     $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    if ($stmt->execute([$targetId])) {
                         $message = "<div class='notification is-success'>User berhasil dihapus.</div>";
                    }
                }
            } elseif ($action === 'reset_password') {
                $newPass = $_POST['new_password'] ?? '';
                if (strlen($newPass) < 6) {
                    $message = "<div class='notification is-warning'>Password minimal 6 karakter.</div>";
                } else {
                    $hashed = password_hash($newPass, PASSWORD_BCRYPT);
                    // Force change password = 1 so they must change it next time
                    $stmt = $pdo->prepare("UPDATE users SET password = ?, force_change_password = 1 WHERE id = ?");
                    if ($stmt->execute([$hashed, $targetId])) {
                         $message = "<div class='notification is-success'>" . __('msg_pass_reset') . "</div>";
                    }
                }
            } elseif ($action === 'promote') {
                $stmt = $pdo->prepare("UPDATE users SET is_admin = 1 WHERE id = ?");
                if ($stmt->execute([$targetId])) {
                     $message = "<div class='notification is-success'>" . __('msg_promoted') . "</div>";
                }
            } elseif ($action === 'demote') {
                if ($targetId == $_SESSION['user_id']) {
                    if ($stmt->execute([$targetId])) {
                         $message = "<div class='notification is-success'>" . __('msg_demoted') . "</div>";
                    }
                }
            }
        }
    }

    // Get Users
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id ASC");
    $users = $stmt->fetchAll();

    renderHeader(__('manage_users'));
    
    echo "<nav class='sadera-topbar'>";
    echo "<div class='sadera-brand'>";
    echo "<img src='https://saderawisuda.my.id/login/admin/assets/img/logo.png' alt='Logo' class='sadera-logo'>";
    echo "<div class='sadera-divider'></div>";
    echo "<span class='sadera-text'>SADÉRA SHORTENER</span>";
    echo "</div>";
    echo "<div class='sadera-nav-links'>";
    echo "<a href='" . BASE_PATH . "/admin'>&larr; " . __('back_dashboard') . "</a>";
    echo "</div></nav>";

    echo "<section class='section pt-0'>";
    echo "<div class='container'>";
    echo "<div class='level mb-5'>";
    echo "<div class='level-left'><div class='level-item'><h1 class='title mb-0'>" . __('manage_users') . "</h1></div></div>";
    echo "<div class='level-right'><div class='level-item'><a class='button is-primary' href='" . BASE_PATH . "/register'><i class='fas fa-user-plus mr-2'></i>" . __('add_user') . "</a></div></div>";
    echo "</div>";
    
    if (!empty($message)) echo $message;
    
    echo "<div class='box'>";
    echo "<table class='table is-fullwidth is-hoverable'>";
    echo "<thead><tr><th>" . __('id_col') . "</th><th>" . __('username_col') . "</th><th>" . __('status_col') . "</th><th>" . __('action_col') . "</th></tr></thead>";
    echo "<tbody>";
    foreach ($users as $u) {
        echo "<tr>";
        echo "<td>{$u['id']}</td>";
        echo "<td>" . htmlspecialchars($u['username']) . "</td>";
        echo "<td>";
        if ($u['is_admin']) echo "<span class='tag is-dark mr-1'>" . __('role_admin') . "</span>";
        echo ($u['force_change_password'] ? "<span class='tag is-light'>" . __('force_pass') . "</span>" : "<span class='tag is-light'>" . __('active') . "</span>");
        echo "</td>";
        echo "<td>";
        echo "<div class='buttons are-small'>";
        
        // Promotion/Demotion Logic
        if ($u['id'] != $_SESSION['user_id']) { // Check ID instead of username
            if ($u['is_admin']) {
                echo "<button class='button is-light' onclick='if(confirm(\"" . __('confirm_demote') . "\")) { submitForm(\"demote\", \"{$u['id']}\"); }' title='" . __('demote_admin') . "'><i class='fas fa-user-minus'></i></button>";
            } else {
                echo "<button class='button is-light' onclick='if(confirm(\"" . __('confirm_promote') . "\")) { submitForm(\"promote\", \"{$u['id']}\"); }' title='" . __('promote_admin') . "'><i class='fas fa-user-plus'></i></button>";
            }
            echo "<button class='button is-light is-danger has-text-danger' onclick='if(confirm(\"" . __('confirm_delete_user') . "\")) { submitForm(\"delete\", \"{$u['id']}\"); }' title='" . __('delete') . "'><i class='fas fa-trash'></i></button>";
        }

        echo "<button class='button is-light' onclick='openResetModal(\"{$u['id']}\", \"{$u['username']}\")' title='" . __('reset_pass') . "'><i class='fas fa-key'></i></button>";
        echo "</div>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
    echo "</div>";
    
    echo "</div></section>";

    // Hidden Form for Actions
    echo "<form id='actionForm' method='post' style='display:none;'>";
    echo csrfField();
    echo "<input type='hidden' name='action' id='formAction'>";
    echo "<input type='hidden' name='user_id' id='formUserId'>";
    echo "</form>";

    // Reset Password Modal
    echo "<div id='resetModal' class='modal'>";
    echo "<div class='modal-background' onclick='closeResetModal()'></div>";
    echo "<div class='modal-card'>";
    echo "<header class='modal-card-head'><p class='modal-card-title'>" . __('reset_pass') . ": <span id='resetUsername'></span></p><button class='delete' onclick='closeResetModal()'></button></header>";
    echo "<section class='modal-card-body'>";
    echo "<form method='post'>";
    echo csrfField();
    echo "<input type='hidden' name='action' value='reset_password'>";
    echo "<input type='hidden' name='user_id' id='resetUserId'>";
    echo "<div class='field'><label class='label'>" . __('new_pass') . "</label><div class='control'><input class='input' type='text' name='new_password' required minlength='6' placeholder='" . __('min_6_chars') . "'></div></div>";
    echo "<div class='field mt-5'><button class='button is-primary is-fullwidth' type='submit'>" . __('reset_pass') . "</button></div>";
    echo "</form>";
    echo "</section>";
    echo "</div></div>";

    echo "<script>
    function submitForm(action, userId) {
        document.getElementById('formAction').value = action;
        document.getElementById('formUserId').value = userId;
        document.getElementById('actionForm').submit();
    }
    function openResetModal(id, username) {
        document.getElementById('resetUserId').value = id;
        document.getElementById('resetUsername').innerText = username;
        document.getElementById('resetModal').classList.add('is-active');
    }
    function closeResetModal() {
        document.getElementById('resetModal').classList.remove('is-active');
    }
    </script>";

    renderFooter();
    exit;
}

// 7. Short URL Redirect
$escapedBase = preg_quote(BASE_PATH, '/');
if (preg_match('/^' . $escapedBase . '\/([a-zA-Z0-9\-_]+)$/', $uri, $matches)) {
    $code = $matches[1];
    
    // Ignore reserved words
    if (in_array($code, ['login', 'register', 'logout', 'admin'])) {
        $fallback = sprintf("%s/admin", defined('BASE_PATH') ? BASE_PATH : '');
        header("Location: $fallback");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, long_url FROM urls WHERE short_code = ?");
    $stmt->execute([$code]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        $url = $result['long_url'];
        $url_id = $result['id'] ?? null; 

        // Log Visit
        if ($url_id) {
            $ip = $_SERVER['REMOTE_ADDR'];
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $ref = $_SERVER['HTTP_REFERER'] ?? '';
            
            // Get Geo
            $geo = getGeoLocation($ip);
            
            $stmtLog = $pdo->prepare("INSERT INTO visits (url_id, ip_address, country, city, user_agent, referrer) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtLog->execute([$url_id, $ip, $geo['country'], $geo['city'], $ua, $ref]);
        }

        header("Location: $url");
        exit;
    } else {
        http_response_code(404);
        renderHeader(__('error_404'));
        echo "<section class='hero is-danger is-fullheight'>";
        echo "<div class='hero-body'>";
        echo "<div class='container has-text-centered'>";
        echo "<h1 class='title is-1' style='color:#fff !important;'>404</h1>";
        echo "<p class='subtitle is-3' style='color:#fff !important;'>" . __('url_not_found') . "</p>";
        echo "<p class='mb-6'>" . __('link_invalid') . "</p>";
        echo "<a href='" . BASE_PATH . "/login' class='button is-light is-medium'>" . __('back_home') . "</a>";
        echo "</div>";
        echo "</div>";
        echo "</section>";
        renderFooter();
        exit;
    }
}

// 6. Default / Fallback
$fallbackUrl = sprintf("%s/admin", defined('BASE_PATH') ? BASE_PATH : '');
header("Location: $fallbackUrl");
exit;