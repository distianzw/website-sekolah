
<?php
session_start();
include "../config/database.php";

/* =====================================================
   CEK LOGIN
===================================================== */

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

/* =====================================================
   KONFIGURASI
===================================================== */

$upload_dir = "../assets/images/jurusan/";

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

/* =====================================================
   HELPER
===================================================== */

function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

function redirectJurusan()
{
    header("Location: jurusan.php");
    exit;
}

/* =====================================================
   DETEKSI KOLOM DATABASE
===================================================== */

$columns = [];

$columnQuery = mysqli_query($conn, "SHOW COLUMNS FROM jurusan");

if (!$columnQuery) {
    die("Gagal membaca struktur tabel jurusan: " . mysqli_error($conn));
}

while ($column = mysqli_fetch_assoc($columnQuery)) {
    $columns[] = $column["Field"];
}

$namaColumn = in_array("nama_jurusan", $columns)
    ? "nama_jurusan"
    : (in_array("nama", $columns) ? "nama" : "");

$gambarColumn = in_array("gambar", $columns)
    ? "gambar"
    : (in_array("foto", $columns) ? "foto" : "");

if (!$namaColumn || !$gambarColumn || !in_array("id", $columns)) {
    die("Kolom id, nama_jurusan/nama, atau gambar/foto tidak ditemukan.");
}

/* =====================================================
   UPLOAD GAMBAR
===================================================== */

function uploadGambar($file, $upload_dir)
{
    if (!isset($file) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        return false;
    }

    if ($file["size"] > 2 * 1024 * 1024) {
        return false;
    }

    $allowed = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    $mime = mime_content_type($file["tmp_name"]);

    if (!isset($allowed[$mime]) || !getimagesize($file["tmp_name"])) {
        return false;
    }

    $extension = $allowed[$mime];

    $filename = time() . "_" . bin2hex(random_bytes(6)) . "." . $extension;

    if (!move_uploaded_file(
        $file["tmp_name"],
        $upload_dir . $filename
    )) {
        return false;
    }

    return $filename;
}

/* =====================================================
   HAPUS JURUSAN
===================================================== */

