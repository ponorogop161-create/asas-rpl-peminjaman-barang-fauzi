-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 07 Des 2026 pada 12.52
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_peminjaman_barang`
--

DELIMITER $$
--
-- Prosedur
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ajukan_peminjaman` (IN `p_id_user` INT, IN `p_id_barang` INT, IN `p_jumlah` INT, IN `p_tgl_pinjam` DATE, IN `p_tgl_kembali` DATE)   BEGIN
    IF fn_pinjam_aktif(p_id_user) >= 3 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Maksimal 3 peminjaman aktif';
    ELSE
        INSERT INTO peminjaman (
            id_user,
            id_barang,
            jumlah,
            tgl_pinjam,
            tgl_kembali_rencana,
            status
        )
        VALUES (
            p_id_user,
            p_id_barang,
            p_jumlah,
            p_tgl_pinjam,
            p_tgl_kembali,
            'menunggu'
        );

        SELECT LAST_INSERT_ID() AS id_peminjaman;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_pengembalian` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_tgl_kembali` DATE, IN `p_kondisi` VARCHAR(20))   proc: BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_tgl_rencana DATE;
    DECLARE v_jumlah INT;
    DECLARE v_hari_terlambat INT;
    DECLARE v_denda DECIMAL(10,2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT
        status,
        tgl_kembali_rencana,
        jumlah
    INTO
        v_status,
        v_tgl_rencana,
        v_jumlah
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL THEN
        ROLLBACK;
        SELECT 'GAGAL: Data peminjaman tidak ditemukan' AS pesan;
        LEAVE proc;
    END IF;

    IF v_status <> 'disetujui' THEN
        ROLLBACK;
        SELECT 'GAGAL: Peminjaman belum disetujui' AS pesan;
        LEAVE proc;
    END IF;

    SET v_hari_terlambat =
        GREATEST(DATEDIFF(p_tgl_kembali, v_tgl_rencana), 0);

    SET v_denda = fn_hitung_denda(
        v_tgl_rencana,
        p_tgl_kembali,
        v_jumlah
    );

    INSERT INTO pengembalian (
        id_peminjaman,
        id_petugas,
        tgl_kembali,
        kondisi_kembali,
        hari_terlambat,
        denda
    )
    VALUES (
        p_id_peminjaman,
        p_id_petugas,
        p_tgl_kembali,
        p_kondisi,
        v_hari_terlambat,
        v_denda
    );

    COMMIT;

    SELECT
        v_hari_terlambat AS hari_terlambat,
        v_denda AS denda;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_setujui_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   proc: BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_id_barang INT;
    DECLARE v_jumlah INT;
    DECLARE v_stok INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT
        p.status,
        p.id_barang,
        p.jumlah,
        b.stok
    INTO
        v_status,
        v_id_barang,
        v_jumlah,
        v_stok
    FROM peminjaman p
    JOIN barang b ON p.id_barang = b.id_barang
    WHERE p.id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL THEN
        ROLLBACK;
        SELECT 'GAGAL: Data peminjaman tidak ditemukan' AS pesan;
        LEAVE proc;
    END IF;

    IF v_status <> 'menunggu' THEN
        ROLLBACK;
        SELECT 'GAGAL: Status bukan menunggu' AS pesan;
        LEAVE proc;
    END IF;

    IF v_stok < v_jumlah THEN
        ROLLBACK;
        SELECT 'GAGAL: Stok barang tidak mencukupi' AS pesan;
        LEAVE proc;
    END IF;

    UPDATE barang
    SET stok = stok - v_jumlah
    WHERE id_barang = v_id_barang;

    UPDATE peminjaman
    SET
        status = 'disetujui',
        id_petugas = p_id_petugas
    WHERE id_peminjaman = p_id_peminjaman;

    COMMIT;

    SELECT 'BERHASIL: Peminjaman disetujui' AS pesan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tolak_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_catatan` VARCHAR(255))   BEGIN
    UPDATE peminjaman
    SET
        status = 'ditolak',
        id_petugas = p_id_petugas,
        catatan = p_catatan
    WHERE
        id_peminjaman = p_id_peminjaman
        AND status = 'menunggu';

    IF ROW_COUNT() > 0 THEN
        SELECT 'BERHASIL: Peminjaman ditolak' AS pesan;
    ELSE
        SELECT 'GAGAL: Peminjaman tidak ditemukan atau bukan menunggu' AS pesan;
    END IF;
END$$

--
-- Fungsi
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_denda` (`p_rencana` DATE, `p_kembali` DATE, `p_jumlah` INT) RETURNS DECIMAL(10,2) DETERMINISTIC BEGIN
    DECLARE v_hari INT;

    SET v_hari = DATEDIFF(p_kembali, p_rencana);

    IF v_hari > 0 THEN
        RETURN v_hari * p_jumlah * 2000;
    END IF;

    RETURN 0;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_pinjam_aktif` (`p_id_user` INT) RETURNS INT(11) READS SQL DATA BEGIN
    DECLARE v_total INT;

    SELECT COUNT(*)
    INTO v_total
    FROM peminjaman
    WHERE id_user = p_id_user
    AND status IN ('menunggu','disetujui');

    RETURN v_total;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `barcode_pabrik` varchar(40) DEFAULT NULL,
  `barcode` varchar(30) DEFAULT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori`, `kode_barang`, `barcode_pabrik`, `barcode`, `nama_barang`, `gambar`, `stok`, `kondisi`, `keterangan`) VALUES
