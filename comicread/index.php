<?php
require_once __DIR__ . "/koneksi.php";

if (!empty($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, nama, password FROM users WHERE email = ? ORDER BY id DESC",
    );
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $users = mysqli_stmt_get_result($stmt);
    $user = null;

    while ($candidate = mysqli_fetch_assoc($users)) {
        if (password_verify($password, $candidate["password"])) {
            $user = $candidate;
            break;
        }
    }

    if ($user !== null) {
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["nama"] = $user["nama"];

        header("Location: dashboard.php");
        exit();
    }

    $error = "Email atau password belum sesuai.";
}
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Masuk · Comic Read</title>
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
            <div class="eyebrow mt-5">SELAMAT DATANG KEMBALI</div>
            <h1 class="auth-title">Masuk ke<br>ruang bacamu.</h1>
            <p class="text-muted mb-4">
                Atur koleksi komik dan catat cerita yang dibagikan.
            </p>

            <?php if (isset($_GET["daftar"]) && $_GET["daftar"] === "berhasil"): ?>
                <div class="alert alert-warning">
                    Akun berhasil dibuat. Silakan masuk.
                </div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
            <?php endif; ?>

            <form method="post">
                <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> wajib diisi.</p>
                <div class="mb-3">
                    <label class="form-label" for="email">Email<span class="required-mark" aria-hidden="true"> *</span></label>
                    <input
                        class="form-control"
                        id="email"
                        type="email"
                        name="email"
                        placeholder="nama@email.com"
                        required
                    >
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password<span class="required-mark" aria-hidden="true"> *</span></label>
                    <input
                        class="form-control"
                        id="password"
                        type="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>
                <button class="btn btn-yellow w-100">Masuk</button>
            </form>

            <p class="auth-foot">
                Belum punya akun? <a href="register.php">Daftar sekarang</a>
            </p>
        </main>
    </body>
</html>