if (isset($_GET["hapus"])) {

    $id = (int) $_GET["hapus"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT `$gambarColumn` FROM jurusan WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($data) {

        $gambar = basename($data[$gambarColumn] ?? "");

        if ($gambar && is_file($upload_dir . $gambar)) {
            unlink($upload_dir . $gambar);
        }

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM jurusan WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    redirectJurusan();
}

/* =====================================================
   TAMBAH JURUSAN
===================================================== */

if (isset($_POST["tambah"])) {

    $nama = trim($_POST["nama_jurusan"] ?? "");

    if ($nama === "") {
        die("Nama jurusan wajib diisi.");
    }

    $gambar = uploadGambar($_FILES["gambar"] ?? [], $upload_dir);

    if ($gambar === false) {
        die("Gagal upload gambar. Gunakan JPG, PNG, WEBP maksimal 2 MB.");
    }

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO jurusan (`$namaColumn`, `$gambarColumn`) VALUES (?, ?)"
    );

    mysqli_stmt_bind_param($stmt, "ss", $nama, $gambar);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    redirectJurusan();
}

/* =====================================================
   EDIT JURUSAN
===================================================== */

if (isset($_POST["edit"])) {

    $id = (int) ($_POST["id"] ?? 0);
    $nama = trim($_POST["nama_jurusan"] ?? "");

    if ($id <= 0 || $nama === "") {
        die("Data jurusan tidak valid.");
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT `$gambarColumn` FROM jurusan WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$data) {
        die("Data jurusan tidak ditemukan.");
    }

    $gambarLama = $data[$gambarColumn] ?? "";

    $gambarBaru = uploadGambar(
        $_FILES["gambar"] ?? [],
        $upload_dir
    );

    if ($gambarBaru === false) {
        die("Gagal upload gambar. Gunakan JPG, PNG, WEBP maksimal 2 MB.");
    }

    $gambar = $gambarBaru !== null
        ? $gambarBaru
        : $gambarLama;

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE jurusan
         SET `$namaColumn` = ?, `$gambarColumn` = ?
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssi",
        $nama,
        $gambar,
        $id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if ($gambarBaru !== null && !empty($gambarLama)) {

        $oldFile = $upload_dir . basename($gambarLama);

        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    redirectJurusan();
}

/* =====================================================
   AMBIL DATA JURUSAN
===================================================== */

$query = mysqli_query(
    $conn,
    "SELECT * FROM jurusan ORDER BY id DESC"
);

if (!$query) {
    die("Query jurusan gagal: " . mysqli_error($conn));
}

$total = mysqli_num_rows($query);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Jurusan - Admin SMK ISFI Banjarmasin</title>

<link rel="stylesheet" href="../assets/css/admin.css">

<style>

/* =====================================================
   HERO
===================================================== */

.admin-inner-hero {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 135px;
    margin-bottom: 25px;
    padding: 25px 30px;
    border-radius: 22px;
    background: linear-gradient(120deg,#eef8ff,#e4f4ff,#f8fcff);
    border: 1px solid #d9ecfa;
    box-shadow: 0 10px 30px rgba(35,105,165,.06);
}

.admin-inner-hero::before {
    content: "";
    position: absolute;
    width: 180px;
    height: 180px;
    right: -50px;
    top: -80px;
    border-radius: 50%;
    background: rgba(74,163,255,.10);
}

.inner-hero-content {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 17px;
}

.inner-hero-icon {
    width: 58px;
    height: 58px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border-radius: 17px;
    background: rgba(255,255,255,.85);
    font-size: 27px;
}

.admin-inner-hero h2 {
    margin: 5px 0;
    color: #195596;
    font-size: 24px;
}

.admin-inner-hero p {
    margin: 0;
    color: #7892aa;
    font-size: 12px;
}

.inner-hero-decoration {
    position: relative;
    z-index: 2;
    margin-right: 25px;
    color: rgba(36,116,232,.20);
    font-size: 70px;
}

/* =====================================================
   HEADER
===================================================== */

.admin-content-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 15px;
    margin: 5px 0 14px;
}

.admin-content-header h2 {
    margin: 5px 0 0;
    color: #315f88;
    font-size: 18px;
}

.admin-content-actions {
    display: flex;
    align-items: center;
    gap: 9px;
    flex-wrap: wrap;
}

.admin-total-badge {
    padding: 8px 12px;
    border-radius: 10px;
    background: #eaf5ff;
    color: #3b78ad;
    font-size: 11px;
    font-weight: 700;
}

.admin-refresh-btn,
.admin-add-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 13px;
    border-radius: 10px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: .25s ease;
}

.admin-refresh-btn {
    border: 1px solid #dceaf5;
    background: white;
    color: #65829d;
}

.admin-add-btn {
    border: 0;
    background: linear-gradient(135deg,#2474e8,#4ca5ff);
    color: white;
    box-shadow: 0 5px 15px rgba(36,116,232,.15);
}

.admin-refresh-btn:hover,
.admin-add-btn:hover {
    transform: translateY(-2px);
}

/* =====================================================
   TABLE
===================================================== */

.jurusan-table th:first-child,
.jurusan-table td:first-child {
    text-align: center;
}

.table-number {
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 9px;
    background: #edf6ff;
    color: #4b83b4;
    font-size: 11px;
    font-weight: 800;
}

.jurusan-name {
    display: flex;
    align-items: center;
    gap: 12px;
}

.jurusan-mini-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
    border-radius: 14px;
    background: #edf7ff;
}

.jurusan-mini-icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 3px;
}

.jurusan-name strong {
    display: block;
    color: #365f82;
    font-size: 13px;
}

.jurusan-name span {
    display: block;
    margin-top: 4px;
    color: #9aafc1;
    font-size: 10px;
}

.jurusan-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

.jurusan-action {
    width: 33px;
    height: 33px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e3edf5;
    border-radius: 9px;
    background: white;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
    transition: .25s ease;
}

