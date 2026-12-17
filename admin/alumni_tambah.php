<?php
session_start();
include "../config/database.php";

// Ambil filter dari URL
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$jurusan_filter = isset($_GET['jurusan']) ? trim($_GET['jurusan']) : '';
$tahun_filter = isset($_GET['tahun']) ? trim($_GET['tahun']) : '';

// Ambil daftar jurusan dari data alumni
$query_daftar_jurusan = mysqli_query(
    $conn,
    "SELECT DISTINCT jurusan
     FROM alumni
     WHERE jurusan IS NOT NULL
     AND jurusan != ''
     ORDER BY jurusan ASC"
);

// Ambil daftar tahun/angkatan
$query_daftar_tahun = mysqli_query(
    $conn,
    "SELECT DISTINCT tahun_lulus
     FROM alumni
     WHERE tahun_lulus IS NOT NULL
     ORDER BY tahun_lulus DESC"
);

// Query alumni
$sql = "SELECT * FROM alumni WHERE 1=1";

if ($keyword !== '') {
    $keyword_safe = mysqli_real_escape_string($conn, $keyword);
    $sql .= " AND nama LIKE '%$keyword_safe%'";
}

if ($jurusan_filter !== '') {
    $jurusan_safe = mysqli_real_escape_string($conn, $jurusan_filter);
    $sql .= " AND jurusan = '$jurusan_safe'";
}

if ($tahun_filter !== '') {
    $tahun_safe = mysqli_real_escape_string($conn, $tahun_filter);
    $sql .= " AND tahun_lulus = '$tahun_safe'";
}

// Tetap urut berdasarkan nama A-Z
$sql .= " ORDER BY nama ASC";

$query_alumni = mysqli_query($conn, $sql);
?>

/* Cek login admin */
if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

/* Ambil data jurusan */
$query_jurusan = mysqli_query(
    $conn,
    "SELECT * FROM jurusan ORDER BY nama_jurusan ASC"
);

/* Proses simpan */
if (isset($_POST["simpan"])) {

    $nama = trim($_POST["nama"]);
    $jurusan = trim($_POST["jurusan"]);
    $tahun_lulus = $_POST["tahun_lulus"];
    $pekerjaan = trim($_POST["pekerjaan"]);
    $cerita = trim($_POST["cerita"]);

    $foto = "";

    /* Upload foto */
    if (!empty($_FILES["foto"]["name"])) {

        $nama_file = $_FILES["foto"]["name"];
        $tmp_file = $_FILES["foto"]["tmp_name"];
        $ukuran = $_FILES["foto"]["size"];

        $ekstensi = strtolower(
            pathinfo($nama_file, PATHINFO_EXTENSION)
        );

        $ekstensi_valid = ["jpg", "jpeg", "png", "webp"];

        if (!in_array($ekstensi, $ekstensi_valid)) {
            die("Format foto tidak diperbolehkan.");
        }

        if ($ukuran > 2 * 1024 * 1024) {
            die("Ukuran foto maksimal 2 MB.");
        }

        $nama_baru =
            time() . "_" .
            preg_replace(
                "/[^A-Za-z0-9._-]/",
                "_",
                $nama_file
            );

        $folder = "../assets/images/alumni/";

        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        if (move_uploaded_file(
            $tmp_file,
            $folder . $nama_baru
        )) {
            $foto = $nama_baru;
        }
    }

    /* Simpan ke database */
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO alumni
        (nama, jurusan, tahun_lulus, pekerjaan, foto, cerita)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssisss",
        $nama,
        $jurusan,
        $tahun_lulus,
        $pekerjaan,
        $foto,
        $cerita
    );

    if (mysqli_stmt_execute($stmt)) {

        header("Location: alumni.php");
        exit;

    } else {

        echo "Gagal menyimpan data alumni: " .
            mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Tambah Alumni - Admin</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f8fb;
            color: #28566a;
        }

        .container {
            width: 90%;
            max-width: 800px;
            margin: 50px auto;
        }

        .card {
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 8px 25px rgba(40, 86, 106, .10);
        }

        h1 {
            margin-top: 0;
            margin-bottom: 25px;
            color: #28566a;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d4e3e9;
            border-radius: 10px;
            font-size: 15px;
            outline: none;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        button,
        .btn-kembali {
            border: none;
            padding: 12px 22px;
            border-radius: 10px;
            font-size: 15px;
            cursor: pointer;
            text-decoration: none;
        }

        button {
            background: #58a9cc;
            color: white;
        }

        .btn-kembali {
            background: #e5eef2;
            color: #28566a;
        }

    </style>

</head>

<body>

    <div class="container">

        <div class="card">

            <h1>Tambah Data Alumni</h1>

            <form
                method="POST"
                enctype="multipart/form-data">

                <!-- NAMA -->

                <div class="form-group">

                    <label for="nama">
                        Nama Alumni
                    </label>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        placeholder="Masukkan nama alumni"
                        required>

                </div>


                <!-- JURUSAN -->

                <div class="form-group">

                    <label for="jurusan">
                        Jurusan
                    </label>

                    <select
                        id="jurusan"
                        name="jurusan"
                        required>

                        <option value="">
                            -- Pilih Jurusan --
                        </option>

                        <?php while (
                            $jurusan = mysqli_fetch_assoc(
                                $query_jurusan
                            )
                        ): ?>

                            <option
                                value="<?php echo htmlspecialchars(
                                    $jurusan["nama_jurusan"]
                                ); ?>">

                                <?php echo htmlspecialchars(
                                    $jurusan["nama_jurusan"]
                                ); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>


                <!-- TAHUN LULUS -->

                <div class="form-group">

                    <label for="tahun_lulus">
                        Tahun Lulus
                    </label>

                    <input
                        type="number"
                        id="tahun_lulus"
                        name="tahun_lulus"
                        min="2000"
                        max="2100"
                        placeholder="Contoh: 2027"
                        required>

                </div>


                <!-- PEKERJAAN -->

                <div class="form-group">

                    <label for="pekerjaan">
                        Pekerjaan
                    </label>

                    <input
                        type="text"
                        id="pekerjaan"
                        name="pekerjaan"
                        placeholder="Contoh: Programmer">

                </div>


                <!-- FOTO -->

                <div class="form-group">

                    <label for="foto">
                        Foto Alumni
                    </label>

                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp">

                </div>


                <!-- CERITA -->

                <div class="form-group">

                    <label for="cerita">
                        Cerita Alumni
                    </label>

                    <textarea
                        id="cerita"
                        name="cerita"
                        placeholder="Masukkan cerita alumni..."></textarea>

                </div>


                <!-- BUTTON -->

                <div class="buttons">

                    <button
                        type="submit"
                        name="simpan">

                        Simpan Alumni

                    </button>

                    <a
                        href="alumni.php"
                        class="btn-kembali">

                        Kembali

                    </a>

                </div>

            </form>

        </div>

    </div>

</body>

</html>