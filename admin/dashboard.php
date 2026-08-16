<?php
// File: admin/dashboard.php

// 1. Hubungkan ke config. (Pastikan di config.php sudah ada session_start())
require_once '../includes/config.php';

/** * 2. PROTEKSI HALAMAN
 * Kita sesuaikan dengan kos/login.php yang menggunakan $_SESSION['admin'] = $admin['id']
 */
if (!isset($_SESSION['admin'])) {
    // Jika tidak ada session, lempar ke halaman login satu pintu
    header('Location: ../login/');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Dashboard Admin - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2b3d3b;    /* Hijau Gelap Alam */
            --accent: #9e5033;     /* Terracotta/Kayu */
            --bg-light: #fdfcfb;   /* Krem sangat terang */
            --surface: #ffffff;
            --border: #e5ded6;
            --text-main: #1d2a29;
            --text-muted: #7a7e7c;
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-light);
            color: var(--text-main);
            padding: 40px 20px;
            line-height: 1.6;
        }

        .container { 
            max-width: 850px; 
            margin: 0 auto; 
        }

        /* --- Header Styling --- */
        .header {
            background: var(--primary);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 15px 35px rgba(43, 61, 59, 0.15);
            color: #fff;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* Elemen dekoratif abstrak di pojok header */
        .header::after {
            content: '';
            position: absolute;
            top: -20px;
            right: -20px;
            width: 200px;
            height: 200px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            z-index: 0;
        }

        .header::before {
            content: '';
            position: absolute;
            bottom: -50px;
            right: 100px;
            width: 150px;
            height: 150px;
            border: 2px solid rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            z-index: 0;
        }

        .header-title {
            position: relative;
            z-index: 1;
        }

        .header h1 { 
            font-family: 'Playfair Display', serif;
            font-size: 32px; 
            font-weight: 600;
            margin-bottom: 8px; 
            letter-spacing: -0.5px;
        }
        
        .header .subtitle { 
            font-size: 14px; 
            font-weight: 300;
            color: #d1d9d7; 
        }

        /* --- Menu Grid Styling --- */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .menu-card {
            background: var(--surface);
            padding: 32px 24px;
            border-radius: 16px;
            text-decoration: none;
            color: var(--text-main);
            border: 1px solid var(--border);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 15px rgba(43, 61, 59, 0.02);
        }

        .menu-card:hover {
            border-color: var(--accent);
            transform: translateY(-4px);
            box-shadow: 0 12px 25px rgba(158, 80, 51, 0.08);
        }

        /* Wrapper SVG Icon */
        .menu-icon { 
            width: 54px;
            height: 54px;
            background: var(--bg-light);
            color: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            margin-bottom: 20px;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }

        .menu-card:hover .menu-icon {
            background: var(--accent);
            color: #fff;
            border-color: var(--accent);
        }

        .menu-title { 
            font-family: 'Playfair Display', serif;
            font-size: 18px; 
            font-weight: 700; 
            color: var(--primary); 
            margin-bottom: 8px; 
        }
        
        .menu-desc { 
            font-size: 13px; 
            color: var(--text-muted); 
            line-height: 1.5; 
            font-weight: 400;
        }

        /* --- Logout Button --- */
        .logout-wrap { 
            text-align: center; 
            margin-top: 40px; 
        }

        .logout-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            padding: 14px 28px;
            border-radius: 12px;
            background: transparent;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            color: #fff;
            background: var(--primary);
            border-color: var(--primary);
            box-shadow: 0 8px 20px rgba(43, 61, 59, 0.15);
            transform: translateY(-2px);
        }

        /* Badge notifikasi kecil untuk menu */
        .menu-badge {
            display: inline-block;
            background: #e67e22;
            color: white;
            font-size: 10px;
            font-weight: 600;
            padding: 2px 10px;
            border-radius: 20px;
            margin-left: 8px;
            vertical-align: middle;
        }

        @media (max-width: 650px) {
            .menu-grid { grid-template-columns: 1fr; }
            .header { padding: 30px 24px; }
            .header h1 { font-size: 26px; }
        }
    </style>
</head>
<body>

    <div class="container">
        
        <div class="header">
            <div class="header-title">
                <h1>Halo, <?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin'); ?>.</h1>
                <div class="subtitle">Kelola operasional Kost Anggrek dengan mudah di sini.</div>
            </div>
        </div>
        
        <div class="menu-grid">
            <!-- Menu 1: Data Penghuni -->
            <a href="data-penghuni.php" class="menu-card">
                <div class="menu-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </div>
                <div class="menu-title">Data Penghuni</div>
                <div class="menu-desc">Kelola profil, pembagian kamar, dan status aktif penghuni.</div>
            </a>
            
            <!-- Menu 2: Verifikasi Pembayaran -->
            <a href="verifikasi_pembayaran.php" class="menu-card">
                <div class="menu-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <div class="menu-title">Verifikasi Pembayaran</div>
                <div class="menu-desc">Proses verifikasi bukti perpanjangan sewa dari penghuni.</div>
            </a>

            <!-- Menu 3: Riwayat Pembayaran (BARU) -->
            <a href="riwayat_pembayaran.php" class="menu-card">
                <div class="menu-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <div class="menu-title">Riwayat Pembayaran</div>
                <div class="menu-desc">Lihat, edit, dan hapus semua data pembayaran perpanjangan sewa.</div>
            </a>
            
            <!-- Menu 4: Pengaturan -->
            <a href="setting.php" class="menu-card">
                <div class="menu-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                    </svg>
                </div>
                <div class="menu-title">Pengaturan</div>
                <div class="menu-desc">Konfigurasi sistem, tata tertib, dan profil pengelola.</div>
            </a>
        </div>
        
        <div class="logout-wrap">
            <a href="../logout.php" class="logout-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Keluar dari Sistem
            </a>
        </div>

    </div>

</body>
</html>