
<?php
session_start();

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $judul = trim($_POST["judul"] ?? "");
    $isi = trim($_POST["isi"] ?? "");
    $tanggal = $_POST["tanggal"] ?? "";
    $lokasi = trim($_POST["lokasi"] ?? "");

    $foto = null;

    if ($judul === "" || $isi === "" || $tanggal === "") {
        $pesan = "Judul, isi agenda, dan tanggal wajib diisi.";
    }

    // Upload foto
    if ($pesan === "" && isset($_FILES["foto"]) &&
        $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
            $pesan = "Foto gagal diunggah.";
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

                $foto = uniqid("agenda_", true) . "." . $ext;

                if (!move_uploaded_file($tmpFile, $folder . $foto)) {
                    $pesan = "Foto gagal disimpan.";
                    $foto = null;
                }
            }
        }
    }

    if ($pesan === "") {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO alumni_agenda
            (judul, isi, tanggal, lokasi, foto)
            VALUES (?, ?, ?, ?, ?)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $judul,
                $isi,
                $tanggal,
                $lokasi,
                $foto
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: alumni_agenda.php");
                exit;
            } else {
                $pesan = "Gagal menyimpan agenda.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $pesan = "Query database gagal disiapkan.";
        }

        // Hapus foto jika penyimpanan gagal
        if ($pesan !== "" && !empty($foto)) {
            $path = "../assets/images/" . $foto;
            if (is_file($path)) {
                unlink($path);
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
<title>Tambah Agenda Alumni</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    font-family: Arial, sans-serif;
    background: #eefaff;
    color: #263449;
}

.container {
    max-width: 720px;
    margin: auto;
}

.card {
    background: white;
    padding: 32px;
    border-radius: 18px;
    box-shadow: 0 8px 30px rgba(0,0,0,.06);
}

h2 {
    margin-top: 0;
    color: #1769e8;
}

.info {
    color: #78869a;
    font-size: 14px;
    margin-bottom: 25px;
}

label {
    display: block;
    margin: 18px 0 8px;
    font-weight: bold;
    font-size: 14px;
}

input, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce5ef;
    border-radius: 10px;
    font-family: Arial, sans-serif;
}

textarea {
    min-height: 130px;
    resize: vertical;
}

input:focus, textarea:focus {
    outline: none;
    border-color: #1769e8;
}

.keterangan {
    display: block;
    margin-top: 8px;
    color: #8994a5;
    font-size: 12px;
}

.pesan {
    background: #fff0f0;
    color: #b32626;
    padding: 13px;
    border-radius: 10px;
    margin-bottom: 15px;
}

.tombol {
    display: flex;
    gap: 10px;
    margin-top: 25px;
}

button, .kembali {
    padding: 13px 18px;
    border: none;
    border-radius: 10px;
    text-decoration: none;
    font-size: 14px;
    cursor: pointer;
}

button {
    background: #1769e8;
    color: white;
    font-weight: bold;
}

.kembali {
    background: #edf2f7;
    color: #475569;
}

button:hover {
    background: #0954c7;
}

@media(max-width: 550px) {
    .card {
        padding: 22px;
    }
}
</style>
</head>

<body>

<div class="container">
<div class="card">

    <h2>📅 Tambah Agenda Alumni</h2>

    <p class="info">
        Masukkan informasi kegiatan alumni SMK ISFI Banjarmasin.
    </p>

    <?php if ($pesan !== ""): ?>
        <div class="pesan"><?= e($pesan); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Judul Agenda</label>
        <input type="text" name="judul"
            value="<?= e($_POST["judul"] ?? ""); ?>"
            placeholder="Contoh: Reuni Alumni 2026" required>

        <label>Isi Agenda</label>
        <textarea name="isi" required><?= e($_POST["isi"] ?? ""); ?></textarea>

        <label>Tanggal</label>
        <input type="date" name="tanggal"
            value="<?= e($_POST["tanggal"] ?? ""); ?>" required>

        <label>Lokasi</label>
        <input type="text" name="lokasi"
            value="<?= e($_POST["lokasi"] ?? ""); ?>"
            placeholder="Contoh: Aula SMK ISFI Banjarmasin">

        <label>Foto Agenda</label>
        <input type="file" name="foto"
            accept=".jpg,.jpeg,.png,.webp">

        <span class="keterangan">
            Format JPG, JPEG, PNG, WEBP. Maksimal 2 MB.
        </span>

        <div class="tombol">
            <button type="submit">💾 Simpan Agenda</button>
            <a href="alumni_agenda.php" class="kembali">Batal</a>
        </div>

    </form>

</div>
</div>

</body>
</html>
