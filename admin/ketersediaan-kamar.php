<?php
// File: ketersediaan.php
// Halaman publik untuk melihat status ketersediaan kamar kost

// Sesuaikan path ini jika file diletakkan di dalam folder tertentu
// Asumsi file ini berada di root (sejajar dengan folder includes)
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/apps-script.php';

$db = new KosDatabase();
$semuaPenghuni = $db->getAllPenghuni();

// ============================================
// LOGIKA KETERSEDIAAN KAMAR
// ============================================
$kamarTerisi = [];

// Kumpulkan semua nomor kamar yang statusnya AKTIF
foreach ($semuaPenghuni as $p) {
    if (strtolower($p['status'] ?? '') === 'aktif') {
        $kamarTerisi[] = intval($p['no_kamar']);
    }
}

// Daftar kamar berdasarkan area
$area1 = [1, 2, 3, 4, 5, 6];
$area2 = [7, 8, 9];

$totalKosongArea1 = 0;
$totalKosongArea2 = 0;

foreach ($area1 as $k) { if (!in_array($k, $kamarTerisi)) $totalKosongArea1++; }
foreach ($area2 as $k) { if (!in_array($k, $kamarTerisi)) $totalKosongArea2++; }

$totalKosong = $totalKosongArea1 + $totalKosongArea2;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Ketersediaan Kamar - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #f5f3f0;
            color: #2b3d3b;
            padding: 20px;
            line-height: 1.6;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px 20px;
            background: white;
            border-radius: 16px;
            border: 1px solid #e0d8d0;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
        }

        .header h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .header p {
            color: #8a7e72;
            font-size: 14px;
        }

        .badge-tersedia {
            display: inline-block;
            background: #e1ede7;
            color: #2e604a;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
            margin-top: 15px;
        }

        /* Area Section */
        .area-section {
            margin-bottom: 40px;
        }

        .area-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0d8d0;
        }

        .area-header h2 {
            font-size: 18px;
            font-weight: 600;
        }

        .area-header span {
            font-size: 13px;
            color: #8a7e72;
            font-weight: 500;
        }

        /* Room Grid */
        .room-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 16px;
        }

        .room-card {
            background: white;
            border-radius: 12px;
            padding: 20px 15px;
            text-align: center;
            border: 1px solid #e0d8d0;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .room-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .room-number {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Status Colors */
        .room-card.kosong {
            border-bottom: 4px solid #2e604a;
        }
        .room-card.kosong .room-number { color: #2b3d3b; }
        .room-card.kosong .status-badge {
            background: #e1ede7;
            color: #2e604a;
        }

        .room-card.terisi {
            border-bottom: 4px solid #c0392b;
            opacity: 0.8;
        }
        .room-card.terisi .room-number { color: #8a7e72; }
        .room-card.terisi .status-badge {
            background: #fee2e2;
            color: #c0392b;
        }

        /* Legend */
        .legend {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 40px;
            font-size: 13px;
            color: #8a7e72;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        .dot.kosong { background: #2e604a; }
        .dot.terisi { background: #c0392b; }

        @media (max-width: 480px) {
            .room-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="header">
            <h1>Cek Ketersediaan Kamar</h1>
            <p>Update otomatis secara real-time</p>
            <div class="badge-tersedia">
                <i class="fas fa-door-open"></i> <?= $totalKosong ?> Kamar Kosong Tersedia
            </div>
        </div>

        <div class="area-section">
            <div class="area-header">
                <h2>Area 1</h2>
                <span>Tersisa <?= $totalKosongArea1 ?> Kosong</span>
            </div>
            <div class="room-grid">
                <?php foreach ($area1 as $kamar): ?>
                    <?php 
                        $isTerisi = in_array($kamar, $kamarTerisi);
                        $statusClass = $isTerisi ? 'terisi' : 'kosong';
                        $statusText = $isTerisi ? 'Terisi' : 'Kosong';
                        $icon = $isTerisi ? 'fa-user-lock' : 'fa-check-circle';
                    ?>
                    <div class="room-card <?= $statusClass ?>">
                        <div class="room-number"><?= sprintf("%02d", $kamar) ?></div>
                        <div class="status-badge">
                            <i class="fas <?= $icon ?>"></i> <?= $statusText ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="area-section">
            <div class="area-header">
                <h2>Area 2</h2>
                <span>Tersisa <?= $totalKosongArea2 ?> Kosong</span>
            </div>
            <div class="room-grid">
                <?php foreach ($area2 as $kamar): ?>
                    <?php 
                        $isTerisi = in_array($kamar, $kamarTerisi);
                        $statusClass = $isTerisi ? 'terisi' : 'kosong';
                        $statusText = $isTerisi ? 'Terisi' : 'Kosong';
                        $icon = $isTerisi ? 'fa-user-lock' : 'fa-check-circle';
                    ?>
                    <div class="room-card <?= $statusClass ?>">
                        <div class="room-number"><?= sprintf("%02d", $kamar) ?></div>
                        <div class="status-badge">
                            <i class="fas <?= $icon ?>"></i> <?= $statusText ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="legend">
            <div class="legend-item">
                <div class="dot kosong"></div> Siap Ditempati
            </div>
            <div class="legend-item">
                <div class="dot terisi"></div> Sudah Ada Penghuni
            </div>
        </div>

    </div>
</body>
</html>