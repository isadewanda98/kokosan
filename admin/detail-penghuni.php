<?php
// File: admin/detail-penghuni.php
// Menampilkan detail lengkap penghuni berdasarkan NOMOR WA dari MySQL

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/apps-script.php';

// ============================================
// PENYESUAIAN LOGIN SATU PINTU
// ============================================
if (!isset($_SESSION['admin'])) {
    header('Location: ../login/');
    exit();
}

$db = new KosDatabase();
$nomorWA = $_GET['wa'] ?? '';

if (empty($nomorWA)) {
    header('Location: data-penghuni.php?error=Nomor WA tidak ditemukan');
    exit;
}

// Ambil data langsung dari MySQL menggunakan nomor WA
$result = $db->cariByNomor($nomorWA);

if (!$result['found']) {
    header('Location: data-penghuni.php?error=Data tidak ditemukan');
    exit;
}

$dataPenghuni = $result['data'];
$nomorWANormal = $dataPenghuni['nomor_telepon'];
$idKost = $dataPenghuni['id_kost'];
$namaLengkap = $dataPenghuni['nama_lengkap'] ?? 'Penghuni';
$nomorKamar = $dataPenghuni['no_kamar'] ?? '';
$tglBerakhir = $dataPenghuni['tgl_berakhir'] ?? '';