(1, 1, 'BRG-001', 'BRG-001', 'BRG-001', 'Laptop Praktik', 'e243926c2d2d8cf075bdecaaf2efcaf4.jpg', 10, 'baik', ''),
(2, 1, 'BRG-002', 'BRG-002', 'BRG-002', 'Mouse USB', NULL, 15, 'baik', NULL),
(3, 2, 'BRG-003', 'BRG-003', 'BRG-003', 'Router MikroTik', NULL, 5, 'baik', NULL),
(4, 2, 'BRG-004', 'BRG-004', 'BRG-004', 'Switch 8 Port', NULL, 6, 'baik', NULL),
(5, 2, 'BRG-005', 'BRG-005', 'BRG-005', 'Crimping Tool', NULL, 4, 'baik', NULL),
(6, 3, 'BRG-006', '8798788', '8798788', 'Multimeter Digital', '014be7f8ce7317ded255a5fc2ba940e9.jpg', 6, 'baik', ''),
(7, 3, 'BRG-007', '412030089571', '412030089571', 'Solder Set', '15421033f190cd15a501e944ec1a7b77.webp', 5, 'rusak ringan', ''),
(8, 4, 'BRG-008', 'BRG-008', 'BRG-008', 'Proyektor', '57dcb2dac9294ec1de850567b2dc026a.jpg', 3, 'baik', ''),
(9, 1, 'BRG-009', 'BRG-009', '(90)MD123782000200043', 'Keyboard USB', 'eb4a80817a1d9c036023e0b8d97ac21e.jpg', 12, 'rusak ringan', ''),
(10, 3, 'BRG-010', 'BRG-010', 'BRG-010', 'Kulkas', NULL, 112, 'baik', '');

--
-- Trigger `barang`
--
DELIMITER $$
CREATE TRIGGER `trg_alat_bu_cek_stok` BEFORE UPDATE ON `barang` FOR EACH ROW BEGIN
    IF NEW.stok < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stok alat tidak boleh negatif';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_barang_bi_barcode` BEFORE INSERT ON `barang` FOR EACH ROW BEGIN
    IF NEW.barcode IS NULL
       OR NEW.barcode = '' THEN
        SET NEW.barcode = NEW.kode_barang;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Komputer', 'Peralatan komputer'),
