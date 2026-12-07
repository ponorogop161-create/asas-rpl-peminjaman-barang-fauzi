
<?php
require_once __DIR__ . '/../config/config.php';
wajib_admin();

$idBarang = (int) ($_GET['id'] ?? 0);

if ($idBarang <= 0) {
    die('ID barang tidak valid.');
}

/* Ambil data barang */
$stmt = mysqli_prepare(
    $conn,
    "SELECT b.id_barang, b.kode_barang, b.nama_barang, b.gambar,
            k.nama_kategori
     FROM barang b
     LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
     WHERE b.id_barang = ?"
);

mysqli_stmt_bind_param($stmt, 'i', $idBarang);
mysqli_stmt_execute($stmt);

$barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$barang) {
    die('Barang tidak ditemukan.');
}

/* Ambil semua barcode unit barang */
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_unit, kode_aset, barcode, nomor_seri,
            lokasi, kondisi, status
     FROM unit_barang
     WHERE id_barang = ?
       AND status <> 'dihapus'
     ORDER BY id_unit ASC"
);

mysqli_stmt_bind_param($stmt, 'i', $idBarang);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$unitList = [];

while ($row = mysqli_fetch_assoc($result)) {
    $unitList[] = $row;
}

mysqli_stmt_close($stmt);

$totalUnit = count($unitList);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Barcode Unit - <?= e($barang['nama_barang']) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<style>
body {
    background: #f5f7fb;
    font-family: "Segoe UI", Arial, sans-serif;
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
    gap: 15px;
    margin-bottom: 22px;
}

.page-title {
    font-size: 24px;
    font-weight: 750;
    color: #172b4d;
    margin-bottom: 5px;
}

.page-subtitle {
    color: #64748b;
    font-size: 13px;
    margin: 0;
}

.info-card {
    background: white;
    border: 1px solid #e8edf4;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 22px;
}

.barcode-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.barcode-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px 12px;
    text-align: center;
    break-inside: avoid;
}

.barcode-card h6 {
    font-size: 14px;
    font-weight: 750;
    color: #1e3a5f;
    margin-bottom: 5px;
}

.barcode-card .barcode-value {
    font-family: monospace;
    font-size: 12px;
    color: #475569;
    margin-top: 5px;
}

.barcode-image {
    width: 100%;
    max-width: 260px;
    height: 85px;
}

.unit-info {
    font-size: 11px;
    color: #64748b;
    line-height: 1.7;
    margin-top: 8px;
}

.status {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 700;
    background: #f1f5f9;
    color: #475569;
}

.empty-state {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 50px 20px;
    text-align: center;
    color: #64748b;
}

@media(max-width: 1100px) {
    .barcode-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 768px) {
    .main-content {
        margin-left: 0;
        padding: 20px 15px;
    }

    .barcode-grid {
        grid-template-columns: 1fr;
    }
}

@media print {
    @page {
        size: A4;
        margin: 10mm;
    }

    body {
        background: white;
    }

    .main-content {
        margin: 0;
        padding: 0;
    }

    .no-print {
        display: none !important;
    }

    .info-card {
        border: 0;
        padding: 0 0 12px;
        margin-bottom: 12px;
    }

    .barcode-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .barcode-card {
        border: 1px solid #999;
        border-radius: 5px;
        padding: 12px 8px;
    }

    .barcode-image {
        max-width: 230px;
    }
}
</style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<main class="main-content">

    <div class="page-header no-print">
        <div>
            <h4 class="page-title">
                <i class="bi bi-upc-scan me-2"></i>Kumpulan Barcode Unit
            </h4>
            <p class="page-subtitle">
                Daftar barcode untuk setiap unit inventaris barang.
            </p>
        </div>

        <div class="d-flex gap-2">
            <a href="barang.php" class="btn btn-light border">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>

            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer me-1"></i>Cetak Semua Barcode
            </button>
        </div>
    </div>

    <div class="info-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="text-secondary small">Nama Barang</div>
                <h5 class="fw-bold mb-2">
                    <?= e($barang['nama_barang']) ?>
                </h5>

                <div class="small text-secondary">
                    Kode Barang:
                    <strong><?= e($barang['kode_barang']) ?></strong>
                    &nbsp; | &nbsp;
                    Kategori:
                    <strong><?= e($barang['nama_kategori'] ?? '-') ?></strong>
                </div>
            </div>

            <div class="col-md-4 mt-3 mt-md-0">
                <div class="text-secondary small">Jumlah Unit Aktif</div>
                <div class="fs-3 fw-bold text-primary">
                    <?= number_format($totalUnit) ?> Unit
                </div>
            </div>
        </div>
    </div>

    <?php if ($unitList): ?>

        <div class="barcode-grid">

            <?php foreach ($unitList as $unit): ?>

                <div class="barcode-card">

                    <h6><?= e($barang['nama_barang']) ?></h6>

                    <div class="small text-secondary">
                        <?= e($unit['kode_aset']) ?>
                    </div>

                    <?php if (!empty($unit['barcode'])): ?>

                        <svg
                            class="barcode-image"
                            data-barcode="<?= e($unit['barcode']) ?>">
                        </svg>

                        <div class="barcode-value">
                            <?= e($unit['barcode']) ?>
                        </div>

                    <?php else: ?>

                        <div class="alert alert-warning small mt-3 mb-0">
                            Barcode belum tersedia.
                        </div>

                    <?php endif; ?>

                    <div class="unit-info">
                        Nomor Seri: <?= e($unit['nomor_seri'] ?: '-') ?><br>
                        Lokasi: <?= e($unit['lokasi'] ?: '-') ?><br>
                        Kondisi: <?= e(ucwords($unit['kondisi'])) ?><br>
                        Status: <span class="status"><?= e(ucfirst($unit['status'])) ?></span>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">
            <i class="bi bi-upc display-4"></i>
            <h5 class="mt-3">Belum Ada Barcode Unit</h5>
            <p>Barang ini belum memiliki unit inventaris aktif.</p>

            <a href="barang.php?unit=<?= $idBarang ?>" class="btn btn-primary no-print">
                <i class="bi bi-plus-lg me-1"></i>Tambah Unit
            </a>
        </div>

    <?php endif; ?>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-barcode]').forEach(function (element) {
        const value = element.getAttribute('data-barcode');

        if (!value) return;

        try {
            JsBarcode(element, value, {
                format: 'CODE128',
                width: 2,
                height: 65,
                displayValue: false,
                margin: 5,
                lineColor: '#111111'
            });
        } catch (error) {
            element.outerHTML =
                '<div class="text-danger small">Barcode tidak dapat dibuat.</div>';
        }
    });
});
</script>

</body>
</html>
