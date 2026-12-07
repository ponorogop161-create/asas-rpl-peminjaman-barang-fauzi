
<?php
require_once __DIR__ . '/../config/config.php';

wajib_admin();

$idUnit = (int) ($_GET['id'] ?? 0);

if ($idUnit <= 0) {
    die('ID unit tidak valid.');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT u.id_unit, u.kode_aset, u.nomor_seri, u.lokasi,
            u.tahun_perolehan, b.nama_barang, b.kode_barang,
            k.nama_kategori
     FROM unit_barang u
     INNER JOIN barang b ON u.id_barang = b.id_barang
     INNER JOIN kategori k ON b.id_kategori = k.id_kategori
     WHERE u.id_unit = ? AND u.status <> 'dihapus'
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, 'i', $idUnit);
mysqli_stmt_execute($stmt);

$unit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$unit) {
    die('Data unit barang tidak ditemukan.');
}

$kodeAset = $unit['kode_aset'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cetak QR Code - <?= e($kodeAset) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #eef1f5;
            font-family: Arial, sans-serif;
            color: #172033;
        }

        .toolbar {
            max-width: 650px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .toolbar button,
        .toolbar a {
            padding: 10px 18px;
            border: 0;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
        }

        .btn-print {
            background: #2563eb;
            color: white;
        }

        .btn-back {
            background: white;
            color: #334155;
            border: 1px solid #dbe1e9 !important;
        }

        .label {
            width: 50mm;
            height: 30mm;
            padding: 2mm;
            margin: auto;
            background: white;
            border: 1px solid #d7dce5;
            display: flex;
            align-items: center;
            gap: 2mm;
            overflow: hidden;
        }

        .qr-area {
            width: 24mm;
            height: 24mm;
            flex-shrink: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #qrcode {
            width: 23mm;
            height: 23mm;
        }

        #qrcode img,
        #qrcode canvas {
            width: 23mm !important;
            height: 23mm !important;
        }

        .info {
            min-width: 0;
            flex: 1;
        }

        .brand {
            font-size: 7pt;
            font-weight: bold;
            color: #64748b;
            margin-bottom: 1mm;
        }

        .kode {
            font-size: 12pt;
            font-weight: 800;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }

        .nama {
            font-size: 7pt;
            margin-top: 1mm;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }

        .kategori {
            font-size: 6pt;
            color: #64748b;
            margin-top: 1mm;
        }

        .garis {
            height: 1mm;
            background: #2563eb;
            margin-top: 2mm;
            border-radius: 2px;
        }

        .petunjuk {
            max-width: 650px;
            margin: 18px auto;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }

        @media print {
            @page {
                size: 50mm 30mm;
                margin: 0;
            }

            body {
                padding: 0;
                margin: 0;
                background: white;
            }

            .toolbar,
            .petunjuk {
                display: none !important;
            }

            .label {
                margin: 0;
                border: none;
                width: 50mm;
                height: 30mm;
            }
        }
    </style>
</head>

<body>

<div class="toolbar">
    <a href="barang.php" class="btn-back">
        Kembali
    </a>

    <button class="btn-print" onclick="cetakLabel()">
        Cetak Label
    </button>
</div>

<div class="label">
    <div class="qr-area">
        <div id="qrcode"></div>
    </div>

    <div class="info">
        <div class="brand">SIPINJAM - INVENTARIS</div>

        <div class="kode">
            <?= e($kodeAset) ?>
        </div>

        <div class="nama">
            <?= e($unit['nama_barang']) ?>
        </div>

        <div class="kategori">
            <?= e($unit['nama_kategori']) ?>
        </div>

        <div class="garis"></div>
    </div>
</div>

<div class="petunjuk">
    QR Code berisi kode aset unit barang.
    Pindai menggunakan halaman scan SIPINJAM.
</div>

<!-- Library pembuat QR Code -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
    const kodeAset = <?= json_encode($kodeAset) ?>;

    new QRCode(document.getElementById('qrcode'), {
        text: kodeAset,
        width: 180,
        height: 180,
        colorDark: '#000000',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.H
    });

    function cetakLabel() {
        if (!document.querySelector('#qrcode canvas, #qrcode img')) {
            alert('QR Code belum selesai dibuat. Silakan tunggu sebentar.');
            return;
        }

        window.print();
    }
</script>

</body>
</html>
