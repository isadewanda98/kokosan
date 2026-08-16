<?php
// File: admin/data-penghuni.php
// Menampilkan daftar penghuni: AKTIF di atas, NONAKTIF di bawah (bisa show/hide)
// Kamar 7-9 diberi highlight warna berbeda

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/apps-script.php';

if (!isset($_SESSION['admin'])) {
    header('Location: ../login/');
    exit();
}

$db = new KosDatabase();
$semuaPenghuni = $db->getAllPenghuni();

function formatDate($dateString, $format = 'd/m/Y') {
    if (empty($dateString) || $dateString === '0000-00-00') return '-';
    $timestamp = strtotime($dateString);
    return $timestamp ? date($format, $timestamp) : '-';
}

function getCountdownInfo($tglBerakhir) {
    if (empty($tglBerakhir) || $tglBerakhir === '0000-00-00') {
        return ['class' => '', 'text' => ''];
    }
    
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    $endDate = new DateTime($tglBerakhir);
    $endDate->setTime(0, 0, 0);
    
    $interval = $today->diff($endDate);
    $daysLeft = $interval->days;
    
    if ($endDate < $today) {
        $daysOver = $today->diff($endDate)->days;
        return ['class' => 'countdown-over', 'text' => 'Berakhir ' . $daysOver . ' hari lalu'];
    } elseif ($daysLeft == 0) {
        return ['class' => 'countdown-today', 'text' => 'BERAKHIR HARI INI'];
    } elseif ($daysLeft <= 3) {
        return ['class' => 'countdown-soon', 'text' => $daysLeft . ' hari lagi'];
    } else {
        return ['class' => 'countdown-safe', 'text' => $daysLeft . ' hari lagi'];
    }
}

function formatMasaSewa($tglBerakhir) {
    if (empty($tglBerakhir) || $tglBerakhir === '0000-00-00') return '-';
    
    $timestamp = strtotime($tglBerakhir);
    if (!$timestamp) return '-';
    
    $hari = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    $bulan = array('Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    
    $namaHari = $hari[date('w', $timestamp)];
    $tanggal = date('j', $timestamp);
    $namaBulan = $bulan[date('n', $timestamp) - 1];
    $tahun = date('Y', $timestamp);
    
    return $namaHari . ', ' . $tanggal . ' ' . $namaBulan . ' ' . $tahun;
}

function normalizePhone($phone) {
    if (empty($phone)) return '';
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 2) == '62') {
        $phone = '0' . substr($phone, 2);
    }
    return $phone;
}

