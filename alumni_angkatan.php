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

/* Ambil daftar tahun lulus */
$query = "
    SELECT tahun_lulus, COUNT(*) AS jumlah
    FROM alumni
    WHERE tahun_lulus IS NOT NULL
      AND tahun_lulus != ''
    GROUP BY tahun_lulus
    ORDER BY tahun_lulus DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data angkatan: " . mysqli_error($conn));
}

/* Fungsi escape */
function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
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

    <title>Angkatan Alumni - SMK ISFI Banjarmasin</title>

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
            max-width: 1000px;
            margin: auto;
        }

        .header {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 22px;
            padding: 28px 30px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(40, 86, 106, 0.08);
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 7px;
        }

        .header p {
            color: #6f8995;
            font-size: 14px;
        }

        .info {
            background: #e5f7fc;
            border: 1px solid #cfeaf2;
            border-radius: 16px;
            padding: 17px 20px;
            margin-bottom: 25px;
            color: #4f7281;
            font-size: 14px;
            line-height: 1.6;
        }

        .angkatan-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .angkatan-card {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 20px;
            padding: 28px 22px;
            text-align: center;
            text-decoration: none;
            color: #28566a;
            box-shadow: 0 10px 30px rgba(40, 86, 106, 0.07);
            transition: 0.3s;
        }

        .angkatan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(40, 86, 106, 0.13);
            border-color: #9ed4e5;
        }

        .icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 15px;
            border-radius: 18px;
            background: #e8f7fb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }

        .tahun {
            font-size: 27px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #28566a;
        }

        .jumlah {
            color: #6f8995;
            font-size: 14px;
        }

        .empty {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            color: #6f8995;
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

        @media (max-width: 750px) {
            .angkatan-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 500px) {
            body {
                padding: 15px;
            }

            .angkatan-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>🎓 Angkatan Alumni</h1>
        <p>
            Lihat alumni berdasarkan tahun kelulusan
            di SMK ISFI Banjarmasin.
        </p>
    </div>

    <div class="info">
        Pilih salah satu tahun angkatan untuk melihat
        daftar alumni yang lulus pada tahun tersebut.
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <div class="angkatan-grid">

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <a
                    href="alumni_angkatan_detail.php?tahun=<?= urlencode($row["tahun_lulus"]); ?>"
                    class="angkatan-card"
                >

                    <div class="icon">
                        🎓
                    </div>

                    <div class="tahun">
                        <?= e($row["tahun_lulus"]); ?>
                    </div>

                    <div class="jumlah">
                        <?= e($row["jumlah"]); ?> Alumni
                    </div>

                </a>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">
            <h3>Belum ada data angkatan</h3>

            <p style="margin-top: 8px;">
                Data alumni belum tersedia.
            </p>
        </div>

    <?php endif; ?>

    <a href="alumni_dashboard.php" class="back">
        ← Kembali ke Dashboard
    </a>

</div>

</body>
</html>