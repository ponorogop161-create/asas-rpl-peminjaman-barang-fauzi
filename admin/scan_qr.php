
<?php
require_once __DIR__ . '/../config/config.php';

wajib_admin();

$unit = null;
$kodeAset = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeAset = trim($_POST['kode_aset'] ?? '');

    if ($kodeAset === '') {
        $error = 'Silakan scan QR Code atau masukkan kode aset.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                u.*,
                b.kode_barang,
                b.nama_barang,
                b.barcode_pabrik,
                k.nama_kategori
             FROM unit_barang u
             INNER JOIN barang b ON u.id_barang = b.id_barang
             INNER JOIN kategori k ON b.id_kategori = k.id_kategori
             WHERE u.kode_aset = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, 's', $kodeAset);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $unit = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$unit) {
            $error = 'Kode aset ' . $kodeAset . ' tidak ditemukan.';
        }
    }
}

function warna_status_unit($status)
{
    return [
        'tersedia' => 'success',
        'dipinjam' => 'warning',
        'rusak' => 'danger',
        'hilang' => 'dark',
        'dihapus' => 'secondary'
    ][$status] ?? 'secondary';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Scan QR Code - <?= e(APP_NAME) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7fb;
            color: #263247;
            font-family: Arial, sans-serif;
        }

        .main-content {
            margin-left: 250px;
            padding: 28px 32px;
            min-height: 100vh;
        }

        .page-title {
            font-size: 25px;
            font-weight: 700;
        }

        .page-subtitle {
            color: #8490a3;
            font-size: 14px;
        }

        .scan-card,
        .result-card {
            background: white;
            border: 1px solid #edf0f5;
            border-radius: 14px;
            padding: 24px;
        }

        .scanner-icon {
            width: 70px;
            height: 70px;
            border-radius: 18px;
            background: #eaf1ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
            margin: 0 auto 18px;
        }

        .scan-input {
            font-size: 20px;
            text-align: center;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 15px;
            border: 2px solid #dce4f0;
            border-radius: 10px;
        }

        .scan-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
        }

        .result-label {
            font-size: 12px;
            color: #8490a3;
            margin-bottom: 5px;
        }

        .result-value {
            font-size: 14px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .asset-code {
            font-size: 25px;
            font-weight: 800;
            color: #2563eb;
        }

        .unit-photo {
            width: 100%;
            max-height: 220px;
            object-fit: contain;
            border-radius: 10px;
            background: #f8fafc;
        }

        .photo-placeholder {
            height: 160px;
            border-radius: 10px;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #94a3b8;
            font-size: 45px;
        }

        @media(max-width:768px) {
            .main-content {
                margin-left: 0;
                padding: 18px 14px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<div class="main-content">

    <div class="mb-4">
        <h1 class="page-title">Scan QR Code</h1>
        <div class="page-subtitle">
            Pemindaian identitas unit barang menggunakan scanner USB.
        </div>
    </div>

    <div class="row g-4">

        <div class="col-lg-7">
            <div class="scan-card text-center">

                <div class="scanner-icon">
                    <i class="bi bi-upc-scan"></i>
                </div>

                <h5 class="fw-bold">Pemindaian Kode Aset</h5>

                <p class="text-secondary small mb-4">
                    Hubungkan scanner USB, kemudian arahkan ke QR Code pada label barang.
                </p>

                <?php if ($error): ?>
                    <div class="alert alert-danger text-start">
                        <i class="bi bi-exclamation-circle me-1"></i>
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="formScan">
                    <input
                        type="text"
                        name="kode_aset"
                        id="kodeAset"
                        class="form-control scan-input mb-3"
                        placeholder="Scan kode aset di sini..."
                        autocomplete="off"
                        autofocus
                        required
                    >

                    <button type="submit" class="btn btn-primary w-100 py-2">
                        <i class="bi bi-search me-1"></i>
                        Cari Unit Barang
                    </button>
                </form>

                <div class="small text-secondary mt-3">
                    <i class="bi bi-usb-symbol me-1"></i>
                    Scanner USB siap digunakan.
                </div>

                <button type="button" class="btn btn-sm btn-outline-secondary mt-2"
                        onclick="fokusScan()">
                    <i class="bi bi-crosshair me-1"></i>
                    Fokus Kolom Scan
                </button>

            </div>
        </div>

        <div class="col-lg-5">
            <div class="result-card h-100">

                <h6 class="fw-bold mb-3">
                    <i class="bi bi-box-seam me-2"></i>
                    Hasil Pemindaian
                </h6>

                <?php if ($unit): ?>

                    <div class="mb-3">
                        <?php if ($unit['foto']): ?>
                            <img
                                src="<?= e(BASE_URL . 'uploads/unit_barang/' . $unit['foto']) ?>"
                                class="unit-photo"
                                alt="Foto unit"
                            >
                        <?php else: ?>
                            <div class="photo-placeholder">
                                <i class="bi bi-image"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <div class="result-label">Kode Aset</div>
                        <div class="asset-code">
                            <?= e($unit['kode_aset']) ?>
                        </div>
                    </div>

                    <hr>

                    <div class="row g-3">

                        <div class="col-12">
                            <div class="result-label">Nama Barang</div>
                            <div class="result-value">
                                <?= e($unit['nama_barang']) ?>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="result-label">Kategori</div>
                            <div class="result-value">
                                <?= e($unit['nama_kategori']) ?>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="result-label">Kode Barang</div>
                            <div class="result-value">
                                <?= e($unit['kode_barang']) ?>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="result-label">Nomor Seri</div>
                            <div class="result-value">
                                <?= e($unit['nomor_seri'] ?: '-') ?>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="result-label">Tahun Perolehan</div>
                            <div class="result-value">
                                <?= e($unit['tahun_perolehan'] ?: '-') ?>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="result-label">Lokasi</div>
                            <div class="result-value">
                                <?= e($unit['lokasi'] ?: '-') ?>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="result-label">Kondisi</div>
                            <div class="result-value">
                                <?= e(ucfirst($unit['kondisi'])) ?>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="result-label">Status Unit</div>
                            <span class="badge text-bg-<?= warna_status_unit($unit['status']) ?>">
                                <?= e(ucfirst($unit['status'])) ?>
                            </span>
                        </div>

                        <div class="col-12">
                            <div class="result-label">Keterangan</div>
                            <div class="result-value">
                                <?= e($unit['keterangan'] ?: '-') ?>
                            </div>
                        </div>

                    </div>

                    <hr>

                    <?php if ($unit['status'] === 'tersedia'): ?>
                        <div class="alert alert-success mb-0">
                            <i class="bi bi-check-circle me-1"></i>
                            Unit tersedia dan dapat diproses untuk peminjaman.
                        </div>
                    <?php elseif ($unit['status'] === 'dipinjam'): ?>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Unit sedang dipinjam.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            Unit tidak tersedia untuk peminjaman.
                        </div>
                    <?php endif; ?>

                <?php else: ?>

                    <div class="text-center py-5">
                        <i class="bi bi-qr-code-scan display-3 text-secondary"></i>
                        <p class="text-secondary mt-3 mb-0">
                            Belum ada hasil pemindaian.
                        </p>
                        <small class="text-secondary">
                            Scan QR Code untuk melihat detail unit barang.
                        </small>
                    </div>

                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

<script>
    const inputScan = document.getElementById('kodeAset');

    function fokusScan() {
        inputScan.focus();
    }

    // Setelah halaman dibuka, arahkan fokus ke kolom scanner.
    window.addEventListener('load', function () {
        inputScan.focus();
    });

    // Scanner USB umumnya mengirim tombol Enter setelah membaca kode.
    // Form akan otomatis dikirim oleh browser.
</script>

</body>
</html>
