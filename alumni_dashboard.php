<?php
session_start();
include "config/database.php";

/* =========================
   CEK LOGIN ALUMNI
========================= */
if (
    !isset($_SESSION["alumni_login"]) ||
    $_SESSION["alumni_login"] !== true ||
    !isset($_SESSION["alumni_id"])
) {
    header("Location: alumni_login.php");
    exit;
}

/* =========================
   AMBIL DATA ALUMNI
========================= */
$alumni_id = (int) $_SESSION["alumni_id"];

$stmt = mysqli_prepare($conn, "SELECT * FROM alumni WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $alumni_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$alumni = mysqli_fetch_assoc($result);

if (!$alumni) {
    unset(
        $_SESSION["alumni_login"],
        $_SESSION["alumni_akun_id"],
        $_SESSION["alumni_id"],
        $_SESSION["alumni_nama"]
    );
    header("Location: alumni_login.php");
    exit;
}

/* =========================
   DATA ALUMNI
========================= */
$nama = $alumni["nama"] ?? "Alumni";
$tahun_lulus = $alumni["tahun_lulus"] ?? "-";
$pekerjaan = $alumni["pekerjaan"] ?? "Belum diisi";
$foto = trim($alumni["foto"] ?? "");

/* =========================
   FOTO ALUMNI
========================= */
function fotoAlumniDashboard($foto)
{
    $fallback = "assets/images/logo.png";

    if (empty($foto)) {
        return $fallback;
    }

    if (strpos($foto, "http://") === 0 || strpos($foto, "https://") === 0) {
        return $foto;
    }

    $foto = str_replace("\\", "/", $foto);

    if (strpos($foto, "assets/") === 0) {
        $path = $foto;
    } else {
        $path = "assets/images/" . basename($foto);
    }

    if (file_exists(__DIR__ . "/" . $path)) {
        return $path;
    }

    return $fallback;
}

$foto_url = fotoAlumniDashboard($foto);

/* =========================
   TOTAL ALUMNI
========================= */
$jumlah_alumni = 0;
$query_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM alumni");

if ($query_total) {
    $data_total = mysqli_fetch_assoc($query_total);
    $jumlah_alumni = (int) $data_total["total"];
}

/* =========================
   FUNGSI ESCAPE
========================= */
function e($text)
{
    return htmlspecialchars((string) ($text ?? ""), ENT_QUOTES, "UTF-8");
}

$nama_depan = explode(" ", trim($nama))[0];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Alumni - SMK ISFI Banjarmasin</title>

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --navy: #194b70;
            --navy-dark: #123954;
            --blue: #3989bd;
            --background: #f3f7fa;
            --text: #29465e;
            --muted: #8194a4;
            --white: #ffffff;
            --border: #e5edf3;
        }

        html { scroll-behavior: smooth; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
        }
        a { text-decoration: none; color: inherit; }
        button { font-family: inherit; }

        /* IKON GAMBAR SVG */
        .ui-icon {
            width: 21px;
            height: 21px;
            display: block;
            object-fit: contain;
            flex-shrink: 0;
        }
        .sidebar-menu .ui-icon { width: 22px; height: 22px; }
        .sidebar-logout .ui-icon { width: 18px; height: 18px; }
        .sidebar-decoration .ui-icon { width: 32px; height: 32px; margin: 0 auto; }
        .menu-toggle .ui-icon { width: 25px; height: 25px; }
        .hero-button .ui-icon, .menu-arrow .ui-icon { width: 18px; height: 18px; }
        .stat-icon .ui-icon { width: 25px; height: 25px; }
        .menu-icon .ui-icon { width: 25px; height: 25px; }
        .info-heading > .ui-icon { width: 22px; height: 22px; }

        /* SIDEBAR */
        .sidebar {
            width: 255px; height: 100vh; position: fixed; top: 0; left: 0;
            background: linear-gradient(180deg, #194e78, #123957);
            color: white; padding: 25px 17px; display: flex; flex-direction: column;
            z-index: 1000; overflow-y: auto; transition: transform 0.3s ease;
        }
        .brand {
            text-align: center; padding-bottom: 29px;
            border-bottom: 1px solid rgba(255,255,255,0.14);
        }
        .brand img {
            width: 70px; height: 70px; object-fit: contain; margin-bottom: 9px;
        }
        .brand h2 { font-size: 19px; letter-spacing: 0.4px; }
        .brand p { font-size: 12px; color: #bfd7e8; margin-top: 5px; }
        .sidebar-label {
            font-size: 10px; letter-spacing: 1.8px; color: #a7c5db;
            margin: 27px 12px 13px; text-transform: uppercase;
        }
        .sidebar-menu { display: flex; flex-direction: column; gap: 7px; }
        .sidebar-menu a {
            display: flex; align-items: center; gap: 13px; padding: 13px 14px;
            border-radius: 10px; color: #e0edf7; font-size: 13px; transition: 0.25s ease;
        }
        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.13); transform: translateX(3px);
        }
        .sidebar-menu a.active { background: #3989c1; color: white; }
        .sidebar-bottom {
            margin-top: auto; padding: 30px 5px 20px;
            text-align: center; color: #c0d8e9;
        }
        .sidebar-decoration { margin-bottom: 9px; color: #d8eaf7; }
        .sidebar-bottom p { font-size: 12px; line-height: 1.8; }
        .sidebar-logout {
            display: flex; align-items: center; justify-content: center; gap: 9px;
            padding: 12px; border: 1px solid rgba(255,255,255,0.2);
            border-radius: 9px; color: #e7f2fa; font-size: 12px; transition: 0.25s;
        }
        .sidebar-logout:hover { background: rgba(255,255,255,0.13); }

        /* MAIN & TOPBAR */
        .main { margin-left: 255px; min-height: 100vh; transition: margin-left 0.3s ease; }
        .topbar {
            height: 68px; background: white; display: flex; justify-content: space-between;
            align-items: center; padding: 0 34px; border-bottom: 1px solid var(--border);
            position: sticky; top: 0; z-index: 100;
        }
        .topbar-left { display: flex; align-items: center; gap: 15px; }
        .topbar-title {
            font-size: 13px; font-weight: bold; letter-spacing: 0.4px; color: var(--navy);
        }
        .menu-toggle {
            display: none; background: transparent; border: none; color: var(--navy);
            cursor: pointer; padding: 3px;
        }
        .topbar-right { display: flex; align-items: center; gap: 16px; }
        .topbar-welcome { color: var(--muted); font-size: 12px; }
        .topbar-profile { display: flex; align-items: center; gap: 10px; }
        .topbar-profile img {
            width: 39px; height: 39px; object-fit: cover; border-radius: 50%;
            border: 2px solid #dcecf7;
        }
        .topbar-profile span { color: var(--navy); font-size: 12px; font-weight: bold; }

        /* CONTENT */
        .content { padding: 27px 30px 35px; max-width: 1600px; margin: auto; }

        /* HERO */
        .hero {
            min-height: 315px; position: relative; overflow: hidden; border-radius: 15px;
            padding: 40px; display: flex; align-items: center;
            background-image: url("assets/images/sekolah.png");
            background-size: cover; background-position: center; background-repeat: no-repeat;
            box-shadow: 0 7px 22px rgba(30,75,110,0.09);
            animation: fadeIn 0.7s ease;
        }
        .hero-overlay {
            position: absolute; inset: 0;
            background: linear-gradient(90deg, rgba(15,48,72,0.84) 0%,
                rgba(15,48,72,0.62) 48%, rgba(15,48,72,0.12) 100%);
            z-index: 1;
        }
        .hero-content { position: relative; z-index: 2; max-width: 570px; }
        .hero-label {
            color: #d6eafa; font-size: 11px; font-weight: bold;
            letter-spacing: 2px; margin-bottom: 13px;
        }
        .hero h1 {
            color: white; font-size: clamp(27px, 3vw, 37px);
            line-height: 1.3; margin-bottom: 12px;
        }
        .hero p {
            color: #eef6fc; font-size: 13px; line-height: 1.8;
            max-width: 490px; margin-bottom: 22px;
        }
        .hero-button {
            display: inline-flex; align-items: center; gap: 12px; background: white;
            color: #194f77; padding: 12px 19px; border-radius: 7px;
            font-size: 12px; font-weight: bold; transition: 0.25s ease;
        }
        .hero-button:hover { background: #e6f2fb; transform: translateY(-3px); }
        .hero-caption {
            position: absolute; z-index: 2; right: 25px; bottom: 19px;
            color: rgba(255,255,255,0.85); font-size: 10px;
            letter-spacing: 2px; font-weight: bold;
        }

        /* STATISTIK */
        .stats {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px; margin: 20px 0 29px; animation: fadeIn 0.8s ease;
        }
        .stat-card {
            background: white; border: 1px solid var(--border); border-radius: 12px;
            padding: 19px; display: flex; align-items: center; gap: 15px;
            box-shadow: 0 4px 15px rgba(30,70,100,0.035);
            transition: 0.25s ease; min-width: 0;
        }
        .stat-card:hover {
            transform: translateY(-4px); box-shadow: 0 9px 22px rgba(30,70,100,0.09);
        }
        .stat-icon {
            width: 51px; height: 51px; border-radius: 11px; display: flex;
            align-items: center; justify-content: center; flex-shrink: 0;
        }
        .icon-blue { background: #e9f3fc; }
        .icon-green { background: #e9f5ef; }
        .icon-orange { background: #fff3e3; }
        .stat-info { min-width: 0; }
        .stat-info h2 {
            color: var(--navy); font-size: 23px; margin-bottom: 5px; overflow-wrap: anywhere;
        }
        .stat-info p { color: var(--muted); font-size: 11px; }
        .stat-info .job-text { font-size: 16px; }

        /* JUDUL & MENU */
        .section-heading {
            display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 16px;
        }
        .section-subtitle {
            color: #3989bd; font-size: 10px; font-weight: bold;
            letter-spacing: 1.7px; display: block; margin-bottom: 7px;
        }
        .section-heading h2 {
            font-size: 20px; color: #23445e; border-left: 4px solid #3989bd; padding-left: 11px;
        }
        .section-heading > p { color: var(--muted); font-size: 11px; padding-bottom: 3px; }
        .menu-grid {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 13px; animation: fadeIn 0.8s ease;
        }
        .menu-card {
            background: white; border: 1px solid var(--border); border-radius: 11px;
            padding: 17px 15px; display: flex; align-items: center; gap: 12px;
            min-height: 91px; box-shadow: 0 3px 12px rgba(30,70,100,0.025);
            transition: 0.25s ease; min-width: 0;
        }
        .menu-card:hover {
            transform: translateY(-4px); border-color: #a6cbe2;
            box-shadow: 0 9px 22px rgba(30,80,120,0.09);
        }
        .menu-icon {
            width: 47px; height: 47px; border-radius: 11px; background: #edf5fc;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .menu-info { flex: 1; min-width: 0; }
        .menu-info h3 { color: var(--navy); font-size: 12px; margin-bottom: 6px; }
        .menu-info p { color: var(--muted); font-size: 10px; line-height: 1.6; }
        .menu-arrow { color: #438bb9; flex-shrink: 0; transition: transform 0.2s; }
        .menu-card:hover .menu-arrow { transform: translateX(4px); }

        /* INFORMASI BAWAH */
        .bottom-grid {
            display: grid; grid-template-columns: 1.35fr 1fr; gap: 16px;
            margin-top: 23px; animation: fadeIn 0.9s ease;
        }
        .info-card {
            background: white; border: 1px solid var(--border); border-radius: 12px;
            padding: 21px; box-shadow: 0 4px 15px rgba(30,70,100,0.035);
        }
        .info-heading { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
        .info-heading h3 { font-size: 14px; color: var(--navy); }
        .portal-description { color: var(--muted); font-size: 12px; line-height: 1.9; }
        .profile-summary { display: flex; align-items: center; gap: 13px; }
        .profile-summary img {
            width: 68px; height: 68px; border-radius: 50%; object-fit: cover;
            border: 3px solid #e4f0f8; flex-shrink: 0;
        }
        .profile-summary h4 { font-size: 14px; color: var(--navy); margin-bottom: 8px; }
        .profile-summary p { font-size: 11px; color: var(--muted); margin-bottom: 6px; }
        .profile-line { display: flex; align-items: center; gap: 6px; }
        .profile-line .ui-icon { width: 14px; height: 14px; }
        .edit-profile {
            display: inline-block; margin-top: 14px; background: #edf5fc; color: #286b9d;
            padding: 9px 13px; border-radius: 6px; font-size: 11px;
            font-weight: bold; transition: 0.2s;
        }
        .edit-profile:hover { background: #dcecf9; }

        /* FOOTER & ANIMASI */
        .footer { text-align: center; padding: 27px 10px 5px; color: #91a2b0; font-size: 11px; }
        .footer span { padding: 0 4px; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* RESPONSIVE */
        @media (max-width: 1100px) {
            .content { padding: 22px; }
            .menu-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .bottom-grid { grid-template-columns: 1fr; }
            .hero { min-height: 290px; }
        }
        @media (max-width: 800px) {
            .sidebar {
                transform: translateX(-100%); box-shadow: 5px 0 20px rgba(0,0,0,0.12);
            }
            .sidebar.show { transform: translateX(0); }
            .main { margin-left: 0; }
            .menu-toggle { display: block; }
            .topbar { padding: 0 19px; }
            .content { padding: 19px; }
            .hero { min-height: 280px; }
        }
        @media (max-width: 600px) {
            .topbar { height: 62px; padding: 0 14px; }
            .topbar-title { font-size: 11px; }
            .topbar-welcome { display: none; }
            .topbar-profile img { width: 34px; height: 34px; }
            .topbar-profile span { font-size: 11px; }
            .content { padding: 14px; }
            .hero { min-height: 300px; padding: 25px 20px; background-position: center; }
            .hero-overlay { background: rgba(15,48,72,0.67); }
            .hero h1 { font-size: 27px; }
            .hero p { font-size: 12px; }
            .hero-caption { font-size: 9px; right: 15px; bottom: 13px; }
            .stats { grid-template-columns: 1fr; gap: 10px; }
            .stat-card { padding: 15px; }
            .menu-grid { grid-template-columns: 1fr; gap: 10px; }
            .menu-card { min-height: 82px; }
            .section-heading > p { display: none; }
            .section-heading h2 { font-size: 18px; }
            .bottom-grid { grid-template-columns: 1fr; gap: 12px; }
            .info-card { padding: 17px; }
            .footer { font-size: 10px; }
        }
    </style>
</head>

<body>
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img src="assets/images/logo.png" alt="Logo SMK ISFI" onerror="this.style.display='none'">
            <h2>SMK ISFI</h2>
            <p>BANJARMASIN</p>
        </div>

        <div class="sidebar-label">Menu Utama</div>

        <nav class="sidebar-menu">
            <a href="alumni_dashboard.php" class="active">
                <img src="assets/icons/home.svg" class="ui-icon" alt=""> Dashboard
            </a>
            <a href="alumni_profil.php">
                <img src="assets/icons/user.svg" class="ui-icon" alt=""> Profil Alumni
            </a>
            <a href="alumni_angkatan.php">
                <img src="assets/icons/graduation-cap.svg" class="ui-icon" alt=""> Angkatan Alumni
            </a>
            <a href="alumni_update.php">
                <img src="assets/icons/refresh.svg" class="ui-icon" alt=""> Update Alumni
            </a>
            <a href="alumni_kenangan.php">
                <img src="assets/icons/image.svg" class="ui-icon" alt=""> Kenangan Alumni
            </a>
            <a href="alumni_prestasi.php">
                <img src="assets/icons/trophy.svg" class="ui-icon" alt=""> Prestasi Alumni
            </a>
            <a href="alumni_agenda.php">
                <img src="assets/icons/calendar.svg" class="ui-icon" alt=""> Agenda Alumni
            </a>
            <a href="alumni_cari.php">
                <img src="assets/icons/search.svg" class="ui-icon" alt=""> Cari Alumni
            </a>
            <a href="alumni_komunitas.php">
                <img src="assets/icons/users.svg" class="ui-icon" alt=""> Ruang Alumni
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-decoration"><img src="assets/icons/star.svg" class="ui-icon" alt=""></div>
            <p>
                Tetap Terhubung dengan<br>
                Keluarga Besar<br>
                SMK ISFI Banjarmasin
            </p>
        </div>

        <a href="alumni_logout.php" class="sidebar-logout">
            <img src="assets/icons/logout.svg" class="ui-icon" alt=""> Keluar dari Akun
        </a>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu">
                    <img src="assets/icons/menu.svg" class="ui-icon" alt="">
                </button>
                <div class="topbar-title">ALUMNI SMK ISFI BANJARMASIN</div>
            </div>

            <div class="topbar-right">
                <span class="topbar-welcome">Selamat datang kembali!</span>
                <div class="topbar-profile">
                    <img src="<?= e($foto_url); ?>" alt="<?= e($nama); ?>"
                         onerror="this.onerror=null;this.src='assets/images/logo.png';">
                    <span><?= e($nama_depan); ?></span>
                </div>
            </div>
        </header>

        <div class="content">
            <!-- HERO FOTO SEKOLAH -->
            <section class="hero">
                <div class="hero-overlay"></div>
                <div class="hero-content">
                    <div class="hero-label">ALUMNI SMK ISFI BANJARMASIN</div>
                    <h1>Selamat Datang,<br><?= e($nama_depan); ?>!</h1>
                    <p>
                        Senang melihat kamu kembali di portal alumni
                        SMK ISFI Banjarmasin. Tetap terhubung dan
                        temukan informasi terbaru dari keluarga
                        besar alumni.
                    </p>
                    <a href="#menuAlumni" class="hero-button">
                        Jelajahi Menu
                        <img src="assets/icons/arrow-right.svg" class="ui-icon" alt="">
                    </a>
                </div>
                <div class="hero-caption">SMK ISFI BANJARMASIN</div>
            </section>

            <!-- STATISTIK -->
            <section class="stats">
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <img src="assets/icons/users.svg" class="ui-icon" alt="">
                    </div>
                    <div class="stat-info">
                        <h2><?= number_format($jumlah_alumni, 0, ',', '.'); ?></h2>
                        <p>Total Alumni Terdaftar</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-green">
                        <img src="assets/icons/graduation-cap.svg" class="ui-icon" alt="">
                    </div>
                    <div class="stat-info">
                        <h2><?= e($tahun_lulus); ?></h2>
                        <p>Tahun Kelulusan Anda</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-orange">
                        <img src="assets/icons/briefcase.svg" class="ui-icon" alt="">
                    </div>
                    <div class="stat-info">
                        <h2 class="job-text"><?= e($pekerjaan); ?></h2>
                        <p>Pekerjaan Anda</p>
                    </div>
                </div>
            </section>

            <!-- MENU ALUMNI -->
            <section id="menuAlumni">
                <div class="section-heading">
                    <div>
                        <span class="section-subtitle">JELAJAHI PORTAL</span>
                        <h2>Menu Alumni</h2>
                    </div>
                    <p>Semua informasi alumni dalam satu tempat</p>
                </div>

                <div class="menu-grid">
                    <a href="alumni_profil.php" class="menu-card">
                        <div class="menu-icon"><img src="assets/icons/user.svg" class="ui-icon" alt=""></div>
                        <div class="menu-info">
                            <h3>Profil Alumni</h3>
                            <p>Lihat informasi lengkap profil Anda.</p>
                        </div>
                        <span class="menu-arrow"><img src="assets/icons/arrow-right.svg" class="ui-icon" alt=""></span>
                    </a>

                    <a href="alumni_angkatan.php" class="menu-card">
                        <div class="menu-icon"><img src="assets/icons/graduation-cap.svg" class="ui-icon" alt=""></div>
                        <div class="menu-info">
                            <h3>Angkatan Alumni</h3>
                            <p>Lihat daftar alumni berdasarkan tahun kelulusan.</p>
                        </div>
                        <span class="menu-arrow"><img src="assets/icons/arrow-right.svg" class="ui-icon" alt=""></span>
                    </a>

                    <a href="alumni_update.php" class="menu-card">
                        <div class="menu-icon"><img src="assets/icons/refresh.svg" class="ui-icon" alt=""></div>
                        <div class="menu-info">
                            <h3>Update Alumni</h3>
                            <p>Informasi dan kabar terbaru dari alumni.</p>
                        </div>
                        <span class="menu-arrow"><img src="assets/icons/arrow-right.svg" class="ui-icon" alt=""></span>
                    </a>

                    <a href="alumni_kenangan.php" class="menu-card">
                        <div class="menu-icon"><img src="assets/icons/image.svg" class="ui-icon" alt=""></div>
                        <div class="menu-info">
                            <h3>Kenangan Alumni</h3>
                            <p>Kumpulan foto dan dokumentasi alumni.</p>
                        </div>
                        <span class="menu-arrow"><img src="assets/icons/arrow-right.svg" class="ui-icon" alt=""></span>
                    </a>

                    <a href="alumni_prestasi.php" class="menu-card">
                        <div class="menu-icon"><img src="assets/icons/trophy.svg" class="ui-icon" alt=""></div>
                        <div class="menu-info">
                            <h3>Prestasi Alumni</h3>
                            <p>Lihat berbagai prestasi yang diraih alumni.</p>
                        </div>
                        <span class="menu-arrow"><img src="assets/icons/arrow-right.svg" class="ui-icon" alt=""></span>
                    </a>

                    <a href="alumni_agenda.php" class="menu-card">
                        <div class="menu-icon"><img src="assets/icons/calendar.svg" class="ui-icon" alt=""></div>
                        <div class="menu-info">
                            <h3>Agenda Alumni</h3>
                            <p>Lihat kegiatan dan agenda alumni.</p>
                        </div>
                        <span class="menu-arrow"><img src="assets/icons/arrow-right.svg" class="ui-icon" alt=""></span>
                    </a>

                    <a href="alumni_komunitas.php" class="menu-card">
                        <div class="menu-icon"><img src="assets/icons/users.svg" class="ui-icon" alt=""></div>
                        <div class="menu-info">
                            <h3>Ruang Alumni</h3>
                            <p>Berbagi kabar, memberi suka, dan berkomentar dengan sesama alumni.</p>
                        </div>
                        <span class="menu-arrow"><img src="assets/icons/arrow-right.svg" class="ui-icon" alt=""></span>
                    </a>

                    <a href="alumni_cari.php" class="menu-card">
                        <div class="menu-icon"><img src="assets/icons/search.svg" class="ui-icon" alt=""></div>
                        <div class="menu-info">
                            <h3>Cari Alumni</h3>
                            <p>Cari alumni berdasarkan nama atau tahun lulus.</p>
                        </div>
                        <span class="menu-arrow"><img src="assets/icons/arrow-right.svg" class="ui-icon" alt=""></span>
                    </a>
                </div>
            </section>

            <!-- INFORMASI BAWAH -->
            <section class="bottom-grid">
                <div class="info-card">
                    <div class="info-heading">
                        <img src="assets/icons/school.svg" class="ui-icon" alt="">
                        <h3>Tentang Portal Alumni</h3>
                    </div>
                    <p class="portal-description">
                        Portal alumni merupakan ruang informasi dan
                        komunikasi bagi seluruh lulusan SMK ISFI
                        Banjarmasin. Melalui halaman ini, alumni dapat
                        melihat informasi, mengenang masa sekolah,
                        serta tetap terhubung dengan sesama alumni.
                    </p>
                </div>

                <div class="info-card">
                    <div class="info-heading">
                        <img src="assets/icons/user.svg" class="ui-icon" alt="">
                        <h3>Profil Singkat Anda</h3>
                    </div>

                    <div class="profile-summary">
                        <img src="<?= e($foto_url); ?>" alt="<?= e($nama); ?>"
                             onerror="this.onerror=null;this.src='assets/images/logo.png';">
                        <div>
                            <h4><?= e($nama); ?></h4>
                            <p class="profile-line">
                                <img src="assets/icons/graduation-cap.svg" class="ui-icon" alt="">
                                Tahun Lulus: <?= e($tahun_lulus); ?>
                            </p>
                            <p class="profile-line">
                                <img src="assets/icons/briefcase.svg" class="ui-icon" alt="">
                                <?= e($pekerjaan); ?>
                            </p>
                        </div>
                    </div>

                    <a href="alumni_profil.php" class="edit-profile">Lihat Profil →</a>
                </div>
            </section>

            <!-- FOOTER -->
            <footer class="footer">
                <p>© <?= date("Y"); ?> SMK ISFI Banjarmasin <span>•</span> Portal Alumni</p>
            </footer>
        </div>
    </main>

    <!-- JAVASCRIPT -->
    <script>
        const menuToggle = document.getElementById("menuToggle");
        const sidebar = document.getElementById("sidebar");

        menuToggle.addEventListener("click", function () {
            sidebar.classList.toggle("show");
        });

        document.addEventListener("click", function (event) {
            if (
                window.innerWidth <= 800 &&
                !sidebar.contains(event.target) &&
                !menuToggle.contains(event.target)
            ) {
                sidebar.classList.remove("show");
            }
        });
    </script>
</body>
</html>
