<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['ppdb_id'])) {
    header('Location: ppdb_login.php');
    exit;
}

$id = (int) $_SESSION['ppdb_id'];

$error = '';
$success = '';

function clean($v)
{
    return trim((string) $v);
}

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function upload_file($field, $folder, &$error)
{
    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    $file = $_FILES[$field];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload file gagal.';
        return null;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran file maksimal 2 MB.';
        return null;
    }

    $allowed = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'pdf'  => 'application/pdf'
    ];

    $ext = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if (!isset($allowed[$ext])) {
        $error = 'Format file hanya JPG, JPEG, PNG, atau PDF.';
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    $mime = finfo_file(
        $finfo,
        $file['tmp_name']
    );

    finfo_close($finfo);

    if ($mime !== $allowed[$ext]) {
        $error = 'Isi file tidak sesuai dengan formatnya.';
        return null;
    }

    $dir = __DIR__ . '/uploads/ppdb/' . $folder;

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $name = $id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;

    $target = $dir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        $error = 'File tidak dapat disimpan.';
        return null;
    }

    return 'uploads/ppdb/' . $folder . '/' . $name;
}


/* =========================
   AMBIL DATA PPDB
========================= */

$stmt = mysqli_prepare(
    $conn,
    'SELECT * FROM ppdb WHERE id = ? LIMIT 1'
);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data) {
    session_unset();
    session_destroy();

    header('Location: ppdb_login.php');
    exit;
}


