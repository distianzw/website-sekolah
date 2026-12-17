
<?php
session_start();
include "../config/database.php";

/* CEK LOGIN ADMIN */
if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

/* FUNGSI HITUNG DATA */
function jumlahData($conn, $table)
{
    $allowed_tables = [
        "jurusan", "guru", "prestasi", "galeri", "alumni",
        "update_alumni", "kenangan_alumni", "alumni_prestasi",
        "alumni_agenda", "pesan", "ppdb"
    ];

    if (!in_array($table, $allowed_tables, true)) {
        return 0;
    }

    $query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM `$table`");

    if (!$query) {
        return 0;
    }

    $data = mysqli_fetch_assoc($query);
    return (int) ($data["total"] ?? 0);
}

/* DATA STATISTIK */
$total_jurusan = jumlahData($conn, "jurusan");
$total_guru = jumlahData($conn, "guru");
$total_prestasi = jumlahData($conn, "prestasi");
$total_galeri = jumlahData($conn, "galeri");
$total_alumni = jumlahData($conn, "alumni");
$total_update = jumlahData($conn, "update_alumni");
$total_kenangan = jumlahData($conn, "kenangan_alumni");
$total_prestasi_alumni = jumlahData($conn, "alumni_prestasi");
$total_agenda = jumlahData($conn, "alumni_agenda");
$total_pesan = jumlahData($conn, "pesan");
$total_ppdb = jumlahData($conn, "ppdb");

/* NAMA ADMIN */
$nama_admin = "Administrator";

if (isset($_SESSION["admin"]) && is_string($_SESSION["admin"])) {
    $nama_admin = $_SESSION["admin"];
}

/* ESCAPE */
function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

