
<?php
session_start();
include "../config/database.php";

/* =========================
   CEK LOGIN
========================= */
if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

/* =========================
   KONFIGURASI
========================= */
$upload_dir = "../assets/images/";

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

/* =========================
   HELPER
========================= */
function e($text) {
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

function uploadGalleryImage($file, $upload_dir) {
    if (!isset($file) || $file["error"] !== UPLOAD_ERR_OK) {
        return "";
    }

    $allowed = ["jpg", "jpeg", "png", "webp"];
    $extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    if (!in_array($extension, $allowed, true)) {
        return "";
    }

    if ($file["size"] > 5 * 1024 * 1024) {
        return "";
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file["tmp_name"]);

    $allowedMime = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!in_array($mime, $allowedMime, true)) {
        return "";
    }

    $filename = time() . "_" . uniqid() . "." . $extension;

    if (move_uploaded_file($file["tmp_name"], $upload_dir . $filename)) {
        return $filename;
    }

    return "";
}

/* =========================
   HAPUS DATA
========================= */
if (isset($_GET["hapus"])) {
    $id = (int) $_GET["hapus"];

    $stmt = mysqli_prepare($conn, "SELECT gambar FROM galeri WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($data) {
        $gambar = basename($data["gambar"] ?? "");

        if ($gambar && file_exists($upload_dir . $gambar)) {
            unlink($upload_dir . $gambar);
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM galeri WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: galeri.php");
    exit;
}

/* =========================
   TAMBAH DATA
========================= */
if (isset($_POST["tambah"])) {
    $judul = trim($_POST["judul"] ?? "");
    $keterangan = trim($_POST["keterangan"] ?? "");

    $gambar = uploadGalleryImage($_FILES["gambar"] ?? null, $upload_dir);

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO galeri (judul, gambar, keterangan) VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param($stmt, "sss", $judul, $gambar, $keterangan);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: galeri.php");
    exit;
}

/* =========================
   EDIT DATA
========================= */
if (isset($_POST["edit"])) {
    $id = (int) ($_POST["id"] ?? 0);
    $judul = trim($_POST["judul"] ?? "");
    $keterangan = trim($_POST["keterangan"] ?? "");

    $stmt = mysqli_prepare($conn, "SELECT gambar FROM galeri WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($data) {
        $gambar = $data["gambar"] ?? "";

        $gambarBaru = uploadGalleryImage($_FILES["gambar"] ?? null, $upload_dir);

        if ($gambarBaru !== "") {
            $oldFile = $upload_dir . basename($gambar);

            if ($gambar && file_exists($oldFile)) {
                unlink($oldFile);
            }

            $gambar = $gambarBaru;
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE galeri SET judul = ?, gambar = ?, keterangan = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "sssi", $judul, $gambar, $keterangan, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: galeri.php");
    exit;
}

/* =========================
   DATA GALERI
========================= */
$query = mysqli_query($conn, "SELECT * FROM galeri ORDER BY id DESC");
$total_galeri = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Galeri Sekolah | Admin SMK ISFI</title>

<link rel="stylesheet" href="../assets/css/admin.css">

<style>
/* =========================
   GENERAL
========================= */
.gallery-page {
    color: #244d6b;
}

.gallery-page .admin-container {
    width: 100%;
    max-width: 1500px;
    margin: auto;
    padding: 25px 30px;
    box-sizing: border-box;
}

.gallery-page h1,
.gallery-page h2,
.gallery-page h3,
.gallery-page p {
    margin-top: 0;
}

.gallery-page button,
.gallery-page input,
.gallery-page textarea {
    font-family: inherit;
}

/* =========================
   TOPBAR
========================= */
.gallery-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
}

.gallery-topbar h1 {
    color: #15518b;
    font-size: 23px;
    margin-bottom: 6px;
    font-weight: 800;
}

.gallery-topbar p {
    color: #829db2;
    font-size: 12px;
    margin-bottom: 0;
}

.gallery-admin-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 13px;
    background: #fff;
    border: 1px solid #e3edf5;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(35, 87, 125, .05);
}

.gallery-admin-avatar {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    background: #e8f4ff;
    font-size: 19px;
}

.gallery-admin-profile strong {
    display: block;
    color: #315d7d;
    font-size: 11px;
}

.gallery-admin-profile span {
    color: #94a9ba;
    font-size: 9px;
}

/* =========================
   HERO
========================= */
.gallery-hero {
    position: relative;
    min-height: 155px;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: space-between;
    overflow: hidden;
    padding: 27px 32px;
    margin-bottom: 30px;
    border: 1px solid #dcecf8;
    border-radius: 19px;
    background: linear-gradient(115deg, #e5f4ff, #f4faff 65%, #eaf6ff);
}

.gallery-hero-content {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 18px;
}

.gallery-hero-icon {
    width: 58px;
    height: 58px;
    display: grid;
    place-items: center;
    border-radius: 17px;
    background: #fff;
    box-shadow: 0 6px 20px rgba(61, 137, 187, .10);
    font-size: 27px;
}

.gallery-label {
    display: block;
    margin-bottom: 8px;
    color: #68a2c5;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.gallery-hero h2 {
    color: #22567d;
    font-size: 21px;
    margin-bottom: 7px;
}

.gallery-hero p {
    color: #7695ac;
    font-size: 12px;
    margin-bottom: 0;
}

.gallery-hero-decoration {
    position: absolute;
    right: 55px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 105px;
    opacity: .10;
    pointer-events: none;
}

/* =========================
   SECTION HEADER
========================= */
.gallery-section-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 19px;
}

.gallery-section-header h2 {
    color: #234f73;
    font-size: 19px;
    margin-bottom: 0;
}

.gallery-section-header .gallery-label {
    margin-bottom: 7px;
}

.gallery-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.gallery-total {
    padding: 9px 13px;
    border-radius: 9px;
    background: #e9f5ff;
    color: #377fae;
    font-size: 11px;
    font-weight: 700;
}

.gallery-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 15px;
    border: 0;
    border-radius: 9px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: .25s ease;
}

.gallery-btn:hover {
    transform: translateY(-2px);
}

.gallery-refresh {
    color: #527b99;
    background: #fff;
    border: 1px solid #dceaf4;
}

.gallery-add {
    color: #fff;
    background: linear-gradient(135deg, #2778e8, #50a6f6);
    box-shadow: 0 5px 13px rgba(48, 131, 220, .17);
}

/* =========================
   GRID
========================= */
.gallery-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.gallery-card {
    min-width: 0;
    overflow: hidden;
    border: 1px solid #e1edf5;
    border-radius: 17px;
    background: #fff;
    box-shadow: 0 5px 20px rgba(48, 91, 122, .045);
    transition: .3s ease;
}

.gallery-card:hover {
    transform: translateY(-5px);
    border-color: #cde5f5;
    box-shadow: 0 14px 30px rgba(42, 102, 147, .11);
}

/* =========================
   IMAGE
========================= */
.gallery-image {
    height: 210px;
    position: relative;
    overflow: hidden;
    background: #edf6fc;
}

.gallery-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .5s ease;
}

.gallery-card:hover .gallery-image img {
    transform: scale(1.055);
}

.gallery-image-placeholder {
    display: grid;
    width: 100%;
    height: 100%;
    place-items: center;
    color: #9bbbd0;
    font-size: 45px;
}

/* =========================
   IMAGE OVERLAY
========================= */
.gallery-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(25, 69, 100, .35);
    opacity: 0;
    transition: .25s ease;
}

