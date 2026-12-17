
<?php
session_start();
include "../config/database.php";

/* =========================================
   CEK LOGIN
========================================= */
if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

/* =========================================
   KONFIGURASI
========================================= */
$upload_dir = __DIR__ . "/../assets/images/prestasi/";
$upload_url = "../assets/images/prestasi/";

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

/* =========================================
   FUNGSI BANTU
========================================= */
function e($text)
{
    return htmlspecialchars(
        (string)($text ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function uploadGambar($file, $upload_dir)
{
    if (!$file || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return "";
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        return false;
    }

    if ($file["size"] > 5 * 1024 * 1024) {
        return false;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file["tmp_name"]);
    finfo_close($finfo);

    $allowed = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($allowed[$mime])) {
        return false;
    }

    $extension = $allowed[$mime];

    $filename = time() . "_" .
        bin2hex(random_bytes(8)) . "." . $extension;

    if (move_uploaded_file(
        $file["tmp_name"],
        $upload_dir . $filename
    )) {
        return $filename;
    }

    return false;
}

function hapusGambar($gambar, $upload_dir)
{
    if (empty($gambar)) {
        return;
    }

    $filename = basename($gambar);
    $path = $upload_dir . $filename;

    if (is_file($path)) {
        unlink($path);
    }
}

/* =========================================
   NOTIFIKASI
========================================= */
$pesan = $_SESSION["prestasi_flash"] ?? "";
unset($_SESSION["prestasi_flash"]);

/* =========================================
   HAPUS PRESTASI
========================================= */
if (isset($_GET["hapus"])) {

    $id = (int)$_GET["hapus"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT gambar FROM prestasi WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($data) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM prestasi WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        hapusGambar($data["gambar"], $upload_dir);

        $_SESSION["prestasi_flash"] =
            "Prestasi berhasil dihapus.";

    }

    header("Location: prestasi.php");
    exit;
}

/* =========================================
   TAMBAH PRESTASI
========================================= */
if (isset($_POST["tambah"])) {

    $judul = trim($_POST["judul"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $tanggal = trim($_POST["tanggal"] ?? "");

    if ($judul === "" || $deskripsi === "" || $tanggal === "") {

        $_SESSION["prestasi_flash"] =
            "Semua data wajib diisi.";

    } elseif (
        !DateTime::createFromFormat("Y-m-d", $tanggal) ||
        DateTime::createFromFormat("Y-m-d", $tanggal)->format("Y-m-d") !== $tanggal
    ) {

        $_SESSION["prestasi_flash"] =
            "Format tanggal tidak valid.";

    } else {

        $gambar = uploadGambar(
            $_FILES["gambar"] ?? null,
            $upload_dir
        );

        if ($gambar === false) {

            $_SESSION["prestasi_flash"] =
                "Gambar tidak valid. Gunakan JPG, PNG, atau WEBP maksimal 5 MB.";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO prestasi
                (judul, deskripsi, tanggal, gambar)
                VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $judul,
                $deskripsi,
                $tanggal,
                $gambar
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION["prestasi_flash"] =
                "Prestasi berhasil ditambahkan.";
        }
    }

    header("Location: prestasi.php");
    exit;
}

/* =========================================
   EDIT PRESTASI
========================================= */
if (isset($_POST["edit"])) {

    $id = (int)($_POST["id"] ?? 0);
    $judul = trim($_POST["judul"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $tanggal = trim($_POST["tanggal"] ?? "");

    if ($judul === "" || $deskripsi === "" || $tanggal === "") {

        $_SESSION["prestasi_flash"] =
            "Semua data wajib diisi.";

    } elseif (
        !DateTime::createFromFormat("Y-m-d", $tanggal) ||
        DateTime::createFromFormat("Y-m-d", $tanggal)->format("Y-m-d") !== $tanggal
    ) {

        $_SESSION["prestasi_flash"] =
            "Format tanggal tidak valid.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT gambar FROM prestasi WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$data) {

            $_SESSION["prestasi_flash"] =
                "Data prestasi tidak ditemukan.";

        } else {

            $gambar_lama = $data["gambar"] ?? "";

            $gambar_baru = uploadGambar(
                $_FILES["gambar"] ?? null,
                $upload_dir
            );

            if ($gambar_baru === false) {

                $_SESSION["prestasi_flash"] =
                    "Gambar baru tidak valid. Maksimal 5 MB.";

            } else {

                $gambar = $gambar_baru !== ""
                    ? $gambar_baru
                    : $gambar_lama;

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE prestasi
                    SET judul = ?,
                        deskripsi = ?,
                        tanggal = ?,
                        gambar = ?
                    WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssi",
                    $judul,
                    $deskripsi,
                    $tanggal,
                    $gambar,
                    $id
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                if ($gambar_baru !== "") {
                    hapusGambar($gambar_lama, $upload_dir);
                }

                $_SESSION["prestasi_flash"] =
                    "Prestasi berhasil diperbarui.";
            }
        }
    }

    header("Location: prestasi.php");
    exit;
}

/* =========================================
   AMBIL DATA
========================================= */
$query = mysqli_query(
    $conn,
    "SELECT * FROM prestasi
     ORDER BY tanggal DESC, id DESC"
);

$total_prestasi = mysqli_num_rows($query);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Data Prestasi - Admin SMK ISFI Banjarmasin</title>

<link rel="stylesheet" href="../assets/css/admin.css">

<style>

/* =========================================
   DASAR
========================================= */

:root {
    --p-primary: #287bd4;
    --p-dark: #173e70;
    --p-text: #365675;
    --p-muted: #8498ad;
    --p-bg: #f4f8fc;
    --p-border: #e5edf5;
}

.admin-page,
.admin-main {
    background: var(--p-bg);
}

.admin-container {
    max-width: 1500px;
    padding: 30px 38px;
    margin: auto;
}

/* =========================================
   HEADER
========================================= */

.admin-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 28px;
}

.admin-page-title h1 {
    color: var(--p-dark);
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -.6px;
}

.admin-page-title p {
    margin-top: 7px;
    color: var(--p-muted);
    font-size: 13px;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 10px 15px;
    background: #fff;
    border: 1px solid var(--p-border);
    border-radius: 14px;
}

.admin-profile-avatar {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf3ff;
    border-radius: 12px;
    font-size: 20px;
}

.admin-profile-info strong {
    display: block;
    color: var(--p-dark);
    font-size: 12px;
}

.admin-profile-info span {
    display: block;
    margin-top: 4px;
    color: var(--p-muted);
    font-size: 10px;
}

/* =========================================
   HERO
========================================= */

.admin-inner-hero {
    position: relative;
    overflow: hidden;
    padding: 28px 30px;
    margin: 25px 0 30px;
    border: 1px solid #f0e4cb;
    border-radius: 19px;
    background: linear-gradient(
        120deg,
        #fff9ed,
        #fff4dc 55%,
        #fffdf7
    );
}

.inner-hero-content {
    display: flex;
    align-items: center;
    gap: 18px;
    position: relative;
    z-index: 1;
}

.inner-hero-icon {
    width: 58px;
    height: 58px;
    min-width: 58px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 16px;
    background: rgba(255,255,255,.8);
    font-size: 27px;
}

.admin-section-label {
    color: #4385c9;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.inner-hero-content h2 {
    margin: 7px 0;
    color: var(--p-dark);
    font-size: 22px;
    font-weight: 800;
}

.inner-hero-content p {
    color: var(--p-muted);
    font-size: 13px;
    line-height: 1.6;
}

.prestasi-hero-decoration {
    position: absolute;
    right: 35px;
    top: 50%;
    transform: translateY(-50%);
    color: #e9b85e;
    opacity: .15;
    font-size: 100px;
}

/* =========================================
   STATISTIK
========================================= */

.prestasi-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 17px;
    margin-bottom: 28px;
}

.prestasi-stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 21px;
    background: #fff;
    border: 1px solid var(--p-border);
    border-radius: 16px;
    box-shadow: 0 5px 18px rgba(30,70,110,.035);
    transition: .25s;
}

.prestasi-stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(30,70,110,.08);
}

.prestasi-stat-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: #fff5e2;
    font-size: 23px;
}