/* HELPER IKON SVG */
function adminIcon($name, $class = "")
{
    $allowed = [
        "dashboard", "jurusan", "guru", "prestasi", "galeri",
        "alumni", "update", "kenangan", "medal", "agenda",
        "pesan", "ppdb", "admin", "arrow"
    ];

    if (!in_array($name, $allowed, true)) {
        return "";
    }

    $class_attr = $class !== ""
        ? ' class="' . e($class) . '"'
        : "";

    return '<img' . $class_attr .
        ' src="../assets/admin/icons/' . e($name) . '.svg"' .
        ' alt="" aria-hidden="true">';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SMK ISFI Banjarmasin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body class="admin-page">

<?php include "sidebar.php"; ?>

<main class="admin-main">
    <div class="admin-container">

        <!-- TOPBAR -->
        <div class="admin-topbar">
            <div class="admin-page-title">
                <h1>Dashboard Admin</h1>
                <p>Kelola informasi dan konten website SMK ISFI Banjarmasin.</p>
            </div>

            <div class="admin-profile">
                <div class="admin-profile-avatar">
                    <?= adminIcon("admin", "admin-svg-icon"); ?>
                </div>

                <div class="admin-profile-info">
                    <strong><?= e($nama_admin); ?></strong>
                    <span>Administrator</span>
                </div>
            </div>
        </div>

        <!-- WELCOME -->
        <section class="admin-welcome">
            <div class="admin-welcome-content">
                <div class="admin-welcome-label">
                    ADMINISTRATION SMK ISFI BANJARMASIN
                </div>

                <h2>
                    Selamat Datang di
                    <span>SMK ISFI Banjarmasin</span>
                </h2>

                <p>
                    Pantau dan kelola seluruh informasi sekolah, data alumni,
                    prestasi, galeri, pesan, hingga pendaftaran peserta didik
                    baru dari satu tempat.
                </p>

                <a href="../index.php" target="_blank" rel="noopener"
                   class="admin-primary-btn">
                    Lihat Website
                    <span class="admin-inline-arrow">
                        <?= adminIcon("arrow"); ?>
                    </span>
                </a>
            </div>

            <div class="admin-welcome-decoration">
                <div class="welcome-circle circle-one"></div>
                <div class="welcome-circle circle-two"></div>

                <div class="welcome-school-icon">
                    <img
                        src="../assets/images/icon-sekolahds.png"
                        alt="SMK ISFI Banjarmasin">
                </div>
            </div>
        </section>

        <!-- STATISTIK -->
        <div class="admin-section-heading">
            <div>
                <span class="admin-section-label">OVERVIEW</span>
                <h2>Statistik Website</h2>
            </div>
        </div>

        <div class="admin-stat-grid">

            <a href="jurusan.php" class="admin-stat-card">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("jurusan"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_jurusan; ?></h3>
                <p>Jurusan</p>
            </a>

            <a href="guru.php" class="admin-stat-card green">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("guru"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_guru; ?></h3>
                <p>Guru</p>
            </a>

            <a href="prestasi.php" class="admin-stat-card orange">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("prestasi"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_prestasi; ?></h3>
                <p>Prestasi</p>
            </a>

            <a href="galeri.php" class="admin-stat-card purple">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("galeri"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_galeri; ?></h3>
                <p>Galeri</p>
            </a>

            <a href="alumni.php" class="admin-stat-card pink">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("alumni"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_alumni; ?></h3>
                <p>Alumni</p>
            </a>

            <a href="update_alumni.php" class="admin-stat-card">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("update"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_update; ?></h3>
                <p>Update Alumni</p>
            </a>

            <a href="kenangan_alumni.php" class="admin-stat-card purple">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("kenangan"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_kenangan; ?></h3>
                <p>Kenangan Alumni</p>
            </a>

            <a href="alumni_prestasi.php" class="admin-stat-card orange">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("medal"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_prestasi_alumni; ?></h3>
                <p>Prestasi Alumni</p>
            </a>

            <a href="alumni_agenda.php" class="admin-stat-card green">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("agenda"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_agenda; ?></h3>
                <p>Agenda Alumni</p>
            </a>

            <a href="pesan.php" class="admin-stat-card pink">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("pesan"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_pesan; ?></h3>
                <p>Pesan Masuk</p>
            </a>

            <a href="ppdb.php" class="admin-stat-card">
                <div class="admin-stat-top">
                    <div class="admin-stat-icon"><?= adminIcon("ppdb"); ?></div>
                    <div class="admin-stat-arrow"><?= adminIcon("arrow"); ?></div>
                </div>
                <h3><?= $total_ppdb; ?></h3>
                <p>Data PPDB</p>
            </a>

        </div>

        <!-- AKSES CEPAT -->
        <div class="admin-box admin-quick-box">
            <div class="quick-header">
                <div>
                    <span class="admin-section-label">QUICK ACTION</span>
                    <h2>Akses Cepat</h2>
                </div>
            </div>

            <div class="quick-grid">

                <a href="jurusan.php" class="quick-card">
                    <div class="quick-icon"><?= adminIcon("jurusan"); ?></div>
                    <div>
                        <strong>Kelola Jurusan</strong>
                        <span>Tambah dan ubah jurusan</span>
                    </div>
                    <b><?= adminIcon("arrow"); ?></b>
                </a>

                <a href="guru.php" class="quick-card">
                    <div class="quick-icon"><?= adminIcon("guru"); ?></div>
                    <div>
                        <strong>Kelola Guru</strong>
                        <span>Atur data guru sekolah</span>
                    </div>
                    <b><?= adminIcon("arrow"); ?></b>
                </a>

                <a href="prestasi.php" class="quick-card">
                    <div class="quick-icon"><?= adminIcon("prestasi"); ?></div>
                    <div>
                        <strong>Kelola Prestasi</strong>
                        <span>Tambahkan prestasi terbaru</span>
                    </div>
                    <b><?= adminIcon("arrow"); ?></b>
                </a>

                <a href="ppdb.php" class="quick-card">
                    <div class="quick-icon"><?= adminIcon("ppdb"); ?></div>
                    <div>
                        <strong>Kelola PPDB</strong>
                        <span>Periksa pendaftar baru</span>
                    </div>
                    <b><?= adminIcon("arrow"); ?></b>
                </a>

            </div>
        </div>

        <!-- FOOTER -->
        <footer class="admin-footer">
            © <?= date("Y"); ?> SMK ISFI Banjarmasin • Admin
        </footer>

    </div>
</main>

<style>
.admin-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 5px 0 15px;
}

.admin-section-heading h2 {
    margin: 4px 0 0;
    color: #285f78;
    font-size: 18px;
}

.admin-section-label {
    display: block;
    color: #4f9fbe;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.8px;
}

.admin-welcome-decoration {
    position: absolute;
    right: 0;
    top: 0;
    width: 43%;
    height: 100%;
    pointer-events: none;
}

.welcome-circle {
    position: absolute;
    border-radius: 50%;
}

.circle-one {
    width: 240px;
    height: 240px;
    right: 20px;
    top: -110px;
    background: rgba(74,163,255,.12);
    animation: dashboardFloatOne 7s ease-in-out infinite;
}

.circle-two {
    width: 150px;
    height: 150px;
    right: 210px;
    bottom: -95px;
    background: rgba(60,195,177,.10);
    animation: dashboardFloatTwo 6s ease-in-out infinite;
}

.welcome-school-icon {
    position: absolute;
    right: 85px;
    bottom: 38px;
    width: 120px;
    height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 35px;
    background: rgba(255,255,255,.65);
    border: 1px solid rgba(255,255,255,.9);
    box-shadow: 0 15px 35px rgba(40,100,150,.08);
    backdrop-filter: blur(8px);
    animation: dashboardSchoolFloat 4.5s ease-in-out infinite;
}

.welcome-school-icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.admin-quick-box {
    padding: 24px;
}

.quick-header {
    margin-bottom: 17px;
}

.quick-header h2 {
    margin: 5px 0 0;
}

.quick-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.quick-card {
    display: flex;
    align-items: center;
    gap: 13px;
    min-height: 72px;
    padding: 12px 14px;
    background: #f9fcff;
    border: 1px solid #e3eef7;
    border-radius: 15px;
    text-decoration: none;
    transition: transform .28s, box-shadow .28s, background .28s, border-color .28s;
}

.quick-card:hover {
    transform: translateY(-4px);
    background: #fff;
    border-color: #cfe4f6;
    box-shadow: 0 12px 28px rgba(35,105,165,.10);
}

.quick-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border-radius: 13px;
    background: #e8f7fc;
    transition: transform .28s;
}

.quick-card:hover .quick-icon {
    transform: scale(1.08) rotate(-4deg);
}

.quick-card div:nth-child(2) {
    flex: 1;
}

.quick-card strong {
    display: block;
    color: #3c6385;
    font-size: 12px;
}

.quick-card span {
    display: block;
    margin-top: 4px;
    color: #91a5b8;
    font-size: 10px;
}

.quick-card b {
    display: flex;
    align-items: center;
    color: #9ab0c4;
    transition: transform .28s, color .28s;
}

.quick-card:hover b {
    transform: translateX(4px);
    color: #2474e8;
}

@keyframes dashboardFloatOne {
    0%, 100% { transform: translate(0,0); }
    50% { transform: translate(-12px,12px); }
}

@keyframes dashboardFloatTwo {
    0%, 100% { transform: translate(0,0); }
    50% { transform: translate(12px,-10px); }
}

@keyframes dashboardSchoolFloat {
    0%, 100% { transform: translateY(0) rotate(0); }
    50% { transform: translateY(-8px) rotate(2deg); }
}

/* UKURAN IKON SVG */
.admin-svg-icon {
    width: 20px;
    height: 20px;
    display: block;
}

.admin-profile-avatar .admin-svg-icon {
    width: 19px;
    height: 19px;
}

.admin-stat-icon img,
.quick-icon img {
    width: 22px;
    height: 22px;
    display: block;
}

.admin-stat-arrow img,
.quick-card b img,
.admin-inline-arrow img {
    width: 16px;
    height: 16px;
    display: block;
}

.admin-stat-arrow,
.quick-card b {
    display: flex;
    align-items: center;
    justify-content: center;
}

.admin-primary-btn .admin-inline-arrow {
    display: flex;
    align-items: center;
}

@media(max-width:900px) {
    .admin-welcome-decoration {
        opacity: .55;
    }

    .quick-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width:600px) {
    .admin-welcome {
        min-height: 340px;
    }

    .admin-welcome-decoration {
        width: 100%;
    }

    .welcome-school-icon {
        right: 25px;
        bottom: 25px;
        width: 85px;
        height: 85px;
    }

    .circle-one {
        right: -50px;
    }

    .circle-two {
        right: 100px;
    }
}

@media(prefers-reduced-motion:reduce) {
    .welcome-school-icon,
    .circle-one,
    .circle-two {
        animation: none !important;
    }
}
</style>

</body>
</html>
