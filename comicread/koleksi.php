<?php
require_once __DIR__ . "/functions.php";
wajib_login();

function bidang_koleksi($genres, $prefix)
{
    $fieldId = static fn($name) => $prefix . $name;
    ob_start();
    ?>
    <div class="mb-3">
        <label class="form-label" for="<?= e($fieldId("judul")) ?>">Judul<span class="required-mark" aria-hidden="true"> *</span></label>
        <input class="form-control" id="<?= e($fieldId("judul")) ?>" name="judul" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="<?= e($fieldId("penulis")) ?>">Penulis<span class="required-mark" aria-hidden="true"> *</span></label>
        <input class="form-control" id="<?= e($fieldId("penulis")) ?>" name="penulis" required>
    </div>
    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label" for="<?= e($fieldId("volume")) ?>">Volume<span class="required-mark" aria-hidden="true"> *</span></label>
            <input
                class="form-control"
                id="<?= e($fieldId("volume")) ?>"
                type="number"
                min="1"
                name="volume"
                value="1"
                required
            >
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="<?= e($fieldId("tahun")) ?>">Tahun<span class="required-mark" aria-hidden="true"> *</span></label>
            <input
                class="form-control"
                id="<?= e($fieldId("tahun")) ?>"
                type="number"
                min="1900"
                max="<?= e(date("Y")) ?>"
                name="tahun"
                value="<?= e(date("Y")) ?>"
                required
            >
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="<?= e($fieldId("kondisi")) ?>">Kondisi</label>
            <select class="form-select" id="<?= e($fieldId("kondisi")) ?>" name="kondisi">
                <option>Sangat Baik</option>
                <option>Baik</option>
                <option>Cukup</option>
                <option>Rusak</option>
            </select>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="<?= e($fieldId("genre_id")) ?>">Genre<span class="required-mark" aria-hidden="true"> *</span></label>
        <select class="form-select" id="<?= e($fieldId("genre_id")) ?>" name="genre_id" required>
            <option value="">Pilih genre</option>
            <?php foreach ($genres as $genre): ?>
                <option value="<?= e($genre["id"]) ?>">
                    <?= e($genre["nama_genre"]) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!$genres): ?>
            <small class="text-danger">Tambahkan genre terlebih dahulu.</small>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

$pesan = "";
$kondisiValid = ["Sangat Baik", "Baik", "Cukup", "Rusak"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $id = (int) ($_POST["id"] ?? 0);

    if ($aksi === "hapus" && $id > 0) {
        $jumlahPeminjaman = hitung(
            "SELECT COUNT(*) FROM loans WHERE collection_id = $id",
        );

        if ($jumlahPeminjaman > 0) {
            $pesan = "Koleksi memiliki riwayat peminjaman dan tidak dapat dihapus.";
        } else {
            $stmt = mysqli_prepare($koneksi, "DELETE FROM collections WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $pesan = "Koleksi dihapus.";
        }
    }

    if ($aksi === "tambah" || $aksi === "edit") {
        $judul = trim($_POST["judul"] ?? "");
        $penulis = trim($_POST["penulis"] ?? "");
        $volume = max(1, (int) ($_POST["volume"] ?? 1));
        $tahun = (int) ($_POST["tahun"] ?? date("Y"));
        $kondisi = $_POST["kondisi"] ?? "Baik";
        $genreId = (int) ($_POST["genre_id"] ?? 0);

        if (
            $judul === "" ||
            $penulis === "" ||
            $genreId < 1 ||
            !in_array($kondisi, $kondisiValid, true)
        ) {
            $pesan = "Lengkapi data koleksi dengan benar.";
        } elseif ($aksi === "tambah") {
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO collections
                    (judul, penulis, volume, tahun, kondisi, status, genre_id)
                VALUES (?, ?, ?, ?, ?, 'Tersedia', ?)",
            );
            mysqli_stmt_bind_param(
                $stmt,
                "ssiisi",
                $judul,
                $penulis,
                $volume,
                $tahun,
                $kondisi,
                $genreId,
            );
            $pesan = mysqli_stmt_execute($stmt)
                ? "Koleksi ditambahkan."
                : "Gagal menyimpan koleksi.";
        } else {
            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE collections
                SET judul = ?, penulis = ?, volume = ?, tahun = ?, kondisi = ?, genre_id = ?
                WHERE id = ?",
            );
            mysqli_stmt_bind_param(
                $stmt,
                "ssiisii",
                $judul,
                $penulis,
                $volume,
                $tahun,
                $kondisi,
                $genreId,
                $id,
            );
            $pesan = mysqli_stmt_execute($stmt)
                ? "Koleksi diperbarui."
                : "Gagal memperbarui koleksi.";
        }
    }
}