.prestasi-stat-card strong {
    display: block;
    color: var(--p-dark);
    font-size: 23px;
    font-weight: 800;
}

.prestasi-stat-card span {
    display: block;
    margin-top: 4px;
    color: var(--p-muted);
    font-size: 11px;
}

/* =========================================
   HEADER KONTEN
========================================= */

.admin-content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 19px;
}

.admin-content-header h2 {
    margin-top: 7px;
    color: var(--p-dark);
    font-size: 21px;
    font-weight: 800;
}

.admin-content-actions {
    display: flex;
    align-items: center;
    gap: 9px;
    flex-wrap: wrap;
}

.admin-total-badge {
    padding: 10px 14px;
    border-radius: 9px;
    background: #e7f2ff;
    color: #2874bd;
    font-size: 12px;
    font-weight: 800;
}

.admin-refresh-btn,
.admin-add-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 11px 15px;
    border: none;
    border-radius: 10px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .25s;
}

.admin-refresh-btn {
    background: #fff;
    color: #617d99;
    border: 1px solid #dfe9f3;
}

.admin-refresh-btn:hover {
    background: #edf5ff;
}

.admin-add-btn {
    background: linear-gradient(135deg,#287bd4,#4b9cf0);
    color: #fff;
    box-shadow: 0 5px 15px rgba(40,123,212,.16);
}

.admin-add-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 9px 20px rgba(40,123,212,.22);
}

