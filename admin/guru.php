
<?php
session_start();
include "../config/database.php";

/* =========================================
   CEK LOGIN ADMIN
========================================= */
if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

/* =========================================
   KONFIGURASI
========================================= */
$upload_dir = __DIR__ . "/../assets/images/guru/";
$upload_url = "../assets/images/guru/";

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

function uploadFotoGuru($file, $upload_dir)
{
    if (
        !isset($file) ||
        $file["error"] === UPLOAD_ERR_NO_FILE
    ) {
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
                bin2hex(random_bytes(8)) .
                "." . $extension;

    if (
        move_uploaded_file(
            $file["tmp_name"],
            $upload_dir . $filename
        )
    ) {
        return $filename;
    }

    return false;
}

function hapusFotoGuru($foto, $upload_dir)
{
    if (empty($foto)) {
        return;
    }

    $filename = basename($foto);
    $path = $upload_dir . $filename;

    if (is_file($path)) {
        unlink($path);
    }
}

/* =========================================
   NOTIFIKASI
========================================= */
$pesan = $_SESSION["guru_flash"] ?? "";
unset($_SESSION["guru_flash"]);

/* =========================================
   HAPUS DATA
========================================= */
if (isset($_GET["hapus"])) {

    $id = (int)$_GET["hapus"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT foto FROM guru WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($data) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM guru WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        if (!empty($data["foto"])) {
            hapusFotoGuru($data["foto"], $upload_dir);
        }

        $_SESSION["guru_flash"] =
            "Data guru berhasil dihapus.";

    }

    header("Location: guru.php");
    exit;
}

/* =========================================
   TAMBAH DATA
========================================= */
if (isset($_POST["tambah"])) {

    $nama = trim($_POST["nama"] ?? "");
    $jabatan = trim($_POST["jabatan"] ?? "");

    if ($nama === "" || $jabatan === "") {

        $_SESSION["guru_flash"] =
            "Nama dan jabatan wajib diisi.";

    } else {

        $foto = uploadFotoGuru(
            $_FILES["foto"] ?? null,
            $upload_dir
        );

        if ($foto === false) {

            $_SESSION["guru_flash"] =
                "Foto tidak valid. Gunakan JPG, PNG, atau WEBP maksimal 5 MB.";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO guru (nama, jabatan, foto)
                 VALUES (?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $nama,
                $jabatan,
                $foto
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION["guru_flash"] =
                "Data guru berhasil ditambahkan.";
        }
    }

    header("Location: guru.php");
    exit;
}

/* =========================================
   EDIT DATA
========================================= */
if (isset($_POST["edit"])) {

    $id = (int)($_POST["id"] ?? 0);
    $nama = trim($_POST["nama"] ?? "");
    $jabatan = trim($_POST["jabatan"] ?? "");

    if ($nama === "" || $jabatan === "") {

        $_SESSION["guru_flash"] =
            "Nama dan jabatan wajib diisi.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT foto FROM guru WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if ($data) {

            $foto_lama = $data["foto"] ?? "";
            $foto = $foto_lama;

            $foto_baru = uploadFotoGuru(
                $_FILES["foto"] ?? null,
                $upload_dir
            );

            if ($foto_baru === false) {

                $_SESSION["guru_flash"] =
                    "Foto baru tidak valid. Gunakan JPG, PNG, atau WEBP maksimal 5 MB.";

            } else {

                if ($foto_baru !== "") {
                    $foto = $foto_baru;
                }

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE guru
                     SET nama = ?, jabatan = ?, foto = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssi",
                    $nama,
                    $jabatan,
                    $foto,
                    $id
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                if (
                    $foto_baru !== "" &&
                    !empty($foto_lama)
                ) {
                    hapusFotoGuru(
                        $foto_lama,
                        $upload_dir
                    );
                }

                $_SESSION["guru_flash"] =
                    "Data guru berhasil diperbarui.";
            }

        } else {

            $_SESSION["guru_flash"] =
                "Data guru tidak ditemukan.";
        }
    }

    header("Location: guru.php");
    exit;
}

/* =========================================
   AMBIL DATA GURU
========================================= */
$query = mysqli_query(
    $conn,
    "SELECT * FROM guru ORDER BY id DESC"
);

$total_guru = mysqli_num_rows($query);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Data Guru - Admin SMK ISFI Banjarmasin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>

/* =========================================
   MODERN GURU DASHBOARD
========================================= */

:root {
    --guru-primary: #287bd4;
    --guru-dark: #173e70;
    --guru-text: #365675;
    --guru-muted: #8498ad;
    --guru-bg: #f4f8fc;
    --guru-border: #e5edf5;
}

/* MAIN */

.admin-page {
    background: var(--guru-bg);
}

.admin-main {
    background: var(--guru-bg);
}

.admin-container {
    max-width: 1500px;
    padding: 30px 38px;
}

/* HEADER */

.admin-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 28px;
}

