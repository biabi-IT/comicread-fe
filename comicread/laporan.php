<?php
require_once __DIR__ . "/functions.php";
wajib_login();

$genreId = max(0, (int) ($_GET["genre_id"] ?? 0));
$status = $_GET["status"] ?? "";
$tanggalMulai = $_GET["tanggal_mulai"] ?? "";
$tanggalSelesai = $_GET["tanggal_selesai"] ?? "";
$statusValid = ["Dipinjam", "Dikembalikan"];
if (!in_array($status, $statusValid, true)) $status = "";
$tanggalValid = static fn($tanggal) => preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $tanggal) === 1;
if (!$tanggalValid($tanggalMulai)) $tanggalMulai = "";
if (!$tanggalValid($tanggalSelesai)) $tanggalSelesai = "";

$where = [];
$types = "";
$params = [];
if ($genreId > 0) { $where[] = "c.genre_id = ?"; $types .= "i"; $params[] = $genreId; }
if ($status !== "") { $where[] = "l.status = ?"; $types .= "s"; $params[] = $status; }
if ($tanggalMulai !== "") { $where[] = "l.tanggal_pinjam >= ?"; $types .= "s"; $params[] = $tanggalMulai; }
if ($tanggalSelesai !== "") { $where[] = "l.tanggal_pinjam <= ?"; $types .= "s"; $params[] = $tanggalSelesai; }
$sql = "SELECT l.tanggal_pinjam, l.tanggal_kembali, l.status, c.judul, c.status AS status_koleksi,
        g.nama_genre, f.nama AS nama_teman
    FROM loans AS l
    JOIN collections AS c ON c.id = l.collection_id
    JOIN genres AS g ON g.id = c.genre_id
    JOIN friends AS f ON f.id = l.friend_id";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY l.id DESC";
$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    $bindArgs = [$types];
    foreach ($params as $index => $value) $bindArgs[] = &$params[$index];
    call_user_func_array("mysqli_stmt_bind_param", array_merge([$stmt], $bindArgs));
}
mysqli_stmt_execute($stmt);
$riwayat = mysqli_stmt_get_result($stmt);
$jumlahRiwayat = $riwayat ? mysqli_num_rows($riwayat) : 0;

