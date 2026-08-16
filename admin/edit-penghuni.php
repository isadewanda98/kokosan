<?php
// File: admin/edit-penghuni.php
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

$result = $db->cariByNomor($nomorWA);

if (!$result['found']) {
    header('Location: data-penghuni.php?error=Data tidak ditemukan');
    exit;
}

$dataPenghuni = $result['data'];
$idKost = $dataPenghuni['id_kost'];
$nomorWANormal = $dataPenghuni['nomor_telepon'];

$error = '';
$success = '';

// ============================================
// HANDLE HAPUS FOTO KTP (AJAX)
// ============================================
if (isset($_POST['action']) && $_POST['action'] == 'hapus_foto') {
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
// PROSES SIMPAN DATA
// ============================================
if (isset($_POST['simpan'])) {
    $dataUpdate = [
        'nama_lengkap' => trim($_POST['nama_lengkap']),
        'jenis_kelamin' => trim($_POST['jenis_kelamin']),
        'alamat_ktp' => trim($_POST['alamat_ktp']),
        'no_kamar' => trim($_POST['no_kamar']),
        'durasi' => trim($_POST['durasi']) ?? '',
        'tgl_mulai' => trim($_POST['tgl_mulai']),
        'tgl_berakhir' => trim($_POST['tgl_berakhir']),
        'tgl_jatuh_tempo' => trim($_POST['tgl_jatuh_tempo']),
        'tambahan_sewa' => trim($_POST['tambahan_sewa']) ?? '',
        'status' => trim($_POST['status']),
        'pekerjaan' => trim($_POST['pekerjaan']) ?? '',
        'kontak_darurat_nama' => trim($_POST['kontak_darurat_nama']) ?? '',
        'kontak_darurat_hub' => trim($_POST['kontak_darurat_hub']) ?? '',
        'kontak_darurat_nomor' => trim($_POST['kontak_darurat_nomor']) ?? '',
        'kontak_darurat_alamat' => trim($_POST['kontak_darurat_alamat']) ?? ''
    ];

    if (isset($_FILES['ktp_baru']) && $_FILES['ktp_baru']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['ktp_baru']['tmp_name'];
        $fileName = $_FILES['ktp_baru']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

        if (in_array($ext, $allowed)) {
            $uploadDir = __DIR__ . '/../uploads/ktp/';
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $newFileName = 'ktp_' . preg_replace('/[^0-9]/', '', $nomorWANormal) . '_' . time() . '.' . ($ext === 'pdf' ? 'pdf' : 'webp');
            $targetPath = $uploadDir . $newFileName;

            $oldFile = $dataPenghuni['foto_ktp'] ?? '';
            if (!empty($oldFile) && !strpos($oldFile, 'http')) {
                $oldPath = $uploadDir . basename($oldFile);
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }

            $uploadSuccess = false;
            if ($ext === 'pdf') {
                $uploadSuccess = move_uploaded_file($fileTmp, $targetPath);
            } else {
                $imgInfo = getimagesize($fileTmp);
                $mime = $imgInfo['mime'];
                $source = false;
                
                if ($mime == 'image/png') {
                    $source = imagecreatefrompng($fileTmp);
                } elseif ($mime == 'image/jpeg') {
                    $source = imagecreatefromjpeg($fileTmp);
                } elseif ($mime == 'image/webp') {
                    $source = imagecreatefromwebp($fileTmp);
                }
                
                if ($source) {
                    imagepalettetotruecolor($source);
                    $uploadSuccess = imagewebp($source, $targetPath, 80);
                    imagedestroy($source);
                } else {
                    $uploadSuccess = move_uploaded_file($fileTmp, $targetPath);
                }
            }
            
            if ($uploadSuccess) {
                $dataUpdate['foto_ktp'] = $newFileName;
            } else {
                $error = "Sistem gagal memindahkan file KTP baru ke folder server.";
            }
        } else {
            $error = "Format file KTP tidak didukung. Harap unggah file JPG, PNG, WEBP, atau PDF.";
        }
    }

    if (empty($error)) {
        $resultUpdate = $db->updatePenghuni($idKost, $dataUpdate);
        
        if ($resultUpdate['success']) {
            $result = $db->cariByNomor($nomorWA);
            $dataPenghuni = $result['data'];
            $success = 'Data berhasil diperbarui';
        } else {
            $error = $resultUpdate['message'];
        }
    }
}

function getValue($data, $field) { return isset($data[$field]) ? htmlspecialchars((string)$data[$field]) : ''; }
function formatDateInput($dateStr) {
    if (empty($dateStr) || $dateStr === '-' || $dateStr === '0000-00-00') return '';
    $time = strtotime($dateStr);
    return $time ? date('Y-m-d', $time) : '';
}

$fotoKtp = $dataPenghuni['foto_ktp'] ?? '';
$hasFoto = !empty($fotoKtp) && $fotoKtp != '';
$isImage = false;
$isPdf = false;
$fotoUrl = '';

if ($hasFoto) {
    $ext = strtolower(pathinfo($fotoKtp, PATHINFO_EXTENSION));
    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
    $isPdf = ($ext === 'pdf');
    $fotoUrl = '/uploads/ktp/' . $fotoKtp;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit: <?= getValue($dataPenghuni, 'nama_lengkap') ?> - Admin Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2b3d3b;    
            --accent: #9e5033;     
            --bg: #fdfcfb;         
            --surface: #ffffff;
            --border: #e5ded6;
            --text-main: #1d2a29;
            --text-muted: #7a7e7c;
            --danger: #c0392b;
            --danger-bg: #fdf3ef;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text-main); padding: 30px 20px; line-height: 1.6; }
        .container { max-width: 1000px; margin: 0 auto; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 16px; }
        h1 { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 700; color: var(--primary); letter-spacing: -0.5px;}
        
        .card { background: var(--surface); border-radius: 16px; padding: 30px; margin-bottom: 24px; box-shadow: 0 4px 15px rgba(43, 61, 59, 0.03); border: 1px solid var(--border); }
        .card-title { font-size: 15px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 24px; border-bottom: 2px solid var(--bg); padding-bottom: 12px; display: flex; align-items: center; gap: 10px; }
        .card-title::before { content: ''; display: block; width: 4px; height: 16px; background: var(--accent); border-radius: 4px; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full-width { grid-column: span 2; }
        
        label { display: block; font-size: 13px; font-weight: 500; color: var(--primary); margin-bottom: 8px; }
        input, select, textarea { width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 10px; font-size: 14px; background: #faf9f7; color: var(--text-main); transition: all 0.2s; font-family: inherit; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--accent); background: #fff; }
        textarea { resize: vertical; min-height: 80px; }
        
        .readonly-box { background: #eef0f0; color: var(--text-muted); cursor: not-allowed; border-color: #d8e0df; }
        
        .ktp-preview {
            background: #faf9f7;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
            text-align: center;
        }
        .ktp-preview-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .ktp-image-container {
            background: #fff;
            border-radius: 12px;
            padding: 16px;
            border: 1px solid var(--border);
            margin-bottom: 16px;
        }
        .ktp-preview img {
            max-width: 100%;
            max-height: 400px;
            width: auto;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .ktp-preview .pdf-preview {
            padding: 40px;
            background: #f1f5f9;
            border-radius: 12px;
            display: inline-block;
            text-align: center;
        }
        .ktp-preview .pdf-preview svg {
            width: 80px;
            height: 80px;
        }
        .ktp-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-top: 16px;
        }
        .btn-sm {
            padding: 10px 20px;
            font-size: 13px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-danger {
            background: var(--danger-bg);
            color: var(--danger);
            border: 1px solid #f0cebf;
        }
        .btn-danger:hover {
            background: var(--danger);
            color: white;
        }
        .btn-outline-sm {
            background: white;
            color: var(--primary);
            border: 1px solid var(--border);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-outline-sm:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .btn { padding: 14px 24px; border-radius: 10px; font-size: 14px; font-weight: 500; cursor: pointer; border: none; transition: 0.2s; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-save { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(43, 61, 59, 0.15); }
        .btn-save:hover { background: #1d2a29; transform: translateY(-2px); }
        .btn-cancel { background: #fff; color: var(--accent); border: 1px solid var(--accent); }
        .btn-cancel:hover { background: var(--accent); color: #fff; }
        
        .file-info { font-size: 12px; color: var(--text-muted); margin-top: 6px; }
        .alert-error { background: #fdf3ef; border: 1px solid #f0cebf; color: #9e5033; padding: 16px; border-radius: 10px; margin-bottom: 24px; font-weight: 500; font-size: 14px; display: flex; align-items: center; gap: 8px; }
        .alert-success { background: #e1ede7; border: 1px solid #c8dcd2; color: #2e604a; padding: 16px; border-radius: 10px; margin-bottom: 24px; font-weight: 500; font-size: 14px; display: flex; align-items: center; gap: 8px; }
        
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
        
        @media (max-width: 600px) { 
            .form-grid { grid-template-columns: 1fr; } 
            .full-width { grid-column: span 1; } 
            .header { flex-direction: column; align-items: flex-start; } 
            .header .btn { width: 100%; text-align: center; }
            .ktp-preview img { max-height: 250px; }
        }
    </style>
</head>
<body>

<div class="container">
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner"></div>
    </div>

    <div class="header">
        <h1>Edit Profil Penghuni</h1>
        <a href="detail-penghuni.php?wa=<?= $nomorWANormal ?>" class="btn btn-cancel" style="padding: 10px 18px;">
            Kembali ke Detail
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert-error">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert-success">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="editForm">
        
        <div class="card">
            <div class="card-title">Dokumen Identitas (KTP)</div>
            
            <?php if ($hasFoto): ?>
            <div class="ktp-preview" id="ktpPreview">
                <div class="ktp-preview-title">
                    <span>ID Card</span> Foto KTP Saat Ini
                </div>
                <div class="ktp-image-container">
                    <?php if ($isImage): ?>
                        <img src="<?= $fotoUrl ?>?v=<?= time() ?>" alt="Foto KTP">
                    <?php elseif ($isPdf): ?>
                        <div class="pdf-preview">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                                <polyline points="10 9 9 9 8 9"/>
                            </svg>
                            <p style="margin-top: 12px; font-size: 14px;">Dokumen PDF - Klik tombol di bawah untuk membuka</p>
                            <a href="<?= $fotoUrl ?>" target="_blank" class="btn-outline-sm btn-sm" style="margin-top: 12px; display: inline-flex;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                    <polyline points="15 3 21 3 21 9"></polyline>
                                    <line x1="10" y1="14" x2="21" y2="3"></line>
                                </svg>
                                Buka PDF
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="ktp-actions">
                    <button type="button" id="btnHapusFoto" class="btn-danger btn-sm">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                        Hapus Foto KTP
                    </button>
                </div>
            </div>
            <?php else: ?>
            <div class="ktp-preview" style="background: #fef2e8;">
                <div class="ktp-preview-title">
                    <span>File</span> Belum Ada Dokumen KTP
                </div>
                <div class="ktp-image-container" style="background: #fef2e8;">
                    <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                    </svg>
                    <p style="margin-top: 12px; color: var(--text-muted);">Silakan upload foto KTP di bawah</p>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="form-group" style="margin-top: 8px;">
                <label>Ganti / Upload Foto KTP Baru</label>
                <input type="file" name="ktp_baru" accept=".jpg,.jpeg,.png,.webp,.pdf">
                <p class="file-info">Format: JPG, PNG, WEBP, atau PDF. Maksimal 3MB. Kosongkan jika tidak ingin mengganti.</p>
            </div>
        </div>

        <div class="card">
            <div class="card-title">Kamar & Sewa</div>
            <div class="form-grid">
                <div class="form-group">
                    <label>ID Kost</label>
                    <input type="text" value="<?= htmlspecialchars($idKost) ?>" class="readonly-box" readonly>
                </div>
                <div class="form-group">
                    <label>Nomor Kamar</label>
                    <input type="text" name="no_kamar" value="<?= getValue($dataPenghuni, 'no_kamar') ?>">
                </div>
                <div class="form-group">
                    <label>Status Hunian</label>
                    <select name="status">
                        <?php $statusNow = strtolower(getValue($dataPenghuni, 'status')); ?>
                        <option value="Aktif" <?= $statusNow == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Nonaktif" <?= $statusNow == 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tanggal Masuk</label>
                    <input type="date" name="tgl_mulai" value="<?= formatDateInput(getValue($dataPenghuni, 'tgl_mulai')) ?>">
                </div>
                <div class="form-group">
                    <label>Masa Sewa Aktif Sampai</label>
                    <input type="date" name="tgl_berakhir" value="<?= formatDateInput(getValue($dataPenghuni, 'tgl_berakhir')) ?>">
                </div>
                <div class="form-group">
                    <label>Jatuh Tempo Pembayaran Berikutnya</label>
                    <input type="date" name="tgl_jatuh_tempo" value="<?= formatDateInput(getValue($dataPenghuni, 'tgl_jatuh_tempo')) ?>">
                    <p class="file-info">Tanggal pembayaran sewa bulan berikutnya. Biasanya 1 hari setelah masa sewa berakhir.</p>
                </div>
                <div class="form-group">
                    <label>Durasi Sewa</label>
                    <input type="text" name="durasi" value="<?= getValue($dataPenghuni, 'durasi') ?>" placeholder="Contoh: 3 Bulan">
                </div>
                <div class="form-group full-width">
                    <label>Biaya Tambahan</label>
                    <input type="text" name="tambahan_sewa" value="<?= getValue($dataPenghuni, 'tambahan_sewa') ?>" placeholder="Contoh: Bawa kulkas (50.000)">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title">Profil Penghuni</div>
            <div class="form-grid">
                <div class="form-group full-width">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" value="<?= getValue($dataPenghuni, 'nama_lengkap') ?>" required>
                </div>
                <div class="form-group">
                    <label>Jenis Kelamin</label>
                    <select name="jenis_kelamin">
                        <option value="L" <?= getValue($dataPenghuni, 'jenis_kelamin') == 'L' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="P" <?= getValue($dataPenghuni, 'jenis_kelamin') == 'P' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nomor WhatsApp (Kunci Login)</label>
                    <input type="text" value="<?= $nomorWA ?>" class="readonly-box" readonly>
                </div>
                <div class="form-group full-width">
                    <label>Alamat Asal Sesuai KTP</label>
                    <textarea name="alamat_ktp" rows="2"><?= getValue($dataPenghuni, 'alamat_ktp') ?></textarea>
                </div>
                <div class="form-group full-width">
                    <label>Pekerjaan / Aktivitas</label>
                    <input type="text" name="pekerjaan" value="<?= getValue($dataPenghuni, 'pekerjaan') ?>" placeholder="Contoh: Mahasiswa, Karyawan Swasta">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title">Kontak Darurat / Wali</div>
            <div class="form-grid">
                <div class="form-group full-width">
                    <label>Nama Wali</label>
                    <input type="text" name="kontak_darurat_nama" value="<?= getValue($dataPenghuni, 'kontak_darurat_nama') ?>">
                </div>
                <div class="form-group">
                    <label>Nomor WhatsApp Wali</label>
                    <input type="text" name="kontak_darurat_nomor" value="<?= getValue($dataPenghuni, 'kontak_darurat_nomor') ?>" placeholder="Contoh: 08123456789">
                    <div class="file-info">Nomor WhatsApp keluarga untuk kontak darurat.</div>
                </div>
                <div class="form-group">
                    <label>Hubungan</label>
                    <input type="text" name="kontak_darurat_hub" value="<?= getValue($dataPenghuni, 'kontak_darurat_hub') ?>" placeholder="Contoh: Ayah kandung">
                </div>
                <div class="form-group full-width">
                    <label>Alamat Wali</label>
                    <textarea name="kontak_darurat_alamat" rows="2" placeholder="Alamat lengkap wali"><?= getValue($dataPenghuni, 'kontak_darurat_alamat') ?></textarea>
                </div>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 12px; padding-bottom: 50px;">
            <a href="detail-penghuni.php?wa=<?= $nomorWANormal ?>" class="btn btn-cancel">Batal</a>
            <button type="submit" name="simpan" class="btn btn-save">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                </svg>
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<script>
    var btnHapusFoto = document.getElementById('btnHapusFoto');
    var loadingOverlay = document.getElementById('loadingOverlay');
    
    if (btnHapusFoto) {
        btnHapusFoto.addEventListener('click', function() {
            if (confirm('Apakah Anda yakin ingin menghapus foto KTP ini?\n\nData yang dihapus tidak dapat dikembalikan!')) {
                loadingOverlay.style.display = 'flex';
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        'action': 'hapus_foto'
                    })
                })
                .then(function(response) { return response.json(); })
                .then(function(data) {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert(data.message);
                    }
                    loadingOverlay.style.display = 'none';
                })
                .catch(function(error) {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat menghapus foto');
                    loadingOverlay.style.display = 'none';
                });
            }
        });
    }
</script>

</body>
</html>