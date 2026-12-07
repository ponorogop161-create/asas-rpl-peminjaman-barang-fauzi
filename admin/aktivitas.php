
<?php
require_once __DIR__ . '/../config/config.php';
wajib_admin();

// Filter
$cari = trim($_GET['cari'] ?? '');
$role = trim($_GET['role'] ?? '');
$tanggal = trim($_GET['tanggal'] ?? '');

$roleValid = ['admin', 'petugas', 'peminjam'];

$sql = "
    SELECT
        l.id_log,
        l.id_user,
        l.aktivitas,
        l.keterangan,
        l.waktu,
        u.nama_lengkap,
        u.username,
        u.role
    FROM log_aktivitas l
    LEFT JOIN users u ON l.id_user = u.id_user
    WHERE 1=1
";

$types = '';
$params = [];

if ($cari !== '') {
    $sql .= " AND (
        l.aktivitas LIKE ?
        OR l.keterangan LIKE ?
        OR u.nama_lengkap LIKE ?
        OR u.username LIKE ?
    )";

    $keyword = "%{$cari}%";
    $types .= 'ssss';

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if (in_array($role, $roleValid, true)) {
    $sql .= " AND u.role = ?";
    $types .= 's';
    $params[] = $role;
}

if ($tanggal !== '') {
    $sql .= " AND DATE(l.waktu) = ?";
    $types .= 's';
    $params[] = $tanggal;
}

$sql .= " ORDER BY l.waktu DESC, l.id_log DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Statistik keseluruhan
$statistik = [
    'total' => 0,
    'admin' => 0,
    'petugas' => 0,
    'peminjam' => 0
];

$queryStatistik = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN u.role = 'admin' THEN 1 ELSE 0 END) AS admin,
        SUM(CASE WHEN u.role = 'petugas' THEN 1 ELSE 0 END) AS petugas,
        SUM(CASE WHEN u.role = 'peminjam' THEN 1 ELSE 0 END) AS peminjam
    FROM log_aktivitas l
    LEFT JOIN users u ON l.id_user = u.id_user
");

if ($queryStatistik) {
    $data = mysqli_fetch_assoc($queryStatistik);

    foreach ($statistik as $key => $value) {
        $statistik[$key] = (int) ($data[$key] ?? 0);
    }
}

function badgeRole($role)
{
    $warna = [
        'admin' => 'role-admin',
        'petugas' => 'role-petugas',
        'peminjam' => 'role-peminjam'
    ];

    $class = $warna[$role] ?? 'role-lain';

    return '<span class="role-badge ' . $class . '">' .
        htmlspecialchars(ucfirst($role ?: 'Tidak diketahui'), ENT_QUOTES, 'UTF-8') .
    '</span>';
}