.jurusan-action.edit {
    color: #3184d6;
}

.jurusan-action.delete {
    color: #ee6670;
}

.jurusan-action:hover {
    transform: translateY(-2px);
    background: #f3f8ff;
}

/* =====================================================
   STATUS
===================================================== */

.admin-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 9px;
    border-radius: 8px;
    background: #e8faf4;
    color: #20a67e;
    font-size: 10px;
    font-weight: 800;
}

/* =====================================================
   INFO
===================================================== */

.admin-info-card {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    margin-top: 18px;
    padding: 16px 18px;
    border: 1px solid #deedf8;
    border-radius: 16px;
    background: linear-gradient(135deg,#f8fcff,#eef8ff);
}

.admin-info-icon {
    font-size: 22px;
}

.admin-info-card strong {
    color: #466b89;
    font-size: 12px;
}

.admin-info-card p {
    margin: 4px 0 0;
    color: #8aa0b5;
    font-size: 11px;
    line-height: 1.6;
}

/* =====================================================
   MODAL
===================================================== */

.jurusan-modal {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.jurusan-modal.show {
    display: flex;
}

.jurusan-modal-overlay {
    position: absolute;
    inset: 0;
    background: rgba(22,57,84,.45);
    backdrop-filter: blur(5px);
}

.jurusan-modal-box {
    position: relative;
    z-index: 2;
    width: min(530px,100%);
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 21px;
    background: white;
    box-shadow: 0 25px 70px rgba(24,72,110,.2);
    animation: modalUp .3s ease;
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

.jurusan-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 22px 24px;
    border-bottom: 1px solid #edf3f7;
}

.jurusan-modal-header h2 {
    margin: 5px 0 0;
    color: #315f88;
    font-size: 19px;
}

.modal-close {
    width: 35px;
    height: 35px;
    border: 0;
    border-radius: 10px;
    background: #f2f7fb;
    color: #7690a4;
    font-size: 23px;
    cursor: pointer;
}

.jurusan-form-body {
    padding: 22px 24px;
}

.jurusan-form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 17px;
}

.jurusan-form-group label {
    color: #587791;
    font-size: 12px;
    font-weight: 800;
}

.jurusan-form-group input {
    width: 100%;
    box-sizing: border-box;
    padding: 12px;
    border: 1px solid #dceaf4;
    border-radius: 10px;
    outline: none;
    background: #fbfdff;
    color: #41647e;
    font-family: inherit;
    font-size: 12px;
}

.jurusan-form-group input:focus {
    border-color: #78b5e6;
    box-shadow: 0 0 0 3px rgba(74,163,255,.08);
}

.jurusan-form-group small {
    color: #96aebe;
    font-size: 10px;
}

.jurusan-preview {
    height: 170px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px dashed #cbdfea;
    border-radius: 13px;
    background: #f9fcfe;
    color: #9bb0bf;
    font-size: 11px;
}

.jurusan-preview img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.jurusan-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 9px;
    padding: 17px 24px 21px;
    border-top: 1px solid #edf3f7;
}

.modal-cancel,
.modal-submit {
    padding: 11px 16px;
    border-radius: 10px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
}

.modal-cancel {
    border: 1px solid #dce9f2;
    background: white;
    color: #7690a5;
}

