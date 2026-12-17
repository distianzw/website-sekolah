<?php
session_start();

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$pesan = "";
$judul = $_POST["judul"] ?? "";
$isi = $_POST["isi"] ?? "";

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

if (isset($_POST["simpan"])) {

    $judul = trim($_POST["judul"] ?? "");
    $isi = trim($_POST["isi"] ?? "");
    $foto = "";

    if ($judul === "" || $isi === "") {
        $pesan = "Judul dan isi wajib diisi.";
    } else {

        if (
            isset($_FILES["foto"]) &&
            $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                $pesan = "Foto gagal diupload.";
            } else {

                $namaFile = $_FILES["foto"]["name"];
                $tmpFile = $_FILES["foto"]["tmp_name"];
                $ukuran = $_FILES["foto"]["size"];

                $ext = strtolower(
                    pathinfo($namaFile, PATHINFO_EXTENSION)
                );

                $allowed = ["jpg", "jpeg", "png", "webp"];

                if (!in_array($ext, $allowed, true)) {
                    $pesan = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
                } elseif ($ukuran > 2 * 1024 * 1024) {
                    $pesan = "Ukuran foto maksimal 2 MB.";
                } elseif (!is_uploaded_file($tmpFile)) {
                    $pesan = "File foto tidak valid.";
                } else {

                    $folder = "../assets/images/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $namaBaru = uniqid("update_", true) . "." . $ext;
                    $tujuan = $folder . $namaBaru;

                    if (move_uploaded_file($tmpFile, $tujuan)) {
                        $foto = $namaBaru;
                    } else {
                        $pesan = "Foto gagal disimpan.";
                    }
                }
            }
        }

        if ($pesan === "") {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO update_alumni (judul, isi, foto)
                 VALUES (?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $judul,
                $isi,
                $foto
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header("Location: update_alumni.php");
                exit;

            } else {

                if ($foto !== "" && is_file("../assets/images/" . $foto)) {
                    unlink("../assets/images/" . $foto);
                }

                $pesan = "Data gagal disimpan: " . mysqli_error($conn);
                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Update Alumni</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body.update-form-page {
            background: #f3f8fc;
            color: #263c55;
        }

        .update-form-wrapper {
            width: 92%;
            max-width: 850px;
            margin: 35px auto;
            padding-bottom: 30px;
        }

        .update-form-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 25px;
        }

        .update-form-icon {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e3f0ff;
            color: #1769e8;
            border-radius: 16px;
            font-size: 22px;
        }

        .update-form-header h1 {
            margin: 0 0 5px;
            color: #172b45;
            font-size: 26px;
        }

        .update-form-header p {
            margin: 0;
            color: #8291a5;
            font-size: 13px;
        }

        .update-form-card {
            padding: 30px;
            background: #fff;
            border: 1px solid #e8eef5;
            border-radius: 19px;
            box-shadow: 0 8px 28px rgba(31, 63, 97, .06);
        }

        .update-form-group {
            margin-bottom: 22px;
        }

        .update-form-group label {
            display: block;
            margin-bottom: 9px;
            color: #344b65;
            font-size: 13px;
            font-weight: 700;
        }

        .update-form-group input,
        .update-form-group textarea {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #dce6f0;
            border-radius: 11px;
            outline: none;
            background: #fbfdff;
            color: #344b65;
            font-family: inherit;
            font-size: 13px;
            transition: .2s ease;
        }

        .update-form-group input:focus,
        .update-form-group textarea:focus {
            border-color: #4389e8;
            box-shadow: 0 0 0 3px rgba(67, 137, 232, .10);
        }

        .update-form-group textarea {
            min-height: 180px;
            resize: vertical;
            line-height: 1.7;
        }

        .update-form-info {
            margin-top: 8px;
            color: #91a0b2;
            font-size: 11px;
        }

        .update-form-error {
            margin-bottom: 20px;
            padding: 13px 15px;
            background: #fff1f1;
            color: #c13e4b;
            border: 1px solid #ffd5d5;
            border-radius: 10px;
            font-size: 13px;
        }

        .update-form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #edf1f5;
        }

        .update-form-btn {
            min-height: 43px;
            padding: 0 19px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s ease;
        }

        .update-form-btn:hover {
            transform: translateY(-2px);
        }

        .update-form-back {
            background: #edf3f8;
            color: #536b83;
        }

        .update-form-save {
            background: #2169e8;
            color: #fff;
            box-shadow: 0 5px 13px rgba(33, 105, 232, .18);
        }

        .update-form-save:hover {
            background: #1558ca;
        }

        .update-photo-preview {
            display: none;
            width: 180px;
            max-height: 130px;
            margin-top: 12px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #e4eaf1;
        }

        @media (max-width: 600px) {
            .update-form-wrapper {
                width: 94%;
                margin: 22px auto;
            }

            .update-form-card {
                padding: 20px;
            }

            .update-form-header h1 {
                font-size: 22px;
            }

            .update-form-actions {
                flex-direction: column-reverse;
            }

            .update-form-btn {
                width: 100%;
            }
        }
    </style>
</head>

<body class="update-form-page">

<?php include "sidebar.php"; ?>

<main class="admin-main">
    <div class="update-form-wrapper">

        <div class="update-form-header">
            <div class="update-form-icon">
                <i class="fa-solid fa-plus"></i>
            </div>

            <div>
                <h1>Tambah Update Alumni</h1>
                <p>Tambahkan kabar atau informasi terbaru alumni.</p>
            </div>
        </div>

        <div class="update-form-card">

            <?php if ($pesan !== ""): ?>
                <div class="update-form-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= e($pesan); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="update-form-group">
                    <label for="judul">Judul Update</label>
                    <input
                        type="text"
                        id="judul"
                        name="judul"
                        placeholder="Contoh: Alumni Berhasil Meraih Prestasi"
                        value="<?= e($judul); ?>"
                        required
                    >
                </div>

                <div class="update-form-group">
                    <label for="isi">Isi Update</label>
                    <textarea
                        id="isi"
                        name="isi"
                        placeholder="Tuliskan kabar atau informasi alumni..."
                        required
                    ><?= e($isi); ?></textarea>
                </div>

                <div class="update-form-group">
                    <label for="foto">Foto Update</label>
                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <p class="update-form-info">
                        Format JPG, JPEG, PNG, WEBP. Maksimal 2 MB.
                    </p>

                    <img
                        id="previewFoto"
                        class="update-photo-preview"
                        alt="Preview foto"
                    >
                </div>

                <div class="update-form-actions">
                    <a href="update_alumni.php" class="update-form-btn update-form-back">
                        <i class="fa-solid fa-arrow-left"></i>
                        Kembali
                    </a>

                    <button type="submit" name="simpan" class="update-form-btn update-form-save">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Simpan Update
                    </button>
                </div>

            </form>
        </div>
    </div>
</main>

<script>
document.getElementById("foto").addEventListener("change", function () {
    const file = this.files[0];
    const preview = document.getElementById("previewFoto");

    if (!file) {
        preview.style.display = "none";
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        alert("Ukuran foto maksimal 2 MB.");
        this.value = "";
        preview.style.display = "none";
        return;
    }

    preview.src = URL.createObjectURL(file);
    preview.style.display = "block";
});
</script>

</body>
</html>