.gallery-card:hover .gallery-overlay {
    opacity: 1;
}

.gallery-view-btn {
    padding: 10px 16px;
    border: 0;
    border-radius: 9px;
    background: #fff;
    color: #326d98;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.gallery-card-actions {
    position: absolute;
    top: 11px;
    right: 11px;
    display: flex;
    gap: 7px;
}

.gallery-action {
    width: 33px;
    height: 33px;
    display: grid;
    place-items: center;
    border: 1px solid rgba(255,255,255,.8);
    border-radius: 9px;
    background: rgba(255,255,255,.94);
    text-decoration: none;
    cursor: pointer;
    font-size: 13px;
    transition: .2s ease;
}

.gallery-action:hover {
    transform: translateY(-2px);
}

.gallery-action.edit {
    color: #3987c5;
}

.gallery-action.delete {
    color: #e66a79;
}

/* =========================
   CARD CONTENT
========================= */
.gallery-card-content {
    padding: 16px 17px 18px;
}

.gallery-card-content h3 {
    color: #315e7e;
    font-size: 13px;
    line-height: 1.5;
    margin-bottom: 8px;
    overflow-wrap: anywhere;
}

.gallery-card-content p {
    color: #8299ab;
    font-size: 10px;
    line-height: 1.7;
    margin-bottom: 0;
    overflow-wrap: anywhere;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.gallery-no-caption {
    font-style: italic;
    color: #a9b9c5 !important;
}

/* =========================
   EMPTY STATE
========================= */
.gallery-empty {
    padding: 55px 20px;
    text-align: center;
    border: 1px dashed #cbdfea;
    border-radius: 17px;
    background: #fff;
}

.gallery-empty-icon {
    width: 65px;
    height: 65px;
    display: grid;
    place-items: center;
    margin: 0 auto 15px;
    border-radius: 20px;
    background: #edf7ff;
    font-size: 30px;
}

.gallery-empty h3 {
    color: #376887;
    font-size: 15px;
    margin-bottom: 7px;
}

.gallery-empty p {
    color: #91a6b6;
    font-size: 11px;
    margin-bottom: 18px;
}

/* =========================
   INFO
========================= */
.gallery-info {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    padding: 17px 19px;
    margin-top: 27px;
    border: 1px solid #e0edf6;
    border-radius: 13px;
    background: #fff;
}

.gallery-info-icon {
    width: 35px;
    height: 35px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: #edf7ff;
    font-size: 17px;
}

.gallery-info strong {
    display: block;
    margin-bottom: 5px;
    color: #416e8c;
    font-size: 11px;
}

.gallery-info p {
    margin: 0;
    color: #8ba2b3;
    font-size: 10px;
    line-height: 1.7;
}

/* =========================
   FOOTER
========================= */
.gallery-footer {
    margin-top: 28px;
    padding: 17px 0 5px;
    border-top: 1px solid #dfebf3;
    color: #91a8b9;
    text-align: center;
    font-size: 10px;
}

/* =========================
   MODAL
========================= */
.gallery-modal,
.gallery-view-modal {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 18px;
}

.gallery-modal.show,
.gallery-view-modal.show {
    display: flex;
}

.gallery-modal-overlay,
.gallery-view-overlay {
    position: absolute;
    inset: 0;
    background: rgba(21, 52, 76, .55);
    backdrop-filter: blur(4px);
}

.gallery-modal-box {
    position: relative;
    z-index: 2;
    width: min(560px, 100%);
    max-height: 92vh;
    overflow-y: auto;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 20px 60px rgba(0,0,0,.16);
    animation: galleryAppear .25s ease;
}

@keyframes galleryAppear {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.gallery-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 21px 23px;
    border-bottom: 1px solid #edf2f6;
}

.gallery-modal-header h2 {
    margin: 0;
    color: #315f81;
    font-size: 18px;
}

.modal-close {
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 9px;
    background: #eff6fb;
    color: #64869e;
    font-size: 22px;
    cursor: pointer;
}

.gallery-form-body {
    padding: 22px 23px;
}

.gallery-form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 17px;
}