.modal-submit {
    border: 0;
    background: linear-gradient(135deg,#2474e8,#4ca5ff);
    color: white;
}

/* =====================================================
   RESPONSIVE
===================================================== */

@media(max-width:700px) {

    .admin-inner-hero {
        padding: 20px;
    }

    .inner-hero-decoration {
        display: none;
    }

    .admin-content-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .admin-content-actions {
        width: 100%;
    }

    .jurusan-mini-icon {
        width: 43px;
        height: 43px;
    }

    .jurusan-actions {
        flex-wrap: wrap;
    }

}

</style>

</head>

<body class="admin-page">

<?php include "sidebar.php"; ?>

<main class="admin-main">

<div class="admin-container">

<!-- TOPBAR -->

<div class="admin-topbar">

    <div class="admin-page-title">
        <h1>Data Jurusan</h1>
        <p>Kelola informasi jurusan yang ditampilkan pada website sekolah.</p>
    </div>

    <div class="admin-profile">
        <div class="admin-profile-avatar">🎓</div>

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

        <div class="inner-hero-icon">🎓</div>

        <div>
            <span class="admin-section-label">DATA SEKOLAH</span>
            <h2>Jurusan SMK ISFI</h2>
            <p>Daftar program keahlian yang tersedia di SMK ISFI Banjarmasin.</p>
        </div>

    </div>

    <div class="inner-hero-decoration">✦</div>

</section>

<!-- HEADER -->

<div class="admin-content-header">

    <div>
        <span class="admin-section-label">DAFTAR DATA</span>
        <h2>Semua Jurusan</h2>
    </div>

    <div class="admin-content-actions">

        <span class="admin-total-badge">
            <?= $total ?> Jurusan
        </span>

        <button
            type="button"
            class="admin-refresh-btn"
            onclick="window.location.reload()">
            ↻ Refresh
        </button>

        <button
            type="button"
            class="admin-add-btn"
            onclick="openJurusanModal()">
            + Tambah Jurusan
        </button>

    </div>

</div>

<!-- TABLE -->

<div class="admin-table-box">

<div class="admin-table-scroll">

<?php if ($total > 0): ?>

<table class="admin-table jurusan-table">

<thead>
<tr>
    <th style="width:90px;">No</th>
    <th>Nama Jurusan</th>
    <th style="width:140px;">Status</th>
    <th style="width:125px;">Aksi</th>
</tr>
</thead>

<tbody>

<?php $no = 1; ?>

<?php while ($row = mysqli_fetch_assoc($query)): ?>

<?php

$nama = $row[$namaColumn] ?? "";
$gambar = basename($row[$gambarColumn] ?? "");

?>

<tr>

<td>
    <div class="table-number"><?= $no++ ?></div>
</td>

<td>

    <div class="jurusan-name">

        <div class="jurusan-mini-icon">

            <?php if ($gambar && is_file($upload_dir . $gambar)): ?>

                <img
                    src="../assets/images/jurusan/<?= e($gambar) ?>"
                    alt="<?= e($nama) ?>"
                >

            <?php else: ?>

                <span>🎓</span>

            <?php endif; ?>

        </div>

        <div>
            <strong><?= e($nama) ?></strong>
            <span>Program Keahlian</span>
        </div>

    </div>

</td>

<td>
    <span class="admin-status">● Aktif</span>
</td>

<td>

    <div class="jurusan-actions">

        <button
            type="button"
            class="jurusan-action edit"
            title="Edit Jurusan"
            onclick='editJurusan(<?= json_encode(
                [
                    "id" => $row["id"],
                    "nama" => $nama,
                    "gambar" => $gambar
                ],
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
            ) ?>)'>
            ✏️
        </button>

        <a
            href="jurusan.php?hapus=<?= (int)$row["id"] ?>"
            class="jurusan-action delete"
            title="Hapus Jurusan"
            onclick="return confirm('Yakin ingin menghapus jurusan ini?')">
            🗑️
        </a>

    </div>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

<?php else: ?>

<div class="admin-empty">

    <div class="admin-empty-icon">🎓</div>

    <h3>Belum Ada Data Jurusan</h3>

    <p>Tambahkan data jurusan sekolah melalui tombol Tambah Jurusan.</p>

    <button
        type="button"
        class="admin-add-btn"
        onclick="openJurusanModal()">
        + Tambah Jurusan
    </button>

</div>

<?php endif; ?>

</div>
</div>


<!-- FOOTER -->

<footer class="admin-footer">
    © <?= date("Y") ?> SMK ISFI Banjarmasin • Admin
</footer>

</div>
</main>

<!-- =====================================================
     MODAL TAMBAH / EDIT
===================================================== -->

