-- Data Warehouse CFD Surabaya (star schema, MySQL 8 / MariaDB; juga lolos di SQLite untuk test)
-- Penamaan: huruf kecil + snake_case. sk_ = surrogate key, bk_ = business key dari OLTP.
-- Tidak memakai FOREIGN KEY supaya Pentaho (Table Output / Dimension Lookup) bebas urutan load; relasi dijaga lewat index.

DROP TABLE IF EXISTS fakta_pendaftaran_tenant;
DROP TABLE IF EXISTS fakta_kinerja_keuangan;
DROP TABLE IF EXISTS fakta_penjualan;
DROP TABLE IF EXISTS dim_laporan_penjualan;
DROP TABLE IF EXISTS dim_produk;
DROP TABLE IF EXISTS dim_pedagang;
DROP TABLE IF EXISTS dim_event_lapak;
DROP TABLE IF EXISTS dim_waktu;

CREATE TABLE dim_waktu (
    sk_waktu    INT          NOT NULL PRIMARY KEY,   -- format yyyymmdd
    tanggal     DATE         NOT NULL,
    minggu      INT          NOT NULL,               -- minggu ke- dalam tahun (ISO)
    bulan       INT          NOT NULL,
    nama_bulan  VARCHAR(20)  NOT NULL,
    kuartal     INT          NOT NULL,
    semester    INT          NOT NULL,
    tahun       INT          NOT NULL
);

CREATE TABLE dim_event_lapak (                       -- grain: 1 lapak pada 1 event
    sk_event_lapak INT          NOT NULL PRIMARY KEY,
    bk_id_event    INT          NOT NULL,
    nama_event     VARCHAR(150) NOT NULL,
    tanggal_event  DATE         NOT NULL,
    waktu_mulai    VARCHAR(8)   NOT NULL,
    waktu_selesai  VARCHAR(8)   NOT NULL,
    lokasi_event   VARCHAR(150) NOT NULL,
    status_event   VARCHAR(30)  NOT NULL,
    bk_id_lapak    INT          NOT NULL,
    kategori_lapak VARCHAR(50)  NOT NULL,
    nomor_lapak    VARCHAR(10)  NOT NULL,
    lokasi_lapak   VARCHAR(150) NOT NULL
);

CREATE TABLE dim_pedagang (
    sk_pedagang         INT          NOT NULL PRIMARY KEY,
    bk_id_pedagang      INT          NOT NULL,
    nik_pedagang        VARCHAR(16)  NOT NULL,
    nama_pedagang       VARCHAR(100) NOT NULL,       -- (sebelumnya: nama_peadangan)
    nama_usaha          VARCHAR(100) NOT NULL,
    alamat              VARCHAR(255) NOT NULL,
    status_verifikasi   VARCHAR(30)  NOT NULL,
    status_pendaftaran  VARCHAR(30)  NOT NULL        -- Terverifikasi | Ditolak | Menunggu Verifikasi
);

CREATE TABLE dim_produk (
    sk_produk       INT           NOT NULL PRIMARY KEY,
    bk_id_produk    INT           NOT NULL,
    nama_usaha      VARCHAR(100)  NOT NULL,
    nama_produk     VARCHAR(100)  NOT NULL,
    kategori_produk VARCHAR(50)   NOT NULL,
    harga           DECIMAL(15,2) NOT NULL
);

CREATE TABLE dim_laporan_penjualan (
    sk_laporan      INT          NOT NULL PRIMARY KEY,
    bk_id_laporan   INT          NOT NULL,
    catatan_laporan VARCHAR(255)
);

CREATE TABLE fakta_penjualan (
    sk_waktu            INT           NOT NULL,
    sk_event_lapak      INT           NOT NULL,      -- (sebelumnya: sk_event)
    sk_produk           INT           NOT NULL,
    sk_laporan          INT           NOT NULL,
    jumlah_item_terjual INT           NOT NULL,
    harga_satuan        DECIMAL(15,2) NOT NULL,
    subtotal_omzet      DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (sk_waktu, sk_event_lapak, sk_produk, sk_laporan)
);

CREATE TABLE fakta_kinerja_keuangan (
    sk_waktu         INT           NOT NULL,
    sk_event_lapak   INT           NOT NULL,
    sk_pedagang      INT           NOT NULL,
    sk_laporan       INT           NOT NULL,
    total_omzet      DECIMAL(15,2) NOT NULL,         -- penjualan kotor
    total_pendapatan DECIMAL(15,2) NOT NULL,         -- = total_omzet (CFD tidak memungut retribusi)
    total_modal      DECIMAL(15,2) NOT NULL,
    laba             DECIMAL(15,2) NOT NULL,         -- total_pendapatan - total_modal
    jumlah_terjual   INT           NOT NULL,
    PRIMARY KEY (sk_waktu, sk_event_lapak, sk_pedagang, sk_laporan)
);

CREATE TABLE fakta_pendaftaran_tenant (
    sk_waktu               INT NOT NULL,             -- tanggal pendaftaran
    sk_event_lapak         INT NOT NULL,
    sk_pedagang            INT NOT NULL,
    sk_produk              INT NOT NULL,
    id_pendaftaran         INT NOT NULL,             -- degenerate dimension
    jumlah_pendaftaran     INT NOT NULL,
    jumlah_produk_diajukan INT NOT NULL,             -- (sebelumnya: jumlah_produk_diajuakn)
    PRIMARY KEY (sk_waktu, sk_event_lapak, sk_pedagang, sk_produk, id_pendaftaran)
);

CREATE INDEX idx_fp_event   ON fakta_penjualan (sk_event_lapak);
CREATE INDEX idx_fp_produk  ON fakta_penjualan (sk_produk);
CREATE INDEX idx_fk_event   ON fakta_kinerja_keuangan (sk_event_lapak);
CREATE INDEX idx_fk_pedagang ON fakta_kinerja_keuangan (sk_pedagang);
CREATE INDEX idx_fpt_event  ON fakta_pendaftaran_tenant (sk_event_lapak);
CREATE INDEX idx_fpt_pedagang ON fakta_pendaftaran_tenant (sk_pedagang);
CREATE INDEX idx_del_event  ON dim_event_lapak (bk_id_event);
