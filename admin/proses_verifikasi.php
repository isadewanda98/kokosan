<?php
session_start();
require_once dirname(__DIR__) . '/includes/config.php';

// Cek login admin
if (!isset($_SESSION['admin'])) {
    header('Location: ../login/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pembayaran_id = $_POST['pembayaran_id'] ?? 0;
    $id_kost = $_POST['id_kost'] ?? '';
    $aksi = $_POST['aksi'] ?? '';
    
    if (empty($pembayaran_id) || empty($id_kost) || empty($aksi)) {
        $_SESSION['error'] = 'Data tidak lengkap. Silakan coba lagi.';
        header('Location: verifikasi_pembayaran.php');
        exit;
    }
    
    try {
        if ($aksi == 'verifikasi') {
            // Update status pembayaran menjadi diverifikasi
            $stmt = $pdo->prepare("UPDATE pembayaran SET status = 'diverifikasi', diverifikasi_pada = NOW() WHERE id = ?");
            $stmt->execute([$pembayaran_id]);
            
            $_SESSION['message'] = "Pembayaran berhasil diverifikasi. Silakan tentukan periode sewa baru untuk penghuni.";
            
        } elseif ($aksi == 'setujui') {
            $sewa_mulai_baru = $_POST['sewa_mulai_baru'] ?? '';
            $sewa_selesai_baru = $_POST['sewa_selesai_baru'] ?? '';
            
            if (empty($sewa_mulai_baru) || empty($sewa_selesai_baru)) {
                $_SESSION['error'] = "Periode baru harus diisi lengkap.";
                header('Location: verifikasi_pembayaran.php');
                exit;
            }
            
            // Validasi tanggal
            if (strtotime($sewa_mulai_baru) > strtotime($sewa_selesai_baru)) {
                $_SESSION['error'] = "Tanggal mulai tidak boleh lebih besar dari tanggal selesai.";
                header('Location: verifikasi_pembayaran.php');
                exit;
            }
            
            // Mulai transaksi
            $pdo->beginTransaction();
            
            // Update status pembayaran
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
            
            // Commit transaksi
            $pdo->commit();
            
            $_SESSION['message'] = "Periode sewa berhasil diperbarui. Status: Lunas.";
            
        } else {
            $_SESSION['error'] = "Aksi tidak dikenal.";
        }
        
    } catch (PDOException $e) {
        // Rollback jika ada error
        if (isset($pdo)) $pdo->rollBack();
        $_SESSION['error'] = "Terjadi kesalahan database: " . $e->getMessage();
    } catch (Exception $e) {
        if (isset($pdo)) $pdo->rollBack();
        $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
    }
    
    header('Location: verifikasi_pembayaran.php');
    exit;
} else {
    header('Location: verifikasi_pembayaran.php');
    exit;
}
?>