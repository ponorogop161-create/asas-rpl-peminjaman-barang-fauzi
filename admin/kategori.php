
<?php
require_once __DIR__ . '/../config/config.php';
wajib_admin();

$error = '';
$success = '';
$editKategori = null;

// TAMBAH KATEGORI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "ss", $nama, $deskripsi);

        if (mysqli_stmt_execute($stmt)) {
            header('Location: kategori.php?pesan=tambah');
            exit;
        } else {
            $error = mysqli_errno($conn) === 1062
                ? 'Nama kategori sudah tersedia.'
                : 'Gagal menambahkan kategori.';
        }

        mysqli_stmt_close($stmt);
    }
}

// EDIT KATEGORI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $id = (int) ($_POST['id_kategori'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($id <= 0 || $nama === '') {
        $error = 'Data kategori tidak valid.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE kategori
             SET nama_kategori = ?, deskripsi = ?
             WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param($stmt, "ssi", $nama, $deskripsi, $id);

        if (mysqli_stmt_execute($stmt)) {
            header('Location: kategori.php?pesan=edit');
            exit;
        } else {
            $error = mysqli_errno($conn) === 1062
                ? 'Nama kategori sudah digunakan.'
                : 'Gagal mengubah kategori.';
        }

        mysqli_stmt_close($stmt);
    }
}

// HAPUS KATEGORI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    $id = (int) ($_POST['id_kategori'] ?? 0);

    if ($id <= 0) {
        $error = 'ID kategori tidak valid.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM kategori WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            header('Location: kategori.php?pesan=hapus');
            exit;
        } else {
            $error = 'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.';
        }

        mysqli_stmt_close($stmt);
    }
}

// PESAN BERHASIL
if (isset($_GET['pesan'])) {
    $daftarPesan = [
        'tambah' => 'Kategori berhasil ditambahkan.',
        'edit' => 'Kategori berhasil diperbarui.',
        'hapus' => 'Kategori berhasil dihapus.'
    ];

    $success = $daftarPesan[$_GET['pesan']] ?? '';
}

// AMBIL KATEGORI UNTUK DIEDIT
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM kategori WHERE id_kategori = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $resultEdit = mysqli_stmt_get_result($stmt);
    $editKategori = mysqli_fetch_assoc($resultEdit);

    mysqli_stmt_close($stmt);

    if (!$editKategori) {
        $error = 'Kategori tidak ditemukan.';
    }
}

// AMBIL DATA KATEGORI DAN JUMLAH BARANG
$sql = "SELECT k.*, COUNT(b.id_barang) AS jumlah_barang
        FROM kategori k
        LEFT JOIN barang b ON k.id_kategori = b.id_kategori
        GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
        ORDER BY k.id_kategori DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die('Gagal mengambil kategori: ' . e(mysqli_error($conn)));
}

// SIMPAN DATA KE ARRAY UNTUK RINGKASAN DAN TABEL
$kategoriList = [];
$totalBarang = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $kategoriList[] = $row;
    $totalBarang += (int) $row['jumlah_barang'];
}

$totalKategori = count($kategoriList);
$kategoriTerpakai = 0;