/* =========================================
   ALERT
========================================= */

.prestasi-alert {
    padding: 14px 17px;
    margin-bottom: 20px;
    border-radius: 11px;
    background: #eaf6ff;
    border: 1px solid #d4eaff;
    color: #3476b7;
    font-size: 12px;
    font-weight: 600;
}

/* =========================================
   GRID PRESTASI
========================================= */

.prestasi-grid {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 18px;
}

/* =========================================
   CARD
========================================= */

.prestasi-card {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #e4edf4;
    border-radius: 19px;
    background: #fff;
    box-shadow: 0 7px 24px rgba(40,90,125,.055);
    transition: transform .3s, box-shadow .3s, border-color .3s;
}

.prestasi-card:hover {
    transform: translateY(-5px);
    border-color: #d2e5f3;
    box-shadow: 0 18px 40px rgba(40,105,155,.12);
}

/* =========================================
   FOTO
========================================= */

.prestasi-image {
    position: relative;
    height: 190px;
    overflow: hidden;
    background: linear-gradient(135deg,#edf7ff,#f8fbfd);
}

.prestasi-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .5s;
}

.prestasi-card:hover .prestasi-image img {
    transform: scale(1.06);
}

.prestasi-image-empty {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    opacity: .4;
}

.prestasi-floating-icon {
    position: absolute;
    left: 14px;
    bottom: 13px;
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(255,255,255,.8);
    border-radius: 11px;
    background: rgba(255,255,255,.9);
    box-shadow: 0 6px 15px rgba(40,80,110,.1);
    backdrop-filter: blur(6px);
    font-size: 17px;
}

/* =========================================
   ISI CARD
========================================= */

.prestasi-card-content {
    display: flex;
    flex-direction: column;
    flex: 1;
    padding: 17px;
}

.prestasi-date {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-bottom: 9px;
    color: #7ca0bb;
    font-size: 10px;
    font-weight: 700;
}

.prestasi-card-content h3 {
    margin: 0 0 9px;
    color: #355f82;
    font-size: 14px;
    font-weight: 800;
    line-height: 1.5;
}

