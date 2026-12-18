<?php
require_once __DIR__ . "/functions.php";
wajib_login();

$pesan = "";
$tipePesan = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $id = (int) ($_POST["id"] ?? 0);

    if ($aksi === "pinjam") {
        $koleksiId = (int) ($_POST["collection_id"] ?? 0);
        $temanId = (int) ($_POST["friend_id"] ?? 0);
        $tanggalPinjam = $_POST["tanggal_pinjam"] ?? date("Y-m-d");

        if ($koleksiId < 1 || $temanId < 1) {
            $pesan = "Pilih koleksi dan teman terlebih dahulu.";
            $tipePesan = "danger";
        } else {
            mysqli_begin_transaction($koneksi);

            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT status FROM collections WHERE id = ? FOR UPDATE",
            );
            mysqli_stmt_bind_param($stmt, "i", $koleksiId);
            mysqli_stmt_execute($stmt);
            $koleksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$koleksi || $koleksi["status"] !== "Tersedia") {
                mysqli_rollback($koneksi);
                $pesan = "Koleksi tidak tersedia.";
                $tipePesan = "danger";
            } else {
                $stmtPeminjaman = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO loans (collection_id, friend_id, tanggal_pinjam, status)
                    VALUES (?, ?, ?, 'Dipinjam')",
                );
                mysqli_stmt_bind_param(
                    $stmtPeminjaman,
                    "iis",
                    $koleksiId,
                    $temanId,
                    $tanggalPinjam,
                );
                $berhasil = mysqli_stmt_execute($stmtPeminjaman);

                $stmtKoleksi = mysqli_prepare(
                    $koneksi,
                    "UPDATE collections SET status = 'Dipinjam' WHERE id = ?",
                );
                mysqli_stmt_bind_param($stmtKoleksi, "i", $koleksiId);
                $berhasil = $berhasil && mysqli_stmt_execute($stmtKoleksi);

                if ($berhasil) {
                    mysqli_commit($koneksi);
                    $pesan = "Peminjaman berhasil disimpan.";
                } else {
                    mysqli_rollback($koneksi);
                    $pesan = "Gagal menyimpan peminjaman.";
                    $tipePesan = "danger";
                }
            }
        }
    }

    if ($aksi === "kembali" && $id > 0) {
        mysqli_begin_transaction($koneksi);

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT collection_id
            FROM loans
            WHERE id = ? AND status = 'Dipinjam'
            FOR UPDATE",
        );
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $peminjaman = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$peminjaman) {
            mysqli_rollback($koneksi);
            $pesan = "Peminjaman sudah dikembalikan.";
            $tipePesan = "warning";
        } else {
            $stmtPeminjaman = mysqli_prepare(
                $koneksi,
                "UPDATE loans
                SET status = 'Dikembalikan', tanggal_kembali = CURDATE()
                WHERE id = ?",
            );
            mysqli_stmt_bind_param($stmtPeminjaman, "i", $id);
            $berhasil = mysqli_stmt_execute($stmtPeminjaman);

            $koleksiId = (int) $peminjaman["collection_id"];
            $stmtKoleksi = mysqli_prepare(
                $koneksi,
                "UPDATE collections SET status = 'Tersedia' WHERE id = ?",
            );
            mysqli_stmt_bind_param($stmtKoleksi, "i", $koleksiId);
            $berhasil = $berhasil && mysqli_stmt_execute($stmtKoleksi);

            if ($berhasil) {
                mysqli_commit($koneksi);
                $pesan = "Buku sudah dikembalikan dan tersedia lagi.";
            } else {
                mysqli_rollback($koneksi);
                $pesan = "Gagal memperbarui pengembalian.";
                $tipePesan = "danger";
            }
        }
    }
}

$riwayat = mysqli_query(
    $koneksi,
    "SELECT l.id, l.tanggal_pinjam, l.tanggal_kembali, l.status,
            c.judul, f.nama AS nama_teman
    FROM loans AS l
    JOIN collections AS c ON c.id = l.collection_id
    JOIN friends AS f ON f.id = l.friend_id
    ORDER BY l.id DESC",
);
$koleksiTersedia = mysqli_query(
    $koneksi,
    "SELECT id, judul, volume
    FROM collections
    WHERE status = 'Tersedia'
    ORDER BY judul",
);
$teman = mysqli_query($koneksi, "SELECT id, nama FROM friends ORDER BY nama");
$jumlahAktif = hitung("SELECT COUNT(*) FROM loans WHERE status = 'Dipinjam'");

