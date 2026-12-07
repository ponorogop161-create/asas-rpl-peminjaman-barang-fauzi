
<?php
require_once __DIR__ . '/../config/config.php';

wajib_admin();

// Menghitung data
function hitung_data($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $data = mysqli_fetch_assoc($result);
    return (int) ($data['total'] ?? 0);
}

$totalBarang = hitung_data($conn, "SELECT COUNT(*) AS total FROM barang");
$totalPengguna = hitung_data($conn, "SELECT COUNT(*) AS total FROM users");
$totalPeminjaman = hitung_data($conn, "SELECT COUNT(*) AS total FROM peminjaman");
$totalMenunggu = hitung_data(
    $conn,
    "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'menunggu'"
);

// =====================================
// GRAFIK 1: PEMINJAMAN PER BULAN
// =====================================

$labelBulan = [];
$dataPeminjamanBulan = [];

$namaBulan = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar',
    4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep',
    10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$awalPeriode = date('Y-m-01', strtotime('-5 months'));

for ($i = 5; $i >= 0; $i--) {
    $tanggal = strtotime("-$i months");

    $key = date('Y-m', $tanggal);
    $labelBulan[] = $namaBulan[(int) date('n', $tanggal)] . ' ' . date('Y', $tanggal);
    $dataPeminjamanBulan[$key] = 0;
}

$sqlGrafikBulan = "
    SELECT DATE_FORMAT(tgl_pinjam, '%Y-%m') AS bulan,
           COUNT(*) AS total
    FROM peminjaman
    WHERE tgl_pinjam >= '$awalPeriode'
    GROUP BY DATE_FORMAT(tgl_pinjam, '%Y-%m')
    ORDER BY bulan ASC
";

$resultGrafikBulan = mysqli_query($conn, $sqlGrafikBulan);

if ($resultGrafikBulan) {
    while ($row = mysqli_fetch_assoc($resultGrafikBulan)) {
        if (isset($dataPeminjamanBulan[$row['bulan']])) {
            $dataPeminjamanBulan[$row['bulan']] = (int) $row['total'];
        }
    }
}

$dataPeminjamanBulan = array_values($dataPeminjamanBulan);

// =====================================
// GRAFIK 2: KONDISI BARANG
// =====================================

$kondisiBarang = [
    'baik' => 0,
    'rusak ringan' => 0,
    'rusak berat' => 0
];

$resultKondisi = mysqli_query(
    $conn,
    "SELECT kondisi, COUNT(*) AS total
     FROM barang
     GROUP BY kondisi"
);

if ($resultKondisi) {
    while ($row = mysqli_fetch_assoc($resultKondisi)) {
        $kondisi = strtolower($row['kondisi']);

        if (isset($kondisiBarang[$kondisi])) {
            $kondisiBarang[$kondisi] = (int) $row['total'];
        }
    }
}

// =====================================
// GRAFIK 3: STATUS PEMINJAMAN
// =====================================

$statusPeminjaman = [
    'menunggu' => 0,
    'disetujui' => 0,
    'ditolak' => 0,
    'dikembalikan' => 0
];

$resultStatus = mysqli_query(
    $conn,
    "SELECT status, COUNT(*) AS total
     FROM peminjaman
     GROUP BY status"
);

if ($resultStatus) {
    while ($row = mysqli_fetch_assoc($resultStatus)) {
        $status = strtolower($row['status']);

        if (isset($statusPeminjaman[$status])) {
            $statusPeminjaman[$status] = (int) $row['total'];
        }
    }
}

// Peminjaman terbaru
$sql = "SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam,
               p.tgl_kembali_rencana, p.status,
               u.nama_lengkap, b.nama_barang
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        JOIN barang b ON p.id_barang = b.id_barang
        ORDER BY p.id_peminjaman DESC
        LIMIT 5";

$resultPeminjaman = mysqli_query($conn, $sql);

// Warna status
function warna_status($status)
{
    switch ($status) {
        case 'menunggu':
            return 'warning';
        case 'disetujui':
            return 'success';
        case 'ditolak':
            return 'danger';
        case 'dikembalikan':
            return 'primary';
        default:
            return 'secondary';
    }
}

