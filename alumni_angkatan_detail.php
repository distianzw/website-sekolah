<?php
session_start();
include "config/database.php";

/* Cek login alumni */
if (
    !isset($_SESSION["alumni_login"]) ||
    $_SESSION["alumni_login"] !== true ||
    !isset($_SESSION["alumni_id"])
) {
    header("Location: alumni_login.php");
    exit;
}

/* Ambil tahun dari URL */
$tahun = isset($_GET["tahun"]) ? (int) $_GET["tahun"] : 0;

if ($tahun <= 0) {
    header("Location: alumni_angkatan.php");
    exit;
}

/* Ambil alumni berdasarkan tahun lulus */
$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM alumni
     WHERE tahun_lulus = ?
     ORDER BY nama ASC"
);

mysqli_stmt_bind_param($stmt, "i", $tahun);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

/* Fungsi escape */
function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

/* Fungsi foto */
function fotoAlumni($foto)
{
    $foto = trim($foto ?? "");

    if ($foto === "") {
        return "assets/images/logo.png";
    }

    if (
        strpos($foto, "http://") === 0 ||
        strpos($foto, "https://") === 0
    ) {
        return $foto;
    }

    if (strpos($foto, "assets/") === 0) {
        return $foto;
    }

    return "assets/images/" . basename($foto);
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
        Alumni Tahun <?= e($tahun); ?> -
        SMK ISFI Banjarmasin
    </title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #eefaff;
            color: #28566a;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 22px;
            padding: 28px 30px;
            margin-bottom: 25px;
            box-shadow:
                0 10px 30px rgba(40, 86, 106, 0.08);
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .header p {
            color: #6f8995;
            font-size: 14px;
        }

        .total {
            display: inline-block;
            margin-top: 15px;
            background: #e5f7fc;
            color: #428eaa;
            padding: 8px 13px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: bold;
        }

        .alumni-grid {
            display: grid;
            grid-template-columns:
                repeat(3, 1fr);
            gap: 22px;
        }

        .alumni-card {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 20px;
            padding: 22px;
            box-shadow:
                0 10px 30px rgba(40, 86, 106, 0.07);
            transition: 0.3s;
        }

        .alumni-card:hover {
            transform: translateY(-4px);
            box-shadow:
                0 15px 35px rgba(40, 86, 106, 0.12);
        }

        .foto-wrapper {
            text-align: center;
            margin-bottom: 17px;
        }

        .foto {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #e7f7fb;
        }

        .nama {
            text-align: center;
            font-size: 19px;
            font-weight: bold;
            color: #28566a;
            margin-bottom: 12px;
        }

        .info {
            background: #f8fcfd;
            border-radius: 12px;
            padding: 13px;
            margin-top: 10px;
        }

        .info-label {
            display: block;
            font-size: 11px;
            color: #7b929d;
            margin-bottom: 5px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .info-value {
            color: #4f7281;
            font-size: 13px;
            line-height: 1.5;
        }

        .cerita {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #e5f1f5;
            color: #66808d;
            font-size: 13px;
            line-height: 1.6;
            white-space: pre-line;
        }

        .empty {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 20px;
            padding: 45px 25px;
            text-align: center;
            color: #6f8995;
        }

        .empty-icon {
            font-size: 45px;
            margin-bottom: 15px;
        }

        .back {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 20px;
            background: #55a8c5;
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .back:hover {
            background: #428eaa;
            transform: translateY(-2px);
        }

        @media (max-width: 850px) {

            .alumni-grid {
                grid-template-columns:
                    repeat(2, 1fr);
            }

        }

        @media (max-width: 550px) {

            body {
                padding: 15px;
            }

            .alumni-grid {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 23px;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>
            🎓 Alumni Tahun <?= e($tahun); ?>
        </h1>

        <p>
            Daftar alumni SMK ISFI Banjarmasin
            yang lulus pada tahun <?= e($tahun); ?>.
        </p>

        <span class="total">
            <?= mysqli_num_rows($result); ?> Alumni
        </span>

    </div>


    <?php if (mysqli_num_rows($result) > 0): ?>

        <div class="alumni-grid">

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <div class="alumni-card">

                    <div class="foto-wrapper">

                        <img
                            src="<?= e(fotoAlumni($row["foto"])); ?>"
                            alt="Foto <?= e($row["nama"]); ?>"
                            class="foto"
                        >

                    </div>


                    <div class="nama">
                        <?= e($row["nama"]); ?>
                    </div>


                    <div class="info">

                        <span class="info-label">
                            🎓 Tahun Lulus
                        </span>

                        <div class="info-value">
                            <?= e($row["tahun_lulus"]); ?>
                        </div>

                    </div>


                    <div class="info">

                        <span class="info-label">
                            💼 Pekerjaan / Status
                        </span>

                        <div class="info-value">

                            <?= e(
                                $row["pekerjaan"]
                                ?: "Belum diisi"
                            ); ?>

                        </div>

                    </div>


                    <?php if (!empty($row["cerita"])): ?>

                        <div class="cerita">

                            <strong>
                                📖 Cerita:
                            </strong>

                            <br>

                            <?= e($row["cerita"]); ?>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">

            <div class="empty-icon">
                🎓
            </div>

            <h3>
                Belum Ada Alumni
            </h3>

            <p style="margin-top: 8px;">
                Belum ada data alumni untuk
                tahun <?= e($tahun); ?>.
            </p>

        </div>

    <?php endif; ?>


    <a
        href="alumni_angkatan.php"
        class="back"
    >
        ← Kembali ke Angkatan
    </a>

</div>

</body>
</html>