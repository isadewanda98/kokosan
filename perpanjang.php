<?php
session_start();
require_once 'includes/config.php';

// Cek login
if (!isset($_SESSION['penghuni_id'])) {
    header('Location: login/index.php');
    exit;
}

$id_kost = $_SESSION['penghuni_id'];
$message = '';
$error = '';
$is_reupload = false;
$payment_id = 0;

// Fungsi format tanggal Indonesia
function formatTanggalIndonesia($tanggal) {
    if (empty($tanggal)) return '-';
    
    $hari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    
    $bulan = [
        'January' => 'Januari',
        'February' => 'Februari',
        'March' => 'Maret',
        'April' => 'April',
        'May' => 'Mei',
        'June' => 'Juni',
        'July' => 'Juli',
        'August' => 'Agustus',
        'September' => 'September',
        'October' => 'Oktober',
        'November' => 'November',
        'December' => 'Desember'
    ];
    
    $timestamp = strtotime($tanggal);
    $nama_hari = $hari[date('l', $timestamp)];
    $tanggal_num = date('d', $timestamp);
    $nama_bulan = $bulan[date('F', $timestamp)];
    $tahun = date('Y', $timestamp);
    
    return $nama_hari . ', ' . $tanggal_num . ' ' . $nama_bulan . ' ' . $tahun;
}

// Fungsi menghitung sisa hari
function hitungSisaHari($tanggal_berakhir) {
    if (empty($tanggal_berakhir)) return null;
    
    $now = new DateTime();
    $end = new DateTime($tanggal_berakhir);
    $diff = $now->diff($end);
    
    // Jika sudah lewat
    if ($diff->invert == 1) {
        return -$diff->days;
    }
    
    return $diff->days;
}

// Ambil data penghuni
$stmt = $pdo->prepare("SELECT * FROM penghuni WHERE id_kost = ?");
$stmt->execute([$id_kost]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login/');
    exit;
}

// Hitung sisa hari
$sisa_hari = hitungSisaHari($user['tgl_berakhir']);