.admin-page-title h1 {
    font-size: 27px;
    font-weight: 800;
    color: var(--guru-dark);
    letter-spacing: -.6px;
}

.admin-page-title p {
    margin-top: 7px;
    color: var(--guru-muted);
    font-size: 13px;
}

/* PROFILE ADMIN */

.admin-profile {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 10px 15px;
    background: #fff;
    border: 1px solid var(--guru-border);
    border-radius: 14px;
}

.admin-profile-avatar {
    width: 40px;
    height: 40px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #eaf3ff;
    border-radius: 12px;
    font-size: 20px;
}

.admin-profile-info strong {
    display: block;
    color: var(--guru-dark);
    font-size: 12px;
}

.admin-profile-info span {
    display: block;
    margin-top: 4px;
    color: var(--guru-muted);
    font-size: 10px;
}

/* HERO */

.admin-inner-hero {
    position: relative;
    overflow: hidden;
    padding: 28px 30px;
    margin: 25px 0 30px;
    background: linear-gradient(
        120deg,
        #ffffff,
        #edf6ff
    );
    border: 1px solid #e0edf9;
    border-radius: 19px;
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
    background: #e1efff;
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
    color: var(--guru-dark);
    font-size: 22px;
    font-weight: 800;
}

.inner-hero-content p {
    color: var(--guru-muted);
    font-size: 13px;
    line-height: 1.6;
}

.inner-hero-decoration {
    position: absolute;
    right: 35px;
    top: 5px;
    color: #d9eaff;
    font-size: 100px;
}

/* STATISTICS */

.guru-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 17px;
    margin-bottom: 28px;
}

.guru-stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 21px;
    background: #fff;
    border: 1px solid var(--guru-border);
    border-radius: 16px;
    box-shadow: 0 5px 18px rgba(30, 70, 110, .035);
    transition: .25s;
}

.guru-stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(30, 70, 110, .08);
}

.guru-stat-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: #eaf3ff;
    font-size: 23px;
}

.guru-stat-card strong {
    display: block;
    color: var(--guru-dark);
    font-size: 23px;
    font-weight: 800;
}

.guru-stat-card span {
    display: block;
    margin-top: 4px;
    color: var(--guru-muted);
    font-size: 11px;
}

/* SECTION HEADER */

.admin-content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 18px;
}

.admin-content-header h2 {
    margin-top: 7px;
    color: var(--guru-dark);
    font-size: 21px;
    font-weight: 800;
}

.admin-content-actions {
    display: flex;
    align-items: center;
    gap: 9px;
    flex-wrap: wrap;
}

/* BUTTON */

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
    background: linear-gradient(
        135deg,
        #287bd4,
        #4b9cf0
    );
    color: white;
    box-shadow: 0 5px 15px rgba(40, 123, 212, .16);
}

.admin-add-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 9px 20px rgba(40, 123, 212, .22);
}

/* NOTIFICATION */

.guru-alert {
    padding: 14px 17px;
    margin-bottom: 20px;
    border-radius: 11px;
    background: #eaf6ff;
    border: 1px solid #d4eaff;
    color: #3476b7;
    font-size: 12px;
    font-weight: 600;
}

/* TABLE */

.admin-table-box {
    overflow: hidden;
    background: #fff;
    border: 1px solid var(--guru-border);
    border-radius: 17px;
    box-shadow: 0 6px 22px rgba(30, 70, 110, .045);
}

.admin-table-scroll {
    overflow-x: auto;
}

.guru-table {
    width: 100%;
    min-width: 700px;
    border-collapse: collapse;
}

