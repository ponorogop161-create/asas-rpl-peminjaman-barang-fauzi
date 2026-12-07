
<?php
require_once __DIR__ . '/../config/config.php';
wajib_admin();

// Filter laporan
$tanggalAwal = $_GET['tanggal_awal'] ?? '';
$tanggalAkhir = $_GET['tanggal_akhir'] ?? '';
$status = $_GET['status'] ?? '';

$statusValid = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];

$filterTanggal = '';
$types = '';
$params = [];

// Filter tanggal berdasarkan tanggal pengajuan
if ($tanggalAwal !== '' && $tanggalAkhir !== '') {
    $filterTanggal .= " AND DATE(p.tgl_pengajuan) BETWEEN ? AND ?";
    $types .= 'ss';
    $params[] = $tanggalAwal;
    $params[] = $tanggalAkhir;
} elseif ($tanggalAwal !== '') {
    $filterTanggal .= " AND DATE(p.tgl_pengajuan) >= ?";
    $types .= 's';
    $params[] = $tanggalAwal;
} elseif ($tanggalAkhir !== '') {
    $filterTanggal .= " AND DATE(p.tgl_pengajuan) <= ?";
    $types .= 's';
    $params[] = $tanggalAkhir;
}

$filterStatus = '';

if (in_array($status, $statusValid, true)) {
    $filterStatus = " AND p.status = ?";
    $types .= 's';
    $params[] = $status;
}

$where = $filterTanggal . $filterStatus;

// Data laporan
$sql = "
    SELECT
        p.id_peminjaman,
        p.jumlah,
        p.tgl_pengajuan,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.status,
        p.catatan,
        u.nama_lengkap AS nama_peminjam,
        b.nama_barang,
        b.kode_barang,
        pet.nama_lengkap AS nama_petugas,
        pg.tgl_kembali,
        pg.kondisi_kembali,
        pg.hari_terlambat,
        pg.denda
    FROM peminjaman p
    INNER JOIN users u ON p.id_user = u.id_user
    INNER JOIN barang b ON p.id_barang = b.id_barang
    LEFT JOIN users pet ON p.id_petugas = pet.id_user
    LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
    WHERE 1=1 $where
    ORDER BY p.id_peminjaman DESC
";

$stmt = mysqli_prepare($conn, $sql);

if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Statistik berdasarkan filter peminjaman
$sqlStatistik = "
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN p.status = 'menunggu' THEN 1 ELSE 0 END), 0) AS menunggu,
        COALESCE(SUM(CASE WHEN p.status = 'disetujui' THEN 1 ELSE 0 END), 0) AS disetujui,
        COALESCE(SUM(CASE WHEN p.status = 'ditolak' THEN 1 ELSE 0 END), 0) AS ditolak,
        COALESCE(SUM(CASE WHEN p.status = 'dikembalikan' THEN 1 ELSE 0 END), 0) AS dikembalikan,
        COALESCE(SUM(pg.denda), 0) AS total_denda
    FROM peminjaman p
    LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
    WHERE 1=1 $where
";

$stmtStatistik = mysqli_prepare($conn, $sqlStatistik);

if ($types !== '') {
    mysqli_stmt_bind_param($stmtStatistik, $types, ...$params);
}

mysqli_stmt_execute($stmtStatistik);
$statistik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtStatistik));

