<?php
session_start();

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id <= 0) {
    header("Location: update_alumni.php");
    exit;
}

/* AMBIL FOTO */
$stmt = mysqli_prepare(
    $conn,
    "SELECT foto FROM update_alumni WHERE id = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if ($data) {

    /* HAPUS DATA DATABASE */
    $hapus = mysqli_prepare(
        $conn,
        "DELETE FROM update_alumni WHERE id = ?"
    );

    mysqli_stmt_bind_param($hapus, "i", $id);

    $berhasil = mysqli_stmt_execute($hapus);

    mysqli_stmt_close($hapus);

    /* HAPUS FOTO JIKA DATA BERHASIL DIHAPUS */
    if ($berhasil && !empty($data["foto"])) {

        $namaFoto = basename($data["foto"]);
        $lokasiFoto = "../assets/images/" . $namaFoto;

        if (is_file($lokasiFoto)) {
            unlink($lokasiFoto);
        }
    }
}

header("Location: update_alumni.php");
exit;
?>