<?php
// File: penghuni/ganti-pin.php
session_start();
require_once '../includes/config.php';

// 1. CEK LOGIN SATU PINTU
if (!isset($_SESSION['penghuni_id'])) {
    header('Location: ../kos/login.php');
    exit;
}

// 2. AMBIL DATA PENGHUNI TERBARU DARI DATABASE
try {
    $stmt = $pdo->prepare("SELECT * FROM penghuni WHERE id_kost = ?");
    $stmt->execute([$_SESSION['penghuni_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();
        header('Location: ../kos/login.php');
        exit;
    }
} catch (PDOException $e) {
    die("Terjadi kesalahan sistem: " . $e->getMessage());
}

// Ambil PIN saat ini (untuk ditampilkan)
$currentPin = $user['pin'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Ganti PIN - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #233533;    
            --accent: #b35f42;     
            --bg: #f8f6f3;         
            --surface: #ffffff;    
            --border: #eae4dd;     
            --text-main: #1a2423;       
            --text-muted: #6e7473;      
            --soft-bg: #fdfcfb;       
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text-main); padding: 40px 20px; line-height: 1.6; display: flex; justify-content: center; min-height: 100vh;}
        
        .container { width: 100%; max-width: 480px; margin-top: 40px;}

        .header { display: flex; align-items: center; margin-bottom: 30px; gap: 16px;}
        .btn-back { text-decoration: none; color: var(--accent); background: var(--surface); width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border-radius: 14px; border: 1px solid var(--border); box-shadow: 0 4px 10px rgba(35, 53, 51, 0.04); transition: 0.2s ease;}
        .btn-back:hover { background: var(--accent); color: #fff; transform: translateX(-4px);}
        
        h1 { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 700; color: var(--primary); letter-spacing: -0.5px;}

        .card { background: var(--surface); border-radius: 24px; padding: 40px; box-shadow: 0 15px 40px rgba(35, 53, 51, 0.06); border: 1px solid var(--border); }

        .info-box { background: var(--soft-bg); padding: 16px 20px; border-radius: 14px; margin-bottom: 30px; border: 1px solid var(--border); display: flex; flex-direction: column; gap: 8px;}
        .info-name { font-weight: 600; color: var(--primary); font-size: 15px; display: flex; align-items: center; gap: 8px;}
        .info-text { font-size: 13.5px; color: var(--text-muted); }
        
        /* Current PIN Box */
        .current-pin-box {
            background: #e8f0ee;
            border: 1px solid #c8dcd2;
            border-radius: 14px;
            padding: 16px 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .current-pin-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .current-pin-value {
            font-family: monospace;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 4px;
            color: var(--accent);
            background: white;
            padding: 6px 14px;
            border-radius: 10px;
            border: 1px solid var(--border);
        }
        .btn-show-pin {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--primary);
            padding: 8px;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 500;
        }
        .btn-show-pin:hover {
            color: var(--accent);
        }
        .pin-hidden {
            filter: blur(4px);
            user-select: none;
        }
        .pin-visible {
            filter: none;
        }

        .form-group { margin-bottom: 24px; position: relative;}
        label { display: block; font-size: 13px; font-weight: 500; color: var(--primary); margin-bottom: 8px; }
        
        input { width: 100%; padding: 14px 16px; border: 1px solid var(--border); border-radius: 12px; font-size: 15px; color: var(--text-main); background: #faf9f7; transition: all 0.3s ease; font-family: 'Poppins', sans-serif; letter-spacing: 2px;}
        input:focus { outline: none; border-color: var(--primary); background: #fff; box-shadow: 0 0 0 3px rgba(35, 53, 51, 0.1); }
        input::placeholder { letter-spacing: normal; color: #a8b0af; font-size: 14px;}

        .toggle-password { position: absolute; right: 16px; top: 38px; background: none; border: none; cursor: pointer; color: var(--text-muted); padding: 5px; transition: color 0.2s;}
        .toggle-password:hover { color: var(--primary); }

        .button-group { display: flex; gap: 16px; margin-top: 36px; }
        .btn { flex: 1; padding: 14px; border-radius: 12px; font-size: 14.5px; font-weight: 600; cursor: pointer; text-decoration: none; text-align: center; transition: all 0.3s ease; border: none; font-family: 'Poppins', sans-serif;}
        
        .btn-primary { background: var(--primary); color: white; box-shadow: 0 8px 20px rgba(35, 53, 51, 0.15);}
        .btn-primary:hover { background: #172422; transform: translateY(-2px); box-shadow: 0 12px 25px rgba(35, 53, 51, 0.2);}
        
        .btn-secondary { background: transparent; color: var(--text-muted); border: 1px solid var(--border); }
        .btn-secondary:hover { background: var(--soft-bg); color: var(--primary); border-color: var(--primary);}

        .alert { padding: 16px; border-radius: 12px; margin-bottom: 24px; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 10px; border: 1px solid transparent;}
        .alert.error { background: #fdf3ef; color: #d32f2f; border-color: #f0cebf; }
        .alert.success { background: #e1ede7; color: #2e604a; border-color: #c8dcd2; }

        @media (max-width: 600px) {
            .card { padding: 30px 20px; }
            .button-group { flex-direction: column-reverse; }
            .current-pin-box { flex-direction: column; align-items: stretch; text-align: center; }
            .current-pin-value { text-align: center; }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <a href="index.php" class="btn-back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            </a>
            <h1>Keamanan Akun</h1>
        </div>

        <div class="card">
            <?php if (isset($_GET['error'])): ?>
                <div class="alert error">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                    <?php 
                    if ($_GET['error'] == 'mismatch') echo 'PIN baru dan konfirmasi tidak cocok.';
                    if ($_GET['error'] == 'digit') echo 'PIN harus berupa 6 digit angka.';
                    if ($_GET['error'] == 'same') echo 'PIN baru tidak boleh sama dengan PIN lama.';
                    if ($_GET['error'] == 'invalid') echo 'PIN lama yang Anda masukkan salah.';
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert success">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    PIN berhasil diperbarui!
                </div>
            <?php endif; ?>

            <div class="info-box">
                <div class="info-name">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <?= htmlspecialchars($user['nama_lengkap']) ?>
                </div>
                <div class="info-text">WA: <?= htmlspecialchars($user['nomor_telepon']) ?></div>
            </div>

            <!-- PIN Saat Ini Box dengan Fitur Lihat/Sembunyikan -->
            <div class="current-pin-box">
                <div class="current-pin-label">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    PIN Saat Ini:
                </div>
                <div>
                    <span id="currentPinDisplay" class="current-pin-value pin-hidden"><?= str_repeat('●', 6) ?></span>
                    <button type="button" class="btn-show-pin" id="togglePinView" onclick="toggleCurrentPin()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        Lihat PIN
                    </button>
                </div>
            </div>

            <form action="proses-ganti-pin.php" method="POST">
                <div class="form-group">
                    <label>PIN Saat Ini</label>
                    <input type="password" name="pin_lama" id="pinLama" placeholder="Masukkan 6 digit angka" pattern="[0-9]{6}" maxlength="6" inputmode="numeric" required>
                    <button type="button" class="toggle-password" onclick="toggleVisibility('pinLama', 'eyeLama')">
                        <svg id="eyeLama" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                    </button>
                </div>

                <div class="form-group">
                    <label>PIN Baru</label>
                    <input type="password" name="pin_baru" id="pinBaru" placeholder="Buat PIN 6 digit angka" pattern="[0-9]{6}" maxlength="6" inputmode="numeric" required>
                    <button type="button" class="toggle-password" onclick="toggleVisibility('pinBaru', 'eyeBaru')">
                        <svg id="eyeBaru" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                    </button>
                </div>

                <div class="form-group">
                    <label>Konfirmasi PIN Baru</label>
                    <input type="password" name="pin_konfirmasi" id="pinKonfirm" placeholder="Ulangi PIN baru" pattern="[0-9]{6}" maxlength="6" inputmode="numeric" required>
                </div>

                <div class="button-group">
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Keamanan Baru</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Variabel untuk menyimpan PIN asli
        let isPinVisible = false;
        const currentPin = '<?= htmlspecialchars($currentPin) ?>';
        const pinDisplay = document.getElementById('currentPinDisplay');
        const toggleBtn = document.getElementById('togglePinView');

        function toggleCurrentPin() {
            if (isPinVisible) {
                // Sembunyikan PIN
                pinDisplay.textContent = '●●●●●●';
                pinDisplay.classList.remove('pin-visible');
                pinDisplay.classList.add('pin-hidden');
                toggleBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg> Lihat PIN';
                isPinVisible = false;
            } else {
                // Tampilkan PIN
                pinDisplay.textContent = currentPin;
                pinDisplay.classList.remove('pin-hidden');
                pinDisplay.classList.add('pin-visible');
                toggleBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg> Sembunyikan PIN';
                isPinVisible = true;
            }
        }

        function toggleVisibility(inputId, iconId) {
            const field = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            
            if (field.type === "password") {
                field.type = "text";
                icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            } else {
                field.type = "password";
                icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            }
        }
    </script>
</body>
</html>