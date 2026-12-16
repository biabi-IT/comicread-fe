-- Jalankan pada database MySQL-compatible di Vercel (mis. TiDB Cloud Starter).
-- Pilih database target di dashboard provider sebelum menjalankan SQL ini.
-- File ini sengaja hanya berisi DDL dasar, tanpa CREATE DATABASE/procedure.

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS genres (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    nama_genre VARCHAR(50) NOT NULL,
    KEY idx_genres_user (user_id),
    UNIQUE KEY uq_genres_user_nama (user_id, nama_genre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS friends (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    nama VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    KEY idx_friends_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS collections (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    volume VARCHAR(20) NOT NULL DEFAULT '1',
    tahun YEAR NOT NULL,
    kondisi VARCHAR(30) NOT NULL DEFAULT 'Baik',
    status VARCHAR(20) NOT NULL DEFAULT 'Tersedia',
    genre_id INT UNSIGNED NOT NULL,
    KEY idx_collections_user (user_id),
    KEY idx_collections_genre (genre_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS loans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    collection_id INT UNSIGNED NOT NULL,
    friend_id INT UNSIGNED NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    tanggal_kembali DATE NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Dipinjam',
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_loans_user (user_id),
    KEY idx_loans_collection (collection_id),
    KEY idx_loans_friend (friend_id),
    KEY idx_loans_status (status),
    KEY idx_loans_tanggal_pinjam (tanggal_pinjam)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
