<?php
session_start();
require_once dirname(__DIR__) . '/includes/config.php';

// Cek login admin
if (!isset($_SESSION['admin'])) {
    header('Location: ../login/index.php');
    exit;
}

// Ambil data admin
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->execute([$_SESSION['admin']]);
$admin = $stmt->fetch();

// Ambil semua pembayaran yang pending atau diverifikasi
$stmt = $pdo->query("
    SELECT 
        p.*, 
        h.nama_lengkap,
        h.no_kamar,
        h.nomor_telepon,
        h.tgl_mulai,
        h.tgl_berakhir,
        h.id_kost
    FROM pembayaran p 
    JOIN penghuni h ON p.id_kost = h.id_kost 
    WHERE p.status IN ('pending', 'diverifikasi')
    ORDER BY 
        FIELD(p.status, 'pending', 'diverifikasi'),
        p.diupload_pada ASC
");
$payments = $stmt->fetchAll();

// Hitung jumlah pending
$pendingCount = 0;
$verifiedCount = 0;
foreach ($payments as $p) {
    if ($p['status'] == 'pending') $pendingCount++;
    else $verifiedCount++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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
            --pending: #e67e22;
            --verified: #2980b9;
            --approved: #27ae60;
            --danger: #c0392b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: var(--bg);
            color: var(--text-main);
            padding: 30px 20px;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 30px;
            padding: 24px 32px;
            background: var(--surface);
            border-radius: 24px;
            border: 1px solid var(--border);
            box-shadow: 0 10px 30px rgba(35, 53, 51, 0.04);
        }
        .header-left h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: var(--primary);
        }
        .header-left p {
            font-size: 14px;
            color: var(--text-muted);
        }
        .header-right {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .header-right .admin-name {
            font-weight: 600;
            color: var(--primary);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        .btn-danger {
            background: #fdf3ef;
            color: #d32f2f;
            border: 1px solid #f0cebf;
        }
        .btn-danger:hover {
            background: #d32f2f;
            color: white;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover {
            background: #172422;
        }
        .btn-warning {
            background: var(--pending);
            color: white;
        }
        .btn-warning:hover {
            background: #d35400;
        }
        .btn-success {
            background: var(--approved);
            color: white;
        }
        .btn-success:hover {
            background: #219a52;
        }
        .btn-sm {
            padding: 6px 14px;
            font-size: 12px;
            border-radius: 8px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px 20px;
            text-align: center;
        }
        .stat-card .number {
            font-size: 28px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
        }
        .stat-card .label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-card.pending .number { color: var(--pending); }
        .stat-card.verified .number { color: var(--verified); }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(35, 53, 51, 0.04);
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--soft-bg);
        }
        .card-title::before {
            content: '';
            display: block;
            width: 5px;
            height: 16px;
            background: var(--accent);
            border-radius: 4px;
        }

        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        th, td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid var(--soft-bg);
            vertical-align: middle;
        }
        th {
            background: var(--soft-bg);
            font-weight: 600;
            color: var(--text-muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border);
        }
        tr:hover td {
            background: #faf9f7;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-pending {
            background: #fef3e8;
            color: var(--pending);
        }
        .badge-verified {
            background: #e8f0f8;
            color: var(--verified);
        }

        .status-pending {
            color: var(--pending);
            font-weight: 600;
        }
        .status-verified {
            color: var(--verified);
            font-weight: 600;
        }

        .flex-form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .flex-form input[type="date"] {
            padding: 6px 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 13px;
            font-family: 'Poppins', sans-serif;
            background: white;
        }
        .flex-form input[type="date"]:focus {
            outline: none;
            border-color: var(--accent);
        }
        .flex-form label {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 500;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }
        .empty-state .icon {
            font-size: 48px;
            color: var(--border);
            margin-bottom: 12px;
        }
        .empty-state h3 {
            font-size: 18px;
            color: var(--text-main);
            margin-bottom: 4px;
        }

        .message {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .message-success {
            background: #e8f4e8;
            color: #2e604a;
            border: 1px solid #b8d9b8;
        }
        .message-error {
            background: #fdf3ef;
            color: #c0392b;
            border: 1px solid #f0cebf;
        }

        .bukti-link {
            color: var(--accent);
            text-decoration: underline;
            font-weight: 500;
        }
        .bukti-link:hover {
            color: #8a4a33;
        }

        @media (max-width: 768px) {
            body { padding: 16px; }
            .header { padding: 20px; flex-direction: column; align-items: stretch; text-align: center; }
            .header-left h1 { font-size: 22px; }
            .header-right { justify-content: center; }
            table { font-size: 12px; }
            th, td { padding: 8px 10px; }
            .flex-form { flex-direction: column; align-items: stretch; }
            .flex-form label { display: block; }
            .stats { grid-template-columns: 1fr 1fr; }
            .btn-sm { padding: 4px 10px; font-size: 11px; }
        }
        @media (max-width: 480px) {
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <div class="header-left">
            <h1>Verifikasi Pembayaran</h1>
            <p>Kelola permohonan perpanjangan sewa dari penghuni</p>
        </div>
        <div class="header-right">
            <span class="admin-name"><i class="fas fa-user-shield"></i> <?= htmlspecialchars($admin['nama_lengkap'] ?? 'Admin') ?></span>
            <a href="dashboard.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Dashboard</a>
            <a href="../logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="message message-success">
            <i class="fas fa-check-circle"></i>
            <?= $_SESSION['message']; unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="message message-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat-card pending">
            <div class="number"><?= $pendingCount ?></div>
            <div class="label">Menunggu Verifikasi</div>
        </div>
        <div class="stat-card verified">
            <div class="number"><?= $verifiedCount ?></div>
            <div class="label">Sudah Diverifikasi</div>
        </div>
        <div class="stat-card">
            <div class="number"><?= $pendingCount + $verifiedCount ?></div>
            <div class="label">Total Pengajuan</div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Daftar Pengajuan Perpanjangan</div>

        <?php if (count($payments) == 0): ?>
            <div class="empty-state">
                <div class="icon"><i class="fas fa-check-circle"></i></div>
                <h3>Tidak Ada Pengajuan</h3>
                <p>Semua pembayaran sudah diproses. Tidak ada yang perlu diverifikasi saat ini.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Penghuni</th>
                            <th>Kamar</th>
                            <th>Periode Saat Ini</th>
                            <th>Upload</th>
                            <th>Status</th>
                            <th>Bukti</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nama_lengkap']) ?></strong>
                                <br><small style="color:var(--text-muted);font-size:11px;"><?= $p['nomor_telepon'] ?? '-' ?></small>
                            </td>
                            <td><?= $p['no_kamar'] ?? '-' ?></td>
                            <td style="font-size:12px;">
                                <?= $p['tgl_mulai'] ? date('d-m-Y', strtotime($p['tgl_mulai'])) : '-' ?>
                                <br>s/d
                                <br><?= $p['tgl_berakhir'] ? date('d-m-Y', strtotime($p['tgl_berakhir'])) : '-' ?>
                            </td>
                            <td style="font-size:12px;">
                                <?= date('d-m-Y', strtotime($p['diupload_pada'])) ?>
                                <br><small style="color:var(--text-muted);"><?= date('H:i', strtotime($p['diupload_pada'])) ?></small>
                            </td>
                            <td>
                                <span class="badge <?= $p['status'] == 'pending' ? 'badge-pending' : 'badge-verified' ?>">
                                    <?= $p['status'] == 'pending' ? 'Menunggu Verifikasi' : 'Sudah Diverifikasi' ?>
                                </span>
                            </td>
                            <td>
                                <a href="../uploads/bukti/<?= $p['bukti_image'] ?>" target="_blank" class="bukti-link">
                                    <i class="fas fa-eye"></i> Lihat
                                </a>
                            </td>
                            <td>
                                <?php if ($p['status'] == 'pending'): ?>
                                    <form method="POST" action="proses_verifikasi.php" style="display:inline;">
                                        <input type="hidden" name="pembayaran_id" value="<?= $p['id'] ?>">
                                        <input type="hidden" name="id_kost" value="<?= $p['id_kost'] ?>">
                                        <button type="submit" name="aksi" value="verifikasi" class="btn btn-warning btn-sm">
                                            <i class="fas fa-check"></i> Verifikasi
                                        </button>
                                    </form>
                                <?php elseif ($p['status'] == 'diverifikasi'): ?>
                                    <form method="POST" action="proses_verifikasi.php">
                                        <input type="hidden" name="pembayaran_id" value="<?= $p['id'] ?>">
                                        <input type="hidden" name="id_kost" value="<?= $p['id_kost'] ?>">
                                        <div class="flex-form">
                                            <label>Mulai <input type="date" name="sewa_mulai_baru" required></label>
                                            <label>Selesai <input type="date" name="sewa_selesai_baru" required></label>
                                            <button type="submit" name="aksi" value="setujui" class="btn btn-success btn-sm">
                                                <i class="fas fa-check"></i> Setujui
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

</body>
</html>