.gallery-form-group label {
    color: #54758e;
    font-size: 11px;
    font-weight: 700;
}

.gallery-form-group input,
.gallery-form-group textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 12px;
    border: 1px solid #dce9f2;
    border-radius: 9px;
    outline: none;
    background: #fbfdff;
    color: #456780;
    font-size: 12px;
}

.gallery-form-group input:focus,
.gallery-form-group textarea:focus {
    border-color: #73b2e4;
    box-shadow: 0 0 0 3px rgba(80, 157, 218, .10);
}

.gallery-form-group textarea {
    resize: vertical;
}

.gallery-form-group small {
    color: #95aabb;
    font-size: 10px;
}

.gallery-preview {
    height: 180px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 1px dashed #cadde9;
    border-radius: 12px;
    background: #f7fbfe;
    color: #94aabd;
    font-size: 11px;
}

.gallery-preview img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.gallery-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 9px;
    padding: 17px 23px;
    border-top: 1px solid #edf2f6;
}

.modal-cancel,
.modal-submit {
    padding: 11px 17px;
    border-radius: 9px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.modal-cancel {
    border: 1px solid #dce8f0;
    background: #fff;
    color: #718ba0;
}

.modal-submit {
    border: 0;
    background: #3185df;
    color: #fff;
}

/* =========================
   VIEW MODAL
========================= */
.gallery-view-box {
    position: relative;
    z-index: 2;
    width: min(850px, 100%);
    max-height: 90vh;
    overflow: hidden;
    border-radius: 17px;
    background: #fff;
}

.gallery-view-box img {
    width: 100%;
    max-height: 65vh;
    display: block;
    object-fit: contain;
    background: #eef4f8;
}

.gallery-view-close {
    position: absolute;
    z-index: 3;
    top: 12px;
    right: 12px;
    width: 37px;
    height: 37px;
    border: 0;
    border-radius: 10px;
    background: #fff;
    color: #53738c;
    font-size: 23px;
    cursor: pointer;
}

.gallery-view-caption {
    padding: 17px 20px;
}

.gallery-view-caption h3 {
    color: #315d7d;
    font-size: 15px;
    margin-bottom: 7px;
}

.gallery-view-caption p {
    color: #879eaf;
    font-size: 11px;
    line-height: 1.7;
    margin: 0;
}

/* =========================
   RESPONSIVE
========================= */
@media (max-width: 1100px) {
    .gallery-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .gallery-page .admin-container {
        padding: 20px 15px;
    }

    .gallery-topbar {
        align-items: flex-start;
    }

    .gallery-admin-profile {
        padding: 7px;
    }

    .gallery-admin-profile .gallery-admin-info {
        display: none;
    }

    .gallery-hero {
        min-height: 140px;
        padding: 22px 18px;
    }

    .gallery-hero-decoration {
        right: 15px;
        font-size: 65px;
    }

    .gallery-hero-icon {
        width: 45px;
        height: 45px;
        font-size: 22px;
    }

    .gallery-hero h2 {
        font-size: 17px;
    }

    .gallery-hero p {
        font-size: 10px;
    }

    .gallery-section-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .gallery-actions {
        width: 100%;
    }

    .gallery-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .gallery-image {
        height: 150px;
    }

    .gallery-card-content {
        padding: 12px;
    }
}

@media (max-width: 430px) {
    .gallery-grid {
        grid-template-columns: 1fr;
    }

    .gallery-image {
        height: 200px;
    }

    .gallery-hero-decoration {
        display: none;
    }

    .gallery-modal-footer {
        flex-wrap: wrap;
    }
}
</style>
</head>

<body class="admin-page gallery-page">

<?php include "sidebar.php"; ?>

<main class="admin-main">
<div class="admin-container">

    <!-- TOPBAR -->
    <div class="gallery-topbar">
        <div>
            <h1>Galeri Sekolah</h1>
            <p>Kelola dokumentasi dan foto kegiatan SMK ISFI Banjarmasin.</p>
        </div>

        <div class="gallery-admin-profile">
            <div class="gallery-admin-avatar">🖼️</div>
            <div class="gallery-admin-info">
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
    <section class="gallery-hero">
        <div class="gallery-hero-content">
            <div class="gallery-hero-icon">📸</div>
            <div>
                <span class="gallery-label">DOKUMENTASI SEKOLAH</span>
                <h2>Galeri Kegiatan</h2>
                <p>Abadikan dan kelola momen terbaik sekolah dalam satu tempat.</p>
            </div>
        </div>
        <div class="gallery-hero-decoration">📷</div>
    </section>

    <!-- HEADER -->
    <div class="gallery-section-header">
        <div>
            <span class="gallery-label">PHOTO GALLERY</span>
            <h2>Semua Dokumentasi</h2>
        </div>

        <div class="gallery-actions">
            <span class="gallery-total">
                <?= $total_galeri; ?> Foto
            </span>

            <button type="button" class="gallery-btn gallery-refresh"
                    onclick="window.location.reload();">
                ↻ Refresh
            </button>

            <button type="button" class="gallery-btn gallery-add"
                    onclick="openGalleryModal();">
                + Tambah Foto
            </button>
        </div>
    </div>

    <!-- GALLERY -->
    <?php if ($total_galeri > 0): ?>

        <div class="gallery-grid">

            <?php while ($row = mysqli_fetch_assoc($query)): ?>

                <?php
                $filename = basename($row["gambar"] ?? "");
                $imageExists = $filename !== "" && file_exists($upload_dir . $filename);
                ?>

                <article class="gallery-card">

                    <div class="gallery-image">

                        <?php if ($imageExists): ?>
                            <img
                                src="../assets/images/<?= e($filename); ?>"
                                alt="<?= e($row["judul"]); ?>"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="gallery-image-placeholder">🖼️</div>
                        <?php endif; ?>

                        <div class="gallery-overlay">
                            <button type="button"
                                    class="gallery-view-btn"
                                    onclick='viewGallery(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG | JSON_HEX_APOS |
                                        JSON_HEX_QUOT | JSON_HEX_AMP
                                    ); ?>)'>
                                👁 Lihat Foto
                            </button>
                        </div>

                        <div class="gallery-card-actions">
                            <button type="button"
                                    class="gallery-action edit"
                                    title="Edit"
                                    onclick='editGallery(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG | JSON_HEX_APOS |
                                        JSON_HEX_QUOT | JSON_HEX_AMP
                                    ); ?>)'>
                                ✏️
                            </button>

                            <a href="galeri.php?hapus=<?= (int)$row["id"]; ?>"
                               class="gallery-action delete"
                               title="Hapus"
                               onclick="return confirm('Yakin ingin menghapus foto ini?');">
                                🗑️
                            </a>
                        </div>
                    </div>

                    <div class="gallery-card-content">
                        <h3><?= e($row["judul"]); ?></h3>

                        <?php if (!empty($row["keterangan"])): ?>
                            <p><?= e($row["keterangan"]); ?></p>
                        <?php else: ?>
                            <p class="gallery-no-caption">Tidak ada keterangan.</p>
                        <?php endif; ?>
                    </div>

                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="gallery-empty">
            <div class="gallery-empty-icon">📸</div>
            <h3>Galeri Masih Kosong</h3>
            <p>Belum ada dokumentasi yang tersimpan.</p>
            <button type="button" class="gallery-btn gallery-add"
                    onclick="openGalleryModal();">
                + Tambah Foto Pertama
            </button>
        </div>

    <?php endif; ?>

    <!-- FOOTER -->
    <footer class="gallery-footer">
        © <?= date("Y"); ?> SMK ISFI Banjarmasin • Admin Panel
    </footer>

