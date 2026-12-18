<?php
require_once __DIR__ . "/functions.php";
wajib_login();

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $id = (int) ($_POST["id"] ?? 0);
    $nama = trim($_POST["nama"] ?? "");
    $nomorTelepon = trim($_POST["no_hp"] ?? "");

    if (($aksi === "tambah" || $aksi === "edit") && $nama && $nomorTelepon) {
        if ($aksi === "tambah") {
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO friends (nama, no_hp) VALUES (?, ?)",
            );
            mysqli_stmt_bind_param($stmt, "ss", $nama, $nomorTelepon);
            $pesan = mysqli_stmt_execute($stmt)
                ? "Teman ditambahkan."
                : "Gagal menambahkan teman.";
        } else {
            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE friends SET nama = ?, no_hp = ? WHERE id = ?",
            );
            mysqli_stmt_bind_param($stmt, "ssi", $nama, $nomorTelepon, $id);
            $pesan = mysqli_stmt_execute($stmt)
                ? "Data teman diperbarui."
                : "Gagal memperbarui data teman.";
        }
    }

    if ($aksi === "hapus" && $id > 0) {
        $jumlahPeminjaman = hitung(
            "SELECT COUNT(*) FROM loans WHERE friend_id = $id",
        );

        if ($jumlahPeminjaman > 0) {
            $pesan = "Teman memiliki riwayat peminjaman dan tidak dapat dihapus.";
        } else {
            $stmt = mysqli_prepare($koneksi, "DELETE FROM friends WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $pesan = "Teman dihapus.";
        }
    }
}

$teman = mysqli_query($koneksi, "SELECT id, nama, no_hp FROM friends ORDER BY id DESC");
$jumlahTeman = hitung("SELECT COUNT(*) FROM friends");

$formTeman = <<<'HTML'
<div class="mb-3">
    <label class="form-label" for="nama-teman">Nama<span class="required-mark" aria-hidden="true"> *</span></label>
    <input class="form-control" id="nama-teman" name="nama" required>
</div>
<div class="mb-3">
    <label class="form-label" for="nomor-telepon">No HP<span class="required-mark" aria-hidden="true"> *</span></label>
    <input class="form-control" id="nomor-telepon" name="no_hp" required>
</div>
HTML;

$formEditTeman = <<<'HTML'
<input type="hidden" name="id" id="edit-id">
<div class="mb-3">
    <label class="form-label" for="edit-nama">Nama<span class="required-mark" aria-hidden="true"> *</span></label>
    <input class="form-control" id="edit-nama" name="nama" required>
</div>
<div class="mb-3">
    <label class="form-label" for="edit-no_hp">No HP<span class="required-mark" aria-hidden="true"> *</span></label>
    <input class="form-control" id="edit-no_hp" name="no_hp" required>
</div>
HTML;

mulai_halaman("Teman", "teman.php");
?>
<div class="section-heading">
    <div>
        <div class="eyebrow">BAGIKAN CERITA FAVORIT</div>
        <h2>Teman membaca</h2>
        <p>Kelola teman yang bisa meminjam koleksimu.</p>
    </div>
    <button class="btn btn-yellow" data-bs-toggle="modal" data-bs-target="#tambahModal">
        + Tambah teman
    </button>
</div>

<?php if ($pesan !== ""): ?>
    <?php flash($pesan); ?>
<?php endif; ?>

<div class="toolbar">
    <div class="search-wrap">
        <span>⌕</span>
        <input id="tableSearch" class="form-control" placeholder="Cari nama atau nomor HP...">
    </div>
    <span class="muted-small"><?= e($jumlahTeman) ?> teman</span>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle searchable-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>NAMA</th>
                    <th>NO. HP</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($teman && mysqli_num_rows($teman) > 0): ?>
                    <?php while ($dataTeman = mysqli_fetch_assoc($teman)): ?>
                        <tr>
                            <td class="text-muted">#<?= e($dataTeman["id"]) ?></td>
                            <td class="fw-semibold"><?= e($dataTeman["nama"]) ?></td>
                            <td><?= e($dataTeman["no_hp"]) ?></td>
                            <td class="text-end">
                                <button
                                    class="btn btn-sm btn-light edit-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editModal"
                                    data-id="<?= e($dataTeman["id"]) ?>"
                                    data-nama="<?= e($dataTeman["nama"]) ?>"
                                    data-no_hp="<?= e($dataTeman["no_hp"]) ?>"
                                >
                                    Edit
                                </button>
                                <form method="post" class="d-inline" onsubmit="return confirm('Hapus teman ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= e($dataTeman["id"]) ?>">
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="empty-state">Belum ada teman ditambahkan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
modal_form("tambahModal", "Tambah teman", "tambah", $formTeman);
modal_form("editModal", "Edit teman", "edit", $formEditTeman);
akhir_halaman();
?>
