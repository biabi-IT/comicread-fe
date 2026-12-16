<?php
require_once __DIR__ . "/functions.php";
wajib_login();
mulai_halaman("Dashboard", "dashboard.php");

$cards = [
    ["label" => "Jumlah Koleksi", "jumlah" => hitung("SELECT COUNT(*) FROM collections")],
    ["label" => "Koleksi Tersedia", "jumlah" => hitung("SELECT COUNT(*) FROM collections WHERE status='Tersedia'")],
    ["label" => "Buku Dipinjam", "jumlah" => hitung("SELECT COUNT(*) FROM loans WHERE status='Dipinjam'")],
    ["label" => "Jumlah Teman", "jumlah" => hitung("SELECT COUNT(*) FROM friends")],
];

$peminjamanAktif = mysqli_query(
    $koneksi,
    "SELECT c.judul, f.nama, l.tanggal_pinjam
    FROM loans AS l
    JOIN collections AS c ON c.id = l.collection_id
    JOIN friends AS f ON f.id = l.friend_id
    WHERE l.status = 'Dipinjam'
    ORDER BY l.id DESC
    LIMIT 8",
);
?>
<header class="dashboard-heading">
    <h1>Dashboard</h1>
    <p>Kelola koleksi, teman, dan peminjaman komik Anda.</p>
</header>

<div class="row g-3 dashboard-stats">
    <?php foreach ($cards as $card): ?>
        <div class="col-6 col-xl-3">
            <article class="stat-card">
                <div class="stat-top"><span><?= e($card["label"]) ?></span></div>
                <div class="stat-number"><?= e($card["jumlah"]) ?></div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<div class="dashboard-panels">
    <section class="dashboard-panel quick-panel">
        <h2>Akses cepat</h2>
        <p>Pilih data yang ingin Anda kelola.</p>
        <div class="quick-actions">
            <a href="koleksi.php" class="btn btn-yellow">Tambah Koleksi</a>
            <a href="peminjaman.php" class="btn btn-outline-dark">Catat Peminjaman</a>
            <a href="teman.php" class="btn btn-outline-dark">Data Teman</a>
        </div>
    </section>

    <section class="dashboard-panel loans-panel">
        <div class="panel-heading">
            <h2>Sedang dipinjam</h2>
            <a href="peminjaman.php" class="text-link">Lihat semua</a>
        </div>
        <div class="table-card">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Judul</th><th>Dipinjam oleh</th><th>Tanggal</th></tr></thead>
                    <tbody>
                        <?php if ($peminjamanAktif && mysqli_num_rows($peminjamanAktif) > 0): ?>
                            <?php while ($peminjaman = mysqli_fetch_assoc($peminjamanAktif)): ?>
                                <tr>
                                    <td><?= e($peminjaman["judul"]) ?></td>
                                    <td><?= e($peminjaman["nama"]) ?></td>
                                    <td><?= e($peminjaman["tanggal_pinjam"]) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="empty-state">Belum ada peminjaman aktif.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php akhir_halaman(); ?>
