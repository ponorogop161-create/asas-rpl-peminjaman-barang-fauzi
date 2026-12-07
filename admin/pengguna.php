
<?php
require_once __DIR__ . '/../config/config.php';
wajib_admin();

$error = '';
$success = '';
$editPengguna = null;

$roleValid = ['admin', 'petugas', 'peminjam'];
$statusValid = ['aktif', 'nonaktif'];

$cari = trim($_GET['cari'] ?? '');
$filterRole = trim($_GET['role'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

// ==============================
// TAMBAH PENGGUNA
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'peminjam';
    $noTelp = trim($_POST['no_telp'] ?? '');
    $status = $_POST['status'] ?? 'aktif';

    if (
        $nama === '' || $username === '' || $password === '' ||
        !in_array($role, $roleValid, true) ||
        !in_array($status, $statusValid, true)
    ) {
        $error = 'Lengkapi data pengguna dengan benar.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users
             (nama_lengkap, username, password, role, no_telp, status)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ssssss",
            $nama,
            $username,
            $hash,
            $role,
            $noTelp,
            $status
        );

        if (mysqli_stmt_execute($stmt)) {
            header('Location: pengguna.php?pesan=tambah');
            exit;
        } else {
            $error = mysqli_errno($conn) === 1062
                ? 'Username sudah digunakan.'
                : 'Gagal menambahkan pengguna.';
        }

        mysqli_stmt_close($stmt);
    }
}

// ==============================
// EDIT PENGGUNA
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $id = (int) ($_POST['id_user'] ?? 0);
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $noTelp = trim($_POST['no_telp'] ?? '');
    $status = $_POST['status'] ?? '';

    if (
        $id <= 0 || $nama === '' || $username === '' ||
        !in_array($role, $roleValid, true) ||
        !in_array($status, $statusValid, true)
    ) {
        $error = 'Data pengguna tidak valid.';
    } elseif (
        $id === (int) $_SESSION['id_user'] &&
        $status !== 'aktif'
    ) {
        $error = 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.';
    } elseif (
        $id === (int) $_SESSION['id_user'] &&
        $role !== 'admin'
    ) {
        $error = 'Anda tidak dapat mengubah role akun Admin yang sedang digunakan.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } else {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE users
                 SET nama_lengkap=?, username=?, password=?,
                     role=?, no_telp=?, status=?
                 WHERE id_user=?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssi",
                $nama,
                $username,
                $hash,
                $role,
                $noTelp,
                $status,
                $id
            );
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE users
                 SET nama_lengkap=?, username=?, role=?,
                     no_telp=?, status=?
                 WHERE id_user=?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sssssi",
                $nama,
                $username,
                $role,
                $noTelp,
                $status,
                $id
            );
        }

        if (mysqli_stmt_execute($stmt)) {
            if ($id === (int) $_SESSION['id_user']) {
                $_SESSION['nama_lengkap'] = $nama;
                $_SESSION['username'] = $username;
            }

            header('Location: pengguna.php?pesan=edit');
            exit;
        } else {
            $error = mysqli_errno($conn) === 1062
                ? 'Username sudah digunakan.'
                : 'Gagal memperbarui pengguna.';
        }

        mysqli_stmt_close($stmt);
    }
}

// ==============================
// HAPUS PENGGUNA
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    $id = (int) ($_POST['id_user'] ?? 0);

    if ($id === (int) $_SESSION['id_user']) {
        $error = 'Anda tidak dapat menghapus akun sendiri.';
    } elseif ($id <= 0) {
        $error = 'Data pengguna tidak valid.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM users WHERE id_user = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            header('Location: pengguna.php?pesan=hapus');
            exit;
        } else {
            $error = 'Pengguna tidak dapat dihapus karena masih memiliki riwayat peminjaman atau pengembalian.';
        }

        mysqli_stmt_close($stmt);
    }
}

// ==============================
// PESAN NOTIFIKASI
// ==============================
if (isset($_GET['pesan'])) {
    $pesan = [
        'tambah' => 'Pengguna berhasil ditambahkan.',
        'edit' => 'Data pengguna berhasil diperbarui.',
        'hapus' => 'Pengguna berhasil dihapus.'
    ];

    $success = $pesan[$_GET['pesan']] ?? '';
}

// ==============================
// DATA EDIT
// ==============================
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_user, nama_lengkap, username, role, no_telp, status
         FROM users WHERE id_user = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $resultEdit = mysqli_stmt_get_result($stmt);
    $editPengguna = mysqli_fetch_assoc($resultEdit);

    mysqli_stmt_close($stmt);

    if (!$editPengguna) {
        $error = 'Pengguna tidak ditemukan.';
    }
}

