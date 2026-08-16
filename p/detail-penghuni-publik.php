<?php
// File: detail-penghuni-publik.php
// Menampilkan detail lengkap penghuni berdasarkan ID (tanpa login)
// Dengan proteksi copy, zoom gambar, dan anti-screenshot
// Memerlukan session password yang sama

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

$id = $_GET['id'] ?? '';

if (empty($id)) {
    header('Location: penghunikosanggrek.php');
    exit;
}

// Ambil semua data
$semuaPenghuni = $db->getAllPenghuni();
$dataPenghuni = null;
$noKamar = '';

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

// Cari data berdasarkan ID
foreach ($semuaPenghuni as $p) {
    if (isset($p[$fieldId]) && $p[$fieldId] == $id) {
        $dataPenghuni = $p;
        $noKamar = $p['no_kamar'] ?? '-';
        break;
    }
}

if (!$dataPenghuni) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
        <title>Tidak Ditemukan - Kost Anggrek</title>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Poppins', sans-serif;
                background: #f4f1ec;
                color: #1d2a29;
                padding: 24px 16px;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .container { max-width: 400px; width: 100%; margin: 0 auto; }
            .card {
                background: white;
                border-radius: 20px;
                padding: 40px 24px;
                text-align: center;
                border: 1px solid #e5ded6;
            }
            h2 { font-size: 20px; margin-bottom: 12px; font-weight: 600; }
            p { color: #7a7e7c; margin-bottom: 24px; font-size: 14px; }
            .btn {
                display: inline-block;
                padding: 12px 24px;
                background: #2b3d3b;
                color: white;
                text-decoration: none;
                border-radius: 12px;
                font-weight: 500;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="card">
                <h2>Penghuni Tidak Ditemukan</h2>
                <p>Data penghuni tidak ditemukan.</p>
                <a href="penghunikosanggrek.php" class="btn">Kembali ke Daftar</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Helper functions
function getValue($data, $field, $default = '-') {
    return (isset($data[$field]) && $data[$field] !== '' && $data[$field] !== null) ? htmlspecialchars((string)$data[$field]) : $default;
}

function formatJenisKelamin($jk) {
    if (empty($jk)) return '-';
    $jk = strtoupper(trim($jk));
    if ($jk == 'L') return 'Laki-laki';
    if ($jk == 'P') return 'Perempuan';
    return $jk;
}

function formatTgl($dateString) {
    if (empty($dateString) || $dateString === '0000-00-00') return '-';
    $timestamp = strtotime($dateString);
    return $timestamp ? date('d/m/Y', $timestamp) : '-';
}

// Logika Foto KTP
$ktpRaw = $dataPenghuni['foto_ktp'] ?? '';
$ktpFile = '';
$isImageKtp = false;
$isPdfKtp = false;

if (!empty($ktpRaw) && $ktpRaw !== '-') {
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Detail Penghuni - Kamar <?= htmlspecialchars($noKamar) ?> - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
            --overlay: rgba(0,0,0,0.9);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Proteksi Text Tidak Bisa Dicopy */
        body {
            -webkit-touch-callout: none;
            -webkit-user-select: none;
            -khtml-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            background: var(--bg-page);
            color: var(--text-main);
            padding: 20px 16px;
            line-height: 1.5;
            font-family: 'Poppins', sans-serif;
        }

        /* Watermark transparan di background */
        body::before {
            content: "KOST ANGGREK - INFORMASI RAHASIA";
            position: fixed;
            bottom: 10px;
            right: 10px;
            font-size: 10px;
            color: rgba(0,0,0,0.05);
            pointer-events: none;
            z-index: 9999;
            font-weight: 600;
            letter-spacing: 1px;
        }

        /* Anti Screenshot Layer */
        .anti-screenshot {
            position: relative;
        }
        
        .anti-screenshot::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: repeating-linear-gradient(
                45deg,
                rgba(0,0,0,0.02) 0px,
                rgba(0,0,0,0.02) 2px,
                transparent 2px,
                transparent 8px
            );
            pointer-events: none;
            z-index: 9998;
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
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
            font-family: 'Poppins', sans-serif;
        }

        .btn-logout:hover {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: var(--accent);
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 16px;
            transition: color 0.2s;
            font-family: 'Poppins', sans-serif;
        }

        .back-link:hover {
            color: var(--accent-hover);
        }

        .kamar-badge {
            background: var(--primary);
            color: white;
            padding: 16px 20px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 20px;
        }

        .kamar-number {
            font-size: 42px;
            font-weight: 700;
            letter-spacing: -1px;
            font-family: 'Poppins', sans-serif;
        }

        .kamar-label {
            font-size: 11px;
            opacity: 0.8;
            margin-top: 4px;
            font-weight: 300;
        }

        .card {
            background: var(--bg-card);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 16px;
            border: 1px solid var(--border);
            transition: all 0.2s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(43, 61, 59, 0.08);
        }

        .card-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border);
            font-family: 'Poppins', sans-serif;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 500;
            font-family: 'Poppins', sans-serif;
        }

        .info-value {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-main);
            text-align: right;
            word-break: break-word;
            max-width: 60%;
            font-family: 'Poppins', sans-serif;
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
            font-family: 'Poppins', sans-serif;
        }

        /* KTP Preview */
        .ktp-preview-box {
            background: #faf9f7;
            border: 2px dashed var(--border);
            border-radius: 16px;
            min-height: 200px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 8px;
            cursor: pointer;
            position: relative;
            transition: all 0.2s ease;
        }
        
        .ktp-preview-box:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-color: var(--accent);
        }

        .ktp-img {
            width: 100%;
            height: auto;
            display: block;
            pointer-events: none;
            -webkit-user-drag: none;
        }

        .zoom-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 12px;
            background: rgba(0,0,0,0.6);
            color: white;
            font-size: 11px;
            font-weight: 500;
            border-radius: 6px;
            margin-top: 8px;
            margin-bottom: 8px;
            pointer-events: none;
            font-family: 'Poppins', sans-serif;
        }

        .ktp-label {
            font-size: 11px;
            color: var(--text-muted);
            text-align: center;
            margin-top: 8px;
            font-family: 'Poppins', sans-serif;
        }

        /* Zoom Modal */
        .zoom-modal {
            display: none;
            position: fixed;
            z-index: 99999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: var(--overlay);
            cursor: pointer;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .zoom-modal-content {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 90%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border-radius: 8px;
            box-shadow: 0 0 30px rgba(0,0,0,0.3);
        }
        
        .close-zoom {
            position: absolute;
            top: 20px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            z-index: 100000;
        }
        
        .close-zoom:hover {
            color: var(--accent);
        }
        
        .zoom-caption {
            margin: auto;
            display: block;
            width: 80%;
            max-width: 700px;
            text-align: center;
            color: #ccc;
            padding: 10px 0;
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0,0,0,0.6);
            border-radius: 8px;
            font-size: 12px;
            font-family: 'Poppins', sans-serif;
        }

        .btn-outline {
            display: inline-block;
            background: #f1f5f9;
            color: #0f172a;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
            margin-top: 8px;
            font-family: 'Poppins', sans-serif;
        }

        .btn-outline:hover {
            background: #e2e8f0;
        }

        .footer {
            text-align: center;
            font-size: 10px;
            color: var(--text-muted);
            padding: 20px 0 10px;
            font-family: 'Poppins', sans-serif;
        }
        
        @media (max-width: 600px) {
            .zoom-modal-content { max-width: 95%; max-height: 95%; }
            .close-zoom { top: 15px; right: 25px; font-size: 35px; }
            .kamar-number { font-size: 36px; }
            .info-value { font-size: 13px; }
        }
    </style>