.prestasi-card-content p {
    display: -webkit-box;
    overflow: hidden;
    min-height: 49px;
    margin: 0;
    color: #8aa0b2;
    font-size: 11px;
    line-height: 1.7;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
}

/* =========================================
   FOOTER CARD
========================================= */

.prestasi-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: auto;
    padding-top: 14px;
    border-top: 1px solid #edf3f7;
}

.prestasi-status {
    color: #e0a43b;
    font-size: 10px;
    font-weight: 800;
}

.prestasi-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

/* =========================================
   TOMBOL AKSI
========================================= */

.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 8px 10px;
    border: 1px solid transparent;
    border-radius: 8px;
    font-family: inherit;
    font-size: 10px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: .25s;
}

.action-btn.edit {
    color: #3778ad;
    background: #eef7ff;
    border-color: #dcecf9;
}

.action-btn.edit:hover {
    background: #dff0ff;
    transform: translateY(-2px);
}

.action-btn.delete {
    color: #d96c76;
    background: #fff1f2;
    border-color: #fbe0e3;
}

.action-btn.delete:hover {
    background: #ffe5e8;
    transform: translateY(-2px);
}

/* =========================================
   EMPTY STATE
========================================= */

.admin-empty {
    padding: 55px 20px;
    text-align: center;
    background: #fff;
    border: 1px solid var(--p-border);
    border-radius: 17px;
}

.admin-empty-icon {
    font-size: 45px;
}

.admin-empty h3 {
    margin: 13px 0 8px;
    color: var(--p-dark);
}

.admin-empty p {
    margin-bottom: 18px;
    color: var(--p-muted);
    font-size: 12px;
}

/* =========================================
   INFORMASI
========================================= */

.admin-info-card {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 19px 22px;
    margin-top: 25px;
    background: #fff;
    border: 1px solid var(--p-border);
    border-radius: 15px;
}

.admin-info-icon {
    width: 39px;
    height: 39px;
    min-width: 39px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 11px;
    background: #fff5df;
    font-size: 19px;
}

.admin-info-card strong {
    color: #345879;
    font-size: 13px;
}

.admin-info-card p {
    margin-top: 7px;
    color: #8295a9;
    font-size: 12px;
    line-height: 1.7;
}

/* =========================================
   FOOTER
========================================= */

.admin-footer {
    padding: 22px 0;
    margin-top: 32px;
    border-top: 1px solid var(--p-border);
    color: #9aabbd;
    text-align: center;
    font-size: 11px;
}

/* =========================================
   MODAL
========================================= */

.prestasi-modal {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.prestasi-modal.show {
    display: flex;
}

.prestasi-modal-overlay {
    position: absolute;
    inset: 0;
    background: rgba(20,55,85,.42);
    backdrop-filter: blur(5px);
}

.prestasi-modal-box {
    position: relative;
    z-index: 2;
    width: min(650px,100%);
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 20px;
    background: #fff;
    box-shadow: 0 25px 70px rgba(24,72,110,.2);
    animation: modalUp .25s ease;
}

@keyframes modalUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.prestasi-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 23px 25px;
    border-bottom: 1px solid #edf3f7;
}

.prestasi-modal-header h2 {
    margin-top: 6px;
    color: #315f88;
    font-size: 20px;
}

.modal-close {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    border-radius: 10px;
    background: #f3f8fc;
    color: #7893aa;
    font-size: 23px;
    cursor: pointer;
}

/* =========================================
   FORM
========================================= */

.prestasi-form-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 17px;
    padding: 23px 25px;
}

.prestasi-form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.prestasi-form-group.full {
    grid-column: 1 / -1;
}

.prestasi-form-group label {
    color: #47637f;
    font-size: 12px;
    font-weight: 700;
}

