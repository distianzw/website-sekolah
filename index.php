<?php
require_once __DIR__ . '/security_init.php';
include "config/database.php";

/* ================= KEAMANAN FORM ================= */

if (empty($_SESSION['csrf_pesan'])) {
    $_SESSION['csrf_pesan'] = bin2hex(random_bytes(32));
}

/* ================= PROSES KIRIM PESAN ================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_pesan'])) {

    $nama = trim($_POST['nama'] ?? '');
    $email_pengunjung = trim($_POST['email'] ?? '');
    $isi_pesan = trim($_POST['pesan'] ?? '');
    $token = $_POST['csrf_pesan'] ?? '';

    $pesan_status = '';

    if (!hash_equals($_SESSION['csrf_pesan'], $token)) {
        $pesan_status = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } elseif (!batas_kirim_pesan()) {
        $pesan_status = "Terlalu sering mengirim pesan. Silakan coba lagi beberapa menit lagi.";
    } elseif ($nama === '' || $email_pengunjung === '' || $isi_pesan === '') {
        $pesan_status = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email_pengunjung, FILTER_VALIDATE_EMAIL)) {
        $pesan_status = "Format email tidak valid.";
    } elseif (strlen($nama) > 100 || strlen($isi_pesan) > 3000) {
        $pesan_status = "Nama atau pesan terlalu panjang.";
    } else {

        $kolom_tabel = [];

        $hasil_kolom = mysqli_query($conn, "SHOW COLUMNS FROM pesan");

        if ($hasil_kolom) {
            while ($baris_kolom = mysqli_fetch_assoc($hasil_kolom)) {
                $kolom_tabel[] = $baris_kolom['Field'];
            }
        }

        $cari_kolom = function ($pilihan) use ($kolom_tabel) {
            foreach ($pilihan as $nama_kolom) {
                if (in_array($nama_kolom, $kolom_tabel, true)) {
                    return $nama_kolom;
                }
            }
            return null;
        };

        $kolom_nama = $cari_kolom(['nama', 'name', 'pengirim']);
        $kolom_email = $cari_kolom(['email']);
        $kolom_pesan = $cari_kolom(['pesan', 'isi', 'message', 'pesan_pengirim']);
        $kolom_tanggal = $cari_kolom(['tanggal', 'created_at', 'tgl', 'waktu']);

        if (!$kolom_nama || !$kolom_email || !$kolom_pesan) {
            $pesan_status = "Tabel pesan belum memiliki kolom nama, email, dan pesan yang sesuai.";
        } else {

            $kolom_insert = [$kolom_nama, $kolom_email, $kolom_pesan];
            $nilai_insert = [$nama, $email_pengunjung, $isi_pesan];
            $tipe_data = "sss";

            if ($kolom_tanggal) {
                $kolom_insert[] = $kolom_tanggal;
                $nilai_insert[] = date('Y-m-d H:i:s');
                $tipe_data .= "s";
            }

            $daftar_kolom = implode(
                ", ",
                array_map(function ($kolom) {
                    return "`" . str_replace("`", "``", $kolom) . "`";
                }, $kolom_insert)
            );

            $placeholder = implode(
                ", ",
                array_fill(0, count($nilai_insert), "?")
            );

            $sql_insert = "INSERT INTO pesan ($daftar_kolom) VALUES ($placeholder)";

            $stmt = mysqli_prepare($conn, $sql_insert);

            if ($stmt) {

                $parameter = array_merge([$tipe_data], $nilai_insert);
                $parameter_referensi = [];

                foreach ($parameter as $key => $value) {
                    $parameter_referensi[$key] = &$parameter[$key];
                }

                call_user_func_array(
                    [$stmt, 'bind_param'],
                    $parameter_referensi
                );

                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['pesan_flash'] = [
                        'tipe' => 'sukses',
                        'isi' => 'Terima kasih! Pesan kamu berhasil dikirim.'
                    ];
                } else {
                    $_SESSION['pesan_flash'] = [
                        'tipe' => 'gagal',
                        'isi' => 'Pesan gagal dikirim. Silakan coba kembali.'
                    ];
                }

                mysqli_stmt_close($stmt);

            } else {
                $_SESSION['pesan_flash'] = [
                    'tipe' => 'gagal',
                    'isi' => 'Terjadi kesalahan saat menyiapkan data pesan.'
                ];
            }
        }
    }

    if ($pesan_status !== '') {
        $_SESSION['pesan_flash'] = [
            'tipe' => 'gagal',
            'isi' => $pesan_status
        ];
    }

    $_SESSION['csrf_pesan'] = bin2hex(random_bytes(32));

    header("Location: index.php#form-pesan");
    exit;
}

/* ================= AMBIL NOTIFIKASI ================= */

$notifikasi_pesan = $_SESSION['pesan_flash'] ?? null;
unset($_SESSION['pesan_flash']);

/* ================= AMBIL DATA JURUSAN ================= */

$query_jurusan = mysqli_query(
    $conn,
    "SELECT * FROM jurusan ORDER BY id ASC"
);

if (!$query_jurusan) {
    error_log("Query jurusan gagal: " . mysqli_error($conn));
    die("Terjadi kesalahan. Silakan coba lagi nanti.");
}

/* ================= AMBIL PESAN YANG SUDAH DIBALAS ADMIN ================= */

$data_testimoni = [];

$query_testimoni = mysqli_query(
    $conn,
    "SELECT nama, pesan, balasan, tanggal
     FROM pesan
     WHERE balasan IS NOT NULL
     AND TRIM(balasan) <> ''
     ORDER BY id DESC
     LIMIT 10"
);

if ($query_testimoni) {
    while ($row = mysqli_fetch_assoc($query_testimoni)) {
        $data_testimoni[] = $row;
    }
}

/* ================= FUNGSI FORMAT TANGGAL ================= */

