<?php
// File: penghuni/index.php
session_start();
require_once '../includes/config.php';

// 1. CEK LOGIN SATU PINTU
if (!isset($_SESSION['penghuni_id'])) {
    header('Location: ../login.php');
    exit;
}

// 2. AMBIL DATA PENGHUNI TERBARU DARI DATABASE
try {
    $stmt = $pdo->prepare("SELECT * FROM penghuni WHERE id_kost = ?");
    $stmt->execute([$_SESSION['penghuni_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();
        header('Location: ../login/');
        exit;
    }
} catch (PDOException $e) {
    die("Terjadi kesalahan sistem: " . $e->getMessage());
}

// Ambil nama file KTP dari database
$namaFileKtp = $user['foto_ktp'] ?? '';
$ktpFile = '';

if (!empty($namaFileKtp) && $namaFileKtp !== '-') {
    if (strpos($namaFileKtp, 'http') === 0) {
        $ktpFile = $namaFileKtp; 
    } else {
        $ktpFile = '/uploads/ktp/' . basename($namaFileKtp); 
    }
}

// Nomor kamar
$nomorKamar = $user['no_kamar'] ?? '-';

// Tentukan tipe file KTP
$ktpExt = '';
$isImageKtp = false;
$isPdfKtp = false;

if (!empty($ktpFile)) {
    $ktpExt = strtolower(pathinfo($ktpFile, PATHINFO_EXTENSION));
    $isImageKtp = in_array($ktpExt, ['jpg', 'jpeg', 'png', 'webp']);
    $isPdfKtp = ($ktpExt === 'pdf');
}

// Ambil status perpanjangan terakhir
$stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id_kost = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$_SESSION['penghuni_id']]);
$last_payment = $stmt->fetch();

// Proses Batalkan Pengajuan (Hanya untuk status pending)
if (isset($_GET['action']) && $_GET['action'] == 'batal' && isset($_GET['id'])) {
    $payment_id = $_GET['id'];
    
    // Cek apakah pembayaran milik user ini dan status pending
    $stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id = ? AND id_kost = ? AND status = 'pending'");
    $stmt->execute([$payment_id, $_SESSION['penghuni_id']]);
    $payment = $stmt->fetch();
    
    if ($payment) {
        // Hapus file bukti jika ada
        if (!empty($payment['bukti_image']) && file_exists('../uploads/bukti/' . $payment['bukti_image'])) {
            unlink('../uploads/bukti/' . $payment['bukti_image']);
        }
        
        // Hapus record pembayaran
        $stmt = $pdo->prepare("DELETE FROM pembayaran WHERE id = ?");
        $stmt->execute([$payment_id]);
        
        $_SESSION['message'] = "Pengajuan perpanjangan berhasil dibatalkan.";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Pengajuan tidak ditemukan atau sudah diproses.";
        $_SESSION['message_type'] = 'error';
    }
    
    header('Location: index.php');
    exit;
}