.prestasi-form-group input,
.prestasi-form-group textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 12px 14px;
    border: 1px solid #dfe8f1;
    border-radius: 10px;
    outline: none;
    background: #fbfdff;
    color: #365675;
    font-family: inherit;
    font-size: 12px;
    transition: .2s;
}

.prestasi-form-group textarea {
    resize: vertical;
    min-height: 110px;
}

.prestasi-form-group input:focus,
.prestasi-form-group textarea:focus {
    border-color: #65a4e4;
    box-shadow: 0 0 0 3px rgba(65,145,220,.1);
}

.prestasi-form-group small {
    color: #9aafc1;
    font-size: 10px;
}

/* =========================================
   PREVIEW GAMBAR
========================================= */

.prestasi-preview {
    display: none;
    width: 120px;
    height: 85px;
    margin-bottom: 10px;
    border: 2px solid #dcecff;
    border-radius: 11px;
    object-fit: cover;
}

.prestasi-upload {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 130px;
    padding: 18px;
    border: 1.5px dashed #cbdced;
    border-radius: 13px;
    background: #f8fbff;
    text-align: center;
    cursor: pointer;
    transition: .2s;
}

.prestasi-upload:hover {
    border-color: #6da8e1;
    background: #f1f7ff;
}

.prestasi-upload input {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.prestasi-upload-icon {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
    border-radius: 12px;
    background: #eaf5ff;
    font-size: 21px;
}

.prestasi-upload strong {
    color: #5a7a94;
    font-size: 12px;
}

.prestasi-upload span {
    margin-top: 5px;
    color: #9db0bf;
    font-size: 10px;
}

/* =========================================
   MODAL FOOTER
========================================= */

.prestasi-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 9px;
    padding: 18px 25px 23px;
    border-top: 1px solid #edf3f7;
}

