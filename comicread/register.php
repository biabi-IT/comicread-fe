<?php
require_once __DIR__ . "/koneksi.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi"] ?? "";

    if ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak sama.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO users (nama, email, password) VALUES (?, ?, ?)",
        );
        mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $passwordHash);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?daftar=berhasil");
            exit();
        }

        $error = "Pendaftaran gagal. Periksa kembali data yang dimasukkan.";
    }
}
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Daftar · Comic Read</title>
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >
        <link href="style.css" rel="stylesheet">
    </head>
    <body class="auth-page">
        <main class="auth-card">
            <a class="brand auth-brand" href="index.php">
                <span class="brand-mark">CR</span>
                <span>Comic<span class="text-yellow">Read</span></span>
            </a>
            <div class="eyebrow mt-5">MULAI KOLEKSI CERITAMU</div>
            <h1 class="auth-title">Buat akun<br>Comic Read.</h1>

            <?php if ($error !== ""): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> wajib diisi.</p>
                <div class="mb-3">
                    <label class="form-label" for="nama">Nama<span class="required-mark" aria-hidden="true"> *</span></label>
                    <input class="form-control" id="nama" name="nama" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email<span class="required-mark" aria-hidden="true"> *</span></label>
                    <input
                        class="form-control"
                        id="email"
                        name="email"
                        type="email"
                        required
                    >
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password<span class="required-mark" aria-hidden="true"> *</span></label>
                    <input
                        class="form-control"
                        id="password"
                        name="password"
                        type="password"
                        minlength="6"
                        required
                    >
                </div>
                <div class="mb-4">
                    <label class="form-label" for="konfirmasi">Konfirmasi Password<span class="required-mark" aria-hidden="true"> *</span></label>
                    <input
                        class="form-control"
                        id="konfirmasi"
                        name="konfirmasi"
                        type="password"
                        minlength="6"
                        required
                    >
                </div>
                <button class="btn btn-yellow w-100">Daftar</button>
            </form>

            <p class="auth-foot">
                Sudah punya akun? <a href="index.php">Masuk</a>
            </p>
        </main>
    </body>
</html>
