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

/* Ambil agenda alumni */
$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM alumni_agenda
     ORDER BY tanggal DESC, id DESC"
);

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

/* Escape */
function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

/* Foto */
function fotoAgenda($foto)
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
        Agenda Alumni - SMK ISFI Banjarmasin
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
            max-width: 1050px;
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

        .agenda-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .agenda-card {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 20px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 240px 1fr;
            box-shadow:
                0 10px 30px rgba(40, 86, 106, 0.07);
            transition: 0.3s;
        }

        .agenda-card:hover {
            transform: translateY(-3px);
            box-shadow:
                0 15px 35px rgba(40, 86, 106, 0.12);
        }

        .foto {
            width: 100%;
            height: 100%;
            min-height: 230px;
            object-fit: cover;
            display: block;
        }

        .content {
            padding: 25px;
        }

        .tanggal {
            display: inline-block;
            background: #e8f7fb;
            color: #428eaa;
            padding: 7px 11px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 13px;
        }

        .judul {
            font-size: 22px;
            line-height: 1.4;
            margin-bottom: 13px;
            color: #28566a;
        }

        .lokasi {
            color: #4f7281;
            font-size: 13px;
            margin-bottom: 15px;
            padding: 11px 13px;
            background: #f8fcfd;
            border-radius: 10px;
        }

        .isi {
            color: #66808d;
            font-size: 14px;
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

        @media (max-width: 700px) {

            body {
                padding: 15px;
            }

            .agenda-card {
                grid-template-columns: 1fr;
            }

            .foto {
                height: 220px;
                min-height: auto;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>📅 Agenda Alumni</h1>

        <p>
            Informasi kegiatan dan agenda
            Alumni SMK ISFI Banjarmasin.
        </p>

    </div>


    <?php if (mysqli_num_rows($result) > 0): ?>

        <div class="agenda-list">

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <div class="agenda-card">

                    <img
                        src="<?= e(
                            fotoAgenda($row["foto"])
                        ); ?>"
                        alt="<?= e($row["judul"]); ?>"
                        class="foto"
                    >

                    <div class="content">

                        <?php if (!empty($row["tanggal"])): ?>

                            <div class="tanggal">

                                📅
                                <?= e(
                                    date(
                                        "d M Y",
                                        strtotime($row["tanggal"])
                                    )
                                ); ?>

                            </div>

                        <?php endif; ?>


                        <h2 class="judul">

                            <?= e($row["judul"]); ?>

                        </h2>


                        <?php if (!empty($row["lokasi"])): ?>

                            <div class="lokasi">

                                📍
                                <strong>Lokasi:</strong>

                                <?= e($row["lokasi"]); ?>

                            </div>

                        <?php endif; ?>


                        <?php if (!empty($row["isi"])): ?>

                            <div class="isi">

                                <?= e($row["isi"]); ?>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">

            <div class="empty-icon">
                📅
            </div>

            <h3>
                Belum Ada Agenda
            </h3>

            <p style="margin-top: 8px;">
                Belum ada agenda alumni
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