foreach ($kategoriList as $kategori) {
    if ((int) $kategori['jumlah_barang'] > 0) {
        $kategoriTerpakai++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kategori Barang - SIPINJAM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --primary-light: #eff6ff;
            --dark: #172b4d;
            --muted: #64748b;
            --border: #e8edf4;
            --background: #f5f7fb;
        }

        body {
            background: var(--background);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            color: #1e293b;
        }

        .main-content {
            margin-left: 250px;
            padding: 28px 32px;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 25px;
        }

        .page-title {
            font-size: 25px;
            font-weight: 750;
            letter-spacing: -.6px;
            margin-bottom: 5px;
            color: #172b4d;
        }

        .page-subtitle {
            color: var(--muted);
            font-size: 14px;
            margin: 0;
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            border-radius: 9px;
            padding: 10px 16px;
            font-weight: 600;
            box-shadow: 0 3px 8px rgba(37, 99, 235, .15);
        }

        .btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }

        .summary-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 13px;
            padding: 19px;
            height: 100%;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: .2s ease;
        }

        .summary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, .05);
        }

        .summary-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            flex-shrink: 0;
        }

        .icon-blue {
            background: #eff6ff;
            color: #2563eb;
        }

        .icon-green {
            background: #ecfdf5;
            color: #059669;
        }

        .icon-purple {
            background: #f5f3ff;
            color: #7c3aed;
        }

        .summary-label {
            color: var(--muted);
            font-size: 12px;
            margin-bottom: 4px;
        }

        .summary-value {
            font-size: 23px;
            font-weight: 750;
            color: #172b4d;
            line-height: 1.2;
        }

        .content-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 13px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .025);
        }

        .card-heading {
            padding: 19px 22px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .card-heading h5 {
            font-size: 15px;
            font-weight: 700;
            color: #172b4d;
            margin: 0;
        }

        .card-heading p {
            font-size: 12px;
            color: var(--muted);
            margin: 4px 0 0;
        }

        .table {
            margin-bottom: 0;
            font-size: 13px;
        }

        .table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .45px;
            padding: 14px 18px;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        .table tbody td {
            padding: 15px 18px;
            border-color: #f0f2f6;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: #f8fbff;
        }

        .category-icon {
            width: 35px;
            height: 35px;
            background: var(--primary-light);
            color: var(--primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            margin-right: 10px;
            font-size: 16px;
        }

        .category-name {
            font-weight: 650;
            color: #243b60;
        }

        .description-text {
            color: #64748b;
            max-width: 280px;
            line-height: 1.5;
        }

        .count-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #eff6ff;
            color: #2563eb;
            padding: 6px 10px;
            border-radius: 7px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid transparent;
            text-decoration: none;
            transition: .2s;
            font-size: 14px;
        }

        .edit-btn {
            background: #fff7ed;
            color: #ea580c;
            border-color: #ffedd5;
        }

        .edit-btn:hover {
            background: #ffedd5;
            color: #c2410c;
        }

        .delete-btn {
            background: #fef2f2;
            color: #dc2626;
            border-color: #fee2e2;
        }

        .delete-btn:hover {
            background: #fee2e2;
            color: #b91c1c;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px !important;
        }

        .empty-icon {
            width: 55px;
            height: 55px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #eff6ff;
            color: #2563eb;
            border-radius: 15px;
            font-size: 25px;
            margin: 0 auto 13px;
        }

        .modal-content {
            border: 0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(15, 23, 42, .15);
        }

        .modal-header {
            padding: 19px 22px;
            border-bottom: 1px solid var(--border);
        }

        .modal-title {
            font-size: 17px;
            font-weight: 750;
            color: #172b4d;
        }

        .modal-body {
            padding: 22px;
        }

        .modal-footer {
            padding: 15px 22px;
            border-top: 1px solid var(--border);
        }

        .form-label {
            font-size: 13px;
            font-weight: 650;
            color: #334155;
            margin-bottom: 7px;
        }

        .form-control {
            border: 1px solid #dce3ed;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 13px;
        }

        .form-control:focus {
            border-color: #93b4fa;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
        }

        .alert {
            border: 0;
            border-radius: 10px;
            font-size: 13px;
            padding: 13px 16px;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 20px 15px;
            }

            .page-title {
                font-size: 22px;
            }

            .summary-card {
                padding: 15px;
            }

            .card-heading {
                padding: 16px;
            }

            .table thead th,
            .table tbody td {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<main class="main-content">

    <!-- HEADER -->
    <div class="page-header">
        <div>
            <h4 class="page-title">Kategori Barang</h4>
            <p class="page-subtitle">
                Kelola dan atur kategori inventaris barang.
            </p>
        </div>

        <button class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#modalTambah">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Kategori
        </button>
    </div>

    <!-- NOTIFIKASI -->
    <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-exclamation-circle-fill"></i>
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-check-circle-fill"></i>
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <!-- RINGKASAN -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="summary-card">
                <div class="summary-icon icon-blue">
                    <i class="bi bi-grid-fill"></i>
                </div>
                <div>
                    <div class="summary-label">Total Kategori</div>
                    <div class="summary-value">
                        <?= number_format($totalKategori) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="summary-card">
                <div class="summary-icon icon-green">
                    <i class="bi bi-box-seam-fill"></i>
                </div>
                <div>
                    <div class="summary-label">Total Barang</div>
                    <div class="summary-value">
                        <?= number_format($totalBarang) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="summary-card">
                <div class="summary-icon icon-purple">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <div class="summary-label">Kategori Digunakan</div>
                    <div class="summary-value">
                        <?= number_format($kategoriTerpakai) ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- TABEL KATEGORI -->
    <div class="content-card">

        <div class="card-heading">
            <div>
                <h5>Daftar Kategori</h5>
                <p>Daftar seluruh kategori barang dalam sistem.</p>
            </div>

            <span class="badge rounded-pill text-bg-light border px-3 py-2">
                <?= $totalKategori ?> Kategori
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th width="65">No.</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jumlah Barang</th>
                        <th width="110" class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($totalKategori > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($kategoriList as $row): ?>
                        <tr>
                            <td class="text-secondary">
                                <?= $no++ ?>
                            </td>

                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="category-icon">
                                        <i class="bi bi-tag-fill"></i>
                                    </span>

                                    <span class="category-name">
                                        <?= e($row['nama_kategori']) ?>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <div class="description-text">
                                    <?= e($row['deskripsi'] ?: 'Tidak ada deskripsi') ?>
                                </div>
                            </td>

                            <td>
                                <span class="count-badge">
                                    <i class="bi bi-box"></i>
                                    <?= (int) $row['jumlah_barang'] ?> Barang
                                </span>
                            </td>

                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">

                                    <a href="kategori.php?edit=<?= (int) $row['id_kategori'] ?>"
                                       class="action-btn edit-btn"
                                       title="Edit kategori">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <form method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">

                                        <input type="hidden"
                                               name="id_kategori"
                                               value="<?= (int) $row['id_kategori'] ?>">

                                        <button type="submit"
                                                name="hapus"
                                                class="action-btn delete-btn"
                                                title="Hapus kategori">
                                            <i class="bi bi-trash3"></i>
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-state">
                            <div class="empty-icon">
                                <i class="bi bi-folder2-open"></i>
                            </div>

                            <div class="fw-bold text-dark mb-1">
                                Belum Ada Kategori
                            </div>

                            <div class="text-secondary small mb-3">
                                Silakan tambahkan kategori barang pertama Anda.
                            </div>

                            <button class="btn btn-primary btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalTambah">
                                <i class="bi bi-plus-lg me-1"></i>
                                Tambah Kategori
                            </button>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

</main>

<!-- MODAL TAMBAH -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form method="POST">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Tambah Kategori</h5>
                        <small class="text-secondary">
                            Masukkan informasi kategori baru.
                        </small>
                    </div>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">
                            Nama Kategori <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="nama_kategori"
                               class="form-control"
                               maxlength="50"
                               placeholder="Contoh: Elektronik"
                               required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Deskripsi</label>

                        <textarea name="deskripsi"
                                  class="form-control"
                                  maxlength="255"
                                  rows="4"
                                  placeholder="Masukkan deskripsi kategori..."></textarea>

                        <small class="text-secondary">
                            Maksimal 255 karakter.
                        </small>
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
                            class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>
                        Simpan Kategori
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT -->
<?php if ($editKategori): ?>
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form method="POST">

                <input type="hidden"
                       name="id_kategori"
                       value="<?= (int) $editKategori['id_kategori'] ?>">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Edit Kategori</h5>
                        <small class="text-secondary">
                            Perbarui informasi kategori barang.
                        </small>
                    </div>

                    <a href="kategori.php"
                       class="btn-close"
                       aria-label="Tutup"></a>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">
                            Nama Kategori <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="nama_kategori"
                               class="form-control"
                               maxlength="50"
                               value="<?= e($editKategori['nama_kategori']) ?>"
                               required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Deskripsi</label>

                        <textarea name="deskripsi"
                                  class="form-control"
                                  maxlength="255"
                                  rows="4"><?= e($editKategori['deskripsi'] ?? '') ?></textarea>
                    </div>

                </div>

                <div class="modal-footer">
                    <a href="kategori.php"
                       class="btn btn-light border">
                        Batal
                    </a>

                    <button type="submit"
                            name="edit"
                            class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>
                        Simpan Perubahan
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if ($editKategori): ?>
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
