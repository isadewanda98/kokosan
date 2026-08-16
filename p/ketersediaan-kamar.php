<?php
// File: p/ketersediaan-kamar.php
// Halaman publik untuk melihat ketersediaan kamar kost

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// 1. LOAD FILE CONFIG
// ============================================
$possiblePaths = [
    __DIR__ . '/../includes/config.php',
    __DIR__ . '/../../includes/config.php',
    dirname(__DIR__) . '/includes/config.php',
    $_SERVER['DOCUMENT_ROOT'] . '/includes/config.php',
    $_SERVER['DOCUMENT_ROOT'] . '/../includes/config.php',
];

$configLoaded = false;
foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $configLoaded = true;
        break;
    }
}

if (!$configLoaded) {
    die('Config file tidak ditemukan!');
}

// ============================================
// 2. LOAD FILE APPS-SCRIPT.PHP
// ============================================
$appsPaths = [
    __DIR__ . '/../includes/apps-script.php',
    dirname(__DIR__) . '/includes/apps-script.php',
    $_SERVER['DOCUMENT_ROOT'] . '/includes/apps-script.php',
    $_SERVER['DOCUMENT_ROOT'] . '/../includes/apps-script.php',
];

foreach ($appsPaths as $path) {
    if (file_exists($path)) {
        require_once $path;
        break;
    }
}

// ============================================
// 3. CLASS KOSDATABASE
// ============================================
if (!class_exists('KosDatabase')) {
    class KosDatabase {
        private $db;
        
        public function __construct() {
            global $pdo;
            if (!isset($pdo)) {
                $host = 'localhost';
                $dbname = 'biwhffga_kost';     
                $username = 'biwhffga_kost';   
                $password = 'password_anda';   
                
                try {
                    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    die("Koneksi database gagal: " . $e->getMessage());
                }
            }
            $this->db = $pdo;
        }
        
        public function getAllPenghuni() {
            try {
                $query = "SELECT * FROM penghuni WHERE status = 'Aktif' ORDER BY no_kamar ASC";
                $stmt = $this->db->prepare($query);
                $stmt->execute();
                return $stmt->fetchAll();
            } catch (PDOException $e) {
                return [];
            }
        }
    }
}

// ============================================
// 4. AMBIL & PROSES DATA
// ============================================
try {
    $db = new KosDatabase();
    $semuaPenghuni = $db->getAllPenghuni();
    if (!is_array($semuaPenghuni)) $semuaPenghuni = [];
} catch (Exception $e) {
    $semuaPenghuni = [];
}

$statusKamar = [];
for ($i = 1; $i <= 9; $i++) {
    $statusKamar[$i] = 'kosong';
}

foreach ($semuaPenghuni as $p) {
    $noKamar = intval($p['no_kamar'] ?? 0);
    if ($noKamar >= 1 && $noKamar <= 9) {
        if (strtolower($p['status'] ?? '') === 'aktif') {
            $statusKamar[$noKamar] = 'aktif';
        }
    }
}

$area1 = range(1, 6);
$area2 = range(7, 9);

$kamarTerisi = 0; $kamarKosong = 0;

foreach ($area1 as $k) {
    if ($statusKamar[$k] === 'aktif') $kamarTerisi++; else $kamarKosong++;
}
foreach ($area2 as $k) {
    if ($statusKamar[$k] === 'aktif') $kamarTerisi++; else $kamarKosong++;
}

$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ketersediaan Kamar - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #ffffff;
            color: #111111;
            line-height: 1.5;
            padding: 60px 24px;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            max-width: 700px;
            margin: 0 auto;
        }

        /* --- Header & Stats --- */
        .header {
            margin-bottom: 48px;
        }

        .header h1 {
            font-size: 24px;
            font-weight: 600;
            letter-spacing: -0.5px;
            margin-bottom: 12px;
        }

        .stats {
            display: flex;
            gap: 24px;
            font-size: 14px;
            color: #666666;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }
        .dot.green { background-color: #10b981; }
        .dot.gray { background-color: #d1d5db; }

        /* --- Layout Area --- */
        .area-section {
            margin-bottom: 48px;
        }

        .area-title {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #888888;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f0f0f0;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 16px;
        }

        /* --- Cards --- */
        .card {
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            padding: 24px 16px;
            text-align: center;
            background: #ffffff;
        }

        .card .room-num {
            font-size: 32px;
            font-weight: 300;
            margin-bottom: 12px;
            color: #111111;
        }

        .card .status {
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        /* Card Terisi (Redup / Disabled look) */
        .card.terisi {
            background: #fafafa;
            border-color: #f0f0f0;
        }

        .card.terisi .room-num {
            color: #a0a0a0;
        }

        .card.terisi .status {
            color: #888888;
        }

        /* Card Kosong */
        .card.kosong .status {
            color: #10b981;
        }

        /* --- Footer --- */
        .footer {
            margin-top: 60px;
            font-size: 12px;
            color: #999999;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #f0f0f0;
            padding-top: 24px;
        }

        .footer a {
            color: #666666;
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer a:hover {
            color: #111111;
        }

        @media (max-width: 480px) {
            body { padding: 40px 20px; }
            .grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .card { padding: 20px 12px; }
            .footer { flex-direction: column; gap: 12px; align-items: flex-start; }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="header">
            <h1>Ketersediaan Kamar</h1>
            <div class="stats">
                <div class="stat-item">
                    <div class="dot green"></div>
                    <span><?= $kamarKosong ?> Tersedia</span>
                </div>
                <div class="stat-item">
                    <div class="dot gray"></div>
                    <span><?= $kamarTerisi ?> Terisi</span>
                </div>
            </div>
        </div>

        <!-- Area Depan -->
        <div class="area-section">
            <div class="area-title">Area Depan (1 - 6)</div>
            <div class="grid">
                <?php foreach ($area1 as $kamar): 
                    $isTerisi = ($statusKamar[$kamar] === 'aktif');
                ?>
                    <div class="card <?= $isTerisi ? 'terisi' : 'kosong' ?>">
                        <div class="room-num"><?= sprintf("%02d", $kamar) ?></div>
                        <div class="status">
                            <div class="dot <?= $isTerisi ? 'gray' : 'green' ?>"></div>
                            <?= $isTerisi ? 'Terisi' : 'Kosong' ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Area Belakang -->
        <div class="area-section">
            <div class="area-title">Area Belakang (7 - 9)</div>
            <div class="grid">
                <?php foreach ($area2 as $kamar): 
                    $isTerisi = ($statusKamar[$kamar] === 'aktif');
                ?>
                    <div class="card <?= $isTerisi ? 'terisi' : 'kosong' ?>">
                        <div class="room-num"><?= sprintf("%02d", $kamar) ?></div>
                        <div class="status">
                            <div class="dot <?= $isTerisi ? 'gray' : 'green' ?>"></div>
                            <?= $isTerisi ? 'Terisi' : 'Kosong' ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="footer">
            <span>Update: <?= date('d/m/Y H:i') ?></span>
            <a href="<?= $baseUrl ?>/admin/dashboard.php">Login Admin &rarr;</a>
        </div>

    </div>
</body>
</html>