<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: ppdb.php");
    exit;
}

/* =========================
   UPDATE STATUS
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {

    $status = trim($_POST['status'] ?? '');

    $allowed_status = [
        'Draft',
        'Menunggu Verifikasi',
        'Diverifikasi',
        'Diproses',
        'Diterima',
        'Ditolak'
    ];

    if (in_array($status, $allowed_status, true)) {

        $stmt = mysqli_prepare($conn, "UPDATE ppdb SET status = ? WHERE id = ?");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "si", $status, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    header("Location: ppdb_detail.php?id=" . $id . "&status=updated");
    exit;
}

/* =========================
   AMBIL DATA
========================= */
$stmt = mysqli_prepare($conn, "SELECT * FROM ppdb WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data) {
    header("Location: ppdb.php");
    exit;
}

/* =========================
   HELPER
========================= */
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function valueField($data, $field, $default = '-')
{
    if (isset($data[$field]) && trim((string)$data[$field]) !== '') {
        return $data[$field];
    }

    return $default;
}

function fileExistsFromDatabase($file)
{
    if (empty($file)) {
        return false;
    }

    $path = "../" . ltrim($file, "/");

    return file_exists($path);
}

function fileUrl($file)
{
    if (empty($file)) {
        return '';
    }

    return "../" . ltrim($file, "/");
}

function statusClass($status)
{
    $status = strtolower(trim((string)$status));

    if ($status === 'diterima') {
        return 'status-success';
    }

    if ($status === 'ditolak' || $status === 'tidak lulus') {
        return 'status-danger';
    }

    if ($status === 'diverifikasi' || $status === 'diproses') {
        return 'status-info';
    }

    return 'status-warning';
}

/* =========================
   DATA TAMBAHAN
========================= */
$nama = valueField($data, 'nama', 'Pendaftar');
$nisn = valueField($data, 'nisn');
$status = valueField($data, 'status', 'Draft');

$initial = strtoupper(substr(trim($nama), 0, 1));

if ($initial === '') {
    $initial = '?';
}

$file_kk = valueField($data, 'file_kk', '');
$file_akta = valueField($data, 'file_akta', '');
$file_ijazah = valueField($data, 'file_ijazah', '');
$file_pas_foto = valueField($data, 'file_pas_foto', '');

$status_updated = isset($_GET['status']) && $_GET['status'] === 'updated';
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Detail PPDB | Admin SMK ISFI</title>

<link rel="stylesheet" href="../assets/css/admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

/* =========================
   DETAIL PPDB PREMIUM
========================= */

.detail-page{
    width:100%;
    color:#334155;
}

.detail-page *{
    box-sizing:border-box;
}

.detail-header{
    background:linear-gradient(135deg,#ffffff,#f0f7ff);
    border:1px solid #e1ecf9;
    border-radius:24px;
    padding:27px;
    margin-bottom:22px;
    box-shadow:0 10px 30px rgba(31,75,125,.04);
}

.detail-header-top{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:20px;
    flex-wrap:wrap;
}

.breadcrumb{
    display:flex;
    align-items:center;
    gap:8px;
    font-size:12px;
    color:#94a3b8;
    margin-bottom:12px;
}

.breadcrumb i{
    font-size:10px;
}

.breadcrumb span:last-child{
    color:#3b82f6;
    font-weight:700;
}

.detail-title{
    font-size:27px;
    font-weight:800;
    color:#172033;
    margin:0;
    letter-spacing:-.5px;
}

.detail-subtitle{
    font-size:13px;
    color:#8291a8;
    margin:8px 0 0;
    line-height:1.7;
}

.detail-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}

.back-btn,
.delete-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:11px 16px;
    border-radius:12px;
    font-size:12px;
    font-weight:700;
    text-decoration:none;
    transition:.25s;
}

.back-btn{
    background:#edf5ff;
    color:#3676c9;
    border:1px solid #dceaff;
}

.back-btn:hover{
    background:#dcecff;
    transform:translateY(-2px);
}

.delete-btn{
    background:#fff;
    color:#dc6262;
    border:1px solid #fee2e2;
}

.delete-btn:hover{
    background:#fff1f1;
    transform:translateY(-2px);
}

/* ALERT */

