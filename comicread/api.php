<?php
// Endpoint JSON untuk halaman HTML. Semua query menggunakan mysqli procedural.
require_once __DIR__ . "/koneksi.php";
header("Content-Type: application/json; charset=utf-8");
function respondJson($success, $message = "", $data = null, $status = 200)
{
    http_response_code($status);
    echo json_encode(
        ["ok" => $success, "message" => $message, "data" => $data],
        JSON_UNESCAPED_UNICODE,
    );
    exit();
}
function readRequestBody()
{
    static $requestData = null;
    if ($requestData === null) {
        $requestData = json_decode(file_get_contents("php://input"), true) ?? $_POST;
    }
    return $requestData;
}
function requireLogin()
{
    if (empty($_SESSION["user_id"])) {
        respondJson(false, "Silakan masuk terlebih dahulu.", null, 401);
    }
}
function fetchAllRows($query)
{
    global $koneksi;
    $result = mysqli_query($koneksi, $query);
    if (!$result) {
        respondJson(
            false,
            "Gagal mengambil data: " . mysqli_error($koneksi),
            null,
            500,
        );
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}
$requestData = readRequestBody();
$action = $requestData["action"] ?? ($_GET["action"] ?? "");
if ($action === "register") {
    $nama = trim($requestData["nama"] ?? "");
    $email = trim($requestData["email"] ?? "");
    $password = $requestData["password"] ?? "";
    if (
        !$nama ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 6
    ) {
        respondJson(false, "Lengkapi data. Password minimal 6 karakter.", null, 422);
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $statement = mysqli_prepare(
        $koneksi,
        "INSERT INTO users(nama,email,password) VALUES(?,?,?)",
    );
    mysqli_stmt_bind_param($statement, "sss", $nama, $email, $hash);
    if (!mysqli_stmt_execute($statement)) {
        respondJson(false, "Pendaftaran gagal. Periksa kembali data yang dimasukkan.", null, 422);
    }
    respondJson(true, "Akun berhasil dibuat. Silakan masuk.");
}
if ($action === "login") {
    $email = trim($requestData["email"] ?? "");
    $password = $requestData["password"] ?? "";
    $statement = mysqli_prepare(
        $koneksi,
        "SELECT id, nama, password FROM users WHERE email = ? ORDER BY id DESC",
    );
    mysqli_stmt_bind_param($statement, "s", $email);
    mysqli_stmt_execute($statement);
    $users = mysqli_stmt_get_result($statement);
    $user = null;

    while ($candidate = mysqli_fetch_assoc($users)) {
        if (password_verify($password, $candidate["password"])) {
            $user = $candidate;
            break;
        }
    }

    if ($user === null) {
        respondJson(false, "Email atau password belum sesuai.", null, 401);
    }
    session_regenerate_id(true);
    $_SESSION["user_id"] = $user["id"];
    $_SESSION["nama"] = $user["nama"];
    respondJson(true, "Berhasil masuk.", ["nama" => $user["nama"]]);
}
if ($action === "logout") {
    session_unset();
    session_destroy();
    respondJson(true, "Anda sudah keluar.");
}
requireLogin();
if ($action === "me") {
    respondJson(true, "", ["nama" => $_SESSION["nama"]]);
}
if ($action === "dashboard") {
    $data = [
        "koleksi" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM collections"),
        )[0],
        "genre" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM genres"),
        )[0],
        "teman" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM friends"),
        )[0],
        "dipinjam" => (int) mysqli_fetch_row(
            mysqli_query(
                $koneksi,
                "SELECT COUNT(*) FROM loans WHERE status='Dipinjam'",
            ),
        )[0],
        "loans" => fetchAllRows(
            "SELECT c.judul, f.nama AS teman, l.tanggal_pinjam
            FROM loans AS l
            JOIN collections AS c ON c.id = l.collection_id
            JOIN friends AS f ON f.id = l.friend_id
            WHERE l.status = 'Dipinjam'
            ORDER BY l.id DESC",
        ),
    ];
    respondJson(true, "", $data);
}
if ($action === "genres") {
    respondJson(
        true,
        "",
        fetchAllRows(
            "SELECT g.id,g.nama_genre,COUNT(c.id) jumlah_koleksi FROM genres g LEFT JOIN collections c ON c.genre_id=g.id GROUP BY g.id ORDER BY g.id DESC",
        ),
    );
}
if ($action === "friends") {
    respondJson(true, "", fetchAllRows("SELECT * FROM friends ORDER BY id DESC"));
}
if ($action === "collections") {
    respondJson(
        true,
        "",
        fetchAllRows(
            "SELECT c.*,g.nama_genre FROM collections c JOIN genres g ON g.id=c.genre_id ORDER BY c.id DESC",
        ),
    );
}
if ($action === "loans" || $action === "report") {
    $loans = fetchAllRows(
        "SELECT l.id, l.tanggal_pinjam, l.tanggal_kembali, l.status,
                c.judul, f.nama AS teman
        FROM loans AS l
        JOIN collections AS c ON c.id = l.collection_id
        JOIN friends AS f ON f.id = l.friend_id
        ORDER BY l.id DESC",
    );
    if ($action === "loans") {
        respondJson(true, "", [
            "loans" => $loans,
            "collections" => fetchAllRows(
                "SELECT id,judul,volume FROM collections WHERE status='Tersedia' ORDER BY judul",
            ),
            "friends" => fetchAllRows(
                "SELECT id,nama FROM friends ORDER BY nama",
            ),
        ]);
    }
    $stats = [
        "genre" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM genres"),
        )[0],
        "koleksi" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM collections"),
        )[0],
        "teman" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM friends"),
        )[0],
        "peminjaman" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM loans"),
        )[0],
    ];
    respondJson(true, "", ["stats" => $stats, "loans" => $loans]);
}
if ($action === "save_genre") {
    $id = (int) ($requestData["id"] ?? 0);
    $nama = trim($requestData["nama_genre"] ?? "");
    if (!$nama) {
        respondJson(false, "Nama genre wajib diisi.", null, 422);
    }
    if ($id) {
        $statement = mysqli_prepare(
            $koneksi,
            "UPDATE genres SET nama_genre=? WHERE id=?",
        );
        mysqli_stmt_bind_param($statement, "si", $nama, $id);
    } else {
        $statement = mysqli_prepare(
            $koneksi,
            "INSERT INTO genres(nama_genre) VALUES(?)",
        );
        mysqli_stmt_bind_param($statement, "s", $nama);
    }
    respondJson(mysqli_stmt_execute($statement), "Genre berhasil disimpan.");
}
if ($action === "delete_genre") {
    $id = (int) ($requestData["id"] ?? 0);
    mysqli_begin_transaction($koneksi);
    $statement = mysqli_prepare($koneksi, "DELETE l FROM loans l JOIN collections c ON c.id=l.collection_id WHERE c.genre_id=?");
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM collections WHERE genre_id=?");
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = $success && mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM genres WHERE id=?");
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = $success && mysqli_stmt_execute($statement);
    if (!$success || !mysqli_stmt_affected_rows($statement)) {
        mysqli_rollback($koneksi);
        respondJson(false, $success ? "Genre tidak ditemukan." : "Genre gagal dihapus.", null, $success ? 404 : 500);
    }
    mysqli_commit($koneksi);
    respondJson(true, "Genre dihapus.");
}
if ($action === "save_friend") {
    $id = (int) ($requestData["id"] ?? 0);
    $nama = trim($requestData["nama"] ?? "");
    $hp = trim($requestData["no_hp"] ?? "");
    if (!$nama || !$hp) {
        respondJson(false, "Nama dan nomor HP wajib diisi.", null, 422);
    }
    if ($id) {
        $statement = mysqli_prepare(
            $koneksi,
            "UPDATE friends SET nama=?,no_hp=? WHERE id=?",
        );
        mysqli_stmt_bind_param($statement, "ssi", $nama, $hp, $id);
    } else {
        $statement = mysqli_prepare(
            $koneksi,
            "INSERT INTO friends(nama,no_hp) VALUES(?,?)",
        );
        mysqli_stmt_bind_param($statement, "ss", $nama, $hp);
    }
    respondJson(mysqli_stmt_execute($statement), "Data teman berhasil disimpan.");
}
if ($action === "delete_friend") {
    $id = (int) ($requestData["id"] ?? 0);
    mysqli_begin_transaction($koneksi);
    $statement = mysqli_prepare($koneksi, "UPDATE collections c JOIN loans l ON l.collection_id=c.id SET c.status='Tersedia' WHERE l.friend_id=? AND l.status='Dipinjam'");
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM loans WHERE friend_id=?");
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = $success && mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM friends WHERE id=?");
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = $success && mysqli_stmt_execute($statement);
    if (!$success || !mysqli_stmt_affected_rows($statement)) {
        mysqli_rollback($koneksi);
        respondJson(false, $success ? "Teman tidak ditemukan." : "Teman gagal dihapus.", null, $success ? 404 : 500);
    }
    mysqli_commit($koneksi);
    respondJson(true, "Teman dihapus.");
}
if ($action === "save_collection") {
    $id = (int) ($requestData["id"] ?? 0);
    $judul = trim($requestData["judul"] ?? "");
    $penulis = trim($requestData["penulis"] ?? "");
    $volume = max(1, (int) ($requestData["volume"] ?? 1));
    $tahun = (int) ($requestData["tahun"] ?? date("Y"));
    $kondisi = $requestData["kondisi"] ?? "Baik";
    $genre = (int) ($requestData["genre_id"] ?? 0);
    if (
        !$judul ||
        !$penulis ||
        !$genre ||
        !in_array($kondisi, ["Sangat Baik", "Baik", "Cukup", "Rusak"], true)
    ) {
        respondJson(false, "Lengkapi data koleksi dengan benar.", null, 422);
    }
    if ($id) {
        $statement = mysqli_prepare(
            $koneksi,
            "UPDATE collections SET judul=?,penulis=?,volume=?,tahun=?,kondisi=?,genre_id=? WHERE id=?",
        );
        mysqli_stmt_bind_param(
            $statement,
            "ssiisii",
            $judul,
            $penulis,
            $volume,
            $tahun,
            $kondisi,
            $genre,
            $id,
        );
    } else {
        $statement = mysqli_prepare(
            $koneksi,
            'INSERT INTO collections(judul,penulis,volume,tahun,kondisi,status,genre_id) VALUES(?,?,?,?,?,"Tersedia",?)',
        );
        mysqli_stmt_bind_param(
            $statement,
            "ssiisi",
            $judul,
            $penulis,
            $volume,
            $tahun,
            $kondisi,
            $genre,
        );
    }
    respondJson(mysqli_stmt_execute($statement), "Koleksi berhasil disimpan.");
}
if ($action === "delete_collection") {
    $id = (int) ($requestData["id"] ?? 0);
    mysqli_begin_transaction($koneksi);
    $statement = mysqli_prepare($koneksi, "DELETE FROM loans WHERE collection_id=?");
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM collections WHERE id=?");
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = $success && mysqli_stmt_execute($statement);
    if (!$success || !mysqli_stmt_affected_rows($statement)) {
        mysqli_rollback($koneksi);
        respondJson(false, $success ? "Koleksi tidak ditemukan." : "Koleksi gagal dihapus.", null, $success ? 404 : 500);
    }
    mysqli_commit($koneksi);
    respondJson(true, "Koleksi dihapus.");
}
if ($action === "borrow") {
    $collectionId = (int) ($requestData["collection_id"] ?? 0);
    $friendId = (int) ($requestData["friend_id"] ?? 0);
    $loanDate = $requestData["tanggal_pinjam"] ?? date("Y-m-d");
    mysqli_begin_transaction($koneksi);
    $statement = mysqli_prepare(
        $koneksi,
        "SELECT status FROM collections WHERE id=? FOR UPDATE",
    );
    mysqli_stmt_bind_param($statement, "i", $collectionId);
    mysqli_stmt_execute($statement);
    $collection = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
    if (!$collection || $collection["status"] !== "Tersedia") {
        mysqli_rollback($koneksi);
        respondJson(false, "Koleksi sedang tidak tersedia.", null, 422);
    }
    $statement = mysqli_prepare(
        $koneksi,
        'INSERT INTO loans(collection_id,friend_id,tanggal_pinjam,status) VALUES(?,?,?,"Dipinjam")',
    );
    mysqli_stmt_bind_param($statement, "iis", $collectionId, $friendId, $loanDate);
    $success = mysqli_stmt_execute($statement);
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE collections SET status="Dipinjam" WHERE id=?',
    );
    mysqli_stmt_bind_param($statement, "i", $collectionId);
    $success = $success && mysqli_stmt_execute($statement);
    if (!$success) {
        mysqli_rollback($koneksi);
        respondJson(false, "Peminjaman gagal disimpan.", null, 500);
    }
    mysqli_commit($koneksi);
    respondJson(true, "Peminjaman berhasil disimpan.");
}
if ($action === "return") {
    $id = (int) ($requestData["id"] ?? 0);
    mysqli_begin_transaction($koneksi);
    $statement = mysqli_prepare(
        $koneksi,
        'SELECT collection_id FROM loans WHERE id=? AND status="Dipinjam" FOR UPDATE',
    );
    mysqli_stmt_bind_param($statement, "i", $id);
    mysqli_stmt_execute($statement);
    $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
    if (!$loan) {
        mysqli_rollback($koneksi);
        respondJson(false, "Peminjaman aktif tidak ditemukan.", null, 422);
    }
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE loans SET status="Dikembalikan",tanggal_kembali=CURDATE() WHERE id=?',
    );
    mysqli_stmt_bind_param($statement, "i", $id);
    $success = mysqli_stmt_execute($statement);
    $collectionId = (int) $loan["collection_id"];
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE collections SET status="Tersedia" WHERE id=?',
    );
    mysqli_stmt_bind_param($statement, "i", $collectionId);
    $success = $success && mysqli_stmt_execute($statement);
    if (!$success) {
        mysqli_rollback($koneksi);
        respondJson(false, "Pengembalian gagal disimpan.", null, 500);
    }
    mysqli_commit($koneksi);
    respondJson(true, "Buku berhasil dikembalikan.");
}
respondJson(false, "Aksi tidak dikenal.", null, 404);
?>