</div>
</main>

<!-- MODAL TAMBAH / EDIT -->
<div class="gallery-modal" id="galleryModal">

    <div class="gallery-modal-overlay" onclick="closeGalleryModal()"></div>

    <div class="gallery-modal-box">

        <div class="gallery-modal-header">
            <div>
                <span class="gallery-label">PHOTO GALLERY</span>
                <h2 id="galleryModalTitle">Tambah Foto</h2>
            </div>

            <button type="button" class="modal-close"
                    onclick="closeGalleryModal()">×</button>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id" id="galleryId">

            <div class="gallery-form-body">

                <div class="gallery-form-group">
                    <label>Judul Foto</label>
                    <input type="text" name="judul" id="galleryJudul"
                           placeholder="Contoh: Upacara Hari Senin" required>
                </div>

                <div class="gallery-form-group">
                    <label>Foto Dokumentasi</label>
                    <input type="file" name="gambar" id="galleryGambar"
                           accept=".jpg,.jpeg,.png,.webp">
                    <small>JPG, JPEG, PNG atau WEBP. Maksimal 5 MB.</small>
                </div>

                <div class="gallery-form-group">
                    <label>Keterangan</label>
                    <textarea name="keterangan" id="galleryKeterangan"
                              rows="4"
                              placeholder="Tambahkan keterangan foto..."></textarea>
                </div>

                <div class="gallery-preview" id="galleryPreview">
                    <span>Preview foto akan muncul di sini</span>
                </div>

            </div>

            <div class="gallery-modal-footer">

                <button type="button" class="modal-cancel"
                        onclick="closeGalleryModal()">
                    Batal
                </button>

                <button type="submit" name="tambah" id="gallerySubmitTambah"
                        class="modal-submit">
                    Simpan Foto
                </button>

                <button type="submit" name="edit" id="gallerySubmitEdit"
                        class="modal-submit" style="display:none;">
                    Simpan Perubahan
                </button>

            </div>

        </form>
    </div>
