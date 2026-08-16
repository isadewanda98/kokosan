<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Formulir Pendaftaran Sewa Kost - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #111827;
            --accent: #ea580c; 
            --accent-hover: #c2410c;
            --bg: #f9fafb;
            --surface: #ffffff;
            --border: #e5e7eb;
            --text-main: #374151;
            --text-muted: #6b7280;
            --danger-bg: #fef2f2;
            --danger-border: #fca5a5;
            --danger-text: #b91c1c;
            --success-bg: #f0fdf4;
            --success-border: #bbf7d0;
            --success-text: #15803d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif; 
        }

        body {
            background-color: var(--bg);
            color: var(--text-main);
            line-height: 1.7;
            padding: 40px 20px;
            -webkit-font-smoothing: antialiased;
        }

        .wrapper {
            max-width: 800px; 
            margin: auto;
        }

        /* Header Form */
        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .logo {
            width: 72px;
            height: 72px;
            margin: 0 auto 20px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        .logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .form-header h1 {
            font-size: 26px;
            font-weight: 700;
            color: var(--primary);
            letter-spacing: -0.02em;
            margin-bottom: 8px;
        }
        .form-header p {
            color: var(--text-muted);
            font-size: 15px;
        }

        /* Peraturan Section - Accordion Style */
        .peraturan-container {
            background: var(--surface);
            border-radius: 16px;
            margin-bottom: 40px;
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .peraturan-header {
            background: #fdfdfd;
            border-bottom: 1px solid var(--border);
            padding: 24px 32px;
            text-align: center;
        }

        .peraturan-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .peraturan-content {
            padding: 10px 32px 24px 32px;
        }

        .peraturan-section {
            border-bottom: 1px solid var(--border);
        }

        .peraturan-section:last-child {
            border-bottom: none;
        }

        /* Toggle Button */
        .peraturan-toggle {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: none;
            border: none;
            padding: 24px 0;
            cursor: pointer;
            text-align: left;
            transition: color 0.2s ease;
        }

        .peraturan-toggle h3 {
            font-size: 17px;
            font-weight: 600;
            color: var(--primary);
            margin: 0;
            transition: color 0.2s ease;
        }

        .peraturan-toggle:hover h3 {
            color: var(--accent);
        }

        .peraturan-toggle svg {
            width: 20px;
            height: 20px;
            color: var(--text-muted);
            transition: transform 0.3s ease, color 0.2s ease;
            flex-shrink: 0;
            margin-left: 16px;
        }

        .peraturan-toggle.active h3 {
            color: var(--accent);
        }

        .peraturan-toggle.active svg {
            transform: rotate(180deg);
            color: var(--accent);
        }

        /* Collapsible Content */
        .peraturan-collapse {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }

        .peraturan-body {
            padding-bottom: 24px;
        }

        .peraturan-body h4 {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary);
            margin: 20px 0 12px 0;
        }

        .peraturan-body p {
            margin-bottom: 16px;
            font-size: 15px;
        }

        .peraturan-body p strong {
            color: var(--primary);
            font-weight: 600;
        }

        .peraturan-body ul, .peraturan-body ol {
            margin-left: 20px;
            margin-bottom: 16px;
        }

        .peraturan-body li {
            margin-bottom: 10px;
            font-size: 15px;
            padding-left: 8px;
        }

        /* Callouts / Kotak Peringatan */
        .peraturan-body .highlight, 
        .peraturan-body .warning {
            padding: 16px 20px;
            border-radius: 8px;
            font-size: 14.5px;
            margin: 20px 0;
            line-height: 1.6;
        }

        .peraturan-body .highlight {
            background: var(--success-bg);
            border-left: 4px solid var(--success-border);
            color: var(--success-text);
        }

        .peraturan-body .highlight strong {
            color: #166534;
        }

        .peraturan-body .warning {
            background: var(--danger-bg);
            border-left: 4px solid var(--danger-border);
            color: var(--danger-text);
        }

        /* Layout Kartu Form */
        .section-card {
            background: var(--surface);
            border-radius: 16px;
            padding: 32px;
            margin-bottom: 24px;
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .section-card.accent {
            border-top: 4px solid var(--accent);
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 24px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        .full-width {
            grid-column: span 2;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        label {
            font-size: 14px;
            font-weight: 500;
            color: var(--primary);
            margin-bottom: 8px;
        }
        label span.required { color: var(--accent); }
        
        input[type="text"], 
        input[type="date"], 
        input[type="password"], 
        select, 
        textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 15px;
            color: var(--primary);
            background: #fff;
            transition: all 0.2s ease;
        }
        
        input::placeholder, textarea::placeholder {
            color: #9ca3af;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.1);
        }
        
        textarea { resize: vertical; min-height: 80px; }
        .helper-text { font-size: 13px; color: var(--text-muted); margin-top: 8px; }

        /* File Upload */
        .file-upload {
            border: 2px dashed var(--border);
            padding: 32px 20px;
            text-align: center;
            border-radius: 8px;
            background: #fafafa;
            transition: 0.2s;
        }
        
        .file-upload:hover { 
            border-color: #d1d5db; 
            background: #f3f4f6; 
        }
        
        .upload-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        
        .upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: white;
            color: var(--primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.2s;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        .upload-btn:hover {
            border-color: var(--text-muted);
            background: #f9fafb;
        }
        
        .file-name-display {
            font-size: 13px;
            color: var(--text-muted);
            word-break: break-all;
        }
        
        .file-name-display span {
            color: var(--primary);
            font-weight: 500;
        }

        .privacy-info {
            background: #f3f4f6;
            padding: 16px;
            border-radius: 8px;
            margin-top: 16px;
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.6;
        }
        .privacy-info strong {
            color: var(--primary);
        }

        /* Checkbox Khusus */
        .checkbox-container {
            background: #fff;
            border: 1px solid var(--border);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 16px;
            display: flex;
            align-items: flex-start;
            gap: 16px;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .checkbox-container:hover {
            border-color: #d1d5db;
        }
        
        .checkbox-container.error {
            background: var(--danger-bg);
            border-color: var(--danger-border);
            animation: shake 0.4s ease-in-out;
        }
        
        .checkbox-container input {
            margin-top: 3px;
            width: 18px;
            height: 18px;
            accent-color: var(--accent);
            cursor: pointer;
        }
        
        .checkbox-label {
            display: flex;
            flex-direction: column;
        }
        
        .checkbox-title {
            font-size: 15px;
            font-weight: 600;
            color: var(--primary);
        }
        
        .checkbox-desc {
            font-size: 14px;
            color: var(--text-muted);
            margin-top: 4px;
            line-height: 1.5;
        }

        /* Submit Button */
        .btn-submit {
            background-color: var(--accent);
            color: white;
            padding: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: 600;
            margin-top: 16px;
            transition: 0.2s;
        }
        
        .btn-submit:hover {
            background-color: var(--accent-hover);
        }

        @keyframes shake {
            0% { transform: translateX(0); }
            25% { transform: translateX(-4px); }
            50% { transform: translateX(4px); }
            75% { transform: translateX(-4px); }
            100% { transform: translateX(0); }
        }

        @media (max-width: 600px) {
            body { padding: 20px 16px; }
            .form-grid { grid-template-columns: 1fr; gap: 20px; }
            .full-width { grid-column: span 1; }
            .section-card { padding: 24px 20px; }
            .peraturan-header { padding: 20px; }
            .peraturan-content { padding: 10px 20px 24px 20px; }
            .upload-buttons { flex-direction: column; }
            .upload-btn { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

    <div class="wrapper">
        <div class="form-header">
            <div class="logo">
                <img src="https://kostanggrekambarawa.my.id/p/img/logoo.jpeg" alt="Kost Anggrek">
            </div>
            <h1>Form Pendaftaran Sewa</h1>
            <p>Lengkapi data di bawah ini untuk proses administrasi</p>
        </div>

        <div class="peraturan-container">
            <div class="peraturan-header">
                <h2>Perjanjian Sewa & Tata Tertib</h2>
            </div>
            <div class="peraturan-content">
                
                <div class="peraturan-section">
                    <button type="button" class="peraturan-toggle">
                        <h3>Perjanjian Pembayaran DP (Uang Tanda Jadi)</h3>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="peraturan-collapse">
                        <div class="peraturan-body">
                            <p>DP (uang tanda jadi) berfungsi untuk mengamankan kamar agar tidak diberikan ke orang lain sebelum kamar ditempati sesuai kesepakatan tanggal.</p>
                            <p><strong>Masa sewa tidak otomatis dimulai sejak tanggal pembayaran DP.</strong> Masa sewa baru akan dihitung sejak penghuni benar-benar menempati kamar pada tanggal yang telah disepakati, dan telah melakukan pelunasan pembayaran sewa pada tanggal tersebut.</p>
                            
                            <div class="warning">
                                Jika setelah DP dibayarkan tidak ada kepastian masuk dalam waktu 7 hari sejak tanggal yang disepakati, maka:
                                <ul style="margin-top: 12px; margin-bottom: 0;">
                                    <li>Kamar bisa dialihkan ke calon penghuni lain melalui persetujuan dengan pihak yang sudah membayar DP.</li>
                                    <li>Jika pihak yang membayar DP menyetujui, maka DP dikembalikan secara penuh (selama kamar belum ditempati sama sekali).</li>
                                </ul>
                            </div>
                            
                            <p><strong>Contoh:</strong> Jika kesepakatan masuk tanggal 10 Juli dan masih sebatas pembayaran DP, namun sampai 17 Juli belum ada kepastian kapan akan ditempati, maka kamar bisa kami berikan ke orang lain tentunya setelah mendapatkan konfirmasi dari pihak pembayar DP awal dan DP bisa dikembalikan.</p>
                            <p>Jika ingin masa sewa dihitung dari tanggal yang disepakati, maka pembayaran harus dilakukan secara penuh.</p>
                            <p>Jika kamar sudah ditempati sesuai tanggal yang disepakati, maka DP akan dianggap sebagai bagian dari pembayaran sewa dan <strong>tidak bisa dikembalikan</strong>.</p>
                            <p>Calon penghuni diharapkan aktif berkomunikasi terkait jadwal penempatan agar tidak terjadi kesalahpahaman.</p>
                        </div>
                    </div>
                </div>

                <div class="peraturan-section">
                    <button type="button" class="peraturan-toggle">
                        <h3>Perpanjangan Sewa Kamar Kos</h3>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="peraturan-collapse">
                        <div class="peraturan-body">
                            <p>Penghuni yang ingin mengakhiri sewa kos untuk bulan berikutnya wajib memberikan pemberitahuan paling lambat <strong>H-15 (15 hari sebelum masa sewa berakhir)</strong>, atau secepatnya.</p>
                            <p>Jika hingga H-15 tidak ada konfirmasi dari penghuni untuk mengakhiri sewa, maka secara otomatis <strong>dianggap memperpanjang</strong> masa sewa untuk bulan berikutnya.</p>
                            <p>Pembayaran sewa wajib dilakukan maksimal di hari terakhir masa sewa sebelumnya.</p>
                            <p><strong>Contoh:</strong> Jika masa sewa habis tanggal 16 Januari, maka pembayaran untuk bulan berikutnya harus sudah dibayarkan sebelum atau pada tanggal 16 Januari.</p>
                        </div>
                    </div>
                </div>

                <div class="peraturan-section">
                    <button type="button" class="peraturan-toggle">
                        <h3>Peraturan & Tata Tertib Kost Anggrek</h3>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="peraturan-collapse">
                        <div class="peraturan-body">
                            <p>Formulir ini berfungsi untuk memastikan penyewa memahami dan menyetujui aturan yang berlaku selama tinggal di kost. Dengan mengisi formulir ini, penyewa menyatakan komitmen untuk mematuhi tata tertib dan menjaga kenyamanan bersama.</p>
                            
                            <h4>Persyaratan Sewa:</h4>
                            <ul>
                                <li>Wajib memiliki Kartu Tanda Penduduk (KTP) yang masih berlaku dan menyerahkan fotokopi kartu tersebut sebanyak dua lembar kepada pemilik Kost.</li>
                                <li>Uang sewa wajib dilunasi sebelum menempati Kost.</li>
                            </ul>

                            <h4>Larangan Keras:</h4>
                            <ul>
                                <li>Dilarang membawa binatang peliharaan (kucing, anjing, dsb).</li>
                                <li>Dilarang tegas membawa tamu laki-laki (pacar) masuk ke dalam kamar Kost.</li>
                                <li>Dilarang merokok di dalam kamar, diwajibkan di luar kamar.</li>
                                <li>Dilarang keras mengonsumsi, memakai, atau menggunakan NARKOBA, MINUMAN KERAS, maupun barang-barang berbahaya lainnya.</li>
                                <li>Dilarang tegas melakukan tindakan asusila.</li>
                                <li>Dilarang membuang pembalut, tisu, bungkus sampo, atau sampah ke dalam kloset/saluran pembuangan air.</li>
                                <li>Dilarang menghilangkan kunci. Jika kunci hilang, penghuni bersangkutan wajib mengganti.</li>
                                <li>Tidak diperkenankan mengganggu sesama penghuni dengan suara berisik (musik/bernyanyi) volume keras.</li>
                            </ul>

                            <div class="warning">
                                Jika penghuni kost melanggar peraturan dan menyebabkan ketidaknyamanan bagi penghuni lain maupun pengelola, maka pengelola kost tidak akan segan untuk menegur. Jika pelanggaran terus berlanjut, pengelola berhak untuk mengeluarkan penghuni tersebut dari kost.
                            </div>

                            <h4>Hak Pemilik Kost:</h4>
                            <ul>
                                <li>Melakukan inspeksi rutin terhadap kondisi properti dengan pemberitahuan sebelumnya kepada penyewa.</li>
                                <li>Meminta ganti rugi apabila penghuni merusak fasilitas secara sengaja, bukan karena faktor keausan barang.</li>
                                <li>Meminta ganti rugi sesuai harga barang apabila penghuni menghilangkan fasilitas (contoh: kunci kamar).</li>
                                <li>Menanyakan kepada penghuni apakah akan melanjutkan sewa atau tidak jika periode kontrak sudah mendekati masa habis.</li>
                                <li>Mengakhiri kontrak sewa apabila penyewa melanggar ketentuan atau tidak melakukan pembayaran setelah diberi peringatan.</li>
                            </ul>

                            <h4>Hak Penyewa Kost:</h4>
                            <ul>
                                <li>Memanfaatkan properti serta fasilitas yang tersedia: Kamar, ruang tamu, dapur, dan kamar mandi.</li>
                                <li>Fasilitas listrik digunakan untuk peralatan elektronik sehari-hari wajar (HP, laptop, lampu). Penggunaan berdaya besar (contoh: mesin cuci) dikenakan biaya tambahan Rp100.000.</li>
                                <li>Mengajukan perpanjangan kontrak sewa yang dapat dilanjutkan dengan ketentuan baru yang disepakati bersama.</li>
                                <li>Mengakhiri kontrak sewa sesuai dengan ketentuan, dengan syarat pemberitahuan maksimal H-15 sebelum masa sewa berakhir.</li>
                            </ul>

                            <div class="highlight">
                                <strong>Catatan Penting:</strong> Penghuni wajib mengikuti peraturan terbaru yang dibuat oleh pengelola demi kenyamanan bersama. Peraturan terbaru bersifat pengaturan lingkungan tinggal dan tidak mengubah biaya kontrak (harga sewa) yang telah disepakati.
                            </div>

                            <h4>Himbauan:</h4>
                            <ul>
                                <li>Patuhi peraturan sesepele apa pun.</li>
                                <li>Jaga dan rawat fasilitas kost. Segera laporkan apabila terdapat fasilitas yang rusak.</li>
                                <li>Keamanan barang berharga pribadi adalah tanggung jawab masing-masing penghuni.</li>
                                <li>Jaga ketenangan lingkungan kost, kebersihan dapur bersama, dan kebersihan lingkungan.</li>
                                <li>Hemat air (menutup keran) dan hemat listrik (mematikan lampu/elektronik yang tidak dipakai).</li>
                            </ul>

                            <h4>Resolusi Masalah:</h4>
                            <p><strong>Musyawarah untuk Mufakat:</strong> Apabila terjadi perselisihan, Para Pihak sepakat untuk menyelesaikannya terlebih dahulu melalui musyawarah secara kekeluargaan.</p>
                            <p><strong>Hal-hal yang Belum Diatur:</strong> Segala hal yang belum tercantum akan diatur dan disepakati di lain waktu melalui Syarat & Ketentuan terbaru.</p>

                            <div class="highlight" style="margin-bottom: 0;">
                                <strong>Informasi Tambahan:</strong><br>
                                Peraturan dapat berubah sewaktu-waktu sesuai kebutuhan. Setiap perubahan akan diumumkan tertulis di area umum.<br><br>
                                Formulir pendaftaran dan kontrak ini hanya diisi <strong>satu kali saat awal masuk kost</strong>. Untuk masa perpanjangan, tidak perlu mengisi ulang formulir ini. Harga sewa kamar akan mengikuti harga terbaru saat perpanjangan.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <form id="pendaftaranForm" action="proses_input.php" method="POST" enctype="multipart/form-data">
            
            <div class="section-card">
                <div class="card-title">Data Diri Penghuni</div>
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="nama_lengkap" placeholder="Sesuai KTP" required autofocus>
                    </div>
                    <div class="form-group">
                        <label>Jenis Kelamin <span class="required">*</span></label>
                        <select name="jenis_kelamin" required>
                            <option value="" disabled selected>-- Pilih --</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Pekerjaan <span class="required">*</span></label>
                        <select name="pekerjaan" required>
                            <option value="" disabled selected>-- Pilih --</option>
                            <option value="Mahasiswa">Mahasiswa</option>
                            <option value="Karyawan Swasta">Karyawan Swasta</option>
                            <option value="PNS">PNS</option>
                            <option value="Wiraswasta">Wiraswasta</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label>Nomor WhatsApp <span class="required">*</span></label>
                        <input type="text" name="nomor_telepon" placeholder="Contoh: 08123456789" required>
                        <div class="helper-text">Penting: Digunakan sebagai Username Login ke sistem.</div>
                    </div>
                    <div class="form-group full-width">
                        <label>Alamat KTP <span class="required">*</span></label>
                        <textarea name="alamat_ktp" rows="2" placeholder="Masukkan alamat lengkap sesuai identitas" required></textarea>
                    </div>
                </div>
            </div>

            <div class="section-card">
                <div class="card-title">Rencana Sewa</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nomor Kamar <span class="required">*</span></label>
                        <select name="no_kamar" required>
                            <option value="" disabled selected>-- Pilih Kamar --</option>
                            <option value="1">Kamar 01</option>
                            <option value="2">Kamar 02</option>
                            <option value="3">Kamar 03</option>
                            <option value="4">Kamar 04</option>
                            <option value="5">Kamar 05</option>
                            <option value="6">Kamar 06</option>
                            <option value="7">Kamar 07</option>
                            <option value="8">Kamar 08</option>
                            <option value="9">Kamar 09</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Durasi Sewa (Perkiraan, Bisa Diperpanjang) <span class="required">*</span></label>
                        <input type="text" name="durasi" placeholder="Contoh: 3 Bulan / 1 Tahun" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Mulai Masuk <span class="required">*</span></label>
                        <input type="date" name="tgl_mulai" required>
                    </div>
                    <div class="form-group full-width">
                        <label>Biaya Tambahan</label>
                        <input type="text" name="tambahan_sewa" placeholder="Opsional (misal: Bawa mesin cuci +100rb)">
                    </div>
                </div>
            </div>

            <div class="section-card">
                <div class="card-title">Kontak Darurat / Wali</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Wali <span class="required">*</span></label>
                        <input type="text" name="kontak_darurat_nama" placeholder="Nama keluarga/wali" required>
                    </div>
                    <div class="form-group">
                        <label>Nomor WhatsApp Wali <span class="required">*</span></label>
                        <input type="text" name="kontak_darurat_nomor" placeholder="Contoh: 08123456789" required>
                    </div>
                    <div class="form-group">
                        <label>Hubungan Kekeluargaan <span class="required">*</span></label>
                        <select name="kontak_darurat_hub" id="select_hub" required>
                            <option value="" disabled selected>-- Pilih --</option>
                            <option value="Orang Tua">Orang Tua</option>
                            <option value="Saudara">Saudara</option>
                            <option value="Pasangan">Pasangan</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                        <input type="text" name="hubungan_lainnya" id="input_lainnya" placeholder="Sebutkan..." style="display:none; margin-top:12px;">
                    </div>
                    <div class="form-group full-width">
                        <label>Alamat Wali</label>
                        <textarea name="kontak_darurat_alamat" rows="2" placeholder="Kosongkan jika sama dengan alamat KTP Anda"></textarea>
                    </div>
                </div>
            </div>

            <div class="section-card">
                <div class="card-title">Dokumen & Keamanan</div>
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Upload Foto KTP <span class="required">*</span></label>
                        <div class="file-upload">
                            <div class="upload-buttons">
                                <button type="button" class="upload-btn" id="cameraBtn">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                        <circle cx="12" cy="13" r="4"></circle>
                                    </svg>
                                    Gunakan Kamera
                                </button>
                                <button type="button" class="upload-btn" id="galleryBtn">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="2" y="2" width="20" height="20" rx="2" ry="2"></rect>
                                        <circle cx="8.5" cy="8.5" r="2.5"></circle>
                                        <polyline points="21 15 16 10 5 21"></polyline>
                                    </svg>
                                    Pilih dari Galeri
                                </button>
                            </div>
                            <input type="file" name="foto_ktp" id="fileInput" accept="image/jpeg, image/png, image/webp, image/jpg" capture="environment" style="display: none;">
                            <div class="file-name-display" id="fileNameDisplay">Belum ada file dipilih</div>
                            <div class="helper-text" style="margin-top:12px;">Format JPG/PNG/WEBP. Maksimal 10MB.</div>
                        </div>
                        <div class="privacy-info">
                            <strong>Privasi Data:</strong> Dokumen KTP yang diunggah hanya digunakan murni untuk keperluan administrasi Kost Anggrek dan tidak akan disalahgunakan untuk keperluan lain.
                        </div>
                    </div>
                    <div class="form-group full-width">
                        <label>PIN Login <span class="required">*</span></label>
                        <input type="password" name="pin" maxlength="6" pattern="\d{4,6}" placeholder="Buat 4-6 Digit Angka" required title="Hanya boleh berisi angka">
                        <div class="helper-text">Gunakan PIN ini sebagai kata sandi untuk masuk ke sistem dashboard penghuni.</div>
                    </div>
                    <div class="form-group full-width">
                        <label>Tanda Tangan Digital <span class="required">*</span></label>
                        <input type="text" name="tanda_tangan" placeholder="Ketik nama lengkap Anda sebagai tanda tangan" required>
                        <div class="helper-text">Mengetik nama lengkap berarti Anda menyetujui seluruh perjanjian secara sah.</div>
                    </div>
                </div>
            </div>

            <div class="section-card accent">
                <div class="card-title">Persetujuan Akhir</div>
                
                <label class="checkbox-container" id="box_tertib">
                    <input type="checkbox" name="setuju_tata_tertib" id="cb_tertib" value="Ya" required>
                    <div class="checkbox-label">
                        <div class="checkbox-title">Persetujuan Tata Tertib <span class="required">*</span></div>
                        <div class="checkbox-desc">Saya menyatakan telah <strong>membaca, memahami, dan menyetujui</strong> seluruh ketentuan, perjanjian sewa, dan tata tertib Kost Anggrek.</div>
                    </div>
                </label>

                <label class="checkbox-container" id="box_data">
                    <input type="checkbox" name="setuju_penggunaan_data" id="cb_data" value="Ya" required>
                    <div class="checkbox-label">
                        <div class="checkbox-title">Penggunaan Data <span class="required">*</span></div>
                        <div class="checkbox-desc">Saya mengizinkan pihak kost untuk memproses dan menyimpan data identitas saya secara aman untuk keperluan administrasi sewa menyewa.</div>
                    </div>
                </label>
                
                <button type="submit" class="btn-submit">Kirim Formulir Pendaftaran</button>
            </div>

        </form>
    </div>

    <script>
        // Logika Accordion / Toggle Peraturan
        const toggles = document.querySelectorAll('.peraturan-toggle');
        toggles.forEach(toggle => {
            toggle.addEventListener('click', function() {
                // Toggle state aktif pada tombol
                this.classList.toggle('active');
                
                // Cari elemen konten (collapsible) yang tepat berada setelah tombol ini
                const content = this.nextElementSibling;
                
                // Atur max-height untuk efek transisi
                if (content.style.maxHeight) {
                    content.style.maxHeight = null;
                } else {
                    content.style.maxHeight = content.scrollHeight + "px";
                }
            });
        });

        // Logika Input "Lainnya"
        const selectHub = document.getElementById('select_hub');
        const inputLainnya = document.getElementById('input_lainnya');

        selectHub.addEventListener('change', function() {
            if (this.value === 'Lainnya') {
                inputLainnya.style.display = 'block';
                inputLainnya.required = true;
                inputLainnya.focus();
            } else {
                inputLainnya.style.display = 'none';
                inputLainnya.required = false;
                inputLainnya.value = '';
            }
        });

        // File Upload dengan Opsi Kamera dan Galeri
        const fileInput = document.getElementById('fileInput');
        const fileNameDisplay = document.getElementById('fileNameDisplay');
        const cameraBtn = document.getElementById('cameraBtn');
        const galleryBtn = document.getElementById('galleryBtn');

        function updateFileName() {
            if (fileInput.files.length > 0) {
                const fileName = fileInput.files[0].name;
                fileNameDisplay.innerHTML = '<span>File dipilih:</span> ' + fileName;
            } else {
                fileNameDisplay.innerHTML = 'Belum ada file dipilih';
            }
        }

        cameraBtn.addEventListener('click', function() {
            fileInput.setAttribute('capture', 'environment');
            fileInput.click();
        });

        galleryBtn.addEventListener('click', function() {
            fileInput.removeAttribute('capture');
            fileInput.click();
        });

        fileInput.addEventListener('change', function() {
            updateFileName();
            
            // Validasi ukuran file (max 3MB)
            if (fileInput.files.length > 0) {
                const fileSize = fileInput.files[0].size;
                const maxSize = 10 * 1024 * 1024;
                if (fileSize > maxSize) {
                    alert('Ukuran file terlalu besar! Maksimal 10MB.');
                    fileInput.value = '';
                    updateFileName();
                }
            }
        });

        // VALIDASI CHECKBOX PERSETUJUAN
        document.getElementById('pendaftaranForm').addEventListener('submit', function(e) {
            const cbTertib = document.getElementById('cb_tertib');
            const cbData = document.getElementById('cb_data');
            
            const boxTertib = document.getElementById('box_tertib');
            const boxData = document.getElementById('box_data');

            if (fileInput.files.length === 0) {
                alert('Foto KTP wajib diunggah!');
                e.preventDefault();
                return;
            }

            boxTertib.classList.remove('error');
            boxData.classList.remove('error');

            let isValid = true;

            if (!cbTertib.checked) {
                boxTertib.classList.add('error');
                isValid = false;
            }
            if (!cbData.checked) {
                boxData.classList.add('error');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
                alert('Silakan centang kedua kotak persetujuan sebelum mengirim formulir.');
                document.querySelector('.section-card.accent').scrollIntoView({ behavior: 'smooth' });
            }
        });

        document.getElementById('cb_tertib').addEventListener('change', function() {
            if(this.checked) document.getElementById('box_tertib').classList.remove('error');
        });
        document.getElementById('cb_data').addEventListener('change', function() {
            if(this.checked) document.getElementById('box_data').classList.remove('error');
        });
    </script>
</body>
</html>