// ==============================
// STATISTIK PENGGUNA
// ==============================
$statistik = [
    'total' => 0,
    'admin' => 0,
    'petugas' => 0,
    'peminjam' => 0,
    'aktif' => 0,
    'nonaktif' => 0
];

$queryStatistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(role = 'admin') AS admin,
        SUM(role = 'petugas') AS petugas,
        SUM(role = 'peminjam') AS peminjam,
        SUM(status = 'aktif') AS aktif,
        SUM(status = 'nonaktif') AS nonaktif
     FROM users"
);

if ($queryStatistik) {
    $dataStatistik = mysqli_fetch_assoc($queryStatistik);

    foreach ($statistik as $key => $value) {
        $statistik[$key] = (int) ($dataStatistik[$key] ?? 0);
    }
}

// ==============================
// DATA PENGGUNA + FILTER
// ==============================
$sql = "
    SELECT
        id_user,
        nama_lengkap,
        username,
        role,
        no_telp,
        status,
        created_at
    FROM users
    WHERE 1=1
";

$types = '';
$params = [];

if ($cari !== '') {
    $sql .= " AND (
        nama_lengkap LIKE ?
        OR username LIKE ?
        OR no_telp LIKE ?
    )";

    $keyword = "%{$cari}%";

    $types .= 'sss';
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if (in_array($filterRole, $roleValid, true)) {
    $sql .= " AND role = ?";
    $types .= 's';
    $params[] = $filterRole;
}

if (in_array($filterStatus, $statusValid, true)) {
    $sql .= " AND status = ?";
    $types .= 's';
    $params[] = $filterStatus;
}

$sql .= " ORDER BY id_user DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Gagal menyiapkan query: ' . e(mysqli_error($conn)));
}

