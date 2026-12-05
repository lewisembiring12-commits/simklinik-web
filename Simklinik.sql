DROP DATABASE IF EXISTS db_klinik;
CREATE DATABASE db_klinik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_klinik;

-- ---------------------------------------------------------------------
-- 1. TABEL PASIEN
-- ---------------------------------------------------------------------
CREATE TABLE pasien (
    id_pasien       INT AUTO_INCREMENT PRIMARY KEY,
    no_rekam_medis  VARCHAR(15)  NOT NULL UNIQUE,
    nik             CHAR(16)     UNIQUE,
    nama_pasien     VARCHAR(100) NOT NULL,
    tanggal_lahir   DATE         NOT NULL,
    jenis_kelamin   ENUM('L','P') NOT NULL,
    golongan_darah  ENUM('A','B','AB','O','Tidak Tahu') NOT NULL DEFAULT 'Tidak Tahu',
    alamat          TEXT,
    no_telp         VARCHAR(15),
    alergi          TEXT,
    tanggal_daftar  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nama_pasien (nama_pasien)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. TABEL DOKTER (Gabungan Dokter & Spesialisasi)
-- ---------------------------------------------------------------------
CREATE TABLE dokter (
    id_dokter        INT AUTO_INCREMENT PRIMARY KEY,
    nama_dokter      VARCHAR(100) NOT NULL,
    spesialisasi     VARCHAR(60)  NOT NULL,
    no_sip           VARCHAR(30)  NOT NULL UNIQUE,
    no_telp          VARCHAR(15),
    email            VARCHAR(100),
    tarif_konsultasi DECIMAL(12,2) NOT NULL DEFAULT 0,
    status_aktif     TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT chk_tarif_konsultasi CHECK (tarif_konsultasi >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. TABEL JADWAL DOKTER
-- ---------------------------------------------------------------------
CREATE TABLE jadwal_dokter (
    id_jadwal   INT AUTO_INCREMENT PRIMARY KEY,
    id_dokter   INT NOT NULL,
    hari        ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
    jam_mulai   TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    CONSTRAINT fk_jadwal_dokter FOREIGN KEY (id_dokter)
        REFERENCES dokter(id_dokter) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_jam CHECK (jam_selesai > jam_mulai)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. TABEL KUNJUNGAN
-- ---------------------------------------------------------------------
CREATE TABLE kunjungan (
    id_kunjungan      INT AUTO_INCREMENT PRIMARY KEY,
    id_pasien         INT      NOT NULL,
    id_dokter         INT      NOT NULL,
    no_antrian        SMALLINT UNSIGNED NULL,
    tanggal_kunjungan DATETIME NOT NULL,
    keluhan           TEXT,
    status            ENUM('Menunggu','Diperiksa','Selesai','Batal') NOT NULL DEFAULT 'Menunggu',
    CONSTRAINT fk_kunjungan_pasien FOREIGN KEY (id_pasien)
        REFERENCES pasien(id_pasien) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_kunjungan_dokter FOREIGN KEY (id_dokter)
        REFERENCES dokter(id_dokter) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_tanggal (tanggal_kunjungan)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. TABEL PEMERIKSAAN
-- ---------------------------------------------------------------------
CREATE TABLE pemeriksaan (
    id_pemeriksaan   INT AUTO_INCREMENT PRIMARY KEY,
    id_kunjungan     INT NOT NULL UNIQUE,
    waktu_periksa    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    riwayat_sekarang TEXT,
    riwayat_dahulu   TEXT,
    riwayat_keluarga TEXT,
    td_sistol        SMALLINT UNSIGNED,
    td_diastol       SMALLINT UNSIGNED,
    nadi             SMALLINT UNSIGNED,
    laju_napas       SMALLINT UNSIGNED,
    suhu             DECIMAL(4,1),
    spo2             TINYINT UNSIGNED,
    berat_badan      DECIMAL(5,2),
    tinggi_badan     DECIMAL(5,2),
    bmi              DECIMAL(5,1) GENERATED ALWAYS AS
                     (ROUND(berat_badan / POW(NULLIF(tinggi_badan, 0) / 100, 2), 1)) STORED,
    kesadaran        ENUM('Compos Mentis','Apatis','Somnolen','Sopor','Koma') NOT NULL DEFAULT 'Compos Mentis',
    keadaan_umum     ENUM('Baik','Sedang','Buruk') NOT NULL DEFAULT 'Baik',
    pf_kepala_leher  TEXT,
    pf_thorax_paru   TEXT,
    pf_jantung       TEXT,
    pf_abdomen       TEXT,
    pf_ekstremitas   TEXT,
    pf_kulit         TEXT,
    status_lokalis   TEXT,
    diagnosa_kerja   TEXT,
    rencana_terapi   TEXT,
    edukasi          TEXT,
    vonis            ENUM('Sembuh','Rawat Jalan','Kontrol Ulang','Rujuk','Rawat Inap') NULL DEFAULT NULL,
    prognosis        ENUM('Baik','Dubia','Buruk') NULL DEFAULT NULL,
    istirahat_hari   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    tanggal_kontrol  DATE,
    rujuk_ke         VARCHAR(150),
    CONSTRAINT fk_pemeriksaan_kunjungan FOREIGN KEY (id_kunjungan)
        REFERENCES kunjungan(id_kunjungan) ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_waktu_periksa (waktu_periksa),
    INDEX idx_tanggal_kontrol (tanggal_kontrol)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. TABEL TINDAKAN (Gabungan Master Tindakan & Pemeriksaan Tindakan)
-- ---------------------------------------------------------------------
CREATE TABLE tindakan (
    id_tindakan    INT AUTO_INCREMENT PRIMARY KEY,
    id_pemeriksaan INT NULL, -- NULL jika hanya katalog master, terisi jika dilakukan saat pemeriksaan
    kode_tindakan  VARCHAR(15)  NOT NULL,
    nama_tindakan  VARCHAR(120) NOT NULL,
    kategori       ENUM('Tindakan Medis','Laboratorium','Radiologi','Penunjang Lain') NOT NULL,
    tarif          DECIMAL(12,2) NOT NULL DEFAULT 0,
    jumlah         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    hasil          TEXT,
    status_aktif   TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT fk_tindakan_pemeriksaan FOREIGN KEY (id_pemeriksaan)
        REFERENCES pemeriksaan(id_pemeriksaan) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_tarif CHECK (tarif >= 0),
    CONSTRAINT chk_tindakan_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. TABEL DIAGNOSA (Gabungan Diagnosa & Master Penyakit ICD-10)
-- ---------------------------------------------------------------------
CREATE TABLE diagnosa (
    id_diagnosa    INT AUTO_INCREMENT PRIMARY KEY,
    id_kunjungan   INT NOT NULL,
    kode_icd10     VARCHAR(10)  NOT NULL,
    nama_penyakit  VARCHAR(150) NOT NULL,
    kategori       VARCHAR(60),
    jenis_diagnosa ENUM('Primer','Sekunder') NOT NULL DEFAULT 'Primer',
    catatan        TEXT,
    CONSTRAINT fk_diagnosa_kunjungan FOREIGN KEY (id_kunjungan)
        REFERENCES kunjungan(id_kunjungan) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. TABEL OBAT
-- ---------------------------------------------------------------------
CREATE TABLE obat (
    id_obat             INT AUTO_INCREMENT PRIMARY KEY,
    kode_obat           VARCHAR(15)  NOT NULL UNIQUE,
    nama_obat           VARCHAR(100) NOT NULL,
    golongan            ENUM('Bebas','Bebas Terbatas','Keras','Narkotika','Psikotropika') NOT NULL,
    bentuk_sediaan      ENUM('Tablet','Kapsul','Sirup','Salep','Injeksi','Tetes','Serbuk') NOT NULL,
    satuan              VARCHAR(20)  NOT NULL,
    stok                INT          NOT NULL DEFAULT 0,
    harga_satuan        DECIMAL(12,2) NOT NULL,
    tanggal_kadaluarsa  DATE,
    CONSTRAINT chk_stok  CHECK (stok >= 0),
    CONSTRAINT chk_harga CHECK (harga_satuan >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. TABEL RESEP (Gabungan Resep & Detail Resep)
-- ---------------------------------------------------------------------
CREATE TABLE resep (
    id_resep      INT AUTO_INCREMENT PRIMARY KEY,
    id_kunjungan  INT NOT NULL,
    id_obat       INT NOT NULL,
    tanggal_resep DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    jumlah        INT NOT NULL,
    dosis         VARCHAR(50),
    aturan_pakai  VARCHAR(100),
    lama_hari     INT,
    catatan       TEXT,
    CONSTRAINT fk_resep_kunjungan FOREIGN KEY (id_kunjungan)
        REFERENCES kunjungan(id_kunjungan) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_resep_obat FOREIGN KEY (id_obat)
        REFERENCES obat(id_obat) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. TABEL TRANSAKSI (Gabungan Transaksi, Detail, & Pembayaran)
-- ---------------------------------------------------------------------
CREATE TABLE transaksi (
    id_transaksi      INT AUTO_INCREMENT PRIMARY KEY,
    no_invoice        VARCHAR(20) NOT NULL,
    id_kunjungan      INT NOT NULL,
    tanggal_transaksi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    -- Detail Item Tagihan
    jenis_item        ENUM('Konsultasi','Tindakan','Obat','Lainnya') NOT NULL,
    id_ref            INT NULL,
    deskripsi_item    VARCHAR(200) NOT NULL,
    qty               INT NOT NULL DEFAULT 1,
    harga_satuan      DECIMAL(12,2) NOT NULL,
    subtotal_item     DECIMAL(14,2) GENERATED ALWAYS AS (qty * harga_satuan) STORED,
    
    -- Ringkasan & Pembayaran
    diskon            DECIMAL(12,2) NOT NULL DEFAULT 0,
    tanggal_bayar     DATETIME NULL,
    metode_bayar      ENUM('Tunai','Debit','QRIS','BPJS','Asuransi') NULL,
    jumlah_bayar      DECIMAL(12,2) NOT NULL DEFAULT 0,
    uang_diterima     DECIMAL(12,2) NULL,
    no_referensi      VARCHAR(50),
    kasir             VARCHAR(60),
    status_bayar      ENUM('Belum Bayar','Sebagian','Lunas','Batal') NOT NULL DEFAULT 'Belum Bayar',
    catatan           TEXT,
    
    CONSTRAINT fk_transaksi_kunjungan FOREIGN KEY (id_kunjungan)
        REFERENCES kunjungan(id_kunjungan) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_td_qty CHECK (qty > 0),
    CONSTRAINT chk_td_harga CHECK (harga_satuan >= 0),
    CONSTRAINT chk_diskon CHECK (diskon >= 0),
    CONSTRAINT chk_dibayar CHECK (jumlah_bayar >= 0),
    INDEX idx_no_invoice (no_invoice),
    INDEX idx_tanggal_transaksi (tanggal_transaksi),
    INDEX idx_status_bayar (status_bayar)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- TRIGGER: Otomatis kurangi stok obat saat diresepkan
-- ---------------------------------------------------------------------
DELIMITER $$
CREATE TRIGGER trg_kurangi_stok_obat
AFTER INSERT ON resep
FOR EACH ROW
BEGIN
    UPDATE obat SET stok = stok - NEW.jumlah WHERE id_obat = NEW.id_obat;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- VIEW: Ringkasan Riwayat & Ringkasan Invoice
-- ---------------------------------------------------------------------
CREATE VIEW v_riwayat_pasien AS
SELECT  p.id_pasien,
        p.nama_pasien,
        k.id_kunjungan,
        k.tanggal_kunjungan,
        d.nama_dokter,
        d.spesialisasi,
        k.keluhan,
        GROUP_CONCAT(DISTINCT dg.nama_penyakit SEPARATOR ', ') AS diagnosa
FROM pasien p
JOIN kunjungan k      ON k.id_pasien = p.id_pasien
JOIN dokter d         ON d.id_dokter = k.id_dokter
LEFT JOIN diagnosa dg ON dg.id_kunjungan = k.id_kunjungan
GROUP BY p.id_pasien, p.nama_pasien, k.id_kunjungan, k.tanggal_kunjungan,
         d.nama_dokter, d.spesialisasi, k.keluhan;

CREATE VIEW v_transaksi AS
SELECT  t.no_invoice,
        MIN(t.tanggal_transaksi) AS tanggal_transaksi,
        SUM(t.subtotal_item) AS subtotal,
        MAX(t.diskon) AS diskon,
        (SUM(t.subtotal_item) - MAX(t.diskon)) AS total_tagihan,
        MAX(t.jumlah_bayar) AS total_dibayar,
        ((SUM(t.subtotal_item) - MAX(t.diskon)) - MAX(t.jumlah_bayar)) AS sisa_tagihan,
        MAX(t.status_bayar) AS status_bayar,
        k.id_kunjungan,
        p.id_pasien,
        p.no_rekam_medis,
        p.nama_pasien,
        d.nama_dokter
FROM transaksi t
JOIN kunjungan k ON k.id_kunjungan = t.id_kunjungan
JOIN pasien p    ON p.id_pasien = k.id_pasien
JOIN dokter d    ON d.id_dokter = k.id_dokter
GROUP BY t.no_invoice, k.id_kunjungan, p.id_pasien, p.no_rekam_medis, p.nama_pasien, d.nama_dokter;

-- ---------------------------------------------------------------------
-- DATA CONTOH
-- ---------------------------------------------------------------------
INSERT INTO dokter (nama_dokter, spesialisasi, no_sip, no_telp, email, tarif_konsultasi) VALUES
('dr. Rina Wijaya',           'Dokter Umum',    'SIP-2020-001', '081111111111', 'rina@klinik.id',   100000),
('dr. Hendra Kusuma, Sp.PD',  'Penyakit Dalam', 'SIP-2018-014', '082222222222', 'hendra@klinik.id', 250000),
('dr. Maya Sari, Sp.A',       'Anak',           'SIP-2019-027', '083333333333', 'maya@klinik.id',   200000),
('dr. Andi Prasetyo, Sp.THT', 'THT',            'SIP-2021-033', '084444444444', 'andi@klinik.id',   225000);

INSERT INTO jadwal_dokter (id_dokter, hari, jam_mulai, jam_selesai) VALUES
(1, 'Senin',  '08:00', '14:00'),
(1, 'Rabu',   '08:00', '14:00'),
(2, 'Selasa', '08:00', '12:00'),
(2, 'Kamis',  '13:00', '17:00'),
(3, 'Senin',  '13:00', '17:00'),
(4, 'Jumat',  '09:00', '13:00');

INSERT INTO pasien (no_rekam_medis, nik, nama_pasien, tanggal_lahir, jenis_kelamin, golongan_darah, alamat, no_telp, alergi) VALUES
('RM-0001', '3571012345670001', 'Budi Santoso', '1985-03-12', 'L', 'O',  'Jl. Merdeka No. 10, Ubud',    '081234567890', 'Penisilin'),
('RM-0002', '3573026789120002', 'Siti Aminah',  '1992-07-25', 'P', 'A',  'Jl. Raya Mas No. 5, Ubud',    '081298765432', NULL),
('RM-0003', '3578019001010003', 'Agus Pratama', '1970-11-02', 'L', 'B',  'Jl. Monkey Forest No. 21',    '085711223344', NULL),
('RM-0004', '3374055501150004', 'Dewi Lestari', '2015-01-18', 'P', 'AB', 'Jl. Hanoman No. 8, Padang Tegal', '087788990011', 'Udang');

INSERT INTO obat (kode_obat, nama_obat, golongan, bentuk_sediaan, satuan, stok, harga_satuan, tanggal_kadaluarsa) VALUES
('OB-001', 'Paracetamol 500 mg', 'Bebas', 'Tablet', 'tablet', 500, 1000,  '2028-05-01'),
('OB-002', 'Omeprazole 20 mg',   'Keras', 'Kapsul', 'kapsul', 300, 3500,  '2028-01-15'),
('OB-003', 'Amlodipine 5 mg',    'Keras', 'Tablet', 'tablet', 400, 2000,  '2028-03-20'),
('OB-004', 'Metformin 500 mg',   'Keras', 'Tablet', 'tablet', 400, 1500,  '2028-02-10'),
('OB-005', 'Oralit',             'Bebas', 'Serbuk', 'sachet', 150, 2500,  '2027-12-31'),
('OB-006', 'Zinc 20 mg',         'Bebas Terbatas', 'Tablet', 'tablet', 200, 3000, '2028-04-30');

-- Master Tindakan (id_pemeriksaan = NULL)
INSERT INTO tindakan (id_pemeriksaan, kode_tindakan, nama_tindakan, kategori, tarif) VALUES
(NULL, 'TDK-001', 'Nebulisasi',                  'Tindakan Medis', 75000),
(NULL, 'TDK-002', 'Injeksi (IM/IV)',             'Tindakan Medis', 35000),
(NULL, 'TDK-003', 'Jahit luka (per 5 jahitan)',  'Tindakan Medis', 150000),
(NULL, 'LAB-001', 'Gula darah sewaktu',          'Laboratorium',   25000),
(NULL, 'LAB-002', 'Darah lengkap',               'Laboratorium',   85000),
(NULL, 'RAD-001', 'Rontgen thorax',              'Radiologi',      180000);

INSERT INTO kunjungan (id_pasien, id_dokter, no_antrian, tanggal_kunjungan, keluhan, status) VALUES
(1, 1, 1, '2026-10-20 09:00:00', 'Demam dan batuk 3 hari',                'Selesai'),
(2, 1, 1, '2026-10-21 10:30:00', 'Mual dan nyeri ulu hati',               'Selesai'),
(3, 2, 1, '2026-10-22 08:15:00', 'Pusing dan tengkuk terasa kaku',        'Selesai'),
(3, 2, 1, '2026-10-26 08:30:00', 'Kontrol tekanan darah dan gula darah',  'Selesai'),
(4, 3, 1, '2026-10-26 13:00:00', 'Diare sejak kemarin, 5 kali sehari',    'Selesai');

INSERT INTO pemeriksaan
    (id_kunjungan, waktu_periksa, riwayat_sekarang, td_sistol, td_diastol, nadi, suhu, berat_badan, tinggi_badan,
     diagnosa_kerja, rencana_terapi, vonis, prognosis, istirahat_hari, tanggal_kontrol)
VALUES
(1, '2026-10-20 09:10:00', 'Demam naik turun, batuk berdahak.', 120, 80, 88, 38.2, 70.0, 170.0,
 'ISPA viral.', 'Antipiretik.', 'Rawat Jalan', 'Baik', 2, NULL),
(2, '2026-10-21 10:40:00', 'Nyeri ulu hati 2 hari.', 110, 70, 80, 36.8, 55.0, 160.0,
 'Gastritis akut.', 'Penekan asam lambung.', 'Rawat Jalan', 'Baik', 0, NULL),
(3, '2026-10-22 08:25:00', 'Pusing dan tengkuk kaku.', 160, 100, 84, 36.6, 82.0, 168.0,
 'Hipertensi derajat 2.', 'Antihipertensi.', 'Kontrol Ulang', 'Dubia', 0, '2026-10-29'),
(4, '2026-10-26 08:40:00', 'Sering haus dan BAK malam hari.', 145, 90, 80, 36.5, 81.0, 168.0,
 'Hipertensi & DM Tipe 2.', 'Amlodipine + Metformin.', 'Kontrol Ulang', 'Dubia', 0, '2026-11-25'),
(5, '2026-10-26 13:10:00', 'BAB cair 5 kali.', NULL, NULL, 110, 37.5, 20.0, 115.0,
 'Gastroenteritis akut.', 'Rehidrasi oral dan zinc.', 'Rawat Jalan', 'Baik', 0, NULL);

-- Contoh Tindakan yang dilakukan pada Pemeriksaan ke-4
INSERT INTO tindakan (id_pemeriksaan, kode_tindakan, nama_tindakan, kategori, tarif, jumlah, hasil) VALUES
(4, 'LAB-001', 'Gula darah sewaktu', 'Laboratorium', 25000, 1, 'GDP 150 mg/dL');

INSERT INTO diagnosa (id_kunjungan, kode_icd10, nama_penyakit, kategori, jenis_diagnosa, catatan) VALUES
(1, 'J06.9', 'Infeksi Saluran Pernapasan Akut (ISPA)', 'Pernapasan',     'Primer',   NULL),
(2, 'K29.7', 'Gastritis',                              'Pencernaan',     'Primer',   NULL),
(3, 'I10',   'Hipertensi Esensial',                    'Kardiovaskular', 'Primer',   'Hipertensi derajat 2'),
(4, 'I10',   'Hipertensi Esensial',                    'Kardiovaskular', 'Primer',   NULL),
(4, 'E11',   'Diabetes Melitus Tipe 2',                'Endokrin',       'Sekunder', 'Terdiagnosis baru'),
(5, 'A09',   'Diare dan Gastroenteritis',              'Infeksi',        'Primer',   'Dehidrasi ringan');

INSERT INTO resep (id_kunjungan, id_obat, jumlah, dosis, aturan_pakai, lama_hari, catatan) VALUES
(1, 1, 9,  '500 mg',   '3 x 1 tablet sesudah makan', 3, NULL),
(2, 2, 10, '20 mg',    '1 x 1 kapsul sebelum makan pagi', 10, NULL),
(3, 3, 30, '5 mg',     '1 x 1 tablet pagi hari', 30, NULL),
(4, 3, 30, '5 mg',     '1 x 1 tablet pagi hari', 30, 'Obat untuk 30 hari'),x
(4, 4, 60, '500 mg',   '2 x 1 tablet sesudah makan', 30, 'Obat untuk 30 hari'),
(5, 5, 10, '1 sachet', 'Larutkan dalam 200 ml air', 3, NULL),
(5, 6, 10, '20 mg',    '1 x 1 tablet', 10, NULL);

-- Contoh Transaksi (Item Konsultasi & Obat untuk Kunjungan 1)
INSERT INTO transaksi (no_invoice, id_kunjungan, tanggal_transaksi, jenis_item, id_ref, deskripsi_item, qty, harga_satuan, tanggal_bayar, metode_bayar, jumlah_bayar, status_bayar) VALUES
('INV-20261020-0001', 1, '2026-10-20 09:00:00', 'Konsultasi', 1, 'Konsultasi dr. Rina Wijaya', 1, 100000, '2026-10-20 09:30:00', 'Tunai', 109000, 'Lunas'),
('INV-20261020-0001', 1, '2026-10-20 09:00:00', 'Obat',       1, 'Paracetamol 500 mg',         9, 1000,   '2026-10-20 09:30:00', 'Tunai', 109000, 'Lunas');