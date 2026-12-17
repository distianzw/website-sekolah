
<?php
session_start();

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama"] ?? "");
    $tahun_lulus = (int)($_POST["tahun_lulus"] ?? 0);
    $prestasi = trim($_POST["prestasi"] ?? "");
    $tingkat = trim($_POST["tingkat"] ?? "");
    $tahun_prestasi = !empty($_POST["tahun_prestasi"])
        ? (int)$_POST["tahun_prestasi"]
        : null;
    $deskripsi = trim($_POST["deskripsi"] ?? "");

    $fotoBaru = "";

    if ($nama === "" || $tahun_lulus <= 0 || $prestasi === "") {
        $pesan = "Nama, tahun lulus, dan prestasi wajib diisi.";
    } else {

        // Upload foto
        if (
            isset($_FILES["foto"]) &&
            $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                $pesan = "Terjadi kesalahan saat mengunggah foto.";
            } else {

                $namaFile = $_FILES["foto"]["name"];
                $tmpFile = $_FILES["foto"]["tmp_name"];
                $ukuran = $_FILES["foto"]["size"];

                $ext = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
                $allowed = ["jpg", "jpeg", "png", "webp"];

                if (!in_array($ext, $allowed, true)) {
                    $pesan = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
                } elseif ($ukuran > 2 * 1024 * 1024) {
                    $pesan = "Ukuran foto maksimal 2 MB.";
                } else {

                    $folder = "../assets/images/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0775, true);
                    }

                    $fotoBaru = uniqid("prestasi_", true) . "." . $ext;
                    $tujuan = $folder . $fotoBaru;

                    if (!move_uploaded_file($tmpFile, $tujuan)) {
                        $pesan = "Foto gagal diunggah.";
                        $fotoBaru = "";
                    }
                }
            }
        }

        // Simpan ke database
        if ($pesan === "") {

            $query = mysqli_prepare(
                $conn,
                "INSERT INTO alumni_prestasi
                (nama, tahun_lulus, prestasi, tingkat,
                tahun_prestasi, foto, deskripsi)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$query) {
                $pesan = "Query database gagal disiapkan.";
            } else {

                mysqli_stmt_bind_param(
                    $query,
                    "sississ",
                    $nama,
                    $tahun_lulus,
                    $prestasi,
                    $tingkat,
                    $tahun_prestasi,
                    $fotoBaru,
                    $deskripsi
                );

                if (mysqli_stmt_execute($query)) {
                    header("Location: alumni_prestasi.php");
                    exit;
                } else {
                    if ($fotoBaru && file_exists("../assets/images/" . $fotoBaru)) {
                        unlink("../assets/images/" . $fotoBaru);
                    }

                    $pesan = "Data prestasi gagal disimpan: " .
                             mysqli_stmt_error($query);
                }

                mysqli_stmt_close($query);
            }
        }
    }
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Prestasi Alumni</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    font-family: Arial, sans-serif;
    background: #f0f8ff;
    color: #263449;
}

.container {
    max-width: 720px;
    margin: auto;
}

.box {
    background: white;
    padding: 32px;
    border-radius: 18px;
    box-shadow: 0 8px 30px rgba(0,0,0,.06);
}

h2 {
    color: #1769e8;
    margin: 0 0 10px;
}

.info {
    color: #78869a;
    font-size: 14px;
    margin-bottom: 25px;
}

label {
    display: block;
    font-weight: bold;
    margin: 18px 0 8px;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce5ef;
    border-radius: 10px;
    font-size: 14px;
    font-family: Arial, sans-serif;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #1769e8;
    box-shadow: 0 0 0 3px rgba(23,105,232,.08);
}

textarea {
    min-height: 120px;
    resize: vertical;
}

small {
    display: block;
    color: #8994a5;
    margin-top: 7px;
}

.pesan {
    background: #fff0f0;
    color: #b32626;
    padding: 13px;
    border-radius: 10px;
    margin-bottom: 15px;
    font-size: 14px;
}

.btn {
    width: 100%;
    border: none;
    border-radius: 10px;
    padding: 14px;
    margin-top: 25px;
    background: #1769e8;
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.btn:hover {
    background: #0954c7;
}

.kembali {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #1769e8;
    text-decoration: none;
}

@media(max-width:550px) {
    .box {
        padding: 22px;
    }
}
</style>
</head>

<body>

<div class="container">
<div class="box">

    <h2>🏆 Tambah Alumni Berprestasi</h2>

    <p class="info">
        Masukkan informasi prestasi alumni SMK ISFI Banjarmasin.
    </p>

    <?php if ($pesan !== ""): ?>
        <div class="pesan"><?= e($pesan); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Nama Alumni</label>
        <input
            type="text"
            name="nama"
            placeholder="Contoh: Karima Azzahra"
            required
            value="<?= e($_POST["nama"] ?? ""); ?>"
        >

        <label>Tahun Lulus</label>
        <input
            type="number"
            name="tahun_lulus"
            min="1900"
            max="2100"
            placeholder="Contoh: 2026"
            required
            value="<?= e($_POST["tahun_lulus"] ?? ""); ?>"
        >

        <label>Prestasi</label>
        <input
            type="text"
            name="prestasi"
            placeholder="Contoh: Juara 1 Lomba Karya Tulis"
            required
            value="<?= e($_POST["prestasi"] ?? ""); ?>"
        >

        <label>Tingkat Prestasi</label>
        <select name="tingkat">
            <option value="">-- Pilih Tingkat --</option>
            <?php
            $tingkatList = [
                "Sekolah",
                "Kecamatan",
                "Kota",
                "Provinsi",
                "Nasional",
                "Internasional"
            ];

            foreach ($tingkatList as $item):
            ?>
                <option
                    value="<?= e($item); ?>"
                    <?= (($_POST["tingkat"] ?? "") === $item) ? "selected" : ""; ?>
                >
                    <?= e($item); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Tahun Prestasi</label>
        <input
            type="number"
            name="tahun_prestasi"
            min="1900"
            max="2100"
            placeholder="Contoh: 2026"
            value="<?= e($_POST["tahun_prestasi"] ?? ""); ?>"
        >

        <label>Foto Alumni</label>
        <input
            type="file"
            name="foto"
            accept=".jpg,.jpeg,.png,.webp"
        >
        <small>Format JPG, JPEG, PNG, WEBP. Maksimal 2 MB.</small>

        <label>Deskripsi</label>
        <textarea
            name="deskripsi"
            placeholder="Ceritakan tentang prestasi alumni..."
        ><?= e($_POST["deskripsi"] ?? ""); ?></textarea>

        <button type="submit" class="btn">
            <i class="fa-solid fa-floppy-disk"></i>
            Simpan Prestasi
        </button>

    </form>

    <a href="alumni_prestasi.php" class="kembali">
        ← Kembali ke Prestasi Alumni
    </a>

</div>
</div>

</body>
</html>
