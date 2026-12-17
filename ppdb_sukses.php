<?php

session_start();

require_once __DIR__ . '/config/database.php';

/* ================= CEK LOGIN ================= */

if (!isset($_SESSION['ppdb_id'])) {
    header('Location: ppdb_login.php');
    exit;
}

$id = (int) $_SESSION['ppdb_id'];


/* ================= FUNGSI ESCAPE ================= */

function e($v)
{
    return htmlspecialchars(
        (string) $v,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* ================= AMBIL DATA PENDAFTAR ================= */

$stmt = mysqli_prepare(
    $conn,
    'SELECT * FROM ppdb WHERE id = ? LIMIT 1'
);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* ================= CEK DATA ================= */

if (!$data) {
    session_unset();
    session_destroy();

    header('Location: ppdb_login.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| Jika belum mengirim pendaftaran
|--------------------------------------------------------------------------
*/

if (
    empty($data['nomor_pendaftaran']) ||
    $data['status'] === 'Draft'
) {
    header('Location: ppdb.php');
    exit;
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

    <title>Pendaftaran Berhasil - PPDB SMK ISFI</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;

            display: grid;
            place-items: center;

            padding: 20px;

            background:
                linear-gradient(
                    135deg,
                    #eaf8fc,
                    #d7f0f8
                );

            color: #28566a;
        }

        .box {
            width: 100%;
            max-width: 650px;

            background: #ffffff;

            border-radius: 24px;

            padding: 42px;

            text-align: center;

            box-shadow:
                0 20px 50px
                rgba(40, 86, 106, 0.15);
        }

        .icon {
            width: 78px;
            height: 78px;

            margin: 0 auto 18px;

            border-radius: 50%;

            display: grid;
            place-items: center;

            background: #e3f6ed;

            font-size: 40px;

            color: #42a76b;
        }

        .box h1 {
            margin: 0 0 10px;

            font-size: 28px;

            color: #28566a;
        }

        .sub {
            color: #71838b;

            line-height: 1.7;

            margin-bottom: 20px;
        }

        .number {
            font-size: 25px;

            font-weight: 800;

            color: #28566a;

            background: #f2fafc;

            border: 1px solid #d9edf3;

            padding: 18px;

            border-radius: 14px;

            margin: 25px 0;
        }

        .data {
            text-align: left;

            background: #f8fcfd;

            border-radius: 14px;

            padding: 18px;

            margin-bottom: 20px;
        }

        .row {
            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            padding: 11px 0;

            border-bottom:
                1px solid #e5edf0;
        }

        .row:last-child {
            border-bottom: none;
        }

        .label {
            color: #71838b;
        }

        .value {
            font-weight: bold;

            color: #28566a;

            text-align: right;
        }

        .status {
            display: inline-block;

            padding: 7px 12px;

            border-radius: 20px;

            background: #fff2d8;

            color: #9a6b15;

            font-size: 12px;

            font-weight: bold;
        }

        .btn {
            display: inline-block;

            padding: 13px 22px;

            margin: 4px;

            background: #5da9c6;

            color: #ffffff;

            text-decoration: none;

            border-radius: 10px;

            font-weight: bold;

            transition: all 0.3s ease;
        }

        .btn:hover {
            background: #28566a;

            transform: translateY(-2px);

            box-shadow:
                0 6px 15px
                rgba(40, 86, 106, 0.18);
        }

        @media (max-width: 600px) {

            .box {
                padding: 28px 20px;

                border-radius: 20px;
            }

            .box h1 {
                font-size: 23px;
            }

            .number {
                font-size: 20px;
            }

            .row {
                flex-direction: column;

                align-items: flex-start;

                gap: 4px;
            }

            .value {
                text-align: left;
            }

            .btn {
                display: block;

                width: 100%;

                margin: 8px 0;
            }

        }

    </style>

</head>


<body>


<div class="box">


    <!-- ICON -->

    <div class="icon">
        ✓
    </div>


    <!-- JUDUL -->

    <h1>
        Pendaftaran Berhasil! 🎉
    </h1>


    <!-- PESAN -->

    <p class="sub">

        Data PPDB kamu sudah berhasil dikirim
        dan sedang menunggu verifikasi admin sekolah.

    </p>


    <!-- NOMOR PENDAFTARAN -->

    <div class="number">

        Nomor Pendaftaran

        <br>

        <?= e($data['nomor_pendaftaran']) ?>

    </div>


    <!-- DATA PENDAFTAR -->

    <div class="data">


        <div class="row">

            <span class="label">
                Nama
            </span>

            <span class="value">
                <?= e($data['nama']) ?>
            </span>

        </div>


        <div class="row">

            <span class="label">
                NISN
            </span>

            <span class="value">
                <?= e($data['nisn']) ?>
            </span>

        </div>


        <div class="row">

            <span class="label">
                Jurusan
            </span>

            <span class="value">
                <?= e($data['jurusan'] ?? '-') ?>
            </span>

        </div>


        <div class="row">

            <span class="label">
                Status
            </span>

            <span class="value">

                <span class="status">
                    <?= e($data['status']) ?>
                </span>

            </span>

        </div>


        <?php if (!empty($data['tanggal_submit'])): ?>

            <div class="row">

                <span class="label">
                    Tanggal Pengiriman
                </span>

                <span class="value">
                    <?= e($data['tanggal_submit']) ?>
                </span>

            </div>

        <?php endif; ?>


    </div>


    <!-- INFORMASI -->

    <p class="sub">

        Simpan nomor pendaftaran kamu.
        Nomor tersebut dapat digunakan sebagai
        referensi saat melakukan pengecekan pendaftaran.

    </p>


    <!-- BUTTON -->

    <a
        href="ppdb.php"
        class="btn"
    >
        Kembali ke Dashboard
    </a>


    <a
        href="index.php"
        class="btn"
    >
        Website Sekolah
    </a>


</div>


</body>

</html>