// ============================================
// HANDLE HAPUS KTP VIA AJAX
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'hapus_ktp') {
    $response = ['success' => false, 'message' => ''];
    
    try {
        $fotoLama = $dataPenghuni['foto_ktp'] ?? '';
        if (!empty($fotoLama)) {
            $uploadDir = __DIR__ . '/../uploads/ktp/';
            $filePath = $uploadDir . $fotoLama;
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            $query = "UPDATE penghuni SET foto_ktp = NULL WHERE id_kost = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$idKost]);
            
            $response['success'] = true;
            $response['message'] = 'Foto KTP berhasil dihapus';
        } else {
            $response['message'] = 'Tidak ada foto KTP yang dihapus';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// ============================================
// HANDLE RESET PIN VIA AJAX
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'reset_pin') {
    $response = ['success' => false, 'message' => ''];
    $id_kost = $_POST['id_kost'] ?? '';
    
    if (!empty($id_kost)) {
        try {
            $query = "UPDATE penghuni SET pin = '123456', waktu_reset_pin = NOW() WHERE id_kost = ?";
            $stmt = $pdo->prepare($query);
            $result = $stmt->execute([$id_kost]);
            
            if ($result) {
                $response['success'] = true;
                $response['message'] = 'PIN berhasil direset menjadi 123456';
            } else {
                $response['message'] = 'Gagal mereset PIN';
            }
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
    } else {
        $response['message'] = 'ID Kost tidak valid';
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// ============================================
// HANDLE UPDATE MASA SEWA VIA AJAX
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'update_masa_sewa') {
    $response = ['success' => false, 'message' => ''];
    $id_kost = $_POST['id_kost'] ?? '';
    $tgl_berakhir = $_POST['tgl_berakhir'] ?? '';
    
    if (!empty($id_kost) && !empty($tgl_berakhir)) {
        try {
            $query = "UPDATE penghuni SET tgl_berakhir = ? WHERE id_kost = ?";
            $stmt = $pdo->prepare($query);
            $result = $stmt->execute([$tgl_berakhir, $id_kost]);
            
            if ($result) {
                $response['success'] = true;
                $response['message'] = 'Masa sewa berhasil diperbarui';
                $response['tgl_berakhir'] = $tgl_berakhir;
            } else {
                $response['message'] = 'Gagal memperbarui masa sewa';
            }
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
    } else {
        $response['message'] = 'Data tidak lengkap';
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// ============================================
// HANDLE BATALKAN PENGALIHAN (ADMIN)
// ============================================
if (isset($_GET['action']) && $_GET['action'] == 'batal_admin' && isset($_GET['id'])) {
    $payment_id = (int)$_GET['id'];
    
    $stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id = ? AND id_kost = ? AND status = 'pending'");
    $stmt->execute([$payment_id, $idKost]);
    $payment = $stmt->fetch();
    
    if ($payment) {
        if (!empty($payment['bukti_image']) && file_exists('../uploads/bukti/' . $payment['bukti_image'])) {
            unlink('../uploads/bukti/' . $payment['bukti_image']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM pembayaran WHERE id = ?");
        $stmt->execute([$payment_id]);
        
        $_SESSION['message'] = "Pengajuan perpanjangan berhasil dibatalkan.";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Pengajuan tidak ditemukan atau sudah diproses.";
        $_SESSION['message_type'] = 'error';
    }
    
    header('Location: detail-penghuni.php?wa=' . $nomorWANormal);
    exit;
}

// ============================================
// HANDLE APPROVE PERPANJANGAN VIA AJAX
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'approve_perpanjangan') {
    $response = ['success' => false, 'message' => ''];
    
    $pembayaran_id = $_POST['pembayaran_id'] ?? 0;
    $id_kost = $_POST['id_kost'] ?? '';
    $sewa_selesai_baru = $_POST['sewa_selesai_baru'] ?? '';
    
    if (empty($pembayaran_id) || empty($id_kost) || empty($sewa_selesai_baru)) {
        $response['message'] = 'Data tidak lengkap';
        echo json_encode($response);
        exit;
    }
    
    try {
        // Hitung tanggal mulai = tanggal selesai - 1 bulan + 1 hari
        $endDate = new DateTime($sewa_selesai_baru);
        $startDate = clone $endDate;
        $startDate->modify('-1 month');
        $startDate->modify('+1 day');
        $sewa_mulai_baru = $startDate->format('Y-m-d');
        
        $pdo->beginTransaction();
        
        // Update status pembayaran langsung ke disetujui
        $stmt = $pdo->prepare("
            UPDATE pembayaran 
            SET status = 'disetujui', 
                disetujui_pada = NOW(), 
                sewa_mulai_baru = ?, 
                sewa_selesai_baru = ? 
            WHERE id = ?
        ");
        $stmt->execute([$sewa_mulai_baru, $sewa_selesai_baru, $pembayaran_id]);
        
        // Update periode sewa penghuni
        $stmt = $pdo->prepare("
            UPDATE penghuni 
            SET tgl_mulai = ?, 
                tgl_berakhir = ? 
            WHERE id_kost = ?
        ");
        $stmt->execute([$sewa_mulai_baru, $sewa_selesai_baru, $id_kost]);
        
        $pdo->commit();
        
        $response['success'] = true;
        $response['message'] = 'Periode sewa berhasil diperbarui';
        $response['tgl_mulai'] = $sewa_mulai_baru;
        $response['tgl_berakhir'] = $sewa_selesai_baru;
        $response['sewa_mulai_baru'] = $sewa_mulai_baru;
        $response['sewa_selesai_baru'] = $sewa_selesai_baru;
        
    } catch (Exception $e) {
        if (isset($pdo)) $pdo->rollBack();
        $response['message'] = 'Error: ' . $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

function getValue($data, $field, $default = '-') {
    return (isset($data[$field]) && $data[$field] !== '') ? htmlspecialchars((string)$data[$field]) : $default;
}

function formatTglIndonesia($dateString) {
    if (empty($dateString) || $dateString === '-' || $dateString === '0000-00-00') return '-';
    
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

function formatMasaSewaWithCountdown($tglBerakhir) {
    if (empty($tglBerakhir) || $tglBerakhir === '-' || $tglBerakhir === '0000-00-00') {
        return '<span style="color: #7a7e7c;">-</span>';
    }
    
    $formattedDate = formatTglIndonesia($tglBerakhir);
    
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    $endDate = new DateTime($tglBerakhir);
    $endDate->setTime(0, 0, 0);
    
    if ($endDate < $today) {
        $diff = $today->diff($endDate)->days;
        return '<span style="color: #c0392b; font-weight: bold;">' . $formattedDate . ' <span class="countdown-badge countdown-badge-danger">(Berakhir ' . $diff . ' hari lalu)</span></span>';
    }
    
    $interval = $today->diff($endDate);
    $daysLeft = $interval->days;
    
    if ($daysLeft == 0) {
        return '<span style="color: #e67e22; font-weight: bold;">' . $formattedDate . ' <span class="countdown-badge countdown-badge-warning">(BERAKHIR HARI INI)</span></span>';
    } elseif ($daysLeft <= 3) {
        return '<span style="color: #e67e22; font-weight: bold;">' . $formattedDate . ' <span class="countdown-badge countdown-badge-warning">(' . $daysLeft . ' hari lagi)</span></span>';
    } else {
        return '<span style="color: #2e604a; font-weight: 500;">' . $formattedDate . ' <span class="countdown-badge">(' . $daysLeft . ' hari lagi)</span></span>';
    }
}

function formatJatuhTempo($tglBerakhir) {
    if (empty($tglBerakhir) || $tglBerakhir === '-' || $tglBerakhir === '0000-00-00') {
        return '<span style="color: #7a7e7c;">-</span>';
    }
    
    $date = new DateTime($tglBerakhir);
    $date->modify('+1 day');
    $jatuhTempo = $date->format('Y-m-d');
    $formattedDate = formatTglIndonesia($jatuhTempo);
    
    return '<span style="color: #4a6b5f;">' . $formattedDate . '</span>';
}

// Hitung tanggal jatuh tempo untuk digunakan di Tools Penagihan
$jatuhTempoDate = '';
if (!empty($tglBerakhir) && $tglBerakhir !== '-' && $tglBerakhir !== '0000-00-00') {
    $date = new DateTime($tglBerakhir);
    $date->modify('+1 day');
    $jatuhTempoDate = $date->format('Y-m-d');
}

// Ambil status perpanjangan terakhir untuk penghuni ini
$stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id_kost = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$idKost]);
$payment = $stmt->fetch();

$categories = [
    'Manajemen Kamar' => [
        'no_kamar' => 'Nomor Kamar',
        'status' => 'Status Hunian',
        'tgl_mulai' => 'Tanggal Masuk',
        'tgl_berakhir' => 'Masa Sewa Aktif Sampai',
        'jatuh_tempo' => 'Jatuh Tempo Pembayaran Berikutnya',
        'durasi' => 'Durasi Sewa',
        'tambahan_sewa' => 'Biaya Tambahan'
    ],
    'Profil Penghuni' => [
        'nama_lengkap' => 'Nama Lengkap',
        'jenis_kelamin' => 'Jenis Kelamin',
        'nomor_telepon' => 'WhatsApp',
        'alamat_ktp' => 'Alamat Asal (KTP)'
    ],
    'Kontak Darurat / Wali' => [
        'kontak_darurat_nama' => 'Nama Wali',
        'kontak_darurat_hub' => 'Hubungan',
        'kontak_darurat_nomor' => 'Nomor WhatsApp Wali',
        'kontak_darurat_alamat' => 'Alamat Wali'
    ]
];

$ktpRaw = $dataPenghuni['foto_ktp'] ?? '';
$ktpFile = '';
$isImageKtp = false;
$isPdfKtp = false;
$hasKtp = false;

if (!empty($ktpRaw) && $ktpRaw !== '-') {
    $hasKtp = true;
    if (strpos($ktpRaw, 'http') === 0) {
        $ktpFile = $ktpRaw;
    } else {
        $ktpFile = '/uploads/ktp/' . basename($ktpRaw); 
    }
    
    $ktpExt = strtolower(pathinfo($ktpFile, PATHINFO_EXTENSION));
    $isImageKtp = in_array($ktpExt, ['jpg', 'jpeg', 'png', 'webp']);
    $isPdfKtp = ($ktpExt === 'pdf');
}

$cacheBuster = time();
$masaSewaDisplay = formatMasaSewaWithCountdown($tglBerakhir);
$jatuhTempoDisplay = formatJatuhTempo($tglBerakhir);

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Detail: <?= getValue($dataPenghuni, 'nama_lengkap') ?> - Admin Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --primary: #2b3d3b;    
            --accent: #9e5033;     
            --danger: #c0392b;
            --danger-bg: #fdf3ef;
            --bg: #fdfcfb;         
            --surface: #ffffff;
            --border: #e5ded6;
            --text-main: #1d2a29;
            --text-muted: #7a7e7c;
            --success-bg: #e1ede7;
            --success-text: #2e604a;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text-main); padding: 30px 20px; line-height: 1.6; }
        .container { max-width: 1300px; margin: 0 auto; }

        .alert-success { background: var(--success-bg); color: var(--success-text); padding: 16px; border-radius: 12px; border: 1px solid #c8dcd2; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; animation: slideIn 0.4s ease-out; }
        .alert-error { background: var(--danger-bg); color: var(--danger); padding: 16px; border-radius: 12px; border: 1px solid #f0cebf; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; animation: slideIn 0.4s ease-out; }
        @keyframes slideIn { from { opacity: 0; transform: translateY(-15px); } to { opacity: 1; transform: translateY(0); } }

        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: var(--surface); padding: 24px; border-radius: 16px; border: 1px solid var(--border); box-shadow: 0 4px 15px rgba(43, 61, 59, 0.03); flex-wrap: wrap; gap: 16px; }
        .header-left { display: flex; align-items: center; gap: 20px; }
        .btn-back { text-decoration: none; color: var(--accent); display: flex; align-items: center; transition: transform 0.2s; }
        .btn-back:hover { transform: translateX(-5px); }
        h1 { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 700; color: var(--primary); letter-spacing: -0.5px; margin: 0; }
        
        .actions { display: flex; gap: 12px; flex-wrap: wrap; }

        .detail-layout { display: grid; grid-template-columns: 1fr 380px; gap: 24px; }
        .card { background: var(--surface); border-radius: 16px; padding: 28px; margin-bottom: 24px; box-shadow: 0 6px 20px rgba(43, 61, 59, 0.04); border: 1px solid var(--border); }
        .card-title { font-size: 15px; font-weight: 600; color: var(--primary); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 24px; padding-bottom: 12px; border-bottom: 2px solid var(--bg); display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .card-title::before { content: ''; display: block; width: 4px; height: 16px; background: var(--accent); border-radius: 4px; }

        .data-row { display: grid; grid-template-columns: 200px 1fr; padding: 12px 0; border-bottom: 1px solid #f9f9f9; }
        .data-row:last-child { border-bottom: none; }
        .data-label { color: var(--text-muted); font-size: 13px; font-weight: 500; }
        .data-value { font-size: 14px; font-weight: 500; color: var(--text-main); word-break: break-word;}

        .editable-field {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .editable-input {
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            background: #faf9f7;
        }
        .editable-input:focus {
            outline: none;
            border-color: var(--accent);
            background: #fff;
        }
        .btn-edit-save {
            background: var(--primary);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-edit-save:hover {
            background: #1d2a29;
        }
        .btn-edit-cancel {
            background: #eef2f0;
            color: var(--text-muted);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-edit-cancel:hover {
            background: #e0e5e3;
        }
        .edit-icon {
            background: none;
            border: none;
            color: var(--accent);
            cursor: pointer;
            font-size: 14px;
            margin-left: 8px;
            padding: 4px 8px;
            border-radius: 6px;
            transition: all 0.2s;
        }
        .edit-icon:hover {
            background: #f0ece8;
        }

        .countdown-badge {
            display: inline-block;
            background: #e1ede7;
            color: #2e604a;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }
        .countdown-badge-warning {
            background: #fef3e8;
            color: #e67e22;
        }
        .countdown-badge-danger {
            background: #fdf3ef;
            color: #c0392b;
        }

        .btn-copy {
            background: #eef2ff;
            color: #2b3d3b;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 11px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
            margin-left: 8px;
        }
        .btn-copy:hover { background: #e0e7ff; }

        .status-badge { display: inline-block; padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; background: var(--success-bg); color: var(--success-text); text-transform: uppercase; letter-spacing: 0.5px; }
        .status-nonaktif { background: #fdf3ef; color: var(--danger); }

        .ktp-preview-box { 
            background: #faf9f7; 
            border: 2px dashed var(--border); 
            border-radius: 16px; 
            min-height: 280px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            overflow: hidden; 
            margin-bottom: 20px;
            padding: 16px;
        }
        .ktp-img { max-width: 100%; max-height: 320px; width: auto; height: auto; display: block; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .ktp-empty { text-align: center; color: var(--text-muted); padding: 40px 20px; }
        .ktp-empty i { font-size: 60px; margin-bottom: 12px; opacity: 0.5; }

        .btn { padding: 12px 20px; border-radius: 10px; font-size: 14px; font-weight: 500; cursor: pointer; text-decoration: none; text-align: center; border: none; transition: all 0.2s; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: #1d2a29; transform: translateY(-2px); }
        .btn-wa { background: #25D366; color: #fff; }
        .btn-wa:hover { background: #1ebc5a; transform: translateY(-2px); }
        .btn-danger { background: #fff; color: var(--danger); border: 1px solid #f0cebf; }
        .btn-danger:hover { background: var(--danger); color: #fff; border-color: var(--danger); }
        .btn-outline { background: #fff; color: var(--accent); border: 1px solid var(--accent); }
        .btn-outline:hover { background: var(--accent); color: #fff; }
        .btn-sm { padding: 8px 16px; font-size: 13px; }
        .btn-success { background: #059669; color: white; }
        .btn-success:hover { background: #047857; transform: translateY(-2px); }
        .btn-warning { background: #e67e22; color: white; }
        .btn-warning:hover { background: #d35400; transform: translateY(-2px); }

        .meta-footer { margin-top: 10px; padding: 20px; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; font-size: 13px; color: var(--text-muted); text-align: center; }
        .button-group { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 8px; }
        
        .btn-wa-wali { background: #25D366; color: white; padding: 4px 10px; border-radius: 20px; font-size: 11px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; margin-left: 8px; }
        .btn-wa-wali:hover { background: #1ebc5a; }

        .loading-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 9999; }
        .loading-spinner { width: 50px; height: 50px; border: 4px solid #f3f3f3; border-top: 4px solid var(--accent); border-radius: 50%; animation: spin 1s linear infinite; background: white; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        .output-box {
            background: #f8fafc;
            border: 2px dashed #cbd5e1;
            white-space: pre-line;
            font-family: monospace;
            font-size: 13px;
        }
        #notification {
            display: none;
            animation: slideDown 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28);
        }
        @keyframes slideDown {
            from { transform: translate(-50%, -100%); opacity: 0; }
            to { transform: translate(-50%, 0); opacity: 1; }
        }

        .payment-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }

        /* Approve Form Styles */
        .approve-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
            width: 100%;
        }
        .approve-form .form-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }
        .approve-form .form-row label {
            font-size: 12px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .approve-form .form-row input[type="date"] {
            padding: 6px 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 13px;
            font-family: 'Poppins', sans-serif;
            background: white;
        }
        .approve-form .form-row input[type="date"]:focus {
            outline: none;
            border-color: var(--accent);
        }
        .btn-approve {
            background: #059669;
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-approve:hover {
            background: #047857;
            transform: translateY(-1px);
        }
        .btn-approve:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .info-box-warning {
            background: #fef3e8;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 8px;
            font-size: 13px;
            color: #e67e22;
        }

        .periode-info {
            font-size: 12px;
            color: var(--text-muted);
            padding: 8px 12px;
            background: #f9f9f9;
            border-radius: 6px;
            margin-top: 4px;
        }

        @media (max-width: 900px) { 
            .detail-layout { grid-template-columns: 1fr; } 
            .data-row { grid-template-columns: 1fr; gap: 4px; padding: 10px 0; }
            .editable-field { flex-direction: column; align-items: flex-start; }
            .payment-actions { flex-direction: column; }
            .payment-actions .btn { width: 100%; justify-content: center; }
            .approve-form .form-row { flex-direction: column; align-items: stretch; }
            .approve-form .form-row label { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
    <div id="notification" class="fixed top-6 left-1/2 -translate-x-1/2 bg-green-600 text-white px-6 py-3 rounded-full shadow-2xl z-50 font-semibold text-center">
        Pesan berhasil disalin ke clipboard
    </div>

    <div class="container">
        <div id="loadingOverlay" class="loading-overlay">
            <div class="loading-spinner"></div>
        </div>
        
        <div id="alertContainer"></div>

        <div class="header">
            <div class="header-left">
                <a href="data-penghuni.php" class="btn-back" title="Kembali">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </a>
                <h1>Detail Profil Penghuni</h1>
            </div>
            <div class="actions">
                <a href="https://wa.me/62<?= substr($nomorWANormal, 1) ?>" target="_blank" class="btn btn-wa">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                </a>
                <a href="edit-penghuni.php?wa=<?= $nomorWANormal ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Data
                </a>
            </div>
        </div>

        <!-- Pesan Notifikasi -->
        <?php if ($message): ?>
        <div class="alert alert-<?= $message_type == 'error' ? 'error' : 'success' ?>">
            <i class="fas fa-<?= $message_type == 'error' ? 'exclamation-circle' : 'check-circle' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>

        <div class="detail-layout">
            <div class="left-col">
                <div class="card">
                    <div class="card-title">Manajemen Kamar</div>
                    <div class="data-list">
                        <div class="data-row">
                            <div class="data-label">Nomor Kamar</div>
                            <div class="data-value"><?= getValue($dataPenghuni, 'no_kamar') ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Status Hunian</div>
                            <div class="data-value">
                                <?php 
                                $status = getValue($dataPenghuni, 'status');
                                $cls = (strtolower($status) === 'aktif') ? '' : 'status-nonaktif';
                                echo "<span class='status-badge $cls'>$status</span>";
                                ?>
                            </div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Tanggal Masuk</div>
                            <div class="data-value"><?= formatTglIndonesia(getValue($dataPenghuni, 'tgl_mulai')) ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Masa Sewa Aktif Sampai</div>
                            <div class="data-value">
                                <div class="editable-field" id="masaSewaField">
                                    <span id="masaSewaValue"><?= $masaSewaDisplay ?></span>
                                    <button class="edit-icon" id="editMasaSewaBtn" title="Edit cepat"><i class="fas fa-pencil-alt"></i></button>
                                    <div id="masaSewaEditForm" style="display: none;">
                                        <input type="date" id="masaSewaInput" class="editable-input" value="<?= date('Y-m-d', strtotime($tglBerakhir)) ?>">
                                        <button class="btn-edit-save" id="saveMasaSewaBtn"><i class="fas fa-save"></i> Simpan</button>
                                        <button class="btn-edit-cancel" id="cancelMasaSewaBtn"><i class="fas fa-times"></i> Batal</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Jatuh Tempo Pembayaran Berikutnya</div>
                            <div class="data-value" id="jatuhTempoValue"><?= $jatuhTempoDisplay ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Durasi Sewa</div>
                            <div class="data-value"><?= getValue($dataPenghuni, 'durasi') ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Biaya Tambahan</div>
                            <div class="data-value"><?= getValue($dataPenghuni, 'tambahan_sewa') ?></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-title">Profil Penghuni</div>
                    <div class="data-list">
                        <div class="data-row">
                            <div class="data-label">Nama Lengkap</div>
                            <div class="data-value"><?= getValue($dataPenghuni, 'nama_lengkap') ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Jenis Kelamin</div>
                            <div class="data-value"><?= getValue($dataPenghuni, 'jenis_kelamin') == 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">WhatsApp</div>
                            <div class="data-value">
                                <?php 
                                $val = getValue($dataPenghuni, 'nomor_telepon');
                                echo '<span id="phone-resident">' . htmlspecialchars($val) . '</span>';
                                echo '<button class="btn-copy" data-copy="' . htmlspecialchars($val) . '"><i class="fas fa-copy"></i> Salin</button>';
                                ?>
                            </div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Alamat Asal (KTP)</div>
                            <div class="data-value"><?= nl2br(getValue($dataPenghuni, 'alamat_ktp')) ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Pekerjaan / Aktivitas</div>
                            <div class="data-value"><?= getValue($dataPenghuni, 'pekerjaan') ?></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-title">Kontak Darurat / Wali</div>
                    <div class="data-list">
                        <div class="data-row">
                            <div class="data-label">Nama Wali</div>
                            <div class="data-value"><?= getValue($dataPenghuni, 'kontak_darurat_nama') ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Hubungan</div>
                            <div class="data-value"><?= getValue($dataPenghuni, 'kontak_darurat_hub') ?></div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Nomor WhatsApp Wali</div>
                            <div class="data-value">
                                <?php 
                                $val = getValue($dataPenghuni, 'kontak_darurat_nomor');
                                echo '<span>' . htmlspecialchars($val) . '</span>';
                                echo '<button class="btn-copy" data-copy="' . htmlspecialchars($val) . '"><i class="fas fa-copy"></i> Salin</button>';
                                $nomorWaliClean = preg_replace('/[^0-9]/', '', $val);
                                if (substr($nomorWaliClean, 0, 2) == '62') {
                                    $waWaliUrl = '62' . substr($nomorWaliClean, 2);
                                } elseif (substr($nomorWaliClean, 0, 1) == '0') {
                                    $waWaliUrl = '62' . substr($nomorWaliClean, 1);
                                } else {
                                    $waWaliUrl = $nomorWaliClean;
                                }
                                if (!empty($waWaliUrl) && $waWaliUrl != '62') {
                                    echo ' <a href="https://wa.me/' . $waWaliUrl . '" target="_blank" class="btn-wa-wali"><i class="fab fa-whatsapp"></i> Chat</a>';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Alamat Wali</div>
                            <div class="data-value"><?= nl2br(getValue($dataPenghuni, 'kontak_darurat_alamat')) ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-col">
                <div class="card">
                    <div class="card-title">Lampiran KTP</div>
                    <div class="ktp-preview-box">
                        <?php if ($hasKtp && !empty($ktpFile)): ?>
                            <?php if ($isImageKtp): ?>
                                <img src="<?= htmlspecialchars($ktpFile) ?>?v=<?= $cacheBuster ?>" class="ktp-img" alt="KTP">
                            <?php elseif ($isPdfKtp): ?>
                                <div style="text-align:center; padding:20px;">
                                    <i class="fas fa-file-pdf" style="font-size: 60px; color: var(--danger);"></i>
                                    <p style="margin-top: 12px; font-weight: 600; color: var(--primary);">Dokumen PDF Terlampir</p>
                                    <a href="<?= htmlspecialchars($ktpFile) ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-top: 12px;">
                                        <i class="fas fa-external-link-alt"></i> Buka PDF
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="ktp-empty">
                                <i class="fas fa-id-card"></i>
                                <p>Belum ada dokumen KTP</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="button-group">
                        <a href="edit-penghuni.php?wa=<?= $nomorWANormal ?>#ktp" class="btn btn-outline">
                            <i class="fas fa-sync-alt"></i> Ganti KTP
                        </a>
                        <?php if ($hasKtp): ?>
                        <button type="button" id="btnHapusKtp" class="btn btn-danger">
                            <i class="fas fa-trash-alt"></i> Hapus KTP
                        </button>
                        <?php else: ?>
                        <button type="button" class="btn btn-danger" disabled style="opacity:0.5;">
                            <i class="fas fa-trash-alt"></i> Hapus KTP
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ============================================ -->
                <!-- STATUS PERPANJANGAN SEWA - SETTING TANGGAL BERAKHIR SAJA -->
                <!-- ============================================ -->
                <div class="card" id="statusPerpanjanganCard">
                    <div class="card-title">
                        <i class="fas fa-clock"></i> Status Perpanjangan Sewa
                        <span id="statusBadge" class="status-badge" style="
                            <?php if ($payment && $payment['status'] == 'pending'): ?>background:#fef3e8;color:#e67e22;
                            <?php elseif ($payment && $payment['status'] == 'disetujui'): ?>background:#e8f4e8;color:#27ae60;
                            <?php else: ?>background:#f0f0f0;color:#7a7e7c;
                            <?php endif; ?>
                        ">
                            <?php if ($payment && $payment['status'] == 'pending'): ?>
                                Menunggu Persetujuan
                            <?php elseif ($payment && $payment['status'] == 'disetujui'): ?>
                                Lunas
                            <?php else: ?>
                                Tidak Ada Pengajuan
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <?php if ($payment): ?>
                    <div class="data-list" id="paymentData">
                        <div class="data-row">
                            <div class="data-label">Status</div>
                            <div class="data-value" id="paymentStatusText">
                                <?php if ($payment['status'] == 'pending'): ?>
                                    <span style="color:#e67e22;font-weight:600;">
                                        <i class="fas fa-clock"></i> Menunggu Persetujuan Admin
                                    </span>
                                <?php elseif ($payment['status'] == 'disetujui'): ?>
                                    <span style="color:#27ae60;font-weight:600;">
                                        <i class="fas fa-check-circle"></i> Lunas
                                    </span>
                                    <br><small style="font-weight:400;color:var(--text-muted);">
                                        Periode baru: <?= date('d-m-Y', strtotime($payment['sewa_mulai_baru'])) ?> s/d <?= date('d-m-Y', strtotime($payment['sewa_selesai_baru'])) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($payment['status'] != 'disetujui'): ?>
                        <div class="data-row">
                            <div class="data-label">Bukti Pembayaran</div>
                            <div class="data-value">
                                <?php if (!empty($payment['bukti_image'])): ?>
                                    <a href="../uploads/bukti/<?= $payment['bukti_image'] ?>" target="_blank" style="color: var(--accent); text-decoration: underline;">
                                        <i class="fas fa-eye"></i> Lihat Bukti
                                    </a>
                                    <span style="font-size:11px; color:var(--text-muted); margin-left:8px;">
                                        (<?= $payment['bukti_image'] ?>)
                                    </span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);font-size:13px;">Belum ada file</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="data-row">
                            <div class="data-label">Tanggal Upload</div>
                            <div class="data-value"><?= date('d-m-Y H:i', strtotime($payment['diupload_pada'])) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- TOMBOL AKSI ADMIN - SETTING TANGGAL BERAKHIR SAJA -->
                    <?php if ($payment['status'] == 'pending'): ?>
                        <?php if (!empty($payment['bukti_image'])): ?>
                        <div class="payment-actions" id="approveSection">
                            <div class="approve-form">
                                <div class="info-box-warning">
                                    <i class="fas fa-info-circle"></i> Penghuni sudah upload bukti. Tentukan tanggal berakhir sewa baru.
                                </div>
                                <div class="form-row">
                                    <label>
                                        Tanggal Berakhir Sewa
                                        <input type="date" id="approveEndDate" class="editable-input" 
                                               value="<?= date('Y-m-d', strtotime('+1 month', strtotime($tglBerakhir))) ?>">
                                    </label>
                                    <button type="button" id="btnApprove" class="btn-approve" data-payment-id="<?= $payment['id'] ?>" data-id-kost="<?= $payment['id_kost'] ?>">
                                        <i class="fas fa-check"></i> Setujui & Perbarui
                                    </button>
                                </div>
                                <div class="periode-info">
                                    <i class="fas fa-calendar-alt"></i> 
                                    Periode baru: <span id="previewStartDate"><?= date('d-m-Y', strtotime('+1 day', strtotime($tglBerakhir))) ?></span> 
                                    s/d <span id="previewEndDate"><?= date('d-m-Y', strtotime('+1 month', strtotime($tglBerakhir))) ?></span>
                                    <br><small style="color:var(--text-muted);">
                                        * Tanggal mulai otomatis = tanggal berakhir sebelumnya + 1 hari
                                    </small>
                                </div>
                                <div id="approveStatus" style="font-size:13px; font-weight:500; display:none;"></div>
                            </div>
                        </div>
                        <div style="margin-top:8px;">
                            <a href="?wa=<?= $nomorWANormal ?>&action=batal_admin&id=<?= $payment['id'] ?>" 
                               class="btn btn-danger btn-sm" 
                               onclick="return confirm('Batalkan pengajuan perpanjangan ini? Bukti akan dihapus.')" style="width:100%;justify-content:center;">
                                <i class="fas fa-times"></i> Batalkan Pengajuan
                            </a>
                        </div>
                        <?php else: ?>
                        <div style="margin-top:16px; padding:12px; background:#fef3e8; border-radius:8px; color:#e67e22; font-size:13px;">
                            <i class="fas fa-info-circle"></i> Penghuni sedang dalam proses upload ulang bukti.
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- ============================================ -->
                <!-- SISTEM & KEAMANAN -->
                <!-- ============================================ -->
                <div class="card">
                    <div class="card-title">Sistem & Keamanan</div>
                    <div class="data-row" style="grid-template-columns: 120px 1fr;">
                        <div class="data-label">ID Kost</div>
                        <div class="data-value"><?= htmlspecialchars($idKost) ?></div>
                    </div>
                    <div class="data-row" style="grid-template-columns: 120px 1fr; border:none;">
                        <div class="data-label">PIN Aktif</div>
                        <div class="data-value" style="color: var(--accent);">
                            <i class="fas fa-lock"></i> <?= str_repeat('●', 6) ?>
                        </div>
                    </div>
                    <div style="margin-top:24px;">
                        <button type="button" id="btnResetPin" class="btn btn-danger" style="width:100%; justify-content:center;">
                            <i class="fas fa-key"></i> Reset PIN ke 123456
                        </button>
                    </div>
                </div>

                <!-- ============================================ -->
                <!-- TOOL PENAGIHAN -->
                <!-- ============================================ -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-receipt text-accent"></i> Tools Penagihan
                    </div>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Nominal Pembayaran</label>
                            <select id="nominal" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                                <option value="650000">Rp650.000</option>
                                <option value="675000">Rp675.000</option>
                                <option value="700000">Rp700.000</option>
                                <option value="750000">Rp750.000</option>
                                <option value="800000">Rp800.000</option>
                                <option value="850000">Rp850.000</option>
                                <option value="900000">Rp900.000</option>
                                <option value="950000">Rp950.000</option>
                                <option value="1000000">Rp1.000.000</option>
                                <option value="1050000">Rp1.050.000</option>
                                <option value="1100000">Rp1.100.000</option>
                                <option value="1150000">Rp1.150.000</option>
                                <option value="1200000">Rp1.200.000</option>
                                <option value="custom">Lainnya (Custom)...</option>
                            </select>
                        </div>

                        <div id="customNominalContainer" class="hidden">
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Nominal Custom</label>
                            <input type="number" id="customNominal" placeholder="Contoh: 675000" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Mulai Periode</label>
                                <input type="date" id="tanggalMulai" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Selesai Periode</label>
                                <input type="date" id="tanggalAkhir" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan Tambahan</label>
                            <select id="notes" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                                <option value="-">-</option>
                                <option value="Harga di atas sudah termasuk biaya sewa garasi">Termasuk sewa garasi</option>
                                <option value="Harga di atas sudah termasuk biaya sewa mesin cuci">Termasuk sewa mesin cuci</option>
                                <option value="Harga di atas sudah termasuk biaya sewa garasi dan mesin cuci">Termasuk sewa garasi & mesin cuci</option>
                                <option value="custom">Tulis catatan sendiri...</option>
                            </select>
                        </div>

                        <div id="customNotesContainer" class="hidden">
                            <input type="text" id="customNotes" placeholder="Isi catatan kustom di sini..." class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                        </div>

                        <hr class="border-slate-200">

                        <div>
                            <h4 class="font-semibold text-slate-800 mb-2 flex items-center gap-2">
                                <i class="fas fa-comment-dots text-blue-600"></i> Pratinjau Pesan
                            </h4>
                            <div id="output" class="output-box p-4 rounded-2xl text-slate-700 leading-relaxed text-xs border-2 shadow-inner" style="max-height: 300px; overflow-y: auto;">
                                Memuat pesan...
                            </div>
                        </div>

                        <button type="button" id="copyBtn" onclick="handleCopy()" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-xl transition duration-300 flex items-center justify-center gap-2">
                            <i class="fas fa-copy"></i> Salin Pesan WhatsApp
                        </button>
                    </div>
                </div>

                <div class="meta-footer">
                    <i class="far fa-clock"></i> Terakhir diperbarui pada:<br>
                    <strong><?= formatTglIndonesia(getValue($dataPenghuni, 'timestamp')) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <script>
        var namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        var bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        var namaPenghuni = '<?= addslashes($namaLengkap) ?>';
        var nomorKamarDefault = '<?= $nomorKamar ?>';
        var idKost = '<?= htmlspecialchars($idKost) ?>';
        var jatuhTempoDate = '<?= $jatuhTempoDate ?>';
        var tglBerakhirSaatIni = '<?= $tglBerakhir ?>';

        // ============================================
        // FUNGSI UTILITY
        // ============================================
        function formatTanggalIndonesia(dateString) {
            var date = new Date(dateString);
            if (isNaN(date)) return '';
            var hari = namaHari[date.getDay()];
            var tanggal = date.getDate();
            var bulanNama = bulan[date.getMonth()];
            var tahun = date.getFullYear();
            return hari + ', ' + tanggal + ' ' + bulanNama + ' ' + tahun;
        }

        function calculateEndDate(startDateStr) {
            var startDate = new Date(startDateStr);
            if (isNaN(startDate)) return null;
            
            // Tambah 1 bulan
            var endDate = new Date(startDate);
            endDate.setMonth(endDate.getMonth() + 1);
            
            // Kurangi 1 hari
            endDate.setDate(endDate.getDate() - 1);
            
            return endDate;
        }

        function calculateStartDate(endDateStr) {
            var endDate = new Date(endDateStr);
            if (isNaN(endDate)) return null;
            
            // Kurangi 1 bulan, tambah 1 hari
            var startDate = new Date(endDate);
            startDate.setMonth(startDate.getMonth() - 1);
            startDate.setDate(startDate.getDate() + 1);
            
            return startDate;
        }

        function getCountdownClass(daysLeft) {
            if (daysLeft < 0) return 'countdown-badge-danger';
            if (daysLeft == 0) return 'countdown-badge-warning';
            if (daysLeft <= 3) return 'countdown-badge-warning';
            return 'countdown-badge';
        }

        function getCountdownText(daysLeft) {
            if (daysLeft < 0) return 'Berakhir ' + Math.abs(daysLeft) + ' hari lalu';
            if (daysLeft == 0) return 'BERAKHIR HARI INI';
            return daysLeft + ' hari lagi';
        }

        function formatMasaSewaWithCountdown(dateString) {
            var date = new Date(dateString);
            if (isNaN(date)) return '-';
            
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            var endDate = new Date(date);
            endDate.setHours(0, 0, 0, 0);
            
            var formattedDate = formatTanggalIndonesia(date);
            var diffDays = Math.floor((endDate - today) / (1000 * 60 * 60 * 24));
            
            var countdownText = getCountdownText(diffDays);
            var countdownClass = getCountdownClass(diffDays);
            
            if (diffDays < 0) {
                return '<span style="color: #c0392b; font-weight: bold;">' + formattedDate + ' <span class="' + countdownClass + '">(' + countdownText + ')</span></span>';
            } else if (diffDays == 0) {
                return '<span style="color: #e67e22; font-weight: bold;">' + formattedDate + ' <span class="' + countdownClass + '">(' + countdownText + ')</span></span>';
            } else if (diffDays <= 3) {
                return '<span style="color: #e67e22; font-weight: bold;">' + formattedDate + ' <span class="' + countdownClass + '">(' + countdownText + ')</span></span>';
            } else {
                return '<span style="color: #2e604a; font-weight: 500;">' + formattedDate + ' <span class="' + countdownClass + '">(' + countdownText + ')</span></span>';
            }
        }

        function formatJatuhTempoFromDate(dateString) {
            var date = new Date(dateString);
            if (isNaN(date)) return '-';
            date.setDate(date.getDate() + 1);
            return formatTanggalIndonesia(date);
        }

        function formatMataUang(number) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(number);
        }

        // ============================================
        // APPROVE PERPANJANGAN - SETTING TANGGAL BERAKHIR SAJA
        // ============================================
        document.addEventListener('DOMContentLoaded', function() {
            var btnApprove = document.getElementById('btnApprove');
            var approveEndDate = document.getElementById('approveEndDate');
            var previewStartDate = document.getElementById('previewStartDate');
            var previewEndDate = document.getElementById('previewEndDate');
            var approveStatus = document.getElementById('approveStatus');
            var loadingOverlay = document.getElementById('loadingOverlay');

            // Auto update preview saat tanggal berakhir berubah
            if (approveEndDate) {
                function updatePreview() {
                    var endDate = approveEndDate.value;
                    if (endDate) {
                        previewEndDate.textContent = formatTanggalIndonesia(endDate);
                        
                        // Hitung tanggal mulai = tanggal selesai - 1 bulan + 1 hari
                        var startDateObj = calculateStartDate(endDate);
                        if (startDateObj) {
                            var startStr = startDateObj.getFullYear() + '-' + 
                                           String(startDateObj.getMonth() + 1).padStart(2, '0') + '-' + 
                                           String(startDateObj.getDate()).padStart(2, '0');
                            previewStartDate.textContent = formatTanggalIndonesia(startStr);
                        }
                    }
                }

                approveEndDate.addEventListener('change', updatePreview);
                updatePreview();
            }

            if (btnApprove) {
                btnApprove.addEventListener('click', function() {
                    var paymentId = this.getAttribute('data-payment-id');
                    var idKost = this.getAttribute('data-id-kost');
                    var endDate = approveEndDate.value;

                    if (!endDate) {
                        approveStatus.style.display = 'block';
                        approveStatus.style.color = '#c0392b';
                        approveStatus.innerHTML = '<i class="fas fa-exclamation-circle"></i> Tanggal berakhir harus diisi!';
                        return;
                    }

                    // Validasi: tanggal berakhir harus lebih besar dari tanggal mulai otomatis
                    var startDateObj = calculateStartDate(endDate);
                    if (startDateObj && new Date(startDateObj) > new Date(endDate)) {
                        approveStatus.style.display = 'block';
                        approveStatus.style.color = '#c0392b';
                        approveStatus.innerHTML = '<i class="fas fa-exclamation-circle"></i> Tanggal berakhir harus lebih besar dari tanggal mulai!';
                        return;
                    }

                    loadingOverlay.style.display = 'flex';
                    btnApprove.disabled = true;
                    btnApprove.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
                    approveStatus.style.display = 'none';

                    fetch(window.location.href, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            'action': 'approve_perpanjangan',
                            'pembayaran_id': paymentId,
                            'id_kost': idKost,
                            'sewa_selesai_baru': endDate
                        })
                    })
                    .then(function(response) { return response.json(); })
                    .then(function(data) {
                        loadingOverlay.style.display = 'none';
                        btnApprove.disabled = false;
                        btnApprove.innerHTML = '<i class="fas fa-check"></i> Setujui & Perbarui';

                        if (data.success) {
                            approveStatus.style.display = 'block';
                            approveStatus.style.color = '#27ae60';
                            approveStatus.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;

                            // Update status badge
                            var statusBadge = document.getElementById('statusBadge');
                            statusBadge.style.background = '#e8f4e8';
                            statusBadge.style.color = '#27ae60';
                            statusBadge.textContent = 'Lunas';

                            // Update status text
                            var statusText = document.getElementById('paymentStatusText');
                            statusText.innerHTML = '<span style="color:#27ae60;font-weight:600;"><i class="fas fa-check-circle"></i> Lunas</span><br><small style="font-weight:400;color:var(--text-muted);">Periode baru: ' + formatTanggalIndonesia(data.sewa_mulai_baru) + ' s/d ' + formatTanggalIndonesia(data.sewa_selesai_baru) + '</small>';

                            // Update Masa Sewa Aktif Sampai
                            var masaSewaValue = document.getElementById('masaSewaValue');
                            var newMasaSewa = formatMasaSewaWithCountdown(data.tgl_berakhir);
                            masaSewaValue.innerHTML = newMasaSewa;

                            // Update Jatuh Tempo
                            var jatuhTempoValue = document.getElementById('jatuhTempoValue');
                            var newJatuhTempo = formatJatuhTempoFromDate(data.tgl_berakhir);
                            jatuhTempoValue.innerHTML = '<span style="color: #4a6b5f;">' + newJatuhTempo + '</span>';

                            // Sembunyikan form approve
                            var approveSection = document.getElementById('approveSection');
                            if (approveSection) {
                                approveSection.style.display = 'none';
                            }

                            // Update preview tool penagihan
                            var startDateObj = new Date(data.sewa_mulai_baru);
                            var nextBilling = new Date(startDateObj);
                            nextBilling.setDate(nextBilling.getDate() + 1);
                            var year = nextBilling.getFullYear();
                            var month = String(nextBilling.getMonth() + 1).padStart(2, '0');
                            var day = String(nextBilling.getDate()).padStart(2, '0');
                            var nextBillingStr = year + '-' + month + '-' + day;
                            document.getElementById('tanggalMulai').value = nextBillingStr;
                            jatuhTempoDate = nextBillingStr;

                            // Update tanggal akhir
                            var endDateObj = calculateEndDate(nextBillingStr);
                            if (endDateObj) {
                                var endYear = endDateObj.getFullYear();
                                var endMonth = String(endDateObj.getMonth() + 1).padStart(2, '0');
                                var endDay = String(endDateObj.getDate()).padStart(2, '0');
                                document.getElementById('tanggalAkhir').value = endYear + '-' + endMonth + '-' + endDay;
                            }

                            showAlert(data.message);
                            generateMessage();

                            // Remove payment data rows bukti
                            var paymentData = document.getElementById('paymentData');
                            if (paymentData) {
                                var rows = paymentData.querySelectorAll('.data-row');
                                rows.forEach(function(row) {
                                    var label = row.querySelector('.data-label');
                                    if (label && (label.textContent.includes('Bukti') || label.textContent.includes('Tanggal Upload'))) {
                                        row.style.display = 'none';
                                    }
                                });
                            }

                        } else {
                            approveStatus.style.display = 'block';
                            approveStatus.style.color = '#c0392b';
                            approveStatus.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
                            showAlert(data.message, true);
                        }
                    })
                    .catch(function(error) {
                        loadingOverlay.style.display = 'none';
                        btnApprove.disabled = false;
                        btnApprove.innerHTML = '<i class="fas fa-check"></i> Setujui & Perbarui';
                        approveStatus.style.display = 'block';
                        approveStatus.style.color = '#c0392b';
                        approveStatus.innerHTML = '<i class="fas fa-exclamation-circle"></i> Terjadi kesalahan. Silakan coba lagi.';
                        showAlert('Terjadi kesalahan', true);
                    });
                });
            }
        });

        // ============================================
        // GENERATE MESSAGE
        // ============================================
        function generateMessage() {
            var nominalSelect = document.getElementById('nominal').value;
            var customNominal = document.getElementById('customNominal').value;
            var tanggalMulai = document.getElementById('tanggalMulai').value;
            var tanggalAkhir = document.getElementById('tanggalAkhir').value;
            var notes = document.getElementById('notes').value;
            var customNotes = document.getElementById('customNotes').value;

            document.getElementById('customNominalContainer').classList.toggle('hidden', nominalSelect !== 'custom');
            document.getElementById('customNotesContainer').classList.toggle('hidden', notes !== 'custom');

            var currentNominal = nominalSelect === 'custom' ? customNominal : nominalSelect;
            
            if (!currentNominal || !tanggalMulai || !tanggalAkhir) {
                document.getElementById('output').innerHTML = '<span class="text-slate-400 italic">Lengkapi data di atas untuk melihat preview...</span>';
                return;
            }

            var endDate = new Date(tanggalAkhir);
            if (isNaN(endDate.getTime())) return;

            if (endDate < new Date(tanggalMulai)) {
                document.getElementById('output').innerHTML = '<span class="text-red-500 font-semibold italic">Tanggal selesai harus lebih besar dari tanggal mulai</span>';
                return;
            }

            var nextBillingDate = new Date(endDate);
            nextBillingDate.setDate(nextBillingDate.getDate() + 1);
            var formattedNextBilling = formatTanggalIndonesia(nextBillingDate);

            var activeNote = notes === 'custom' ? customNotes : (notes !== '-' ? notes : '');
            
            var message = 'Halo Kak ' + namaPenghuni + '\n\n';
            message += 'Bukti pembayaran sebesar ' + formatMataUang(currentNominal) + ' sudah admin terima.\n';
            message += 'Sewa Kamar No. ' + nomorKamarDefault + ' periode ' + formatTanggalIndonesia(tanggalMulai) + ' - ' + formatTanggalIndonesia(tanggalAkhir) + ' (malam).\n\n';
            message += 'Tagihan selanjutnya dibayarkan pada ' + formattedNextBilling + ' atau sebelumnya.\n\n';
            
            if (activeNote) {
                message += activeNote + '\n\n';
            }

            message += 'Pertanyaan seputar kos, hubungi admin di nomor ini atau di 083838643003\n\n';
            message += 'Perjanjian & Peraturan Kost:\nhttps://s.id/perjanjiankostanggrek\n\n';
            message += 'Terima kasih Kak ' + namaPenghuni;

            document.getElementById('output').innerHTML = message.replace(/\n/g, '<br>');
        }

        function handleCopy() {
            var outputDiv = document.getElementById('output');
            var text = outputDiv.innerText || outputDiv.textContent;
            
            if (text.includes('Lengkapi data') || text.includes('Tanggal selesai harus lebih besar')) return;

            navigator.clipboard.writeText(text).then(function() {
                showNotification();
                showAlert('Pesan berhasil disalin!');
            }).catch(function() {
                showAlert('Gagal menyalin pesan', true);
            });
        }

        function showNotification() {
            var notification = document.getElementById('notification');
            notification.style.display = 'block';
            setTimeout(function() { notification.style.display = 'none'; }, 3000);
        }

        function showAlert(message, isError) {
            isError = isError || false;
            var alertContainer = document.getElementById('alertContainer');
            var alertDiv = document.createElement('div');
            alertDiv.className = isError ? 'alert-error' : 'alert-success';
            alertDiv.innerHTML = (isError ? '' : '') + message;
            alertContainer.appendChild(alertDiv);
            
            setTimeout(function() {
                alertDiv.style.transition = "opacity 0.6s ease";
                alertDiv.style.opacity = "0";
                setTimeout(function() { alertDiv.remove(); }, 600);
            }, 3000);
        }

        document.querySelectorAll('.btn-copy').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var textToCopy = this.getAttribute('data-copy');
                if (textToCopy) {
                    navigator.clipboard.writeText(textToCopy).then(function() {
                        var originalHtml = btn.innerHTML;
                        btn.innerHTML = '<i class="fas fa-check"></i> Tersalin';
                        setTimeout(function() { btn.innerHTML = originalHtml; }, 2000);
                        showAlert('Nomor telepon disalin');
                    });
                }
            });
        });

        var btnHapusKtp = document.getElementById('btnHapusKtp');
        var loadingOverlay = document.getElementById('loadingOverlay');
        
        if (btnHapusKtp) {
            btnHapusKtp.addEventListener('click', function() {
                if (confirm('Apakah Anda yakin ingin menghapus foto KTP ini?')) {
                    loadingOverlay.style.display = 'flex';
                    
                    fetch(window.location.href, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({ 'action': 'hapus_ktp' })
                    })
                    .then(function(response) { return response.json(); })
                    .then(function(data) {
                        loadingOverlay.style.display = 'none';
                        showAlert(data.message, !data.success);
                        if (data.success) setTimeout(function() { window.location.reload(); }, 1500);
                    })
                    .catch(function(error) {
                        loadingOverlay.style.display = 'none';
                        showAlert('Terjadi kesalahan', true);
                    });
                }
            });
        }

        var btnResetPin = document.getElementById('btnResetPin');
        
        if (btnResetPin) {
            btnResetPin.addEventListener('click', function() {
                if (confirm('PERINGATAN! Reset PIN menjadi 123456?')) {
                    loadingOverlay.style.display = 'flex';
                    
                    fetch(window.location.href, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({ 'action': 'reset_pin', 'id_kost': idKost })
                    })
                    .then(function(response) { return response.json(); })
                    .then(function(data) {
                        loadingOverlay.style.display = 'none';
                        showAlert(data.message, !data.success);
                        if (data.success) {
                            var pinElement = document.querySelector('.data-value i.fa-lock');
                            if (pinElement && pinElement.parentElement) {
                                pinElement.parentElement.innerHTML = '<i class="fas fa-lock"></i> 123456 (sudah direset)';
                            }
                        }
                    })
                    .catch(function(error) {
                        loadingOverlay.style.display = 'none';
                        showAlert('Terjadi kesalahan', true);
                    });
                }
            });
        }

        var editMasaSewaBtn = document.getElementById('editMasaSewaBtn');
        var masaSewaValue = document.getElementById('masaSewaValue');
        var masaSewaEditForm = document.getElementById('masaSewaEditForm');
        var masaSewaInput = document.getElementById('masaSewaInput');
        var saveMasaSewaBtn = document.getElementById('saveMasaSewaBtn');
        var cancelMasaSewaBtn = document.getElementById('cancelMasaSewaBtn');

        if (editMasaSewaBtn) {
            editMasaSewaBtn.addEventListener('click', function() {
                masaSewaValue.style.display = 'none';
                editMasaSewaBtn.style.display = 'none';
                masaSewaEditForm.style.display = 'flex';
                masaSewaEditForm.style.gap = '8px';
                masaSewaEditForm.style.flexWrap = 'wrap';
            });
        }

        if (cancelMasaSewaBtn) {
            cancelMasaSewaBtn.addEventListener('click', function() {
                masaSewaValue.style.display = 'inline';
                editMasaSewaBtn.style.display = 'inline-flex';
                masaSewaEditForm.style.display = 'none';
            });
        }

        if (saveMasaSewaBtn) {
            saveMasaSewaBtn.addEventListener('click', function() {
                var newDate = masaSewaInput.value;
                if (!newDate) {
                    showAlert('Pilih tanggal terlebih dahulu', true);
                    return;
                }

                loadingOverlay.style.display = 'flex';

                fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        'action': 'update_masa_sewa',
                        'id_kost': idKost,
                        'tgl_berakhir': newDate
                    })
                })
                .then(function(response) { return response.json(); })
                .then(function(data) {
                    loadingOverlay.style.display = 'none';
                    if (data.success) {
                        var masaSewaHtml = formatMasaSewaWithCountdown(data.tgl_berakhir);
                        masaSewaValue.innerHTML = masaSewaHtml;
                        
                        var jatuhTempoHtml = formatJatuhTempoFromDate(data.tgl_berakhir);
                        document.getElementById('jatuhTempoValue').innerHTML = '<span style="color: #4a6b5f;">' + jatuhTempoHtml + '</span>';
                        
                        var newEndDate = new Date(data.tgl_berakhir);
                        var jatuhTempo = new Date(newEndDate);
                        jatuhTempo.setDate(jatuhTempo.getDate() + 1);
                        var year = jatuhTempo.getFullYear();
                        var month = String(jatuhTempo.getMonth() + 1).padStart(2, '0');
                        var day = String(jatuhTempo.getDate()).padStart(2, '0');
                        var startDateStr = year + '-' + month + '-' + day;
                        document.getElementById('tanggalMulai').value = startDateStr;
                        jatuhTempoDate = startDateStr;
                        
                        var endDate = calculateEndDate(startDateStr);
                        if (endDate) {
                            var endYear = endDate.getFullYear();
                            var endMonth = String(endDate.getMonth() + 1).padStart(2, '0');
                            var endDay = String(endDate.getDate()).padStart(2, '0');
                            document.getElementById('tanggalAkhir').value = endYear + '-' + endMonth + '-' + endDay;
                        }
                        
                        generateMessage();
                        
                        masaSewaValue.style.display = 'inline';
                        editMasaSewaBtn.style.display = 'inline-flex';
                        masaSewaEditForm.style.display = 'none';
                        
                        showAlert(data.message);
                    } else {
                        showAlert(data.message, true);
                        masaSewaValue.style.display = 'inline';
                        editMasaSewaBtn.style.display = 'inline-flex';
                        masaSewaEditForm.style.display = 'none';
                    }
                })
                .catch(function(error) {
                    loadingOverlay.style.display = 'none';
                    showAlert('Terjadi kesalahan', true);
                    masaSewaValue.style.display = 'inline';
                    editMasaSewaBtn.style.display = 'inline-flex';
                    masaSewaEditForm.style.display = 'none';
                });
            });
        }

        window.onload = function() {
            if (jatuhTempoDate) {
                document.getElementById('tanggalMulai').value = jatuhTempoDate;
                
                var endDate = calculateEndDate(jatuhTempoDate);
                if (endDate) {
                    var year = endDate.getFullYear();
                    var month = String(endDate.getMonth() + 1).padStart(2, '0');
                    var day = String(endDate.getDate()).padStart(2, '0');
                    document.getElementById('tanggalAkhir').value = year + '-' + month + '-' + day;
                }
            } else {
                var today = new Date();
                document.getElementById('tanggalMulai').valueAsDate = today;
                var endDate = calculateEndDate(today);
                if (endDate) {
                    document.getElementById('tanggalAkhir').valueAsDate = endDate;
                }
            }
            
            document.getElementById('tanggalMulai').addEventListener('change', function() {
                var startDate = this.value;
                if (startDate) {
                    var endDate = calculateEndDate(startDate);
                    if (endDate) {
                        var year = endDate.getFullYear();
                        var month = String(endDate.getMonth() + 1).padStart(2, '0');
                        var day = String(endDate.getDate()).padStart(2, '0');
                        document.getElementById('tanggalAkhir').value = year + '-' + month + '-' + day;
                        generateMessage();
                    }
                }
            });
            
            var inputs = document.querySelectorAll('#nominal, #customNominal, #tanggalMulai, #tanggalAkhir, #notes, #customNotes');
            inputs.forEach(function(input) {
                input.addEventListener('input', generateMessage);
                if (input.tagName === 'SELECT') input.addEventListener('change', generateMessage);
            });

            generateMessage();
        };
    </script>
</body>
</html>