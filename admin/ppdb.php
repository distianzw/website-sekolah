<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}


/* =========================================================
   HELPER
========================================================= */

function e($text)
{
    return htmlspecialchars(
        (string) $text,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   HAPUS DATA PPDB
========================================================= */

if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    if ($id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                file_kk,
                file_akta,
                file_ijazah,
                file_pas_foto
             FROM ppdb
             WHERE id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $id
            );

            mysqli_stmt_execute($stmt);

            $result_file =
                mysqli_stmt_get_result($stmt);

            $data_file =
                mysqli_fetch_assoc($result_file);

            mysqli_stmt_close($stmt);

            if ($data_file) {

                $files = [
                    $data_file['file_kk'] ?? '',
                    $data_file['file_akta'] ?? '',
                    $data_file['file_ijazah'] ?? '',
                    $data_file['file_pas_foto'] ?? ''
                ];

                foreach ($files as $file) {

                    if (!empty($file)) {

                        $path =
                            "../" .
                            ltrim($file, "/");

                        if (
                            file_exists($path) &&
                            is_file($path)
                        ) {
                            @unlink($path);
                        }
                    }
                }


                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM ppdb WHERE id = ?"
                );

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "i",
                        $id
                    );

                    mysqli_stmt_execute($stmt);

                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    header("Location: ppdb.php?status=hapus");
    exit;
}


/* =========================================================
   STATUS BADGE
========================================================= */

function badgeStatus($status)
{
    $status = trim((string) $status);

    $class = "ppdb-status-warning";

    if (
        strcasecmp($status, "Diterima") === 0
    ) {

        $class = "ppdb-status-success";

    } elseif (
        strcasecmp($status, "Ditolak") === 0 ||
        strcasecmp($status, "Tidak Lulus") === 0
    ) {

        $class = "ppdb-status-danger";

    } elseif (
        strcasecmp($status, "Diverifikasi") === 0 ||
        strcasecmp($status, "Diproses") === 0
    ) {

        $class = "ppdb-status-info";
    }

    return '
        <span class="ppdb-status ' .
        $class .
        '">
            ' .
        e($status ?: 'Draft') .
        '
        </span>
    ';
}


/* =========================================================
   AMBIL DATA PPDB
========================================================= */

$result = mysqli_query(
    $conn,
    "SELECT *
     FROM ppdb
     ORDER BY id DESC"
);

$data_ppdb = [];

if ($result) {

    while (
        $row = mysqli_fetch_assoc($result)
    ) {

        $data_ppdb[] = $row;
    }
}


/* =========================================================
   STATISTIK
========================================================= */

$total = count($data_ppdb);

$menunggu = 0;
$diterima = 0;
$ditolak = 0;

foreach ($data_ppdb as $row) {

    $status =
        strtolower(
            trim(
                $row['status'] ?? ''
            )
        );

    if (
        $status === "menunggu" ||
        $status === "menunggu verifikasi"
    ) {

        $menunggu++;

    } elseif (
        $status === "diterima"
    ) {

        $diterima++;

    } elseif (
        $status === "ditolak" ||
        $status === "tidak lulus"
    ) {

        $ditolak++;
    }
}

?>

