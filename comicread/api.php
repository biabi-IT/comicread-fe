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
function ensureAccountDataSchema()
{
    global $koneksi;
    foreach (["genres", "friends", "collections", "loans"] as $table) {
        $column = mysqli_query($koneksi, "SHOW COLUMNS FROM `$table` LIKE 'user_id'");
        if ($column && mysqli_num_rows($column) === 0) {
            if (!mysqli_query($koneksi, "ALTER TABLE `$table` ADD user_id INT UNSIGNED NULL, ADD KEY idx_{$table}_user (user_id)")) {
                respondJson(false, "Gagal menyiapkan pemisahan data akun: " . mysqli_error($koneksi), null, 500);
            }
        }
    }
    $index = mysqli_query($koneksi, "SHOW INDEX FROM genres WHERE Key_name='uq_genres_nama'");
    if ($index && mysqli_num_rows($index) > 0) {
        mysqli_query($koneksi, "ALTER TABLE genres DROP INDEX uq_genres_nama");
    }
    $index = mysqli_query($koneksi, "SHOW INDEX FROM genres WHERE Key_name='uq_genres_user_nama'");
    if ($index && mysqli_num_rows($index) === 0) {
        mysqli_query($koneksi, "ALTER TABLE genres ADD UNIQUE KEY uq_genres_user_nama (user_id, nama_genre)");
    }
    $migrations = [
        "UPDATE genres SET user_id=(SELECT id FROM users ORDER BY id LIMIT 1) WHERE user_id IS NULL",
        "UPDATE friends SET user_id=(SELECT id FROM users ORDER BY id LIMIT 1) WHERE user_id IS NULL",
        "UPDATE collections SET user_id=(SELECT id FROM users ORDER BY id LIMIT 1) WHERE user_id IS NULL",
        "UPDATE loans l JOIN collections c ON c.id=l.collection_id SET l.user_id=c.user_id WHERE l.user_id IS NULL",
    ];
    foreach ($migrations as $sql) {
        if (!mysqli_query($koneksi, $sql)) {
            respondJson(false, "Gagal menyinkronkan data akun: " . mysqli_error($koneksi), null, 500);
        }
    }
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
$userId = (int) $_SESSION["user_id"];
ensureAccountDataSchema();
if ($action === "me") {
    respondJson(true, "", ["nama" => $_SESSION["nama"]]);
}
if ($action === "dashboard") {
    $data = [
        "koleksi" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM collections WHERE user_id=$userId"),
        )[0],
        "genre" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM genres WHERE user_id=$userId"),
        )[0],
        "teman" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM friends WHERE user_id=$userId"),
        )[0],
        "dipinjam" => (int) mysqli_fetch_row(
            mysqli_query(
                $koneksi,
                "SELECT COUNT(*) FROM loans WHERE user_id=$userId AND status='Dipinjam'",
            ),
        )[0],
        "loans" => fetchAllRows(
            "SELECT c.judul, f.nama AS teman, l.tanggal_pinjam
            FROM loans AS l
            JOIN collections AS c ON c.id = l.collection_id
            JOIN friends AS f ON f.id = l.friend_id
            WHERE l.status = 'Dipinjam'
              AND l.user_id = $userId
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
            "SELECT g.id,g.nama_genre,COUNT(c.id) jumlah_koleksi FROM genres g LEFT JOIN collections c ON c.genre_id=g.id AND c.user_id=$userId WHERE g.user_id=$userId GROUP BY g.id ORDER BY g.id DESC",
        ),
    );
}
if ($action === "friends") {
    respondJson(true, "", fetchAllRows("SELECT * FROM friends WHERE user_id=$userId ORDER BY id DESC"));
}
if ($action === "collections") {
    respondJson(
        true,
        "",
        fetchAllRows(
            "SELECT c.*,g.nama_genre FROM collections c JOIN genres g ON g.id=c.genre_id AND g.user_id=$userId WHERE c.user_id=$userId ORDER BY c.id DESC",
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
        WHERE l.user_id = $userId
        ORDER BY l.id DESC",
    );
    if ($action === "loans") {
        respondJson(true, "", [
            "loans" => $loans,
            "collections" => fetchAllRows(
                "SELECT id,judul,volume FROM collections WHERE user_id=$userId AND status='Tersedia' ORDER BY judul",
            ),
            "friends" => fetchAllRows(
                "SELECT id,nama FROM friends WHERE user_id=$userId ORDER BY nama",
            ),
        ]);
    }
    $stats = [
        "genre" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM genres WHERE user_id=$userId"),
        )[0],
        "koleksi" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM collections WHERE user_id=$userId"),
        )[0],
        "teman" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM friends WHERE user_id=$userId"),
        )[0],
        "peminjaman" => (int) mysqli_fetch_row(
            mysqli_query($koneksi, "SELECT COUNT(*) FROM loans WHERE user_id=$userId"),
        )[0],
    ];
    respondJson(true, "", ["stats" => $stats, "loans" => $loans]);
}
if ($action === "save_genre") {
    $id = (int) ($requestData["id"] ?? 0);
    $nama = trim($requestData["nama_genre"] ?? "");
    if (!$nama || strlen($nama) > 50) {
        respondJson(false, "Nama genre wajib diisi dan maksimal 50 karakter.", null, 422);
    }
    if ($id) {
        $statement = mysqli_prepare(
            $koneksi,
            "UPDATE genres SET nama_genre=? WHERE id=? AND user_id=?",
        );
        mysqli_stmt_bind_param($statement, "sii", $nama, $id, $userId);
    } else {
        $statement = mysqli_prepare(
            $koneksi,
            "INSERT INTO genres(nama_genre,user_id) VALUES(?,?)",
        );
        mysqli_stmt_bind_param($statement, "si", $nama, $userId);
    }
    respondJson(mysqli_stmt_execute($statement), "Genre berhasil disimpan.");
}
if ($action === "delete_genre") {
    $id = (int) ($requestData["id"] ?? 0);
    mysqli_begin_transaction($koneksi);
    $statement = mysqli_prepare($koneksi, "DELETE l FROM loans l JOIN collections c ON c.id=l.collection_id WHERE c.genre_id=? AND c.user_id=?");
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
    $success = mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM collections WHERE genre_id=? AND user_id=?");
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
    $success = $success && mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM genres WHERE id=? AND user_id=?");
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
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
    if (!$nama || !$hp || strlen($nama) > 100 || strlen($hp) > 20) {
        respondJson(false, "Nama wajib diisi (maksimal 100 karakter) dan nomor HP maksimal 20 karakter.", null, 422);
    }
    if ($id) {
        $statement = mysqli_prepare(
            $koneksi,
            "UPDATE friends SET nama=?,no_hp=? WHERE id=? AND user_id=?",
        );
        mysqli_stmt_bind_param($statement, "ssii", $nama, $hp, $id, $userId);
    } else {
        $statement = mysqli_prepare(
            $koneksi,
            "INSERT INTO friends(nama,no_hp,user_id) VALUES(?,?,?)",
        );
        mysqli_stmt_bind_param($statement, "ssi", $nama, $hp, $userId);
    }
    respondJson(mysqli_stmt_execute($statement), "Data teman berhasil disimpan.");
}
if ($action === "delete_friend") {
    $id = (int) ($requestData["id"] ?? 0);
    mysqli_begin_transaction($koneksi);
    $statement = mysqli_prepare($koneksi, "UPDATE collections c JOIN loans l ON l.collection_id=c.id SET c.status='Tersedia' WHERE l.friend_id=? AND l.user_id=? AND c.user_id=? AND l.status='Dipinjam'");
    mysqli_stmt_bind_param($statement, "iii", $id, $userId, $userId);
    $success = mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM loans WHERE friend_id=? AND user_id=?");
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
    $success = $success && mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM friends WHERE id=? AND user_id=?");
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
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
    $volume = trim((string) ($requestData["volume"] ?? "1"));
    $tahun = (int) ($requestData["tahun"] ?? date("Y"));
    $kondisi = $requestData["kondisi"] ?? "Baik";
    $genre = (int) ($requestData["genre_id"] ?? 0);
    if (
        !$judul ||
        !$penulis ||
        strlen($judul) > 150 ||
        strlen($penulis) > 100 ||
        !$volume ||
        strlen($volume) > 20 ||
        $tahun < 1901 ||
        $tahun > 2155 ||
        !$genre ||
        !in_array($kondisi, ["Sangat Baik", "Baik", "Cukup", "Rusak"], true)
    ) {
        respondJson(false, "Data koleksi tidak sesuai panduan: judul maks. 150 karakter, penulis maks. 100 karakter, dan tahun 1901–2155.", null, 422);
    }
    if ($id) {
        $statement = mysqli_prepare(
            $koneksi,
            "UPDATE collections SET judul=?,penulis=?,volume=?,tahun=?,kondisi=?,genre_id=? WHERE id=? AND user_id=? AND EXISTS(SELECT 1 FROM genres WHERE id=? AND user_id=?)",
        );
        mysqli_stmt_bind_param(
            $statement,
            "sssisiiiii",
            $judul,
            $penulis,
            $volume,
            $tahun,
            $kondisi,
            $genre,
            $id,
            $userId,
            $genre,
            $userId,
        );
    } else {
        $statement = mysqli_prepare(
            $koneksi,
            'INSERT INTO collections(judul,penulis,volume,tahun,kondisi,status,genre_id,user_id) SELECT ?,?,?,?,? ,"Tersedia",?,? FROM genres WHERE id=? AND user_id=?',
        );
        mysqli_stmt_bind_param(
            $statement,
            "sssisiiii",
            $judul,
            $penulis,
            $volume,
            $tahun,
            $kondisi,
            $genre,
            $userId,
            $genre,
            $userId,
        );
    }
    respondJson(mysqli_stmt_execute($statement), "Koleksi berhasil disimpan.");
}
if ($action === "delete_collection") {
    $id = (int) ($requestData["id"] ?? 0);
    mysqli_begin_transaction($koneksi);
    $statement = mysqli_prepare($koneksi, "DELETE FROM loans WHERE collection_id=? AND user_id=?");
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
    $success = mysqli_stmt_execute($statement);
    $statement = mysqli_prepare($koneksi, "DELETE FROM collections WHERE id=? AND user_id=?");
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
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
        "SELECT status FROM collections WHERE id=? AND user_id=? FOR UPDATE",
    );
    mysqli_stmt_bind_param($statement, "ii", $collectionId, $userId);
    mysqli_stmt_execute($statement);
    $collection = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
    if (!$collection || $collection["status"] !== "Tersedia") {
        mysqli_rollback($koneksi);
        respondJson(false, "Koleksi sedang tidak tersedia.", null, 422);
    }
    $statement = mysqli_prepare(
        $koneksi,
        'INSERT INTO loans(collection_id,friend_id,tanggal_pinjam,status,user_id) SELECT ?,?,?,"Dipinjam",? FROM friends WHERE id=? AND user_id=?',
    );
    mysqli_stmt_bind_param($statement, "iisiii", $collectionId, $friendId, $loanDate, $userId, $friendId, $userId);
    $success = mysqli_stmt_execute($statement);
    $success = $success && mysqli_stmt_affected_rows($statement) > 0;
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE collections SET status="Dipinjam" WHERE id=? AND user_id=?',
    );
    mysqli_stmt_bind_param($statement, "ii", $collectionId, $userId);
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
        'SELECT collection_id FROM loans WHERE id=? AND user_id=? AND status="Dipinjam" FOR UPDATE',
    );
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
    mysqli_stmt_execute($statement);
    $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
    if (!$loan) {
        mysqli_rollback($koneksi);
        respondJson(false, "Peminjaman aktif tidak ditemukan.", null, 422);
    }
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE loans SET status="Dikembalikan",tanggal_kembali=CURDATE() WHERE id=? AND user_id=?',
    );
    mysqli_stmt_bind_param($statement, "ii", $id, $userId);
    $success = mysqli_stmt_execute($statement);
    $collectionId = (int) $loan["collection_id"];
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE collections SET status="Tersedia" WHERE id=? AND user_id=?',
    );
    mysqli_stmt_bind_param($statement, "ii", $collectionId, $userId);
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
