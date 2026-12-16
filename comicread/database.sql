-- Comic Read database schema
-- Import file ini melalui phpMyAdmin > Import.
-- Script dapat dijalankan ulang dan mempertahankan data dari skema lama.
-- Email diindeks, tetapi tidak dibuat unik agar satu email boleh punya banyak akun.
-- Pemetaan panduan: genres=genre, collections=koleksi, friends=teman,
-- loans=pinjam_koleksi. user_id ditambahkan agar data tiap akun terpisah.

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS comicread
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE comicread;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_users_email (email)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS genres (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    nama_genre VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_genres_user (user_id),
    UNIQUE KEY uq_genres_user_nama (user_id, nama_genre)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci
  COMMENT = 'Genre (panduan: genre)';

CREATE TABLE IF NOT EXISTS friends (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    nama VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_friends_user (user_id)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci
  COMMENT = 'Teman (panduan: teman)';

CREATE TABLE IF NOT EXISTS collections (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    volume VARCHAR(20) NOT NULL DEFAULT '1',
    tahun YEAR NOT NULL,
    kondisi VARCHAR(30) NOT NULL DEFAULT 'Baik',
    status VARCHAR(20) NOT NULL DEFAULT 'Tersedia',
    genre_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_collections_user (user_id),
    KEY idx_collections_genre (genre_id),
    CONSTRAINT fk_collections_genre
        FOREIGN KEY (genre_id)
        REFERENCES genres (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci
  COMMENT = 'Koleksi (panduan: koleksi)';

CREATE TABLE IF NOT EXISTS loans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    collection_id INT UNSIGNED NOT NULL,
    friend_id INT UNSIGNED NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    tanggal_kembali DATE DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Dipinjam',
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_loans_user (user_id),
    KEY idx_loans_collection (collection_id),
    KEY idx_loans_friend (friend_id),
    KEY idx_loans_status (status),
    KEY idx_loans_tanggal_pinjam (tanggal_pinjam),
    CONSTRAINT fk_loans_collection
        FOREIGN KEY (collection_id)
        REFERENCES collections (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_loans_friend
        FOREIGN KEY (friend_id)
        REFERENCES friends (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci
  COMMENT = 'Peminjaman koleksi (panduan: pinjam_koleksi)';

-- Salin data dari tabel skema lama bila tabel tersebut tersedia.
DROP PROCEDURE IF EXISTS migrate_comicread_legacy_tables;

DELIMITER $$

CREATE PROCEDURE migrate_comicread_legacy_tables()
BEGIN
    DECLARE legacyUsersHaveExtraFields BOOLEAN DEFAULT FALSE;
    DECLARE uniqueEmailIndex VARCHAR(64) DEFAULT NULL;

    IF EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = 'genre'
    ) THEN
        INSERT IGNORE INTO genres (id, nama_genre)
        SELECT id, nama
        FROM genre;
    END IF;

    IF EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = 'koleksi'
    ) THEN
        INSERT IGNORE INTO collections (
            id,
            judul,
            penulis,
            volume,
            tahun,
            kondisi,
            status,
            genre_id
        )
        SELECT
            id,
            judul,
            penulis,
            vol,
            tahun,
            kondisi,
            status,
            genre_id
        FROM koleksi;
    END IF;

    IF EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = 'teman'
    ) THEN
        INSERT IGNORE INTO friends (id, nama, no_hp)
        SELECT id, nama, hp
        FROM teman;
    END IF;

    IF EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = 'pinjam'
    ) THEN
        INSERT IGNORE INTO loans (
            id,
            collection_id,
            friend_id,
            tanggal_pinjam,
            tanggal_kembali,
            status
        )
        SELECT
            id,
            koleksi_id,
            teman_id,
            tgl_pinjam,
            tgl_kembali,
            status
        FROM pinjam;
    END IF;

    SELECT COUNT(*) > 0
    INTO legacyUsersHaveExtraFields
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND column_name IN ('alamat', 'hp');

    IF legacyUsersHaveExtraFields THEN
        SET @make_legacy_user_fields_optional =
            'ALTER TABLE users MODIFY alamat TEXT NULL, MODIFY hp VARCHAR(30) NULL';
        PREPARE make_legacy_user_fields_optional
            FROM @make_legacy_user_fields_optional;
        EXECUTE make_legacy_user_fields_optional;
        DEALLOCATE PREPARE make_legacy_user_fields_optional;
    END IF;

    SELECT MAX(index_name)
    INTO uniqueEmailIndex
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND column_name = 'email'
      AND non_unique = 0
      AND index_name <> 'PRIMARY';

    IF uniqueEmailIndex IS NOT NULL THEN
        SET @drop_unique_email_index = CONCAT(
            'ALTER TABLE users DROP INDEX `',
            uniqueEmailIndex,
            '`'
        );
        PREPARE drop_unique_email_index FROM @drop_unique_email_index;
        EXECUTE drop_unique_email_index;
        DEALLOCATE PREPARE drop_unique_email_index;
    END IF;
END$$

DELIMITER ;

CALL migrate_comicread_legacy_tables();
DROP PROCEDURE migrate_comicread_legacy_tables;

-- Samakan tipe data tabel yang sudah ada dengan panduan tanpa menghapus baris.
ALTER TABLE genres
    MODIFY nama_genre VARCHAR(50) NOT NULL;
ALTER TABLE friends
    MODIFY nama VARCHAR(100) NOT NULL,
    MODIFY no_hp VARCHAR(20) NOT NULL;
ALTER TABLE collections
    MODIFY judul VARCHAR(150) NOT NULL,
    MODIFY penulis VARCHAR(100) NOT NULL,
    MODIFY volume VARCHAR(20) NOT NULL DEFAULT '1',
    MODIFY tahun YEAR NOT NULL,
    MODIFY kondisi VARCHAR(30) NOT NULL DEFAULT 'Baik',
    MODIFY status VARCHAR(20) NOT NULL DEFAULT 'Tersedia';
ALTER TABLE loans
    MODIFY status VARCHAR(20) NOT NULL DEFAULT 'Dipinjam';

-- Data tidak dikosongkan saat file ini dijalankan ulang.
-- Pengguna dapat menambahkan genre, teman, dan koleksi melalui aplikasi.
-- Buat akun melalui halaman Daftar agar password tersimpan sebagai hash.
