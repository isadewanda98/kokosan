<?php
// File: penghuni/profil.php
require_once '../includes/config.php';

// Cek login
if (!isset($_SESSION['penghuni']['login']) || $_SESSION['penghuni']['login'] !== true) {
    header('Location: ../login/');
    exit;
}

$user = $_SESSION['penghuni']['data'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Kost Anggrek</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        .back {
            text-decoration: none;
            color: #666;
            font-size: 20px;
            margin-right: 16px;
        }
        h1 {
            font-size: 20px;
            font-weight: 500;
            color: #333;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.02);
        }
        .field {
            margin-bottom: 20px;
        }
        .label {
            font-size: 12px;
            color: #999;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .value {
            font-size: 16px;
            color: #333;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="dashboard.php" class="back">←</a>
            <h1>Profil Saya</h1>
        </div>
        
        <div class="card">
            <div class="field">
                <div class="label">Nama Lengkap</div>
                <div class="value"><?= htmlspecialchars($user['Nama Lengkap']) ?></div>
            </div>
            
            <div class="field">
                <div class="label">Nomor Telepon</div>
                <div class="value"><?= $user['Nomor Telepon'] ?></div>
            </div>
            
            <div class="field">
                <div class="label">Alamat KTP</div>
                <div class="value"><?= htmlspecialchars($user['Alamat Sesuai KTP']) ?></div>
            </div>
            
            <div class="field">
                <div class="label">Jenis Kelamin</div>
                <div class="value"><?= $user['Jenis Kelamin'] ?></div>
            </div>
            
            <div class="field">
                <div class="label">Nomor Kamar</div>
                <div class="value"><?= $user['Kamar'] ?></div>
            </div>
            
            <div class="field">
                <div class="label">Periode Sewa</div>
                <div class="value">
                    <?= date('d/m/Y', strtotime($user['Mulai'])) ?> - <?= date('d/m/Y', strtotime($user['Berakhir'])) ?>
                </div>
            </div>
            
            <div class="field">
                <div class="label">Status</div>
                <div class="value"><?= $user['Status'] ?? 'Aktif' ?></div>
            </div>
        </div>
    </div>
</body>
</html>