.modal-cancel,
.modal-submit {
    padding: 11px 17px;
    border-radius: 9px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.modal-cancel {
    border: 1px solid #dce9f2;
    background: #fff;
    color: #7690a5;
}

.modal-submit {
    border: none;
    background: linear-gradient(135deg,#287bd4,#4b9cf0);
    color: #fff;
    box-shadow: 0 5px 15px rgba(40,123,212,.15);
}

.modal-cancel:hover,
.modal-submit:hover {
    transform: translateY(-2px);
}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width:1100px) {
    .prestasi-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

    .admin-container {
        padding: 25px 22px;
    }
}

@media(max-width:700px) {

    .admin-container {
        padding: 20px 14px;
    }

    .admin-topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .admin-page-title h1 {
        font-size: 23px;
    }

    .prestasi-stats {
        grid-template-columns: 1fr;
    }

    .admin-content-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .admin-content-actions {
        width: 100%;
    }

    .prestasi-grid {
        grid-template-columns: 1fr;
    }

    .prestasi-image {
        height: 210px;
    }

    .prestasi-hero {
        padding: 20px;
    }

    .inner-hero-icon {
        width: 47px;
        height: 47px;
        min-width: 47px;
        font-size: 22px;
    }

    .inner-hero-content h2 {
        font-size: 17px;
    }

    .prestasi-hero-decoration {
        display: none;
    }

    .prestasi-form-grid {
        grid-template-columns: 1fr;
        padding: 20px 18px;
    }

    .prestasi-form-group.full {
        grid-column: auto;
    }

    .prestasi-modal-header,
    .prestasi-modal-footer {
        padding-left: 18px;
        padding-right: 18px;
    }

    .prestasi-card-footer {
        flex-wrap: wrap;
    }

    .admin-info-card {
        padding: 15px;
    }
}

</style>

</head>

<body class="admin-page">

<?php include "sidebar.php"; ?>

<main class="admin-main">

<div class="admin-container">

    <!-- HEADER -->
    <div class="admin-topbar">

        <div class="admin-page-title">

            <h1>Data Prestasi</h1>

            <p>
                Kelola pencapaian dan prestasi
                SMK ISFI Banjarmasin.
            </p>

        </div>

        <div class="admin-profile">

            <div class="admin-profile-avatar">
                🏆
            </div>

            <div class="admin-profile-info">

                <strong>
                    <?= e(
                        is_string($_SESSION["admin"] ?? null)
                        ? $_SESSION["admin"]
                        : "Administrator"
                    ); ?>
                </strong>

                <span>Administrator</span>

            </div>

        </div>

    </div>


    <!-- HERO -->
    <section class="admin-inner-hero">

        <div class="inner-hero-content">

            <div class="inner-hero-icon">
                🏆
            </div>

            <div>

                <span class="admin-section-label">
                    PRESTASI SEKOLAH
                </span>

                <h2>Prestasi & Pencapaian</h2>

                <p>
                    Kelola dan tampilkan berbagai
                    pencapaian terbaik sekolah.
                </p>

            </div>

        </div>

        <div class="prestasi-hero-decoration">
            🏆
        </div>

    </section>


    <!-- ALERT -->
    <?php if ($pesan): ?>

        <div class="prestasi-alert">
            ✓ <?= e($pesan); ?>
        </div>

    <?php endif; ?>


    <!-- STATISTIK -->
    <section class="prestasi-stats">

        <div class="prestasi-stat-card">

            <div class="prestasi-stat-icon">
                🏆
            </div>

            <div>

                <strong><?= $total_prestasi; ?></strong>

                <span>Total Prestasi</span>

            </div>

        </div>

        <div class="prestasi-stat-card">

            <div class="prestasi-stat-icon">
                📸
            </div>

            <div>

                <strong>
                    <?= $total_prestasi; ?>
                </strong>

                <span>Dokumentasi Prestasi</span>

            </div>

        </div>

        <div class="prestasi-stat-card">

            <div class="prestasi-stat-icon">
                📋
            </div>

            <div>

                <strong>Aktif</strong>

                <span>Pengelolaan Data</span>

            </div>

        </div>

    </section>


    <!-- HEADER DAFTAR -->
    <div class="admin-content-header">

        <div>

            <span class="admin-section-label">
                DAFTAR PRESTASI
            </span>

            <h2>Semua Prestasi</h2>

        </div>

        <div class="admin-content-actions">

            <span class="admin-total-badge">
                <?= $total_prestasi; ?> Prestasi
            </span>

            <button
                type="button"
                class="admin-refresh-btn"
                onclick="window.location.reload();"
            >
                ↻ Refresh
            </button>

            <button
                type="button"
                class="admin-add-btn"
                onclick="openPrestasiModal();"
            >
                + Tambah Prestasi
            </button>

        </div>

    </div>


    <!-- GRID PRESTASI -->
    <?php if ($total_prestasi > 0): ?>

        <div class="prestasi-grid">

            <?php while ($row = mysqli_fetch_assoc($query)): ?>

                <?php
                $gambar_path = $upload_dir .
                    basename($row["gambar"] ?? "");

                $gambar_ada =
                    !empty($row["gambar"]) &&
                    is_file($gambar_path);
                ?>

                <article class="prestasi-card">

                    <!-- FOTO -->
                    <div class="prestasi-image">

                        <?php if ($gambar_ada): ?>

                            <img
                                src="<?= e($upload_url . basename($row["gambar"])); ?>"
                                alt="<?= e($row["judul"]); ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <div class="prestasi-image-empty">
                                🏆
                            </div>

                        <?php endif; ?>

                        <div class="prestasi-floating-icon">
                            🏆
                        </div>

                    </div>


                    <!-- ISI -->
                    <div class="prestasi-card-content">

                        <div class="prestasi-date">

                            📅

                            <?= !empty($row["tanggal"])
                                ? date(
                                    "d M Y",
                                    strtotime($row["tanggal"])
                                )
                                : "Tanggal tidak tersedia";
                            ?>

                        </div>

                        <h3>
                            <?= e($row["judul"]); ?>
                        </h3>

                        <p>
                            <?= e($row["deskripsi"]); ?>
                        </p>


                        <!-- FOOTER CARD -->
                        <div class="prestasi-card-footer">

                            <span class="prestasi-status">
                                ● Prestasi
                            </span>

                            <div class="prestasi-actions">

                                <button
                                    type="button"
                                    class="action-btn edit"
                                    onclick='editPrestasi(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG |
                                        JSON_HEX_APOS |
                                        JSON_HEX_QUOT |
                                        JSON_HEX_AMP
                                    ); ?>)'
                                >
                                    ✏️ Edit
                                </button>

                                <a
                                    href="prestasi.php?hapus=<?= (int)$row["id"]; ?>"
                                    class="action-btn delete"
                                    onclick="return confirm('Yakin ingin menghapus prestasi ini?');"
                                >
                                    🗑️ Hapus
                                </a>

                            </div>

                        </div>

                    </div>

                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="admin-empty">

            <div class="admin-empty-icon">
                🏆
            </div>

            <h3>Belum Ada Prestasi</h3>

            <p>
                Belum ada data prestasi yang tersimpan.
                Silakan tambahkan prestasi sekolah.
            </p>

            <button
                type="button"
                class="admin-add-btn"
                onclick="openPrestasiModal();"
            >
                + Tambah Prestasi
            </button>

        </div>

    <?php endif; ?>


    <!-- FOOTER -->
    <footer class="admin-footer">

        © <?= date("Y"); ?>
        SMK ISFI Banjarmasin • Admin Panel

    </footer>