/* =========================
   PROSES FORM
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';


    /* =========================
       1. DATA DIRI
    ========================= */

    if ($action === 'profile') {

        $nik = clean($_POST['nik'] ?? '');
        $tempat = clean($_POST['tempat_lahir'] ?? '');
        $tgl = clean($_POST['tanggal_lahir'] ?? '');
        $gender = clean($_POST['jenis_kelamin'] ?? '');
        $alamat = clean($_POST['alamat'] ?? '');
        $hp = clean($_POST['no_hp'] ?? '');

        if (!preg_match('/^[0-9]{16}$/', $nik)) {

            $error = 'NIK harus 16 digit angka.';

        } elseif (
            $tempat === '' ||
            $tgl === '' ||
            $gender === '' ||
            $alamat === '' ||
            $hp === ''
        ) {

            $error = 'Semua data diri wajib diisi.';

        } else {

            $stmt = mysqli_prepare(
                $conn,
                'UPDATE ppdb
                 SET nik = ?,
                     tempat_lahir = ?,
                     tanggal_lahir = ?,
                     jenis_kelamin = ?,
                     alamat = ?,
                     no_hp = ?,
                     step = 2
                 WHERE id = ?'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ssssssi',
                $nik,
                $tempat,
                $tgl,
                $gender,
                $alamat,
                $hp,
                $id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $success = 'Data diri berhasil disimpan.';
        }


    /* =========================
       2. DATA ORANG TUA
    ========================= */

    } elseif ($action === 'parent') {

        $ayah = clean($_POST['nama_ayah'] ?? '');
        $kerjaAyah = clean($_POST['pekerjaan_ayah'] ?? '');
        $ibu = clean($_POST['nama_ibu'] ?? '');
        $kerjaIbu = clean($_POST['pekerjaan_ibu'] ?? '');
        $hpOrtu = clean($_POST['no_hp_ortu'] ?? '');

        if (
            $ayah === '' ||
            $ibu === '' ||
            $hpOrtu === ''
        ) {

            $error =
                'Nama ayah, nama ibu, dan nomor HP orang tua wajib diisi.';

        } else {

            $stmt = mysqli_prepare(
                $conn,
                'UPDATE ppdb
                 SET nama_ayah = ?,
                     pekerjaan_ayah = ?,
                     nama_ibu = ?,
                     pekerjaan_ibu = ?,
                     no_hp_ortu = ?,
                     step = 3
                 WHERE id = ?'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'sssssi',
                $ayah,
                $kerjaAyah,
                $ibu,
                $kerjaIbu,
                $hpOrtu,
                $id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $success = 'Data orang tua berhasil disimpan.';
        }


    /* =========================
       3. PILIHAN JURUSAN
    ========================= */

    } elseif ($action === 'jurusan') {

        $jurusan = clean($_POST['jurusan'] ?? '');

        if ($jurusan === '') {

            $error = 'Silakan pilih jurusan.';

        } else {

            $stmt = mysqli_prepare(
                $conn,
                'UPDATE ppdb
                 SET jurusan = ?,
                     step = 4
                 WHERE id = ?'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'si',
                $jurusan,
                $id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $success = 'Pilihan jurusan berhasil disimpan.';
        }


    /* =========================
       4. UPLOAD BERKAS
    ========================= */

    } elseif ($action === 'files') {

        $fields = [
            'file_kk'       => 'kk',
            'file_akta'     => 'akta',
            'file_ijazah'   => 'ijazah',
            'file_pas_foto' => 'pas_foto'
        ];

        $paths = [];

        foreach ($fields as $field => $folder) {

            $p = upload_file(
                $field,
                $folder,
                $error
            );

            if ($error) {
                break;
            }

            if ($p !== null) {
                $paths[$field] = $p;
            }
        }

        if (!$error && $paths) {

            $sets = [];
            $types = '';
            $values = [];

            foreach ($paths as $field => $p) {

                $sets[] = "$field = ?";
                $types .= 's';
                $values[] = $p;
            }

            $types .= 'i';
            $values[] = $id;

            $stmt = mysqli_prepare(
                $conn,
                'UPDATE ppdb SET ' .
                implode(',', $sets) .
                ', step = 5 WHERE id = ?'
            );

            mysqli_stmt_bind_param(
                $stmt,
                $types,
                ...$values
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $success = 'Berkas berhasil diunggah.';

        } elseif (!$error && !$paths) {

            $error = 'Pilih minimal satu berkas.';
        }


    /* =========================
       5. KIRIM PENDAFTARAN
    ========================= */

    } elseif ($action === 'submit') {

        $required = [
            'nik',
            'tempat_lahir',
            'tanggal_lahir',
            'jenis_kelamin',
            'alamat',
            'no_hp',
            'nama_ayah',
            'nama_ibu',
            'no_hp_ortu',
            'jurusan',
            'file_kk',
            'file_akta',
            'file_ijazah',
            'file_pas_foto'
        ];

        foreach ($required as $r) {

            if (empty($data[$r])) {

                $error =
                    'Lengkapi semua data dan berkas sebelum mengirim pendaftaran.';

                break;
            }
        }

        if (!$error) {

            $nomor =
                'PPDB-' .
                date('Y') .
                '-' .
                str_pad(
                    (string) $id,
                    5,
                    '0',
                    STR_PAD_LEFT
                );

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE ppdb
                 SET nomor_pendaftaran = ?,
                     status = 'Menunggu Verifikasi',
                     step = 6,
                     tanggal_submit = NOW()
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'si',
                $nomor,
                $id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['ppdb_nama'] = $data['nama'];
            $_SESSION['ppdb_email'] = $data['email'];
            $_SESSION['ppdb_nisn'] = $data['nisn'];

            header('Location: ppdb_sukses.php');
            exit;
        }
    }


    /* =========================
       REFRESH DATA
    ========================= */

    $stmt = mysqli_prepare(
        $conn,
        'SELECT * FROM ppdb WHERE id = ? LIMIT 1'
    );

    mysqli_stmt_bind_param(
        $stmt,
        'i',
        $id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
}


/* =========================
   DATA JURUSAN
========================= */

$jurusanRows = [];

$qj = mysqli_query(
    $conn,
    'SELECT * FROM jurusan ORDER BY id ASC'
);

if ($qj) {

    while ($r = mysqli_fetch_assoc($qj)) {

        $jurusanRows[] = $r;
    }
}


/* =========================
   HITUNG PROGRESS
========================= */

$progress = 0;

if (
    !empty($data['nik']) &&
    !empty($data['alamat'])
) {
    $progress += 25;
}

if (
    !empty($data['nama_ayah']) &&
    !empty($data['nama_ibu'])
) {
    $progress += 20;
}

if (!empty($data['jurusan'])) {
    $progress += 20;
}

if (
    !empty($data['file_kk']) &&
    !empty($data['file_akta']) &&
    !empty($data['file_ijazah']) &&
    !empty($data['file_pas_foto'])
) {
    $progress += 35;
}

if ($data['status'] !== 'Draft') {
    $progress = 100;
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

    <title>Dashboard PPDB - SMK ISFI</title>


    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #eef8fc;
            color: #28566a;
        }

        .top {
            background: #fff;
            padding: 16px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 15px rgba(40, 86, 106, .08);
            position: sticky;
            top: 0;
            z-index: 5;
        }

        .brand {
            font-weight: 800;
        }

        .brand small {
            display: block;
            color: #5da9c6;
            font-weight: normal;
            margin-top: 3px;
        }

        .logout-btn {
    display: inline-block;
    padding: 8px 15px;
    background: #c34a4a;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    font-size: 13px;
    transition: 0.3s;
}

.logout-btn:hover {
    background: #a83232;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(195, 74, 74, 0.25);
}

        .wrap {
            max-width: 1150px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .hero {
            background: linear-gradient(
                135deg,
                #28566a,
                #5da9c6
            );
            color: #fff;
            border-radius: 20px;
            padding: 28px;
            margin-bottom: 22px;
        }
.hero h1 {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0 0 8px;
}

.ppdb-icon {
    width: 55px;
    height: 55px;
    object-fit: contain;
}

        .progress {
            background: rgba(255, 255, 255, .2);
            height: 10px;
            border-radius: 20px;
            margin-top: 18px;
            overflow: hidden;
        }

        .progress span {
            display: block;
            height: 100%;
            background: #fff;
            width: <?= $progress ?>%;
        }

        .notice {
            padding: 13px 15px;
            border-radius: 10px;
            margin-bottom: 18px;
            background: #e5f7ed;
            color: #28734a;
        }

        .error {
            padding: 13px 15px;
            border-radius: 10px;
            margin-bottom: 18px;
            background: #ffe8e8;
            color: #a53d3d;
        }

        .grid {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 20px;
        }

        .steps {
            background: #fff;
            border-radius: 16px;
            padding: 15px;
            height: max-content;
            box-shadow: 0 5px 18px rgba(40, 86, 106, .07);
        }

        .step {
            padding: 13px;
            border-radius: 10px;
            margin-bottom: 7px;
            font-size: 13px;
        }

        .step.active {
            background: #eaf7fb;
            font-weight: bold;
        }

        .content {
            background: #fff;
            border-radius: 16px;
            padding: 26px;
            box-shadow: 0 5px 18px rgba(40, 86, 106, .07);
        }

        .section {
            margin-bottom: 35px;
            padding-bottom: 28px;
            border-bottom: 1px solid #e5edf0;
        }

        .section:last-child {
            border: 0;
            margin-bottom: 0;
        }

        .section h2 {
            margin-top: 0;
        }

        .section p {
            color: #71838b;
            font-size: 14px;
        }

        .formgrid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .field {
            margin-bottom: 14px;
        }

        .full {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 7px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d7e6eb;
            border-radius: 9px;
            font: inherit;
            color: #28566a;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .btn {
            border: 0;
            border-radius: 9px;
            padding: 12px 17px;
            background: #5da9c6;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
        }

        .btn:hover {
            background: #28566a;
        }

        .readonly {
            background: #f6fafb;
        }

        .file {
            border: 1px dashed #b9d9e4;
            background: #f8fcfd;
        }

        .file-note {
            font-size: 12px;
            color: #71838b;
            margin-top: 5px;
        }

        .review {
            display: grid;
            grid-template-columns: 190px 1fr;
        }

        .review div {
            padding: 11px;
            border-bottom: 1px solid #edf2f4;
        }

        .label {
            color: #71838b;
            font-weight: bold;
        }

        .badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            background: #fff2d8;
            color: #9a6b15;
            font-size: 12px;
            font-weight: bold;
        }

        .final {
            background: #f4fbfd;
            border: 1px solid #d9edf3;
            padding: 18px;
            border-radius: 12px;
        }

        .danger {
            color: #c34a4a;
        }

        @media (max-width: 800px) {

            .grid {
                grid-template-columns: 1fr;
            }

            .formgrid {
                grid-template-columns: 1fr;
            }

            .review {
                grid-template-columns: 1fr;
            }

            .top {
                padding: 14px 20px;
            }

        }

    </style>

</head>


<body>


<header class="top">

    <div class="brand">

        SMK ISFI BANJARMASIN

        <small>
         PPDB SMK ISFI 
        </small>

    </div>


    <div>

        Halo,

        <strong>
            <?= e($data['nama']) ?>
        </strong>

        &nbsp;

       <a class="logout-btn" href="ppdb_logout.php">
    Logout
       </a>

    </div>

</header>


<div class="wrap">


   <!-- HERO -->

<section class="hero">

    <h1>
        <img
            src="assets/images/ppdb-icon.png"
            alt="Icon PPDB SMK ISFI"
            class="ppdb-icon"
        >

        Dashboard Pendaftaran
    </h1>

    <p>
        Lengkapi seluruh data sebelum mengirim pendaftaran.
    </p>

    <div class="progress">
        <span></span>
    </div>

    <small>
        Progress <?= $progress ?>%
    </small>

</section>


    <!-- NOTIFICATION -->

    <?php if ($success): ?>

        <div class="notice">
            ✓ <?= e($success) ?>
        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="error">
            ⚠ <?= e($error) ?>
        </div>

    <?php endif; ?>


    <div class="grid">


        <!-- SIDEBAR -->

        <aside class="steps">

            <div class="step active">
                1. Data Diri
            </div>

            <div class="step <?= !empty($data['nama_ayah']) ? 'active' : '' ?>">
                2. Data Orang Tua
            </div>

            <div class="step <?= !empty($data['jurusan']) ? 'active' : '' ?>">
                3. Pilihan Jurusan
            </div>

            <div class="step <?= !empty($data['file_kk']) ? 'active' : '' ?>">
                4. Upload Berkas
            </div>

            <div class="step <?= $data['status'] !== 'Draft' ? 'active' : '' ?>">
                5. Review & Kirim
            </div>

        </aside>


        <!-- CONTENT -->

        <main class="content">


            <!-- DATA DIRI -->

            <section class="section">

                <h2>
                    1. Data Diri
                </h2>

                <p>
                    Data awal dari akun kamu sudah tersedia.
                    Lengkapi data berikut.
                </p>


                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="profile"
                    >


                    <div class="formgrid">


                        <div class="field">

                            <label>
                                Nama Lengkap
                            </label>

                            <input
                                class="readonly"
                                value="<?= e($data['nama']) ?>"
                                readonly
                            >

                        </div>


                        <div class="field">

                            <label>
                                NISN
                            </label>

                            <input
                                class="readonly"
                                value="<?= e($data['nisn']) ?>"
                                readonly
                            >

                        </div>


                        <div class="field">

                            <label>
                                Email
                            </label>

                            <input
                                class="readonly"
                                value="<?= e($data['email']) ?>"
                                readonly
                            >

                        </div>


                        <div class="field">

                            <label>
                                NIK
                            </label>

                            <input
                                name="nik"
                                maxlength="16"
                                inputmode="numeric"
                                value="<?= e($data['nik'] ?? '') ?>"
                                placeholder="16 digit NIK"
                                required
                            >

                        </div>


                        <div class="field">

                            <label>
                                Tempat Lahir
                            </label>

                            <input
                                name="tempat_lahir"
                                value="<?= e($data['tempat_lahir'] ?? '') ?>"
                                required
                            >

                        </div>


                        <div class="field">

                            <label>
                                Tanggal Lahir
                            </label>

                            <input
                                type="date"
                                name="tanggal_lahir"
                                value="<?= e($data['tanggal_lahir'] ?? '') ?>"
                                required
                            >

                        </div>


                        <div class="field">

                            <label>
                                Jenis Kelamin
                            </label>

                            <select
                                name="jenis_kelamin"
                                required
                            >

                                <option value="">
                                    Pilih
                                </option>

                                <option
                                    value="Laki-laki"
                                    <?= ($data['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>
                                >
                                    Laki-laki
                                </option>

                                <option
                                    value="Perempuan"
                                    <?= ($data['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : '' ?>
                                >
                                    Perempuan
                                </option>

                            </select>

                        </div>


                        <div class="field">

                            <label>
                                No. HP
                            </label>

                            <input
                                name="no_hp"
                                value="<?= e($data['no_hp'] ?? '') ?>"
                                required
                            >

                        </div>


                        <div class="field full">

                            <label>
                                Alamat Lengkap
                            </label>

                            <textarea
                                name="alamat"
                                required
                            ><?= e($data['alamat'] ?? '') ?></textarea>

                        </div>

                    </div>


                    <button class="btn">
                        Simpan Data Diri
                    </button>

                </form>

            </section>


            <!-- DATA ORANG TUA -->

            <section class="section">

                <h2>
                    2. Data Orang Tua
                </h2>

                <p>
                    Lengkapi informasi orang tua/wali.
                </p>


                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="parent"
                    >


                    <div class="formgrid">


                        <div class="field">

                            <label>
                                Nama Ayah
                            </label>

                            <input
                                name="nama_ayah"
                                value="<?= e($data['nama_ayah'] ?? '') ?>"
                                required
                            >

                        </div>


                        <div class="field">

                            <label>
                                Pekerjaan Ayah
                            </label>

                            <input
                                name="pekerjaan_ayah"
                                value="<?= e($data['pekerjaan_ayah'] ?? '') ?>"
                            >

                        </div>


                        <div class="field">

                            <label>
                                Nama Ibu
                            </label>

                            <input
                                name="nama_ibu"
                                value="<?= e($data['nama_ibu'] ?? '') ?>"
                                required
                            >

                        </div>


                        <div class="field">

                            <label>
                                Pekerjaan Ibu
                            </label>

                            <input
                                name="pekerjaan_ibu"
                                value="<?= e($data['pekerjaan_ibu'] ?? '') ?>"
                            >

                        </div>


                        <div class="field">

                            <label>
                                No. HP Orang Tua/Wali
                            </label>

                            <input
                                name="no_hp_ortu"
                                value="<?= e($data['no_hp_ortu'] ?? '') ?>"
                                required
                            >

                        </div>

                    </div>


                    <button class="btn">
                        Simpan Data Orang Tua
                    </button>

                </form>

            </section>


            <!-- JURUSAN -->

            <section class="section">

                <h2>
                    3. Pilihan Jurusan
                </h2>

                <p>
                    Pilih jurusan yang ingin kamu ambil.
                </p>


                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="jurusan"
                    >


                    <div class="field">

                        <label>
                            Jurusan
                        </label>

                        <select
                            name="jurusan"
                            required
                        >

                            <option value="">
                                -- Pilih Jurusan --
                            </option>


                            <?php foreach ($jurusanRows as $r): ?>

                                <?php

                                $jn =
                                    $r['nama_jurusan']
                                    ?? $r['nama']
                                    ?? $r['jurusan']
                                    ?? '';

                                if ($jn === '') {
                                    continue;
                                }

                                ?>

                                <option
                                    value="<?= e($jn) ?>"
                                    <?= ($data['jurusan'] ?? '') === $jn ? 'selected' : '' ?>
                                >
                                    <?= e($jn) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <button class="btn">
                        Simpan Pilihan Jurusan
                    </button>

                </form>

            </section>


            <!-- UPLOAD BERKAS -->

            <section class="section">

                <h2>
                    4. Upload Berkas
                </h2>

                <p>
                    Format JPG/JPEG/PNG/PDF,
                    maksimal 2 MB per file.
                </p>


                <form
                    method="POST"
                    enctype="multipart/form-data"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="files"
                    >


                    <div class="formgrid">


                        <div class="field">

                            <label>
                                Kartu Keluarga (KK)
                            </label>

                            <input
                                class="file"
                                type="file"
                                name="file_kk"
                                accept=".jpg,.jpeg,.png,.pdf"
                            >

                            <div class="file-note">

                                <?= $data['file_kk']
                                    ? '✓ Sudah ada'
                                    : 'Belum diupload'
                                ?>

                            </div>

                        </div>


                        <div class="field">

                            <label>
                                Akta Kelahiran
                            </label>

                            <input
                                class="file"
                                type="file"
                                name="file_akta"
                                accept=".jpg,.jpeg,.png,.pdf"
                            >

                            <div class="file-note">

                                <?= $data['file_akta']
                                    ? '✓ Sudah ada'
                                    : 'Belum diupload'
                                ?>

                            </div>

                        </div>


                        <div class="field">

                            <label>
                                Ijazah / SKL
                            </label>

                            <input
                                class="file"
                                type="file"
                                name="file_ijazah"
                                accept=".jpg,.jpeg,.png,.pdf"
                            >

                            <div class="file-note">

                                <?= $data['file_ijazah']
                                    ? '✓ Sudah ada'
                                    : 'Belum diupload'
                                ?>

                            </div>

                        </div>


                        <div class="field">

                            <label>
                                Pas Foto
                            </label>

                            <input
                                class="file"
                                type="file"
                                name="file_pas_foto"
                                accept=".jpg,.jpeg,.png"
                            >

                            <div class="file-note">

                                <?= $data['file_pas_foto']
                                    ? '✓ Sudah ada'
                                    : 'Belum diupload'
                                ?>

                            </div>

                        </div>

                    </div>


                    <button class="btn">
                        Simpan Berkas
                    </button>

                </form>

            </section>


            <!-- REVIEW -->

            <section class="section">

                <h2>
                    5. Review & Kirim
                </h2>

                <p>
                    Periksa data berikut sebelum dikirim ke sekolah.
                </p>


                <div class="review">


                    <div class="label">
                        Nama
                    </div>

                    <div>
                        <?= e($data['nama']) ?>
                    </div>


                    <div class="label">
                        NISN
                    </div>

                    <div>
                        <?= e($data['nisn']) ?>
                    </div>


                    <div class="label">
                        Jurusan
                    </div>

                    <div>
                        <?= e($data['jurusan'] ?? '-') ?>
                    </div>


                    <div class="label">
                        Status
                    </div>

                    <div>

                        <span class="badge">
                            <?= e($data['status']) ?>
                        </span>

                    </div>

                </div>


                <div
                    class="final"
                    style="margin-top: 18px"
                >

                    <strong>
                        Checklist
                    </strong>

                    <p>
                        Data diri, data orang tua, jurusan,
                        KK, akta, ijazah/SKL, dan pas foto
                        harus lengkap.

                        Setelah dikirim, status akan menjadi
                        <strong>Menunggu Verifikasi</strong>.
                    </p>


                    <?php if ($data['status'] === 'Draft'): ?>

                        <form
                            method="POST"
                            onsubmit="return confirm(
                                'Yakin semua data sudah benar dan ingin mengirim pendaftaran?'
                            );"
                        >

                            <input
                                type="hidden"
                                name="action"
                                value="submit"
                            >

                            <button
                                class="btn"
                                type="submit"
                            >
                                Kirim Pendaftaran ✓
                            </button>

                        </form>

                    <?php else: ?>

                        <p>

                            <strong>
                                Pendaftaran sudah dikirim.
                            </strong>

                            Kamu dapat menunggu verifikasi
                            dari admin sekolah.

                        </p>

                    <?php endif; ?>

                </div>

            </section>


        </main>

    </div>

</div>


</body>
</html>