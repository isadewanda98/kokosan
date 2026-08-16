<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Koneksi ke database
$host = 'localhost';
$user = 'root'; // Sesuaikan dengan user MySQL Anda
$pass = ''; // Sesuaikan dengan password MySQL Anda
$dbname = 'biwhffga_kos';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $conn->connect_error]);
    exit;
}

// Generate ID Kost (format: KST/YYYYMMDD/XXXX)
function generateIdKost($conn) {
    $date = date('Ymd');
    $prefix = "KST/{$date}/";
    
    // Cari nomor urut terakhir
    $sql = "SELECT id_kost FROM penghuni WHERE id_kost LIKE '{$prefix}%' ORDER BY id_kost DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $lastId = $result->fetch_assoc()['id_kost'];
        $lastNumber = intval(substr($lastId, -4));
        $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $newNumber = '0001';
    }
    
    return $prefix . $newNumber;
}

// Ambil data dari POST
$id_kost = generateIdKost($conn);
$timestamp = date('Y-m-d H:i:s');
$nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap'] ?? '');
$alamat_ktp = $conn->real_escape_string($_POST['alamat_ktp'] ?? '');
$nomor_telepon = $conn->real_escape_string($_POST['nomor_telepon'] ?? '');
$durasi = $conn->real_escape_string($_POST['durasi'] ?? '');
$tgl_mulai = $conn->real_escape_string($_POST['tgl_mulai'] ?? '');
$no_kamar = $conn->real_escape_string($_POST['no_kamar'] ?? '');
$setuju_tata_tertib = isset($_POST['setuju_tata_tertib']) ? 'Ya' : 'Tidak';
$setuju_penggunaan_data = isset($_POST['setuju_penggunaan_data']) ? 'Ya' : 'Tidak';
$tanda_tangan = $conn->real_escape_string($_POST['tanda_tangan'] ?? '');
$tambahan_sewa = $conn->real_escape_string($_POST['tambahan_sewa'] ?? '');
$jenis_kelamin = $conn->real_escape_string($_POST['jenis_kelamin'] ?? '');
$pekerjaan = $conn->real_escape_string($_POST['pekerjaan'] ?? '');
$kontak_darurat_nama = $conn->real_escape_string($_POST['kontak_darurat_nama'] ?? '');
$kontak_darurat_hub = $conn->real_escape_string($_POST['kontak_darurat_hub'] ?? '');
if ($kontak_darurat_hub === 'Lainnya') {
    $kontak_darurat_hub = $conn->real_escape_string($_POST['hubungan_lainnya'] ?? '');
}
$kontak_darurat_alamat = $conn->real_escape_string($_POST['kontak_darurat_alamat'] ?? '');
$kontak_darurat_nomor = $conn->real_escape_string($_POST['kontak_darurat_nomor'] ?? '');
$pin = $conn->real_escape_string($_POST['pin'] ?? '');
$status = 'Aktif';
$created_at = date('Y-m-d H:i:s');

// Hitung tanggal berakhir (estimasi 1 bulan dari tanggal mulai)
$tgl_berakhir = date('Y-m-d', strtotime($tgl_mulai . ' + 1 month'));

// Proses upload file KTP
$foto_ktp = '';
if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/ktp/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_ext = pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION);
    $file_name = $id_kost . '_ktp.' . $file_ext;
    $target_file = $upload_dir . $file_name;
    
    if (move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $target_file)) {
        $foto_ktp = $target_file;
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal upload file KTP']);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'File KTP wajib diunggah']);
    exit;
}

// Simpan ke database
$sql = "INSERT INTO penghuni (
    id_kost, timestamp, nama_lengkap, alamat_ktp, nomor_telepon, durasi, 
    tgl_mulai, tgl_berakhir, no_kamar, setuju_tata_tertib, setuju_penggunaan_data, 
    tanda_tangan, tambahan_sewa, jenis_kelamin, pekerjaan, kontak_darurat_nama, 
    kontak_darurat_hub, kontak_darurat_alamat, kontak_darurat_nomor, foto_ktp, 
    status, pin, created_at
) VALUES (
    '$id_kost', '$timestamp', '$nama_lengkap', '$alamat_ktp', '$nomor_telepon', '$durasi',
    '$tgl_mulai', '$tgl_berakhir', '$no_kamar', '$setuju_tata_tertib', '$setuju_penggunaan_data',
    '$tanda_tangan', '$tambahan_sewa', '$jenis_kelamin', '$pekerjaan', '$kontak_darurat_nama',
    '$kontak_darurat_hub', '$kontak_darurat_alamat', '$kontak_darurat_nomor', '$foto_ktp',
    '$status', '$pin', '$created_at'
)";

if ($conn->query($sql)) {
    echo json_encode([
        'success' => true,
        'id_kost' => $id_kost,
        'username' => $nomor_telepon,
        'nama' => $nama_lengkap,
        'message' => 'Pendaftaran berhasil!'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan data: ' . $conn->error
    ]);
}

$conn->close();
?>