$genreQuery = mysqli_query($koneksi, "SELECT id, nama_genre FROM genres ORDER BY nama_genre");
$rekapKoleksi = mysqli_query($koneksi, "SELECT g.nama_genre, c.status, COUNT(*) AS jumlah
    FROM collections AS c JOIN genres AS g ON g.id = c.genre_id
    GROUP BY g.id, c.status ORDER BY g.nama_genre, c.status");
$koleksiDipinjam = mysqli_query($koneksi, "SELECT c.judul, c.volume, g.nama_genre, f.nama AS nama_teman, l.tanggal_pinjam
    FROM loans AS l JOIN collections AS c ON c.id = l.collection_id
    JOIN genres AS g ON g.id = c.genre_id JOIN friends AS f ON f.id = l.friend_id
    WHERE l.status = 'Dipinjam' ORDER BY l.tanggal_pinjam");
$totalRingkasan = $jumlahRiwayat;
$aktifRingkasan = 0;
if ($riwayat) {
    mysqli_data_seek($riwayat, 0);
    while ($baris = mysqli_fetch_assoc($riwayat)) if ($baris["status"] === "Dipinjam") $aktifRingkasan++;
    mysqli_data_seek($riwayat, 0);
}
$genreTerpilih = $genreId;
mulai_halaman("Laporan", "laporan.php");
?>
<div class="section-heading">
    <div><div class="eyebrow">RINGKASAN AKTIVITAS KOLEKSI</div><h2>Laporan</h2>
        <p>Rekap koleksi dan riwayat peminjaman berdasarkan filter.</p></div>
    <button class="btn btn-yellow" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<form class="report-filters" method="get">
    <p class="required-note">Semua filter bersifat opsional; kosongkan jika tidak ingin membatasi laporan.</p>
    <div><label class="form-label" for="filter-genre">Genre</label><select class="form-select" id="filter-genre" name="genre_id">
        <option value="0">Semua genre</option>
        <?php while ($genre = mysqli_fetch_assoc($genreQuery)): ?><option value="<?= e($genre["id"]) ?>" <?= $genreTerpilih === (int) $genre["id"] ? "selected" : "" ?>><?= e($genre["nama_genre"]) ?></option><?php endwhile; ?>
    </select></div>
    <div><label class="form-label" for="filter-status">Status peminjaman</label><select class="form-select" id="filter-status" name="status">
        <option value="">Semua status</option><option value="Dipinjam" <?= $status === "Dipinjam" ? "selected" : "" ?>>Dipinjam</option><option value="Dikembalikan" <?= $status === "Dikembalikan" ? "selected" : "" ?>>Dikembalikan</option>
    </select></div>
    <div><label class="form-label" for="tanggal-mulai">Periode mulai</label><input class="form-control" id="tanggal-mulai" type="date" name="tanggal_mulai" value="<?= e($tanggalMulai) ?>"></div>
    <div><label class="form-label" for="tanggal-selesai">Periode sampai</label><input class="form-control" id="tanggal-selesai" type="date" name="tanggal_selesai" value="<?= e($tanggalSelesai) ?>"></div>
    <div class="report-filter-actions"><button class="btn btn-dark">Terapkan filter</button> <a class="btn btn-light" href="laporan.php">Reset</a></div>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="stat-card report-stat"><div class="stat-top">Total transaksi sesuai filter</div><div class="stat-number"><?= e($totalRingkasan) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card report-stat"><div class="stat-top">Peminjaman aktif sesuai filter</div><div class="stat-number"><?= e($aktifRingkasan) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card report-stat"><div class="stat-top">Total koleksi</div><div class="stat-number"><?= e(hitung("SELECT COUNT(*) FROM collections")) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="stat-card report-stat"><div class="stat-top">Sedang dipinjam</div><div class="stat-number"><?= e(hitung("SELECT COUNT(*) FROM collections WHERE status='Dipinjam'")) ?></div></div></div>
</div>

<div class="section-heading"><div><div class="eyebrow">KATALOG</div><h3>Rekap koleksi berdasarkan genre dan status</h3></div></div>
<div class="table-card mb-4"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>GENRE</th><th>STATUS KOLEKSI</th><th>JUMLAH</th></tr></thead><tbody>
<?php if ($rekapKoleksi && mysqli_num_rows($rekapKoleksi)): while ($baris = mysqli_fetch_assoc($rekapKoleksi)): ?><tr><td><?= e($baris["nama_genre"]) ?></td><td><?= e($baris["status"]) ?></td><td><?= e($baris["jumlah"]) ?></td></tr><?php endwhile; else: ?><tr><td colspan="3" class="empty-state">Belum ada koleksi.</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="section-heading"><div><div class="eyebrow">PEMINJAMAN AKTIF</div><h3>Daftar buku yang sedang dipinjam</h3></div></div>
<div class="table-card mb-4"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>JUDUL</th><th>GENRE</th><th>PEMINJAM</th><th>TANGGAL PINJAM</th></tr></thead><tbody>
<?php if ($koleksiDipinjam && mysqli_num_rows($koleksiDipinjam)): while ($baris = mysqli_fetch_assoc($koleksiDipinjam)): ?><tr><td><?= e($baris["judul"]) ?> · Vol. <?= e($baris["volume"]) ?></td><td><?= e($baris["nama_genre"]) ?></td><td><?= e($baris["nama_teman"]) ?></td><td><?= e($baris["tanggal_pinjam"]) ?></td></tr><?php endwhile; else: ?><tr><td colspan="4" class="empty-state">Tidak ada buku yang sedang dipinjam.</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="section-heading"><div><div class="eyebrow">SESUAI FILTER</div><h3>Riwayat peminjaman</h3></div><span class="muted-small"><?= e($jumlahRiwayat) ?> transaksi</span></div>
<div class="table-card"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>JUDUL</th><th>GENRE</th><th>TEMAN</th><th>TANGGAL PINJAM</th><th>TANGGAL KEMBALI</th><th>STATUS</th></tr></thead><tbody>
<?php if ($riwayat && mysqli_num_rows($riwayat)): while ($baris = mysqli_fetch_assoc($riwayat)): ?><tr><td><?= e($baris["judul"]) ?></td><td><?= e($baris["nama_genre"]) ?></td><td><?= e($baris["nama_teman"]) ?></td><td><?= e($baris["tanggal_pinjam"]) ?></td><td><?= e($baris["tanggal_kembali"] ?: "—") ?></td><td><?= e($baris["status"]) ?></td></tr><?php endwhile; else: ?><tr><td colspan="6" class="empty-state">Tidak ada data untuk filter ini.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php akhir_halaman(); ?>