(2, 'Jaringan', 'Peralatan jaringan'),
(3, 'Elektronika', 'Peralatan elektronika'),
(4, 'Presentasi', 'Peralatan presentasi'),
(5, 'Senjata Api', '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES
(1, 4, 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 1, jumlah 2', '2026-12-07 03:03:17'),
(2, 2, 'STATUS DISETUJUI', 'Status peminjaman ID 1 berubah dari menunggu menjadi disetujui', '2026-12-07 03:03:18'),
(3, 2, 'STATUS DIKEMBALIKAN', 'Status peminjaman ID 1 berubah dari disetujui menjadi dikembalikan', '2026-12-07 03:03:44'),
(4, 3, 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 2, jumlah 5', '2026-12-07 03:04:17'),
(5, 2, 'STATUS DITOLAK', 'Status peminjaman ID 2 berubah dari menunggu menjadi ditolak', '2026-12-07 03:04:30');

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `id_unit` int(11) DEFAULT NULL,
  `id_petugas` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `tgl_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali_rencana` date NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `catatan` varchar(255) DEFAULT NULL
) ;

--
-- Dumping data untuk tabel `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_barang`, `id_unit`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES
(1, 4, 3, NULL, 2, 2, '2026-12-07 10:03:17', '2026-12-07', '2026-12-09', 'dikembalikan', NULL),
(2, 3, 8, NULL, 2, 5, '2026-12-07 10:04:17', '2026-12-07', '2026-12-09', 'ditolak', 'Stok tidak mencukupi');

--
-- Trigger `peminjaman`
--
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_ai_log` AFTER INSERT ON `peminjaman` FOR EACH ROW BEGIN
    INSERT INTO log_aktivitas (
        id_user,
        aktivitas,
        keterangan,
        waktu
    )
    VALUES (
        NEW.id_user,
        'PENGAJUAN PEMINJAMAN',
        CONCAT(
            'Pengajuan peminjaman ID ',
            NEW.id_peminjaman,
            ', jumlah ',
            NEW.jumlah
        ),
        NOW()
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_au_log` AFTER UPDATE ON `peminjaman` FOR EACH ROW BEGIN
    IF OLD.status <> NEW.status THEN
        INSERT INTO log_aktivitas (
            id_user,
            aktivitas,
            keterangan,
            waktu
        )
        VALUES (
            COALESCE(NEW.id_petugas, NEW.id_user),
            CONCAT('STATUS ', UPPER(NEW.status)),
            CONCAT(
                'Status peminjaman ID ',
                NEW.id_peminjaman,
                ' berubah dari ',
                OLD.status,
                ' menjadi ',
                NEW.status
            ),
            NOW()
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `id_petugas` int(11) NOT NULL,
  `tgl_kembali` date NOT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `hari_terlambat` int(11) NOT NULL DEFAULT 0,
  `denda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengembalian`
--

INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_petugas`, `tgl_kembali`, `kondisi_kembali`, `hari_terlambat`, `denda`, `catatan`) VALUES
(1, 1, 2, '2026-12-13', 'baik', 4, 16000.00, NULL);

--
-- Trigger `pengembalian`
--
DELIMITER $$
CREATE TRIGGER `trg_pengembalian_ai` AFTER INSERT ON `pengembalian` FOR EACH ROW BEGIN
    DECLARE v_id_barang INT;
    DECLARE v_jumlah INT;

    SELECT id_barang, jumlah
    INTO v_id_barang, v_jumlah
    FROM peminjaman
    WHERE id_peminjaman = NEW.id_peminjaman;

    -- Mengembalikan stok barang
    UPDATE barang
    SET stok = stok + v_jumlah
    WHERE id_barang = v_id_barang;

    -- Mengubah status peminjaman
    UPDATE peminjaman
    SET status = 'dikembalikan'
    WHERE id_peminjaman = NEW.id_peminjaman;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `unit_barang`
--

CREATE TABLE `unit_barang` (
  `id_unit` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `kode_aset` varchar(30) NOT NULL,
  `barcode` varchar(40) DEFAULT NULL,
  `nomor_seri` varchar(100) DEFAULT NULL,
  `lokasi` varchar(150) DEFAULT NULL,
  `tahun_perolehan` year(4) DEFAULT NULL,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `status` enum('tersedia','dipinjam','rusak','hilang','dihapus') NOT NULL DEFAULT 'tersedia',
  `foto` varchar(255) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `unit_barang`
--

INSERT INTO `unit_barang` (`id_unit`, `id_barang`, `kode_aset`, `barcode`, `nomor_seri`, `lokasi`, `tahun_perolehan`, `kondisi`, `status`, `foto`, `keterangan`, `created_at`, `updated_at`) VALUES
(1, 1, 'PC-0001', 'PC0001', 'SN-PC001', 'Lab RPL 1', '2025', 'baik', 'tersedia', NULL, NULL, '2026-12-07 04:42:44', '2026-12-07 06:16:33'),
(2, 1, 'PC-0002', 'PC0002', 'SN-PC002', 'Lab RPL 1', '2025', 'baik', 'tersedia', NULL, NULL, '2026-12-07 04:42:44', '2026-12-07 06:16:33');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','peminjam') NOT NULL DEFAULT 'peminjam',
  `no_telp` varchar(15) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `no_telp`, `status`, `created_at`) VALUES
(1, 'Administrator', 'admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'admin', '081200000001', 'aktif', '2026-12-07 02:52:37'),
(2, 'Budi Petugas', 'petugas1', '2dad904f71aa0dcf6ea1addaa084a5865ffe448e4d3f900668e1cc7e7b6153d7', 'petugas', '081200000002', 'aktif', '2026-12-07 02:52:37'),
(3, 'Siti Aminah', 'siswa1', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000003', 'aktif', '2026-12-07 02:52:37'),
(4, 'Andi Pratama', 'siswa2', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000004', 'aktif', '2026-12-07 02:52:37'),
(5, 'Sugiri Sancoko', 'giri', '$2y$10$xC5WYicEvD4mxxjn69DU3.TaABVDiPDXfPtIHAphpCnIgERlSSi8O', 'peminjam', '089987898765', 'aktif', '2026-12-07 04:04:17');

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `v_inventaris_barang`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `v_inventaris_barang` (
`id_barang` int(11)
,`kode_barang` varchar(20)
,`barcode` varchar(30)
,`nama_barang` varchar(100)
,`nama_kategori` varchar(50)
,`kondisi` enum('baik','rusak ringan','rusak berat')
,`stok_tersedia` int(11)
,`sedang_dipinjam` decimal(32,0)
,`total_aset` decimal(33,0)
);

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `v_laporan_peminjaman`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `v_laporan_peminjaman` (
`id_peminjaman` int(11)
,`peminjam` varchar(100)
,`nama_barang` varchar(100)
,`nama_kategori` varchar(50)
,`jumlah` int(11)
,`tgl_pinjam` date
,`tgl_kembali_rencana` date
,`tgl_kembali` date
,`denda` decimal(10,2)
,`status` enum('menunggu','disetujui','ditolak','dikembalikan')
);

-- --------------------------------------------------------

--
-- Struktur untuk view `v_inventaris_barang`
--
DROP TABLE IF EXISTS `v_inventaris_barang`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inventaris_barang`  AS SELECT `b`.`id_barang` AS `id_barang`, `b`.`kode_barang` AS `kode_barang`, `b`.`barcode` AS `barcode`, `b`.`nama_barang` AS `nama_barang`, `k`.`nama_kategori` AS `nama_kategori`, `b`.`kondisi` AS `kondisi`, `b`.`stok` AS `stok_tersedia`, coalesce(sum(case when `p`.`status` = 'disetujui' then `p`.`jumlah` else 0 end),0) AS `sedang_dipinjam`, `b`.`stok`+ coalesce(sum(case when `p`.`status` = 'disetujui' then `p`.`jumlah` else 0 end),0) AS `total_aset` FROM ((`barang` `b` join `kategori` `k` on(`b`.`id_kategori` = `k`.`id_kategori`)) left join `peminjaman` `p` on(`p`.`id_barang` = `b`.`id_barang`)) GROUP BY `b`.`id_barang`, `b`.`kode_barang`, `b`.`barcode`, `b`.`nama_barang`, `k`.`nama_kategori`, `b`.`kondisi`, `b`.`stok` ;

-- --------------------------------------------------------

--
-- Struktur untuk view `v_laporan_peminjaman`
--
DROP TABLE IF EXISTS `v_laporan_peminjaman`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_peminjaman`  AS SELECT `p`.`id_peminjaman` AS `id_peminjaman`, `u`.`nama_lengkap` AS `peminjam`, `b`.`nama_barang` AS `nama_barang`, `k`.`nama_kategori` AS `nama_kategori`, `p`.`jumlah` AS `jumlah`, `p`.`tgl_pinjam` AS `tgl_pinjam`, `p`.`tgl_kembali_rencana` AS `tgl_kembali_rencana`, `pg`.`tgl_kembali` AS `tgl_kembali`, coalesce(`pg`.`denda`,0) AS `denda`, `p`.`status` AS `status` FROM ((((`peminjaman` `p` join `users` `u` on(`p`.`id_user` = `u`.`id_user`)) join `barang` `b` on(`p`.`id_barang` = `b`.`id_barang`)) join `kategori` `k` on(`b`.`id_kategori` = `k`.`id_kategori`)) left join `pengembalian` `pg` on(`p`.`id_peminjaman` = `pg`.`id_peminjaman`)) ;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`),
  ADD UNIQUE KEY `uq_barang_barcode` (`barcode`),
  ADD KEY `fk_barang_kategori` (`id_kategori`),
  ADD KEY `idx_barang_nama` (`nama_barang`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indeks untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_user` (`id_user`),
  ADD KEY `idx_log_waktu` (`waktu`);

--
-- Indeks untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `fk_pinjam_user` (`id_user`),
  ADD KEY `fk_pinjam_barang` (`id_barang`),
  ADD KEY `fk_pinjam_petugas` (`id_petugas`),
  ADD KEY `idx_peminjaman_status` (`status`),
  ADD KEY `idx_peminjaman_unit` (`id_unit`);

--
-- Indeks untuk tabel `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD UNIQUE KEY `id_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_kembali_petugas` (`id_petugas`);

--
-- Indeks untuk tabel `unit_barang`
--
ALTER TABLE `unit_barang`
  ADD PRIMARY KEY (`id_unit`),
  ADD UNIQUE KEY `kode_aset` (`kode_aset`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `idx_unit_barang` (`id_barang`),
  ADD KEY `idx_unit_status` (`status`),
  ADD KEY `idx_unit_lokasi` (`lokasi`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id_pengembalian` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `unit_barang`
--
ALTER TABLE `unit_barang`
  MODIFY `id_unit` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_unit` FOREIGN KEY (`id_unit`) REFERENCES `unit_barang` (`id_unit`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pinjam_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pinjam_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pinjam_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `fk_kembali_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kembali_pinjam` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `unit_barang`
--
ALTER TABLE `unit_barang`
  ADD CONSTRAINT `fk_unit_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
