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

/* Ambil tahun untuk filter */
$tahun_filter = isset($_GET["tahun"]) ? (int) $_GET["tahun"] : 0;

/* Ambil daftar tahun */
$query_tahun = "
    SELECT DISTINCT tahun_lulus
    FROM kenangan_alumni
    WHERE tahun_lulus IS NOT NULL
      AND tahun_lulus != ''
    ORDER BY tahun_lulus DESC
";

$result_tahun = mysqli_query($conn, $query_tahun);

/* Ambil data kenangan */
if ($tahun_filter > 0) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT *
         FROM kenangan_alumni
         WHERE tahun_lulus = ?
         ORDER BY tanggal DESC, id DESC"
    );

    mysqli_stmt_bind_param($stmt, "i", $tahun_filter);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

} else {

    $result = mysqli_query(
        $conn,
        "SELECT *
         FROM kenangan_alumni
         ORDER BY tahun_lulus DESC, tanggal DESC, id DESC"
    );

}

/* Escape */
function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

/* Foto */
function fotoKenangan($foto)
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
        Kenangan Alumni - SMK ISFI Banjarmasin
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
            margin-bottom: 22px;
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

        .filter {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 18px;
            padding: 18px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            box-shadow:
                0 8px 25px rgba(40, 86, 106, 0.05);
        }

        .filter label {
            font-size: 13px;
            font-weight: bold;
        }

        .filter select {
            padding: 10px 13px;
            border: 1px solid #cfe5ed;
            border-radius: 10px;
            background: #fafdfe;
            color: #28566a;
            outline: none;
        }

        .filter button,
        .all-button {
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            background: #55a8c5;
            color: white;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }

        .all-button {
            background: #7fa7b6;
        }

        .kenangan-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .kenangan-card {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 20px;
            overflow: hidden;
            box-shadow:
                0 10px 30px rgba(40, 86, 106, 0.07);
            transition: 0.3s;
        }

        .kenangan-card:hover {
            transform: translateY(-4px);
            box-shadow:
                0 15px 35px rgba(40, 86, 106, 0.12);
        }

        .foto {
            width: 100%;
            height: 210px;
            object-fit: cover;
            display: block;
        }

        .content {
            padding: 20px;
        }

        .tahun {
            display: inline-block;
            background: #e8f7fb;
            color: #428eaa;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 11px;
        }

        .judul {
            font-size: 19px;
            line-height: 1.4;
            margin-bottom: 10px;
        }

        .tanggal {
            color: #7b929d;
            font-size: 12px;
            margin-bottom: 12px;
        }

        .deskripsi {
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

            .kenangan-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 550px) {

            body {
                padding: 15px;
            }

            .kenangan-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>📸 Kenangan Alumni</h1>

        <p>
            Kumpulan kenangan dan dokumentasi
            Alumni SMK ISFI Banjarmasin.
        </p>

    </div>


    <!-- FILTER TAHUN -->

    <form method="GET" class="filter">

        <label for="tahun">
            🎓 Pilih Tahun:
        </label>

        <select name="tahun" id="tahun">

            <option value="0">
                Semua Tahun
            </option>

            <?php while ($tahun = mysqli_fetch_assoc($result_tahun)): ?>

                <option
                    value="<?= e($tahun["tahun_lulus"]); ?>"
                    <?= $tahun_filter == $tahun["tahun_lulus"] ? "selected" : ""; ?>
                >
                    <?= e($tahun["tahun_lulus"]); ?>
                </option>

            <?php endwhile; ?>

        </select>

        <button type="submit">
            Tampilkan
        </button>

        <a
            href="alumni_kenangan.php"
            class="all-button"
        >
            Semua
        </a>

    </form>


    <?php if (mysqli_num_rows($result) > 0): ?>

        <div class="kenangan-grid">

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <div class="kenangan-card">

                    <img
                        src="<?= e(fotoKenangan($row["foto"])); ?>"
                        alt="<?= e($row["judul"]); ?>"
                        class="foto"
                    >

                    <div class="content">

                        <?php if (!empty($row["tahun_lulus"])): ?>

                            <div class="tahun">
                                🎓 Angkatan
                                <?= e($row["tahun_lulus"]); ?>
                            </div>

                        <?php endif; ?>


                        <h2 class="judul">
                            <?= e($row["judul"]); ?>
                        </h2>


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
                📸
            </div>

            <h3>
                Belum Ada Kenangan
            </h3>

            <p style="margin-top: 8px;">
                Belum ada dokumentasi kenangan
                alumni yang ditambahkan admin.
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