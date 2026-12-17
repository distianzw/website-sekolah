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

$alumni_id = (int) $_SESSION["alumni_id"];

/* Ambil data alumni */
$stmt = mysqli_prepare(
    $conn,
    "SELECT a.*,
        (SELECT aa.email FROM alumni_akun aa
         WHERE aa.alumni_id = a.id
         ORDER BY aa.id DESC LIMIT 1) AS email_akun
     FROM alumni a WHERE a.id = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $alumni_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$alumni = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$alumni) {
    session_unset();
    session_destroy();

    header("Location: alumni_login.php");
    exit;
}

/* Fungsi escape */
function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

/* Foto alumni */
$foto = trim($alumni["foto"] ?? "");

if ($foto === "") {
    $foto_url = "assets/images/logo.png";
} elseif (
    strpos($foto, "http://") === 0 ||
    strpos($foto, "https://") === 0
) {
    $foto_url = $foto;
} elseif (strpos($foto, "assets/") === 0) {
    $foto_url = $foto;
} else {
    $foto_url = "assets/images/" . basename($foto);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Saya - Alumni SMK ISFI Banjarmasin</title>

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
            max-width: 950px;
            margin: auto;
        }

        .header {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 22px;
            padding: 25px 30px;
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

        .profile-card {
            background: white;
            border: 1px solid #dceef4;
            border-radius: 22px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(40, 86, 106, 0.08);
        }

        .profile-top {
            display: flex;
            align-items: center;
            gap: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid #e5f1f5;
            margin-bottom: 30px;
        }

        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 20px;
            object-fit: cover;
            border: 5px solid #e7f7fb;
        }

        .profile-name {
            flex: 1;
        }

        .profile-name h2 {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .profile-name p {
            color: #66808d;
            margin-bottom: 7px;
            font-size: 15px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .info-box {
            background: #f8fcfd;
            border: 1px solid #e1f0f4;
            border-radius: 15px;
            padding: 18px;
        }

        .info-box .label {
            display: block;
            font-size: 12px;
            color: #6f8995;
            margin-bottom: 7px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .info-box .value {
            font-size: 15px;
            color: #28566a;
            font-weight: 600;
        }

        .story {
            margin-top: 25px;
            background: #f8fcfd;
            border: 1px solid #e1f0f4;
            border-radius: 15px;
            padding: 20px;
        }

        .story h3 {
            margin-bottom: 10px;
            font-size: 17px;
        }

        .story p {
            color: #66808d;
            line-height: 1.7;
            font-size: 14px;
            white-space: pre-line;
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

        @media (max-width: 650px) {
            body {
                padding: 15px;
            }

            .profile-card {
                padding: 22px;
            }

            .profile-top {
                flex-direction: column;
                text-align: center;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Profil Saya</h1>
        <p>Informasi profil Alumni SMK ISFI Banjarmasin</p>
    </div>

    <div class="profile-card">

        <div class="profile-top">

            <img
                src="<?= e($foto_url); ?>"
                alt="Foto <?= e($alumni["nama"]); ?>"
                class="profile-photo"
            >

            <div class="profile-name">
                <h2><?= e($alumni["nama"]); ?></h2>

                <p>
                    🎓 Angkatan / Tahun Lulus:
                    <strong><?= e($alumni["tahun_lulus"]); ?></strong>
                </p>

                <p>
                    💼 <?= e($alumni["pekerjaan"] ?: "Belum diisi"); ?>
                </p>
            </div>

        </div>

        <div class="info-grid">

            <div class="info-box">
                <span class="label">Nama Lengkap</span>
                <div class="value">
                    <?= e($alumni["nama"]); ?>
                </div>
            </div>

            <div class="info-box">
                <span class="label">Email Akun</span>
                <div class="value">
                    <?= e($alumni["email_akun"] ?: "Belum tersedia"); ?>
                </div>
            </div>

            <div class="info-box">
                <span class="label">Jurusan</span>
                <div class="value">
                    <?= e($alumni["jurusan"] ?: "Belum diisi"); ?>
                </div>
            </div>

            <div class="info-box">
                <span class="label">Tahun Lulus</span>
                <div class="value">
                    <?= e($alumni["tahun_lulus"]); ?>
                </div>
            </div>

            <div class="info-box">
                <span class="label">Pekerjaan / Status</span>
                <div class="value">
                    <?= e($alumni["pekerjaan"] ?: "Belum diisi"); ?>
                </div>
            </div>

            <div class="info-box">
                <span class="label">ID Alumni</span>
                <div class="value">
                    <?= e($alumni["id"]); ?>
                </div>
            </div>

        </div>

        <div class="story">
            <h3>📖 Cerita Alumni</h3>

            <p>
                <?= e(
                    $alumni["cerita"]
                    ?: "Belum ada cerita alumni yang ditambahkan."
                ); ?>
            </p>
        </div>

        <a href="alumni_dashboard.php" class="back">
            ← Kembali ke Dashboard
        </a>

    </div>

</div>

</body>
</html>