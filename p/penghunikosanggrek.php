<?php
// File: penghunikosanggrek.php
// Menampilkan daftar penghuni AKTIF dalam format CARD (sederhana)
// Dengan proteksi password session dan pengelompokan Area

session_start();

// Cek apakah sudah login dengan password
if (!isset($_SESSION['akses_public'])) {
    header('Location: verify-password.php');
    exit;
}

// Aktifkan error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Gunakan config.php yang sudah ada
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/apps-script.php';

// Inisialisasi koneksi ke Database
$db = new KosDatabase();

// Ambil semua data penghuni dari MySQL
$semuaPenghuni = $db->getAllPenghuni();

// Fungsi untuk konversi jenis kelamin
function formatJenisKelamin($jk) {
    if (empty($jk)) return '-';
    $jk = strtoupper(trim($jk));
    if ($jk == 'L') return 'Laki-laki';
    if ($jk == 'P') return 'Perempuan';
    return $jk;
}

// Fungsi untuk menentukan area berdasarkan nomor kamar
function getAreaByKamar($noKamar) {
    $noKamar = intval($noKamar);
    if ($noKamar >= 1 && $noKamar <= 6) {
        return 1;
    } elseif ($noKamar >= 7 && $noKamar <= 9) {
        return 2;
    }
    return null;
}

// Filter status AKTIF saja
$dataFiltered = [];
foreach ($semuaPenghuni as $p) {
    $status = $p['status'] ?? '';
    if (strtolower($status) === 'aktif') {
        $dataFiltered[] = $p;
    }
}

$totalAktif = count($dataFiltered);

// Sorting berdasarkan nomor kamar ASC (default)
usort($dataFiltered, function($a, $b) {
    return intval($a['no_kamar'] ?? 0) - intval($b['no_kamar'] ?? 0);
});

// Pisahkan data berdasarkan Area
$dataArea1 = [];
$dataArea2 = [];

foreach ($dataFiltered as $p) {
    $noKamar = $p['no_kamar'] ?? 0;
    $area = getAreaByKamar($noKamar);
    
    if ($area == 1) {
        $dataArea1[] = $p;
    } elseif ($area == 2) {
        $dataArea2[] = $p;
    }
}

$totalArea1 = count($dataArea1);
$totalArea2 = count($dataArea2);

