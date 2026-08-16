<?php
// File: admin/setting.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/apps-script.php';

// Cek login admin
if (!isset($_SESSION['admin']['login']) || $_SESSION['admin']['login'] !== true) {
    header('Location: login-admin.php');
    exit;
}

$db = new KosDatabase();

// Ambil setting saat ini (Default: True jika belum ada di database/session)
// Note: Untuk saat ini kita simpan preferensi tampilan di Session Admin agar cepat
$tampilkan_nonaktif = $_SESSION['admin_setting']['tampilkan_nonaktif'] ?? true;

// Proses simpan setting
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tampilkan_nonaktif = isset($_POST['tampilkan_nonaktif']) ? true : false;
    
    // Simpan ke Session untuk kontrol tampilan di data-penghuni.php
    $_SESSION['admin_setting']['tampilkan_nonaktif'] = $tampilkan_nonaktif;
    
    // Panggil fungsi simpan (untuk pengembangan masa depan ke tabel settings)
    $result = $db->saveAdminSetting($tampilkan_nonaktif);
    
    if ($result['success']) {
        $success = "Pengaturan tampilan berhasil diperbarui";
    } else {
        $error = "Gagal menyimpan: " . ($result['message'] ?? 'Internal Server Error');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Admin Kost Anggrek</title>
    <style>
        :root {
            /* Palet Eksklusif Kost Anggrek */
            --primary: #2b3d3b;    /* Hijau Gelap */
            --accent: #9e5033;     /* Terracotta */
            --bg: #f4f1ec;         /* Beige / Krem */
            --surface: #ffffff;
            --border: #e5ded6;
            --text: #1d2a29;
            --muted: #7a7e7c;
            --success-bg: #edf3f0;
            --success-text: #2b3d3b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background: var(--bg);
            color: var(--text);
            padding: 30px 20px;
        }

        .container {
            max-width: 650px;
            margin: 0 auto;
        }

        /* HEADER */
        .header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            background: var(--surface);
            padding: 20px;
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 15px rgba(43, 61, 59, 0.03);
        }

        .back {
            text-decoration: none;
            color: var(--accent);
            font-size: 24px;
            margin-right: 20px;
            display: flex;
            align-items: center;
            transition: transform 0.2s;
        }

        .back:hover {
            transform: translateX(-5px);
        }

        h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--primary);
        }

        /* CARD SETTING */
        .card {
            background: var(--surface);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(43, 61, 59, 0.05);
            border: 1px solid var(--border);
        }

        .card-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--bg);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .setting-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 0;
            gap: 20px;
        }

        .setting-label {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary);
        }

        .setting-desc {
            font-size: 13px;
            color: var(--muted);
            margin-top: 5px;
            line-height: 1.5;
        }

        /* TOGGLE SWITCH CUSTOM */
        .switch {
            position: relative;
            display: inline-block;
            width: 55px;
            height: 28px;
            flex-shrink: 0;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #d1d5db;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        input:checked + .slider {
            background-color: var(--primary);
        }

        input:checked + .slider:before {
            transform: translateX(27px);
        }

        /* BUTTON */
        .btn-simpan {
            width: 100%;
            padding: 15px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 30px;
            transition: all 0.2s;
            box-shadow: 0 4px 10px rgba(43, 61, 59, 0.2);
        }

        .btn-simpan:hover {
            background: #1d2a29;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(43, 61, 59, 0.3);
        }

        /* NOTIFIKASI */
        .success {
            background: var(--success-bg);
            border: 1px solid #c8dcd2;
            color: var(--success-text);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 600;
            text-align: center;
        }

        .error {
            background: #fdf3ef;
            border: 1px solid #f0cebf;
            color: #9e5033;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 600;
            text-align: center;
        }

        /* INFO BOX */
        .info {
            background: rgba(43, 61, 59, 0.05);
            border: 1px dashed var(--primary);
            color: var(--primary);
            padding: 18px;
            border-radius: 12px;
            font-size: 13px;
            margin-top: 25px;
            line-height: 1.6;
        }

        .info strong {
            color: var(--accent);
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <a href="index.php" class="back">←</a>
            <h1>Pengaturan Sistem</h1>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="success">✅ <?= $success ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="error">❌ <?= $error ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-title">⚙️ Konfigurasi Tampilan</div>
            
            <form method="POST">
                <div class="setting-item">
                    <div>
                        <div class="setting-label">Tampilkan Penghuni Tidak Aktif</div>
                        <div class="setting-desc">Jika diaktifkan, data penghuni yang sudah keluar (Nonaktif) akan tetap muncul di tabel utama.</div>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="tampilkan_nonaktif" <?= $tampilkan_nonaktif ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                
                <button type="submit" class="btn-simpan">Simpan Perubahan</button>
            </form>
        </div>
        
        <div class="info">
            <strong>💡 Informasi Penting:</strong> <br>
            Pengaturan ini disimpan ke dalam <strong>Database MySQL</strong> dan sesi admin. Perubahan akan langsung berdampak pada halaman <em>Data Penghuni</em> untuk seluruh tim admin.
        </div>
    </div>

</body>
</html>