function statusLaporan($status)
{
    $kelas = [
        'menunggu' => 'waiting',
        'disetujui' => 'approved',
        'ditolak' => 'rejected',
        'dikembalikan' => 'returned'
    ];

    $class = $kelas[$status] ?? 'waiting';

    return '<span class="status-badge ' . $class . '">' .
        htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') .
    '</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Peminjaman | SIPINJAM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #315efb;
            --dark: #172b4d;
            --background: #f5f7fb;
            --muted: #8993a7;
            --border: #edf0f5;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: #25324b;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            padding: 25px 18px;
            background: var(--dark);
            color: white;
            overflow-y: auto;
            z-index: 100;
        }

        .sidebar a {
            display: block;
            padding: 12px 14px;
            margin-bottom: 5px;
            color: #cbd5e1;
            text-decoration: none;
            border-radius: 9px;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #29456f;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px 35px;
        }

        .page-title {
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .page-subtitle {
            color: var(--muted);
            font-size: 13px;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 9px 14px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(20,40,80,.04);
        }

        .profile-icon {
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            background: #eaf0ff;
            color: var(--primary);
            border-radius: 10px;
            font-size: 17px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 19px;
            height: 100%;
            box-shadow: 0 3px 15px rgba(20,40,80,.025);
            transition: .2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(20,40,80,.07);
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            font-size: 19px;
        }

        .icon-blue { background: #eaf0ff; color: #315efb; }
        .icon-orange { background: #fff4df; color: #e99a20; }
        .icon-green { background: #e4f8ed; color: #16a36a; }
        .icon-red { background: #ffeded; color: #e05252; }
        .icon-purple { background: #f0eaff; color: #8758db; }

        .stat-label {
            color: var(--muted);
            font-size: 12px;
            font-weight: 500;
        }

        .stat-number {
            font-size: 25px;
            font-weight: 800;
            margin-top: 12px;
            margin-bottom: 0;
        }

        .content-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(20,40,80,.025);
        }

        .content-header {
            padding: 22px 23px;
            border-bottom: 1px solid var(--border);
        }

        .content-body {
            padding: 22px 23px;
        }

        .section-title {
            font-size: 16px;
            font-weight: 700;
        }

        .form-control,
        .form-select {
            min-height: 42px;
            border: 1px solid #e5e9f0;
            border-radius: 9px;
            font-size: 12px;
            box-shadow: none !important;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
        }

        .form-label {
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 7px;
        }

        .btn-primary-custom {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 9px;
            padding: 11px 17px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-primary-custom:hover {
            background: #244bd4;
            color: white;
        }

        .btn-light-custom {
            background: white;
            color: #64748b;
            border: 1px solid #e5e9f0;
            border-radius: 9px;
            padding: 10px 15px;
            font-size: 12px;
        }

        .btn-print {
            background: #172b4d;
            color: white;
            border-radius: 9px;
            padding: 10px 15px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-print:hover {
            background: #29456f;
            color: white;
        }

        .table {
            margin-bottom: 0;
            white-space: nowrap;
        }

        .table thead th {
            background: #f8faff;
            color: #778399;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
            padding: 15px 13px;
            border-bottom: 1px solid var(--border);
        }

        .table tbody td {
            padding: 14px 13px;
            border-bottom: 1px solid #f0f2f6;
            vertical-align: middle;
            font-size: 12px;
        }

        .table tbody tr:hover {
            background: #fafbff;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .waiting { background: #fff5df; color: #c88a17; }
        .approved { background: #e6f8ee; color: #16965c; }
        .rejected { background: #ffeded; color: #d94c4c; }
        .returned { background: #eaf0ff; color: #315efb; }

        .user-name {
            font-weight: 700;
            color: #263653;
        }

        .sub-text {
            display: block;
            color: #9aa4b5;
            font-size: 10px;
            margin-top: 4px;
        }

        .empty-state {
            padding: 50px 20px !important;
            text-align: center;
            color: var(--muted);
        }

        .footer-note {
            color: #9aa4b5;
            font-size: 11px;
            margin-top: 20px;
            text-align: center;
        }

        .print-header {
            display: none;
        }

        @media print {
            @page {
                size: landscape;
                margin: 12mm;
            }

            body {
                background: white;
                font-family: Arial, sans-serif;
                font-size: 10px;
            }

            .sidebar,
            .no-print,
            .admin-profile,
            .footer-note {
                display: none !important;
            }

            .main-content {
                margin: 0 !important;
                padding: 0 !important;
            }

            .print-header {
                display: block;
                text-align: center;
                margin-bottom: 20px;
            }

            .stat-card,
            .content-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            .stat-card {
                padding: 10px;
            }

            .stat-number {
                font-size: 17px;
            }

            .table {
                white-space: normal;
            }

            .table thead th,
            .table tbody td {
                color: #000;
                padding: 7px;
                font-size: 9px;
            }

            .table thead th {
                background: #eee !important;
            }

            .status-badge {
                color: #000 !important;
                background: #eee !important;
                border: 1px solid #aaa;
            }
        }

        @media(max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 20px 14px;
            }

            .page-title {
                font-size: 21px;
            }

            .admin-profile {
                display: none;
            }

            .content-body,
            .content-header {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<main class="main-content">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="text-primary fw-semibold mb-2">
                <i class="bi bi-grid me-1"></i> Dashboard / Laporan
            </div>

            <h2 class="page-title mb-1">Laporan Peminjaman</h2>

            <p class="page-subtitle mb-0">
                Rekapitulasi seluruh aktivitas peminjaman barang.
            </p>
        </div>

        <div class="admin-profile">
            <div class="profile-icon">
                <i class="bi bi-person-fill"></i>
            </div>
            <div>
                <div class="fw-bold">Administrator</div>
                <small class="text-muted">Sistem SIPINJAM</small>
            </div>
        </div>
    </div>

    <!-- Judul khusus cetak -->
    <div class="print-header">
        <h2>SIPINJAM</h2>
        <h3>LAPORAN PEMINJAMAN BARANG</h3>
        <p>
            Periode:
            <?= $tanggalAwal ? date('d-m-Y', strtotime($tanggalAwal)) : 'Semua tanggal'; ?>
            sampai
            <?= $tanggalAkhir ? date('d-m-Y', strtotime($tanggalAkhir)) : 'Sekarang'; ?>
        </p>
        <hr>
    </div>

    <!-- Filter -->
    <div class="content-card mb-4 no-print">
        <div class="content-header">
            <h5 class="section-title mb-1">
                <i class="bi bi-funnel text-primary me-2"></i>
                Filter Laporan
            </h5>
            <small class="text-muted">
                Pilih periode dan status untuk melihat laporan.
            </small>
        </div>

        <div class="content-body">
            <form method="GET" class="row g-3 align-items-end">

                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Tanggal Awal</label>
                    <input
                        type="date"
                        name="tanggal_awal"
                        class="form-control"
                        value="<?= e($tanggalAwal); ?>"
                    >
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Tanggal Akhir</label>
                    <input
                        type="date"
                        name="tanggal_akhir"
                        class="form-control"
                        value="<?= e($tanggalAkhir); ?>"
                    >
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Status Peminjaman</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>

                        <?php foreach ($statusValid as $item): ?>
                            <option value="<?= e($item); ?>"
                                <?= $status === $item ? 'selected' : ''; ?>>
                                <?= e(ucfirst($item)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-custom">
                        <i class="bi bi-search me-1"></i> Tampilkan
                    </button>

                    <a href="laporan.php" class="btn btn-light-custom">
                        Reset
                    </a>
                </div>

            </form>
        </div>
    </div>

    <!-- Statistik -->
    <div class="row g-3 mb-4">

        <div class="col-xl col-md-4 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Peminjaman</span>
                    <div class="stat-icon icon-blue">
                        <i class="bi bi-clipboard-data"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= (int) $statistik['total']; ?>
                </h3>
                <small class="text-muted">Sesuai filter laporan</small>
            </div>
        </div>

        <div class="col-xl col-md-4 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Menunggu</span>
                    <div class="stat-icon icon-orange">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= (int) $statistik['menunggu']; ?>
                </h3>
                <small class="text-muted">Belum disetujui</small>
            </div>
        </div>

        <div class="col-xl col-md-4 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Disetujui</span>
                    <div class="stat-icon icon-green">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= (int) $statistik['disetujui']; ?>
                </h3>
                <small class="text-muted">Peminjaman aktif</small>
            </div>
        </div>

        <div class="col-xl col-md-4 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Ditolak</span>
                    <div class="stat-icon icon-red">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= (int) $statistik['ditolak']; ?>
                </h3>
                <small class="text-muted">Tidak disetujui</small>
            </div>
        </div>

        <div class="col-xl col-md-4 col-12">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Dikembalikan</span>
                    <div class="stat-icon icon-purple">
                        <i class="bi bi-arrow-return-left"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= (int) $statistik['dikembalikan']; ?>
                </h3>
                <small class="text-muted">Transaksi selesai</small>
            </div>
        </div>

    </div>

    <!-- Total Denda -->
    <div class="content-card mb-4">
        <div class="content-body d-flex justify-content-between align-items-center">
            <div>
                <small class="text-muted fw-semibold">TOTAL DENDA KETERLAMBATAN</small>
                <h3 class="fw-bold mt-2 mb-0 text-primary">
                    <?= rupiah($statistik['total_denda']); ?>
                </h3>
            </div>

            <div class="stat-icon icon-purple" style="width:55px;height:55px;font-size:24px">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>

    <!-- Tabel -->
    <div class="content-card">

        <div class="content-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="section-title mb-1">Detail Laporan</h5>
                <small class="text-muted">
                    Data transaksi berdasarkan filter yang dipilih.
                </small>
            </div>

            <button onclick="window.print()" class="btn btn-print no-print">
                <i class="bi bi-printer me-1"></i> Cetak Laporan
            </button>
        </div>

        <div class="content-body">
            <div class="table-responsive">
                <table class="table align-middle">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Peminjam</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Tgl Pengajuan</th>
                            <th>Tgl Pinjam</th>
                            <th>Tgl Kembali</th>
                            <th>Status</th>
                            <th>Hari Terlambat</th>
                            <th>Denda</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <span class="user-name">
                                        <?= e($row['nama_peminjam']); ?>
                                    </span>
                                    <span class="sub-text">
                                        ID #<?= (int) $row['id_peminjaman']; ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="fw-semibold">
                                        <?= e($row['nama_barang']); ?>
                                    </span>
                                    <span class="sub-text">
                                        <?= e($row['kode_barang']); ?>
                                    </span>
                                </td>

                                <td><?= (int) $row['jumlah']; ?> Unit</td>

                                <td>
                                    <?= $row['tgl_pengajuan']
                                        ? date('d-m-Y', strtotime($row['tgl_pengajuan']))
                                        : '-'; ?>
                                </td>

                                <td>
                                    <?= $row['tgl_pinjam']
                                        ? date('d-m-Y', strtotime($row['tgl_pinjam']))
                                        : '-'; ?>
                                </td>

                                <td>
                                    <?= $row['tgl_kembali']
                                        ? date('d-m-Y', strtotime($row['tgl_kembali']))
                                        : '-'; ?>
                                </td>

                                <td>
                                    <?= statusLaporan($row['status']); ?>
                                </td>

                                <td>
                                    <?= $row['hari_terlambat'] !== null
                                        ? (int) $row['hari_terlambat'] . ' Hari'
                                        : '-'; ?>
                                </td>

                                <td class="fw-bold">
                                    <?= $row['denda'] !== null
                                        ? rupiah($row['denda'])
                                        : '-'; ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="empty-state">
                                <i class="bi bi-file-earmark-x fs-2 d-block mb-2"></i>
                                <strong>Data laporan tidak ditemukan</strong>
                                <span class="d-block mt-1">
                                    Silakan ubah periode atau filter laporan.
                                </span>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="footer-note">
        SIPINJAM &copy; <?= date('Y'); ?> — Sistem Informasi Peminjaman Barang
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