.success-alert{
    display:flex;
    align-items:center;
    gap:12px;
    padding:15px 18px;
    background:#ecfdf5;
    border:1px solid #bbf7d0;
    border-radius:15px;
    color:#15803d;
    font-size:13px;
    font-weight:600;
    margin-bottom:22px;
    animation:fadeIn .3s ease;
}

.success-alert i{
    width:34px;
    height:34px;
    display:grid;
    place-items:center;
    background:#d1fae5;
    border-radius:10px;
}

@keyframes fadeIn{
    from{opacity:0;transform:translateY(-5px)}
    to{opacity:1;transform:translateY(0)}
}

/* PROFILE */

.profile-card{
    position:relative;
    overflow:hidden;
    background:linear-gradient(135deg,#eaf4ff 0%,#ffffff 65%,#f5f9ff 100%);
    border:1px solid #dceafa;
    border-radius:24px;
    padding:30px;
    margin-bottom:24px;
    box-shadow:0 10px 30px rgba(31,75,125,.05);
}

.profile-card::before{
    content:"";
    position:absolute;
    width:240px;
    height:240px;
    background:rgba(59,130,246,.06);
    border-radius:50%;
    right:-80px;
    top:-120px;
}

.profile-card::after{
    content:"";
    position:absolute;
    width:150px;
    height:150px;
    background:rgba(147,197,253,.10);
    border-radius:50%;
    right:80px;
    bottom:-100px;
}

.profile-main{
    display:flex;
    align-items:center;
    gap:20px;
    position:relative;
    z-index:2;
    flex-wrap:wrap;
}

.profile-avatar{
    width:78px;
    height:78px;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
    border-radius:23px;
    background:linear-gradient(135deg,#3478f6,#74b2ff);
    color:#fff;
    font-size:30px;
    font-weight:800;
    box-shadow:0 12px 25px rgba(59,130,246,.22);
}

.profile-info{
    min-width:0;
}

.profile-name{
    font-size:25px;
    font-weight:800;
    color:#172033;
    margin-bottom:8px;
    word-break:break-word;
}

.profile-meta{
    display:flex;
    align-items:center;
    gap:8px;
    color:#71839d;
    font-size:13px;
}

.profile-meta i{
    color:#60a5fa;
}

.profile-status{
    margin-left:auto;
}

.status-pill{
    display:inline-flex;
    align-items:center;
    gap:7px;
    padding:10px 15px;
    border-radius:50px;
    font-size:12px;
    font-weight:800;
}

.status-success{
    background:#dcfce7;
    color:#15803d;
}

.status-danger{
    background:#fee2e2;
    color:#dc2626;
}

.status-warning{
    background:#fef3c7;
    color:#b45309;
}

.status-info{
    background:#dbeafe;
    color:#2563eb;
}

/* CONTENT GRID */

.detail-grid{
    display:grid;
    grid-template-columns:minmax(0,1.45fr) minmax(300px,.75fr);
    gap:22px;
    align-items:start;
}

.detail-box{
    background:#fff;
    border:1px solid #e5edf6;
    border-radius:22px;
    padding:24px;
    margin-bottom:22px;
    box-shadow:0 8px 25px rgba(15,23,42,.035);
    transition:.25s;
}

.detail-box:hover{
    box-shadow:0 12px 30px rgba(15,23,42,.055);
}

.detail-box-header{
    display:flex;
    align-items:center;
    gap:13px;
    margin-bottom:22px;
}

.section-icon{
    width:42px;
    height:42px;
    display:grid;
    place-items:center;
    flex-shrink:0;
    border-radius:13px;
    background:#eff6ff;
    color:#3b82f6;
    font-size:15px;
}

.section-heading-text h2{
    margin:0;
    color:#172033;
    font-size:17px;
    font-weight:800;
}

.section-heading-text p{
    margin:5px 0 0;
    font-size:11px;
    color:#94a3b8;
}

.info-list{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:13px;
}

.info-item{
    padding:16px;
    background:linear-gradient(135deg,#f8fafc,#f7faff);
    border:1px solid #edf2f8;
    border-radius:15px;
    min-width:0;
    transition:.2s;
}

.info-item:hover{
    background:#f1f7ff;
    border-color:#dbeafe;
}

.info-item.full{
    grid-column:1/-1;
}

.info-label{
    display:flex;
    align-items:center;
    gap:7px;
    color:#8da0b9;
    font-size:10px;
    font-weight:800;
    letter-spacing:.6px;
    text-transform:uppercase;
    margin-bottom:9px;
}

.info-label i{
    color:#91b8ee;
    font-size:11px;
}

.info-value{
    color:#334155;
    font-size:13px;
    font-weight:700;
    line-height:1.7;
    word-break:break-word;
}

/* STATUS FORM */

.status-form{
    display:flex;
    flex-direction:column;
    gap:14px;
}

.status-form label{
    font-size:12px;
    font-weight:800;
    color:#64748b;
}

.status-form select{
    width:100%;
    padding:13px 14px;
    border:1px solid #e0e8f2;
    border-radius:13px;
    background:#f9fbff;
    color:#334155;
    outline:none;
    font-size:13px;
    transition:.25s;
}

.status-form select:focus{
    border-color:#60a5fa;
    box-shadow:0 0 0 4px rgba(59,130,246,.08);
    background:#fff;
}

.save-status-btn{
    width:100%;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:9px;
    padding:13px;
    border:0;
    border-radius:13px;
    background:linear-gradient(135deg,#3478f6,#5a9bff);
    color:white;
    font-size:13px;
    font-weight:800;
    cursor:pointer;
    transition:.25s;
    box-shadow:0 8px 18px rgba(59,130,246,.18);
}

.save-status-btn:hover{
    transform:translateY(-2px);
    box-shadow:0 12px 25px rgba(59,130,246,.25);
}

/* DOCUMENTS */

.file-list{
    display:flex;
    flex-direction:column;
    gap:12px;
}

.file-item{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:14px;
    padding:15px;
    border:1px solid #e8eef6;
    border-radius:16px;
    background:#fff;
    transition:.25s;
}

.file-item:hover{
    background:#f8fbff;
    border-color:#d7e8ff;
    transform:translateY(-2px);
}

.file-info{
    display:flex;
    align-items:center;
    gap:12px;
    min-width:0;
}

.file-icon{
    width:44px;
    height:44px;
    display:grid;
    place-items:center;
    flex-shrink:0;
    border-radius:13px;
    background:#eff6ff;
    color:#60a5fa;
    font-size:16px;
}

.file-icon.available{
    background:#ecfdf5;
    color:#10b981;
}

.file-name{
    color:#334155;
    font-size:12px;
    font-weight:800;
}

.file-state{
    margin-top:5px;
    color:#94a3b8;
    font-size:10px;
}

.file-state.available-text{
    color:#10b981;
}

.view-file-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    padding:9px 13px;
    border-radius:11px;
    background:#eff6ff;
    color:#3b82f6;
    text-decoration:none;
    font-size:11px;
    font-weight:800;
    white-space:nowrap;
    transition:.2s;
}

.view-file-btn:hover{
    background:#dbeafe;
    transform:translateY(-1px);
}

.disabled-file{
    background:#f1f5f9;
    color:#94a3b8;
    cursor:default;
}

/* JURUSAN */

.jurusan-box{
    padding:17px;
    border-radius:15px;
    border:1px solid #e3edfa;
    background:linear-gradient(135deg,#f4f9ff,#fff);
}

.jurusan-label{
    font-size:10px;
    font-weight:800;
    color:#94a3b8;
    text-transform:uppercase;
    letter-spacing:.5px;
    margin-bottom:9px;
}

.jurusan-value{
    display:flex;
    align-items:center;
    gap:10px;
    color:#2563eb;
    font-size:14px;
    font-weight:800;
}

.jurusan-value i{
    width:35px;
    height:35px;
    display:grid;
    place-items:center;
    border-radius:11px;
    background:#eaf3ff;
}

/* RESPONSIVE */

@media(max-width:1100px){
    .detail-grid{
        grid-template-columns:1fr;
    }
}

@media(max-width:700px){
    .detail-header{
        padding:21px;
    }

    .detail-title{
        font-size:23px;
    }

    .detail-actions{
        width:100%;
    }

    .back-btn,
    .delete-btn{
        flex:1;
    }

    .profile-card{
        padding:22px;
    }

    .profile-avatar{
        width:65px;
        height:65px;
        border-radius:19px;
        font-size:25px;
    }

    .profile-name{
        font-size:21px;
    }

    .profile-status{
        margin-left:0;
        width:100%;
    }

    .detail-box{
        padding:19px;
    }

    .info-list{
        grid-template-columns:1fr;
    }

    .info-item.full{
        grid-column:auto;
    }
}

@media(max-width:480px){
    .file-item{
        align-items:flex-start;
        flex-direction:column;
    }

    .view-file-btn{
        width:100%;
    }

    .profile-main{
        align-items:flex-start;
    }
}

</style>

<link rel="stylesheet" href="../assets/css/admin_7_fitur_aesthetic.css">
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="admin-main">

<div class="admin-container detail-page">

    <!-- HEADER -->
    <div class="detail-header">

        <div class="detail-header-top">

            <div>
                <div class="breadcrumb">
                    <i class="fa-solid fa-house"></i>
                    <span>Admin</span>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>PPDB</span>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Detail Pendaftar</span>
                </div>

                <h1 class="detail-title">
                    <i class="fa-solid fa-user-graduate" style="color:#60a5fa;margin-right:8px;"></i>
                    Detail Pendaftar
                </h1>

                <p class="detail-subtitle">
                    Informasi lengkap calon siswa dan pengelolaan verifikasi pendaftaran.
                </p>
            </div>

            <div class="detail-actions">

                <a href="ppdb.php" class="back-btn">
                    <i class="fa-solid fa-arrow-left"></i>
                    Kembali
                </a>

                <a
                    href="ppdb_hapus.php?id=<?= (int)$id; ?>"
                    class="delete-btn"
                    onclick="return confirm('Yakin ingin menghapus data pendaftar ini? Semua file pendaftar juga akan dihapus.');"
                >
                    <i class="fa-solid fa-trash"></i>
                    Hapus
                </a>

            </div>

        </div>

    </div>

    <!-- ALERT -->
    <?php if($status_updated): ?>
        <div class="success-alert">
            <i class="fa-solid fa-check"></i>
            Status pendaftar berhasil diperbarui.
        </div>
    <?php endif; ?>

    <!-- PROFILE -->
    <div class="profile-card">

        <div class="profile-main">

            <div class="profile-avatar">
                <?= e($initial); ?>
            </div>

            <div class="profile-info">

                <div class="profile-name">
                    <?= e($nama); ?>
                </div>

                <div class="profile-meta">
                    <i class="fa-solid fa-id-card"></i>

                    <?php if($nisn !== '-'): ?>
                        NISN: <?= e($nisn); ?>
                    <?php else: ?>
                        NISN belum diisi
                    <?php endif; ?>
                </div>

            </div>

            <div class="profile-status">
                <span class="status-pill <?= statusClass($status); ?>">
                    <i class="fa-solid fa-circle" style="font-size:7px;"></i>
                    <?= e($status); ?>
                </span>
            </div>

        </div>

    </div>

    <!-- GRID -->
    <div class="detail-grid">

        <!-- LEFT -->
        <div>

            <!-- DATA PRIBADI -->
            <div class="detail-box">

                <div class="detail-box-header">

                    <div class="section-icon">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <div class="section-heading-text">
                        <h2>Data Pribadi</h2>
                        <p>Informasi identitas calon siswa</p>
                    </div>

                </div>

                <div class="info-list">

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-user"></i>
                            Nama Lengkap
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'nama')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-id-card"></i>
                            NISN
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'nisn')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-address-card"></i>
                            NIK
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'nik')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-envelope"></i>
                            Email
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'email')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-location-dot"></i>
                            Tempat Lahir
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'tempat_lahir')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-calendar"></i>
                            Tanggal Lahir
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'tanggal_lahir')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-venus-mars"></i>
                            Jenis Kelamin
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'jenis_kelamin')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-phone"></i>
                            No. HP
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'no_hp')); ?>
                        </div>
                    </div>

                    <div class="info-item full">
                        <span class="info-label">
                            <i class="fa-solid fa-map-location-dot"></i>
                            Alamat
                        </span>
                        <div class="info-value">
                            <?= nl2br(e(valueField($data,'alamat'))); ?>
                        </div>
                    </div>

                </div>

            </div>

            <!-- DATA ORANG TUA -->
            <div class="detail-box">

                <div class="detail-box-header">

                    <div class="section-icon">
                        <i class="fa-solid fa-people-roof"></i>
                    </div>

                    <div class="section-heading-text">
                        <h2>Data Orang Tua</h2>
                        <p>Informasi keluarga calon siswa</p>
                    </div>

                </div>

                <div class="info-list">

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-user"></i>
                            Nama Ayah
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'nama_ayah')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-user"></i>
                            Nama Ibu
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'nama_ibu')); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">
                            <i class="fa-solid fa-phone"></i>
                            No. HP Orang Tua
                        </span>
                        <div class="info-value">
                            <?= e(valueField($data,'no_hp_ortu')); ?>
                        </div>
                    </div>

                </div>

            </div>

            <!-- JURUSAN -->
            <div class="detail-box">

                <div class="detail-box-header">

                    <div class="section-icon">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>

                    <div class="section-heading-text">
                        <h2>Pilihan Jurusan</h2>
                        <p>Program keahlian pilihan pendaftar</p>
                    </div>

                </div>

                <div class="jurusan-box">

                    <div class="jurusan-label">
                        Jurusan yang dipilih
                    </div>

                    <div class="jurusan-value">
                        <i class="fa-solid fa-book-open"></i>
                        <?= e(valueField($data,'jurusan')); ?>
                    </div>

                </div>

            </div>

        </div>

        <!-- RIGHT -->
        <div>

            <!-- VERIFIKASI -->
            <div class="detail-box">

                <div class="detail-box-header">

                    <div class="section-icon">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </div>

                    <div class="section-heading-text">
                        <h2>Verifikasi</h2>
                        <p>Kelola status pendaftaran</p>
                    </div>

                </div>

                <form method="POST" class="status-form">

                    <label for="status">
                        Status Pendaftaran
                    </label>

                    <select name="status" id="status" required>

                        <?php
                        $statuses = [
                            'Draft',
                            'Menunggu Verifikasi',
                            'Diverifikasi',
                            'Diproses',
                            'Diterima',
                            'Ditolak'
                        ];
                        ?>

                        <?php foreach($statuses as $option): ?>
                            <option
                                value="<?= e($option); ?>"
                                <?= $status === $option ? 'selected' : ''; ?>
                            >
                                <?= e($option); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <button
                        type="submit"
                        name="update_status"
                        class="save-status-btn"
                    >
                        <i class="fa-solid fa-check"></i>
                        Simpan Status
                    </button>

                </form>

            </div>

            <!-- DOKUMEN -->
            <div class="detail-box">

                <div class="detail-box-header">

                    <div class="section-icon">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>

                    <div class="section-heading-text">
                        <h2>Dokumen Pendaftar</h2>
                        <p>Dokumen persyaratan yang diunggah</p>
                    </div>

                </div>

                <div class="file-list">

                    <?php
                    $documents = [
                        [
                            'nama'=>'Kartu Keluarga',
                            'file'=>$file_kk,
                            'icon'=>'fa-file-lines'
                        ],
                        [
                            'nama'=>'Akta Kelahiran',
                            'file'=>$file_akta,
                            'icon'=>'fa-file-lines'
                        ],
                        [
                            'nama'=>'Ijazah',
                            'file'=>$file_ijazah,
                            'icon'=>'fa-file-lines'
                        ],
                        [
                            'nama'=>'Pas Foto',
                            'file'=>$file_pas_foto,
                            'icon'=>'fa-image'
                        ]
                    ];
                    ?>

                    <?php foreach($documents as $doc): ?>

                        <?php $available = fileExistsFromDatabase($doc['file']); ?>

                        <div class="file-item">

                            <div class="file-info">

                                <div class="file-icon <?= $available ? 'available' : ''; ?>">
                                    <i class="fa-solid <?= e($doc['icon']); ?>"></i>
                                </div>

                                <div>

                                    <div class="file-name">
                                        <?= e($doc['nama']); ?>
                                    </div>

                                    <div class="file-state <?= $available ? 'available-text' : ''; ?>">
                                        <?= $available ? 'Dokumen tersedia' : 'Belum tersedia'; ?>
                                    </div>

                                </div>

                            </div>

                            <?php if($available): ?>

                                <a
                                    href="<?= e(fileUrl($doc['file'])); ?>"
                                    target="_blank"
                                    class="view-file-btn"
                                >
                                    <i class="fa-solid fa-eye"></i>
                                    Lihat
                                </a>

                            <?php else: ?>

                                <span class="view-file-btn disabled-file">
                                    <i class="fa-solid fa-minus"></i>
                                    Tidak Ada
                                </span>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>

    </div>

</div>

</main>

</body>
</html>