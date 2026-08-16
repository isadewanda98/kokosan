<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Kost Anggrek | Kost Eksklusif Putri Ambarawa</title>
    <meta name="description" content="Kost eksklusif khusus putri di Ambarawa. Fasilitas lengkap, lokasi strategis dekat RSUD dan terminal.">
    <meta name="robots" content="index, follow">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --bg-color: #f6f5ef;
            --text-dark: #2c2926;
            --text-light: #6b6661;
            --accent-brown: #8a6c57;
            --btn-color: #373330;
            --border-color: #e8e6df;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-color);
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* --- Header Minimalis --- */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(246, 245, 239, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            z-index: 1000;
            padding: 16px 0;
        }

        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap; /* Mengizinkan menu turun ke baris baru di mobile */
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 800;
            font-size: 18px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .logo-img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }

        /* Nav Links Tanpa Burger */
        .nav-links {
            display: flex;
            gap: 16px;
            width: 100%;
            justify-content: space-between;
            margin-top: 16px;
            order: 3; /* Memindahkan menu ke baris bawah pada mobile */
            overflow-x: auto;
            white-space: nowrap;
            scrollbar-width: none; /* Firefox */
        }
        
        .nav-links::-webkit-scrollbar {
            display: none; /* Chrome/Safari */
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-light);
            font-size: 13px; /* Ukuran font disesuaikan untuk mobile */
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: var(--text-dark);
        }

        .header-actions {
            display: flex;
            align-items: center;
        }

        .btn-login {
            background: var(--accent-brown);
            color: white !important;
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 13px !important;
            text-decoration: none;
            font-weight: 500;
            transition: opacity 0.3s;
        }

        .btn-login:hover {
            opacity: 0.9;
        }

        /* --- Hero Section --- */
        .hero {
            padding: 160px 0 80px; /* Padding atas ditambah agar tidak tertutup header 2 baris */
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 40px;
            align-items: center;
        }

        .hero-text {
            padding-right: 0;
        }

        .hero-subtitle {
            color: var(--accent-brown);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 20px;
            display: block;
        }

        .hero h1 {
            font-size: 42px;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 24px;
            color: var(--text-dark);
            letter-spacing: -1px;
        }

        .hero p {
            font-size: 16px;
            color: var(--text-light);
            margin-bottom: 32px;
            max-width: 90%;
            line-height: 1.6;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: var(--btn-color);
            color: white;
            padding: 16px 32px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            font-size: 15px;
            transition: background 0.3s;
        }

        .btn-primary:hover {
            background: #222;
        }

        .hero-stats {
            display: flex;
            gap: 24px;
            margin-top: 40px;
            border-top: 1px solid var(--border-color);
            padding-top: 24px;
        }

        .stat h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .stat p {
            font-size: 12px;
            margin: 0;
        }

        .hero-image {
            width: 100%;
        }

        .hero-image img {
            width: 100%;
            height: auto;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.06);
            object-fit: cover;
        }

        /* --- Global Sections --- */
        .section {
            padding: 80px 0;
        }

        .section-title {
            text-align: center;
            margin-bottom: 48px;
        }

        .section-title h2 {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
        }

        .section-title p {
            color: var(--text-light);
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr;
            gap: 40px;
            align-items: center;
        }

        .feature-list {
            list-style: none;
            margin-top: 20px;
        }

        .feature-list li {
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--text-light);
        }

        .feature-list i {
            color: var(--accent-brown);
        }

        .grid-image img {
            width: 100%;
            border-radius: 24px;
            object-fit: cover;
        }

        /* Fasilitas */
        .facility-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .facility-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02);
            border: 1px solid var(--border-color);
        }

        .facility-card i {
            font-size: 24px;
            color: var(--accent-brown);
            margin-bottom: 12px;
        }

        .facility-card h4 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .facility-card p {
            font-size: 13px;
            color: var(--text-light);
        }

        /* Lokasi */
        .location-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }
        
        .location-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .location-name { display: flex; align-items: center; gap: 12px; font-weight: 500;}
        .location-name i { color: var(--accent-brown); }
        .distance { background: #e8e6df; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;}

        .map-placeholder iframe {
            width: 100%;
            height: 300px;
            border-radius: 24px;
            border: none;
        }

        /* Aturan */
        .rules-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }
        .rule-card {
            background: white;
            padding: 32px;
            border-radius: 24px;
            border: 1px solid var(--border-color);
        }
        .rule-card h4 { font-size: 18px; margin-bottom: 16px; display: flex; align-items: center; gap: 10px;}
        .rule-card.dilarang h4 i { color: #d9534f; }
        .rule-card.wajib h4 i { color: #5cb85c; }
        .rule-card ul { list-style: none; }
        .rule-card li { margin-bottom: 10px; color: var(--text-light); font-size: 14px; display: flex; gap: 10px; align-items: center;}

        /* CTA & Footer */
        .cta {
            background: var(--text-dark);
            color: var(--bg-color);
            text-align: center;
            padding: 80px 20px;
        }
        .cta h2 { font-size: 32px; margin-bottom: 16px; }
        .cta p { margin-bottom: 32px; opacity: 0.8; }
        .btn-cta { background: var(--bg-color); color: var(--text-dark); padding: 16px 32px; border-radius: 50px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 10px;}

        .footer {
            background: var(--bg-color);
            border-top: 1px solid var(--border-color);
            padding: 40px 20px;
            text-align: center;
            color: var(--text-light);
            font-size: 14px;
        }
        .footer-links { display: flex; justify-content: center; gap: 24px; margin-bottom: 24px; flex-wrap: wrap; }
        .footer-links a { color: var(--text-light); text-decoration: none; }

        /* --- Media Queries (Desktop View) --- */
        @media (min-width: 992px) {
            .nav { 
                flex-wrap: nowrap; /* Mengembalikan ke 1 baris untuk desktop */
            }
            .nav-links {
                width: auto;
                order: 0; /* Mengembalikan urutan letak ke tengah */
                margin-top: 0;
                gap: 32px;
                justify-content: center;
            }
            .nav-links a {
                font-size: 14px;
            }
            .btn-login {
                padding: 10px 24px;
                font-size: 14px !important;
            }
            .hero { padding: 160px 0 100px; }
            .hero-grid { grid-template-columns: 1fr 1fr; gap: 60px; }
            .hero h1 { font-size: 64px; }
            .hero p { font-size: 18px; }
            .hero-text { padding-right: 40px; }
            
            .grid-2 { grid-template-columns: 1fr 1fr; gap: 60px; }
            .facility-grid { grid-template-columns: repeat(4, 1fr); }
            .location-grid { grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
            .rules-grid { grid-template-columns: 1fr 1fr; gap: 40px; }
        }
    </style>
</head>
<body>

    <!-- Header Baru (Tanpa Burger Menu) -->
    <header class="header">
        <div class="container nav">
            <!-- Logo (Kiri) -->
            <a href="#" class="logo">
                <img src="https://kostanggrekambarawa.my.id/p/img/logoo.jpeg" alt="Logo" class="logo-img" onerror="this.src='https://placehold.co/100/2c2926/fff?text=K'">
                Kost Anggrek
            </a>
            
            <!-- Navigasi -->
            <div class="nav-links">
                <a href="#tentang">Tentang</a>
                <a href="#fasilitas">Fasilitas</a>
                <a href="#lokasi">Lokasi</a>
                <a href="#aturan">Aturan</a>
            </div>

            <!-- Tombol Login (Kanan) -->
            <div class="header-actions">
                <a href="login/" class="btn-login"><i class="fas fa-sign-in-alt"></i> Login</a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-text">
                <span class="hero-subtitle">Khusus Putri</span>
                <h1>Kost nyaman <br>di Ambarawa</h1>
                <p>Kost eksklusif dengan lokasi strategis, fasilitas lengkap, dan lingkungan yang asri — dirancang untuk ketenangan dan kenyamanan harian Anda.</p>
                <a href="https://wa.link/v4qc8t" target="_blank" class="btn-primary">
                    Daftar Sekarang <i class="fas fa-arrow-right"></i>
                </a>
                
                <div class="hero-stats">
                    <div class="stat">
                        <h3>1-2 Min</h3>
                        <p>Ke RSUD & Terminal</p>
                    </div>
                    <div class="stat">
                        <h3>24 Jam</h3>
                        <p>Akses & Keamanan</p>
                    </div>
                </div>
            </div>
            <div class="hero-image">
                <img src="https://kostanggrekambarawa.my.id/p/img/gambar1.jpg" alt="Interior Kost Anggrek" onerror="this.src='https://placehold.co/800x600/e8e6df/6b6661?text=Foto+Kamar+Kost'">
            </div>
        </div>
    </section>

    <!-- Tentang -->
    <section id="tentang" class="section">
        <div class="container grid-2">
            <div class="grid-text">
                <h2 style="font-size: 32px; font-weight: 700; margin-bottom: 20px;">Lingkungan asri & kekeluargaan</h2>
                <p style="color: var(--text-light); margin-bottom: 20px;">Kost Anggrek menghadirkan hunian khusus putri yang mengutamakan privasi, kenyamanan, dan keamanan. Berada di lokasi strategis Ambarawa, kami menghadirkan tempat tinggal yang ideal untuk mendukung aktivitas sehari-hari Anda.</p>
                <ul class="feature-list">
                    <li><i class="fas fa-check"></i> Lingkungan asri dan sejuk</li>
                    <li><i class="fas fa-check"></i> Suasana kekeluargaan</li>
                    <li><i class="fas fa-check"></i> Akses mudah ke berbagai fasilitas publik</li>
                </ul>
            </div>
            <div class="grid-image">
                <img src="https://kostanggrekambarawa.my.id/p/img/gambar2.jpg" alt="Suasana Kost" onerror="this.src='https://placehold.co/800x600/e8e6df/6b6661?text=Suasana+Kost'">
            </div>
        </div>
    </section>

    <!-- Fasilitas -->
    <section id="fasilitas" class="section" style="background-color: white;">
        <div class="container">
            <div class="section-title">
                <h2>Fasilitas Lengkap</h2>
                <p>Kenyamanan Anda adalah prioritas kami</p>
            </div>
            <div class="facility-grid">
                <div class="facility-card">
                    <i class="fas fa-wifi"></i>
                    <h4>WiFi Cepat</h4>
                    <p>Internet stabil 24 jam</p>
                </div>
                <div class="facility-card">
                    <i class="fas fa-fan"></i>
                    <h4>AC/Kipas</h4>
                    <p>Kamar sejuk & nyaman</p>
                </div>
                <div class="facility-card">
                    <i class="fas fa-shower"></i>
                    <h4>Kamar Mandi</h4>
                    <p>Dalam & Luar tersedia</p>
                </div>
                <div class="facility-card">
                    <i class="fas fa-bed"></i>
                    <h4>Kasur Nyaman</h4>
                    <p>Furnitur kualitas terbaik</p>
                </div>
                <div class="facility-card">
                    <i class="fas fa-motorcycle"></i>
                    <h4>Area Parkir</h4>
                    <p>Aman untuk motor & mobil</p>
                </div>
                <div class="facility-card">
                    <i class="fas fa-water"></i>
                    <h4>Air Bersih</h4>
                    <p>Sumber air melimpah</p>
                </div>
                <div class="facility-card">
                    <i class="fas fa-shield-alt"></i>
                    <h4>CCTV</h4>
                    <p>Pemantauan keamanan 24/7</p>
                </div>
                <div class="facility-card">
                    <i class="fas fa-tshirt"></i>
                    <h4>Area Jemur</h4>
                    <p>Luas dan terpapar matahari</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Lokasi -->
    <section id="lokasi" class="section">
        <div class="container">
            <div class="section-title">
                <h2>Lokasi Strategis</h2>
                <p>Dekat dengan pusat aktivitas di Ambarawa</p>
            </div>
            <div class="location-grid">
                <div class="location-list">
                    <div class="location-item">
                        <div class="location-name"><i class="fas fa-hospital"></i> RSUD Ambarawa</div>
                        <div class="distance">1 menit</div>
                    </div>
                    <div class="location-item">
                        <div class="location-name"><i class="fas fa-bus"></i> Terminal Ambarawa</div>
                        <div class="distance">1 menit</div>
                    </div>
                    <div class="location-item">
                        <div class="location-name"><i class="fas fa-landmark"></i> Monumen Palagan</div>
                        <div class="distance">1 menit</div>
                    </div>
                    <div class="location-item">
                        <div class="location-name"><i class="fas fa-train"></i> Museum Kereta Api</div>
                        <div class="distance">2 menit</div>
                    </div>
                    <div class="location-item">
                        <div class="location-name"><i class="fas fa-store"></i> Pasar & Alun-alun</div>
                        <div class="distance">3 menit</div>
                    </div>
                </div>
                <div class="map-placeholder">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126766.14147994065!2d110.35812496297548!3d-7.262219296052434!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7080253180b2a9%3A0x2f3b8abf78b5d1b2!2sAmbarawa%2C%20Kec.%20Ambarawa%2C%20Kabupaten%20Semarang%2C%20Jawa%20Tengah!5e0!3m2!1sid!2sid!4v1700000000000!5m2!1sid!2sid" loading="lazy"></iframe>
                </div>
            </div>
        </div>
    </section>

    <!-- Aturan -->
    <section id="aturan" class="section" style="background-color: white;">
        <div class="container">
            <div class="section-title">
                <h2>Tata Tertib</h2>
                <p>Demi menjaga kenyamanan dan ketertiban bersama</p>
            </div>
            <div class="rules-grid">
                <div class="rule-card dilarang">
                    <h4><i class="fas fa-times-circle"></i> Dilarang</h4>
                    <ul>
                        <li><i class="fas fa-minus"></i> Membawa tamu laki-laki ke dalam kamar</li>
                        <li><i class="fas fa-minus"></i> Merokok di area dalam kosan</li>
                        <li><i class="fas fa-minus"></i> Membawa hewan peliharaan</li>
                        <li><i class="fas fa-minus"></i> Membuang sampah sembarangan</li>
                    </ul>
                </div>
                <div class="rule-card wajib">
                    <h4><i class="fas fa-check-circle"></i> Wajib</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Menjaga kebersihan kamar & area umum</li>
                        <li><i class="fas fa-check"></i> Saling menjaga ketenangan beristirahat</li>
                        <li><i class="fas fa-check"></i> Melaporkan segera jika ada fasilitas rusak</li>
                        <li><i class="fas fa-check"></i> Membayar iuran sewa tepat pada waktunya</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta">
        <div class="container">
            <h2>Tertarik menjadi bagian dari kami?</h2>
            <p>Kamar sangat terbatas. Hubungi admin sekarang untuk mengecek ketersediaan.</p>
            <a href="https://wa.link/v4qc8t" target="_blank" class="btn-cta">
                <i class="fab fa-whatsapp"></i> Chat Admin via WhatsApp
            </a>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-links">
                <a href="#tentang">Tentang</a>
                <a href="#fasilitas">Fasilitas</a>
                <a href="#lokasi">Lokasi</a>
                <a href="#aturan">Aturan</a>
            </div>
            <p>© 2026 Kost Anggrek Ambarawa. Jl. Raya Ambarawa, Kab. Semarang.</p>
        </div>
    </footer>

</body>
</html>