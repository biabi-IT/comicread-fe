<?php
require_once __DIR__ . "/koneksi.php";

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function wajib_login()
{
    if (empty($_SESSION["user_id"])) {
        header("Location: index.php");
        exit();
    }

    // Gunakan satu jalur aplikasi (HTML + API) agar seluruh halaman memakai
    // filter kepemilikan data akun yang sama.
    $halamanHtml = [
        "dashboard.php" => "dashboard.html",
        "genre.php" => "genre.html",
        "koleksi.php" => "koleksi.html",
        "teman.php" => "teman.html",
        "peminjaman.php" => "peminjaman.html",
        "laporan.php" => "laporan.html",
    ];
    $halamanSaatIni = basename($_SERVER["SCRIPT_NAME"] ?? "");
    if (isset($halamanHtml[$halamanSaatIni])) {
        header("Location: " . $halamanHtml[$halamanSaatIni]);
        exit();
    }
}

function mulai_halaman($judul, $aktif)
{
    $items = [
        "dashboard.php" => "Dashboard",
        "genre.php" => "Genre",
        "koleksi.php" => "Koleksi",
        "teman.php" => "Teman",
        "peminjaman.php" => "Peminjaman",
        "laporan.php" => "Laporan",
    ];
    $namaPengguna = $_SESSION["nama"] ?? "Pengguna";
    $inisial = strtoupper(substr($namaPengguna, 0, 1));
    ?>
    <!doctype html>
    <html lang="id">
        <head>
            <meta charset="utf-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1" />
            <title><?= e($judul) ?> · Comic Read</title>
            <link
                href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
                rel="stylesheet"
            />
            <link href="style.css" rel="stylesheet" />
        </head>
        <body>
            <div class="app-shell">
                <header class="global-nav">
                    <button class="menu-toggle" type="button" aria-controls="mobileSidebar" aria-expanded="false"><span class="hamburger" aria-hidden="true">☰</span><span>Menu</span></button>
                    <a class="brand" href="dashboard.php">Comic Read</a>
                    <a class="global-user" href="logout.php" aria-label="Keluar dari akun <?= e($namaPengguna) ?>">
                        <span class="avatar"><?= e($inisial) ?></span>
                        <span><?= e($namaPengguna) ?></span>
                        <span class="user-chevron" aria-hidden="true">v</span>
                    </a>
                </header>

                <aside class="sidebar">
                    <nav class="nav flex-column">
                        <?php foreach ($items as $url => $label): ?>
                            <a
                                class="nav-link <?= $aktif === $url ? "active" : "" ?>"
                                href="<?= e($url) ?>"
                            >
                                <span class="nav-dot"></span>
                                <?= e($label) ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </aside>

                <main class="main-area">
                    <section class="page-content">
    <?php
}

function akhir_halaman()
{
    ?>
                    </section>
                </main>
            </div>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
            <script src="script.js"></script>
        </body>
    </html>
    <?php
}

function hitung($sql)
{
    global $koneksi;

    $hasil = mysqli_query($koneksi, $sql);
    $baris = $hasil ? mysqli_fetch_row($hasil) : [0];

    return (int) $baris[0];
}

function flash($pesan, $tipe = "success")
{
    ?>
    <div class="alert alert-<?= e($tipe) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php
}

function modal_form($id, $title, $action, $fields, $submit = "Simpan")
{
    ?>
    <div class="modal fade" id="<?= e($id) ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title"><?= e($title) ?></h5>
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>
                    </div>
                    <div class="modal-body">
                        <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> wajib diisi.</p>
                        <input type="hidden" name="aksi" value="<?= e($action) ?>" />
                        <?= $fields ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button class="btn btn-dark"><?= e($submit) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php
}
