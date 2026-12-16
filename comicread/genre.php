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
    <label class="form-label" for="nama-genre-baru">Nama Genre</label>
    <input class="form-control" id="nama-genre-baru" name="nama_genre" required>
</div>
HTML;

$formEdit = <<<'HTML'
<input type="hidden" name="id" id="edit-id">
<div class="mb-3">
    <label class="form-label" for="edit-nama">Nama Genre</label>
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
