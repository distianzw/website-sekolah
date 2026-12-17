
<?php
session_start();

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
    header("Location: alumni_agenda.php");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM alumni_agenda WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header("Location: alumni_agenda.php");
    exit;
}

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $judul = trim($_POST["judul"] ?? "");
    $isi = trim($_POST["isi"] ?? "");
    $tanggal = $_POST["tanggal"] ?? "";
    $lokasi = trim($_POST["lokasi"] ?? "");

    $fotoLama = $data["foto"];
    $fotoBaru = $fotoLama;

    if ($judul === "" || $isi === "" || $tanggal === "") {
        $pesan = "Judul, isi agenda, dan tanggal wajib diisi.";
    }

    // Upload foto baru jika dipilih
    if ($pesan === "" &&
        isset($_FILES["foto"]) &&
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

                $namaBaru = uniqid("agenda_", true) . "." . $ext;

                if (move_uploaded_file($tmpFile, $folder . $namaBaru)) {
                    $fotoBaru = $namaBaru;
                } else {
                    $pesan = "Foto baru gagal disimpan.";
                }
            }
        }
    }

    if ($pesan === "") {

        $update = mysqli_prepare(
            $conn,
            "UPDATE alumni_agenda
             SET judul = ?,
                 isi = ?,
                 tanggal = ?,
                 lokasi = ?,
                 foto = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "sssssi",
            $judul,
            $isi,
            $tanggal,
            $lokasi,
            $fotoBaru,
            $id
        );

        if (mysqli_stmt_execute($update)) {

            // Hapus foto lama setelah update berhasil
            if ($fotoBaru !== $fotoLama && !empty($fotoLama)) {

                $fotoLamaPath = "../assets/images/" . basename($fotoLama);

                if (is_file($fotoLamaPath)) {
                    unlink($fotoLamaPath);
                }
            }

            header("Location: alumni_agenda.php");
            exit;

        } else {

            // Hapus foto baru jika update gagal
            if ($fotoBaru !== $fotoLama && !empty($fotoBaru)) {

                $path = "../assets/images/" . $fotoBaru;

                if (is_file($path)) {
                    unlink($path);
                }
            }

            $pesan = "Gagal memperbarui agenda.";
        }

        mysqli_stmt_close($update);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Agenda Alumni</title>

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

.foto-lama {
    width: 180px;
    height: 130px;
    object-fit: cover;
    border-radius: 12px;
    display: block;
    margin-bottom: 12px;
}

.pesan {
    background: #fff0f0;
    color: #b32626;
    padding: 13px;
    border-radius: 10px;
    margin-bottom: 15px;
}

.keterangan {
    color: #8994a5;
    font-size: 12px;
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

    <h2>✏️ Edit Agenda Alumni</h2>

    <p class="info">
        Perbarui informasi kegiatan alumni SMK ISFI Banjarmasin.
    </p>

    <?php if ($pesan !== ""): ?>
        <div class="pesan"><?= e($pesan); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Judul Agenda</label>
        <input type="text" name="judul"
            value="<?= e($_POST["judul"] ?? $data["judul"]); ?>"
            required>

        <label>Isi Agenda</label>
        <textarea name="isi" required><?= e($_POST["isi"] ?? $data["isi"]); ?></textarea>

        <label>Tanggal</label>
        <input type="date" name="tanggal"
            value="<?= e($_POST["tanggal"] ?? $data["tanggal"]); ?>"
            required>

        <label>Lokasi</label>
        <input type="text" name="lokasi"
            value="<?= e($_POST["lokasi"] ?? $data["lokasi"]); ?>">

        <label>Foto Saat Ini</label>

        <?php if (!empty($data["foto"])): ?>
            <img
                src="../assets/images/<?= e(basename($data["foto"])); ?>"
                class="foto-lama"
                alt="Foto agenda"
            >
        <?php else: ?>
            <p class="keterangan">Belum ada foto.</p>
        <?php endif; ?>

        <label>Ganti Foto</label>
        <input type="file" name="foto"
            accept=".jpg,.jpeg,.png,.webp">

        <p class="keterangan">
            Kosongkan jika tidak ingin mengganti foto.
            Maksimal 2 MB.
        </p>

        <div class="tombol">
            <button type="submit">💾 Simpan Perubahan</button>
            <a href="alumni_agenda.php" class="kembali">Batal</a>
        </div>

    </form>

</div>
</div>

</body>
</html>