function iconAktivitas($aktivitas)
{
    $aktivitas = strtolower((string) $aktivitas);

    if (strpos($aktivitas, 'login') !== false) {
        return 'bi-box-arrow-in-right';
    }

    if (strpos($aktivitas, 'pinjam') !== false) {
        return 'bi-box-seam';
    }

    if (strpos($aktivitas, 'setuju') !== false) {
        return 'bi-check-circle';
    }

    if (strpos($aktivitas, 'tolak') !== false) {
        return 'bi-x-circle';
    }

    if (strpos($aktivitas, 'kembali') !== false) {
        return 'bi-arrow-return-left';
    }

    if (strpos($aktivitas, 'hapus') !== false) {
        return 'bi-trash';
    }

    if (strpos($aktivitas, 'ubah') !== false || strpos($aktivitas, 'edit') !== false) {
        return 'bi-pencil-square';
    }

    return 'bi-activity';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Log Aktivitas | SIPINJAM</title>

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
        .icon-purple { background: #f0eaff; color: #8758db; }

        .stat-label {
            color: var(--muted);
            font-size: 12px;
            font-weight: 500;
        }

        .stat-number {
            font-size: 26px;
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

        .search-box {
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 13px;
            top: 13px;
            color: #9aa4b5;
        }

        .search-box input {
            padding-left: 38px;
        }

        .btn-primary-custom {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 9px;
            padding: 10px 17px;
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
            padding: 15px 13px;
            border-bottom: 1px solid #f0f2f6;
            vertical-align: middle;
            font-size: 12px;
        }

        .table tbody tr:hover {
            background: #fafbff;
        }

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

        .role-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .role-admin { background: #eaf0ff; color: #315efb; }
        .role-petugas { background: #e6f8ee; color: #16965c; }
        .role-peminjam { background: #fff5df; color: #c88a17; }
        .role-lain { background: #f0f2f6; color: #64748b; }

        .activity-icon {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            background: #eaf0ff;
            color: var(--primary);
            border-radius: 10px;
            font-size: 15px;
        }

        .empty-state {
            padding: 55px 20px !important;
            text-align: center;
            color: var(--muted);
        }

        .empty-state i {
            font-size: 35px;
            display: block;
            margin-bottom: 10px;
            color: #c3ccda;
        }

        .footer-note {
            color: #9aa4b5;
            font-size: 11px;
            margin-top: 20px;
            text-align: center;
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
                <i class="bi bi-grid me-1"></i> Dashboard / Aktivitas
            </div>

            <h2 class="page-title mb-1">Log Aktivitas</h2>

            <p class="page-subtitle mb-0">
                Pantau riwayat aktivitas seluruh pengguna sistem SIPINJAM.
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

    <!-- Statistik -->
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Aktivitas</span>
                    <div class="stat-icon icon-blue">
                        <i class="bi bi-activity"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= $statistik['total']; ?>
                </h3>
                <small class="text-muted">Seluruh catatan aktivitas</small>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Aktivitas Admin</span>
                    <div class="stat-icon icon-blue">
                        <i class="bi bi-shield-check"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= $statistik['admin']; ?>
                </h3>
                <small class="text-muted">Aktivitas administrator</small>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Aktivitas Petugas</span>
                    <div class="stat-icon icon-green">
                        <i class="bi bi-person-badge"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= $statistik['petugas']; ?>
                </h3>
                <small class="text-muted">Aktivitas petugas</small>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Aktivitas Peminjam</span>
                    <div class="stat-icon icon-orange">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
                <h3 class="stat-number">
                    <?= $statistik['peminjam']; ?>
                </h3>
                <small class="text-muted">Aktivitas peminjam</small>
            </div>
        </div>

    </div>

    <!-- Filter -->
    <div class="content-card mb-4">

        <div class="content-header">
            <h5 class="section-title mb-1">
                <i class="bi bi-funnel text-primary me-2"></i>
                Filter Aktivitas
            </h5>
            <small class="text-muted">
                Cari aktivitas berdasarkan kata kunci, role, dan tanggal.
            </small>
        </div>

        <div class="content-body">

            <form method="GET" class="row g-3 align-items-end">

                <div class="col-lg-5">
                    <label class="form-label">Pencarian</label>
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input
                            type="text"
                            name="cari"
                            class="form-control"
                            placeholder="Nama pengguna atau aktivitas..."
                            value="<?= e($cari); ?>"
                        >
                    </div>
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Role Pengguna</label>
                    <select name="role" class="form-select">
                        <option value="">Semua Role</option>

                        <?php foreach ($roleValid as $item): ?>
                            <option value="<?= e($item); ?>"
                                <?= $role === $item ? 'selected' : ''; ?>>
                                <?= e(ucfirst($item)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Tanggal</label>
                    <input
                        type="date"
                        name="tanggal"
                        class="form-control"
                        value="<?= e($tanggal); ?>"
                    >
                </div>

                <div class="col-lg-3 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-custom">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>

                    <a href="aktivitas.php" class="btn btn-light-custom">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                    </a>
                </div>

            </form>

        </div>
    </div>

    <!-- Tabel Aktivitas -->
    <div class="content-card">

        <div class="content-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="section-title mb-1">Riwayat Aktivitas</h5>
                <small class="text-muted">
                    Catatan aktivitas pengguna berdasarkan waktu terbaru.
                </small>
            </div>

            <span class="badge text-primary bg-primary-subtle px-3 py-2">
                <i class="bi bi-database me-1"></i>
                <?= mysqli_num_rows($result); ?> Data
            </span>
        </div>

        <div class="content-body">

            <div class="table-responsive">
                <table class="table align-middle">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Aktivitas</th>
                            <th>Keterangan</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>
                                <td class="text-muted fw-semibold">
                                    <?= $no++; ?>
                                </td>

                                <td>
                                    <span class="user-name">
                                        <?= e($row['nama_lengkap'] ?? 'Pengguna dihapus'); ?>
                                    </span>

                                    <span class="sub-text">
                                        @<?= e($row['username'] ?? 'tidak tersedia'); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= badgeRole($row['role'] ?? ''); ?>
                                </td>

                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="activity-icon">
                                            <i class="bi <?= e(iconAktivitas($row['aktivitas'])); ?>"></i>
                                        </div>

                                        <strong>
                                            <?= e($row['aktivitas']); ?>
                                        </strong>
                                    </div>
                                </td>

                                <td style="min-width:220px;white-space:normal">
                                    <?= e($row['keterangan'] ?: '-'); ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= $row['waktu']
                                            ? date('d M Y', strtotime($row['waktu']))
                                            : '-'; ?>
                                    </strong>

                                    <span class="sub-text">
                                        <?= $row['waktu']
                                            ? date('H:i:s', strtotime($row['waktu']))
                                            : ''; ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-state">
                                <i class="bi bi-clock-history"></i>
                                <strong class="d-block mb-1">
                                    Belum Ada Aktivitas
                                </strong>
                                <span>
                                    Catatan aktivitas akan muncul ketika pengguna melakukan kegiatan di sistem.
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