ob_start();
?>
<option value="">Pilih komik</option>
<?php while ($koleksi = mysqli_fetch_assoc($koleksiTersedia)): ?>
    <option value="<?= e($koleksi["id"]) ?>">
        <?= e($koleksi["judul"]) ?> — Vol. <?= e($koleksi["volume"]) ?>
    </option>
<?php endwhile; ?>
<?php $opsiKoleksi = ob_get_clean(); ?>

<?php ob_start(); ?>
<option value="">Pilih teman</option>
<?php while ($dataTeman = mysqli_fetch_assoc($teman)): ?>
    <option value="<?= e($dataTeman["id"]) ?>"><?= e($dataTeman["nama"]) ?></option>
<?php endwhile; ?>
<?php $opsiTeman = ob_get_clean(); ?>

<?php
$formPeminjaman = <<<'HTML'
<div class="mb-3">
    <label class="form-label" for="pilih-koleksi">Koleksi<span class="required-mark" aria-hidden="true"> *</span></label>
    <select class="form-select" id="pilih-koleksi" name="collection_id" required>
        __OPSI_KOLEKSI__
    </select>
</div>
<div class="mb-3">
    <label class="form-label" for="pilih-teman">Teman<span class="required-mark" aria-hidden="true"> *</span></label>
    <select class="form-select" id="pilih-teman" name="friend_id" required>
        __OPSI_TEMAN__
    </select>
</div>
<div class="mb-3">
    <label class="form-label" for="tanggal-pinjam">Tanggal Pinjam<span class="required-mark" aria-hidden="true"> *</span></label>
    <input
        class="form-control"
        id="tanggal-pinjam"
        type="date"
        name="tanggal_pinjam"
        value="__TANGGAL_HARI_INI__"
        required
    >
</div>
HTML;
$formPeminjaman = str_replace(
    ["__OPSI_KOLEKSI__", "__OPSI_TEMAN__", "__TANGGAL_HARI_INI__"],
    [$opsiKoleksi, $opsiTeman, e(date("Y-m-d"))],
    $formPeminjaman,
);

mulai_halaman("Peminjaman", "peminjaman.php");
?>
<div class="section-heading">
    <div>
        <div class="eyebrow">CATAT BACAAN YANG DIBAGIKAN</div>
        <h2>Peminjaman</h2>
        <p>Pantau buku yang sedang dipinjam temanmu.</p>
    </div>
    <button class="btn btn-yellow" data-bs-toggle="modal" data-bs-target="#pinjamModal">
        + Simpan peminjaman
    </button>
</div>

<?php if ($pesan !== ""): ?>
    <?php flash($pesan, $tipePesan); ?>
<?php endif; ?>

<div class="toolbar">
    <div class="search-wrap">
        <span>⌕</span>
        <input id="tableSearch" class="form-control" placeholder="Cari judul atau nama teman...">
    </div>
    <span class="muted-small"><?= e($jumlahAktif) ?> peminjaman aktif</span>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle searchable-table">
            <thead>
                <tr>
                    <th>JUDUL</th>
                    <th>TEMAN</th>
                    <th>TANGGAL PINJAM</th>
                    <th>TANGGAL KEMBALI</th>
                    <th>STATUS</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($riwayat && mysqli_num_rows($riwayat) > 0): ?>
                    <?php while ($peminjaman = mysqli_fetch_assoc($riwayat)): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($peminjaman["judul"]) ?></td>
                            <td><?= e($peminjaman["nama_teman"]) ?></td>
                            <td><?= e($peminjaman["tanggal_pinjam"]) ?></td>
                            <td><?= e($peminjaman["tanggal_kembali"] ?: "—") ?></td>
                            <td>
                                <?php $statusClass = $peminjaman["status"] === "Dipinjam" ? "borrowed" : "available"; ?>
                                <span class="status-pill <?= e($statusClass) ?>">
                                    <?= e($peminjaman["status"]) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <?php if ($peminjaman["status"] === "Dipinjam"): ?>
                                    <form method="post">
                                        <input type="hidden" name="aksi" value="kembali">
                                        <input type="hidden" name="id" value="<?= e($peminjaman["id"]) ?>">
                                        <button class="btn btn-sm btn-dark">Pengembalian buku</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada riwayat peminjaman.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
modal_form(
    "pinjamModal",
    "Simpan peminjaman",
    "pinjam",
    $formPeminjaman,
);
akhir_halaman();
?>
