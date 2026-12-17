
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function columnExists($conn, $table, $column) {
    $column = mysqli_real_escape_string($conn, $column);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $result && mysqli_num_rows($result) > 0;
}

function getFirstExistingColumn($conn, $table, $columns) {
    foreach ($columns as $column) {
        if (columnExists($conn, $table, $column)) {
            return $column;
        }
    }
    return null;
}

$nama_col = getFirstExistingColumn($conn, "pesan", ["nama", "name", "pengirim"]);
$email_col = getFirstExistingColumn($conn, "pesan", ["email"]);
$pesan_col = getFirstExistingColumn($conn, "pesan", ["pesan", "isi", "message", "pesan_pengirim"]);
$tanggal_col = getFirstExistingColumn($conn, "pesan", ["tanggal", "created_at", "tgl", "waktu"]);

$balasan_col = columnExists($conn, "pesan", "balasan") ? "balasan" : null;
$kode_col = columnExists($conn, "pesan", "kode_akses") ? "kode_akses" : null;
$tanggal_balasan_col = columnExists($conn, "pesan", "tanggal_balasan") ? "tanggal_balasan" : null;

if (empty($_SESSION["pesan_csrf"])) {
    $_SESSION["pesan_csrf"] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION["pesan_csrf"];
$notifikasi = "";
$jenis_notifikasi = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($csrf, $token)) {
        $notifikasi = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenis_notifikasi = "error";
    } else {

        $aksi = $_POST["aksi"] ?? "";
        $id = (int)($_POST["id"] ?? 0);

        if ($id <= 0) {
            $notifikasi = "Data pesan tidak valid.";
            $jenis_notifikasi = "error";
        }

        elseif ($aksi === "edit") {

            if (!$pesan_col) {
                $notifikasi = "Kolom isi pesan tidak ditemukan.";
                $jenis_notifikasi = "error";
            } else {

                $isi_baru = trim($_POST["isi_pesan"] ?? "");

                if ($isi_baru === "") {
                    $notifikasi = "Isi pesan tidak boleh kosong.";
                    $jenis_notifikasi = "error";
                } else {

                    $sql = "UPDATE pesan SET `$pesan_col` = ? WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);

                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, "si", $isi_baru, $id);

                        if (mysqli_stmt_execute($stmt)) {
                            $notifikasi = "Pesan berhasil diperbarui.";
                        } else {
                            $notifikasi = "Gagal memperbarui pesan.";
                            $jenis_notifikasi = "error";
                        }

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }

        elseif ($aksi === "balas") {

            if (!$balasan_col || !$kode_col || !$tanggal_balasan_col) {
                $notifikasi = "Kolom balasan belum tersedia.";
                $jenis_notifikasi = "error";
            } else {

                $isi_balasan = trim($_POST["balasan"] ?? "");

                if ($isi_balasan === "") {
                    $notifikasi = "Balasan tidak boleh kosong.";
                    $jenis_notifikasi = "error";
                } else {

                    $stmt_kode = mysqli_prepare(
                        $conn,
                        "SELECT kode_akses FROM pesan WHERE id = ? LIMIT 1"
                    );

                    $kode_akses = "";

                    if ($stmt_kode) {
                        mysqli_stmt_bind_param($stmt_kode, "i", $id);
                        mysqli_stmt_execute($stmt_kode);
                        $hasil_kode = mysqli_stmt_get_result($stmt_kode);
                        $data_kode = mysqli_fetch_assoc($hasil_kode);
                        $kode_akses = $data_kode["kode_akses"] ?? "";
                        mysqli_stmt_close($stmt_kode);
                    }

                    if (empty($kode_akses)) {
                        $kode_akses = strtoupper(bin2hex(random_bytes(5)));
                    }

                    $sql = "UPDATE pesan
                            SET balasan = ?,
                                kode_akses = ?,
                                tanggal_balasan = NOW()
                            WHERE id = ?";

                    $stmt = mysqli_prepare($conn, $sql);

                    if ($stmt) {
                        mysqli_stmt_bind_param(
                            $stmt,
                            "ssi",
                            $isi_balasan,
                            $kode_akses,
                            $id
                        );

                        if (mysqli_stmt_execute($stmt)) {
                            $notifikasi = "Balasan berhasil disimpan. Kode akses: " . $kode_akses;
                        } else {
                            $notifikasi = "Gagal menyimpan balasan.";
                            $jenis_notifikasi = "error";
                        }

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }

        elseif ($aksi === "hapus") {

            $stmt = mysqli_prepare($conn, "DELETE FROM pesan WHERE id = ?");

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $id);

                if (mysqli_stmt_execute($stmt)) {
                    $notifikasi = "Pesan berhasil dihapus.";
                } else {
                    $notifikasi = "Gagal menghapus pesan.";
                    $jenis_notifikasi = "error";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}

$order = $tanggal_col
    ? " ORDER BY `$tanggal_col` DESC, id DESC"
    : " ORDER BY id DESC";

$query = mysqli_query($conn, "SELECT * FROM pesan$order");

$total_pesan = $query ? mysqli_num_rows($query) : 0;
$total_dibalas = 0;
$total_belum = 0;

if ($query) {
    while ($data_stat = mysqli_fetch_assoc($query)) {
        if (!empty($balasan_col ? ($data_stat[$balasan_col] ?? "") : "")) {
            $total_dibalas++;
        } else {
            $total_belum++;
        }
    }

    mysqli_data_seek($query, 0);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesan Masuk - Admin SMK ISFI</title>

<link rel="stylesheet" href="../assets/css/admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
/* ==========================================
   PESAN ADMIN - SOFT BLUE AESTHETIC
========================================== */

.message-page {
    width:100%;
    font-family:inherit;
    color:#24364b;
}

.message-page * {
    box-sizing:border-box;
}

/* HEADER */

.message-header {
    position:relative;
    overflow:hidden;
    padding:30px;
    margin-bottom:24px;
    border-radius:24px;
    background:linear-gradient(135deg,#ffffff 0%,#f0f7ff 100%);
    border:1px solid #e0ebf8;
    box-shadow:0 10px 30px rgba(42,91,135,.05);
}

.message-header::after {
    content:"";
    position:absolute;
    width:190px;
    height:190px;
    right:-55px;
    top:-85px;
    border-radius:50%;
    background:rgba(100,173,235,.10);
}

.header-content {
    position:relative;
    z-index:1;
    display:flex;
    align-items:center;
    gap:18px;
}

.header-icon {
    width:62px;
    height:62px;
    border-radius:20px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,#4b9df8,#2874e8);
    color:white;
    font-size:24px;
    box-shadow:0 10px 22px rgba(47,125,231,.2);
    flex-shrink:0;
}

.message-header h1 {
    margin:0 0 7px;
    color:#183754;
    font-size:29px;
    font-weight:800;
    letter-spacing:-.5px;
}

.message-header p {
    margin:0;
    color:#7790aa;
    font-size:13px;
    line-height:1.7;
}

/* STATISTIK */

.message-stats {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:18px;
    margin-bottom:25px;
}

.stat-card {
    position:relative;
    overflow:hidden;
    display:flex;
    align-items:center;
    gap:17px;
    padding:24px;
    background:#fff;
    border:1px solid #e4edf7;
    border-radius:21px;
    box-shadow:0 8px 25px rgba(38,82,122,.04);
    transition:.25s ease;
}

.stat-card:hover {
    transform:translateY(-3px);
    box-shadow:0 12px 28px rgba(38,82,122,.08);
}

.stat-card::after {
    content:"";
    position:absolute;
    width:95px;
    height:95px;
    right:-35px;
    bottom:-45px;
    background:#f0f7ff;
    border-radius:50%;
}

.stat-icon {
    width:55px;
    height:55px;
    border-radius:17px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:21px;
    flex-shrink:0;
}

.stat-icon.blue {
    color:#2878e8;
    background:#eaf3ff;
}

.stat-icon.green {
    color:#1eaa79;
    background:#e9fbf3;
}

.stat-icon.orange {
    color:#e9a14a;
    background:#fff5e9;
}

.stat-info {
    position:relative;
    z-index:1;
}

.stat-card h3 {
    margin:0;
    font-size:29px;
    font-weight:800;
    color:#183754;
    line-height:1.2;
}

.stat-card p {
    margin:5px 0 0;
    font-size:12px;
    color:#8398ae;
}

/* SECTION */

.message-section {
    padding:25px;
    background:#fff;
    border:1px solid #e4edf7;
    border-radius:24px;
    box-shadow:0 10px 28px rgba(38,82,122,.04);
}

.section-heading {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
    margin-bottom:22px;
}

.section-heading h2 {
    margin:0;
    font-size:21px;
    font-weight:800;
    color:#183754;
}

.section-heading p {
    margin:6px 0 0;
    color:#8ba0b5;
    font-size:12px;
}

.section-label {
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:10px 14px;
    background:#f0f7ff;
    border-radius:12px;
    color:#4387d8;
    font-size:12px;
    font-weight:700;
}

/* ALERT */

.message-alert {
    padding:15px 18px;
    margin-bottom:20px;
    border-radius:14px;
    font-size:13px;
    line-height:1.7;
}

.message-alert.success {
    background:#ecfdf5;
    border:1px solid #b6ead2;
    color:#16825a;
}

.message-alert.error {
    background:#fff1f2;
    border:1px solid #fecdd3;
    color:#c03546;
}

/* SEARCH */

.message-toolbar {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin-bottom:20px;
}

.message-search {
    width:100%;
    max-width:360px;
    position:relative;
}

.message-search i {
    position:absolute;
    left:15px;
    top:50%;
    transform:translateY(-50%);
    color:#8ca5bf;
}

.message-search input {
    width:100%;
    padding:12px 15px 12px 42px;
    background:#f8fbff;
    border:1px solid #e5edf6;
    border-radius:13px;
    outline:none;
    font-size:12px;
    color:#334155;
    transition:.2s;
}

.message-search input:focus {
    border-color:#8bbcff;
    background:white;
    box-shadow:0 0 0 3px rgba(67,135,216,.08);
}

/* LIST */

.message-list {
    display:flex;
    flex-direction:column;
    gap:18px;
}

.message-card {
    padding:22px;
    border:1px solid #e6edf5;
    border-radius:20px;
    background:linear-gradient(180deg,#fff,#fcfdff);
    transition:.25s ease;
}

.message-card:hover {
    border-color:#c9def8;
    box-shadow:0 10px 25px rgba(44,105,173,.06);
}

/* SENDER */

.message-top {
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:15px;
}

.sender {
    display:flex;
    align-items:center;
    gap:14px;
    min-width:0;
}

.avatar {
    width:53px;
    height:53px;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
    border-radius:18px;
    background:linear-gradient(135deg,#5ca9f9,#347ce9);
    color:white;
    font-size:20px;
    font-weight:800;
    box-shadow:0 6px 14px rgba(52,124,233,.17);
}

.sender h3 {
    margin:0 0 5px;
    color:#243b53;
    font-size:15px;
    font-weight:800;
    overflow-wrap:anywhere;
}

.sender p {
    margin:0;
    color:#8ba0b5;
    font-size:12px;
    overflow-wrap:anywhere;
}

.date {
    display:inline-flex;
    align-items:center;
    gap:7px;
    padding:9px 12px;
    background:#f4f8fc;
    border:1px solid #edf2f7;
    border-radius:30px;
    color:#8096ad;
    font-size:10px;
    white-space:nowrap;
}

.status-badge {
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:7px 11px;
    border-radius:30px;
    font-size:10px;
    font-weight:700;
    margin-top:10px;
}

.status-badge.replied {
    background:#eafaf3;
    color:#21966c;
}

.status-badge.pending {
    background:#fff5e9;
    color:#d18b34;
}

/* MESSAGE CONTENT */

.message-content {
    margin:20px 0 0 67px;
    padding:17px 19px;
    background:#f8fbff;
    border:1px solid #edf2f8;
    border-radius:16px;
    color:#536980;
    font-size:13px;
    line-height:1.9;
    overflow-wrap:anywhere;
}

/* REPLY */

.reply-display {
    margin:15px 0 0 67px;
    padding:17px 19px;
    border-radius:16px;
    background:linear-gradient(135deg,#f0f7ff,#f7fbff);
    border:1px solid #dceafd;
}

.reply-display strong {
    display:flex;
    align-items:center;
    gap:8px;
    margin-bottom:10px;
    color:#4386d7;
    font-size:12px;
}

.reply-display p {
    margin:0;
    color:#526c85;
    font-size:13px;
    line-height:1.8;
    white-space:pre-wrap;
    overflow-wrap:anywhere;
}

.access-code {
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    gap:7px;
    margin-top:13px;
    padding-top:12px;
    border-top:1px dashed #d1e3f8;
    color:#71869c;
    font-size:11px;
}

.access-code b {
    color:#2677db;
    background:#e6f1ff;
    padding:6px 10px;
    border-radius:8px;
    letter-spacing:1.5px;
}

/* ACTIONS */

.message-actions {
    display:flex;
    flex-wrap:wrap;
    gap:9px;
    margin:18px 0 0 67px;
}

.action-btn {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:10px 14px;
    border:1px solid transparent;
    border-radius:11px;
    cursor:pointer;
    font-size:11px;
    font-weight:700;
    transition:.2s ease;
    text-decoration:none;
    font-family:inherit;
}

.action-btn:hover {
    transform:translateY(-2px);
}

.btn-edit {
    background:#fff7ed;
    color:#d97706;
    border-color:#ffead1;
}

.btn-edit:hover {
    background:#ffedd5;
}

.btn-reply {
    background:#eff6ff;
    color:#3479df;
    border-color:#dbeafe;
}

.btn-reply:hover {
    background:#dbeafe;
}

.btn-delete {
    background:#fff1f2;
    color:#e04d5b;
    border-color:#ffe0e3;
}

.btn-delete:hover {
    background:#ffe4e6;
}

/* FORMS */

.edit-form,
.reply-form {
    display:none;
    margin:18px 0 0 67px;
    padding:20px;
    border-radius:17px;
    background:#f8fbff;
    border:1px solid #e3edf8;
    animation:formShow .25s ease;
}

.edit-form.show,
.reply-form.show {
    display:block;
}

@keyframes formShow {
    from {
        opacity:0;
        transform:translateY(5px);
    }
    to {
        opacity:1;
        transform:translateY(0);
    }
}

.form-label {
    display:block;
    margin-bottom:10px;
    color:#35516b;
    font-size:12px;
    font-weight:800;
}

.message-input {
    display:block;
    width:100%;
    min-height:125px;
    padding:15px;
    background:#fff;
    border:1px solid #dce7f2;
    border-radius:13px;
    outline:none;
    resize:vertical;
    font-family:inherit;
    font-size:13px;
    color:#41576d;
    line-height:1.8;
    transition:.2s;
}

.message-input:focus {
    border-color:#8bbcff;
    box-shadow:0 0 0 4px rgba(59,130,246,.08);
}

.form-submit {
    display:inline-flex;
    align-items:center;
    gap:8px;
    margin-top:13px;
    padding:12px 17px;
    border:0;
    border-radius:12px;
    background:linear-gradient(135deg,#438df2,#2369db);
    color:white;
    font-size:12px;
    font-weight:800;
    cursor:pointer;
    box-shadow:0 6px 15px rgba(35,105,219,.15);
    transition:.2s;
}

.form-submit:hover {
    transform:translateY(-2px);
    box-shadow:0 8px 20px rgba(35,105,219,.2);
}

/* EMPTY */

.empty-state {
    padding:65px 20px;
    text-align:center;
    border:1px dashed #dce8f5;
    border-radius:20px;
    background:#fafdff;
}

.empty-state i {
    display:flex;
    align-items:center;
    justify-content:center;
    width:75px;
    height:75px;
    margin:0 auto 18px;
    border-radius:24px;
    background:#edf5ff;
    color:#72a9e8;
    font-size:30px;
}

.empty-state h3 {
    margin:0 0 9px;
    color:#35516b;
    font-size:18px;
}

.empty-state p {
    margin:0;
    color:#91a4b8;
    font-size:13px;
}

/* RESPONSIVE */

@media(max-width:1000px) {
    .message-stats {
        grid-template-columns:repeat(2,minmax(0,1fr));
    }

    .message-stats .stat-card:last-child {
        grid-column:1/-1;
    }
}

@media(max-width:700px) {
    .message-stats {
        grid-template-columns:1fr;
    }

    .message-stats .stat-card:last-child {
        grid-column:auto;
    }

    .message-header {
        padding:22px;
    }

    .header-content {
        align-items:flex-start;
    }

    .header-icon {
        width:50px;
        height:50px;
        border-radius:16px;
        font-size:20px;
    }

    .message-header h1 {
        font-size:23px;
    }

    .message-section {
        padding:16px;
    }

    .section-heading {
        flex-direction:column;
        align-items:flex-start;
    }

    .message-top {
        flex-direction:column;
    }

    .date {
        align-self:flex-start;
    }

    .message-content,
    .reply-display,
    .message-actions,
    .edit-form,
    .reply-form {
        margin-left:0;
    }

    .message-card {
        padding:16px;
    }

    .message-toolbar {
        flex-direction:column;
        align-items:stretch;
    }

    .message-search {
        max-width:none;
    }
}

@media(max-width:450px) {
    .sender {
        align-items:flex-start;
    }

    .avatar {
        width:45px;
        height:45px;
        border-radius:15px;
    }

    .message-actions {
        flex-direction:column;
    }

    .message-actions .action-btn {
        width:100%;
    }

    .message-actions form {
        width:100%;
    }

    .message-actions form button {
        width:100%;
    }
}
</style>

<link rel="stylesheet" href="../assets/css/admin_7_fitur_aesthetic.css">
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="admin-main">
<div class="admin-container message-page">

    <!-- HEADER -->
    <div class="message-header">
        <div class="header-content">
            <div class="header-icon">
                <i class="fa-solid fa-envelope"></i>
            </div>

            <div>
                <h1>Pesan Masuk</h1>
                <p>Kelola pesan, tanggapan, dan komunikasi dari pengunjung website SMK ISFI Banjarmasin.</p>
            </div>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="message-stats">

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fa-solid fa-comments"></i>
            </div>
            <div class="stat-info">
                <h3><?= $total_pesan; ?></h3>
                <p>Total Pesan Masuk</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fa-solid fa-reply-all"></i>
            </div>
            <div class="stat-info">
                <h3><?= $total_dibalas; ?></h3>
                <p>Pesan Telah Dibalas</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fa-solid fa-envelope-open"></i>
            </div>
            <div class="stat-info">
                <h3><?= $total_belum; ?></h3>
                <p>Pesan Belum Dibalas</p>
            </div>
        </div>

    </div>

    <!-- SECTION -->
    <section class="message-section">

        <div class="section-heading">
            <div>
                <h2><i class="fa-solid fa-inbox" style="color:#438df2;margin-right:8px;"></i> Daftar Pesan Pengunjung</h2>
                <p>Kelola komunikasi dari pengunjung website. Pesan terbaru berada di urutan teratas.</p>
            </div>

            <div class="section-label">
                <i class="fa-solid fa-message"></i>
                <?= $total_pesan; ?> Pesan
            </div>
        </div>

        <?php if ($notifikasi !== ""): ?>
            <div class="message-alert <?= e($jenis_notifikasi); ?>">
                <i class="fa-solid <?= $jenis_notifikasi === "success" ? "fa-circle-check" : "fa-circle-exclamation"; ?>"></i>
                <?= e($notifikasi); ?>
            </div>
        <?php endif; ?>

        <?php if (!$balasan_col || !$kode_col || !$tanggal_balasan_col): ?>
            <div class="message-alert error">
                <i class="fa-solid fa-triangle-exclamation"></i>
                Kolom balasan belum lengkap. Pastikan kolom <b>balasan</b>, <b>kode_akses</b>, dan <b>tanggal_balasan</b> sudah ditambahkan ke tabel pesan.
            </div>
        <?php endif; ?>

        <?php if (!$query): ?>

            <div class="message-alert error">
                Gagal mengambil data pesan: <?= e(mysqli_error($conn)); ?>
            </div>

        <?php elseif ($total_pesan > 0): ?>

            <div class="message-toolbar">
                <div class="message-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input
                        type="text"
                        id="searchMessage"
                        placeholder="Cari nama, email, atau isi pesan...">
                </div>
            </div>

            <div class="message-list" id="messageList">

                <?php while ($row = mysqli_fetch_assoc($query)): ?>

                    <?php
                    $id = (int)($row["id"] ?? 0);
                    $nama = $nama_col ? ($row[$nama_col] ?? "Pengunjung") : "Pengunjung";
                    $email = $email_col ? ($row[$email_col] ?? "") : "";
                    $isi = $pesan_col ? ($row[$pesan_col] ?? "") : "";
                    $tanggal = $tanggal_col ? ($row[$tanggal_col] ?? "") : "";
                    $balasan = $balasan_col ? ($row[$balasan_col] ?? "") : "";
                    $kode = $kode_col ? ($row[$kode_col] ?? "") : "";

                    $initial = strtoupper(substr(trim($nama ?: "P"), 0, 1));
                    $tanggal_tampil = "-";

                    if (!empty($tanggal)) {
                        $time = strtotime($tanggal);
                        $tanggal_tampil = $time !== false
                            ? date("d M Y • H:i", $time)
                            : $tanggal;
                    }
                    ?>

                    <article class="message-card">

                        <div class="message-top">

                            <div class="sender">
                                <div class="avatar">
                                    <?= e($initial); ?>
                                </div>

                                <div>
                                    <h3><?= e($nama); ?></h3>
                                    <p><?= e($email ?: "Pengunjung website"); ?></p>

                                    <?php if (!empty($balasan)): ?>
                                        <span class="status-badge replied">
                                            <i class="fa-solid fa-circle-check"></i>
                                            Sudah Dibalas
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge pending">
                                            <i class="fa-solid fa-clock"></i>
                                            Menunggu Balasan
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="date">
                                <i class="fa-regular fa-clock"></i>
                                <?= e($tanggal_tampil); ?>
                            </div>

                        </div>

                        <div class="message-content">
                            <?= nl2br(e($isi)); ?>
                        </div>

                        <?php if (!empty($balasan)): ?>
                            <div class="reply-display">
                                <strong>
                                    <i class="fa-solid fa-reply"></i>
                                    Balasan Admin
                                </strong>

                                <p><?= e($balasan); ?></p>

                                <?php if (!empty($kode)): ?>
                                    <div class="access-code">
                                        <i class="fa-solid fa-key"></i>
                                        Kode akses pengunjung:
                                        <b><?= e($kode); ?></b>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="message-actions">

                            <button
                                type="button"
                                class="action-btn btn-edit"
                                onclick="toggleForm('edit-<?= $id; ?>')">
                                <i class="fa-solid fa-pen-to-square"></i>
                                Edit Pesan
                            </button>

                            <button
                                type="button"
                                class="action-btn btn-reply"
                                onclick="toggleForm('reply-<?= $id; ?>')">
                                <i class="fa-solid fa-reply"></i>
                                <?= !empty($balasan) ? "Edit Balasan" : "Balas Pesan"; ?>
                            </button>

                            <form method="POST"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus pesan ini?');">

                                <input type="hidden" name="csrf_token" value="<?= e($csrf); ?>">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= $id; ?>">

                                <button type="submit" class="action-btn btn-delete">
                                    <i class="fa-solid fa-trash-can"></i>
                                    Hapus
                                </button>
                            </form>

                        </div>

                        <!-- EDIT PESAN -->
                        <form method="POST" class="edit-form" id="edit-<?= $id; ?>">

                            <input type="hidden" name="csrf_token" value="<?= e($csrf); ?>">
                            <input type="hidden" name="aksi" value="edit">
                            <input type="hidden" name="id" value="<?= $id; ?>">

                            <label class="form-label">
                                <i class="fa-solid fa-pen"></i>
                                Edit isi pesan pengunjung
                            </label>

                            <textarea
                                class="message-input"
                                name="isi_pesan"
                                required><?= e($isi); ?></textarea>

                            <button type="submit" class="form-submit">
                                <i class="fa-solid fa-floppy-disk"></i>
                                Simpan Perubahan
                            </button>

                        </form>

                        <!-- BALAS PESAN -->
                        <form method="POST" class="reply-form" id="reply-<?= $id; ?>">

                            <input type="hidden" name="csrf_token" value="<?= e($csrf); ?>">
                            <input type="hidden" name="aksi" value="balas">
                            <input type="hidden" name="id" value="<?= $id; ?>">

                            <label class="form-label">
                                <i class="fa-solid fa-reply"></i>
                                Tulis balasan untuk <?= e($nama); ?>
                            </label>

                            <textarea
                                class="message-input"
                                name="balasan"
                                placeholder="Tuliskan balasan admin di sini..."
                                required><?= e($balasan); ?></textarea>

                            <button type="submit" class="form-submit">
                                <i class="fa-solid fa-paper-plane"></i>
                                Simpan Balasan
                            </button>

                        </form>

                    </article>

                <?php endwhile; ?>

            </div>

            <div class="empty-state" id="searchEmpty" style="display:none;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <h3>Pesan Tidak Ditemukan</h3>
                <p>Coba gunakan kata kunci yang berbeda.</p>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <i class="fa-regular fa-envelope-open"></i>
                <h3>Belum Ada Pesan</h3>
                <p>Pesan yang dikirim pengunjung akan muncul di sini.</p>
            </div>

        <?php endif; ?>

    </section>

</div>
</main>

<script>
function toggleForm(id) {
    const form = document.getElementById(id);

    if (!form) return;

    form.classList.toggle("show");

    if (form.classList.contains("show")) {
        form.scrollIntoView({
            behavior:"smooth",
            block:"nearest"
        });
    }
}

/* PENCARIAN PESAN */
const searchInput = document.getElementById("searchMessage");
const messageCards = document.querySelectorAll(".message-card");
const searchEmpty = document.getElementById("searchEmpty");

if (searchInput) {
    searchInput.addEventListener("input", function() {

        const keyword = this.value.toLowerCase().trim();
        let visible = 0;

        messageCards.forEach(card => {
            const text = card.textContent.toLowerCase();
            const match = text.includes(keyword);

            card.style.display = match ? "" : "none";

            if (match) visible++;
        });

        if (searchEmpty) {
            searchEmpty.style.display =
                visible === 0 ? "block" : "none";
        }
    });
}
</script>

</body>
</html>