// CEK APAKAH MODE REUPLOAD
if (isset($_GET['action']) && $_GET['action'] == 'reupload' && isset($_GET['id'])) {
    $payment_id = (int)$_GET['id'];
    
    // Cek apakah pembayaran milik user ini dan statusnya pending/diverifikasi
    $stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id = ? AND id_kost = ? AND status IN ('pending', 'diverifikasi')");
    $stmt->execute([$payment_id, $id_kost]);
    $payment = $stmt->fetch();
    
    if ($payment) {
        $is_reupload = true;
        // Hapus file bukti lama jika ada
        if (!empty($payment['bukti_image'])) {
            $file_path = 'uploads/bukti/' . $payment['bukti_image'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        // Reset bukti_image dan status ke pending
        $stmt = $pdo->prepare("UPDATE pembayaran SET bukti_image = NULL, status = 'pending' WHERE id = ?");
        $stmt->execute([$payment_id]);
        
        // Redirect ke halaman yang sama tanpa parameter
        header('Location: perpanjang.php?reupload=1');
        exit;
    } else {
        $_SESSION['message'] = "Data tidak ditemukan atau sudah diproses.";
        $_SESSION['message_type'] = 'error';
        header('Location: penghuni/index.php');
        exit;
    }
}

// Jika redirect dari reupload
if (isset($_GET['reupload']) && $_GET['reupload'] == 1) {
    $is_reupload = true;
    // Ambil ID pembayaran terakhir yang pending
    $stmt = $pdo->prepare("SELECT id FROM pembayaran WHERE id_kost = ? AND status = 'pending' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$id_kost]);
    $result = $stmt->fetch();
    if ($result) {
        $payment_id = $result['id'];
    }
}

// Cek apakah sudah ada pengajuan pending (kecuali sedang reupload)
if (!$is_reupload) {
    $stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id_kost = ? AND status IN ('pending', 'diverifikasi')");
    $stmt->execute([$id_kost]);
    if ($stmt->rowCount() > 0) {
        header('Location: penghuni/index.php');
        exit;
    }
}

// Fungsi untuk konversi gambar ke WebP
function convertToWebP($source, $destination, $quality = 80) {
    $info = getimagesize($source);
    
    if (!$info) {
        return false;
    }
    
    $mime = $info['mime'];
    
    // Load image berdasarkan tipe
    switch ($mime) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            // Preserve transparency
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
            break;
        default:
            return false;
    }
    
    if (!$image) {
        return false;
    }
    
    // Convert to WebP
    $result = imagewebp($image, $destination, $quality);
    imagedestroy($image);
    
    return $result;
}

// PROSES UPLOAD
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['bukti'])) {
    $file = $_FILES['bukti'];
    $target_dir = 'uploads/bukti/';
    
    // Buat folder jika belum ada
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $imageFileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    
    if (!in_array($imageFileType, $allowed)) {
        $error = "Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau PDF.";
    } elseif ($file['size'] > 5000000) {
        $error = "File terlalu besar. Maksimal 5MB.";
    } else {
        // Generate nama file (dengan ekstensi .webp untuk gambar)
        $base_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', pathinfo($file['name'], PATHINFO_FILENAME));
        $filename = $base_name . '.webp';
        $target_file = $target_dir . $filename;
        
        // Handle upload berdasarkan tipe file
        if ($imageFileType == 'pdf') {
            // PDF: upload langsung
            $temp_filename = $base_name . '.pdf';
            $temp_target = $target_dir . $temp_filename;
            if (move_uploaded_file($file['tmp_name'], $temp_target)) {
                $filename = $temp_filename;
            } else {
                $error = "Gagal mengupload file PDF. Silakan coba lagi.";
            }
        } else {
            // Gambar: konversi ke WebP
            $temp_file = $file['tmp_name'];
            
            // Coba konversi ke WebP
            if (convertToWebP($temp_file, $target_file, 80)) {
                // Sukses konversi
            } else {
                // Jika gagal konversi, upload original
                $filename = $base_name . '.' . $imageFileType;
                $target_file = $target_dir . $filename;
                if (!move_uploaded_file($file['tmp_name'], $target_file)) {
                    $error = "Gagal mengupload file. Silakan coba lagi.";
                }
            }
        }
        
        // Jika tidak ada error, simpan ke database
        if (empty($error)) {
            if ($is_reupload && $payment_id > 0) {
                // UPDATE untuk reupload
                $stmt = $pdo->prepare("UPDATE pembayaran SET bukti_image = ?, status = 'pending', diupload_pada = NOW() WHERE id = ?");
                $stmt->execute([$filename, $payment_id]);
                $message = "Bukti pembayaran berhasil diupload ulang. Status: Menunggu Verifikasi Admin.";
            } else {
                // INSERT untuk baru
                $stmt = $pdo->prepare("INSERT INTO pembayaran (id_kost, bukti_image, status) VALUES (?, ?, 'pending')");
                $stmt->execute([$id_kost, $filename]);
                $message = "Bukti pembayaran berhasil diupload, kabari admin secepatnya yaa. Status: Menunggu Verifikasi Admin.";
            }
        }
    }
}

