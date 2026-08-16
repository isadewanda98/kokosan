<?php
// File: admin/hapus-ktp.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/apps-script.php';

// Cek login
if (!isset($_SESSION['admin']['login']) || $_SESSION['admin']['login'] !== true) {
    header('Location: login-admin.php');
    exit;
}

$db = new KosDatabase();
$nomorWA = $_GET['wa'] ?? '';
$fileName = $_GET['file'] ?? '';

if (!empty($nomorWA)) {
    
    // 1. MENGHAPUS FILE FISIK
    if (!empty($fileName) && strpos($fileName, 'http') === false) {
        $namaFileMurni = basename($fileName);
        $pathAbsolut = __DIR__ . '/../uploads/ktp/' . $namaFileMurni;

        if (file_exists($pathAbsolut)) {
            unlink($pathAbsolut);
        }
    }

    // 2. CARI ROW_NUMBER BERDASARKAN NOMOR WA
    $cekPenghuni = $db->cariByNomor($nomorWA);
    
    if ($cekPenghuni['found']) {
        // Ambil nomor baris dari data yang ditemukan
        $rowNumber = $cekPenghuni['data']['row_number'];
        
        // 3. KOSONGKAN KOLOM KTP MENGGUNAKAN ROW_NUMBER
        $dataUpdate = [
            'Foto KTP' => '', 
            'File KTP' => ''
        ];

        // Jalankan fungsi update
        $result = $db->updatePenghuni($rowNumber, $dataUpdate);

        // Pengecekan status success dari Apps Script
        if (isset($result['success']) && $result['success']) {
            header("Location: detail-penghuni.php?wa=$nomorWA&success=KTP Berhasil Dihapus");
            exit;
        } else {
            $pesanError = $result['message'] ?? 'Gagal dari Apps Script';
            header("Location: detail-penghuni.php?wa=$nomorWA&error=" . urlencode("Gagal: $pesanError"));
            exit;
        }
        
    } else {
        header("Location: detail-penghuni.php?wa=$nomorWA&error=Nomor WA tidak ditemukan di Sheet");
        exit;
    }
} else {
    header("Location: data-penghuni.php");
    exit;
}