<?php 
// File: /login/index.php

// Matikan error reporting jika sudah live
ini_set('display_errors', 1);
error_reporting(E_ALL);

// PERBAIKI PATH INI (baris 8)
require_once dirname(__DIR__) . '/includes/config.php';

// Jika sudah login, lempar ke dashboard
if(isset($_SESSION['admin'])) {
    header('Location: ../admin/dashboard.php');
    exit();
}
if(isset($_SESSION['penghuni_id'])) {
    header('Location: ../penghuni/index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_input = trim($_POST['username']); 
    $pass_input = $_POST['password'];       

    try {
        // --- 1. CEK KE TABEL ADMIN ---
        $stmtAdmin = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmtAdmin->execute([$user_input]);
        $admin = $stmtAdmin->fetch();

        if ($admin && password_verify($pass_input, $admin['password'])) {
            $_SESSION['admin'] = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama_lengkap'];
            header('Location: ../admin/dashboard.php');
            exit();
        }

        // --- 2. CEK KE TABEL PENGHUNI ---
        $stmtUser = $pdo->prepare("SELECT * FROM penghuni WHERE nomor_telepon = ?");
        $stmtUser->execute([$user_input]);
        $penghuni = $stmtUser->fetch();

        if ($penghuni) {
            // Cek PIN (menggunakan PIN sebagai password)
            if ($pass_input == $penghuni['pin']) {
                $_SESSION['penghuni_id'] = $penghuni['id_kost'];
                $_SESSION['penghuni_nama'] = $penghuni['nama_lengkap'];
                $_SESSION['penghuni_no_kamar'] = $penghuni['no_kamar'];
                
                header('Location: ../penghuni/index.php');
                exit();
            } else {
                $error = "PIN yang Anda masukkan salah!";
            }
        } else {
            $error = "Nomor Telepon atau Username tidak ditemukan!";
        }

    } catch (PDOException $e) {
        $error = "Terjadi kesalahan sistem: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Sign In - Kost Anggrek Eksklusif</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2b3d3b;
            --accent: #9e5033;
            --bg-light: #f4f1ec;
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
            background: linear-gradient(135deg, #fdfcfb 0%, var(--bg-light) 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-card {
            background-color: #ffffff;
            width: 100%;
            max-width: 420px;
            padding: 40px 28px;
            border-radius: 28px;
            box-shadow: 0 20px 40px rgba(43, 61, 59, 0.08);
            border: 1px solid var(--border);
            text-align: center;
        }

        .logo-icon {
            margin-bottom: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .logo-icon img {
            max-width: 100px;
            height: auto;
            object-fit: contain;
        }

        .login-card h1 {
            font-family: 'Playfair Display', serif;
            color: var(--primary);
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }

        .login-card p.subtitle {
            color: var(--text-muted);
            font-size: 13px;
            margin-bottom: 32px;
        }

        form {
            text-align: left;
        }

        .error-msg {
            background: #fdf3ef;
            color: var(--accent);
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 12px;
            border: 1px solid #f0cebf;
            font-weight: 500;
            text-align: center;
        }

        .form-group {
            margin-bottom: 22px;
            position: relative;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 14px;
            font-size: 15px;
            color: var(--text-main);
            background: #faf9f7;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        input::placeholder {
            color: #a8b0af;
            font-weight: 400;
        }

        input:focus {
            outline: none;
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(43, 61, 59, 0.08);
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 40px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5px;
            transition: color 0.2s;
        }

        .toggle-password:hover {
            color: var(--primary);
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background-color: var(--primary);
            color: #fff;
            border: none;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .btn-submit:active {
            transform: scale(0.98);
        }

        .btn-submit:hover {
            background-color: #1d2a29;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(43, 61, 59, 0.15);
        }

        .footer-text {
            text-align: center;
            margin-top: 28px;
            font-size: 11px;
            color: var(--text-muted);
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 32px 20px;
                border-radius: 24px;
            }
            
            .logo-icon img {
                max-width: 80px;
            }
            
            .login-card h1 {
                font-size: 24px;
            }
            
            .login-card p.subtitle {
                font-size: 12px;
                margin-bottom: 28px;
            }
            
            input[type="text"],
            input[type="password"] {
                padding: 12px 14px;
                font-size: 14px;
            }
            
            .toggle-password {
                top: 38px;
                right: 14px;
            }
            
            .btn-submit {
                padding: 14px;
                font-size: 14px;
            }
            
            .error-msg {
                padding: 10px 14px;
                font-size: 11px;
                margin-bottom: 20px;
            }
            
            .form-group {
                margin-bottom: 18px;
            }
        }

        @media (max-width: 360px) {
            .login-card {
                padding: 28px 16px;
            }
            
            .logo-icon img {
                max-width: 70px;
            }
            
            .login-card h1 {
                font-size: 22px;
            }
            
            label {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="logo-icon">
            <img src="https://kostanggrekambarawa.my.id/p/img/logokos.png" alt="Logo Kost Anggrek">
        </div>
        
        <h1>Portal Masuk</h1>
        <p class="subtitle">Silakan masuk ke akun manajemen atau penghuni.</p>

        <?php if($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nomor WhatsApp / Username</label>
                <input type="text" name="username" placeholder="Contoh: 08123456789" required autocomplete="username">
            </div>
            
            <div class="form-group">
                <label>PIN / Password</label>
                <input type="password" name="password" id="passwordField" placeholder="Masukkan PIN atau password" required autocomplete="current-password">
                <button type="button" class="toggle-password" onclick="toggleVisibility()" title="Tampilkan/Sembunyikan Sandi">
                    <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                </button>
            </div>

            <button type="submit" class="btn-submit">
                Masuk ke Sistem
            </button>
        </form>

        <div class="footer-text">
            &copy; <?= date('Y') ?> Manajemen Kost Anggrek
        </div>
    </div>

    <script>
        function toggleVisibility() {
            const passwordField = document.getElementById("passwordField");
            const eyeIcon = document.getElementById("eyeIcon");
            
            if (passwordField.type === "password") {
                passwordField.type = "text";
                eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            } else {
                passwordField.type = "password";
                eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            }
        }
    </script>
</body>
</html>