</div>

<!-- MODAL LIHAT FOTO -->
<div class="gallery-view-modal" id="galleryViewModal">

    <div class="gallery-view-overlay" onclick="closeGalleryView()"></div>

    <div class="gallery-view-box">

        <button type="button" class="gallery-view-close"
                onclick="closeGalleryView()">×</button>

        <img id="galleryViewImage" src="" alt="Foto Galeri">

        <div class="gallery-view-caption">
            <h3 id="galleryViewTitle"></h3>
            <p id="galleryViewDescription"></p>
        </div>

    </div>
</div>

<script>
/* =========================
   OPEN TAMBAH
========================= */
function openGalleryModal() {
    document.getElementById("galleryModal").classList.add("show");

    document.getElementById("galleryModalTitle").textContent = "Tambah Foto";
    document.getElementById("galleryId").value = "";
    document.getElementById("galleryJudul").value = "";
    document.getElementById("galleryKeterangan").value = "";
    document.getElementById("galleryGambar").value = "";

    document.getElementById("gallerySubmitTambah").style.display = "inline-flex";
    document.getElementById("gallerySubmitEdit").style.display = "none";

    document.getElementById("galleryPreview").innerHTML =
        "<span>Preview foto akan muncul di sini</span>";
}

/* =========================
   EDIT FOTO
========================= */
function editGallery(data) {
    document.getElementById("galleryModal").classList.add("show");

    document.getElementById("galleryModalTitle").textContent = "Edit Foto";
    document.getElementById("galleryId").value = data.id || "";
    document.getElementById("galleryJudul").value = data.judul || "";
    document.getElementById("galleryKeterangan").value = data.keterangan || "";
    document.getElementById("galleryGambar").value = "";

    document.getElementById("gallerySubmitTambah").style.display = "none";
    document.getElementById("gallerySubmitEdit").style.display = "inline-flex";

    if (data.gambar) {
        const filename = data.gambar.split("/").pop();

        document.getElementById("galleryPreview").innerHTML =
            `<img src="../assets/images/${encodeURIComponent(filename)}" alt="Preview">`;
    } else {
        document.getElementById("galleryPreview").innerHTML =
            "<span>Belum ada foto</span>";
    }
}