</div>

</main>


<!-- =========================================
     MODAL TAMBAH / EDIT
========================================= -->

<div class="prestasi-modal" id="prestasiModal">

    <div
        class="prestasi-modal-overlay"
        onclick="closePrestasiModal();"
    ></div>

    <div class="prestasi-modal-box">

        <!-- HEADER MODAL -->
        <div class="prestasi-modal-header">

            <div>

                <span class="admin-section-label">
                    DATA PRESTASI
                </span>

                <h2 id="prestasiModalTitle">
                    Tambah Prestasi
                </h2>

            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closePrestasiModal();"
            >
                ×
            </button>

        </div>


        <!-- FORM -->
        <form
            method="POST"
            enctype="multipart/form-data"
            id="prestasiForm"
        >

            <input
                type="hidden"
                name="id"
                id="prestasiId"
            >

            <div class="prestasi-form-grid">

                <!-- JUDUL -->
                <div class="prestasi-form-group full">

                    <label>Judul Prestasi</label>

                    <input
                        type="text"
                        name="judul"
                        id="prestasiJudul"
                        placeholder="Masukkan judul prestasi"
                        required
                    >

                </div>


                <!-- TANGGAL -->
                <div class="prestasi-form-group full">

                    <label>Tanggal Prestasi</label>

                    <input
                        type="date"
                        name="tanggal"
                        id="prestasiTanggal"
                        required
                    >

                </div>


                <!-- DESKRIPSI -->
                <div class="prestasi-form-group full">

                    <label>Deskripsi</label>

                    <textarea
                        name="deskripsi"
                        id="prestasiDeskripsi"
                        rows="5"
                        placeholder="Tuliskan detail prestasi sekolah..."
                        required
                    ></textarea>

                </div>


                <!-- GAMBAR -->
                <div class="prestasi-form-group full">

                    <label>Foto Dokumentasi</label>

                    <img
                        src=""
                        id="prestasiPreview"
                        class="prestasi-preview"
                        alt="Preview foto prestasi"
                    >

                    <label class="prestasi-upload">

                        <input
                            type="file"
                            name="gambar"
                            id="prestasiGambar"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <div class="prestasi-upload-icon">
                            📷
                        </div>

                        <strong id="uploadText">
                            Pilih foto dokumentasi
                        </strong>

                        <span>
                            JPG, PNG, WEBP • Maksimal 5 MB
                        </span>

                    </label>

                </div>

            </div>


            <!-- FOOTER MODAL -->
            <div class="prestasi-modal-footer">

                <button
                    type="button"
                    class="modal-cancel"
                    onclick="closePrestasiModal();"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    name="tambah"
                    id="prestasiSubmitTambah"
                    class="modal-submit"
                >
                    Simpan Prestasi
                </button>

                <button
                    type="submit"
                    name="edit"
                    id="prestasiSubmitEdit"
                    class="modal-submit"
                    style="display:none;"
                >
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>


