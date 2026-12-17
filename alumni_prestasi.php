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

/* Ambil data prestasi alumni */
$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM alumni_prestasi
     ORDER BY tahun_prestasi DESC, id DESC"
);

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

/* Escape */
function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

/* Foto */
function fotoPrestasiAlumni($foto)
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
        Prestasi Alumni - SMK ISFI Banjarmasin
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
            line-height: 1.6;
        }

        .prestasi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .prestasi-card {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 20px;
            overflow: hidden;
            box-shadow:
                0 10px 30px rgba(40, 86, 106, 0.07);
            transition: 0.3s;
        }

        .prestasi-card:hover {
            transform: translateY(-4px);
            box-shadow:
                0 15px 35px rgba(40, 86, 106, 0.12);
        }

        .foto {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
        }

        .content {
            padding: 21px;
        }

        .nama {
            font-size: 20px;
            font-weight: bold;
            color: #28566a;
            margin-bottom: 12px;
        }

        .prestasi {
            font-size: 16px;
            font-weight: bold;
            color: #428eaa;
            line-height: 1.5;
            margin-bottom: 13px;
        }

        .tag-wrapper {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
            margin-bottom: 13px;
        }

        .tag {
            display: inline-block;
            background: #e8f7fb;
            color: #428eaa;
            padding: 6px 9px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: bold;
        }

        .info {
            color: #6f8995;
            font-size: 13px;
            line-height: 1.7;
        }

        .deskripsi {
            border-top: 1px solid #e5f1f5;
            margin-top: 13px;
            padding-top: 13px;
            color: #66808d;
            font-size: 13px;
            line-height: 1.7;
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
            font-size: 48px;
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

            .prestasi-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 550px) {

            body {
                padding: 15px;
            }

            .prestasi-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>🏆 Prestasi Alumni</h1>

        <p>
            Kumpulan prestasi dan pencapaian
            Alumni SMK ISFI Banjarmasin.
        </p>

    </div>


    <?php if (mysqli_num_rows($result) > 0): ?>

        <div class="prestasi-grid">

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <div class="prestasi-card">

                    <img
                        src="<?= e(
                            fotoPrestasiAlumni(
                                $row["foto"]
                            )
                        ); ?>"
                        alt="<?= e($row["nama"]); ?>"
                        class="foto"
                    >


                    <div class="content">

                        <div class="nama">
                            <?= e($row["nama"]); ?>
                        </div>


                        <div class="prestasi">
                            🏆 <?= e($row["prestasi"]); ?>
                        </div>


                        <div class="tag-wrapper">

                            <?php if (!empty($row["tingkat"])): ?>

                                <span class="tag">
                                    <?= e($row["tingkat"]); ?>
                                </span>

                            <?php endif; ?>


                            <?php if (!empty($row["tahun_prestasi"])): ?>

                                <span class="tag">
                                    📅 <?= e(
                                        $row["tahun_prestasi"]
                                    ); ?>
                                </span>

                            <?php endif; ?>

                        </div>


                        <div class="info">

                            🎓 Tahun Lulus:
                            <strong>
                                <?= e($row["tahun_lulus"]); ?>
                            </strong>

                        </div>


                        <?php if (!empty($row["deskripsi"])): ?>

                            <div class="deskripsi">
                                <?= e($row["deskripsi"]); ?>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">

            <div class="empty-icon">
                🏆
            </div>

            <h3>
                Belum Ada Prestasi
            </h3>

            <p style="margin-top: 8px;">
                Belum ada prestasi alumni
                yang ditambahkan oleh admin.
            </p>

        </div>

    <?php endif; ?>


    <a
        href="alumni_dashboard.php"
        class="back"
    >
        ← Kembali ke Dashboard
    </a>

</div>

</body>
</html>