if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$totalDitampilkan = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Data Pengguna | SIPINJAM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #315efb;
            --background: #f5f7fb;
            --text: #25324b;
            --muted: #8993a7;
            --border: #edf0f5;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            font-size: 13px;
        }

        /* KONTEN UTAMA */
        .main-content {
            margin-left: 250px;
            padding: 30px 35px;
            min-height: 100vh;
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

        .breadcrumb-text {
            color: var(--primary);
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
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
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            background: #eaf0ff;
            color: var(--primary);
            border-radius: 11px;
            font-size: 18px;
        }

        /* STATISTIK */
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
            justify-content: space-between;
            align-items: center;
        }

        .stat-label {
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }

        .stat-number {
            font-size: 27px;
            font-weight: 800;
            margin: 12px 0 3px;
            letter-spacing: -.8px;
        }

        .stat-description {
            color: var(--muted);
            font-size: 11px;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            font-size: 19px;
        }

        .icon-blue {
            background: #eaf0ff;
            color: #315efb;
        }

        .icon-green {
            background: #e4f8ed;
            color: #16a36a;
        }

        .icon-orange {
            background: #fff4df;
            color: #e99a20;
        }

        .icon-purple {
            background: #f0eaff;
            color: #8758db;
        }

        /* KARTU KONTEN */
        .content-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(20,40,80,.025);
            overflow: hidden;
        }

        .content-header {
            padding: 21px 23px;
            border-bottom: 1px solid var(--border);
        }

        .content-body {
            padding: 22px 23px;
        }

        .section-title {
            font-size: 16px;
            font-weight: 700;
            color: #25324b;
        }

        .section-description {
            font-size: 11px;
            color: var(--muted);
        }

        /* TOMBOL */
        .btn-add {
            background: var(--primary);
            border: none;
            color: white;
            padding: 11px 17px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(49,94,251,.18);
        }

        .btn-add:hover {
            background: #244bd4;
            color: white;
        }

        .btn-search {
            background: var(--primary);
            border: none;
            color: white;
            border-radius: 9px;
            padding: 10px 16px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-search:hover {
            background: #244bd4;
            color: white;
        }

        .btn-reset {
            border: 1px solid #e5e9f0;
            background: white;
            color: #64748b;
            border-radius: 9px;
            padding: 10px 14px;
            font-size: 12px;
        }

        .btn-reset:hover {
            background: #f8faff;
            color: #334155;
        }

        /* FORM */
        .form-control,
        .form-select {
            min-height: 41px;
            border: 1px solid #e5e9f0;
            border-radius: 9px;
            font-size: 12px;
            box-shadow: none !important;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
        }

        .search-box {
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 13px;
            top: 12px;
            color: #9aa4b5;
        }

        .search-box input {
            padding-left: 38px;
        }

        /* TABEL */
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
            letter-spacing: .45px;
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

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            display: grid;
            place-items: center;
            background: #eaf0ff;
            color: #315efb;
            font-size: 15px;
            flex-shrink: 0;
        }

        .user-name {
            color: #263653;
            font-weight: 700;
            font-size: 12px;
        }

        .user-username {
            display: block;
            color: #9aa4b5;
            font-size: 10px;
            margin-top: 3px;
        }

        .phone-text {
            color: #64748b;
        }

        /* BADGE ROLE */
        .role-badge,
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .role-admin {
            background: #eaf0ff;
            color: #315efb;
        }

        .role-petugas {
            background: #e4f8ed;
            color: #16965c;
        }

        .role-peminjam {
            background: #e5f5ff;
            color: #1680b8;
        }

        .status-aktif {
            background: #e4f8ed;
            color: #16965c;
        }

        .status-nonaktif {
            background: #f1f3f6;
            color: #778399;
        }

        .badge-dot {
            width: 6px;
            height: 6px;
            background: currentColor;
            border-radius: 50%;
        }

        /* TOMBOL AKSI */
        .btn-action {
            width: 31px;
            height: 31px;
            display: inline-grid;
            place-items: center;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            text-decoration: none;
            transition: .2s;
        }

        .btn-edit {
            background: #fff4df;
            color: #d28a12;
        }

        .btn-edit:hover {
            background: #ffe8b9;
            color: #a66b00;
        }

        .btn-delete {
            background: #ffeded;
            color: #dc4c4c;
        }

        .btn-delete:hover {
            background: #ffdada;
            color: #b82f2f;
        }

        /* NOTIFIKASI */
        .alert {
            border: none;
            border-radius: 11px;
            font-size: 12px;
            padding: 13px 16px;
        }

        /* MODAL */
        .modal-content {
            border: none;
            border-radius: 15px;
            box-shadow: 0 15px 45px rgba(20,40,80,.15);
        }

        .modal-header {
            padding: 20px 22px;
            border-bottom: 1px solid var(--border);
        }

        .modal-body {
            padding: 22px;
        }

        .modal-footer {
            padding: 15px 22px;
            border-top: 1px solid var(--border);
        }

        .modal-title {
            font-size: 16px;
            font-weight: 700;
        }

        .form-label {
            color: #44516a;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .modal .form-control,
        .modal .form-select {
            min-height: 43px;
        }

        .btn-modal-save {
            background: var(--primary);
            border: none;
            color: white;
            border-radius: 8px;
            padding: 9px 17px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-modal-save:hover {
            background: #244bd4;
            color: white;
        }

        /* DATA KOSONG */
        .empty-state {
            text-align: center;
            padding: 55px 20px !important;
            color: var(--muted);
        }

        .empty-state i {
            display: block;
            font-size: 36px;
            color: #c3ccda;
            margin-bottom: 10px;
        }

        .footer-note {
            color: #9aa4b5;
            font-size: 11px;
            margin-top: 20px;
            text-align: center;
        }

        /* RESPONSIVE */
        @media(max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 18px;
            }

            .page-title {
                font-size: 21px;
            }

            .admin-profile {
                display: none;
            }

            .content-header,
            .content-body {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<main class="main-content">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <div class="breadcrumb-text">
                <i class="bi bi-grid me-1"></i>
                Dashboard / Data Pengguna
            </div>

            <h2 class="page-title mb-1">Data Pengguna</h2>

            <p class="page-subtitle mb-0">
                Kelola akun Admin, Petugas, dan Peminjam SIPINJAM.
            </p>
        </div>

        <div class="d-flex align-items-center gap-3 flex-wrap">

            <div class="admin-profile">
                <div class="profile-icon">
                    <i class="bi bi-person-fill"></i>
                </div>

                <div>
                    <div class="fw-bold">
                        <?= e($_SESSION['nama_lengkap'] ?? 'Administrator'); ?>
                    </div>
                    <small class="text-muted">Administrator</small>
                </div>
            </div>

            <button class="btn btn-add"
                    data-bs-toggle="modal"
                    data-bs-target="#modalTambah">
                <i class="bi bi-person-plus me-1"></i>
                Tambah Pengguna
            </button>

        </div>
    </div>

    <!-- NOTIFIKASI -->
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <?= e($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= e($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Pengguna</span>
                    <div class="stat-icon icon-blue">
                        <i class="bi bi-people"></i>
                    </div>
                </div>

                <h3 class="stat-number"><?= $statistik['total']; ?></h3>
                <span class="stat-description">Seluruh akun terdaftar</span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Administrator</span>
                    <div class="stat-icon icon-purple">
                        <i class="bi bi-shield-lock"></i>
                    </div>
                </div>

                <h3 class="stat-number"><?= $statistik['admin']; ?></h3>
                <span class="stat-description">Akun pengelola sistem</span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Petugas</span>
                    <div class="stat-icon icon-orange">
                        <i class="bi bi-person-badge"></i>
                    </div>
                </div>

                <h3 class="stat-number"><?= $statistik['petugas']; ?></h3>
                <span class="stat-description">Petugas pengelola barang</span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-6">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Peminjam</span>
                    <div class="stat-icon icon-green">
                        <i class="bi bi-person"></i>
                    </div>
                </div>

                <h3 class="stat-number"><?= $statistik['peminjam']; ?></h3>
                <span class="stat-description">Pengguna layanan peminjaman</span>
            </div>
        </div>

    </div>

    <!-- TABEL PENGGUNA -->
    <div class="content-card">

        <div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-2">

            <div>
                <h5 class="section-title mb-1">
                    <i class="bi bi-people me-2 text-primary"></i>
                    Daftar Pengguna
                </h5>

                <span class="section-description">
                    Informasi akun dan hak akses pengguna sistem
                </span>
            </div>

            <span class="badge text-primary bg-primary-subtle px-3 py-2">
                <i class="bi bi-database me-1"></i>
                <?= $totalDitampilkan; ?> Data
            </span>

        </div>

        <div class="content-body">

            <!-- PENCARIAN DAN FILTER -->
            <form method="GET" class="row g-2 mb-4">

                <div class="col-lg-5 col-md-12">
                    <div class="search-box">
                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            class="form-control"
                            placeholder="Cari nama, username, atau telepon..."
                            value="<?= e($cari); ?>"
                        >
                    </div>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select name="role" class="form-select">
                        <option value="">Semua Role</option>

                        <?php foreach ($roleValid as $item): ?>
                            <option value="<?= e($item); ?>"
                                <?= $filterRole === $item ? 'selected' : ''; ?>>
                                <?= e(ucfirst($item)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>

                        <?php foreach ($statusValid as $item): ?>
                            <option value="<?= e($item); ?>"
                                <?= $filterStatus === $item ? 'selected' : ''; ?>>
                                <?= e(ucfirst($item)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-search">
                        <i class="bi bi-search me-1"></i>
                        Cari
                    </button>

                    <a href="pengguna.php" class="btn btn-reset">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Reset
                    </a>
                </div>

            </form>

            <!-- TABEL -->
            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>No. Telepon</th>
                            <th>Status</th>
                            <th>Tanggal Dibuat</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalDitampilkan > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <?php
                            $roleClass = [
                                'admin' => 'role-admin',
                                'petugas' => 'role-petugas',
                                'peminjam' => 'role-peminjam'
                            ];

                            $ikonRole = [
                                'admin' => 'bi-shield-lock',
                                'petugas' => 'bi-person-badge',
                                'peminjam' => 'bi-person'
                            ];
                            ?>

                            <tr>

                                <td class="text-secondary fw-semibold">
                                    <?= $no++; ?>
                                </td>

                                <td>
                                    <div class="d-flex align-items-center gap-2">

                                        <div class="user-avatar">
                                            <i class="bi bi-person-fill"></i>
                                        </div>

                                        <div>
                                            <div class="user-name">
                                                <?= e($row['nama_lengkap']); ?>
                                            </div>

                                            <span class="user-username">
                                                @<?= e($row['username']); ?>
                                            </span>
                                        </div>

                                    </div>
                                </td>

                                <td>
                                    <span class="role-badge <?= $roleClass[$row['role']] ?? 'role-peminjam'; ?>">
                                        <i class="bi <?= $ikonRole[$row['role']] ?? 'bi-person'; ?>"></i>
                                        <?= e(ucfirst($row['role'])); ?>
                                    </span>
                                </td>

                                <td class="phone-text">
                                    <i class="bi bi-telephone me-1 text-secondary"></i>
                                    <?= e($row['no_telp'] ?: '-'); ?>
                                </td>

                                <td>
                                    <span class="status-badge <?= $row['status'] === 'aktif' ? 'status-aktif' : 'status-nonaktif'; ?>">
                                        <span class="badge-dot"></span>
                                        <?= e(ucfirst($row['status'])); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="text-secondary">
                                        <?= $row['created_at']
                                            ? date('d M Y', strtotime($row['created_at']))
                                            : '-'; ?>
                                    </span>
                                </td>

                                <td class="text-center">

                                    <div class="d-flex justify-content-center gap-1">

                                        <a href="pengguna.php?edit=<?= (int) $row['id_user']; ?>"
                                           class="btn-action btn-edit"
                                           title="Edit pengguna">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <?php if ((int) $row['id_user'] !== (int) $_SESSION['id_user']): ?>

                                            <form method="POST"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')">

                                                <input type="hidden"
                                                       name="id_user"
                                                       value="<?= (int) $row['id_user']; ?>">

                                                <button type="submit"
                                                        name="hapus"
                                                        class="btn-action btn-delete"
                                                        title="Hapus pengguna">
                                                    <i class="bi bi-trash"></i>
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-state">
                                <i class="bi bi-people"></i>

                                <strong class="d-block mb-1">
                                    Data pengguna tidak ditemukan
                                </strong>

                                <span>
                                    Belum ada pengguna atau pencarian tidak cocok.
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
        SIPINJAM &copy; <?= date('Y'); ?> —
        Sistem Informasi Peminjaman Barang
    </div>

</main>

<!-- ============================== -->
<!-- MODAL TAMBAH PENGGUNA -->
<!-- ============================== -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form method="POST">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">
                            <i class="bi bi-person-plus text-primary me-2"></i>
                            Tambah Pengguna
                        </h5>
                        <small class="text-muted">Masukkan informasi akun baru.</small>
                    </div>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text"
                               name="nama_lengkap"
                               class="form-control"
                               maxlength="100"
                               placeholder="Masukkan nama lengkap"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text"
                               name="username"
                               class="form-control"
                               maxlength="50"
                               placeholder="Masukkan username"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password"
                               name="password"
                               class="form-control"
                               minlength="6"
                               placeholder="Minimal 6 karakter"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role Pengguna</label>
                        <select name="role" class="form-select" required>
                            <option value="admin">Admin</option>
                            <option value="petugas">Petugas</option>
                            <option value="peminjam" selected>Peminjam</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nomor Telepon</label>
                        <input type="text"
                               name="no_telp"
                               class="form-control"
                               maxlength="15"
                               placeholder="Contoh: 081234567890">
                    </div>

                    <div>
                        <label class="form-label">Status Akun</label>
                        <select name="status" class="form-select">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn btn-light border"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit"
                            name="tambah"
                            class="btn-modal-save">
                        <i class="bi bi-check-circle me-1"></i>
                        Simpan Pengguna
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- ============================== -->
<!-- MODAL EDIT PENGGUNA -->
<!-- ============================== -->
<?php if ($editPengguna): ?>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form method="POST">

                <input type="hidden"
                       name="id_user"
                       value="<?= (int) $editPengguna['id_user']; ?>">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">
                            <i class="bi bi-pencil-square text-warning me-2"></i>
                            Edit Pengguna
                        </h5>
                        <small class="text-muted">
                            Perbarui informasi akun pengguna.
                        </small>
                    </div>

                    <a href="pengguna.php" class="btn-close"></a>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text"
                               name="nama_lengkap"
                               class="form-control"
                               maxlength="100"
                               value="<?= e($editPengguna['nama_lengkap']); ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text"
                               name="username"
                               class="form-control"
                               maxlength="50"
                               value="<?= e($editPengguna['username']); ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password"
                               name="password"
                               class="form-control"
                               minlength="6"
                               placeholder="Kosongkan jika tidak ingin mengubah">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role Pengguna</label>
                        <select name="role" class="form-select">
                            <?php foreach ($roleValid as $role): ?>
                                <option value="<?= e($role); ?>"
                                    <?= $editPengguna['role'] === $role ? 'selected' : ''; ?>>
                                    <?= e(ucfirst($role)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nomor Telepon</label>
                        <input type="text"
                               name="no_telp"
                               class="form-control"
                               maxlength="15"
                               value="<?= e($editPengguna['no_telp'] ?? ''); ?>">
                    </div>

                    <div>
                        <label class="form-label">Status Akun</label>
                        <select name="status" class="form-select">
                            <?php foreach ($statusValid as $status): ?>
                                <option value="<?= e($status); ?>"
                                    <?= $editPengguna['status'] === $status ? 'selected' : ''; ?>>
                                    <?= e(ucfirst($status)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">
                    <a href="pengguna.php"
                       class="btn btn-light border">
                        Batal
                    </a>

                    <button type="submit"
                            name="edit"
                            class="btn-modal-save">
                        <i class="bi bi-check-circle me-1"></i>
                        Simpan Perubahan
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if ($editPengguna): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEdit = document.getElementById('modalEdit');

    if (modalEdit) {
        new bootstrap.Modal(modalEdit).show();
    }
});
</script>
<?php endif; ?>

</body>
</html>