// Helper format tanggal Indonesia
function formatTanggalIndonesia($dateString) {
    if (empty($dateString) || $dateString === '0000-00-00') return '-';
    
    $timestamp = strtotime($dateString);
    if (!$timestamp) return '-';
    
    $hari = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    $bulan = array('Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    
    $namaHari = $hari[date('w', $timestamp)];
    $tanggal = date('j', $timestamp);
    $namaBulan = $bulan[date('n', $timestamp) - 1];
    $tahun = date('Y', $timestamp);
    
    return $namaHari . ', ' . $tanggal . ' ' . $namaBulan . ' ' . $tahun;
}

// Helper untuk mendapatkan info countdown masa sewa
function getMasaSewaInfo($tglBerakhir) {
    if (empty($tglBerakhir) || $tglBerakhir === '0000-00-00') {
        return ['text' => '', 'class' => ''];
    }
    
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    $endDate = new DateTime($tglBerakhir);
    $endDate->setTime(0, 0, 0);
    
    $formattedDate = formatTanggalIndonesia($tglBerakhir);
    
    if ($endDate < $today) {
        $daysOver = $today->diff($endDate)->days;
        return [
            'text' => $formattedDate . ' <span style="color: #c0392b;">(Berakhir ' . $daysOver . ' hari lalu)</span>',
            'class' => 'overdue'
        ];
    }
    
    $interval = $today->diff($endDate);
    $daysLeft = $interval->days;
    
    if ($daysLeft == 0) {
        return [
            'text' => $formattedDate . ' <span style="color: #e67e22; font-weight: bold;">(BERAKHIR HARI INI)</span>',
            'class' => 'today'
        ];
    } elseif ($daysLeft <= 3) {
        return [
            'text' => $formattedDate . ' <span style="color: #e67e22;">(' . $daysLeft . ' hari lagi)</span>',
            'class' => 'soon'
        ];
    } else {
        return [
            'text' => $formattedDate . ' <span style="color: #2e604a;">(' . $daysLeft . ' hari lagi)</span>',
            'class' => 'safe'
        ];
    }
}

// Helper untuk mendapatkan jatuh tempo (1 hari setelah masa sewa berakhir)
function getJatuhTempoInfo($tglBerakhir) {
    if (empty($tglBerakhir) || $tglBerakhir === '0000-00-00') {
        return '-';
    }
    
    $date = new DateTime($tglBerakhir);
    $date->modify('+1 day');
    $jatuhTempo = $date->format('Y-m-d');
    
    return formatTanggalIndonesia($jatuhTempo);
}

// Helper format isi
function formatValue($key, $value) {
    if ($value === null || $value === '') return '-';
    $tanggalFields = ['tgl_mulai', 'created_at'];
    if (in_array($key, $tanggalFields, true)) {
        $timestamp = strtotime($value);
        return $timestamp ? date('d/m/Y', $timestamp) : '-';
    }
    return nl2br(htmlspecialchars((string)$value));
}

// Ambil data masa sewa
$tglBerakhir = $user['tgl_berakhir'] ?? '';
$masaSewaInfo = getMasaSewaInfo($tglBerakhir);
$jatuhTempoInfo = getJatuhTempoInfo($tglBerakhir);

// KATEGORI DATA
$categories = [
    'Informasi Pribadi' => [
        'Nama Lengkap' => 'nama_lengkap',
        'Jenis Kelamin' => 'jenis_kelamin',
        'Nomor Telepon' => 'nomor_telepon'
    ],
    'Informasi Kamar & Sewa' => [
        'Tanggal Masuk' => 'tgl_mulai',
        'Durasi Sewa' => 'durasi',
        'Biaya Tambahan' => 'tambahan_sewa'
    ],
    'Alamat & Identitas' => [
        'Alamat (Sesuai KTP)' => 'alamat_ktp'
    ]
];

$cacheBuster = time();

// Pesan dari session
$message = $_SESSION['message'] ?? '';
$message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['message']);
unset($_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Dashboard - Kost Anggrek</title>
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
            --overlay: rgba(0,0,0,0.9);
            --wa: #25D366;
            --info-bg: #e8f4f2;
            --warning-bg: #fef3e8;
            --danger-bg: #fdf3ef;
        }

        * {
            -webkit-touch-callout: none;
            -webkit-user-select: none;
            -khtml-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        input, textarea, [contenteditable="true"] {
            -webkit-user-select: text;
            -moz-user-select: text;
            -ms-user-select: text;
            user-select: text;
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
            max-width: 900px;
            margin: 0 auto;
        }

        .card { 
            background: var(--surface); 
            border: 1px solid var(--border); 
            border-radius: 24px; 
            box-shadow: 0 10px 30px rgba(35, 53, 51, 0.04); 
            padding: 32px; 
            margin-bottom: 24px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(35, 53, 51, 0.06); 
        }

        .header { 
            background: linear-gradient(135deg, var(--primary) 0%, #172422 100%); 
            border-radius: 24px; 
            padding: 48px 32px; 
            margin-bottom: -40px;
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
        .welcome { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 700; margin-bottom: 6px; position: relative; z-index: 1; letter-spacing: -0.5px;}
        .subtext { font-size: 14.5px; color: #c4cecd; margin-bottom: 24px; position: relative; z-index: 1; font-weight: 300; }
        .status-badge { display: inline-block; padding: 6px 20px; border-radius: 999px; background: var(--accent); color: #ffffff; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; position: relative; z-index: 1; box-shadow: 0 4px 10px rgba(179, 95, 66, 0.3); }

        .room-summary {
            position: relative;
            z-index: 2;
            max-width: 320px;
            margin: 0 auto 24px auto;
            text-align: center;
            padding: 24px;
        }
        .room-label { font-size: 13px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600; margin-bottom: 8px; }
        .room-value { font-family: 'Playfair Display', serif; font-size: 48px; font-weight: 700; color: var(--primary); line-height: 1; }

        /* Profil Menu (Navigasi Baru) */
        .profile-menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 16px;
            margin-bottom: 40px;
        }
        
        .menu-item {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 20px 12px;
            text-align: center;
            text-decoration: none;
            color: var(--text-main);
            font-size: 13px;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(35, 53, 51, 0.03);
            cursor: pointer;
            width: 100%;
            font-family: inherit;
        }
        
        .menu-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(35, 53, 51, 0.08);
            border-color: var(--accent);
            color: var(--accent);
        }
        
        .menu-item i {
            font-size: 28px;
            color: var(--primary);
            transition: color 0.3s ease;
        }
        
        .menu-item svg {
            width: 28px;
            height: 28px;
            stroke: var(--primary);
            transition: stroke 0.3s ease;
        }
        
        .menu-item:hover i {
            color: var(--accent);
        }
        
        .menu-item:hover svg {
            stroke: var(--accent);
        }

        .info-cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }
        
        .info-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            transition: all 0.2s;
        }
        
        .info-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(35, 53, 51, 0.06);
        }
        
        .info-card-label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        
        .info-card-value {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-main);
            line-height: 1.4;
        }
        
        .info-card-value.safe { color: #2e604a; }
        .info-card-value.soon { color: #e67e22; }
        .info-card-value.today { color: #e67e22; font-weight: 700; }
        .info-card-value.overdue { color: #c0392b; }
        
        .card-title { font-size: 16px; font-weight: 700; color: var(--primary); margin-bottom: 24px; text-transform: uppercase; letter-spacing: 0.5px; display: flex; align-items: center; gap: 12px; padding-bottom: 16px; border-bottom: 2px solid var(--soft-bg); }
        .card-title::before { content: ''; display: block; width: 5px; height: 16px; background: var(--accent); border-radius: 4px; }

        .grid-2-col { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        
        .info-row { display: flex; flex-direction: column; gap: 4px; margin-bottom: 20px; }
        .info-row:last-child { margin-bottom: 0; }
        .info-label { font-size: 13px; color: var(--text-muted); font-weight: 500; }
        .info-value { font-size: 15px; color: var(--text-main); font-weight: 600; word-break: break-word; }

        .btn-wa-wali {
            background: var(--wa);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-left: 8px;
        }
        .btn-wa-wali:hover { background: #1ebc5a; }

        .ktp-banner { 
            display: flex; align-items: center; justify-content: space-between; background: var(--soft-bg); padding: 16px 24px; border-radius: 16px; border: 1px solid var(--border); margin-bottom: 20px; flex-wrap: wrap; gap: 16px; 
        }
        .ktp-text { font-size: 14px; font-weight: 600; color: var(--primary); }
        .ktp-subtext { display: block; font-size: 12px; color: var(--text-muted); font-weight: 400; margin-top: 4px; }
        
        .ktp-preview { 
            border: 1px solid var(--border); border-radius: 16px; overflow: hidden; background: #faf9f7; display: flex; flex-direction: column; justify-content: center; align-items: center; min-height: 200px; position: relative; cursor: pointer; transition: all 0.2s ease;
        }
        .ktp-preview:hover { transform: scale(1.02); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        
        .ktp-image { 
            display: block; width: 100%; max-height: 400px; object-fit: contain; pointer-events: none; -webkit-user-drag: none; filter: grayscale(100%); transition: filter 0.3s ease;
        }
        .ktp-preview:hover .ktp-image { filter: grayscale(0%); }
        
        .zoom-indicator {
            display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 16px; background: rgba(0,0,0,0.6); color: white; font-size: 13px; font-weight: 500; border-radius: 8px; margin-top: 8px; margin-bottom: 8px; pointer-events: none;
        }
        .zoom-indicator svg { width: 18px; height: 18px; stroke: white; }
        
        .zoom-modal {
            display: none; position: fixed; z-index: 99999; left: 0; top: 0; width: 100%; height: 100%; background-color: var(--overlay); cursor: pointer; animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        
        .zoom-modal-content { margin: auto; display: block; max-width: 90%; max-height: 90%; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); border-radius: 8px; box-shadow: 0 0 30px rgba(0,0,0,0.3); filter: grayscale(100%); }
        
        .close-zoom { position: absolute; top: 20px; right: 35px; color: #f1f1f1; font-size: 40px; font-weight: bold; cursor: pointer; transition: 0.3s; z-index: 100000; }
        .close-zoom:hover { color: var(--accent); }
        
        .zoom-caption { margin: auto; display: block; width: 80%; max-width: 700px; text-align: center; color: #ccc; padding: 10px 0; position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); background: rgba(0,0,0,0.6); border-radius: 8px; font-size: 13px; }
        
        .pdf-notice { text-align: center; padding: 30px; cursor: pointer; width: 100%; }
        .pdf-notice svg { pointer-events: none; }
        
        .bottom-actions {
            display: flex;
            justify-content: center;
            margin-top: 40px;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            border-radius: 14px;
            font-size: 14.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-reupload {
            background: #e67e22;
            color: white;
            border: 1px solid #e67e22;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.15);
        }
        .btn-reupload:hover {
            background: #d35400;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(230, 126, 34, 0.25);
        }

        .btn-cancel {
            background: #fdf3ef;
            color: #c0392b;
            border: 1px solid #f0cebf;
        }
        .btn-cancel:hover {
            background: #c0392b;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(192, 57, 43, 0.15);
        }

        .btn-logout {
            background: #fdf3ef;
            color: #d32f2f;
            border: 1px solid #f0cebf;
            width: 100%;
            max-width: 300px;
            justify-content: center;
        }
        .btn-logout:hover {
            background: #d32f2f;
            color: #ffffff;
            border-color: #d32f2f;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(211, 47, 47, 0.15);
        }

        .status-pending { color: #e67e22; font-weight: 700; }
        .status-verified { color: #2980b9; font-weight: 700; }
        .status-approved { color: #27ae60; font-weight: 700; }

        .message { padding: 16px 20px; border-radius: 12px; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; gap: 12px; }
        .message-success { background: #e8f4e8; color: #2e604a; border: 1px solid #b8d9b8; }
        .message-error { background: #fdf3ef; color: #c0392b; border: 1px solid #f0cebf; }

        .payment-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--soft-bg); }

        .modal { display: none; position: fixed; z-index: 100000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; border-radius: 24px; padding: 32px; max-width: 500px; width: 90%; position: relative; animation: modalFadeIn 0.3s ease; }
        @keyframes modalFadeIn { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
        .modal-close { position: absolute; top: 16px; right: 20px; font-size: 28px; cursor: pointer; color: var(--text-muted); }
        .modal-close:hover { color: var(--accent); }
        .modal h3 { font-size: 22px; color: var(--primary); margin-bottom: 16px; }
        .modal p { color: var(--text-muted); margin-bottom: 24px; }
        .modal .btn-group { display: flex; gap: 12px; flex-wrap: wrap; }
        .modal .btn-group .btn { flex: 1; min-width: 100px; text-align: center; justify-content: center; }

        .modal .form-group { margin-bottom: 20px; }
        .modal label { display: block; font-size: 13px; font-weight: 600; color: var(--primary); margin-bottom: 8px; }
        .modal input, .modal textarea { width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 12px; font-size: 14px; font-family: 'Poppins', sans-serif; }
        .modal input:focus, .modal textarea:focus { outline: none; border-color: var(--accent); }
        .modal-btn { width: 100%; padding: 14px; background: var(--primary); color: white; border: none; border-radius: 12px; font-size: 15px; font-weight: 600; cursor: pointer; margin-top: 10px; }
        .modal-btn:hover { background: #172422; }

        .loading-spinner { width: 50px; height: 50px; border: 4px solid #f3f3f3; border-top: 4px solid var(--accent); border-radius: 50%; animation: spin 1s linear infinite; background: white; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        @media (max-width: 768px) {
            body { padding: 20px 16px; }
            .header { padding: 40px 24px; margin-bottom: -30px;}
            .welcome { font-size: 26px; }
            .profile-menu { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .grid-2-col { grid-template-columns: 1fr; gap: 0; }
            .info-row { margin-bottom: 16px; border-bottom: 1px solid var(--soft-bg); padding-bottom: 12px; }
            .bottom-actions { flex-direction: column; }
            .btn-action { width: 100%; justify-content: center; max-width: 100%; }
            .zoom-modal-content { max-width: 95%; max-height: 95%; }
            .close-zoom { top: 15px; right: 25px; font-size: 35px; }
            .zoom-indicator { font-size: 11px; padding: 8px 12px; }
            .modal-content { padding: 24px 20px; }
            .info-cards { grid-template-columns: 1fr; gap: 16px; }
            .payment-actions { flex-direction: column; }
            .payment-actions .btn { width: 100%; justify-content: center; }
            .modal .btn-group { flex-direction: column; }
            .modal .btn-group .btn { width: 100%; }
        }
    </style>
</head>
<body>

    <script>
        document.addEventListener('contextmenu', function(e) {
            if (e.target.tagName === 'IMG') {
                e.preventDefault();
                return false;
            }
        });
        
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('dragstart', function(e) {
                e.preventDefault();
                return false;
            });
        });
        
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                const blockedKeys = ['c', 'C', 's', 'S', 'p', 'P', 'u', 'U', 'x', 'X', 'a', 'A'];
                if (blockedKeys.includes(e.key)) {
                    e.preventDefault();
                    return false;
                }
            }
            if (e.key === 'F12') {
                e.preventDefault();
                return false;
            }
            if (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'i' || e.key === 'J' || e.key === 'j')) {
                e.preventDefault();
                return false;
            }
        });
        
        document.addEventListener('copy', function(e) {
            e.preventDefault();
            return false;
        });
        
        document.addEventListener('cut', function(e) {
            e.preventDefault();
            return false;
        });
        
        document.addEventListener('selectstart', function(e) {
            if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA') {
                e.preventDefault();
                return false;
            }
        });
        
        function zoomImage(imageSrc) {
            const modal = document.createElement('div');
            modal.className = 'zoom-modal';
            modal.id = 'zoomModal';
            
            const closeBtn = document.createElement('span');
            closeBtn.className = 'close-zoom';
            closeBtn.innerHTML = '&times;';
            
            const img = document.createElement('img');
            img.src = imageSrc;
            img.className = 'zoom-modal-content';
            
            const caption = document.createElement('div');
            caption.className = 'zoom-caption';
            caption.innerHTML = 'Klik dimana saja untuk menutup | Dokumen KTP - Kost Anggrek';
            
            modal.appendChild(closeBtn);
            modal.appendChild(img);
            modal.appendChild(caption);
            document.body.appendChild(modal);
            
            modal.style.display = 'block';
            
            const closeModal = function() {
                modal.remove();
            };
            
            modal.addEventListener('click', closeModal);
            closeBtn.addEventListener('click', closeModal);
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const previewBox = document.querySelector('.ktp-preview');
            const ktpImage = document.querySelector('.ktp-image');
            
            if (previewBox && ktpImage) {
                previewBox.addEventListener('click', function() {
                    zoomImage(ktpImage.src);
                });
            }
            
            const pdfNotice = document.querySelector('.pdf-notice');
            if (pdfNotice) {
                pdfNotice.style.cursor = 'pointer';
                pdfNotice.addEventListener('click', function() {
                    if (confirm('Dokumen ini bersifat rahasia. Yakin ingin membuka PDF?')) {
                        window.open('<?= htmlspecialchars($ktpFile) ?>', '_blank');
                    }
                });
            }
        });

        function openWaliModal() {
            document.getElementById('waliModal').style.display = 'flex';
        }

        function closeWaliModal() {
            document.getElementById('waliModal').style.display = 'none';
        }

        function saveWali() {
            const nama = document.getElementById('edit_nama_wali').value;
            const nomor = document.getElementById('edit_nomor_wali').value;
            const hubungan = document.getElementById('edit_hubungan').value;
            const alamat = document.getElementById('edit_alamat_wali').value;
            
            if (!nama) {
                alert('Nama wali wajib diisi!');
                return;
            }
            
            document.getElementById('loadingOverlay').style.display = 'flex';
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    'action': 'update_wali',
                    'nama_wali': nama,
                    'nomor_wali': nomor,
                    'hubungan': hubungan,
                    'alamat_wali': alamat
                })
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('loadingOverlay').style.display = 'none';
                if (data.success) {
                    alert('Data kontak wali berhasil diperbarui!');
                    window.location.reload();
                } else {
                    alert('Gagal memperbarui: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('loadingOverlay').style.display = 'none';
                alert('Terjadi kesalahan. Silakan coba lagi.');
            });
        }

        function showCancelModal(paymentId) {
            document.getElementById('cancelModal').style.display = 'flex';
            document.getElementById('cancel_payment_id').value = paymentId;
        }

        function closeCancelModal() {
            document.getElementById('cancelModal').style.display = 'none';
        }

        function confirmCancel() {
            const paymentId = document.getElementById('cancel_payment_id').value;
            if (paymentId) {
                window.location.href = 'index.php?action=batal&id=' + paymentId;
            }
        }
    </script>

    <div id="loadingOverlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 100001;">
        <div class="loading-spinner"></div>
    </div>

    <!-- Modal Konfirmasi Batal -->
    <div id="cancelModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="modal-close" onclick="closeCancelModal()">&times;</span>
            <h3>Batalkan Pengajuan?</h3>
            <p>Apakah Anda yakin ingin membatalkan pengajuan perpanjangan sewa ini?<br><br>
            <strong>Perhatian:</strong> Bukti pembayaran yang telah diupload akan dihapus dan Anda harus mengupload ulang jika ingin mengajukan lagi.</p>
            <input type="hidden" id="cancel_payment_id" value="">
            <div class="btn-group">
                <button onclick="confirmCancel()" class="btn btn-cancel" style="flex:1; justify-content:center;">
                    <i class="fas fa-trash"></i> Ya, Batalkan
                </button>
                <button onclick="closeCancelModal()" class="btn btn-secondary" style="flex:1; justify-content:center;">
                    <i class="fas fa-times"></i> Batal
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Edit Wali -->
    <div id="waliModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="modal-close" onclick="closeWaliModal()">&times;</span>
            <h3>Edit Kontak Darurat / Wali</h3>
            <div class="form-group">
                <label>Nama Wali <span style="color: #d32f2f;">*</span></label>
                <input type="text" id="edit_nama_wali" value="<?= htmlspecialchars($user['kontak_darurat_nama'] ?? '') ?>" placeholder="Nama wali / keluarga">
            </div>
            <div class="form-group">
                <label>Nomor WhatsApp Wali</label>
                <input type="text" id="edit_nomor_wali" value="<?= htmlspecialchars($user['kontak_darurat_nomor'] ?? '') ?>" placeholder="Contoh: 08123456789">
                <div style="font-size: 11px; color: #6e7473; margin-top: 4px;">Nomor WhatsApp keluarga untuk kontak darurat.</div>
            </div>
            <div class="form-group">
                <label>Hubungan</label>
                <input type="text" id="edit_hubungan" value="<?= htmlspecialchars($user['kontak_darurat_hub'] ?? '') ?>" placeholder="Contoh: Ayah, Ibu, Kakak">
            </div>
            <div class="form-group">
                <label>Alamat Wali</label>
                <textarea id="edit_alamat_wali" rows="3" placeholder="Alamat lengkap wali"><?= htmlspecialchars($user['kontak_darurat_alamat'] ?? '') ?></textarea>
            </div>
            <button class="modal-btn" onclick="saveWali()">Simpan Perubahan</button>
        </div>
    </div>

    <div class="container">

        <div class="header">
            <div class="welcome">Halo, <?= htmlspecialchars((string)($user['nama_lengkap'] ?? 'Penghuni')) ?>.</div>
            <div class="subtext">Selamat datang di portal informasi penghuni Kost Anggrek.</div>
            <div class="status-badge"><?= htmlspecialchars((string)($user['status'] ?? 'Aktif')) ?></div>
        </div>

        <div class="card room-summary">
            <div class="room-label">Nomor Kamar</div>
            <div class="room-value"><?= htmlspecialchars((string)$nomorKamar) ?></div>
        </div>

        <!-- Menu Aksi Profil (Dipindah dari bawah) -->
        <div class="profile-menu">
            <a href="ganti-pin.php" class="menu-item">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <span>Ganti PIN</span>
            </a>
            
            <a href="https://kostanggrekambarawa.my.id/p/metode-pembayaran.html" target="_blank" class="menu-item">
                <i class="fas fa-credit-card"></i>
                <span>Rekening Pembayaran</span>
            </a>
            
            <button onclick="openWaliModal()" class="menu-item" style="border-width: 1px;">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                <span>Edit No Wali</span>
            </button>

            <?php if (!$last_payment || $last_payment['status'] == 'disetujui'): ?>
            <a href="../perpanjang.php" class="menu-item">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span>Perpanjang Sewa</span>
            </a>
            <?php endif; ?>

            <a href="https://kostanggrekambarawa.my.id/p/Peraturan%20Sewa%20Kost%20Anggrek.html" target="_blank" class="menu-item">
                <i class="fas fa-file-alt"></i>
                <span>Peraturan Kost</span>
            </a>
        </div>

        <!-- Pesan Notifikasi -->
        <?php if ($message): ?>
        <div class="message message-<?= $message_type == 'error' ? 'error' : 'success' ?>">
            <i class="fas fa-<?= $message_type == 'error' ? 'exclamation-circle' : 'check-circle' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>

        <!-- Info Cards: Masa Sewa Aktif Sampai dan Jatuh Tempo -->
        <div class="info-cards">
            <div class="info-card">
                <div class="info-card-label">Masa Sewa Aktif Sampai</div>
                <div class="info-card-value <?= $masaSewaInfo['class'] ?>"><?= $masaSewaInfo['text'] ?></div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Pembayaran Maksimal</div>
                <div class="info-card-value"><?= $jatuhTempoInfo ?></div>
            </div>
        </div>

        <!-- STATUS PERPANJANGAN -->
        <?php if ($last_payment): ?>
        <div class="card" style="border-left: 4px solid 
            <?= $last_payment['status'] == 'pending' ? '#e67e22' : ($last_payment['status'] == 'diverifikasi' ? '#2980b9' : '#27ae60') ?>;">
            <div class="card-title">Status Perpanjangan Sewa</div>
            <div class="info-row">
                <div class="info-label">Status</div>
                <div class="info-value">
                    <?php if ($last_payment['status'] == 'pending'): ?>
                        <span class="status-pending"><i class="fas fa-clock"></i> Menunggu Verifikasi Admin</span>
                    <?php elseif ($last_payment['status'] == 'diverifikasi'): ?>
                        <span class="status-verified"><i class="fas fa-check-circle"></i> Sudah Diverifikasi - Menunggu Persetujuan Admin</span>
                    <?php elseif ($last_payment['status'] == 'disetujui'): ?>
                        <span class="status-approved"><i class="fas fa-check-circle"></i> Lunas</span>
                        <br><small style="font-weight:400;color:var(--text-muted);">
                            Periode baru: <?= date('d-m-Y', strtotime($last_payment['sewa_mulai_baru'])) ?> s/d <?= date('d-m-Y', strtotime($last_payment['sewa_selesai_baru'])) ?>
                        </small>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($last_payment['status'] == 'pending' || $last_payment['status'] == 'diverifikasi'): ?>
            <div class="info-row">
                <div class="info-label">Bukti Pembayaran</div>
                <div class="info-value">
                    <?php if (!empty($last_payment['bukti_image'])): ?>
                        <a href="../uploads/bukti/<?= $last_payment['bukti_image'] ?>" target="_blank" style="color: var(--accent); text-decoration: underline;">
                            <i class="fas fa-eye"></i> Lihat Bukti
                        </a>
                        <span style="font-size:11px; color:var(--text-muted); margin-left:8px;">
                            (<?= $last_payment['bukti_image'] ?>)
                        </span>
                    <?php else: ?>
                        <span style="color:var(--text-muted);">Belum ada file</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Tanggal Upload</div>
                <div class="info-value"><?= date('d-m-Y H:i', strtotime($last_payment['diupload_pada'])) ?></div>
            </div>
            <?php endif; ?>

            <!-- TOMBOL AKSI -->
            <?php if ($last_payment['status'] == 'pending'): ?>
            <div class="payment-actions">
                <a href="../perpanjang.php?action=reupload&id=<?= $last_payment['id'] ?>" class="btn-action btn-reupload">
                    <i class="fas fa-upload"></i> Upload Ulang Bukti
                </a>
                <button onclick="showCancelModal('<?= $last_payment['id'] ?>')" class="btn-action btn-cancel">
                    <i class="fas fa-times"></i> Batalkan Pengajuan
                </button>
            </div>
            <?php elseif ($last_payment['status'] == 'diverifikasi'): ?>
            <div class="payment-actions">
                <a href="../perpanjang.php?action=reupload&id=<?= $last_payment['id'] ?>" class="btn-action btn-reupload">
                    <i class="fas fa-upload"></i> Upload Ulang Bukti
                </a>
                <div style="font-size:12px; color:var(--text-muted); padding:8px 0;">
                    <i class="fas fa-info-circle"></i> Pengajuan sudah diverifikasi, tidak dapat dibatalkan.
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title">Dokumen Identitas</div>
            <div class="ktp-banner">
                <div>
                    <span class="ktp-text"><?= !empty($ktpFile) ? 'Dokumen KTP Tersimpan' : 'Belum ada file KTP' ?></span>
                    <span class="ktp-subtext">Dokumen ini dilindungi dan tidak dapat disalin</span>
                </div>
            </div>

            <?php if (!empty($ktpFile)): ?>
                <div class="ktp-preview">
                    <?php if ($isImageKtp): ?>
                        <img src="<?= htmlspecialchars((string)$ktpFile) ?>?v=<?= $cacheBuster ?>" alt="Foto KTP" class="ktp-image" 
                             oncontextmenu="return false" 
                             ondragstart="return false" 
                             onselectstart="return false"
                             draggable="false">
                        <div class="zoom-indicator">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                <line x1="11" y1="8" x2="11" y2="14"></line>
                                <line x1="8" y1="11" x2="14" y2="11"></line>
                            </svg>
                            <span>Klik pada gambar untuk memperbesar</span>
                        </div>
                    <?php elseif ($isPdfKtp): ?>
                        <div class="pdf-notice">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="1.5">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10 9 9 9 8 9"></polyline>
                            </svg>
                            <p style="font-weight:600; color:var(--primary); font-size:15px;">Dokumen PDF Terlampir</p>
                            <p style="font-size:12px; color:var(--text-muted); margin-top:8px;">Klik untuk membuka PDF</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="grid-2-col">
            <?php foreach ($categories as $categoryName => $fields): ?>
                <div class="card">
                    <div class="card-title"><?= htmlspecialchars((string)$categoryName) ?></div>
                    <div>
                        <?php
                        $hasData = false;
                        foreach ($fields as $label => $fieldDb):
                            if (!isset($user[$fieldDb]) || $user[$fieldDb] === '') continue;
                            $hasData = true;
                        ?>
                            <div class="info-row">
                                <div class="info-label"><?= htmlspecialchars((string)$label) ?></div>
                                <div class="info-value"><?= formatValue($fieldDb, $user[$fieldDb]) ?></div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (!$hasData): ?>
                            <div class="info-row">
                                <div class="info-label">Data</div>
                                <div class="info-value">-</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="card">
                <div class="card-title">Kontak Darurat / Wali</div>
                <div>
                    <div class="info-row">
                        <div class="info-label">Nama Wali</div>
                        <div class="info-value"><?= formatValue('kontak_darurat_nama', $user['kontak_darurat_nama'] ?? '') ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Nomor WhatsApp Wali</div>
                        <div class="info-value">
                            <?php 
                            $nomorWali = $user['kontak_darurat_nomor'] ?? '';
                            if (!empty($nomorWali) && $nomorWali != '-') {
                                $nomorWaliClean = preg_replace('/[^0-9]/', '', $nomorWali);
                                if (substr($nomorWaliClean, 0, 2) == '62') {
                                    $waWaliUrl = '62' . substr($nomorWaliClean, 2);
                                } elseif (substr($nomorWaliClean, 0, 1) == '0') {
                                    $waWaliUrl = '62' . substr($nomorWaliClean, 1);
                                } else {
                                    $waWaliUrl = $nomorWaliClean;
                                }
                                echo htmlspecialchars($nomorWali);
                                if (!empty($waWaliUrl) && $waWaliUrl != '62') {
                                    echo ' <a href="https://wa.me/' . $waWaliUrl . '" target="_blank" class="btn-wa-wali"><i class="fab fa-whatsapp"></i> Chat</a>';
                                }
                            } else {
                                echo '-';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Hubungan</div>
                        <div class="info-value"><?= formatValue('kontak_darurat_hub', $user['kontak_darurat_hub'] ?? '') ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Alamat Wali</div>
                        <div class="info-value"><?= formatValue('kontak_darurat_alamat', $user['kontak_darurat_alamat'] ?? '') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bottom-actions">
            <a href="../logout.php" class="btn-action btn-logout">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Keluar Aplikasi
            </a>
        </div>

    </div>

    <?php
    if (isset($_POST['action']) && $_POST['action'] == 'update_wali') {
        error_reporting(0);
        ini_set('display_errors', 0);
        
        while (ob_get_level()) ob_end_clean();
        
        $response = ['success' => false, 'message' => ''];
        $id_kost = $_SESSION['penghuni_id'];
        $nama_wali = trim($_POST['nama_wali'] ?? '');
        $nomor_wali = trim($_POST['nomor_wali'] ?? '');
        $hubungan = trim($_POST['hubungan'] ?? '');
        $alamat_wali = trim($_POST['alamat_wali'] ?? '');
        
        if (empty($nama_wali)) {
            $response['message'] = 'Nama wali tidak boleh kosong';
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        }
        
        try {
            $query = "UPDATE penghuni SET kontak_darurat_nama = ?, kontak_darurat_nomor = ?, kontak_darurat_hub = ?, kontak_darurat_alamat = ? WHERE id_kost = ?";
            $stmt = $pdo->prepare($query);
            $result = $stmt->execute([$nama_wali, $nomor_wali, $hubungan, $alamat_wali, $id_kost]);
            
            if ($result) {
                $response['success'] = true;
                $response['message'] = 'Data kontak wali berhasil diperbarui';
            } else {
                $response['message'] = 'Gagal menyimpan data';
            }
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
    ?>

</body>
</html>