function tanggalTestimoni($tanggal)
{
    if (empty($tanggal)) {
        return '';
    }

    $waktu = strtotime($tanggal);

    if (!$waktu) {
        return '';
    }

    return date('d M Y', $waktu);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SMK ISFI Banjarmasin</title>

    <meta name="theme-color" content="#58a9cc">
    <link rel="manifest" href="manifest.webmanifest">
    <link rel="apple-touch-icon" href="assets/images/logo.png">


    <style>
        /* ================= TOMBOL ALUMNI ================= */

        .alumni-more {
            text-align: center;
            margin-top: 40px;
        }

        .alumni-more a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 26px;
            background: #58a9cc;
            color: #ffffff;
            text-decoration: none;
            border-radius: 30px;
            font-size: 15px;
            font-weight: 600;
            box-shadow: 0 6px 18px rgba(88, 169, 204, 0.20);
            transition: 0.2s ease;
        }

        .alumni-more a:hover {
            background: #438fac;
            transform: translateY(-2px);
        }

        /* ================= FORM PESAN PENGUNJUNG ================= */

        .visitor-message {
            max-width: 850px;
            margin: 55px auto 10px;
            padding: 35px;
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 10px 35px rgba(36, 87, 112, 0.08);
            border: 1px solid #edf3f6;
        }

        .visitor-heading {
            text-align: center;
            margin-bottom: 28px;
        }

        .visitor-heading span {
            color: #58a9cc;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .visitor-heading h3 {
            color: #28566a;
            font-size: 25px;
            margin: 9px 0;
        }

        .visitor-heading p {
            color: #7b8b95;
            font-size: 14px;
            line-height: 1.7;
        }

        .visitor-form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .visitor-form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .visitor-form-group label {
            color: #34596b;
            font-size: 14px;
            font-weight: 600;
        }

        .visitor-form-group input,
        .visitor-form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #dce8ee;
            border-radius: 12px;
            background: #f9fcfd;
            color: #334b59;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: 0.2s;
            box-sizing: border-box;
        }

        .visitor-form-group input:focus,
        .visitor-form-group textarea:focus {
            border-color: #58a9cc;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(88, 169, 204, 0.12);
        }

        .visitor-form-group textarea {
            min-height: 130px;
            resize: vertical;
        }

        .visitor-submit {
            align-self: flex-start;
            border: none;
            padding: 14px 27px;
            border-radius: 30px;
            background: #58a9cc;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .visitor-submit:hover {
            background: #438fac;
            transform: translateY(-2px);
        }

        .visitor-alert {
            padding: 14px 17px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.5;
        }

        .visitor-alert.sukses {
            background: #eaf8ef;
            color: #287344;
            border: 1px solid #c9ead3;
        }

        .visitor-alert.gagal {
            background: #fff0f0;
            color: #b23a3a;
            border: 1px solid #f3cccc;
        }

        /* ================= CAROUSEL TESTIMONI ================= */

        .testimoni-section {
            max-width: 1000px;
            margin: 45px auto 65px;
            padding: 0 20px;
        }

        .testimoni-heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .testimoni-heading span {
            color: #58a9cc;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .testimoni-heading h3 {
            color: #28566a;
            font-size: 27px;
            margin: 10px 0;
        }

        .testimoni-heading p {
            color: #81919a;
            font-size: 14px;
            line-height: 1.7;
        }

        .testimoni-slider {
            position: relative;
            overflow: hidden;
            padding: 5px 5px 15px;
        }

        .testimoni-track {
            display: flex;
            transition: transform 0.55s ease;
            will-change: transform;
        }

        .testimoni-slide {
            flex: 0 0 100%;
            width: 100%;
            min-width: 100%;
            box-sizing: border-box;
            padding: 10px;
        }

        .testimoni-card {
            background: #ffffff;
            border: 1px solid #e8f0f4;
            border-radius: 22px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(36, 87, 112, 0.07);
            position: relative;
        }

        .testimoni-card::before {
            content: "“";
            position: absolute;
            top: 12px;
            right: 25px;
            font-size: 75px;
            line-height: 1;
            color: #e7f4fa;
            font-family: Georgia, serif;
        }

        .testimoni-profile {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 22px;
            position: relative;
            z-index: 1;
        }

        .testimoni-avatar {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e5f5fb;
            color: #398bad;
            font-size: 19px;
            font-weight: 700;
        }

        .testimoni-profile-info h4 {
            margin: 0 0 5px;
            color: #28566a;
            font-size: 15px;
        }

        .testimoni-profile-info span {
            color: #98a7af;
            font-size: 12px;
        }

        .testimoni-message {
            background: #f7fbfd;
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 17px;
        }

        .testimoni-message small,
        .testimoni-reply small {
            display: block;
            color: #58a9cc;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 9px;
        }

        .testimoni-message p,
        .testimoni-reply p {
            color: #536c79;
            font-size: 14px;
            line-height: 1.8;
            margin: 0;
            overflow-wrap: anywhere;
            white-space: pre-line;
        }

        .testimoni-reply {
            background: #edf8fc;
            border-left: 4px solid #58a9cc;
            border-radius: 0 14px 14px 0;
            padding: 18px;
        }

        .testimoni-reply small {
            color: #367f9d;
        }

        .testimoni-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 17px;
            margin-top: 20px;
        }

        .testimoni-arrow {
            width: 38px;
            height: 38px;
            border: none;
            border-radius: 50%;
            background: #eaf6fb;
            color: #347f9e;
            font-size: 21px;
            cursor: pointer;
            transition: 0.2s;
        }

        .testimoni-arrow:hover {
            background: #58a9cc;
            color: #ffffff;
        }

        .testimoni-dots {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .testimoni-dot {
            width: 8px;
            height: 8px;
            padding: 0;
            border: none;
            border-radius: 20px;
            background: #cbdde5;
            cursor: pointer;
            transition: 0.25s;
        }

        .testimoni-dot.active {
            width: 23px;
            background: #58a9cc;
        }

        .testimoni-empty {
            max-width: 750px;
            margin: 0 auto;
            padding: 35px 25px;
            text-align: center;
            background: #ffffff;
            border: 1px dashed #cbdfe8;
            border-radius: 18px;
            color: #82949e;
            font-size: 14px;
            line-height: 1.8;
        }

        .testimoni-empty-icon {
            display: block;
            font-size: 32px;
            margin-bottom: 10px;
        }

        @media (max-width: 600px) {
            .visitor-message {
                margin: 35px 15px 10px;
                padding: 24px 18px;
            }

            .visitor-heading h3 {
                font-size: 21px;
            }

            .visitor-submit {
                width: 100%;
            }

            .testimoni-section {
                margin: 35px auto 45px;
                padding: 0 12px;
            }

            .testimoni-heading h3 {
                font-size: 22px;
            }

            .testimoni-card {
                padding: 22px 18px;
            }

            .testimoni-message,
            .testimoni-reply {
                padding: 15px;
            }
        }
        /* ================= CAROUSEL GURU ================= */

.guru-slider {
    position: relative;
    max-width: 1100px;
    margin: 0 auto;
    padding: 10px 45px 25px;
}

.guru-slider-wrapper {
    overflow: hidden;
    width: 100%;
}

.guru-slider-track {
    display: flex;
    gap: 20px;
    transition: transform 0.5s ease;
    will-change: transform;
}

.guru-slider-track .guru-card {
    flex: 0 0 calc((100% - 60px) / 4);
    min-width: 0;
    box-sizing: border-box;
}

.guru-slider .guru-image {
    overflow: hidden;
}

.guru-slider .guru-image img {
    width: 100%;
    height: 225px;
    object-fit: cover;
    display: block;
}

.guru-slider .guru-no-image {
    height: 225px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf7fc;
    color: #58a9cc;
    font-weight: 600;
}

.guru-slider-arrow {
    position: absolute;
    top: 45%;
    transform: translateY(-50%);
    width: 40px;
    height: 40px;
    border: none;
    border-radius: 50%;
    background: #58a9cc;
    color: white;
    font-size: 25px;
    cursor: pointer;
    z-index: 5;
    transition: 0.2s;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
}

.guru-slider-arrow:hover {
    background: #347f9e;
    transform: translateY(-50%) scale(1.08);
}

.guru-slider-prev {
    left: 0;
}

.guru-slider-next {
    right: 0;
}

.guru-slider-controls {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-top: 22px;
}

.guru-slider-dot {
    width: 9px;
    height: 9px;
    padding: 0;
    border: none;
    border-radius: 20px;
    background: #cbdde5;
    cursor: pointer;
    transition: 0.25s;
}

.guru-slider-dot.active {
    width: 25px;
    background: #58a9cc;
}

.guru-slider-empty {
    width: 100%;
    padding: 35px;
    text-align: center;
    color: #82949e;
    background: #f7fbfd;
    border-radius: 15px;
}

@media (max-width: 900px) {
    .guru-slider-track .guru-card {
        flex-basis: calc((100% - 20px) / 2);
    }
}

@media (max-width: 600px) {
    .guru-slider {
        padding: 10px 35px 20px;
    }

    .guru-slider-track .guru-card {
        flex-basis: 100%;
    }

    .guru-slider .guru-image img,
    .guru-slider .guru-no-image {
        height: 250px;
    }

    .guru-slider-arrow {
        width: 32px;
        height: 32px;
        font-size: 20px;
    }
}

/* ================= PRESTASI SLIDER MODERN ================= */

.prestasi-section {
    background: #eaf8fd;
    padding: 75px 5%;
    overflow: hidden;
}

.prestasi-slider {
    position: relative;
    max-width: 1200px;
    margin: 0 auto;
    padding: 10px 48px 15px;
}

.prestasi-wrapper {
    width: 100%;
    overflow: hidden;
}

.prestasi-track {
    display: flex;
    align-items: stretch;
    gap: 22px;
    transition: transform 0.55s ease;
    will-change: transform;
}

.prestasi-card {
    flex: 0 0 calc((100% - 44px) / 3);
    min-width: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: #ffffff;
    border-radius: 19px;
    border: 1px solid #e8f0f4;
    box-shadow: 0 9px 25px rgba(36, 87, 112, 0.08);
    transition: box-shadow 0.3s ease;
    box-sizing: border-box;
}

.prestasi-card:hover {
    box-shadow: 0 14px 32px rgba(36, 87, 112, 0.14);
}

.prestasi-image {
    width: 100%;
    height: 205px;
    overflow: hidden;
    background: #dceff7;
}

.prestasi-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.prestasi-card:hover .prestasi-image img {
    transform: scale(1.04);
}

.prestasi-no-image {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #58a9cc;
    font-weight: 600;
}

.prestasi-content {
    display: flex;
    flex-direction: column;
    flex: 1;
    padding: 20px;
}

.prestasi-content h3 {
    color: #28566a;
    font-size: 17px;
    line-height: 1.5;
    margin: 0 0 12px;
}

.prestasi-content p {
    color: #71818b;
    font-size: 13px;
    line-height: 1.7;
    margin: 0 0 17px;

    display: -webkit-box;
    -webkit-line-clamp: 4;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.prestasi-content span {
    color: #58a9cc;
    font-size: 12px;
    font-weight: 700;
    margin-top: auto;
}

.prestasi-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 42px;
    height: 42px;
    border: none;
    border-radius: 50%;
    background: #58a9cc;
    color: white;
    font-size: 19px;
    cursor: pointer;
    z-index: 5;
    box-shadow: 0 5px 15px rgba(36, 87, 112, 0.15);
    transition: 0.25s;
}

.prestasi-arrow:hover {
    background: #28566a;
    transform: translateY(-50%) scale(1.08);
}

.prestasi-arrow:disabled {
    opacity: 0.45;
    cursor: default;
}

.prestasi-prev {
    left: 0;
}

.prestasi-next {
    right: 0;
}

.prestasi-controls {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 9px;
    margin-top: 25px;
}

.prestasi-dot {
    width: 9px;
    height: 9px;
    padding: 0;
    border: none;
    border-radius: 20px;
    background: #bfdce8;
    cursor: pointer;
    transition: 0.3s;
}

.prestasi-dot.active {
    width: 25px;
    background: #58a9cc;
}

.prestasi-empty {
    max-width: 750px;
    margin: 0 auto;
    padding: 35px;
    text-align: center;
    color: #82949e;
    background: #ffffff;
    border-radius: 18px;
}

/* TABLET */

@media (max-width: 900px) {
    .prestasi-card {
        flex-basis: calc((100% - 22px) / 2);
    }
}

/* HP */

@media (max-width: 600px) {
    .prestasi-section {
        padding: 55px 12px;
    }

    .prestasi-slider {
        padding: 10px 35px 15px;
    }

    .prestasi-card {
        flex-basis: 100%;
    }

    .prestasi-image {
        height: 220px;
    }

    .prestasi-content {
        padding: 17px;
    }

    .prestasi-arrow {
        width: 31px;
        height: 31px;
        font-size: 15px;
    }
}


/* ================= FITUR FASILITAS & PINTAS CEPAT ================= */
.facility-shortcut-section {
    width: min(1200px, 92%);
    margin: 36px auto 28px;
    display: grid;
    gap: 22px;
}
.facility-panel, .quick-panel {
    background: linear-gradient(135deg, #ffffff 0%, #f5fbff 100%);
    border: 1px solid #e1f0f8;
    border-radius: 26px;
    box-shadow: 0 12px 32px rgba(37, 103, 139, .08);
    padding: 25px;
}
.facility-panel { display: grid; grid-template-columns: 270px 1fr; gap: 22px; align-items: center; }
.facility-intro .eyebrow, .quick-intro .eyebrow {
    color: #58a9cc; font-size: 11px; font-weight: 800; letter-spacing: 1.8px; margin: 0 0 8px;
}
.facility-intro h2, .quick-intro h2 { color: #28566a; font-size: 24px; margin: 0 0 10px; }
.facility-intro p, .quick-intro p { color: #718694; line-height: 1.7; font-size: 14px; margin: 0 0 15px; }
.facility-more, .quick-more {
    display: inline-flex; align-items: center; gap: 8px; text-decoration: none;
    color: #fff; background: #58a9cc; border-radius: 30px; padding: 12px 18px;
    font-size: 13px; font-weight: 700; box-shadow: 0 6px 16px rgba(88,169,204,.2); transition: .25s;
}
.facility-more:hover, .quick-more:hover { background: #347f9e; transform: translateY(-2px); }
.facility-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 13px; }
.facility-card {
    min-height: 150px; position: relative; overflow: hidden; border-radius: 17px; background: #dceef7;
    box-shadow: 0 6px 16px rgba(30,77,105,.10); display: flex; align-items: flex-end;
}
.facility-card img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .45s ease; }
.facility-card:hover img { transform: scale(1.06); }
.facility-card::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, transparent 20%, rgba(12,40,55,.78) 100%); }
.facility-card span { position: relative; z-index: 1; color: #fff; font-size: 13px; font-weight: 700; line-height: 1.4; padding: 13px; }
.quick-panel { display: grid; grid-template-columns: 230px 1fr auto; gap: 18px; align-items: center; background: linear-gradient(110deg, #378fc1, #72c1e1 34%, #f9fdff 34%); }
.quick-intro { padding: 4px 8px; }
.quick-intro .eyebrow, .quick-intro h2, .quick-intro p { color: #fff; }
.quick-links { display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; }
.quick-link { min-width: 90px; padding: 13px 10px; border-radius: 17px; text-align: center; text-decoration: none; color: #28566a; background: rgba(255,255,255,.88); border: 1px solid #e7f2f8; box-shadow: 0 5px 14px rgba(35,92,125,.07); transition: .25s; }
.quick-link:hover { transform: translateY(-4px); background: #fff; box-shadow: 0 10px 22px rgba(35,92,125,.13); }
.quick-symbol { width: 42px; height: 42px; margin: 0 auto 8px; border-radius: 14px; display: grid; place-items: center; color: #398bad; background: #e9f6fc; font-size: 20px; font-weight: 800; }
.quick-link span:last-child { font-size: 12px; font-weight: 700; }
.quick-more { background: #28566a; white-space: nowrap; }
.quick-more:hover { background: #183f52; }
@media (max-width: 1000px) {
    .facility-panel { grid-template-columns: 1fr; }
    .facility-grid { grid-template-columns: repeat(3, minmax(0,1fr)); }
    .quick-panel { grid-template-columns: 1fr; background: linear-gradient(180deg, #378fc1 0 33%, #f9fdff 33%); }
    .quick-intro { text-align: center; }
    .quick-more { justify-self: center; }
}
@media (max-width: 600px) {
    .facility-shortcut-section { width: calc(100% - 24px); margin: 25px auto; }
    .facility-panel, .quick-panel { padding: 18px; border-radius: 20px; }
    .facility-grid { grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px; }
    .facility-card { min-height: 135px; }
    .quick-links { display: grid; grid-template-columns: repeat(3, 1fr); gap: 9px; }
    .quick-link { min-width: 0; padding: 12px 6px; }
    .quick-symbol { width: 36px; height: 36px; font-size: 17px; }
    .facility-intro h2, .quick-intro h2 { font-size: 21px; }
}

    </style>

    <link rel="stylesheet" href="assets/css/style.css?v=6">
</head>

<body>

    <!-- ================= NAVBAR ================= -->
    <header class="navbar">

        <div class="logo-area">
            <img src="assets/images/logo.png" alt="Logo SMK ISFI">

            <div>
                <h2>SMK ISFI</h2>
                <span>BANJARMASIN</span>
            </div>
        </div>

        <nav class="main-nav">

            <a href="#beranda">Beranda</a>
            <a href="#tentang">Tentang</a>

            <div class="menu-more">

                <button
                    class="menu-toggle"
                    type="button"
                    aria-expanded="false"
                    aria-controls="moreMenu">
                    Menu
                    <span class="menu-arrow">></span>
                </button>

                <div class="more-menu-panel" id="moreMenu">

                    <a href="#jurusan">
                        <img src="assets/images/jurusan-icon.png" alt="Jurusan">
                        <span>Jurusan</span>
                    </a>

                    <a href="#prestasi">
                        <img src="assets/images/prestasi-icon.png" alt="Prestasi">
                        <span>Prestasi</span>
                    </a>

                    <a href="#guru">
                        <img src="assets/images/pengajar-icon.png" alt="Guru">
                        <span>Guru</span>
                    </a>

                    <a href="#galeri">
                        <img src="assets/images/galeri-icon.png" alt="Galeri">
                        <span>Galeri</span>
                    </a>

                    <a href="alumni_login.php">
                        <img src="assets/images/alumni-icon.png" alt="Alumni">
                        <span>Alumni</span>
                    </a>

                    <a href="ppdb_login.php" class="menu-ppdb">
                        <img src="assets/images/ppdb-menu.png" alt="PPDB">
                        <span>PPDB</span>
                    </a>

                </div>

            </div>

            <a href="ppdb_login.php" class="ppdb-nav">PPDB</a>
            <a href="#kontak">Kontak</a>

        </nav>

    </header>

    <div class="menu-overlay" aria-hidden="true"></div>


    <!-- ================= BERANDA ================= -->
    <section id="beranda" class="hero">

        <div class="hero-content">

            <p class="small-title">SELAMAT DATANG DI</p>

            <h1>
                SMK ISFI
                <span>BANJARMASIN</span>
            </h1>

            <p class="hero-description">
                Mencetak generasi yang kompeten, berkarakter,
                profesional, dan siap menghadapi dunia kerja
                maupun melanjutkan pendidikan.
            </p>

            <div class="hero-buttons">

                <a class="hero-btn hero-btn-primary" href="#tentang">
                    <span>Kenali Sekolah</span>
                    <span class="btn-arrow">→</span>
                </a>

                <a class="hero-btn hero-btn-secondary" href="#jurusan">
                    <span>Lihat Jurusan</span>
                    <span class="btn-arrow">→</span>
                </a>

            </div>

        </div>


        <div class="hero-slider" aria-label="Galeri foto SMK ISFI Banjarmasin">

            <div class="hero-slides">

                <?php
                $hero_images = [];

                $hero_patterns = [
                    'assets/images/ispi lanskap.png',
                    'assets/images/ispi.png',
                    'assets/images/angktn 56.png',
                    'assets/images/angktn 57.png'
                ];

                foreach ($hero_patterns as $pattern) {

                    $found = glob($pattern);

                    if ($found) {
                        foreach ($found as $file) {
                            if (
                                is_file($file) &&
                                !in_array($file, $hero_images, true)
                            ) {
                                $hero_images[] = $file;
                            }
                        }
                    }
                }

                usort($hero_images, function ($a, $b) {
                    $aMain = basename($a) === 'sekolah1.png';
                    $bMain = basename($b) === 'sekolah1.png';

                    return $aMain === $bMain
                        ? 0
                        : ($aMain ? -1 : 1);
                });

                if (!empty($hero_images)) {
                    foreach ($hero_images as $index => $hero_image) {
                ?>

                        <div class="hero-slide <?php echo $index === 0 ? 'active' : ''; ?>">
                            <img
                                src="<?php echo htmlspecialchars($hero_image, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="Foto SMK ISFI Banjarmasin">
                        </div>

                <?php
                    }
                } else {
                ?>

                    <div class="hero-slide active hero-slide-empty">
                        <span>Foto sekolah belum tersedia</span>
                    </div>

                <?php } ?>

            </div>


            <?php if (count($hero_images) > 1) { ?>

                <button
                    class="hero-slider-btn prev"
                    type="button"
                    aria-label="Foto sebelumnya">
                    ‹
                </button>

                <button
                    class="hero-slider-btn next"
                    type="button"
                    aria-label="Foto berikutnya">
                    ›
                </button>

                <div class="hero-slider-dots">

                    <?php foreach ($hero_images as $index => $hero_image) { ?>

                        <button
                            type="button"
                            class="hero-dot <?php echo $index === 0 ? 'active' : ''; ?>"
                            data-slide="<?php echo $index; ?>"
                            aria-label="Buka foto <?php echo $index + 1; ?>">
                        </button>

                    <?php } ?>

                </div>

                <div class="hero-slider-label">
                    <span>SMK ISFI</span>
                    <span class="hero-slider-count">
                        1 / <?php echo count($hero_images); ?>
                    </span>
                </div>

            <?php } ?>

        </div>

    </section>



    <!-- ================= FASILITAS & PINTAS CEPAT ================= -->
    <section class="facility-shortcut-section" aria-label="Fasilitas dan akses cepat sekolah">
        <div class="facility-panel" id="fasilitas">
            <div class="facility-intro">
                <p class="eyebrow">SARANA PENDUKUNG BELAJAR</p>
                <h2>Fasilitas Sekolah</h2>
                <p>Berbagai fasilitas untuk mendukung kegiatan belajar, praktik, dan pengembangan keterampilan siswa.</p>
                <a class="facility-more" href="fasilitas.php">Lihat Semua Fasilitas <span aria-hidden="true">→</span></a>
            </div>
            <div class="facility-grid">
                <article class="facility-card">
                    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSZ5IBBJtdDa6FW4on_WrKBbD4Fmbshl_WlrPDcCAyN2gLYf_MI_mKtfbI&s=10" alt="Ruang kelas SMK ISFI" loading="lazy">
                    <span>Ruang Kelas Nyaman</span>
                </article>
                <article class="facility-card">
                    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRgoNqx00jiBMPhLoOF1wdi_msQOLXdJg3b25xkQBki6ECGYyS-_i0XHbCW&s=10" alt="Laboratorium farmasi" loading="lazy">
                    <span>Laboratorium Farmasi</span>
                </article>
                <article class="facility-card">
                    <img src="https://pengadaan.penerbitdeepublish.com/wp-content/uploads/2024/06/perpustakaan-di-surabaya.webp" alt="Perpustakaan sekolah" loading="lazy">
                    <span>Perpustakaan</span>
                </article>
                <article class="facility-card">
                    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTknup7CIaFW4SFzi9qcYQFzGSsMjx2FHOIzSccFRgp9EG3w0sMUlf0WUNS&s=10" alt="Laboratorium komputer" loading="lazy">
                    <span>Lab Komputer</span>
                </article>
                <article class="facility-card">
                    <img src="https://bse.telkomuniversity.ac.id/wp-content/uploads/2024/10/wipi.jpg" alt="Fasilitas akses internet" loading="lazy">
                    <span>Akses Internet</span>
                </article>
            </div>
        </div>

    </section>

    <!-- ================= STATISTIK ================= -->
    <section class="stats">

        <div class="stat-card">
            <h2>70+</h2>
            <p>Guru & Tenaga Pendidik</p>
        </div>

        <div class="stat-card">
            <h2>769+</h2>
            <p>Siswa Aktif</p>
        </div>

        <div class="stat-card">
            <h2>100K+</h2>
            <p>Alumni</p>
        </div>

        <div class="stat-card">
            <h2>1965</h2>
            <p>Tahun Berdiri</p>
        </div>

    </section>


    <!-- ================= TENTANG ================= -->
    <section id="tentang" class="section">

        <div class="section-title">
            <p>TENTANG SEKOLAH</p>
            <h2>SMK ISFI Banjarmasin</h2>
        </div>

        <div class="about">

            <div class="about-image">
                <img
                    src="assets/images/kepala-sekolah.png"
                    alt="Kepala Sekolah SMK ISFI">
            </div>

            <div class="about-text">

                <h2>Profil Sekolah</h2>

                <p>
                    SMK ISFI Banjarmasin merupakan Sekolah Menengah Kejuruan
                    yang berkomitmen memberikan pendidikan berkualitas serta
                    membekali peserta didik dengan pengetahuan, keterampilan,
                    dan karakter untuk menghadapi dunia kerja maupun melanjutkan
                    pendidikan.
                </p>

                <p>
                    Sekolah ini berdiri pada 1 September 1965 dan terus berkembang
                    dalam memberikan pendidikan kejuruan. SMK ISFI Banjarmasin
                    berada di bawah naungan Yayasan Pembangunan ISFI Kalimantan
                    Selatan dan telah terakreditasi A.
                </p>

            </div>

        </div>

<div class="video-container video-profil">
    <iframe
        src="https://www.youtube.com/embed/lnnRc3HChJs"
        title="Video Profil SMK ISFI Banjarmasin"
        loading="lazy"
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
        referrerpolicy="strict-origin-when-cross-origin"
        allowfullscreen>
    </iframe>
</div>


        <!-- ================= VISI & MISI ================= -->
        <div class="visi-misi-section">

            <div class="sub-title">
                <span>INFORMASI SEKOLAH</span>
                <h2>Visi & Misi</h2>
                <p>Landasan dan arah pengembangan SMK ISFI Banjarmasin</p>
            </div>

            <div class="visi-misi-table">

                <div class="vm-row">

                    <div class="vm-label">
                        <strong>VISI</strong>
                    </div>

                    <div class="vm-content">

                        <h3>Visi Sekolah</h3>

                        <p>
                            Menghasilkan insan yang beriman, bertakwa, inovatif,
                            kreatif, mandiri dan berdaya saing tinggi yang didukung
                            dengan teknologi terkini.
                        </p>

                    </div>

                </div>


                <div class="vm-row">

                    <div class="vm-label">
                        <strong>MISI</strong>
                    </div>

                    <div class="vm-content">

                        <h3>Misi Sekolah</h3>

                        <ol>
                            <li>
                                Menyelenggarakan pendidikan yang berakar pada norma agama
                                dan nilai budaya bangsa Indonesia.
                            </li>

                            <li>
                                Meningkatkan mutu pendidikan yang inovatif, kreatif,
                                mandiri dan berjiwa kewirausahaan serta berkeunggulan
                                di bidang IPTEK.
                            </li>

                            <li>
                                Menyiapkan siswa menjadi calon tenaga kerja yang handal
                                serta mampu bersaing di tingkat regional, nasional
                                maupun global.
                            </li>

                            <li>
                                Meningkatkan pelayanan pendidikan dan pengelolaan sekolah
                                melalui pelayanan prima.
                            </li>

                            <li>
                                Menjalin kerja sama dengan masyarakat, dunia usaha dan
                                dunia industri serta lembaga pendidikan lainnya.
                            </li>
                        </ol>

                    </div>

                </div>

            </div>

        </div>


        <!-- ================= TUJUAN ================= -->
        <div class="tujuan-box">

            <div class="tujuan-content">

                <span>TUJUAN</span>

                <h3>Tujuan SMK ISFI Banjarmasin</h3>

                <p>
                    Mewujudkan peserta didik yang beriman dan bertakwa, memiliki
                    karakter yang baik, kreatif, inovatif, mandiri, menguasai
                    keterampilan sesuai bidang keahlian serta mampu beradaptasi
                    dengan perkembangan teknologi dan kebutuhan dunia kerja.
                </p>

            </div>

        </div>

    </section>


    <!-- ================= JURUSAN ================= -->
    <section id="jurusan" class="jurusan-section">

        <div class="section-title">
            <p>PROGRAM KEAHLIAN</p>
            <h2>Jurusan Kami</h2>
        </div>

        <div class="jurusan-container">

            <?php
            $query_jurusan = mysqli_query(
                $conn,
                "SELECT * FROM jurusan LIMIT 5"
            );

            if ($query_jurusan && mysqli_num_rows($query_jurusan) > 0):

                while ($jurusan = mysqli_fetch_assoc($query_jurusan)):

                    $nama = $jurusan['nama_jurusan']
                        ?? $jurusan['nama']
                        ?? '';

                    $deskripsi = $jurusan['deskripsi']
                        ?? $jurusan['keterangan']
                        ?? '';

                    $gambar = $jurusan['gambar']
                        ?? $jurusan['foto']
                        ?? '';

                    $gambar = basename($gambar);
            ?>

                    <div class="jurusan-card">

                        <div class="jurusan-image">

                            <?php if (!empty($gambar)): ?>

                                <img
                                    src="assets/images/jurusan/<?php echo htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">

                            <?php else: ?>

                                <div class="no-image">
                                    Tidak ada gambar
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="jurusan-content">

                            <h3>
                                <?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>
                            </h3>

                            <p>
                                <?php echo htmlspecialchars($deskripsi, ENT_QUOTES, 'UTF-8'); ?>
                            </p>

                        </div>

                    </div>

            <?php
                endwhile;
            else:
            ?>

                <p class="data-kosong">
                    Data jurusan belum tersedia.
                </p>

            <?php endif; ?>

        </div>

    </section>


    <!-- ================= INFO TERBARU ================= -->
    <section class="info-ticker">

        <div class="ticker-label">
            <span class="ticker-dot"></span>
            INFO TERBARU
        </div>

        <div class="ticker-window">

            <div class="ticker-track">

                <div class="ticker-content">
                    <span>SMK ISFI Banjarmasin</span>
                    <i>✦</i>
                    Membangun Generasi Unggul dan Berprestasi
                    <i>✦</i>
                    Pendidikan Farmasi dan Teknologi untuk Masa Depan
                    <i>✦</i>
                    Bersama SMK ISFI, Raih Masa Depan Gemilang
                    <i>✦</i>
                </div>

                <div class="ticker-content" aria-hidden="true">
                    <span>SMK ISFI Banjarmasin</span>
                    <i>✦</i>
                    Membangun Generasi Unggul dan Berprestasi
                    <i>✦</i>
                    Pendidikan Farmasi dan Teknologi untuk Masa Depan
                    <i>✦</i>
                    Bersama SMK ISFI, Raih Masa Depan Gemilang
                    <i>✦</i>
                </div>

            </div>

        </div>

    </section>


<!-- ================= PRESTASI SLIDER ================= -->
<section id="prestasi" class="prestasi-section">

    <div class="section-title">
        <p>PRESTASI SEKOLAH</p>
        <h2>Prestasi Kami</h2>
    </div>

    <?php
    $query_prestasi = mysqli_query(
        $conn,
        "SELECT * FROM prestasi ORDER BY id DESC"
    );

    $jumlah_prestasi = $query_prestasi
        ? mysqli_num_rows($query_prestasi)
        : 0;
    ?>

    <?php if ($jumlah_prestasi > 0): ?>

        <div class="prestasi-slider" id="prestasiSlider">

            <button type="button"
                class="prestasi-arrow prestasi-prev"
                id="prestasiPrev"
                aria-label="Prestasi sebelumnya">
                &#10094;
            </button>

            <div class="prestasi-wrapper" id="prestasiWrapper">

                <div class="prestasi-track" id="prestasiTrack">

                    <?php while ($prestasi = mysqli_fetch_assoc($query_prestasi)): ?>

                        <?php
                        $judul = $prestasi['judul'] ?? '';
                        $deskripsi = $prestasi['deskripsi'] ?? '';
                        $tanggal = $prestasi['tanggal'] ?? '';
                        $gambar = basename($prestasi['gambar'] ?? '');
                        ?>

                        <div class="prestasi-card">

                            <div class="prestasi-image">

                                <?php if (!empty($gambar)): ?>

                                    <img
                                        src="assets/images/prestasi/<?php echo htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="<?php echo htmlspecialchars($judul, ENT_QUOTES, 'UTF-8'); ?>"
                                        loading="lazy">

                                <?php else: ?>

                                    <div class="prestasi-no-image">
                                        Foto Prestasi
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="prestasi-content">

                                <h3>
                                    <?php echo htmlspecialchars($judul, ENT_QUOTES, 'UTF-8'); ?>
                                </h3>

                                <p>
                                    <?php echo htmlspecialchars($deskripsi, ENT_QUOTES, 'UTF-8'); ?>
                                </p>

                                <?php if (!empty($tanggal)): ?>

                                    <span>
                                        <?php echo date('d-m-Y', strtotime($tanggal)); ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endwhile; ?>

                </div>

            </div>

            <button type="button"
                class="prestasi-arrow prestasi-next"
                id="prestasiNext"
                aria-label="Prestasi berikutnya">
                &#10095;
            </button>

        </div>

        <div class="prestasi-controls" id="prestasiDots"></div>

    <?php else: ?>

        <div class="prestasi-empty">
            Belum ada data prestasi.
        </div>

    <?php endif; ?>

</section>



    <!-- ================= GURU ================= -->
   <!-- ================= GURU ================= -->
<section id="guru" class="guru-section">

    <div class="section-title">
        <p>TENAGA PENDIDIK</p>
        <h2>Guru Kami</h2>
    </div>

    <div class="guru-slider">

        <?php
        $query_guru = mysqli_query(
            $conn,
            "SELECT * FROM guru ORDER BY id DESC"
        );

        $jumlah_guru = $query_guru
            ? mysqli_num_rows($query_guru)
            : 0;
        ?>

        <?php if ($jumlah_guru > 0): ?>

            <div class="guru-slider-wrapper" id="guruSlider">

                <div class="guru-slider-track" id="guruTrack">

                    <?php while ($guru = mysqli_fetch_assoc($query_guru)): ?>

                        <?php
                        $nama = $guru['nama']
                            ?? $guru['nama_guru']
                            ?? $guru['namaGuru']
                            ?? 'Nama Guru';

                        $jabatan = $guru['jabatan']
                            ?? $guru['posisi']
                            ?? $guru['role']
                            ?? '';

                        $foto = $guru['foto']
                            ?? $guru['gambar']
                            ?? $guru['foto_guru']
                            ?? '';

                        $deskripsi = $guru['deskripsi']
                            ?? $guru['keterangan']
                            ?? '';

                        $fotoPath = '';

                        if (!empty($foto)) {
                            $namaFoto = basename($foto);

                            if (file_exists("assets/images/guru/" . $namaFoto)) {
                                $fotoPath = "assets/images/guru/" . $namaFoto;
                            }
                        }
                        ?>

                        <div class="guru-card">

                            <div class="guru-image">

                                <?php if (!empty($fotoPath)): ?>

                                    <img
                                        src="<?php echo htmlspecialchars($fotoPath, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="<?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">

                                <?php else: ?>

                                    <div class="guru-no-image">
                                        Foto Guru
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="guru-content">

                                <h3>
                                    <?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>
                                </h3>

                                <?php if (!empty($jabatan)): ?>
                                    <p class="guru-jabatan">
                                        <?php echo htmlspecialchars($jabatan, ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($deskripsi)): ?>
                                    <p class="guru-deskripsi">
                                        <?php echo htmlspecialchars($deskripsi, ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endwhile; ?>

                </div>

            </div>

            <?php if ($jumlah_guru > 1): ?>

                <button
                    type="button"
                    class="guru-slider-arrow guru-slider-prev"
                    id="guruPrev"
                    aria-label="Guru sebelumnya">
                    ‹
                </button>

                <button
                    type="button"
                    class="guru-slider-arrow guru-slider-next"
                    id="guruNext"
                    aria-label="Guru berikutnya">
                    ›
                </button>

                <div class="guru-slider-controls" id="guruDots"></div>

            <?php endif; ?>

        <?php else: ?>

            <div class="guru-slider-empty">
                Belum ada data guru.
            </div>

        <?php endif; ?>

    </div>

</section>


<!-- ================= GALERI ================= -->

<section id="galeri" class="gallery-section">

    <div class="section-title gallery-public-heading">
        <p>DOKUMENTASI SEKOLAH</p>
        <h2>Galeri SMK ISFI</h2>
        <span>
            Mengabadikan berbagai kegiatan, pengalaman, dan momen
            berharga keluarga besar SMK ISFI Banjarmasin.
        </span>
    </div>

    <?php
    // Mengambil foto dari tabel yang sama dengan dashboard admin/galeri.php.
    $query_galeri_home = mysqli_query(
        $conn,
        "SELECT id, judul, gambar, keterangan
         FROM galeri
         ORDER BY id DESC
         LIMIT 8"
    );
    ?>

    <div class="gallery-public-grid">

        <?php if ($query_galeri_home && mysqli_num_rows($query_galeri_home) > 0): ?>

            <?php while ($foto_galeri = mysqli_fetch_assoc($query_galeri_home)): ?>

                <?php
                $judul_galeri = trim($foto_galeri['judul'] ?? '');
                $keterangan_galeri = trim($foto_galeri['keterangan'] ?? '');

                // Admin menyimpan nama file ke assets/images/.
                // basename mencegah nilai database keluar dari folder gambar.
                $nama_file_galeri = basename(trim($foto_galeri['gambar'] ?? ''));
                $url_galeri = 'assets/images/' . rawurlencode($nama_file_galeri);
                ?>

                <article class="gallery-public-card">

                    <div class="gallery-public-image">
                        <?php if ($nama_file_galeri !== ''): ?>
                            <button
                                type="button"
                                class="gallery-open-image"
                                data-full="<?php echo htmlspecialchars($url_galeri, ENT_QUOTES, 'UTF-8'); ?>"
                                data-title="<?php echo htmlspecialchars($judul_galeri !== '' ? $judul_galeri : 'Dokumentasi SMK ISFI Banjarmasin', ENT_QUOTES, 'UTF-8'); ?>"
                                aria-label="Lihat foto <?php echo htmlspecialchars($judul_galeri !== '' ? $judul_galeri : 'galeri sekolah', ENT_QUOTES, 'UTF-8'); ?>">
                                <img
                                    src="<?php echo htmlspecialchars($url_galeri, ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($judul_galeri !== '' ? $judul_galeri : 'Dokumentasi SMK ISFI Banjarmasin', ENT_QUOTES, 'UTF-8'); ?>"
                                    loading="lazy">
                                <span class="gallery-zoom-hint" aria-hidden="true">＋</span>
                            </button>
                        <?php else: ?>
                            <div class="gallery-public-image-empty">
                                Foto belum tersedia
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="gallery-public-content">
                        <h3>
                            <?php echo htmlspecialchars($judul_galeri !== '' ? $judul_galeri : 'Dokumentasi Sekolah', ENT_QUOTES, 'UTF-8'); ?>
                        </h3>

                        <?php if ($keterangan_galeri !== ''): ?>
                            <p>
                                <?php echo htmlspecialchars($keterangan_galeri, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php else: ?>
                            <p class="gallery-public-muted">
                                Dokumentasi kegiatan SMK ISFI Banjarmasin.
                            </p>
                        <?php endif; ?>
                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="gallery-public-empty">
                <div class="gallery-public-empty-icon">▧</div>
                <h3>Belum Ada Foto Galeri</h3>
                <p>
                    Foto dokumentasi yang ditambahkan melalui dashboard admin
                    akan ditampilkan di bagian ini.
                </p>
            </div>

        <?php endif; ?>

    </div>

</section>

<!-- LIGHTBOX GALERI -->
<div class="gallery-lightbox" id="galleryLightbox" aria-hidden="true">
    <button type="button" class="gallery-lightbox-close" aria-label="Tutup foto">&times;</button>
    <div class="gallery-lightbox-inner" role="dialog" aria-modal="true" aria-label="Pratinjau foto galeri">
        <img src="" alt="" id="galleryLightboxImage">
        <p id="galleryLightboxCaption"></p>
    </div>
</div>

<!-- ================= AKHIR GALERI ================= -->

    <!-- ================= ALUMNI ================= -->
    <section id="alumni" class="alumni-section">

        <div class="section-title">
            <p>JEJAK LULUSAN</p>
            <h2>Alumni Kami</h2>
        </div>

        <div class="alumni-container">

            <?php
            $query_alumni = mysqli_query(
                $conn,
                "SELECT * FROM alumni ORDER BY nama ASC LIMIT 4"
            );

            if ($query_alumni && mysqli_num_rows($query_alumni) > 0):

                while ($alumni = mysqli_fetch_assoc($query_alumni)):

                    $nama = $alumni['nama']
                        ?? $alumni['nama_alumni']
                        ?? 'Nama Alumni';

                    $tahun = $alumni['tahun_lulus']
                        ?? $alumni['tahun']
                        ?? '';

                    $pekerjaan = $alumni['pekerjaan']
                        ?? $alumni['status']
                        ?? '';

                    $cerita = $alumni['cerita']
                        ?? $alumni['keterangan']
                        ?? '';

                    $foto = $alumni['foto']
                        ?? $alumni['gambar']
                        ?? '';
            ?>

                    <div class="alumni-card">

                        <div class="alumni-image">

                            <?php if (!empty($foto)): ?>

                                <?php
                                $fotoPath = '';

                                if (file_exists("assets/images/alumni/" . $foto)) {
                                    $fotoPath = "assets/images/alumni/" . $foto;
                                } elseif (file_exists("assets/images/" . $foto)) {
                                    $fotoPath = "assets/images/" . $foto;
                                }
                                ?>

                                <?php if (!empty($fotoPath)): ?>

                                    <img
                                        src="<?php echo htmlspecialchars($fotoPath); ?>"
                                        alt="<?php echo htmlspecialchars($nama); ?>">

                                <?php else: ?>

                                    <div class="alumni-no-image">
                                        Foto tidak tersedia
                                    </div>

                                <?php endif; ?>

                            <?php else: ?>

                                <div class="alumni-no-image">
                                    Foto tidak tersedia
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="alumni-content">

                            <h3>
                                <?php echo htmlspecialchars($nama); ?>
                            </h3>

                            <?php if (!empty($tahun)): ?>

                                <span class="alumni-tahun">
                                    Lulusan <?php echo htmlspecialchars($tahun); ?>
                                </span>

                            <?php endif; ?>

                            <?php if (!empty($pekerjaan)): ?>

                                <p class="alumni-pekerjaan">
                                    <?php echo htmlspecialchars($pekerjaan); ?>
                                </p>

                            <?php endif; ?>

                            <?php if (!empty($cerita)): ?>

                                <p class="alumni-cerita">
                                    "<?php echo htmlspecialchars($cerita); ?>"
                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

            <?php
                endwhile;
            else:
            ?>

                <p class="alumni-kosong">
                    Belum ada data alumni.
                </p>

            <?php endif; ?>

        </div>

        <div class="alumni-more">

            <a href="alumni_semua.php">
                Lihat Alumni Selengkapnya →
            </a>

        </div>

    </section>


    <!-- ================= KONTAK ================= -->
    <section id="kontak" class="contact-section">

        <div class="section-title">
            <p>HUBUNGI SEKOLAH</p>
            <h2>Kontak Kami</h2>
        </div>

        <?php
        $query_kontak = mysqli_query(
            $conn,
            "SELECT * FROM kontak ORDER BY id DESC LIMIT 1"
        );

        if ($query_kontak && mysqli_num_rows($query_kontak) > 0) {

            $kontak = mysqli_fetch_assoc($query_kontak);

            $email = $kontak['email'] ?? '';
            $instagram = $kontak['instagram'] ?? '';
            $whatsapp = $kontak['whatsapp'] ?? '';
            $alamat = $kontak['alamat'] ?? '';
            $maps = $kontak['maps'] ?? '';
        ?>

            <div class="contact-container">

                <div class="contact-info">

                    <div class="contact-badge">
                        Yuk, terhubung!
                    </div>

                    <h3>SMK ISFI Banjarmasin</h3>

                    <p class="contact-intro">
                        Punya pertanyaan atau ingin mengenal sekolah kami lebih dekat?
                        Silakan hubungi kami melalui salah satu kontak di bawah.
                    </p>

                    <?php if (!empty($alamat)) { ?>

                        <div class="contact-item contact-address">

                            <div class="contact-icon">
                                <img src="assets/images/alamat-icon.png" alt="Alamat">
                            </div>

                            <div>
                                <strong>Alamat</strong>
                                <p>
                                    <?php echo htmlspecialchars($alamat, ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            </div>

                        </div>

                    <?php } ?>


                    <?php if (!empty($email)) { ?>

                        <div class="contact-item">

                            <div class="contact-icon">
                                <img src="assets/images/email.png" alt="Email">
                            </div>

                            <div>
                                <strong>Email</strong>

                                <a href="mailto:<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </div>

                        </div>

                    <?php } ?>


                    <?php if (!empty($whatsapp)) { ?>

                        <div class="contact-item">

                            <div class="contact-icon">
                                <img src="assets/images/whatsapp.png" alt="WhatsApp">
                            </div>

                            <div>
                                <strong>WhatsApp</strong>

                                <a
                                    href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $whatsapp); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer">
                                    Chat dengan kami
                                </a>
                            </div>

                        </div>

                    <?php } ?>


                    <?php if (!empty($instagram)) { ?>

                        <div class="contact-item">

                            <div class="contact-icon">
                                <img src="assets/images/instagram.png" alt="Instagram">
                            </div>

                            <div>
                                <strong>Instagram</strong>

                                <a
                                    href="<?php echo htmlspecialchars($instagram, ENT_QUOTES, 'UTF-8'); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer">
                                    @smk.isfi.banjarmasin
                                </a>
                            </div>

                        </div>

                    <?php } ?>


                    <div class="contact-note">
                        Kami siap membantu memberikan informasi tentang
                        SMK ISFI Banjarmasin.
                    </div>

                </div>


                <!-- ================= MAPS ================= -->
                <div class="contact-map">

                    <div class="map-heading">

                        <div>
                            <span class="map-label">LOCATION</span>
                            <h3>Temukan Kami</h3>
                        </div>

                        <span class="map-pin">📍</span>

                    </div>

                    <div class="map-frame">

                        <iframe
                            src="https://www.google.com/maps?q=SMK%20ISFI%20Banjarmasin&output=embed"
                            width="100%"
                            height="280"
                            style="border:0;"
                            allowfullscreen=""
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>

                    </div>

                    <div class="map-button">

                        <a
                            href="https://www.google.com/maps/search/?api=1&query=-3.294000,114.592400"
                            target="_blank"
                            rel="noopener noreferrer">
                            Buka Google Maps
                            <span>↗</span>
                        </a>

                    </div>

                </div>

            </div>

        <?php
        } else {
        ?>

            <p class="contact-empty">
                Belum ada informasi kontak.
            </p>

        <?php } ?>


        <!-- ================= FORM PESAN PENGUNJUNG ================= -->

        <div class="visitor-message" id="form-pesan">

            <div class="visitor-heading">

                <span>PESAN PENGUNJUNG</span>

                <h3>Kirim Pesan kepada Kami</h3>

                <p>
                    Ada pertanyaan, saran, atau kesan tentang SMK ISFI Banjarmasin?
                    Silakan tuliskan pesan kamu melalui formulir berikut.
                </p>

            </div>


            <?php if ($notifikasi_pesan): ?>

                <div class="visitor-alert <?php echo htmlspecialchars($notifikasi_pesan['tipe']); ?>">
                    <?php echo htmlspecialchars($notifikasi_pesan['isi']); ?>
                </div>

            <?php endif; ?>


            <form method="POST" action="index.php#form-pesan" class="visitor-form">

                <input
                    type="hidden"
                    name="csrf_pesan"
                    value="<?php echo htmlspecialchars($_SESSION['csrf_pesan']); ?>">

                <div class="visitor-form-group">

                    <label for="nama">Nama Lengkap</label>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        maxlength="100"
                        required>

                </div>


                <div class="visitor-form-group">

                    <label for="email">Alamat Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="contoh@email.com"
                        maxlength="150"
                        required>

                </div>


                <div class="visitor-form-group">

                    <label for="pesan">Pesan atau Saran</label>

                    <textarea
                        id="pesan"
                        name="pesan"
                        placeholder="Tuliskan pesan atau saran kamu di sini..."
                        maxlength="3000"
                        required></textarea>

                </div>


                <button
                    type="submit"
                    name="kirim_pesan"
                    class="visitor-submit">
                    Kirim Pesan →
                </button>

            </form>

        </div>


        <!-- ================= CAROUSEL PESAN DAN BALASAN ADMIN ================= -->

        <div class="testimoni-section">

            <div class="testimoni-heading">

                <span>PESAN & TANGGAPAN</span>

                <h3>Apa Kata Mereka?</h3>

                <p>
                    Beberapa pesan dari Alumni/siswa dan tanggapan
                    dari SMK ISFI Banjarmasin.
                </p>

            </div>


            <?php if (!empty($data_testimoni)): ?>

                <div class="testimoni-slider" id="testimoniSlider">

                    <div class="testimoni-track" id="testimoniTrack">

                        <?php foreach ($data_testimoni as $testimoni): ?>

                            <?php
                            $nama_testimoni = trim($testimoni['nama'] ?? '');
                            $pesan_testimoni = trim($testimoni['pesan'] ?? '');
                            $balasan_testimoni = trim($testimoni['balasan'] ?? '');

                            $inisial = !empty($nama_testimoni)
                                ? strtoupper(substr($nama_testimoni, 0, 1))
                                : 'P';

                            $tanggal_testimoni = tanggalTestimoni(
                                $testimoni['tanggal'] ?? ''
                            );
                            ?>

                            <div class="testimoni-slide">

                                <div class="testimoni-card">

                                    <div class="testimoni-profile">

                                        <div class="testimoni-avatar">
                                            <?php echo htmlspecialchars($inisial, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>

                                        <div class="testimoni-profile-info">

                                            <h4>
                                                <?php echo htmlspecialchars($nama_testimoni, ENT_QUOTES, 'UTF-8'); ?>
                                            </h4>

                                            <span>
                                                <?php
                                                echo !empty($tanggal_testimoni)
                                                    ? htmlspecialchars($tanggal_testimoni, ENT_QUOTES, 'UTF-8')
                                                    : 'Pengunjung SMK ISFI';
                                                ?>
                                            </span>

                                        </div>

                                    </div>


                                    <div class="testimoni-message">

                                        <small>PESAN PENGUNJUNG</small>

                                        <p>
                                            <?php echo htmlspecialchars($pesan_testimoni, ENT_QUOTES, 'UTF-8'); ?>
                                        </p>

                                    </div>


                                    <div class="testimoni-reply">

                                        <small>✦ BALASAN SMK ISFI</small>

                                        <p>
                                            <?php echo htmlspecialchars($balasan_testimoni, ENT_QUOTES, 'UTF-8'); ?>
                                        </p>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>


                <?php if (count($data_testimoni) > 1): ?>

                    <div class="testimoni-controls">

                        <button
                            type="button"
                            class="testimoni-arrow"
                            id="testimoniPrev"
                            aria-label="Pesan sebelumnya">
                            ‹
                        </button>

                        <div class="testimoni-dots" id="testimoniDots">

                            <?php foreach ($data_testimoni as $index => $testimoni): ?>

                                <button
                                    type="button"
                                    class="testimoni-dot <?php echo $index === 0 ? 'active' : ''; ?>"
                                    data-index="<?php echo $index; ?>"
                                    aria-label="Lihat pesan <?php echo $index + 1; ?>">
                                </button>

                            <?php endforeach; ?>

                        </div>

                        <button
                            type="button"
                            class="testimoni-arrow"
                            id="testimoniNext"
                            aria-label="Pesan berikutnya">
                            ›
                        </button>

                    </div>

                <?php endif; ?>


            <?php else: ?>

                <div class="testimoni-empty">

                    <span class="testimoni-empty-icon">💬</span>

                    <strong>Belum Ada Pesan yang Dibalas</strong>

                    <p>
                        Pesan dan tanggapan dari pengunjung akan ditampilkan
                        di bagian ini setelah admin memberikan balasan.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- ================= FOOTER ================= -->
    <footer class="footer">

        <div class="footer-inner">

            <div class="footer-brand">
                <strong>SMK ISFI Banjarmasin</strong>
                <span>© 2026</span>
            </div>

            <div class="footer-nav">
                <a href="#beranda">Beranda</a>
                <a href="#tentang">Tentang</a>
                <a href="#jurusan">Jurusan</a>
                <a href="#kontak">Kontak</a>
            </div>

            <div class="footer-copy">
                Mencetak generasi kompeten, berkarakter dan profesional.
            </div>

            <a href="admin/login.php" class="admin-access">

                <span class="admin-access-icon">🔐</span>

                <span class="admin-access-text">
                    <small>Akses</small>
                    Pengelola
                </span>

                <span class="admin-access-arrow">→</span>

            </a>

        </div>

    </footer>


    <!-- ================= JAVASCRIPT SLIDER HERO ================= -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const slider = document.querySelector('.hero-slider');

            if (!slider) return;

            const slides = slider.querySelectorAll('.hero-slide');
            const dots = slider.querySelectorAll('.hero-dot');
            const count = slider.querySelector('.hero-slider-count');
            const next = slider.querySelector('.hero-slider-btn.next');
            const prev = slider.querySelector('.hero-slider-btn.prev');

            if (slides.length <= 1) return;

            let current = 0;
            let timer;

            function showSlide(index) {

                current = (index + slides.length) % slides.length;

                slides.forEach((slide, i) => {
                    slide.classList.toggle('active', i === current);
                });

                dots.forEach((dot, i) => {
                    dot.classList.toggle('active', i === current);
                });

                if (count) {
                    count.textContent = `${current + 1} / ${slides.length}`;
                }
            }

            function startAutoSlide() {
                clearInterval(timer);
                timer = setInterval(() => showSlide(current + 1), 4500);
            }

            if (next) {
                next.addEventListener('click', () => {
                    showSlide(current + 1);
                    startAutoSlide();
                });
            }

            if (prev) {
                prev.addEventListener('click', () => {
                    showSlide(current - 1);
                    startAutoSlide();
                });
            }

            dots.forEach(dot => {
                dot.addEventListener('click', () => {
                    showSlide(Number(dot.dataset.slide));
                    startAutoSlide();
                });
            });

            slider.addEventListener('mouseenter', () => clearInterval(timer));
            slider.addEventListener('mouseleave', startAutoSlide);

            startAutoSlide();

        });
    </script>


    <!-- ================= JAVASCRIPT MENU ================= -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const toggle = document.querySelector('.menu-toggle');
            const more = document.querySelector('.menu-more');
            const panel = document.querySelector('.more-menu-panel');
            const overlay = document.querySelector('.menu-overlay');

            if (!toggle || !more || !panel) return;

            function openMenu() {

                more.classList.add('is-open');
                document.body.classList.add('menu-open');

                toggle.setAttribute('aria-expanded', 'true');

                if (overlay) {
                    overlay.setAttribute('aria-hidden', 'false');
                }
            }

            function closeMenu() {

                more.classList.remove('is-open');
                document.body.classList.remove('menu-open');

                toggle.setAttribute('aria-expanded', 'false');

                if (overlay) {
                    overlay.setAttribute('aria-hidden', 'true');
                }
            }

            toggle.addEventListener('click', function (e) {

                e.stopPropagation();

                more.classList.contains('is-open')
                    ? closeMenu()
                    : openMenu();

            });

            if (overlay) {
                overlay.addEventListener('click', closeMenu);
            }

            panel.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', closeMenu);
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeMenu();
                }
            });

        });
    </script>


    <!-- ================= JAVASCRIPT RIPPLE BUTTON ================= -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            document
                .querySelectorAll('.hero-btn')
                .forEach(function (button) {

                    button.addEventListener('pointerdown', function (event) {

                        const rect = button.getBoundingClientRect();
                        const ripple = document.createElement('span');

                        ripple.className = 'hero-btn-ripple';

                        ripple.style.left = (event.clientX - rect.left) + 'px';
                        ripple.style.top = (event.clientY - rect.top) + 'px';

                        button.appendChild(ripple);

                        setTimeout(function () {
                            ripple.remove();
                        }, 600);

                    });

                });

        });
    </script>


    <!-- ================= JAVASCRIPT CAROUSEL TESTIMONI ================= -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const slider = document.getElementById('testimoniSlider');
            const track = document.getElementById('testimoniTrack');

            if (!slider || !track) return;

            const slides = track.querySelectorAll('.testimoni-slide');
            const dots = document.querySelectorAll('.testimoni-dot');
            const prev = document.getElementById('testimoniPrev');
            const next = document.getElementById('testimoniNext');

            if (slides.length <= 1) return;

            let current = 0;
            let timer = null;

            function showTestimoni(index) {

                current = (index + slides.length) % slides.length;

                track.style.transform = `translateX(-${current * 100}%)`;

                dots.forEach((dot, i) => {
                    dot.classList.toggle('active', i === current);
                });

            }

            function startTestimoniAuto() {

                clearInterval(timer);

                timer = setInterval(function () {
                    showTestimoni(current + 1);
                }, 6000);

            }

            if (prev) {
                prev.addEventListener('click', function () {
                    showTestimoni(current - 1);
                    startTestimoniAuto();
                });
            }

            if (next) {
                next.addEventListener('click', function () {
                    showTestimoni(current + 1);
                    startTestimoniAuto();
                });
            }

            dots.forEach(function (dot) {

                dot.addEventListener('click', function () {

                    const index = Number(dot.dataset.index);

                    showTestimoni(index);
                    startTestimoniAuto();

                });

            });

            slider.addEventListener('mouseenter', function () {
                clearInterval(timer);
            });

            slider.addEventListener('mouseleave', function () {
                startTestimoniAuto();
            });

            startTestimoniAuto();

        });
    </script>

    <!-- ================= JAVASCRIPT CAROUSEL GURU ================= -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const slider = document.getElementById('guruSlider');
    const track = document.getElementById('guruTrack');
    const prev = document.getElementById('guruPrev');
    const next = document.getElementById('guruNext');
    const dotsContainer = document.getElementById('guruDots');

    if (!slider || !track) return;

    const cards = Array.from(track.querySelectorAll('.guru-card'));

    if (cards.length <= 1) return;

    let currentPage = 0;
    let visibleCards = 4;
    let totalPages = 1;
    let autoSlide;

    function getVisibleCards() {
        if (window.innerWidth <= 600) {
            return 1;
        }

        if (window.innerWidth <= 900) {
            return 2;
        }

        return 4;
    }

    function getGap() {
        return parseFloat(getComputedStyle(track).gap) || 0;
    }

    function createDots() {

        dotsContainer.innerHTML = '';

        for (let i = 0; i < totalPages; i++) {

            const dot = document.createElement('button');

            dot.type = 'button';
            dot.className = 'guru-slider-dot';
            dot.setAttribute('aria-label', 'Halaman guru ' + (i + 1));

            dot.addEventListener('click', function () {
                showPage(i);
                restartAutoSlide();
            });

            dotsContainer.appendChild(dot);
        }
    }

    function updateSlider() {

        visibleCards = getVisibleCards();

        totalPages = Math.ceil(cards.length / visibleCards);

        if (currentPage >= totalPages) {
            currentPage = totalPages - 1;
        }

        const maxIndex = Math.max(0, cards.length - visibleCards);

        let startIndex = currentPage * visibleCards;

        startIndex = Math.min(startIndex, maxIndex);

        const cardWidth = cards[0].getBoundingClientRect().width;
        const gap = getGap();

        const distance = startIndex * (cardWidth + gap);

        track.style.transform = 'translateX(-' + distance + 'px)';

        const dots = dotsContainer.querySelectorAll('.guru-slider-dot');

        dots.forEach(function (dot, index) {
            dot.classList.toggle('active', index === currentPage);
        });

        if (prev) {
            prev.disabled = totalPages <= 1;
        }

        if (next) {
            next.disabled = totalPages <= 1;
        }

        if (dotsContainer) {
            dotsContainer.style.display = totalPages > 1 ? 'flex' : 'none';
        }
    }

    function showPage(index) {

        currentPage = (index + totalPages) % totalPages;

        updateSlider();
    }

    function startAutoSlide() {

        clearInterval(autoSlide);

        if (totalPages <= 1) return;

        autoSlide = setInterval(function () {
            showPage(currentPage + 1);
        }, 5000);
    }

    function restartAutoSlide() {
        startAutoSlide();
    }

    if (prev) {
        prev.addEventListener('click', function () {
            showPage(currentPage - 1);
            restartAutoSlide();
        });
    }

    if (next) {
        next.addEventListener('click', function () {
            showPage(currentPage + 1);
            restartAutoSlide();
        });
    }

    slider.addEventListener('mouseenter', function () {
        clearInterval(autoSlide);
    });

    slider.addEventListener('mouseleave', startAutoSlide);

    let resizeTimer;

    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);

        resizeTimer = setTimeout(function () {
            const oldVisible = visibleCards;

            updateSlider();

            if (oldVisible !== visibleCards) {
                createDots();
                updateSlider();
                startAutoSlide();
            }
        }, 150);
    });

    createDots();
    updateSlider();
    startAutoSlide();

});

