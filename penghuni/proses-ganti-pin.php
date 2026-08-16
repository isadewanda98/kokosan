<?php
// File: penghuni/proses-ganti-pin.php
require_once '../includes/config.php';

// 1. CEK LOGIN SATU PINTU
if (!isset($_SESSION['penghuni_id'])) {
    header('Location: ../kos/login.php');
    exit;
}

$id_kost = $_SESSION['penghuni_id'];

// 2. TANGKAP DATA DARI FORM
$pin_lama = $_POST['pin_lama'] ?? '';
$pin_baru = $_POST['pin_baru'] ?? '';
$pin_konfirmasi = $_POST['pin_konfirmasi'] ?? '';

// 3. VALIDASI INPUT DASAR
if (empty($pin_lama) || empty($pin_baru) || empty($pin_konfirmasi)) {
    header('Location: ganti-pin.php?error=empty');
    exit;
}

// Validasi harus 6 digit angka
if (!preg_match('/^[0-9]{6}$/', $pin_baru)) {
    header('Location: ganti-pin.php?error=digit');
    exit;
}

// Validasi kecocokan konfirmasi PIN baru
if ($pin_baru !== $pin_konfirmasi) {
    header('Location: ganti-pin.php?error=mismatch');
    exit;
}

// Validasi agar PIN baru tidak sama dengan PIN lama
if ($pin_lama == $pin_baru) {
    header('Location: ganti-pin.php?error=same');
    exit;
}

try {
    // 4. VERIFIKASI PIN LAMA KE DATABASE
    $stmt = $pdo->prepare("SELECT pin FROM penghuni WHERE id_kost = ?");
    $stmt->execute([$id_kost]);
    $user = $stmt->fetch();

    if (!$user || $user['pin'] !== $pin_lama) {
        // Jika PIN lama di database tidak cocok dengan yang diinput
        header('Location: ganti-pin.php?error=invalid');
        exit;
    }

    // 5. PROSES UPDATE PIN BARU
    $update = $pdo->prepare("UPDATE penghuni SET pin = ? WHERE id_kost = ?");
    $update->execute([$pin_baru, $id_kost]);

    // Berhasil! Lempar kembali ke halaman ganti-pin dengan notifikasi sukses
    header('Location: ganti-pin.php?success=1');
    exit();

} catch (PDOException $e) {
    // Jika ada error database
    die("Terjadi kesalahan sistem: " . $e->getMessage());
}