<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        PPDB | Admin SMK ISFI Banjarmasin
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css"
    >


    <style>

        /* =====================================================
           PPDB PAGE
        ===================================================== */

        .ppdb-page {
            width: 100%;
        }


        /* =====================================================
           HEADER
        ===================================================== */

        .ppdb-header {
            display: flex;

            align-items: center;
            justify-content: space-between;

            gap: 20px;

            margin-bottom: 25px;
        }

        .ppdb-breadcrumb {
            color: #8ba2b8;

            font-size: 13px;

            margin-bottom: 8px;
        }

        .ppdb-breadcrumb span {
            color: #4da3ff;

            font-weight: 700;
        }

        .ppdb-title {
            margin: 0;

            color: #164f96;

            font-size: 30px;

            font-weight: 800;

            letter-spacing: -0.7px;
        }

        .ppdb-subtitle {
            margin: 8px 0 0;

            color: #7992aa;

            font-size: 14px;
        }

        .ppdb-header-icon {
            width: 52px;
            height: 52px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 16px;

            background:
                linear-gradient(
                    135deg,
                    #e8f5ff,
                    #dff1ff
                );

            font-size: 24px;

            box-shadow:
                0 8px 20px
                rgba(36, 116, 232, 0.08);

            animation:
                ppdbFloat
                4s
                ease-in-out
                infinite;
        }

        @keyframes ppdbFloat {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-5px);
            }
        }


        /* =====================================================
           ALERT
        ===================================================== */

        .ppdb-alert {
            display: flex;

            align-items: center;

            gap: 10px;

            padding: 13px 17px;

            margin-bottom: 22px;

            border-radius: 14px;

            background: #ecfdf5;

            border: 1px solid #c7f0dc;

            color: #168052;

            font-size: 14px;

            font-weight: 600;

            animation:
                ppdbAlertIn
                .45s
                ease;
        }

        .ppdb-alert-icon {
            width: 25px;
            height: 25px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 50%;

            background: #d8f6e7;

            font-size: 13px;
        }

        @keyframes ppdbAlertIn {

            from {
                opacity: 0;

                transform:
                    translateY(-8px);
            }

            to {
                opacity: 1;

                transform:
                    translateY(0);
            }
        }


        /* =====================================================
           STATISTIC
        ===================================================== */

        .ppdb-stat-grid {

            display: grid;

            grid-template-columns:
                repeat(4, minmax(0, 1fr));

            gap: 17px;

            margin-bottom: 28px;
        }

        .ppdb-stat-card {

            position: relative;

            overflow: hidden;

            background: #ffffff;

            border:
                1px solid
                #e4eef8;

            border-radius: 20px;

            padding: 20px;

            min-height: 125px;

            box-shadow:
                0 10px 30px
                rgba(30, 92, 150, 0.06);

            transition:
                transform .28s ease,
                box-shadow .28s ease,
                border-color .28s ease;

            animation:
                ppdbCardIn
                .55s
                both;
        }

        .ppdb-stat-card:nth-child(1) {
            animation-delay: .05s;
        }

        .ppdb-stat-card:nth-child(2) {
            animation-delay: .10s;
        }

        .ppdb-stat-card:nth-child(3) {
            animation-delay: .15s;
        }

        .ppdb-stat-card:nth-child(4) {
            animation-delay: .20s;
        }

        @keyframes ppdbCardIn {

            from {
                opacity: 0;

                transform:
                    translateY(15px);
            }

            to {
                opacity: 1;

                transform:
                    translateY(0);
            }
        }

        .ppdb-stat-card::after {

            content: "";

            position: absolute;

            width: 90px;
            height: 90px;

            right: -35px;
            bottom: -40px;

            border-radius: 50%;

            background:
                rgba(77, 163, 255, 0.06);

            transition:
                transform .35s ease;
        }

        .ppdb-stat-card:hover {

            transform:
                translateY(-5px);

            box-shadow:
                0 18px 40px
                rgba(30, 92, 150, 0.11);

            border-color:
                #cfe5f8;
        }

        .ppdb-stat-card:hover::after {
            transform:
                scale(1.5);
        }

        .ppdb-stat-top {

            display: flex;

            align-items: center;

            gap: 13px;

            margin-bottom: 15px;
        }

        .ppdb-stat-icon {

            width: 43px;
            height: 43px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 13px;

            font-size: 20px;

            transition:
                transform .3s ease;
        }

        .ppdb-stat-card:hover
        .ppdb-stat-icon {

            transform:
                scale(1.08)
                rotate(-4deg);
        }

        .ppdb-stat-icon.blue {

            background:
                linear-gradient(
                    135deg,
                    #e8f5ff,
                    #dff1ff
                );
        }

        .ppdb-stat-icon.orange {

            background:
                linear-gradient(
                    135deg,
                    #fff5df,
                    #ffeed0
                );
        }

        .ppdb-stat-icon.green {

            background:
                linear-gradient(
                    135deg,
                    #e5faf3,
                    #d8f5ec
                );
        }

        .ppdb-stat-icon.red {

            background:
                linear-gradient(
                    135deg,
                    #ffebee,
                    #ffe0e4
                );
        }

        .ppdb-stat-label {

            color: #7992aa;

            font-size: 12px;

            font-weight: 700;
        }

        .ppdb-stat-value {

            color: #164f96;

            font-size: 29px;

            font-weight: 800;

            line-height: 1;

            margin-top: 4px;

            letter-spacing: -0.7px;
        }

        .ppdb-stat-description {

            color: #9aafc0;

            font-size: 11px;

            margin-top: 7px;
        }


        /* =====================================================
           DAFTAR PENDAFTAR HEADER
        ===================================================== */

        .ppdb-section-header {

            display: flex;

            align-items: center;
            justify-content: space-between;

            margin-bottom: 16px;
        }

        .ppdb-section-header h2 {

            margin: 0;

            color: #164f96;

            font-size: 21px;

            font-weight: 800;
        }

        .ppdb-section-header p {

            margin: 5px 0 0;

            color: #8197aa;

            font-size: 13px;
        }


        /* =====================================================
           TABLE
        ===================================================== */

        .ppdb-table-box {

            background: #ffffff;

            border:
                1px solid
                #e4eef8;

            border-radius: 20px;

            overflow: hidden;

            box-shadow:
                0 10px 30px
                rgba(30, 92, 150, 0.06);

            animation:
                ppdbTableIn
                .6s
                .2s
                both;
        }

        @keyframes ppdbTableIn {

            from {

                opacity: 0;

                transform:
                    translateY(15px);
            }

            to {

                opacity: 1;

                transform:
                    translateY(0);
            }
        }

        .ppdb-table-scroll {

            overflow-x: auto;
        }

        .ppdb-table {

            width: 100%;

            min-width: 850px;

            border-collapse:
                collapse;
        }

        .ppdb-table th {

            padding:
                15px 17px;

            background:
                #f6faff;

            color: #7690aa;

            font-size: 11px;

            font-weight: 800;

            letter-spacing: .05em;

            text-transform: uppercase;

            text-align: left;

            border-bottom:
                1px solid
                #e7eff7;

            white-space: nowrap;
        }

        .ppdb-table td {

            padding:
                16px 17px;

            color: #536f86;

            font-size: 13px;

            border-bottom:
                1px solid
                #edf3f8;

            vertical-align: middle;
        }

        .ppdb-table tbody tr {

            transition:
                background .25s ease;
        }

        .ppdb-table tbody tr:hover {

            background:
                #f8fcff;
        }

        .ppdb-table tbody tr:last-child td {

            border-bottom:
                none;
        }


        /* =====================================================
           PESERTA
        ===================================================== */

        .ppdb-student {

            display: flex;

            align-items: center;

            gap: 11px;

            min-width: 210px;
        }

        .ppdb-avatar {

            width: 40px;
            height: 40px;

            flex-shrink: 0;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 12px;

            background:
                linear-gradient(
                    135deg,
                    #e5f3ff,
                    #d7edff
                );

            color: #2474e8;

            font-size: 15px;

            font-weight: 800;

            transition:
                transform .25s ease;
        }

        .ppdb-table tr:hover
        .ppdb-avatar {

            transform:
                scale(1.06)
                rotate(-3deg);
        }

        .ppdb-student-name {

            color: #294e6e;

            font-size: 13px;

            font-weight: 800;

            margin-bottom: 3px;
        }

        .ppdb-student-email {

            color: #9aafbf;

            font-size: 11px;
        }


        /* =====================================================
           NISN
        ===================================================== */

        .ppdb-nisn {

            display: inline-flex;

            padding:
                6px 9px;

            border-radius: 8px;

            background:
                #eef6ff;

            color:
                #327bd5;

            font-size: 11px;

            font-weight: 800;
        }


        /* =====================================================
           STATUS
        ===================================================== */

        .ppdb-status {

            display: inline-flex;

            align-items: center;

            padding:
                6px 10px;

            border-radius: 999px;

            font-size: 10px;

            font-weight: 800;

            white-space: nowrap;
        }

        .ppdb-status-warning {

            background: #fff5df;

            color: #a86b12;
        }

        .ppdb-status-success {

            background: #e5faf2;

            color: #16805f;
        }

        .ppdb-status-danger {

            background: #ffe9ed;

            color: #c14353;
        }

        .ppdb-status-info {

            background: #e6f2ff;

            color: #286fc4;
        }


        /* =====================================================
           AKSI
        ===================================================== */

        .ppdb-actions {

            display: flex;

            align-items: center;

            gap: 7px;

            flex-wrap: wrap;
        }

        .ppdb-action {

            display: inline-flex;

            align-items: center;
            justify-content: center;

            gap: 5px;

            padding:
                7px 10px;

            border-radius: 9px;

            text-decoration: none;

            font-size: 11px;

            font-weight: 700;

            transition:
                all .25s ease;
        }

        .ppdb-action-detail {

            background:
                #edf6ff;

            color:
                #2875d1;

            border:
                1px solid
                #d8eaff;
        }

        .ppdb-action-detail:hover {

            background:
                #dfefff;

            transform:
                translateY(-2px);
        }

        .ppdb-action-delete {

            background:
                #ffffff;

            color:
                #d65b68;

            border:
                1px solid
                #f2cbd0;
        }

        .ppdb-action-delete:hover {

            background:
                #fff0f2;

            transform:
                translateY(-2px);
        }


        /* =====================================================
           EMPTY
        ===================================================== */

        .ppdb-empty {

            text-align: center;

            padding:
                65px 20px;
        }

        .ppdb-empty-icon {

            width: 70px;
            height: 70px;

            display: flex;

            align-items: center;
            justify-content: center;

            margin:
                0 auto 15px;

            border-radius: 21px;

            background:
                #edf7ff;

            font-size: 30px;
        }

        .ppdb-empty h3 {

            margin:
                0 0 7px;

            color:
                #294e6e;

            font-size: 18px;
        }

        .ppdb-empty p {

            margin: 0;

            color:
                #8ba0af;

            font-size: 13px;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 1100px) {

            .ppdb-stat-grid {

                grid-template-columns:
                    repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {

            .ppdb-header {

                align-items:
                    flex-start;
            }

            .ppdb-title {

                font-size: 25px;
            }

            .ppdb-header-icon {

                width: 45px;
                height: 45px;
            }

            .ppdb-stat-grid {

                grid-template-columns:
                    1fr;
            }

            .ppdb-stat-card {

                min-height:
                    110px;
            }

            .ppdb-table th,
            .ppdb-table td {

                padding:
                    13px;
            }
        }

    </style>

</head>


<body class="admin-page">


<?php include "sidebar.php"; ?>


<main class="admin-main">

    <div class="ppdb-page">


        <!-- =================================================
             HEADER
        ================================================= -->

        <header class="ppdb-header">

            <div>

                <div class="ppdb-breadcrumb">
                    Admin
                    <span>/ PPDB</span>
                </div>

                <h1 class="ppdb-title">
                    Data PPDB
                </h1>

                <p class="ppdb-subtitle">
                    Kelola dan verifikasi data pendaftaran
                    peserta didik baru.
                </p>

            </div>


            <div class="ppdb-header-icon">
                🎓
            </div>

        </header>


        <!-- =================================================
             ALERT
        ================================================= -->

        <?php if (
            isset($_GET['status']) &&
            $_GET['status'] === 'hapus'
        ): ?>

            <div class="ppdb-alert">

                <span class="ppdb-alert-icon">
                    ✓
                </span>

                Data PPDB berhasil dihapus.

            </div>

        <?php endif; ?>


        <!-- =================================================
             STATISTIK
        ================================================= -->

        <div class="ppdb-stat-grid">


            <!-- TOTAL -->

            <div class="ppdb-stat-card">

                <div class="ppdb-stat-top">

                    <div class="ppdb-stat-icon blue">
                        👨‍🎓
                    </div>

                    <div>

                        <div class="ppdb-stat-label">
                            Total Pendaftar
                        </div>

                        <div class="ppdb-stat-value">
                            <?= $total; ?>
                        </div>

                    </div>

                </div>

                <div class="ppdb-stat-description">
                    Semua data PPDB
                </div>

            </div>


            <!-- MENUNGGU -->

            <div class="ppdb-stat-card">

                <div class="ppdb-stat-top">

                    <div class="ppdb-stat-icon orange">
                        ⏳
                    </div>

                    <div>

                        <div class="ppdb-stat-label">
                            Menunggu
                        </div>

                        <div class="ppdb-stat-value">
                            <?= $menunggu; ?>
                        </div>

                    </div>

                </div>

                <div class="ppdb-stat-description">
                    Menunggu verifikasi
                </div>

            </div>


            <!-- DITERIMA -->

            <div class="ppdb-stat-card">

                <div class="ppdb-stat-top">

                    <div class="ppdb-stat-icon green">
                        ✓
                    </div>

                    <div>

                        <div class="ppdb-stat-label">
                            Diterima
                        </div>

                        <div class="ppdb-stat-value">
                            <?= $diterima; ?>
                        </div>

                    </div>

                </div>

                <div class="ppdb-stat-description">
                    Pendaftar diterima
                </div>

            </div>


            <!-- DITOLAK -->

            <div class="ppdb-stat-card">

                <div class="ppdb-stat-top">

                    <div class="ppdb-stat-icon red">
                        ✕
                    </div>

                    <div>

                        <div class="ppdb-stat-label">
                            Ditolak
                        </div>

                        <div class="ppdb-stat-value">
                            <?= $ditolak; ?>
                        </div>

                    </div>

                </div>

                <div class="ppdb-stat-description">
                    Pendaftar ditolak
                </div>

            </div>


        </div>


        <!-- =================================================
             DAFTAR PENDAFTAR
        ================================================= -->

        <div class="ppdb-section-header">

            <div>

                <h2>
                    Daftar Pendaftar
                </h2>

                <p>
                    Klik detail untuk melihat data lengkap peserta.
                </p>

            </div>

        </div>


        <!-- =================================================
             TABLE
        ================================================= -->

        <div class="ppdb-table-box">


            <?php if ($total > 0): ?>


                <div class="ppdb-table-scroll">

                    <table class="ppdb-table">


                        <thead>

                            <tr>

                                <th>
                                    No
                                </th>

                                <th>
                                    Peserta
                                </th>

                                <th>
                                    NISN
                                </th>

                                <th>
                                    Jurusan
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Aksi
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php $no = 1; ?>


                        <?php foreach (
                            $data_ppdb
                            as $row
                        ): ?>


                            <?php

                            $id =
                                (int)
                                ($row['id'] ?? 0);

                            $nama =
                                $row['nama']
                                ?? 'Tanpa Nama';

                            $email =
                                $row['email']
                                ?? '';

                            $nisn =
                                $row['nisn']
                                ?? '-';

                            $jurusan =
                                $row['jurusan']
                                ?? '-';

                            $status =
                                $row['status']
                                ?? 'Draft';


                            $namaTrim =
                                trim($nama);

                            $initial =
                                $namaTrim !== ''
                                    ? strtoupper(
                                        substr(
                                            $namaTrim,
                                            0,
                                            1
                                        )
                                    )
                                    : '?';

                            ?>


                            <tr>


                                <!-- NO -->

                                <td>

                                    <strong>
                                        <?= $no++; ?>
                                    </strong>

                                </td>


                                <!-- PESERTA -->

                                <td>

                                    <div
                                        class="ppdb-student"
                                    >

                                        <div
                                            class="ppdb-avatar"
                                        >
                                            <?= e($initial); ?>
                                        </div>


                                        <div>

                                            <div
                                                class="ppdb-student-name"
                                            >
                                                <?= e($nama); ?>
                                            </div>


                                            <?php if (
                                                $email !== ''
                                            ): ?>

                                                <div
                                                    class="ppdb-student-email"
                                                >
                                                    <?= e($email); ?>
                                                </div>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </td>


                                <!-- NISN -->

                                <td>

                                    <?php if (
                                        $nisn !== '-'
                                        &&
                                        $nisn !== ''
                                    ): ?>

                                        <span
                                            class="ppdb-nisn"
                                        >
                                            <?= e($nisn); ?>
                                        </span>

                                    <?php else: ?>

                                        -

                                    <?php endif; ?>

                                </td>


                                <!-- JURUSAN -->

                                <td>
                                    <?= e($jurusan); ?>
                                </td>


                                <!-- STATUS -->

                                <td>
                                    <?= badgeStatus($status); ?>
                                </td>


                                <!-- AKSI -->

                                <td>

                                    <div
                                        class="ppdb-actions"
                                    >


                                        <a
                                            href="ppdb_detail.php?id=<?= $id; ?>"
                                            class="ppdb-action ppdb-action-detail"
                                        >
                                            👁 Detail
                                        </a>


                                        <a
                                            href="ppdb.php?hapus=<?= $id; ?>"
                                            class="ppdb-action ppdb-action-delete"
                                            onclick="return confirm('Yakin ingin menghapus data PPDB ini? Semua file pendaftar yang tersimpan juga akan dihapus.');"
                                        >
                                            🗑 Hapus
                                        </a>


                                    </div>

                                </td>


                            </tr>


                        <?php endforeach; ?>


                        </tbody>

                    </table>

                </div>


            <?php else: ?>


                <div class="ppdb-empty">

                    <div class="ppdb-empty-icon">
                        🎓
                    </div>

                    <h3>
                        Belum Ada Pendaftar
                    </h3>

                    <p>
                        Belum terdapat data pendaftaran PPDB.
                    </p>

                </div>


            <?php endif; ?>


        </div>


    </div>

</main>


</body>

</html>