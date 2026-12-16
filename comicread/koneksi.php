<?php
// Lokal memakai Laragon. Hosting membaca kredensial dari Environment Variables.
$dbHost = getenv("DB_HOST") ?: "localhost";
$dbUser = getenv("DB_USER") ?: "root";
$dbPassword = getenv("DB_PASSWORD") ?: "";
$dbName = getenv("DB_NAME") ?: "comicread";
$dbPort = (int) (getenv("DB_PORT") ?: 3306);
$useSsl = filter_var(getenv("DB_SSL") ?: "false", FILTER_VALIDATE_BOOLEAN);

$koneksi = mysqli_init();
if ($useSsl) {
    mysqli_ssl_set($koneksi, null, null, getenv("DB_SSL_CA") ?: null, null, null);
}
$flags = $useSsl ? MYSQLI_CLIENT_SSL : 0;
$terhubung = mysqli_real_connect(
    $koneksi,
    $dbHost,
    $dbUser,
    $dbPassword,
    $dbName,
    $dbPort,
    null,
    $flags,
);
if (!$terhubung) {
    $isApi = str_contains($_SERVER["SCRIPT_NAME"] ?? "", "/api/");
    http_response_code(500);
    if ($isApi) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode([
            "ok" => false,
            "message" => getenv("VERCEL")
                ? "Koneksi database hosting gagal. Periksa Environment Variables DB_HOST, DB_NAME, DB_USER, DB_PASSWORD, dan DB_PORT di Vercel."
                : "Koneksi database gagal: " . mysqli_connect_error(),
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    die("Koneksi database hosting gagal. Periksa konfigurasi database.");
}
mysqli_set_charset($koneksi, "utf8mb4");
if (session_status() === PHP_SESSION_NONE) {
    if (getenv("VERCEL")) {
        session_set_cookie_params([
            "lifetime" => 0,
            "path" => "/",
            "secure" => true,
            "httponly" => true,
            "samesite" => "Lax",
        ]);
    }
    session_start();
}
?>