<div class="jurusan-modal" id="jurusanModal">

    <div
        class="jurusan-modal-overlay"
        onclick="closeJurusanModal()">
    </div>

    <div class="jurusan-modal-box">

        <div class="jurusan-modal-header">

            <div>
                <span class="admin-section-label">DATA JURUSAN</span>
                <h2 id="modalTitle">Tambah Jurusan</h2>
            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeJurusanModal()">
                ×
            </button>

        </div>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id" id="jurusanId">

            <div class="jurusan-form-body">

                <div class="jurusan-form-group">

                    <label>Nama Jurusan</label>

                    <input
                        type="text"
                        name="nama_jurusan"
                        id="namaJurusan"
                        placeholder="Contoh: Rekayasa Perangkat Lunak"
                        required
                    >

                </div>

                <div class="jurusan-form-group">

                    <label>Logo Jurusan</label>

                    <input
                        type="file"
                        name="gambar"
                        id="gambarJurusan"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small>
                        Format JPG, PNG, WEBP. Maksimal 2 MB.
                    </small>

                </div>

                <div class="jurusan-preview" id="previewJurusan">
                    <span>Preview logo jurusan akan muncul di sini</span>
                </div>

            </div>

            <div class="jurusan-modal-footer">

                <button
                    type="button"
                    class="modal-cancel"
                    onclick="closeJurusanModal()">
                    Batal
                </button>

                <button
                    type="submit"
                    name="tambah"
                    id="btnTambah"
                    class="modal-submit">
                    Simpan Jurusan
                </button>

                <button
                    type="submit"
                    name="edit"
                    id="btnEdit"
                    class="modal-submit"
                    style="display:none;">
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>

<script>

/* =====================================================
   TAMBAH JURUSAN
===================================================== */

function openJurusanModal() {

    document.getElementById("jurusanModal").classList.add("show");

    document.getElementById("modalTitle").textContent = "Tambah Jurusan";

    document.getElementById("jurusanId").value = "";

    document.getElementById("namaJurusan").value = "";

    document.getElementById("gambarJurusan").value = "";

    document.getElementById("btnTambah").style.display = "inline-block";

    document.getElementById("btnEdit").style.display = "none";

    document.getElementById("previewJurusan").innerHTML =
        "<span>Preview logo jurusan akan muncul di sini</span>";

}

/* =====================================================
   EDIT JURUSAN
===================================================== */

function editJurusan(data) {

    document.getElementById("jurusanModal").classList.add("show");

    document.getElementById("modalTitle").textContent = "Edit Jurusan";

    document.getElementById("jurusanId").value = data.id;

    document.getElementById("namaJurusan").value = data.nama;

    document.getElementById("gambarJurusan").value = "";

    document.getElementById("btnTambah").style.display = "none";

    document.getElementById("btnEdit").style.display = "inline-block";

    if (data.gambar) {

        document.getElementById("previewJurusan").innerHTML =
            `<img src="../assets/images/jurusan/${encodeURIComponent(data.gambar)}" alt="Preview logo">`;

    } else {

        document.getElementById("previewJurusan").innerHTML =
            "<span>Belum ada logo jurusan</span>";

    }

}

/* =====================================================
   TUTUP MODAL
===================================================== */

function closeJurusanModal() {

    document.getElementById("jurusanModal").classList.remove("show");

}

/* =====================================================
   PREVIEW GAMBAR
===================================================== */

document.getElementById("gambarJurusan").addEventListener("change", function() {

    const file = this.files[0];

    if (!file) return;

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

    if (file.size > 2 * 1024 * 1024) {

        alert("Ukuran gambar maksimal 2 MB.");

        this.value = "";

        return;

    }

    const reader = new FileReader();

    reader.onload = function(event) {

        document.getElementById("previewJurusan").innerHTML =
            `<img src="${event.target.result}" alt="Preview logo jurusan">`;

    };

    reader.readAsDataURL(file);

});

/* =====================================================
   TOMBOL ESCAPE
===================================================== */

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {
        closeJurusanModal();
    }

});

</script>

</body>
</html>