$hasilKoleksi = mysqli_query(
    $koneksi,
    "SELECT c.*, g.nama_genre
    FROM collections AS c
    JOIN genres AS g ON g.id = c.genre_id
    ORDER BY c.id DESC",
);
$genreQuery = mysqli_query($koneksi, "SELECT id, nama_genre FROM genres ORDER BY nama_genre");
$genres = [];
while ($genre = mysqli_fetch_assoc($genreQuery)) {
    $genres[] = $genre;
}
$jumlahKoleksi = hitung("SELECT COUNT(*) FROM collections");

mulai_halaman("Koleksi", "koleksi.php");
?>
<div class="section-heading">
    <div>
        <div class="eyebrow">SEMUA CERITA DALAM SATU TEMPAT</div>
        <h2>Koleksi komik</h2>
        <p>Kelola jilid, kondisi, dan kategori bacaanmu.</p>
    </div>
    <button class="btn btn-yellow" data-bs-toggle="modal" data-bs-target="#tambahModal">
        + Tambah koleksi
    </button>
</div>

<?php if ($pesan !== ""): ?>
    <?php flash($pesan); ?>
<?php endif; ?>

<div class="toolbar">
    <div class="search-wrap">
        <span>⌕</span>
        <input id="tableSearch" class="form-control" placeholder="Cari judul, penulis, genre...">
    </div>
    <span class="muted-small"><?= e($jumlahKoleksi) ?> judul tersimpan</span>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle searchable-table">
            <thead>
                <tr>
                    <th>JUDUL / PENULIS</th>
                    <th>VOLUME</th>
                    <th>TAHUN</th>
                    <th>KONDISI</th>
                    <th>GENRE</th>
                    <th>STATUS</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($hasilKoleksi && mysqli_num_rows($hasilKoleksi) > 0): ?>
                    <?php while ($koleksi = mysqli_fetch_assoc($hasilKoleksi)): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($koleksi["judul"]) ?></div>
                                <small class="text-muted"><?= e($koleksi["penulis"]) ?></small>
                            </td>
                            <td>Vol. <?= e($koleksi["volume"]) ?></td>
                            <td><?= e($koleksi["tahun"]) ?></td>
                            <td><?= e($koleksi["kondisi"]) ?></td>
                            <td><span class="genre-tag"><?= e($koleksi["nama_genre"]) ?></span></td>
                            <td>
                                <?php $statusClass = $koleksi["status"] === "Tersedia" ? "available" : "borrowed"; ?>
                                <span class="status-pill <?= e($statusClass) ?>">
                                    <?= e($koleksi["status"]) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button
                                    class="btn btn-sm btn-light edit-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editModal"
                                    data-id="<?= e($koleksi["id"]) ?>"
                                    data-judul="<?= e($koleksi["judul"]) ?>"
                                    data-penulis="<?= e($koleksi["penulis"]) ?>"
                                    data-volume="<?= e($koleksi["volume"]) ?>"
                                    data-tahun="<?= e($koleksi["tahun"]) ?>"
                                    data-kondisi="<?= e($koleksi["kondisi"]) ?>"
                                    data-genre_id="<?= e($koleksi["genre_id"]) ?>"
                                >
                                    Edit
                                </button>
                                <form method="post" class="d-inline" onsubmit="return confirm('Hapus koleksi ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= e($koleksi["id"]) ?>">
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            Belum ada koleksi. Tambahkan komik pertamamu.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$formTambah = bidang_koleksi($genres, "form-");
$formEdit = '<input type="hidden" name="id" id="edit-id">' .
    bidang_koleksi($genres, "edit-");

modal_form("tambahModal", "Tambah koleksi", "tambah", $formTambah);
modal_form("editModal", "Edit koleksi", "edit", $formEdit);
akhir_halaman();
?>