.guru-table thead th {
    padding: 17px 19px;
    background: #f3f7fc;
    color: #58728e;
    border-bottom: 1px solid #e7eef5;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .7px;
    font-size: 10px;
    font-weight: 800;
}

.guru-table tbody td {
    padding: 16px 19px;
    border-bottom: 1px solid #edf2f7;
    color: #536b84;
    font-size: 12px;
    vertical-align: middle;
}

.guru-table tbody tr:last-child td {
    border-bottom: none;
}

.guru-table tbody tr {
    transition: .2s;
}

.guru-table tbody tr:hover {
    background: #f8fbff;
}

/* NUMBER */

.table-number {
    width: 30px;
    height: 30px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #edf5ff;
    color: #397fc1;
    border-radius: 9px;
    font-weight: 800;
}

/* FOTO */

.guru-photo {
    width: 53px;
    height: 53px;
    display: block;
    object-fit: cover;
    border-radius: 13px;
    border: 2px solid #edf3fa;
}

.guru-photo-empty {
    display: flex;
    justify-content: center;
    align-items: center;
    background: #edf5ff;
    font-size: 20px;
}

/* NAMA */

.guru-name strong {
    display: block;
    color: #294d73;
    font-size: 13px;
    font-weight: 700;
}

.guru-name span {
    display: block;
    margin-top: 5px;
    color: #93a4b7;
    font-size: 11px;
}

/* JABATAN */

.jabatan-badge {
    display: inline-block;
    padding: 8px 12px;
    border-radius: 8px;
    background: #edf5ff;
    color: #377bbd;
    font-size: 10px;
    font-weight: 700;
}

/* ACTION */

.guru-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.action-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 5px;
    padding: 9px 12px;
    border: 1px solid transparent;
    border-radius: 9px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.action-btn.edit {
    background: #edf5ff;
    color: #2878c5;
    border-color: #dcecff;
}

.action-btn.edit:hover {
    background: #dcecff;
}

.action-btn.delete {
    background: #fff0f0;
    color: #dc6262;
    border-color: #ffe0e0;
}

.action-btn.delete:hover {
    background: #ffe1e1;
}

/* EMPTY */

.admin-empty {
    padding: 55px 20px;
    text-align: center;
}

.admin-empty-icon {
    font-size: 42px;
}

.admin-empty h3 {
    margin: 13px 0 8px;
    color: var(--guru-dark);
}

.admin-empty p {
    margin-bottom: 18px;
    color: var(--guru-muted);
    font-size: 12px;
}

/* INFO */