/* ================= JAVASCRIPT PRESTASI SLIDER ================= */

document.addEventListener('DOMContentLoaded', function () {

    const slider = document.getElementById('prestasiSlider');
    const track = document.getElementById('prestasiTrack');
    const prev = document.getElementById('prestasiPrev');
    const next = document.getElementById('prestasiNext');
    const dotsContainer = document.getElementById('prestasiDots');

    if (!slider || !track) return;

    const cards = Array.from(
        track.querySelectorAll('.prestasi-card')
    );

    if (cards.length <= 1) {
        if (prev) prev.style.display = 'none';
        if (next) next.style.display = 'none';
        if (dotsContainer) dotsContainer.style.display = 'none';
        return;
    }

    let currentPage = 0;
    let visibleCards = 3;
    let totalPages = 1;
    let autoSlide;

    function getVisibleCards() {

        if (window.innerWidth <= 600) return 1;

        if (window.innerWidth <= 900) return 2;

        return 3;
    }

    function getGap() {
        return parseFloat(getComputedStyle(track).gap) || 0;
    }

    function createDots() {

        dotsContainer.innerHTML = '';

        for (let i = 0; i < totalPages; i++) {

            const dot = document.createElement('button');

            dot.type = 'button';
            dot.className = 'prestasi-dot';
            dot.setAttribute(
                'aria-label',
                'Halaman prestasi ' + (i + 1)
            );

            dot.addEventListener('click', function () {
                showPage(i);
                restartAutoSlide();
            });

            dotsContainer.appendChild(dot);
        }
    }

    function updateSlider() {

        visibleCards = getVisibleCards();

        totalPages = Math.ceil(
            Math.max(0, cards.length - visibleCards) /
            visibleCards
        ) + 1;

        currentPage = Math.min(
            currentPage,
            totalPages - 1
        );

        const maxIndex = Math.max(
            0,
            cards.length - visibleCards
        );

        const startIndex = Math.min(
            currentPage * visibleCards,
            maxIndex
        );

        const cardWidth =
            cards[0].getBoundingClientRect().width;

        const distance =
            startIndex * (cardWidth + getGap());

        track.style.transform =
            'translateX(-' + distance + 'px)';

        dotsContainer.querySelectorAll('.prestasi-dot')
            .forEach(function (dot, index) {

                dot.classList.toggle(
                    'active',
                    index === currentPage
                );

            });

        if (prev) {
            prev.disabled = totalPages <= 1;
        }

        if (next) {
            next.disabled = totalPages <= 1;
        }

        dotsContainer.style.display =
            totalPages > 1 ? 'flex' : 'none';
    }

    function showPage(index) {

        currentPage =
            (index + totalPages) % totalPages;

        updateSlider();
    }

    function startAutoSlide() {

        clearInterval(autoSlide);

        if (totalPages <= 1) return;

        autoSlide = setInterval(function () {

            showPage(currentPage + 1);

        }, 5000);
    }

    function restartAutoSlide() {
        startAutoSlide();
    }

    if (prev) {
        prev.addEventListener('click', function () {

            showPage(currentPage - 1);
            restartAutoSlide();

        });
    }

    if (next) {
        next.addEventListener('click', function () {

            showPage(currentPage + 1);
            restartAutoSlide();

        });
    }

    slider.addEventListener('mouseenter', function () {
        clearInterval(autoSlide);
    });

    slider.addEventListener('mouseleave', startAutoSlide);

    let resizeTimer;

    window.addEventListener('resize', function () {

        clearTimeout(resizeTimer);

        resizeTimer = setTimeout(function () {

            currentPage = 0;

            updateSlider();
            createDots();
            updateSlider();
            startAutoSlide();

        }, 200);

    });

    createDots();
    updateSlider();
    startAutoSlide();

});

