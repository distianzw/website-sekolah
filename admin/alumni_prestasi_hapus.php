
<?php
session_start();

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id <= 0) {
    header("Location: alumni_prestasi.php");
    exit;
}

// Ambil nama foto
$query = mysqli_prepare(
    $conn,
    "SELECT foto FROM alumni_prestasi WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$data = mysqli_fetch_assoc($result);

if ($data) {

    // Hapus data database
    $hapus = mysqli_prepare(
        $conn,
        "DELETE FROM alumni_prestasi WHERE id = ?"
    );

    mysqli_stmt_bind_param($hapus, "i", $id);

    if (mysqli_stmt_execute($hapus)) {

        // Hapus foto dari folder jika ada
        if (!empty($data["foto"])) {

            $foto = trim(str_replace("\\", "/", $data["foto"]));

            // Hanya hapus file lokal, bukan URL
            if (!preg_match('/^https?:\/\//i', $foto)) {

                $fotoPath = "../assets/images/" . basename($foto);

                if (is_file($fotoPath)) {
                    unlink($fotoPath);
                }
            }
        }
    }
}

header("Location: alumni_prestasi.php");
exit;
?>