.admin-info-card {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 19px 22px;
    margin-top: 22px;
    background: #fff;
    border: 1px solid var(--guru-border);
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

/* FOOTER */

.admin-footer {
    padding: 22px 0;
    margin-top: 32px;
    border-top: 1px solid var(--guru-border);
    color: #9aabbd;
    text-align: center;
    font-size: 11px;
}

/* =========================================
   MODAL
========================================= */

.guru-modal {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.guru-modal.show {
    display: flex;
}

.guru-modal-overlay {
    position: absolute;
    inset: 0;
    background: rgba(20, 55, 85, .42);
    backdrop-filter: blur(5px);
}

.guru-modal-box {
    position: relative;
    z-index: 2;
    width: min(560px, 100%);
    max-height: 90vh;
    overflow-y: auto;
    padding: 0;
    border-radius: 20px;
    background: white;
    box-shadow: 0 25px 70px rgba(24, 72, 110, .2);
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

.guru-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 23px 25px;
    border-bottom: 1px solid #edf3f7;
}

.guru-modal-header h2 {
    margin-top: 6px;
    color: #315f88;
    font-size: 20px;
}

.modal-close {
    width: 36px;
    height: 36px;
    display: flex;
    justify-content: center;
    align-items: center;
    border: none;
    border-radius: 10px;
    background: #f3f8fc;
    color: #7893aa;
    font-size: 23px;
    cursor: pointer;
}

.modal-close:hover {
    background: #e8f3fb;
}

.guru-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
    padding: 23px 25px;
}

.guru-form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.guru-form-group.full {
    grid-column: 1 / -1;
}

.guru-form-group label {
    color: #47637f;
    font-size: 12px;
    font-weight: 700;
}

.guru-form-group input[type="text"] {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dfe8f1;
    border-radius: 10px;
    outline: none;
    background: #fbfdff;
    color: #365675;
    font-family: inherit;
    font-size: 12px;
}

.guru-form-group input:focus {
    border-color: #65a4e4;
    box-shadow: 0 0 0 3px rgba(65, 145, 220, .10);
}

/* UPLOAD */

.upload-area {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 145px;
    padding: 20px;
    border: 1.5px dashed #cbdced;
    border-radius: 14px;
    background: #f8fbff;
    text-align: center;
    overflow: hidden;
    cursor: pointer;
}

.upload-area:hover {
    border-color: #6da8e1;
    background: #f1f7ff;
}

.upload-area input[type="file"] {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.upload-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
    border-radius: 12px;
    background: #eaf5ff;
    font-size: 21px;
}

.upload-area strong {
    color: #5a7a94;
    font-size: 12px;
}

.upload-area span {
    margin-top: 5px;
    color: #9db0bf;
    font-size: 10px;
}

.guru-preview {
    display: none;
    width: 85px;
    height: 85px;
    margin: 0 auto 12px;
    border-radius: 13px;
    object-fit: cover;
    border: 2px solid #dcecff;
}

/* MODAL FOOTER */

.guru-modal-footer {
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
    background: white;
    color: #7690a5;
}

.modal-submit {
    border: none;
    background: linear-gradient(135deg, #287bd4, #4b9cf0);
    color: white;
    box-shadow: 0 5px 15px rgba(40, 123, 212, .15);
}

.modal-cancel:hover,
.modal-submit:hover {
    transform: translateY(-2px);
}

/* =========================================
   RESPONSIVE
========================================= */

@media (max-width: 1000px) {

    .admin-container {
        padding: 25px 22px;
    }

    .guru-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 650px) {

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

    .admin-inner-hero {
        padding: 20px;
        margin: 22px 0;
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

    .inner-hero-content p {
        font-size: 11px;
    }

    .guru-stats {
        grid-template-columns: 1fr;
    }

    .admin-content-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .admin-content-actions {
        width: 100%;
    }

    .guru-total-badge {
        margin-right: auto;
    }

    .guru-form-grid {
        grid-template-columns: 1fr;
    }

    .guru-form-group.full {
        grid-column: auto;
    }

    .guru-modal-header,
    .guru-form-grid {
        padding-left: 18px;
        padding-right: 18px;
    }

    .guru-modal-footer {
        padding: 16px 18px 20px;
    }

    .admin-info-card {
        padding: 15px;
    }
}

@media (max-width: 380px) {

    .admin-content-actions {
        gap: 6px;
    }

    .admin-refresh-btn,
    .admin-add-btn {
        padding: 10px;
        font-size: 10px;
    }
}

    </style>

</head>

<body class="admin-page">

<!-- SIDEBAR -->
<?php include "sidebar.php"; ?>


<!-- MAIN CONTENT -->
<main class="admin-main">

    <div class="admin-container">

        <!-- HEADER -->
        <div class="admin-topbar">

            <div class="admin-page-title">

                <h1>Data Guru</h1>

                <p>
                    Kelola informasi tenaga pendidik
                    SMK ISFI Banjarmasin.
                </p>

            </div>

            <div class="admin-profile">

                <div class="admin-profile-avatar">
                    👨‍🏫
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
                    👨‍🏫
                </div>

                <div>

                    <span class="admin-section-label">
                        DATA SEKOLAH
                    </span>

                    <h2>Guru & Tenaga Pendidik</h2>

                    <p>
                        Kelola daftar guru yang ditampilkan
                        pada website sekolah.
                    </p>

                </div>

            </div>

            <div class="inner-hero-decoration">
                ✦
            </div>

        </section>


        <!-- NOTIFIKASI -->
        <?php if ($pesan): ?>

            <div class="guru-alert">
                <span>✓</span>
                <?= e($pesan); ?>
            </div>

        <?php endif; ?>


        <!-- STATISTIK -->
        <section class="guru-stats">

            <div class="guru-stat-card">

                <div class="guru-stat-icon">
                    👨‍🏫
                </div>

                <div>

                    <strong>
                        <?= $total_guru; ?>
                    </strong>

                    <span>Total Guru</span>

                </div>

            </div>

            <div class="guru-stat-card">

                <div class="guru-stat-icon">
                    🏫
                </div>

                <div>

                    <strong>SMK ISFI</strong>

                    <span>Tenaga Pendidik</span>

                </div>

            </div>

            <div class="guru-stat-card">

                <div class="guru-stat-icon">
                    📋
                </div>

                <div>

                    <strong>Aktif</strong>

                    <span>Pengelolaan Data</span>

                </div>

            </div>

        </section>


        <!-- HEADER TABEL -->
        <div class="admin-content-header">

            <div>

                <span class="admin-section-label">
                    DAFTAR DATA
                </span>

                <h2>Semua Guru</h2>

            </div>

            <div class="admin-content-actions">

                <span class="admin-total-badge">
                    <?= $total_guru; ?> Guru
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
                    onclick="openGuruModal();"
                >
                    + Tambah Guru
                </button>

            </div>

        </div>


        <!-- TABEL DATA -->
        <div class="admin-table-box">

            <div class="admin-table-scroll">

                <?php if ($total_guru > 0): ?>

                    <table class="admin-table guru-table">

                        <thead>

                            <tr>

                                <th style="width:70px;">
                                    No
                                </th>

                                <th style="width:100px;">
                                    Foto
                                </th>

                                <th>Nama Guru</th>

                                <th>Jabatan</th>

                                <th style="width:180px;">
                                    Aksi
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php
                            $no = 1;
                            ?>

                            <?php while ($row = mysqli_fetch_assoc($query)): ?>

                                <tr>

                                    <td>

                                        <div class="table-number">
                                            <?= $no++; ?>
                                        </div>

                                    </td>

                                    <td>

                                        <?php
                                        $foto_path = $upload_dir .
                                            basename($row["foto"] ?? "");

                                        $foto_tersedia =
                                            !empty($row["foto"]) &&
                                            is_file($foto_path);
                                        ?>

                                        <?php if ($foto_tersedia): ?>

                                            <img
                                                src="<?= e($upload_url . basename($row["foto"])); ?>"
                                                alt="<?= e($row["nama"]); ?>"
                                                class="guru-photo"
                                            >

                                        <?php else: ?>

                                            <div class="guru-photo guru-photo-empty">
                                                👤
                                            </div>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <div class="guru-name">

                                            <strong>
                                                <?= e($row["nama"]); ?>
                                            </strong>

                                            <span>
                                                Tenaga Pendidik
                                            </span>

                                        </div>

                                    </td>

                                    <td>

                                        <span class="jabatan-badge">
                                            <?= e($row["jabatan"]); ?>
                                        </span>

                                    </td>

                                    <td>

                                        <div class="guru-actions">

                                            <button
                                                type="button"
                                                class="action-btn edit"
                                                onclick='editGuru(<?= json_encode(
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
                                                href="guru.php?hapus=<?= (int)$row["id"]; ?>"
                                                class="action-btn delete"
                                                onclick="return confirm('Yakin ingin menghapus data guru ini?');"
                                            >
                                                🗑️ Hapus
                                            </a>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                <?php else: ?>

                    <div class="admin-empty">

                        <div class="admin-empty-icon">
                            👨‍🏫
                        </div>

                        <h3>Belum Ada Data Guru</h3>

                        <p>
                            Silakan tambahkan data guru
                            menggunakan tombol Tambah Guru.
                        </p>

                        <button
                            type="button"
                            class="admin-add-btn"
                            onclick="openGuruModal();"
                        >
                            + Tambah Guru
                        </button>

                    </div>

                <?php endif; ?>

            </div>

        </div>

        <!-- FOOTER -->
        <footer class="admin-footer">

            © <?= date("Y"); ?>
            SMK ISFI Banjarmasin • Admin Panel

        </footer>

    </div>

</main>


<!-- =========================================
     MODAL TAMBAH / EDIT GURU
========================================= -->

<div class="guru-modal" id="guruModal">

    <div
        class="guru-modal-overlay"
        onclick="closeGuruModal();"
    ></div>

    <div class="guru-modal-box">

        <div class="guru-modal-header">

            <div>

                <span class="admin-section-label">
                    DATA GURU
                </span>

                <h2 id="modalTitle">
                    Tambah Guru
                </h2>

            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeGuruModal();"
            >
                ×
            </button>

        </div>


        <!-- FORM -->
        <form
            method="POST"
            enctype="multipart/form-data"
            id="guruForm"
        >

            <input
                type="hidden"
                name="id"
                id="guruId"
            >

            <div class="guru-form-grid">

                <div class="guru-form-group">

                    <label>Nama Guru</label>

                    <input
                        type="text"
                        name="nama"
                        id="guruNama"
                        placeholder="Masukkan nama guru"
                        required
                    >

                </div>

                <div class="guru-form-group">

                    <label>Jabatan</label>

                    <input
                        type="text"
                        name="jabatan"
                        id="guruJabatan"
                        placeholder="Contoh: Guru Farmasi"
                        required
                    >

                </div>

                <div class="guru-form-group full">

                    <label>Foto Guru</label>

                    <img
                        src=""
                        id="guruPreview"
                        class="guru-preview"
                        alt="Preview foto guru"
                    >

                    <label class="upload-area">

                        <input
                            type="file"
                            name="foto"
                            id="guruFoto"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <div class="upload-icon">
                            📷
                        </div>

                        <strong id="uploadText">
                            Pilih foto guru
                        </strong>

                        <span>
                            JPG, JPEG, PNG atau WEBP • Maksimal 5 MB
                        </span>

                    </label>

                </div>

            </div>


            <!-- FOOTER FORM -->
            <div class="guru-modal-footer">

                <button
                    type="button"
                    class="modal-cancel"
                    onclick="closeGuruModal();"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    name="tambah"
                    id="submitTambah"
                    class="modal-submit"
                >
                    Simpan Guru
                </button>

                <button
                    type="submit"
                    name="edit"
                    id="submitEdit"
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

const guruModal = document.getElementById("guruModal");
const guruForm = document.getElementById("guruForm");

const modalTitle = document.getElementById("modalTitle");

const guruId = document.getElementById("guruId");
const guruNama = document.getElementById("guruNama");
const guruJabatan = document.getElementById("guruJabatan");
const guruFoto = document.getElementById("guruFoto");

const guruPreview = document.getElementById("guruPreview");
const uploadText = document.getElementById("uploadText");

const submitTambah = document.getElementById("submitTambah");
const submitEdit = document.getElementById("submitEdit");


/* =========================================
   RESET PREVIEW
========================================= */

function resetPreview() {

    guruPreview.src = "";
    guruPreview.style.display = "none";

    uploadText.textContent = "Pilih foto guru";

}


/* =========================================
   BUKA MODAL TAMBAH
========================================= */

function openGuruModal() {

    guruForm.reset();

    resetPreview();

    guruModal.classList.add("show");

    modalTitle.textContent = "Tambah Guru";

    guruId.value = "";

    submitTambah.style.display = "inline-flex";
    submitEdit.style.display = "none";

}


/* =========================================
   BUKA MODAL EDIT
========================================= */

function editGuru(data) {

    guruForm.reset();

    guruModal.classList.add("show");

    modalTitle.textContent = "Edit Data Guru";

    guruId.value = data.id || "";
    guruNama.value = data.nama || "";
    guruJabatan.value = data.jabatan || "";

    guruFoto.value = "";

    submitTambah.style.display = "none";
    submitEdit.style.display = "inline-flex";

    resetPreview();

}


/* =========================================
   TUTUP MODAL
========================================= */

function closeGuruModal() {

    guruModal.classList.remove("show");

}


/* =========================================
   ESCAPE KEY
========================================= */

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {
        closeGuruModal();
    }

});


/* =========================================
   PREVIEW FOTO
========================================= */

guruFoto.addEventListener("change", function() {

    const file = this.files[0];

    if (!file) {

        resetPreview();
        return;

    }

    const allowed = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowed.includes(file.type)) {

        alert("Format foto harus JPG, JPEG, PNG atau WEBP.");

        this.value = "";

        resetPreview();

        return;

    }

    if (file.size > 5 * 1024 * 1024) {

        alert("Ukuran foto maksimal 5 MB.");

        this.value = "";

        resetPreview();

        return;

    }

    const reader = new FileReader();

    reader.onload = function(event) {

        guruPreview.src = event.target.result;
        guruPreview.style.display = "block";

    };

    reader.readAsDataURL(file);

    uploadText.textContent = file.name;

});

</script>

</body>
</html>
