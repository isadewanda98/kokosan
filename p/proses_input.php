<?php
// File: p/proses_input.php - VERSI FINAL DENGAN PERBAIKAN GENERATE ID

// 1. Radar Error (WAJIB di paling atas)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// CEK APAKAH ADA POST DATA
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    die("DEBUG: Bukan method POST. Silakan submit dari form.");
}

// 2. Lokasi config.php
$configFile = dirname(__DIR__) . '/includes/config.php';

if (!file_exists($configFile)) {
    die("<h2 style='color:red;'>ERROR: File config.php tidak ditemukan di: $configFile</h2>");
}

require_once $configFile;

// CEK APAKAH $pdo TERDEFINISI
if (!isset($pdo)) {
    die("<h2 style='color:red;'>ERROR: Variabel \$pdo tidak ditemukan. Periksa file config.php</h2>");
}

// ============================================
// FUNGSI KONVERSI GAMBAR KE WEBP
// ============================================
function convertToWebP($sourcePath, $targetPath, $quality = 80) {
    if (!file_exists($sourcePath)) {
        return false;
    }
    
    $imageInfo = getimagesize($sourcePath);
    if (!$imageInfo) {
        return false;
    }
    
    $mime = $imageInfo['mime'];
    $sourceImage = null;
    
    switch ($mime) {
        case 'image/jpeg':
            $sourceImage = imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $sourceImage = imagecreatefrompng($sourcePath);
            // PNG transparan diisi background putih
            $width = imagesx($sourceImage);
            $height = imagesy($sourceImage);
            $background = imagecreatetruecolor($width, $height);
            $white = imagecolorallocate($background, 255, 255, 255);
            imagefill($background, 0, 0, $white);
            imagecopy($background, $sourceImage, 0, 0, 0, 0, $width, $height);
            imagedestroy($sourceImage);
            $sourceImage = $background;
            break;
        case 'image/webp':
            $sourceImage = imagecreatefromwebp($sourcePath);
            break;
        default:
            return false;
    }
    
    if (!$sourceImage) {
        return false;
    }
    
    imagepalettetotruecolor($sourceImage);
    $result = imagewebp($sourceImage, $targetPath, $quality);
    imagedestroy($sourceImage);
    
    return $result;
}

// ============================================
// FUNGSI GENERATE ID KST-XXX (LANJUT DARI ID TERAKHIR +3)
// ============================================
function generateKostId($pdo) {
    try {
        // Ambil ID terbesar berdasarkan angka di belakang KST-
        $query = "SELECT id_kost FROM penghuni 
                  WHERE id_kost REGEXP '^KST-[0-9]+$'
                  ORDER BY CAST(SUBSTRING(id_kost, 5) AS UNSIGNED) DESC 
                  LIMIT 1";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $lastId = $stmt->fetchColumn();
        
        if ($lastId) {
            // Ambil angka terakhir, lalu +3
            $lastNumber = (int) substr($lastId, 4);
            $newNumber = $lastNumber + 3;
        } else {
            // Belum ada data sama sekali
            $newNumber = 1;
        }
        
        return 'KST-' . $newNumber;
        
    } catch (PDOException $e) {
        die("<h2 style='color:red;'>ERROR di generateKostId: " . $e->getMessage() . "</h2>");
    }
}