/* =========================
   CLOSE MODAL
========================= */
function closeGalleryModal() {
    document.getElementById("galleryModal").classList.remove("show");
}

/* =========================
   LIHAT FOTO
========================= */
function viewGallery(data) {
    const modal = document.getElementById("galleryViewModal");
    const image = document.getElementById("galleryViewImage");

    if (data.gambar) {
        const filename = data.gambar.split("/").pop();
        image.src = "../assets/images/" + encodeURIComponent(filename);
    } else {
        image.removeAttribute("src");
    }

    image.alt = data.judul || "Foto Galeri";

    document.getElementById("galleryViewTitle").textContent =
        data.judul || "Dokumentasi";

    document.getElementById("galleryViewDescription").textContent =
        data.keterangan || "Tidak ada keterangan.";

    modal.classList.add("show");
}

function closeGalleryView() {
    document.getElementById("galleryViewModal").classList.remove("show");
}

/* =========================
   PREVIEW FOTO
========================= */
document.getElementById("galleryGambar").addEventListener("change", function() {
    const file = this.files[0];

    if (!file) return;

    const allowed = ["image/jpeg", "image/png", "image/webp"];

    if (!allowed.includes(file.type)) {
        alert("Format foto harus JPG, JPEG, PNG atau WEBP.");
        this.value = "";
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert("Ukuran foto maksimal 5 MB.");
        this.value = "";
        return;
    }

    const reader = new FileReader();

    reader.onload = function(event) {
        document.getElementById("galleryPreview").innerHTML =
            `<img src="${event.target.result}" alt="Preview Foto">`;
    };

    reader.readAsDataURL(file);
});

/* =========================
   ESCAPE KEY
========================= */
document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        closeGalleryModal();
        closeGalleryView();
    }
});
</script>

</body>
</html>