// CARI TAHU NAMA FIELD ID YANG BENAR
$fieldId = 'id'; // default
if (!empty($semuaPenghuni)) {
    $sampleKeys = array_keys($semuaPenghuni[0]);
    if (in_array('id_kost', $sampleKeys)) {
        $fieldId = 'id_kost';
    } elseif (in_array('id', $sampleKeys)) {
        $fieldId = 'id';
    } elseif (in_array('penghuni_id', $sampleKeys)) {
        $fieldId = 'penghuni_id';
    } elseif (in_array('no', $sampleKeys)) {
        $fieldId = 'no';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Penghuni Aktif - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2b3d3b;
            --primary-hover: #1d2a29;
            --accent: #9e5033;
            --accent-hover: #7e3f28;
            --bg-page: #f4f1ec;
            --bg-card: #ffffff;
            --border: #e5ded6;
            --text-main: #1d2a29;
            --text-muted: #7a7e7c;
            --success-bg: #e1ede7;
            --success-text: #2e604a;
            --danger: #dc2626;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-page);
            color: var(--text-main);
            padding: 20px;
            line-height: 1.5;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
        }

        /* Logout Button */
        .logout-bar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 16px;
        }

        .btn-logout {
            background: transparent;
            color: var(--text-muted);
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: 0.2s;
            border: 1px solid var(--border);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-logout:hover {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        /* Header */
        .header {
            text-align: center;
            margin-bottom: 24px;
        }

        .logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 16px;
            border-radius: 50%;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
            letter-spacing: -0.3px;
        }

        .header-subtitle {
            font-size: 13px;
            color: var(--text-muted);
        }

        /* Stats Cards */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--bg-card);
            padding: 14px 8px;
            border-radius: 12px;
            border: 1px solid var(--border);
            text-align: center;
            transition: all 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(43, 61, 59, 0.08);
        }

        .stat-label {
            font-size: 11px;
            color: var(--text-muted);
            font-weight: 500;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
        }

        /* Area Header */
        .area-header {
            margin: 24px 0 12px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--border);
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        .area-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .area-badge {
            background: var(--success-bg);
            color: var(--success-text);
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .area-desc {
            font-size: 11px;
            color: var(--text-muted);
        }

        /* Cards Grid */
        .cards-grid {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .penghuni-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 16px;
            border: 1px solid var(--border);
            transition: all 0.2s ease;
        }

        .penghuni-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(43, 61, 59, 0.08);
            border-color: var(--accent);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .nomor-kamar {
            font-size: 26px;
            font-weight: 700;
            color: var(--primary);
            letter-spacing: -0.5px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            background: var(--success-bg);
            color: var(--success-text);
        }

        .nama-penghuni {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 8px;
        }

        .nama-link {
            text-decoration: none;
            color: var(--text-main);
            display: inline-block;
            transition: color 0.2s;
        }

        .nama-link:hover {
            color: var(--accent);
        }

        .jenis-kelamin {
            font-size: 12px;
            color: var(--text-muted);
            display: inline-block;
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: 8px;
        }

        .empty-state {
            text-align: center;
            padding: 32px 24px;
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border);
            color: var(--text-muted);
            font-size: 13px;
        }

        .meta-footer {
            margin-top: 24px;
            text-align: center;
            font-size: 10px;
            color: var(--text-muted);
            padding: 16px 0;
        }

        @media (max-width: 480px) {
            body {
                padding: 16px;
            }
            .stats {
                gap: 8px;
            }
            .stat-number {
                font-size: 20px;
            }
            .stat-label {
                font-size: 10px;
            }
            .nomor-kamar {
                font-size: 22px;
            }
            .nama-penghuni {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="logout-bar">
            <a href="logout-public.php" class="btn-logout">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Logout
            </a>
        </div>

        <div class="header">
            <div class="logo">
                <img src="https://kostanggrekambarawa.my.id/p/img/logoo.jpeg" alt="Kost Anggrek">
            </div>
            <h1>Penghuni Aktif</h1>
            <div class="header-subtitle">Kost Anggrek Ambarawa</div>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-label">Total Aktif</div>
                <div class="stat-number"><?= $totalAktif ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Area 1</div>
                <div class="stat-number"><?= $totalArea1 ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Area 2</div>
                <div class="stat-number"><?= $totalArea2 ?></div>
            </div>
        </div>
        
        <!-- AREA 1 (Kamar 1-6) -->
        <div class="area-header">
            <div class="area-title">
                <span>Area 1</span>
                <span class="area-badge">Kamar 1-6</span>
            </div>
            <div class="area-desc"><?= $totalArea1 ?> penghuni</div>
        </div>
        
        <div class="cards-grid">
            <?php if (empty($dataArea1)): ?>
                <div class="empty-state">
                    <p>Belum ada penghuni aktif di Area 1.</p>
                </div>
            <?php else: ?>
                <?php foreach ($dataArea1 as $p): 
                    $idValue = $p[$fieldId] ?? '';
                ?>
                <div class="penghuni-card">
                    <div class="card-header">
                        <span class="nomor-kamar">Kamar <?= htmlspecialchars($p['no_kamar'] ?? '-') ?></span>
                        <span class="status-badge">Aktif</span>
                    </div>
                    <div class="nama-penghuni">
                        <a href="detail-penghuni-publik.php?id=<?= urlencode($idValue) ?>" class="nama-link">
                            <?= htmlspecialchars($p['nama_lengkap'] ?? '-') ?>
                        </a>
                    </div>
                    <div class="jenis-kelamin"><?= formatJenisKelamin($p['jenis_kelamin'] ?? '-') ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- AREA 2 (Kamar 7-9) -->
        <div class="area-header">
            <div class="area-title">
                <span>Area 2</span>
                <span class="area-badge">Kamar 7-9</span>
            </div>
            <div class="area-desc"><?= $totalArea2 ?> penghuni</div>
        </div>
        
        <div class="cards-grid">
            <?php if (empty($dataArea2)): ?>
                <div class="empty-state">
                    <p>Belum ada penghuni aktif di Area 2.</p>
                </div>
            <?php else: ?>
                <?php foreach ($dataArea2 as $p): 
                    $idValue = $p[$fieldId] ?? '';
                ?>
                <div class="penghuni-card">
                    <div class="card-header">
                        <span class="nomor-kamar">Kamar <?= htmlspecialchars($p['no_kamar'] ?? '-') ?></span>
                        <span class="status-badge">Aktif</span>
                    </div>
                    <div class="nama-penghuni">
                        <a href="detail-penghuni-publik.php?id=<?= urlencode($idValue) ?>" class="nama-link">
                            <?= htmlspecialchars($p['nama_lengkap'] ?? '-') ?>
                        </a>
                    </div>
                    <div class="jenis-kelamin"><?= formatJenisKelamin($p['jenis_kelamin'] ?? '-') ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="meta-footer">
            Daftar penghuni aktif - Klik nama untuk melihat detail
        </div>
        
    </div>
</body>
</html>