// Data grafik untuk JavaScript
$jsonOptions = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

$chartBulan = json_encode($dataPeminjamanBulan, $jsonOptions);
$chartLabelBulan = json_encode($labelBulan, $jsonOptions);
$chartKondisi = json_encode(array_values($kondisiBarang), $jsonOptions);
$chartStatus = json_encode(array_values($statusPeminjaman), $jsonOptions);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - SIPINJAM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --dark: #172b4d;
            --background: #f5f7fb;
            --text: #1e293b;
            --muted: #64748b;
            --border: #e9edf5;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
        }

        .main-content {
            margin-left: 250px;
            padding: 28px 32px;
            min-height: 100vh;
        }

        /* HEADER */
        .dashboard-header {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 28px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, .03);
        }

        .header-title {
            font-size: 21px;
            font-weight: 750;
            margin: 0 0 5px;
            letter-spacing: -.4px;
        }

        .header-description {
            color: var(--muted);
            font-size: 13px;
            margin: 0;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .profile-icon {
            width: 43px;
            height: 43px;
            border-radius: 13px;
            background: #eaf1ff;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
        }

        .profile-name {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .profile-role {
            color: var(--muted);
            font-size: 12px;
        }

        /* SECTION */
        .section-heading {
            margin-bottom: 15px;
        }

        .section-title {
            font-size: 16px;
            font-weight: 750;
            margin: 0;
        }

        .section-subtitle {
            font-size: 12px;
            color: var(--muted);
            margin-top: 5px;
        }

        /* STATISTIC CARDS */
        .stat-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 19px;
            height: 100%;
            transition: .2s ease;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .025);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 22px rgba(15, 23, 42, .07);
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--muted);
            font-weight: 600;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 21px;
        }

        .stat-number {
            font-size: 29px;
            font-weight: 750;
            letter-spacing: -.8px;
            margin: 13px 0 2px;
        }

        .stat-caption {
            color: var(--muted);
            font-size: 11px;
        }

        .icon-blue {
            color: #2563eb;
            background: #eaf1ff;
        }

        .icon-green {
            color: #059669;
            background: #e6f8f1;
        }

        .icon-purple {
            color: #7c3aed;
            background: #f1eaff;
        }

        .icon-orange {
            color: #d97706;
            background: #fff4df;
        }

        /* GRAFIK */
        .chart-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 21px;
            height: 100%;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .025);
        }

        .chart-card-header {
            margin-bottom: 18px;
        }

        .chart-title {
            font-size: 15px;
            font-weight: 750;
            margin: 0 0 5px;
        }

        .chart-description {
            color: var(--muted);
            font-size: 11px;
            margin: 0;
        }

        .chart-container {
            position: relative;
            height: 270px;
            width: 100%;
        }

        .chart-container.small {
            height: 245px;
        }

        /* TABLE */
        .table-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 22px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .025);
        }

        .table-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .table-title {
            font-size: 16px;
            font-weight: 750;
            margin: 0 0 4px;
        }

        .table-description {
            font-size: 12px;
            color: var(--muted);
            margin: 0;
        }

        .btn-view {
            background: #edf3ff;
            color: var(--primary);
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 650;
            padding: 9px 13px;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-view:hover {
            background: var(--primary);
            color: white;
        }

        .table {
            margin-bottom: 0;
            min-width: 750px;
        }

        .table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 14px 12px;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        .table tbody td {
            font-size: 12px;
            padding: 15px 12px;
            border-color: #f0f2f6;
            color: #475569;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr:hover {
            background: #fafcff;
        }

        .borrower-name {
            font-weight: 650;
            color: #1e293b;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .status-warning {
            color: #a16207;
            background: #fef3c7;
        }

        .status-success {
            color: #047857;
            background: #d1fae5;
        }

        .status-danger {
            color: #b91c1c;
            background: #fee2e2;
        }

        .status-primary {
            color: #1d4ed8;
            background: #dbeafe;
        }

        .status-secondary {
            color: #475569;
            background: #e2e8f0;
        }

        /* FOOTER */
        .dashboard-footer {
            text-align: center;
            color: #94a3b8;
            font-size: 11px;
            padding: 25px 0 5px;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 18px 14px;
            }

            .dashboard-header {
                padding: 17px;
                align-items: flex-start;
                flex-direction: column;
            }

            .admin-profile {
                border-top: 1px solid var(--border);
                padding-top: 13px;
                width: 100%;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-number {
                font-size: 25px;
            }

            .table-card,
            .chart-card {
                padding: 15px;
            }

            .table-card-header {
                align-items: flex-start;
            }

            .chart-container {
                height: 240px;
            }

            .chart-container.small {
                height: 225px;
            }
        }

        @media (max-width: 400px) {
            .table-card-header {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<main class="main-content">

    <!-- HEADER DASHBOARD -->
    <section class="dashboard-header">
        <div>
            <h1 class="header-title">Dashboard Admin</h1>
            <p class="header-description">
                Selamat datang di sistem informasi peminjaman barang SIPINJAM.
            </p>
        </div>

        <div class="admin-profile">
            <div class="profile-icon">
                <i class="bi bi-person-fill"></i>
            </div>

            <div>
                <div class="profile-name">
                    <?= e($_SESSION['nama_lengkap'] ?? 'Administrator') ?>
                </div>
                <div class="profile-role">Administrator</div>
            </div>
        </div>
    </section>

    <!-- RINGKASAN DATA -->
    <div class="section-heading">
        <h2 class="section-title">Ringkasan Data</h2>
        <p class="section-subtitle">
            Informasi jumlah data dalam sistem SIPINJAM.
        </p>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Barang</span>
                    <div class="stat-icon icon-blue">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
                <div class="stat-number"><?= number_format($totalBarang) ?></div>
                <div class="stat-caption">Barang inventaris terdaftar</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Pengguna</span>
                    <div class="stat-icon icon-green">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
                <div class="stat-number"><?= number_format($totalPengguna) ?></div>
                <div class="stat-caption">Akun pengguna sistem</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Peminjaman</span>
                    <div class="stat-icon icon-purple">
                        <i class="bi bi-clipboard-check"></i>
                    </div>
                </div>
                <div class="stat-number"><?= number_format($totalPeminjaman) ?></div>
                <div class="stat-caption">Seluruh transaksi peminjaman</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Menunggu Persetujuan</span>
                    <div class="stat-icon icon-orange">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <div class="stat-number"><?= number_format($totalMenunggu) ?></div>
                <div class="stat-caption">Peminjaman perlu diperiksa</div>
            </div>
        </div>

    </div>

    <!-- GRAFIK STATISTIK -->
    <div class="section-heading">
        <h2 class="section-title">Grafik Statistik</h2>
        <p class="section-subtitle">
            Visualisasi data inventaris dan aktivitas peminjaman.
        </p>
    </div>

    <!-- GRAFIK PEMINJAMAN PER BULAN -->
    <div class="row g-3 mb-3">

        <div class="col-12">
            <div class="chart-card">
                <div class="chart-card-header">
                    <h3 class="chart-title">Peminjaman per Bulan</h3>
                    <p class="chart-description">
                        Jumlah transaksi peminjaman selama enam bulan terakhir.
                    </p>
                </div>

                <div class="chart-container">
                    <canvas id="grafikPeminjaman"></canvas>
                </div>
            </div>
        </div>

    </div>

    <!-- GRAFIK KONDISI DAN STATUS -->
    <div class="row g-3 mb-4">

        <div class="col-12 col-lg-6">
            <div class="chart-card">
                <div class="chart-card-header">
                    <h3 class="chart-title">Kondisi Barang</h3>
                    <p class="chart-description">
                        Perbandingan kondisi seluruh barang inventaris.
                    </p>
                </div>

                <div class="chart-container small">
                    <canvas id="grafikKondisi"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="chart-card">
                <div class="chart-card-header">
                    <h3 class="chart-title">Status Peminjaman</h3>
                    <p class="chart-description">
                        Jumlah transaksi berdasarkan status peminjaman.
                    </p>
                </div>

                <div class="chart-container small">
                    <canvas id="grafikStatus"></canvas>
                </div>
            </div>
        </div>

    </div>

    <!-- PEMINJAMAN TERBARU -->
    <section class="table-card">

        <div class="table-card-header">
            <div>
                <h2 class="table-title">Peminjaman Terbaru</h2>
                <p class="table-description">
                    Lima transaksi peminjaman yang terakhir tercatat.
                </p>
            </div>

            <a href="peminjaman.php" class="btn-view">
                Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Peminjam</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($resultPeminjaman && mysqli_num_rows($resultPeminjaman) > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($resultPeminjaman)): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <div class="borrower-name">
                                    <?= e($row['nama_lengkap']) ?>
                                </div>
                            </td>

                            <td><?= e($row['nama_barang']) ?></td>

                            <td>
                                <strong><?= (int) $row['jumlah'] ?></strong>
                            </td>

                            <td><?= e($row['tgl_pinjam']) ?></td>

                            <td><?= e($row['tgl_kembali_rencana']) ?></td>

                            <td>
                                <?php $warna = warna_status($row['status']); ?>
                                <span class="status-badge status-<?= e($warna) ?>">
                                    <?= e(ucfirst($row['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <div class="text-secondary mb-2">
                                <i class="bi bi-inbox fs-2"></i>
                            </div>
                            <div class="fw-semibold text-secondary">
                                Belum ada data peminjaman.
                            </div>
                            <small class="text-secondary">
                                Transaksi peminjaman akan ditampilkan di sini.
                            </small>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

    <footer class="dashboard-footer">
        &copy; <?= date('Y') ?> SIPINJAM
        <span class="mx-1">|</span>
        Sistem Informasi Peminjaman Alat dan Barang
    </footer>

</main>

<!-- CHART.JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Data dari database
    const labelBulan = <?= $chartLabelBulan ?>;
    const dataBulan = <?= $chartBulan ?>;
    const dataKondisi = <?= $chartKondisi ?>;
    const dataStatus = <?= $chartStatus ?>;

    // Pengaturan umum grafik
    Chart.defaults.font.family = "'Segoe UI', Arial, sans-serif";
    Chart.defaults.color = '#64748b';

    // Grafik peminjaman per bulan
    new Chart(document.getElementById('grafikPeminjaman'), {
        type: 'bar',
        data: {
            labels: labelBulan,
            datasets: [{
                label: 'Jumlah Peminjaman',
                data: dataBulan,
                backgroundColor: 'rgba(37, 99, 235, 0.78)',
                hoverBackgroundColor: '#1d4ed8',
                borderRadius: 7,
                maxBarThickness: 48
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#172b4d',
                    padding: 12,
                    displayColors: false
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    border: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        stepSize: 1
                    },
                    grid: {
                        color: '#eef2f7'
                    },
                    border: {
                        display: false,
                        dash: [4, 4]
                    }
                }
            }
        }
    });

    // Grafik kondisi barang
    new Chart(document.getElementById('grafikKondisi'), {
        type: 'doughnut',
        data: {
            labels: ['Baik', 'Rusak Ringan', 'Rusak Berat'],
            datasets: [{
                data: dataKondisi,
                backgroundColor: [
                    '#10b981',
                    '#f59e0b',
                    '#ef4444'
                ],
                borderColor: '#ffffff',
                borderWidth: 4,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 18,
                        font: {
                            size: 11
                        }
                    }
                }
            }
        }
    });

    // Grafik status peminjaman
    new Chart(document.getElementById('grafikStatus'), {
        type: 'doughnut',
        data: {
            labels: ['Menunggu', 'Disetujui', 'Ditolak', 'Dikembalikan'],
            datasets: [{
                data: dataStatus,
                backgroundColor: [
                    '#f59e0b',
                    '#10b981',
                    '#ef4444',
                    '#3b82f6'
                ],
                borderColor: '#ffffff',
                borderWidth: 4,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 15,
                        font: {
                            size: 11
                        }
                    }
                }
            }
        }
    });
</script>

</body>
</html>
