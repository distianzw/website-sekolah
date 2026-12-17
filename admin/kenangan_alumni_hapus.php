
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id <= 0) {
    header("Location: kenangan_alumni.php");
    exit;
}

// Ambil foto yang terkait dengan data
$query = mysqli_prepare(
    $conn,
    "SELECT foto FROM kenangan_alumni WHERE id = ? LIMIT 1"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($query);

if (!$data) {
    header("Location: kenangan_alumni.php");
    exit;
}

// Hapus data dari database
$hapus = mysqli_prepare(
    $conn,
    "DELETE FROM kenangan_alumni WHERE id = ?"
);

mysqli_stmt_bind_param($hapus, "i", $id);

if (mysqli_stmt_execute($hapus)) {
    // Hapus foto lokal setelah data berhasil dihapus
    if (!empty($data["foto"])) {
        $fotoPath = "../assets/images/" . basename($data["foto"]);

        if (is_file($fotoPath)) {
            unlink($fotoPath);
        }
    }
}

mysqli_stmt_close($hapus);

header("Location: kenangan_alumni.php");
exit;
?>
