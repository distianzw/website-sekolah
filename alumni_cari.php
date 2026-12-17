
<?php
session_start();
include "config/database.php";

/* ================= CEK LOGIN ALUMNI ================= */

if (
    !isset($_SESSION["alumni_login"]) ||
    $_SESSION["alumni_login"] !== true ||
    !isset($_SESSION["alumni_id"])
) {
    header("Location: alumni_login.php");
    exit;
}

/* ================= FUNGSI ESCAPE ================= */

function e($text)
{
    return htmlspecialchars((string)($text ?? ""), ENT_QUOTES, "UTF-8");
}

/* ================= FUNGSI FOTO ALUMNI ================= */

function fotoAlumni($foto)
{
    $foto = trim((string)($foto ?? ""));

    if ($foto === "") {
        return "assets/images/logo.png";
    }

    // Jika foto menggunakan URL
    if (
        strpos($foto, "http://") === 0 ||
        strpos($foto, "https://") === 0
    ) {
        return $foto;
    }

    // Rapikan format alamat foto
    $foto = str_replace("\\", "/", $foto);
    $foto = preg_replace('#^(\./|(\.\./)+)#', '', $foto);

    // Jika database menyimpan alamat assets/images/...
    if (strpos($foto, "assets/") === 0) {
        $kandidat = [$foto];
    } else {
        // Jika database hanya menyimpan nama file
        $namaFile = basename($foto);

        $kandidat = [
            "assets/images/" . $namaFile,
            "assets/images/alumni/" . $namaFile
        ];
    }

    // Cari file yang benar-benar tersedia
    foreach ($kandidat as $path) {
        $lokasiFile = __DIR__ . "/" . $path;

        if (is_file($lokasiFile)) {
            return $path;
        }
    }

    // Jika tidak ditemukan, tampilkan logo
    return "assets/images/logo.png";
}

/* ================= PENCARIAN ALUMNI ================= */

$keyword = trim($_GET["keyword"] ?? "");

if ($keyword !== "") {

    $search = "%" . $keyword . "%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT *
         FROM alumni
         WHERE nama LIKE ?
         OR tahun_lulus LIKE ?
         ORDER BY tahun_lulus DESC, nama ASC"
    );

    if (!$stmt) {
        die("Query pencarian gagal: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "ss", $search, $search);

} else {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT *
         FROM alumni
         ORDER BY tahun_lulus DESC, nama ASC"
    );

    if (!$stmt) {
        die("Query alumni gagal: " . mysqli_error($conn));
    }
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cari Alumni - SMK ISFI Banjarmasin</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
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
            padding: 28px;
            border-radius: 22px;
            margin-bottom: 20px;
            border: 1px solid #dceef4;
            box-shadow: 0 10px 30px rgba(40, 86, 106, 0.08);
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .header p {
            color: #6f8995;
            font-size: 14px;
        }

        .search-box {
            background: white;
            padding: 20px;
            border-radius: 18px;
            margin-bottom: 25px;
            border: 1px solid #dceef4;
            box-shadow: 0 8px 25px rgba(40, 86, 106, 0.06);
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        .search-input {
            flex: 1;
            padding: 13px 15px;
            border: 1px solid #cfe5ed;
            border-radius: 11px;
            outline: none;
            font-size: 14px;
        }

        .search-input:focus {
            border-color: #55a8c5;
        }

        .btn-search {
            border: none;
            background: #55a8c5;
            color: white;
            padding: 13px 22px;
            border-radius: 11px;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-search:hover {
            background: #428eaa;
            transform: translateY(-2px);
        }

        .result-info {
            margin-bottom: 15px;
            color: #6f8995;
            font-size: 14px;
        }

        .alumni-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        .alumni-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid #dceef4;
            box-shadow: 0 10px 30px rgba(40, 86, 106, 0.07);
            transition: 0.3s;
        }

        .alumni-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 35px rgba(40, 86, 106, 0.12);
        }

        .photo-wrapper {
            width: 100%;
            height: 230px;
            background: #e8f5f9;
            overflow: hidden;
        }

        .alumni-photo {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .alumni-content {
            padding: 20px;
        }

        .alumni-name {
            font-size: 19px;
            margin-bottom: 10px;
            color: #28566a;
        }

        .tahun {
            display: inline-block;
            background: #e8f7fb;
            color: #428eaa;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .pekerjaan {
            color: #557985;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .cerita {
            color: #718995;
            font-size: 13px;
            line-height: 1.6;
        }

        .empty {
            background: white;
            border-radius: 20px;
            padding: 45px 20px;
            text-align: center;
            border: 1px solid #dceef4;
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

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .search-form {
                flex-direction: column;
            }

            .btn-search {
                width: 100%;
            }

            .alumni-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>🔎 Cari Alumni</h1>
        <p>Cari alumni berdasarkan nama atau tahun kelulusan.</p>
    </div>

    <div class="search-box">
        <form method="GET" class="search-form">

            <input
                type="text"
                name="keyword"
                class="search-input"
                placeholder="Cari nama atau tahun lulus..."
                value="<?= e($keyword); ?>"
            >

            <button type="submit" class="btn-search">
                🔎 Cari
            </button>

        </form>
    </div>

    <div class="result-info">

        <?php if ($keyword !== ""): ?>

            Hasil pencarian untuk:
            <strong>"<?= e($keyword); ?>"</strong>

        <?php else: ?>

            Daftar seluruh alumni

        <?php endif; ?>

    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <div class="alumni-grid">

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <div class="alumni-card">

                    <div class="photo-wrapper">

                        <img
                            src="<?= e(fotoAlumni($row["foto"])); ?>"
                            alt="<?= e($row["nama"]); ?>"
                            class="alumni-photo"
                            onerror="this.onerror=null;this.src='assets/images/logo.png';"
                        >

                    </div>

                    <div class="alumni-content">

                        <h2 class="alumni-name">
                            <?= e($row["nama"]); ?>
                        </h2>

                        <?php if (!empty($row["tahun_lulus"])): ?>

                            <div class="tahun">
                                🎓 Tahun Lulus:
                                <?= e($row["tahun_lulus"]); ?>
                            </div>

                        <?php endif; ?>

                        <?php if (!empty($row["pekerjaan"])): ?>

                            <div class="pekerjaan">
                                💼 <strong>Pekerjaan:</strong>
                                <?= e($row["pekerjaan"]); ?>
                            </div>

                        <?php endif; ?>

                        <?php if (!empty($row["cerita"])): ?>

                            <div class="cerita">
                                <?= e($row["cerita"]); ?>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">

            <div class="empty-icon">🔎</div>

            <h3>Alumni Tidak Ditemukan</h3>

            <p style="margin-top: 8px;">
                Tidak ada alumni yang sesuai dengan pencarian.
            </p>

        </div>

    <?php endif; ?>

    <a href="alumni_dashboard.php" class="back">
        ← Kembali ke Dashboard
    </a>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