// Ambil pesan dari session
$session_message = $_SESSION['message'] ?? '';
$session_message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['message']);
unset($_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Perpanjang Sewa - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary: #233533;
            --accent: #b35f42;
            --bg: #f8f6f3;
            --surface: #ffffff;
            --border: #eae4dd;
            --text-main: #1a2423;
            --text-muted: #6e7473;
            --soft-bg: #fdfcfb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: var(--bg);
            color: var(--text-main);
            padding: 40px 20px;
            line-height: 1.6;
        }
        
        .container {
            max-width: 700px;
            margin: 0 auto;
        }

        .card { 
            background: var(--surface); 
            border: 1px solid var(--border); 
            border-radius: 24px; 
            box-shadow: 0 10px 30px rgba(35, 53, 51, 0.04); 
            padding: 40px 32px; 
            margin-bottom: 24px;
        }

        .header { 
            background: linear-gradient(135deg, var(--primary) 0%, #172422 100%); 
            border-radius: 24px; 
            padding: 40px 32px; 
            margin-bottom: 24px;
            position: relative; 
            overflow: hidden; 
            text-align: center; 
            color: white;
            box-shadow: 0 15px 40px rgba(35, 53, 51, 0.2);
        }
        .header::before {
            content: ''; position: absolute; top: -50%; left: -20%; width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%); border-radius: 50%;
        }
        .header::after { 
            content: ''; position: absolute; bottom: -50%; right: -10%; width: 300px; height: 300px; 
            background: radial-gradient(circle, rgba(255,255,255,0.04) 0%, transparent 70%); border-radius: 50%; 
        }
        .header h1 { 
            font-family: 'Playfair Display', serif; 
            font-size: 28px; 
            font-weight: 700; 
            margin-bottom: 6px; 
            position: relative; 
            z-index: 1; 
        }
        .header p { 
            font-size: 14.5px; 
            color: #c4cecd; 
            position: relative; 
            z-index: 1; 
            font-weight: 300; 
        }

        .card-title { 
            font-size: 16px; 
            font-weight: 700; 
            color: var(--primary); 
            margin-bottom: 24px; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding-bottom: 16px; 
            border-bottom: 2px solid var(--soft-bg); 
        }
        .card-title::before { 
            content: ''; 
            display: block; 
            width: 5px; 
            height: 16px; 
            background: var(--accent); 
            border-radius: 4px; 
        }

        .info-box {
            background: var(--soft-bg);
            border-radius: 16px;
            padding: 20px 24px;
            margin-bottom: 24px;
            border: 1px solid var(--border);
        }
        .info-box .label {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 500;
        }
        .info-box .value {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-main);
            margin-top: 4px;
        }

        .upload-area {
            border: 2px dashed var(--border);
            border-radius: 16px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--soft-bg);
        }
        .upload-area:hover {
            border-color: var(--accent);
            background: #fdf8f5;
        }
        .upload-area .icon {
            font-size: 48px;
            color: var(--text-muted);
            margin-bottom: 12px;
        }
        .upload-area .text {
            font-size: 14px;
            color: var(--text-muted);
        }
        .upload-area .text strong {
            color: var(--primary);
        }
        .upload-area .format {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 8px;
        }
        #file-name {
            display: none;
            margin-top: 16px;
            padding: 12px 16px;
            background: #e8f4e8;
            border-radius: 12px;
            color: #2e604a;
            font-size: 14px;
            font-weight: 500;
        }

        .reupload-badge {
            display: inline-block;
            background: #e67e22;
            color: white;
            padding: 2px 14px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
        }

        input[type="file"] {
            display: none;
        }

        .btn-group {
            display: flex;
            gap: 16px;
            margin-top: 24px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 32px;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 15px rgba(35, 53, 51, 0.15);
        }
        .btn-primary:hover {
            background: #172422;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(35, 53, 51, 0.25);
        }

        .btn-warning {
            background: #e67e22;
            color: white;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.15);
        }
        .btn-warning:hover {
            background: #d35400;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(230, 126, 34, 0.25);
        }

        .btn-secondary {
            background: var(--surface);
            color: var(--primary);
            border: 1px solid var(--border);
        }
        .btn-secondary:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(35, 53, 51, 0.08);
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .message {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .message-success {
            background: #e8f4e8;
            color: #2e604a;
            border: 1px solid #b8d9b8;
        }
        .message-error {
            background: #fdf3ef;
            color: #c0392b;
            border: 1px solid #f0cebf;
        }
        .message-info {
            background: #e8f0f8;
            color: #2980b9;
            border: 1px solid #b8d0e0;
        }
        .message-warning {
            background: #fef9e7;
            color: #b7950b;
            border: 1px solid #f9e79f;
        }
        .message-danger {
            background: #fdedec;
            color: #c0392b;
            border: 1px solid #f5b7b1;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--soft-bg);
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-row .label {
            color: var(--text-muted);
            font-size: 14px;
        }
        .info-row .value {
            font-weight: 600;
            font-size: 14px;
            color: var(--text-main);
        }

        .countdown-box {
            background: linear-gradient(135deg, #233533 0%, #172422 100%);
            border-radius: 16px;
            padding: 20px 24px;
            margin-top: 16px;
            text-align: center;
            color: white;
        }
        .countdown-box .text {
            font-size: 18px;
            font-weight: 500;
        }
        .countdown-box .text .number {
            font-size: 28px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            color: #f1c40f;
        }
        .countdown-box.warning {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
        }
        .countdown-box.warning .text .number {
            color: #fff;
        }
        .countdown-box.danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            animation: pulse 1.5s ease-in-out infinite;
        }
        .countdown-box.danger .text .number {
            color: #fff;
        }
        .countdown-box.success {
            background: linear-gradient(135deg, #233533 0%, #172422 100%);
        }
        .countdown-box.success .text .number {
            color: #2ecc71;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }

        @media (max-width: 768px) {
            body { padding: 20px 16px; }
            .card { padding: 28px 20px; }
            .header { padding: 32px 20px; }
            .header h1 { font-size: 24px; }
            .btn-group { flex-direction: column; }
            .btn { width: 100%; justify-content: center; }
            .upload-area { padding: 30px 16px; }
            .info-row { flex-direction: column; gap: 4px; }
            .countdown-box .text { font-size: 16px; }
            .countdown-box .text .number { font-size: 24px; }
        }
    </style>
</head>
<body>

    <div class="container">

        <div class="header">
            <h1>
                <?= $is_reupload ? 'Upload Ulang Bukti' : 'Perpanjang Sewa' ?>
                <?php if ($is_reupload): ?>
                    <span class="reupload-badge">Reupload</span>
                <?php endif; ?>
            </h1>
            <p><?= $is_reupload ? 'Upload ulang bukti pembayaran untuk mengganti yang sebelumnya' : 'Upload bukti pembayaran untuk memperpanjang masa sewa Anda' ?></p>
        </div>

        <?php if ($session_message): ?>
            <div class="message message-<?= $session_message_type ?>">
                <i class="fas fa-<?= $session_message_type == 'error' ? 'exclamation-circle' : 'info-circle' ?>"></i>
                <?= htmlspecialchars($session_message) ?>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="card">
                <div class="message message-success">
                    <i class="fas fa-check-circle"></i>
                    <?= $message ?>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <a href="penghuni/index.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                    </a>
                </div>
            </div>
        <?php elseif ($error): ?>
            <div class="card">
                <div class="message message-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <a href="perpanjang.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Coba Lagi
                    </a>
                    <a href="penghuni/index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        <?php else: ?>

        <div class="card">
            <div class="card-title">Informasi Sewa Saat Ini</div>
            <div class="info-row">
                <span class="label">Nama Penghuni</span>
                <span class="value"><?= htmlspecialchars($user['nama_lengkap']) ?></span>
            </div>
            <div class="info-row">
                <span class="label">Nomor Kamar</span>
                <span class="value"><?= htmlspecialchars($user['no_kamar'] ?? '-') ?></span>
            </div>
            <div class="info-row">
                <span class="label">Sewa Aktif Sampai</span>
                <span class="value">
                    <?= $user['tgl_berakhir'] ? formatTanggalIndonesia($user['tgl_berakhir']) : '-' ?>
                </span>
            </div>
            
            <!-- COUNTDOWN SISA HARI -->
            <?php if ($sisa_hari !== null): ?>
            <div class="countdown-box 
                <?php 
                    if ($sisa_hari < 0) echo 'danger';
                    elseif ($sisa_hari <= 3) echo 'danger';
                    elseif ($sisa_hari <= 7) echo 'warning';
                    else echo 'success';
                ?>
            ">
                <div class="text">
                    Sisa masa sewa 
                    <span class="number">
                        <?php 
                            if ($sisa_hari < 0) {
                                echo 'TELAT ' . abs($sisa_hari) . ' HARI';
                            } elseif ($sisa_hari == 0) {
                                echo 'BERAKHIR HARI INI';
                            } else {
                                echo $sisa_hari . ' hari';
                            }
                        ?>
                    </span>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($is_reupload): ?>
            <div class="info-row" style="background: #fef3e8; padding: 8px 12px; border-radius: 8px; margin-top: 8px;">
                <span class="label" style="color: #e67e22;">
                    <i class="fas fa-info-circle"></i> Mode Upload Ulang
                </span>
                <span class="value" style="font-size:12px; color:#e67e22;">Bukti lama akan diganti</span>
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title">
                <?= $is_reupload ? 'Upload Ulang Bukti Pembayaran' : 'Upload Bukti Pembayaran' ?>
            </div>
            
            <div class="info-box">
                <div class="label">Instruksi</div>
                <div style="font-size: 14px; color: var(--text-main); margin-top: 4px; line-height: 1.8;">
                    1. Lakukan pembayaran ke rekening yang tersedia<br>
                    2. Upload bukti transfer dalam format <strong>JPG, JPEG, PNG, atau PDF</strong><br>
                    3. Maksimal ukuran file <strong>5MB</strong><br>
                    4. Tunggu verifikasi dari admin
                    <?php if ($is_reupload): ?>
                    <br>5. <strong style="color:#e67e22;">Upload ulang akan mengganti bukti sebelumnya</strong>
                    <?php endif; ?>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="upload-area" id="uploadArea">
                    <div class="icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div class="text">
                        <strong>Klik untuk pilih file</strong> atau tarik file ke sini
                    </div>
                    <div class="format">Format: JPG, JPEG, PNG, PDF (Max 5MB) - Gambar akan dikonversi ke WebP</div>
                    <div id="file-name">
                        <i class="fas fa-file"></i> 
                        <span id="selected-file-name"></span>
                    </div>
                </div>
                <input type="file" name="bukti" id="fileInput" accept=".jpg,.jpeg,.png,.pdf" required>
                
                <div class="btn-group">
                    <button type="submit" class="btn <?= $is_reupload ? 'btn-warning' : 'btn-primary' ?>">
                        <i class="fas fa-upload"></i> <?= $is_reupload ? 'Upload Ulang' : 'Upload Bukti' ?>
                    </button>
                    <a href="penghuni/index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Batal
                    </a>
                </div>
            </form>
        </div>

        <?php endif; ?>

    </div>

    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const fileName = document.getElementById('selected-file-name');
        const fileNameContainer = document.getElementById('file-name');

        if (uploadArea) {
            uploadArea.addEventListener('click', function() {
                fileInput.click();
            });

            uploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.style.borderColor = '#b35f42';
                this.style.background = '#fdf8f5';
            });

            uploadArea.addEventListener('dragleave', function(e) {
                e.preventDefault();
                this.style.borderColor = '#eae4dd';
                this.style.background = '#fdfcfb';
            });

            uploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                this.style.borderColor = '#eae4dd';
                this.style.background = '#fdfcfb';
                
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    updateFileName(fileInput.files[0]);
                }
            });
        }

        if (fileInput) {
            fileInput.addEventListener('change', function() {
                if (this.files.length) {
                    updateFileName(this.files[0]);
                }
            });
        }

        function updateFileName(file) {
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
            const maxSize = 5 * 1024 * 1024;
            
            if (!allowedTypes.includes(file.type)) {
                alert('Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau PDF.');
                fileInput.value = '';
                fileNameContainer.style.display = 'none';
                return;
            }
            
            if (file.size > maxSize) {
                alert('File terlalu besar. Maksimal 5MB.');
                fileInput.value = '';
                fileNameContainer.style.display = 'none';
                return;
            }
            
            const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
            const isImage = file.type !== 'application/pdf';
            const formatInfo = isImage ? ' (akan dikonversi ke WebP)' : '';
            
            fileName.textContent = file.name + ' (' + fileSizeMB + ' MB)' + formatInfo;
            fileNameContainer.style.display = 'block';
            uploadArea.style.borderColor = '#27ae60';
            uploadArea.style.background = '#e8f4e8';
        }
    </script>

</body>
</html>