<script>

/* =========================================
   ELEMENT
========================================= */

const prestasiModal =
    document.getElementById("prestasiModal");

const prestasiForm =
    document.getElementById("prestasiForm");

const prestasiModalTitle =
    document.getElementById("prestasiModalTitle");

const prestasiId =
    document.getElementById("prestasiId");

const prestasiJudul =
    document.getElementById("prestasiJudul");

const prestasiTanggal =
    document.getElementById("prestasiTanggal");

const prestasiDeskripsi =
    document.getElementById("prestasiDeskripsi");

const prestasiGambar =
    document.getElementById("prestasiGambar");

const prestasiPreview =
    document.getElementById("prestasiPreview");

const uploadText =
    document.getElementById("uploadText");

const submitTambah =
    document.getElementById("prestasiSubmitTambah");

const submitEdit =
    document.getElementById("prestasiSubmitEdit");


/* =========================================
   RESET FORM
========================================= */

function resetPrestasiForm() {

    prestasiForm.reset();

    prestasiId.value = "";

    prestasiPreview.src = "";
    prestasiPreview.style.display = "none";

    uploadText.textContent =
        "Pilih foto dokumentasi";

}


/* =========================================
   TAMBAH PRESTASI
========================================= */

function openPrestasiModal() {

    resetPrestasiForm();

    prestasiModalTitle.textContent =
        "Tambah Prestasi";

    submitTambah.style.display =
        "inline-flex";

    submitEdit.style.display =
        "none";

    prestasiModal.classList.add("show");

}


/* =========================================
   EDIT PRESTASI
========================================= */

function editPrestasi(data) {

    resetPrestasiForm();

    prestasiModalTitle.textContent =
        "Edit Data Prestasi";

    prestasiId.value =
        data.id || "";

    prestasiJudul.value =
        data.judul || "";

    prestasiTanggal.value =
        data.tanggal || "";

    prestasiDeskripsi.value =
        data.deskripsi || "";

    submitTambah.style.display =
        "none";

    submitEdit.style.display =
        "inline-flex";

    if (data.gambar) {

        prestasiPreview.src =
            "../assets/images/prestasi/" +
            encodeURIComponent(data.gambar);

        prestasiPreview.style.display =
            "block";

        uploadText.textContent =
            "Pilih foto baru jika ingin mengganti gambar";

    }

    prestasiModal.classList.add("show");

}


/* =========================================
   TUTUP MODAL
========================================= */

function closePrestasiModal() {

    prestasiModal.classList.remove("show");

}


/* =========================================
   ESCAPE KEY
========================================= */

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {
        closePrestasiModal();
    }

});


/* =========================================
   PREVIEW GAMBAR
========================================= */

prestasiGambar.addEventListener("change", function() {

    const file = this.files[0];

    if (!file) {
        return;
    }

    const allowed = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowed.includes(file.type)) {

        alert("Format gambar harus JPG, PNG, atau WEBP.");

        this.value = "";

        return;
    }

    if (file.size > 5 * 1024 * 1024) {

        alert("Ukuran gambar maksimal 5 MB.");

        this.value = "";

        return;
    }

    const reader = new FileReader();

    reader.onload = function(event) {

        prestasiPreview.src =
            event.target.result;

        prestasiPreview.style.display =
            "block";

    };

    reader.readAsDataURL(file);

    uploadText.textContent =
        file.name;

});

</script>

</body>
</html>
