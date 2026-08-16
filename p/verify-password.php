<?php
// File: verify-password.php
// Halaman untuk memasukkan password sebelum mengakses data penghuni

session_start();

// Password yang benar
$PASSWORD = 'ambarawa123';

// Jika sudah login, redirect ke halaman utama
if (isset($_SESSION['akses_public'])) {
    header('Location: penghunikosanggrek.php');
    exit;
}

$error = '';

// Proses verifikasi password
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'] ?? '';
    
    if ($password === $PASSWORD) {
        $_SESSION['akses_public'] = true;
        $_SESSION['akses_public_time'] = time();
        header('Location: penghunikosanggrek.php');
        exit;
    } else {
        $error = 'Password salah! Silakan coba lagi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Verifikasi Akses - Kost Anggrek</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8edf2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .verify-card {
            max-width: 400px;
            width: 100%;
            background: white;
            border-radius: 24px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 20px 35px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }

        .lock-icon {
            width: 70px;
            height: 70px;
            background: #e8f0ee;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }

        .lock-icon svg {
            width: 35px;
            height: 35px;
            color: #2e7d64;
        }

        h1 {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
        }

        .subtitle {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        input[type="password"] {
            width: 100%;
            padding: 14px 16px;
            font-size: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            outline: none;
            font-family: 'Inter', sans-serif;
            text-align: center;
            letter-spacing: 2px;
        }

        input[type="password"]:focus {
            border-color: #2e7d64;
            box-shadow: 0 0 0 3px rgba(46,125,100,0.1);
        }

        .error-msg {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px 16px;
            border-radius: 12px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .btn-submit {
            width: 100%;
            background: #0f172a;
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-submit:hover {
            background: #1e293b;
        }

        .info-text {
            font-size: 12px;
            color: #94a3b8;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="verify-card">
        <div class="lock-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>
        
        <h1>Akses Terbatas</h1>
        <p class="subtitle">Halaman ini dilindungi password. Silakan masukkan password untuk melanjutkan.</p>

        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <input type="password" name="password" placeholder="Masukkan Password" autofocus required>
            </div>
            <button type="submit" class="btn-submit">Verifikasi Akses</button>
        </form>

        <div class="info-text">
            Halaman ini hanya untuk kepentingan administrasi internal.
        </div>
    </div>
</body>
</html>