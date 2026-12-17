
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id <= 0) {
    header("Location: kenangan_alumni.php");
    exit;
}

$query = mysqli_prepare(
    $conn,
    "SELECT * FROM kenangan_alumni WHERE id = ? LIMIT 1"
);
mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header("Location: kenangan_alumni.php");
    exit;
}

$pesan = "";
$tahun = $data["tahun_lulus"];
$judul = $data["judul"];
$deskripsi = $data["deskripsi"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tahun = trim($_POST["tahun_lulus"] ?? "");
    $judul = trim($_POST["judul"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");

    $fotoBaru = $data["foto"];

    if ($tahun === "" || $judul === "") {
        $pesan = "Tahun dan judul wajib diisi.";
    } elseif (!filter_var($tahun, FILTER_VALIDATE_INT) || $tahun < 1900 || $tahun > 2100) {
        $pesan = "Tahun lulus tidak valid.";
    } else {
        if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE) {
            $foto = $_FILES["foto"];
            $allowed = ["jpg", "jpeg", "png", "webp"];
            $ext = strtolower(pathinfo($foto["name"], PATHINFO_EXTENSION));

            if ($foto["error"] !== UPLOAD_ERR_OK) {
                $pesan = "Upload foto gagal.";
            } elseif (!in_array($ext, $allowed, true)) {
                $pesan = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
            } elseif ($foto["size"] > 2 * 1024 * 1024) {
                $pesan = "Ukuran foto maksimal 2 MB.";
            } else {
                $uploadDir = "../assets/images/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $namaBaru = uniqid("kenangan_", true) . "." . $ext;

                if (move_uploaded_file($foto["tmp_name"], $uploadDir . $namaBaru)) {
                    $fotoBaru = $namaBaru;
                } else {
                    $pesan = "Foto baru gagal diupload.";
                }
            }
        }

        if ($pesan === "") {
            $update = mysqli_prepare(
                $conn,
                "UPDATE kenangan_alumni
                 SET tahun_lulus = ?, judul = ?, deskripsi = ?, foto = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "isssi",
                $tahun,
                $judul,
                $deskripsi,
                $fotoBaru,
                $id
            );

            if (mysqli_stmt_execute($update)) {
                if ($fotoBaru !== $data["foto"] && !empty($data["foto"])) {
                    $fotoLama = "../assets/images/" . basename($data["foto"]);

                    if (is_file($fotoLama)) {
                        unlink($fotoLama);
                    }
                }

                header("Location: kenangan_alumni.php");
                exit;
            } else {
                if ($fotoBaru !== $data["foto"]) {
                    $fileBaru = "../assets/images/" . basename($fotoBaru);

                    if (is_file($fileBaru)) {
                        unlink($fileBaru);
                    }
                }

                $pesan = "Data gagal diperbarui.";
            }

            mysqli_stmt_close($update);
        }
    }
}

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$fotoLama = !empty($data["foto"])
    ? "../assets/images/" . basename($data["foto"])
    : "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Kenangan Alumni</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
*{box-sizing:border-box}
body{margin:0;padding:35px 15px;font-family:Arial,sans-serif;background:#f0f6fc;color:#172b4d}
.page{width:100%;max-width:760px;margin:auto}
.header{margin-bottom:24px}
.header h1{margin:0 0 8px;font-size:29px;font-weight:800;color:#172b4d}
.header h1 i{color:#2474e8;margin-right:9px}
.header p{margin:0;color:#718096;font-size:14px;line-height:1.6}
.form-card{padding:30px;background:#fff;border:1px solid #e1eaf4;border-radius:20px;box-shadow:0 12px 35px rgba(30,64,110,.08)}
.form-group{margin-bottom:21px}
label{display:block;margin-bottom:9px;font-size:13px;font-weight:700;color:#344968}
input,textarea{display:block;width:100%;padding:13px 15px;border:1px solid #dce5f0;border-radius:11px;outline:none;background:#fbfdff;color:#263b59;font:inherit;font-size:14px;transition:.2s}
input:focus,textarea:focus{border-color:#2474e8;box-shadow:0 0 0 3px rgba(36,116,232,.10)}
textarea{min-height:140px;resize:vertical;line-height:1.7}
.current-photo{width:190px;height:130px;display:block;object-fit:cover;border-radius:13px;border:1px solid #e1eaf4;margin-bottom:12px}
.no-photo{width:190px;height:130px;display:flex;align-items:center;justify-content:center;background:#f0f6fc;color:#8ca0b9;border-radius:13px;margin-bottom:12px;font-size:35px}
.help-text{display:block;margin-top:8px;color:#8291a5;font-size:12px}
.error-message{padding:13px 15px;margin-bottom:22px;border-radius:11px;background:#fff0f0;border:1px solid #ffd5d5;color:#c03939;font-size:13px}
.actions{display:flex;gap:12px;margin-top:28px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:46px;padding:0 20px;border:none;border-radius:11px;text-decoration:none;font-size:13px;font-weight:700;cursor:pointer;transition:.2s}
.btn-save{flex:1;background:#2474e8;color:white}
.btn-save:hover{background:#185dcc;transform:translateY(-2px)}
.btn-back{background:#edf3fa;color:#47617f}
.btn-back:hover{background:#e0eaf5}
@media(max-width:600px){body{padding:22px 12px}.header h1{font-size:24px}.form-card{padding:21px}.actions{flex-direction:column-reverse}.btn{width:100%}}
</style>
</head>

<body>
<div class="page">
    <div class="header">
        <h1><i class="fa-solid fa-pen-to-square"></i> Edit Kenangan Alumni</h1>
        <p>Perbarui informasi, tahun angkatan, dan dokumentasi kenangan alumni.</p>
    </div>

    <div class="form-card">
        <?php if ($pesan !== ""): ?>
            <div class="error-message">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= e($pesan); ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="tahun_lulus">Tahun Lulus</label>
                <input type="number" id="tahun_lulus" name="tahun_lulus"
                       min="1900" max="2100" value="<?= e($tahun); ?>" required>
            </div>

            <div class="form-group">
                <label for="judul">Judul Kenangan</label>
                <input type="text" id="judul" name="judul"
                       value="<?= e($judul); ?>" required>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi"><?= e($deskripsi); ?></textarea>
            </div>

            <div class="form-group">
                <label>Foto Saat Ini</label>

                <?php if ($fotoLama): ?>
                    <img src="<?= e($fotoLama); ?>" class="current-photo"
                         alt="Foto kenangan saat ini"
                         onerror="this.style.display='none';">
                <?php else: ?>
                    <div class="no-photo"><i class="fa-regular fa-image"></i></div>
                <?php endif; ?>

                <label for="foto">Ganti Foto</label>
                <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">
                <span class="help-text">Kosongkan jika tidak ingin mengganti foto. Format JPG, JPEG, PNG, WEBP. Maksimal 2 MB.</span>
            </div>

            <div class="actions">
                <a href="kenangan_alumni.php" class="btn btn-back">
                    <i class="fa-solid fa-arrow-left"></i> Kembali
                </a>
                <button type="submit" class="btn btn-save">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