// ============================================
// HANDLE DELETE REQUEST (AJAX)
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'delete') {
    $id_kost = $_POST['id_kost'] ?? '';
    $foto_ktp = $_POST['foto_ktp'] ?? '';
    
    $response = ['success' => false, 'message' => ''];
    
    if (!empty($id_kost)) {
        try {
            if (!empty($foto_ktp) && $foto_ktp != '') {
                $filePath = dirname(__DIR__) . '/uploads/ktp/' . $foto_ktp;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
            
            $query = "DELETE FROM penghuni WHERE id_kost = ?";
            $stmt = $pdo->prepare($query);
            $result = $stmt->execute([$id_kost]);
            
            if ($result && $stmt->rowCount() > 0) {
                $response['success'] = true;
                $response['message'] = 'Data berhasil dihapus';
            } else {
                $response['message'] = 'Data tidak ditemukan: ' . $id_kost;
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
// HANDLE UPDATE STATUS REQUEST (AJAX)
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $id_kost = $_POST['id_kost'] ?? '';
    $new_status = $_POST['status'] ?? '';
    
    $response = ['success' => false, 'message' => ''];
    
    if (!empty($id_kost) && !empty($new_status)) {
        try {
            $query = "UPDATE penghuni SET status = ? WHERE id_kost = ?";
            $stmt = $pdo->prepare($query);
            $result = $stmt->execute([$new_status, $id_kost]);
            
            if ($result) {
                $response['success'] = true;
                $response['message'] = 'Status berhasil diubah menjadi ' . $new_status;
            } else {
                $response['message'] = 'Gagal mengubah status';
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
// PISAHKAN DATA AKTIF DAN NONAKTIF
// ============================================
$dataAktif = [];
$dataNonaktif = [];

foreach ($semuaPenghuni as $p) {
    $status = strtolower($p['status'] ?? '');
    if ($status === 'aktif') {
        $dataAktif[] = $p;
    } else {
        $dataNonaktif[] = $p;
    }
}

// Sorting berdasarkan nomor kamar
function sortPenghuni($a, $b) {
    return intval($a['no_kamar'] ?? 0) - intval($b['no_kamar'] ?? 0);
}
usort($dataAktif, 'sortPenghuni');
usort($dataNonaktif, 'sortPenghuni');

$totalAktif = count($dataAktif);
$totalNonaktif = count($dataNonaktif);
$total = $totalAktif + $totalNonaktif;

// ============================================
// PAGINATION
// ============================================
$limit = 15;

// Pagination untuk Aktif
$pageAktif = isset($_GET['page_aktif']) ? (int)$_GET['page_aktif'] : 1;
$pageAktif = max(1, $pageAktif);
$offsetAktif = ($pageAktif - 1) * $limit;
$dataAktifPaginated = array_slice($dataAktif, $offsetAktif, $limit);
$totalPagesAktif = ceil($totalAktif / $limit);

// Pagination untuk Nonaktif
$pageNonaktif = isset($_GET['page_nonaktif']) ? (int)$_GET['page_nonaktif'] : 1;
$pageNonaktif = max(1, $pageNonaktif);
$offsetNonaktif = ($pageNonaktif - 1) * $limit;
$dataNonaktifPaginated = array_slice($dataNonaktif, $offsetNonaktif, $limit);
$totalPagesNonaktif = ceil($totalNonaktif / $limit);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penghuni - Kost Anggrek</title>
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
            padding: 24px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Header */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .btn-outline {
            text-decoration: none;
            color: #2b3d3b;
            font-size: 13px;
            font-weight: 500;
            padding: 8px 16px;
            background: white;
            border: 1px solid #e0d8d0;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        
        .btn-outline:hover {
            border-color: #2b3d3b;
            background: #faf9f7;
        }
        
        h1 {
            font-size: 22px;
            font-weight: 700;
            color: #2b3d3b;
        }
        
        /* Stats Cards */
        .stats {
            display: flex;
            gap: 16px;
            margin-bottom: 28px;
            flex-wrap: wrap;
        }
        
        .stat-card {
            background: white;
            padding: 16px 24px;
            border-radius: 12px;
            border: 1px solid #e0d8d0;
            text-align: center;
            min-width: 120px;
        }
        
        .stat-label {
            font-size: 11px;
            color: #8a7e72;
            font-weight: 600;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-number {
            font-size: 26px;
            font-weight: 700;
            color: #2b3d3b;
        }
        
        /* Section Header */
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 28px 0 16px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #e0d8d0;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .section-header-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-header-left h2 {
            font-size: 17px;
            font-weight: 600;
            color: #2b3d3b;
        }
        
        .section-badge {
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .section-badge.aktif {
            background: #e1ede7;
            color: #2e604a;
        }
        
        .section-badge.nonaktif {
            background: #fdf3ef;
            color: #c0392b;
        }
        
        .toggle-hide-btn {
            background: none;
            border: 1px solid #e0d8d0;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
            color: #8a7e72;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .toggle-hide-btn:hover {
            background: #f0ece8;
            color: #2b3d3b;
        }
        
        /* Table */
        .table-wrapper {
            background: white;
            border-radius: 12px;
            border: 1px solid #e0d8d0;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }
        
        th {
            background: #faf9f7;
            padding: 12px 14px;
            font-size: 11px;
            font-weight: 700;
            color: #2b3d3b;
            border-bottom: 1px solid #e0d8d0;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        td {
            padding: 12px 14px;
            border-bottom: 1px solid #f0ece8;
            vertical-align: middle;
            font-size: 13px;
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        tr:hover {
            background: #fdfcfb;
        }
        
        /* Highlight untuk kamar 7-9 */
        tr.kamar-area2 {
            background: #fef8f0;
        }
        
        tr.kamar-area2:hover {
            background: #fdf3e6;
        }
        
        .td-no {
            width: 45px;
            text-align: center;
            font-weight: 500;
            color: #8a7e72;
            font-size: 12px;
        }
        
        .td-id {
            font-family: monospace;
            font-size: 11px;
            color: #9e5033;
            font-weight: 500;
        }
        
        .td-kamar {
            font-weight: 600;
            width: 70px;
        }
        
        /* Highlight nomor kamar area 2 */
        .td-kamar-area2 {
            color: #9e5033;
            font-weight: 700;
        }
        
        /* Toggle Switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 22px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.3s;
            border-radius: 22px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.3s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: #2e604a;
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(22px);
        }
        
        .status-label {
            margin-left: 8px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .status-label.aktif {
            color: #2e604a;
        }
        
        .status-label.nonaktif {
            color: #c0392b;
        }
        
        .nama-link {
            color: #2b3d3b;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
        }
        
        .nama-link:hover {
            color: #9e5033;
            text-decoration: underline;
        }
        
        /* Masa Sewa styling */
        .masa-sewa-date {
            font-weight: 500;
            font-size: 12px;
        }
        
        .masa-sewa-countdown {
            font-size: 10px;
            margin-top: 3px;
        }
        
        .countdown-safe {
            color: #2e604a;
        }
        
        .countdown-soon {
            color: #e67e22;
            font-weight: 500;
        }
        
        .countdown-today {
            color: #e67e22;
            font-weight: 700;
        }
        
        .countdown-over {
            color: #c0392b;
            font-weight: 500;
        }
        
        .btn-action {
            padding: 5px 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-edit {
            background: #f4f1ec;
            color: #2b3d3b;
            border: 1px solid #e0d8d0;
        }
        
        .btn-delete {
            background: #fee2e2;
            color: #c0392b;
            border: 1px solid #fecaca;
        }
        
        .btn-delete:hover {
            background: #c0392b;
            color: white;
        }
        
        .btn-wa {
            background: #25D366;
            color: white;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 10px;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-wa i {
            margin-right: 4px;
        }
        
        .btn-copy {
            background: #eef2ff;
            color: #2b3d3b;
            padding: 4px 7px;
            border-radius: 5px;
            font-size: 10px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        
        .btn-copy:hover {
            background: #e0e7ff;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 24px;
            color: #8a7e72;
        }
        
        .empty-state i {
            font-size: 36px;
            margin-bottom: 10px;
            opacity: 0.4;
        }
        
        .action-cell {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        
        .td-subtext {
            color: #8a7e72;
            font-size: 10px;
            margin-top: 3px;
        }
        
        .contact-group {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            padding: 12px 16px;
            background: #faf9f7;
            border-top: 1px solid #e0d8d0;
            flex-wrap: wrap;
        }
        
        .pagination a, .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s;
        }
        
        .pagination a {
            background: white;
            color: #2b3d3b;
            border: 1px solid #e0d8d0;
        }
        
        .pagination a:hover {
            background: #2b3d3b;
            color: white;
            border-color: #2b3d3b;
        }
        
        .pagination .active {
            background: #2b3d3b;
            color: white;
            border-color: #2b3d3b;
        }
        
        .pagination .disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.4);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #9e5033;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            background: white;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .toast-notification {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #2e604a;
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 500;
            font-size: 13px;
            z-index: 10000;
            animation: slideIn 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .toast-notification.error {
            background: #c0392b;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .status-cell {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .nonaktif-section {
            transition: all 0.3s ease;
        }
        
        .nonaktif-section.hidden {
            display: none;
        }
        
        .meta-footer {
            text-align: right;
            font-size: 11px;
            color: #8a7e72;
            margin-top: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        
        <div id="loadingOverlay" class="loading-overlay">
            <div class="loading-spinner"></div>
        </div>
        
        <div class="header">
            <div class="header-left">
                <a href="dashboard.php" class="btn-outline">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <h1>Data Penghuni</h1>
            </div>
            <div>
                <a href="data-penghuni.php" class="btn-outline">
                    <i class="fas fa-sync-alt"></i> Refresh
                </a>
            </div>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-label">Total</div>
                <div class="stat-number"><?= $total ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Aktif</div>
                <div class="stat-number"><?= $totalAktif ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Nonaktif</div>
                <div class="stat-number"><?= $totalNonaktif ?></div>
            </div>
        </div>
        
        <!-- ============================================ -->
        <!-- SECTION PENGHUNI AKTIF -->
        <!-- ============================================ -->
        <div class="section-header">
            <div class="section-header-left">
                <i class="fas fa-user-check" style="color: #2e604a; font-size: 16px;"></i>
                <h2>Penghuni Aktif</h2>
                <span class="section-badge aktif"><?= $totalAktif ?> Orang</span>
            </div>
        </div>
        
        <div class="table-wrapper">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ID Kost</th>
                            <th>No Kamar</th>
                            <th>Nama Penghuni</th>
                            <th>Kontak</th>
                            <th>Masa Sewa Aktif Sampai</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dataAktifPaginated)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="fas fa-user-friends"></i>
                                        <p>Tidak ada penghuni aktif</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $startNumber = $offsetAktif + 1;
                            foreach ($dataAktifPaginated as $index => $p): 
                                $nomorWA = $p['nomor_telepon'] ?? '';
                                $nomorWAclean = normalizePhone($nomorWA);
                                $id_kost = $p['id_kost'] ?? '';
                                $fotoKtp = $p['foto_ktp'] ?? '';
                                $noUrut = $startNumber + $index;
                                $currentStatus = strtolower($p['status'] ?? 'aktif');
                                $masaSewaDate = formatMasaSewa($p['tgl_berakhir'] ?? '');
                                $countdown = getCountdownInfo($p['tgl_berakhir'] ?? '');
                                $noKamar = intval($p['no_kamar'] ?? 0);
                                $isArea2 = ($noKamar >= 7 && $noKamar <= 9);
                                $rowClass = $isArea2 ? 'kamar-area2' : '';
                                $kamarClass = $isArea2 ? 'td-kamar-area2' : '';
                            ?>
                                <tr data-id="<?= htmlspecialchars($id_kost) ?>" class="<?= $rowClass ?>">
                                    <td class="td-no"><?= $noUrut ?></td>
                                    <td class="td-id"><?= htmlspecialchars($id_kost) ?></td>
                                    <td class="td-kamar <?= $kamarClass ?>"><?= htmlspecialchars($p['no_kamar'] ?? '-') ?></td>
                                    <td>
                                        <a href="detail-penghuni.php?wa=<?= urlencode($nomorWAclean) ?>" class="nama-link">
                                            <?= htmlspecialchars($p['nama_lengkap'] ?? '-') ?>
                                        </a>
                                        <div class="td-subtext"><?= htmlspecialchars($p['jenis_kelamin'] ?? '') ?></div>
                                    </td>
                                    <td>
                                        <div class="contact-group">
                                            <span><?= htmlspecialchars($nomorWA) ?></span>
                                            <?php if (!empty($nomorWA)): ?>
                                                <button class="btn-copy" data-copy="<?= htmlspecialchars($nomorWA) ?>" title="Salin nomor">
                                                    <i class="fas fa-copy"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($nomorWAclean)): ?>
                                            <div style="margin-top: 4px;">
                                                <a href="https://wa.me/62<?= substr($nomorWAclean, 1) ?>" target="_blank" class="btn-wa">
                                                    <i class="fab fa-whatsapp"></i> Chat
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="masa-sewa-date"><?= $masaSewaDate ?></div>
                                        <?php if ($countdown['text']): ?>
                                            <div class="masa-sewa-countdown <?= $countdown['class'] ?>">
                                                <?= $countdown['text'] ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="status-cell">
                                            <label class="toggle-switch">
                                                <input type="checkbox" class="status-toggle" data-id="<?= htmlspecialchars($id_kost) ?>" <?= $currentStatus === 'aktif' ? 'checked' : '' ?>>
                                                <span class="toggle-slider"></span>
                                            </label>
                                            <span class="status-label aktif" id="status-label-<?= htmlspecialchars($id_kost) ?>">
                                                Aktif
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-cell">
                                            <a href="edit-penghuni.php?wa=<?= urlencode($nomorWAclean) ?>" class="btn-action btn-edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn-action btn-delete" 
                                                data-id="<?= htmlspecialchars($id_kost) ?>" 
                                                data-foto="<?= htmlspecialchars($fotoKtp) ?>" 
                                                data-nama="<?= htmlspecialchars($p['nama_lengkap'] ?? '') ?>">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPagesAktif > 1): ?>
            <div class="pagination">
                <?php if ($pageAktif > 1): ?>
                    <a href="?page_aktif=<?= $pageAktif - 1 ?>&page_nonaktif=<?= $pageNonaktif ?>">
                        <i class="fas fa-chevron-left"></i> Prev
                    </a>
                <?php else: ?>
                    <span class="disabled"><i class="fas fa-chevron-left"></i> Prev</span>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $totalPagesAktif; $i++): ?>
                    <?php if ($i == $pageAktif): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page_aktif=<?= $i ?>&page_nonaktif=<?= $pageNonaktif ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($pageAktif < $totalPagesAktif): ?>
                    <a href="?page_aktif=<?= $pageAktif + 1 ?>&page_nonaktif=<?= $pageNonaktif ?>">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="disabled">Next <i class="fas fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- ============================================ -->
        <!-- SECTION PENGHUNI NONAKTIF (SHOW/HIDE DI PALING BAWAH) -->
        <!-- ============================================ -->
        <div class="section-header" id="nonaktifHeader">
            <div class="section-header-left">
                <i class="fas fa-user-slash" style="color: #c0392b; font-size: 16px;"></i>
                <h2>Penghuni Nonaktif</h2>
                <span class="section-badge nonaktif"><?= $totalNonaktif ?> Orang</span>
            </div>
            <button class="toggle-hide-btn" id="toggleNonaktifBtn">
                <i class="fas fa-eye-slash"></i> Sembunyikan
            </button>
        </div>
        
        <div id="nonaktifSection" class="nonaktif-section">
            <div class="table-wrapper">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>ID Kost</th>
                                <th>No Kamar</th>
                                <th>Nama Penghuni</th>
                                <th>Kontak</th>
                                <th>Masa Sewa Aktif Sampai</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dataNonaktifPaginated)): ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <i class="fas fa-user-friends"></i>
                                            <p>Tidak ada penghuni nonaktif</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $startNumber = $offsetNonaktif + 1;
                                foreach ($dataNonaktifPaginated as $index => $p): 
                                    $nomorWA = $p['nomor_telepon'] ?? '';
                                    $nomorWAclean = normalizePhone($nomorWA);
                                    $id_kost = $p['id_kost'] ?? '';
                                    $fotoKtp = $p['foto_ktp'] ?? '';
                                    $noUrut = $startNumber + $index;
                                    $currentStatus = strtolower($p['status'] ?? 'nonaktif');
                                    $masaSewaDate = formatMasaSewa($p['tgl_berakhir'] ?? '');
                                    $countdown = getCountdownInfo($p['tgl_berakhir'] ?? '');
                                    $noKamar = intval($p['no_kamar'] ?? 0);
                                    $isArea2 = ($noKamar >= 7 && $noKamar <= 9);
                                    $rowClass = $isArea2 ? 'kamar-area2' : '';
                                    $kamarClass = $isArea2 ? 'td-kamar-area2' : '';
                                ?>
                                    <tr data-id="<?= htmlspecialchars($id_kost) ?>" class="<?= $rowClass ?>">
                                        <td class="td-no"><?= $noUrut ?></td>
                                        <td class="td-id"><?= htmlspecialchars($id_kost) ?></td>
                                        <td class="td-kamar <?= $kamarClass ?>"><?= htmlspecialchars($p['no_kamar'] ?? '-') ?></td>
                                        <td>
                                            <a href="detail-penghuni.php?wa=<?= urlencode($nomorWAclean) ?>" class="nama-link">
                                                <?= htmlspecialchars($p['nama_lengkap'] ?? '-') ?>
                                            </a>
                                            <div class="td-subtext"><?= htmlspecialchars($p['jenis_kelamin'] ?? '') ?></div>
                                        </td>
                                        <td>
                                            <div class="contact-group">
                                                <span><?= htmlspecialchars($nomorWA) ?></span>
                                                <?php if (!empty($nomorWA)): ?>
                                                    <button class="btn-copy" data-copy="<?= htmlspecialchars($nomorWA) ?>" title="Salin nomor">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($nomorWAclean)): ?>
                                                <div style="margin-top: 4px;">
                                                    <a href="https://wa.me/62<?= substr($nomorWAclean, 1) ?>" target="_blank" class="btn-wa">
                                                        <i class="fab fa-whatsapp"></i> Chat
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="masa-sewa-date"><?= $masaSewaDate ?></div>
                                            <?php if ($countdown['text']): ?>
                                                <div class="masa-sewa-countdown <?= $countdown['class'] ?>">
                                                    <?= $countdown['text'] ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="status-cell">
                                                <label class="toggle-switch">
                                                    <input type="checkbox" class="status-toggle" data-id="<?= htmlspecialchars($id_kost) ?>" <?= $currentStatus === 'aktif' ? 'checked' : '' ?>>
                                                    <span class="toggle-slider"></span>
                                                </label>
                                                <span class="status-label nonaktif" id="status-label-<?= htmlspecialchars($id_kost) ?>">
                                                    Nonaktif
                                                </span>
                                            </div>
                                        </td>
                                        <td class="action-cell">
                                            <a href="edit-penghuni.php?wa=<?= urlencode($nomorWAclean) ?>" class="btn-action btn-edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn-action btn-delete" 
                                                data-id="<?= htmlspecialchars($id_kost) ?>" 
                                                data-foto="<?= htmlspecialchars($fotoKtp) ?>" 
                                                data-nama="<?= htmlspecialchars($p['nama_lengkap'] ?? '') ?>">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($totalPagesNonaktif > 1): ?>
                <div class="pagination">
                    <?php if ($pageNonaktif > 1): ?>
                        <a href="?page_aktif=<?= $pageAktif ?>&page_nonaktif=<?= $pageNonaktif - 1 ?>">
                            <i class="fas fa-chevron-left"></i> Prev
                        </a>
                    <?php else: ?>
                        <span class="disabled"><i class="fas fa-chevron-left"></i> Prev</span>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPagesNonaktif; $i++): ?>
                        <?php if ($i == $pageNonaktif): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page_aktif=<?= $pageAktif ?>&page_nonaktif=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pageNonaktif < $totalPagesNonaktif): ?>
                        <a href="?page_aktif=<?= $pageAktif ?>&page_nonaktif=<?= $pageNonaktif + 1 ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="disabled">Next <i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="meta-footer">
            Total <?= $total ?> data penghuni
            <?php if ($totalAktif > $limit): ?>
                | Halaman <?= $pageAktif ?> dari <?= $totalPagesAktif ?> (Aktif)
            <?php endif; ?>
            <?php if ($totalNonaktif > $limit): ?>
                | Halaman <?= $pageNonaktif ?> dari <?= $totalPagesNonaktif ?> (Nonaktif)
            <?php endif; ?>
        </div>
        
    </div>

    <script>
        // Show/Hide Nonaktif Section
        const nonaktifSection = document.getElementById('nonaktifSection');
        const toggleBtn = document.getElementById('toggleNonaktifBtn');
        
        const isNonaktifHidden = localStorage.getItem('nonaktifHidden') === 'true';
        
        if (isNonaktifHidden) {
            nonaktifSection.classList.add('hidden');
            toggleBtn.innerHTML = '<i class="fas fa-eye"></i> Tampilkan';
        }
        
        toggleBtn.addEventListener('click', function() {
            const isHidden = nonaktifSection.classList.contains('hidden');
            
            if (isHidden) {
                nonaktifSection.classList.remove('hidden');
                toggleBtn.innerHTML = '<i class="fas fa-eye-slash"></i> Sembunyikan';
                localStorage.setItem('nonaktifHidden', 'false');
            } else {
                nonaktifSection.classList.add('hidden');
                toggleBtn.innerHTML = '<i class="fas fa-eye"></i> Tampilkan';
                localStorage.setItem('nonaktifHidden', 'true');
            }
        });
        
        function showToast(message, isError = false) {
            const toast = document.createElement('div');
            toast.className = 'toast-notification' + (isError ? ' error' : '');
            toast.innerHTML = '<i class="' + (isError ? 'fas fa-exclamation-triangle' : 'fas fa-check-circle') + '"></i> ' + message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
        
        function copyToClipboard(text, buttonElement) {
            navigator.clipboard.writeText(text).then(() => {
                const originalHtml = buttonElement.innerHTML;
                buttonElement.innerHTML = '<i class="fas fa-check"></i>';
                buttonElement.style.background = '#e0e7ff';
                
                setTimeout(() => {
                    buttonElement.innerHTML = originalHtml;
                    buttonElement.style.background = '';
                }, 2000);
                
                showToast('Nomor telepon disalin');
            }).catch(err => {
                showToast('Gagal menyalin nomor', true);
            });
        }
        
        function updateStatus(id_kost, newStatus, toggleElement) {
            document.getElementById('loadingOverlay').style.display = 'flex';
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({
                    'action': 'update_status',
                    'id_kost': id_kost,
                    'status': newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    showToast(data.message, true);
                    toggleElement.checked = !toggleElement.checked;
                    document.getElementById('loadingOverlay').style.display = 'none';
                }
            })
            .catch(error => {
                showToast('Terjadi kesalahan', true);
                toggleElement.checked = !toggleElement.checked;
                document.getElementById('loadingOverlay').style.display = 'none';
            });
        }
        
        document.querySelectorAll('.status-toggle').forEach(toggle => {
            toggle.addEventListener('change', function(e) {
                const id_kost = this.getAttribute('data-id');
                const isChecked = this.checked;
                const newStatus = isChecked ? 'Aktif' : 'Nonaktif';
                const labelSpan = document.getElementById('status-label-' + id_kost);
                
                if (labelSpan) {
                    labelSpan.innerHTML = isChecked ? 'Aktif' : 'Nonaktif';
                    labelSpan.className = isChecked ? 'status-label aktif' : 'status-label nonaktif';
                }
                
                updateStatus(id_kost, newStatus, this);
            });
        });
        
        document.querySelectorAll('.btn-copy').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const textToCopy = this.getAttribute('data-copy');
                if (textToCopy) {
                    copyToClipboard(textToCopy, this);
                }
            });
        });
        
        function deletePenghuni(id_kost, fotoKtp, nama) {
            if (confirm(`Hapus data "${nama}"?`)) {
                document.getElementById('loadingOverlay').style.display = 'flex';
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        'action': 'delete',
                        'id_kost': id_kost,
                        'foto_ktp': fotoKtp
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message);
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    } else {
                        showToast(data.message, true);
                        document.getElementById('loadingOverlay').style.display = 'none';
                    }
                })
                .catch(error => {
                    showToast('Terjadi kesalahan', true);
                    document.getElementById('loadingOverlay').style.display = 'none';
                });
            }
        }
        
        document.querySelectorAll('.btn-delete').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const id_kost = this.getAttribute('data-id');
                const fotoKtp = this.getAttribute('data-foto');
                const nama = this.getAttribute('data-nama');
                deletePenghuni(id_kost, fotoKtp, nama);
            });
        });
    </script>
</body>
</html>