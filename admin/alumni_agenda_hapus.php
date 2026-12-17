
<?php
session_start();

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
    header("Location: alumni_agenda.php");
    exit;
}

// Ambil foto agenda
$stmt = mysqli_prepare(
    $conn,
    "SELECT foto FROM alumni_agenda WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if ($data) {

    // Hapus data agenda
    $hapus = mysqli_prepare(
        $conn,
        "DELETE FROM alumni_agenda WHERE id = ?"
    );

    mysqli_stmt_bind_param($hapus, "i", $id);

    if (mysqli_stmt_execute($hapus)) {

        // Hapus foto jika tersedia
        if (!empty($data["foto"])) {

            $foto = $data["foto"];

            // Jangan menghapus URL eksternal
            if (
                strpos($foto, "http://") !== 0 &&
                strpos($foto, "https://") !== 0
            ) {

                $fotoPath = "../assets/images/" . basename($foto);

                if (is_file($fotoPath)) {
                    unlink($fotoPath);
                }
            }
        }
    }

    mysqli_stmt_close($hapus);
}

header("Location: alumni_agenda.php");
exit;
?>
