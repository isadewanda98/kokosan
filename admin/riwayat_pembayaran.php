<?php
// File: admin/riwayat_pembayaran.php
// Halaman untuk mengelola riwayat pembayaran perpanjangan sewa

session_start();
require_once dirname(__DIR__) . '/includes/config.php';

// Cek login admin
if (!isset($_SESSION['admin'])) {
    header('Location: ../login/');
    exit();
}

// Ambil data admin
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->execute([$_SESSION['admin']]);
$admin = $stmt->fetch();

// ============================================
// HANDLE EDIT STATUS VIA AJAX
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'edit_status') {
    $response = ['success' => false, 'message' => ''];
    $id = $_POST['id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    $allowed_status = ['pending', 'disetujui'];
    
    if (empty($id) || !in_array($status, $allowed_status)) {
        $response['message'] = 'Data tidak valid';
        echo json_encode($response);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE pembayaran SET status = ? WHERE id = ?");
        $result = $stmt->execute([$status, $id]);
        
        if ($result) {
            $response['success'] = true;
            $response['message'] = 'Status berhasil diperbarui';
        } else {
            $response['message'] = 'Gagal memperbarui status';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// ============================================
// HANDLE HAPUS DATA VIA AJAX
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'hapus_data') {
    $response = ['success' => false, 'message' => ''];
    $id = $_POST['id'] ?? 0;
    
    if (empty($id)) {
        $response['message'] = 'Data tidak valid';
        echo json_encode($response);
        exit;
    }
    
    try {
        // Ambil nama file bukti untuk dihapus
        $stmt = $pdo->prepare("SELECT bukti_image FROM pembayaran WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if ($data && !empty($data['bukti_image'])) {
            $file_path = '../uploads/bukti/' . $data['bukti_image'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM pembayaran WHERE id = ?");
        $result = $stmt->execute([$id]);
        
        if ($result) {
            $response['success'] = true;
            $response['message'] = 'Data berhasil dihapus';
        } else {
            $response['message'] = 'Gagal menghapus data';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// ============================================
// HANDLE EDIT PERIODE VIA AJAX
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'edit_periode') {
    $response = ['success' => false, 'message' => ''];
    $id = $_POST['id'] ?? 0;
    $sewa_mulai_baru = $_POST['sewa_mulai_baru'] ?? '';
    $sewa_selesai_baru = $_POST['sewa_selesai_baru'] ?? '';
    
    if (empty($id) || empty($sewa_mulai_baru) || empty($sewa_selesai_baru)) {
        $response['message'] = 'Data tidak lengkap';
        echo json_encode($response);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE pembayaran SET sewa_mulai_baru = ?, sewa_selesai_baru = ? WHERE id = ?");
        $result = $stmt->execute([$sewa_mulai_baru, $sewa_selesai_baru, $id]);
        
        if ($result) {
            $response['success'] = true;
            $response['message'] = 'Periode berhasil diperbarui';
        } else {
            $response['message'] = 'Gagal memperbarui periode';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// ============================================
// AMBIL SEMUA DATA PEMBAYARAN
// ============================================
$stmt = $pdo->query("
    SELECT 
        p.*, 
        h.nama_lengkap,
        h.no_kamar,
        h.nomor_telepon,
        h.id_kost
    FROM pembayaran p 
    JOIN penghuni h ON p.id_kost = h.id_kost 
    ORDER BY p.id DESC
");
$payments = $stmt->fetchAll();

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

function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-pending">Menunggu Persetujuan</span>',
        'disetujui' => '<span class="badge badge-approved">Lunas</span>'
    ];
    return $badges[$status] ?? '<span class="badge">' . $status . '</span>';
}

function getStatusOptions($current) {
    $options = [
        'pending' => 'Menunggu Persetujuan',
        'disetujui' => 'Lunas'
    ];
    $html = '';
    foreach ($options as $value => $label) {
        $selected = ($value == $current) ? 'selected' : '';
        $html .= '<option value="' . $value . '" ' . $selected . '>' . $label . '</option>';
    }
    return $html;
}

$cacheBuster = time();

// Hitung statistik
$total_pending = 0;
$total_approved = 0;
foreach ($payments as $p) {
    if ($p['status'] == 'pending') $total_pending++;
    elseif ($p['status'] == 'disetujui') $total_approved++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembayaran - Admin Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary: #2b3d3b;
            --accent: #9e5033;
            --bg: #fdfcfb;
            --surface: #ffffff;
            --border: #e5ded6;
            --text-main: #1d2a29;
            --text-muted: #7a7e7c;
            --pending: #e67e22;
            --approved: #27ae60;
            --danger: #c0392b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text-main); padding: 30px 20px; line-height: 1.6; }
        .container { max-width: 1400px; margin: 0 auto; }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 30px;
            padding: 24px 32px;
            background: var(--surface);
            border-radius: 24px;
            border: 1px solid var(--border);
            box-shadow: 0 10px 30px rgba(43, 61, 59, 0.04);
        }
        .header-left h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: var(--primary);
        }
        .header-left p {
            font-size: 14px;
            color: var(--text-muted);
        }
        .header-right {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .header-right .admin-name {
            font-weight: 600;
            color: var(--primary);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover {
            background: #1d2a29;
        }
        .btn-danger {
            background: #fdf3ef;
            color: #d32f2f;
            border: 1px solid #f0cebf;
        }
        .btn-danger:hover {
            background: #d32f2f;
            color: white;
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 8px;
        }
        .btn-success {
            background: var(--approved);
            color: white;
        }
        .btn-success:hover {
            background: #219a52;
        }
        .btn-warning {
            background: var(--pending);
            color: white;
        }
        .btn-warning:hover {
            background: #d35400;
        }
        .btn-outline {
            background: transparent;
            color: var(--text-muted);
            border: 1px solid var(--border);
        }
        .btn-outline:hover {
            background: var(--bg);
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(43, 61, 59, 0.04);
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 16px;
            border-bottom: 2px solid #f9f9f9;
        }
        .card-title::before {
            content: '';
            display: block;
            width: 5px;
            height: 16px;
            background: var(--accent);
            border-radius: 4px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px 20px;
            text-align: center;
        }
        .stat-card .number {
            font-size: 28px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
        }
        .stat-card .label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-card.pending .number { color: var(--pending); }
        .stat-card.approved .number { color: var(--approved); }

        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        th, td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #f9f9f9;
            vertical-align: middle;
        }
        th {
            background: #f9f9f9;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border);
        }
        tr:hover td {
            background: #faf9f7;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-pending {
            background: #fef3e8;
            color: var(--pending);
        }
        .badge-approved {
            background: #e8f4e8;
            color: var(--approved);
        }

        .message {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .action-buttons .btn {
            padding: 4px 10px;
            font-size: 11px;
            border-radius: 6px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .empty-state .icon {
            font-size: 60px;
            color: var(--border);
            margin-bottom: 12px;
        }
        .empty-state h3 {
            font-size: 20px;
            color: var(--text-main);
            margin-bottom: 4px;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 100000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: white;
            border-radius: 24px;
            padding: 32px;
            max-width: 500px;
            width: 90%;
            position: relative;
            animation: modalFadeIn 0.3s ease;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-close {
            position: absolute;
            top: 16px;
            right: 20px;
            font-size: 28px;
            cursor: pointer;
            color: var(--text-muted);
        }
        .modal-close:hover {
            color: var(--accent);
        }
        .modal h3 {
            font-size: 22px;
            color: var(--primary);
            margin-bottom: 16px;
        }
        .modal p {
            color: var(--text-muted);
            margin-bottom: 24px;
        }
        .modal .btn-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .modal .btn-group .btn {
            flex: 1;
            min-width: 100px;
            text-align: center;
            justify-content: center;
        }

        .edit-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .edit-form .form-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .edit-form .form-group label {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-muted);
        }
        .edit-form .form-group input,
        .edit-form .form-group select {
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
        }
        .edit-form .form-group input:focus,
        .edit-form .form-group select:focus {
            outline: none;
            border-color: var(--accent);
        }
        .edit-form .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--accent);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            background: white;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            body { padding: 16px; }
            .header { padding: 20px; flex-direction: column; align-items: stretch; text-align: center; }
            .header-left h1 { font-size: 22px; }
            .header-right { justify-content: center; }
            table { font-size: 12px; }
            th, td { padding: 8px 10px; }
            .action-buttons { flex-direction: column; }
            .action-buttons .btn { width: 100%; justify-content: center; }
            .stats { grid-template-columns: 1fr 1fr; }
            .edit-form .form-row { grid-template-columns: 1fr; }
            .modal .btn-group { flex-direction: column; }
            .modal .btn-group .btn { width: 100%; }
        }
        @media (max-width: 480px) {
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner"></div>
    </div>

    <div class="container">

        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-history"></i> Riwayat Pembayaran</h1>
                <p>Kelola semua data pembayaran perpanjangan sewa</p>
            </div>
            <div class="header-right">
                <span class="admin-name"><i class="fas fa-user-shield"></i> <?= htmlspecialchars($admin['nama_lengkap'] ?? 'Admin') ?></span>
                <a href="dashboard.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Dashboard</a>
                <a href="../logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <div id="alertContainer"></div>

        <div class="stats">
            <div class="stat-card pending">
                <div class="number"><?= $total_pending ?></div>
                <div class="label">Menunggu Persetujuan</div>
            </div>
            <div class="stat-card approved">
                <div class="number"><?= $total_approved ?></div>
                <div class="label">Lunas</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= count($payments) ?></div>
                <div class="label">Total Data</div>
            </div>
        </div>

        <div class="card">
            <div class="card-title">Daftar Semua Pembayaran</div>

            <?php if (count($payments) == 0): ?>
                <div class="empty-state">
                    <div class="icon"><i class="fas fa-inbox"></i></div>
                    <h3>Belum Ada Data</h3>
                    <p>Belum ada data pembayaran perpanjangan sewa.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Penghuni</th>
                                <th>Kamar</th>
                                <th>Periode Baru</th>
                                <th>Upload</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                            <tr id="row-<?= $p['id'] ?>">
                                <td>#<?= $p['id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($p['nama_lengkap']) ?></strong>
                                    <br><small style="color:var(--text-muted);font-size:11px;"><?= $p['nomor_telepon'] ?? '-' ?></small>
                                </td>
                                <td><?= $p['no_kamar'] ?? '-' ?></td>
                                <td style="font-size:12px;">
                                    <?php if ($p['sewa_mulai_baru'] && $p['sewa_selesai_baru']): ?>
                                        <?= date('d-m-Y', strtotime($p['sewa_mulai_baru'])) ?>
                                        <br>s/d
                                        <br><?= date('d-m-Y', strtotime($p['sewa_selesai_baru'])) ?>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12px;">
                                    <?= date('d-m-Y', strtotime($p['diupload_pada'])) ?>
                                    <br><small style="color:var(--text-muted);"><?= date('H:i', strtotime($p['diupload_pada'])) ?></small>
                                    <?php if (!empty($p['bukti_image'])): ?>
                                        <br><a href="../uploads/bukti/<?= $p['bukti_image'] ?>" target="_blank" style="color:var(--accent);font-size:11px;"><i class="fas fa-eye"></i> Lihat</a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span id="badge-<?= $p['id'] ?>">
                                        <?= getStatusBadge($p['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-warning btn-sm" onclick="openEditModal(<?= $p['id'] ?>, '<?= $p['status'] ?>', '<?= $p['sewa_mulai_baru'] ?? '' ?>', '<?= $p['sewa_selesai_baru'] ?? '' ?>')">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $p['id'] ?>)">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- MODAL EDIT -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
            <h3><i class="fas fa-edit"></i> Edit Data Pembayaran</h3>
            <form id="editForm" class="edit-form">
                <input type="hidden" id="edit_id" value="">
                
                <div class="form-group">
                    <label>Status</label>
                    <select id="edit_status">
                        <option value="pending">Menunggu Persetujuan</option>
                        <option value="disetujui">Lunas</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Mulai Periode</label>
                        <input type="date" id="edit_mulai">
                    </div>
                    <div class="form-group">
                        <label>Selesai Periode</label>
                        <input type="date" id="edit_selesai">
                    </div>
                </div>

                <div style="display:flex; gap:12px; margin-top:8px;">
                    <button type="button" class="btn btn-success" onclick="saveEdit()" style="flex:1;justify-content:center;">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-outline" onclick="closeEditModal()" style="flex:1;justify-content:center;">
                        <i class="fas fa-times"></i> Batal
                    </button>
                </div>
                <div id="editStatusMessage" style="margin-top:12px;font-weight:500;display:none;"></div>
            </form>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeDeleteModal()">&times;</span>
            <h3><i class="fas fa-exclamation-triangle" style="color:var(--danger);"></i> Hapus Data?</h3>
            <p>Apakah Anda yakin ingin menghapus data pembayaran ini?<br><br>
            <strong>Perhatian:</strong> Data yang dihapus tidak dapat dikembalikan. File bukti juga akan dihapus.</p>
            <input type="hidden" id="delete_id" value="">
            <div class="btn-group">
                <button onclick="confirmDeleteAction()" class="btn btn-danger" style="flex:1;justify-content:center;">
                    <i class="fas fa-trash"></i> Ya, Hapus
                </button>
                <button onclick="closeDeleteModal()" class="btn btn-outline" style="flex:1;justify-content:center;">
                    <i class="fas fa-times"></i> Batal
                </button>
            </div>
        </div>
    </div>

    <script>
        var loadingOverlay = document.getElementById('loadingOverlay');

        function showAlert(message, isError) {
            isError = isError || false;
            var alertContainer = document.getElementById('alertContainer');
            var alertDiv = document.createElement('div');
            alertDiv.className = isError ? 'message message-error' : 'message message-success';
            alertDiv.innerHTML = (isError ? '' : '') + message;
            alertContainer.appendChild(alertDiv);
            
            setTimeout(function() {
                alertDiv.style.transition = "opacity 0.6s ease";
                alertDiv.style.opacity = "0";
                setTimeout(function() { alertDiv.remove(); }, 600);
            }, 4000);
        }

        // ============================================
        // EDIT MODAL
        // ============================================
        function openEditModal(id, status, mulai, selesai) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_mulai').value = mulai;
            document.getElementById('edit_selesai').value = selesai;
            document.getElementById('editStatusMessage').style.display = 'none';
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function saveEdit() {
            var id = document.getElementById('edit_id').value;
            var status = document.getElementById('edit_status').value;
            var mulai = document.getElementById('edit_mulai').value;
            var selesai = document.getElementById('edit_selesai').value;
            var statusMsg = document.getElementById('editStatusMessage');

            loadingOverlay.style.display = 'flex';
            statusMsg.style.display = 'none';

            // Update status
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    'action': 'edit_status',
                    'id': id,
                    'status': status
                })
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (!data.success) {
                    throw new Error(data.message);
                }
                
                // Update periode jika ada
                if (mulai && selesai) {
                    return fetch(window.location.href, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({
                            'action': 'edit_periode',
                            'id': id,
                            'sewa_mulai_baru': mulai,
                            'sewa_selesai_baru': selesai
                        })
                    })
                    .then(function(response) { return response.json(); });
                }
                return { success: true, message: 'Status berhasil diperbarui' };
            })
            .then(function(data) {
                loadingOverlay.style.display = 'none';
                if (data.success) {
                    // Update badge di tabel
                    var badgeCell = document.getElementById('badge-' + id);
                    if (badgeCell) {
                        var statusMap = {
                            'pending': '<span class="badge badge-pending">Menunggu Persetujuan</span>',
                            'disetujui': '<span class="badge badge-approved">Lunas</span>'
                        };
                        badgeCell.innerHTML = statusMap[status] || status;
                    }
                    
                    // Update periode di tabel
                    var row = document.getElementById('row-' + id);
                    if (row && mulai && selesai) {
                        var cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            var periodeCell = cells[3];
                            var start = new Date(mulai);
                            var end = new Date(selesai);
                            var startStr = start.toLocaleDateString('id-ID', {day:'2-digit', month:'2-digit', year:'numeric'});
                            var endStr = end.toLocaleDateString('id-ID', {day:'2-digit', month:'2-digit', year:'numeric'});
                            periodeCell.innerHTML = startStr + '<br>s/d<br>' + endStr;
                        }
                    }
                    
                    showAlert(data.message);
                    closeEditModal();
                    
                    // Reload statistik (refresh halaman setelah 2 detik)
                    setTimeout(function() { window.location.reload(); }, 2000);
                } else {
                    statusMsg.style.display = 'block';
                    statusMsg.style.color = '#c0392b';
                    statusMsg.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
                    showAlert(data.message, true);
                }
            })
            .catch(function(error) {
                loadingOverlay.style.display = 'none';
                statusMsg.style.display = 'block';
                statusMsg.style.color = '#c0392b';
                statusMsg.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + error.message;
                showAlert(error.message, true);
            });
        }

        // Tutup modal saat klik di luar
        window.onclick = function(event) {
            if (event.target == document.getElementById('editModal')) {
                closeEditModal();
            }
            if (event.target == document.getElementById('deleteModal')) {
                closeDeleteModal();
            }
        }

        // ============================================
        // DELETE MODAL
        // ============================================
        function confirmDelete(id) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        function confirmDeleteAction() {
            var id = document.getElementById('delete_id').value;
            loadingOverlay.style.display = 'flex';

            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    'action': 'hapus_data',
                    'id': id
                })
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                loadingOverlay.style.display = 'none';
                if (data.success) {
                    // Hapus baris tabel
                    var row = document.getElementById('row-' + id);
                    if (row) {
                        row.remove();
                    }
                    showAlert(data.message);
                    closeDeleteModal();
                    
                    // Update statistik
                    setTimeout(function() { window.location.reload(); }, 1500);
                } else {
                    showAlert(data.message, true);
                }
            })
            .catch(function(error) {
                loadingOverlay.style.display = 'none';
                showAlert('Terjadi kesalahan: ' + error.message, true);
            });
        }
    </script>

</body>
</html>