// ============================================
// PROSES DATA
// ============================================
try {
    // Tangkap data teks
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $jenis_kelamin = trim($_POST['jenis_kelamin'] ?? '');
    $pekerjaan = trim($_POST['pekerjaan'] ?? '');
    $alamat_ktp = trim($_POST['alamat_ktp'] ?? '');
    $nomor_telepon = trim($_POST['nomor_telepon'] ?? '');
    $no_kamar = trim($_POST['no_kamar'] ?? '');
    $durasi = trim($_POST['durasi'] ?? '');
    $tambahan_sewa = trim($_POST['tambahan_sewa'] ?? '');
    $tgl_mulai = trim($_POST['tgl_mulai'] ?? '');
    
    // Validasi data wajib
    if (empty($nama_lengkap) || empty($nomor_telepon) || empty($no_kamar)) {
        die("<script>alert('Data wajib tidak lengkap!'); history.back();</script>");
    }
    
    // Hitung tgl_berakhir
    $tgl_berakhir = null;
    if (!empty($tgl_mulai) && !empty($durasi)) {
        $durasi_lower = strtolower($durasi);
        if (strpos($durasi_lower, 'bulan') !== false) {
            $jumlah_bulan = (int) preg_replace('/[^0-9]/', '', $durasi);
            $tgl_berakhir = date('Y-m-d', strtotime("+$jumlah_bulan months", strtotime($tgl_mulai)));
        } elseif (strpos($durasi_lower, 'tahun') !== false) {
            $jumlah_tahun = (int) preg_replace('/[^0-9]/', '', $durasi);
            $tgl_berakhir = date('Y-m-d', strtotime("+$jumlah_tahun years", strtotime($tgl_mulai)));
        }
    }
    
    $kontak_darurat_nama = trim($_POST['kontak_darurat_nama'] ?? '');
    $kontak_darurat_alamat = trim($_POST['kontak_darurat_alamat'] ?? '');
    $kontak_darurat_nomor = trim($_POST['kontak_darurat_nomor'] ?? '');
    
    $kontak_darurat_hub = trim($_POST['kontak_darurat_hub'] ?? '');
    if ($kontak_darurat_hub === 'Lainnya') {
        $kontak_darurat_hub = trim($_POST['hubungan_lainnya'] ?? '');
    }

    $setuju_tata_tertib = isset($_POST['setuju_tata_tertib']) ? 'Ya' : 'Tidak';
    $setuju_penggunaan_data = isset($_POST['setuju_penggunaan_data']) ? 'Ya' : 'Tidak';
    $tanda_tangan = trim($_POST['tanda_tangan'] ?? '');
    $pin = trim($_POST['pin'] ?? '');
    $status = 'Aktif';

    // GENERATE ID (PAKAI FUNGSI YANG SUDAH DIPERBAIKI)
    $id_kost = generateKostId($pdo);
    
    // ============================================
    // PROSES UPLOAD KTP DENGAN KONVERSI KE WEBP
    // ============================================
    $foto_ktp_name = '';
    
    if (!isset($_FILES['foto_ktp']) || $_FILES['foto_ktp']['error'] !== UPLOAD_ERR_OK) {
        die("<script>alert('Foto KTP wajib diunggah!'); history.back();</script>");
    }
    
    $fileTmp = $_FILES['foto_ktp']['tmp_name'];
    $fileName = $_FILES['foto_ktp']['name'];
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($ext, $allowed)) {
        die("<script>alert('Format KTP harus JPG, PNG, atau WEBP.'); history.back();</script>");
    }
    
    $uploadDir = dirname(__DIR__) . '/uploads/ktp/';
    
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            die("<script>alert('Gagal membuat folder uploads/ktp'); history.back();</script>");
        }
    }
    
    // Buat nama file WebP
    $foto_ktp_name = 'ktp_' . preg_replace('/[^0-9]/', '', $nomor_telepon) . '_' . time() . '.webp';
    $targetPath = $uploadDir . $foto_ktp_name;
    
    // Konversi ke WebP
    $convertResult = convertToWebP($fileTmp, $targetPath, 75);
    
    if (!$convertResult) {
        // Fallback: simpan file asli jika konversi gagal
        $foto_ktp_name = 'ktp_' . preg_replace('/[^0-9]/', '', $nomor_telepon) . '_' . time() . '.' . $ext;
        $targetPath = $uploadDir . $foto_ktp_name;
        if (!move_uploaded_file($fileTmp, $targetPath)) {
            die("<script>alert('Gagal menyimpan file KTP. Cek izin folder.'); history.back();</script>");
        }
    }
    
    // ============================================
    // SIMPAN KE DATABASE
    // ============================================
    $sql = "INSERT INTO penghuni (
                id_kost,
                nama_lengkap, 
                alamat_ktp, 
                nomor_telepon, 
                durasi, 
                tgl_mulai, 
                tgl_berakhir, 
                no_kamar, 
                setuju_tata_tertib, 
                setuju_penggunaan_data, 
                tanda_tangan, 
                tambahan_sewa, 
                jenis_kelamin, 
                pekerjaan, 
                kontak_darurat_nama, 
                kontak_darurat_hub, 
                kontak_darurat_nomor,
                kontak_darurat_alamat, 
                foto_ktp, 
                status, 
                pin
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $id_kost,
        $nama_lengkap, 
        $alamat_ktp, 
        $nomor_telepon, 
        $durasi, 
        $tgl_mulai, 
        $tgl_berakhir,
        $no_kamar, 
        $setuju_tata_tertib, 
        $setuju_penggunaan_data, 
        $tanda_tangan,
        $tambahan_sewa, 
        $jenis_kelamin, 
        $pekerjaan, 
        $kontak_darurat_nama,
        $kontak_darurat_hub, 
        $kontak_darurat_nomor,
        $kontak_darurat_alamat, 
        $foto_ktp_name, 
        $status, 
        $pin
    ]);
    
    if (!$result) {
        die("<h2 style='color:red;'>ERROR Database: " . implode(" - ", $stmt->errorInfo()) . "</h2>");
    }
    
    // Tampilkan halaman sukses
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
        <title>Pendaftaran Berhasil - Kost Anggrek</title>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Poppins', sans-serif;
                background: #f5f7fa;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .success-card {
                max-width: 450px;
                width: 100%;
                background: white;
                border-radius: 24px;
                padding: 40px 32px;
                text-align: center;
                box-shadow: 0 20px 35px rgba(0,0,0,0.05);
                border: 1px solid #e2e8f0;
            }
            .success-icon {
                width: 80px;
                height: 80px;
                background: #dcfce7;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 24px;
            }
            .success-icon svg {
                width: 48px;
                height: 48px;
                color: #166534;
            }
            h1 {
                font-size: 24px;
                font-weight: 700;
                color: #0f172a;
                margin-bottom: 12px;
            }
            .id-box {
                background: #f1f5f9;
                padding: 20px;
                border-radius: 16px;
                margin: 20px 0;
            }
            .id-label {
                font-size: 12px;
                color: #64748b;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            .id-number {
                font-size: 32px;
                font-weight: 700;
                color: #0f172a;
                letter-spacing: 1px;
            }
            .message {
                color: #475569;
                margin-bottom: 24px;
                line-height: 1.6;
            }
            .btn-login {
                display: block;
                background: #0f172a;
                color: white;
                text-decoration: none;
                padding: 14px 20px;
                border-radius: 12px;
                font-weight: 600;
                transition: 0.2s;
                margin-top: 10px;
            }
            .btn-login:hover {
                background: #1e293b;
                transform: translateY(-2px);
            }
            .btn-wa {
                background: #25D366;
                color: white;
                text-decoration: none;
                padding: 12px 20px;
                border-radius: 12px;
                font-weight: 600;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                margin-top: 12px;
                transition: 0.2s;
                width: 100%;
                border: none;
                cursor: pointer;
            }
            .btn-wa:hover {
                background: #1ebc5a;
                transform: translateY(-2px);
            }
            .btn-wa i {
                font-size: 18px;
            }
            .note {
                font-size: 12px;
                color: #94a3b8;
                margin-top: 16px;
            }
        </style>
    </head>
    <body>
        <div class="success-card">
            <div class="success-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <h1>Pendaftaran Berhasil!</h1>
            <div class="id-box">
                <div class="id-label">ID Registrasi Anda</div>
                <div class="id-number"><?= htmlspecialchars($id_kost) ?></div>
            </div>
            <p class="message">
                Terima kasih telah mendaftar di Kost Anggrek.<br>
                Simpan ID registrasi Anda untuk keperluan administrasi selanjutnya.
            </p>
            
            <a href="/login/" class="btn-login">
                <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i>
                Login ke Dashboard
            </a>
            
            <a href="https://wa.me/628123456789?text=Halo%20admin,%20saya%20sudah%20daftar%20dengan%20ID%20<?= urlencode($id_kost) ?>%0A%0ANama:%20<?= urlencode($nama_lengkap) ?>%0AKamar:%20<?= urlencode($no_kamar) ?>" class="btn-wa" target="_blank">
                <i class="fab fa-whatsapp"></i>
                Konfirmasi ke Admin
            </a>
            <div class="note">
                * Mohon konfirmasi ke admin melalui WhatsApp untuk melanjutkan proses pembayaran DP.
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();

} catch (PDOException $e) {
    die("<h2 style='color:red; text-align:center; margin-top:50px;'>ERROR Database: " . $e->getMessage() . "</h2>");
} catch (Exception $e) {
    die("<h2 style='color:red; text-align:center; margin-top:50px;'>ERROR: " . $e->getMessage() . "</h2>");
}
?>