</head>
<body class="anti-screenshot">

    <script>
        // Proteksi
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
        
        document.addEventListener('keyup', function(e) {
            if (e.key === 'PrintScreen') {
                alert('Mengambil screenshot dokumen rahasia tidak diperbolehkan!');
            }
        });
        
        // Fungsi Zoom Gambar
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
            const previewBox = document.querySelector('.ktp-preview-box');
            const ktpImage = document.querySelector('.ktp-img');
            
            if (previewBox && ktpImage) {
                previewBox.addEventListener('click', function() {
                    zoomImage(ktpImage.src);
                });
            }
            
            const pdfLink = document.querySelector('.ktp-preview-box .btn-outline');
            if (pdfLink) {
                pdfLink.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
        });
    </script>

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

        <a href="penghunikosanggrek.php" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar
        </a>

        <div class="kamar-badge">
            <div class="kamar-number">Kamar <?= htmlspecialchars($noKamar) ?></div>
            <div class="kamar-label">Detail Penghuni</div>
        </div>

        <!-- Informasi Penghuni -->
        <div class="card">
            <div class="card-title">Informasi Penghuni</div>
            <div class="info-row">
                <span class="info-label">Nama Lengkap</span>
                <span class="info-value"><?= getValue($dataPenghuni, 'nama_lengkap') ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Jenis Kelamin</span>
                <span class="info-value"><?= formatJenisKelamin($dataPenghuni['jenis_kelamin'] ?? '') ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Status</span>
                <span class="info-value">
                    <span class="status-badge"><?= getValue($dataPenghuni, 'status') ?></span>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Durasi Sewa</span>
                <span class="info-value"><?= getValue($dataPenghuni, 'durasi') ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Tanggal Masuk</span>
                <span class="info-value"><?= formatTgl($dataPenghuni['tgl_mulai'] ?? '') ?></span>
            </div>
        </div>

        <!-- Kontak Darurat -->
        <div class="card">
            <div class="card-title">Kontak Darurat</div>
            <?php if (!empty($dataPenghuni['kontak_darurat_nama']) && $dataPenghuni['kontak_darurat_nama'] != '-'): ?>
            <div class="info-row">
                <span class="info-label">Nama Wali</span>
                <span class="info-value"><?= getValue($dataPenghuni, 'kontak_darurat_nama') ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($dataPenghuni['kontak_darurat_hub']) && $dataPenghuni['kontak_darurat_hub'] != '-'): ?>
            <div class="info-row">
                <span class="info-label">Hubungan</span>
                <span class="info-value"><?= getValue($dataPenghuni, 'kontak_darurat_hub') ?></span>
            </div>
            <?php endif; ?>
            <?php if (empty($dataPenghuni['kontak_darurat_nama']) || $dataPenghuni['kontak_darurat_nama'] == '-'): ?>
            <div class="info-row">
                <span class="info-label">Kontak Darurat</span>
                <span class="info-value">Tidak tersedia</span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Alamat Asal -->
        <?php if (!empty($dataPenghuni['alamat_ktp']) && $dataPenghuni['alamat_ktp'] != '-'): ?>
        <div class="card">
            <div class="card-title">Alamat Asal</div>
            <div class="info-row">
                <span class="info-label">Alamat KTP</span>
                <span class="info-value" style="text-align: left; max-width: 70%;"><?= nl2br(getValue($dataPenghuni, 'alamat_ktp')) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Alamat Wali -->
        <?php if (!empty($dataPenghuni['kontak_darurat_alamat']) && $dataPenghuni['kontak_darurat_alamat'] != '-'): ?>
        <div class="card">
            <div class="card-title">Alamat Wali</div>
            <div class="info-row">
                <span class="info-label">Alamat</span>
                <span class="info-value" style="text-align: left; max-width: 70%;"><?= nl2br(getValue($dataPenghuni, 'kontak_darurat_alamat')) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Foto KTP -->
        <div class="card">
            <div class="card-title">Foto KTP</div>
            <div class="ktp-preview-box">
                <?php if (!empty($ktpFile)): ?>
                    <?php if ($isImageKtp): ?>
                        <img src="<?= htmlspecialchars($ktpFile) ?>?v=<?= $cacheBuster ?>" class="ktp-img" alt="KTP"
                             oncontextmenu="return false" 
                             ondragstart="return false" 
                             onselectstart="return false"
                             draggable="false">
                        <div class="zoom-indicator">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                <line x1="11" y1="8" x2="11" y2="14"></line>
                                <line x1="8" y1="11" x2="14" y2="11"></line>
                            </svg>
                            <span>Klik untuk memperbesar</span>
                        </div>
                    <?php elseif ($isPdfKtp): ?>
                        <div style="text-align:center; padding:20px;">
                            <p style="font-size:13px; font-weight:500; color:var(--text-main); margin-bottom:10px;">Dokumen PDF Terlampir</p>
                            <a href="<?= htmlspecialchars($ktpFile) ?>" target="_blank" class="btn-outline">Buka PDF</a>
                        </div>
                    <?php else: ?>
                        <p style="color:var(--text-muted); font-style:italic; font-size:13px;">Format file tidak didukung</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="color:var(--text-muted); font-style:italic; font-size:13px;">Belum ada dokumen KTP</p>
                <?php endif; ?>
            </div>
            <div class="ktp-label">Dokumen identitas penghuni | Klik gambar untuk memperbesar</div>
        </div>

        <div class="footer">
            Kost Anggrek Ambarawa - Informasi penghuni aktif
        </div>
        
    </div>
</body>
</html>