</script>


<script>
/* LIGHTBOX GALERI SMK ISFI */
(function () {
    const lightbox = document.getElementById('galleryLightbox');
    const lightboxImage = document.getElementById('galleryLightboxImage');
    const lightboxCaption = document.getElementById('galleryLightboxCaption');
    const closeButton = lightbox ? lightbox.querySelector('.gallery-lightbox-close') : null;

    if (!lightbox || !lightboxImage || !closeButton) return;

    function closeGalleryLightbox() {
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('gallery-lightbox-open');
        lightboxImage.src = '';
    }

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('.gallery-open-image');
        if (trigger) {
            lightboxImage.src = trigger.dataset.full || '';
            lightboxImage.alt = trigger.dataset.title || 'Foto galeri SMK ISFI';
            lightboxCaption.textContent = trigger.dataset.title || '';
            lightbox.classList.add('is-open');
            lightbox.setAttribute('aria-hidden', 'false');
            document.body.classList.add('gallery-lightbox-open');
            closeButton.focus();
            return;
        }

        if (event.target === lightbox || event.target === closeButton) {
            closeGalleryLightbox();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && lightbox.classList.contains('is-open')) {
            closeGalleryLightbox();
        }
    });
})();
</script>

<script>
/* PWA: daftarkan service worker agar website bisa dipasang di HP */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('sw.js').catch(function () {});
    });
}
</script>

</body>
</html>