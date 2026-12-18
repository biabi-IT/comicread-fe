<?php
require_once __DIR__ . "/functions.php";
wajib_login();

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $id = (int) ($_POST["id"] ?? 0);
    $namaGenre = trim($_POST["nama_genre"] ?? "");

    if ($aksi === "tambah" && $namaGenre !== "") {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO genres (nama_genre) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $namaGenre);
        $pesan = mysqli_stmt_execute($stmt)
            ? "Genre ditambahkan."
            : "Gagal menambah genre.";
    }

    if ($aksi === "edit" && $id > 0 && $namaGenre !== "") {
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE genres SET nama_genre = ? WHERE id = ?",
        );
        mysqli_stmt_bind_param($stmt, "si", $namaGenre, $id);
        $pesan = mysqli_stmt_execute($stmt)
            ? "Genre diperbarui."
            : "Gagal memperbarui genre.";
    }

    if ($aksi === "hapus" && $id > 0) {
        $jumlahKoleksi = hitung(
            "SELECT COUNT(*) FROM collections WHERE genre_id = $id",
        );

        if ($jumlahKoleksi > 0) {
            $pesan = "Genre masih dipakai koleksi dan tidak dapat dihapus.";
        } else {
            $stmt = mysqli_prepare($koneksi, "DELETE FROM genres WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $pesan = "Genre dihapus.";
        }
    }
}

$genres = mysqli_query(
    $koneksi,
    "SELECT g.id, g.nama_genre, COUNT(c.id) AS jumlah_koleksi
    FROM genres AS g
    LEFT JOIN collections AS c ON c.genre_id = g.id
    GROUP BY g.id
    ORDER BY g.id DESC",
);
$jumlahGenre = hitung("SELECT COUNT(*) FROM genres");

$formTambah = <<<'HTML'
<div class="mb-3">
    <label class="form-label" for="nama-genre-baru">Nama Genre<span class="required-mark" aria-hidden="true"> *</span></label>
    <input class="form-control" id="nama-genre-baru" name="nama_genre" required>
</div>
HTML;

$formEdit = <<<'HTML'
<input type="hidden" name="id" id="edit-id">
<div class="mb-3">
    <label class="form-label" for="edit-nama">Nama Genre<span class="required-mark" aria-hidden="true"> *</span></label>
    <input class="form-control" id="edit-nama" name="nama_genre" required>
</div>
HTML;

mulai_halaman("Genre", "genre.php");
?>
<div class="section-heading">
    <div>
        <div class="eyebrow">ATUR KATEGORI BACAAN</div>
        <h2>Genre komik</h2>
        <p>Kelompokkan koleksi berdasarkan dunia ceritanya.</p>
    </div>
    <button class="btn btn-yellow" data-bs-toggle="modal" data-bs-target="#tambahModal">
        + Tambah genre
    </button>
</div>

<?php if ($pesan !== ""): ?>
    <?php flash($pesan); ?>
<?php endif; ?>

<div class="toolbar">
    <div class="search-wrap">
        <span>⌕</span>
        <input id="tableSearch" class="form-control" placeholder="Cari genre...">
    </div>
    <span class="muted-small"><?= e($jumlahGenre) ?> genre terdaftar</span>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle searchable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>NAMA GENRE</th>
                    <th>JUMLAH KOLEKSI</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($genres && mysqli_num_rows($genres) > 0): ?>
                    <?php while ($genre = mysqli_fetch_assoc($genres)): ?>
                        <tr>
                            <td class="text-muted">#<?= e($genre["id"]) ?></td>
                            <td class="fw-semibold"><?= e($genre["nama_genre"]) ?></td>
                            <td><?= e($genre["jumlah_koleksi"]) ?> komik</td>
                            <td class="text-end">
                                <button
                                    class="btn btn-sm btn-light edit-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editModal"
                                    data-id="<?= e($genre["id"]) ?>"
                                    data-nama="<?= e($genre["nama_genre"]) ?>"
                                >
                                    Edit
                                </button>
                                <form method="post" class="d-inline" onsubmit="return confirm('Hapus genre ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= e($genre["id"]) ?>">
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            Belum ada genre. Tambahkan genre pertamamu.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
modal_form("tambahModal", "Tambah genre", "tambah", $formTambah);
modal_form("editModal", "Edit genre", "edit", $formEdit);
akhir_halaman();
?>
