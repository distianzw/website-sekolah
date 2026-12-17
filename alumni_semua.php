<?php
include "config/database.php";

/* ================= FILTER ================= */

$keyword = isset($_GET['keyword'])
    ? mysqli_real_escape_string($conn, $_GET['keyword'])
    : '';

$jurusan_filter = isset($_GET['jurusan'])
    ? mysqli_real_escape_string($conn, $_GET['jurusan'])
    : '';

$tahun_filter = isset($_GET['tahun'])
    ? mysqli_real_escape_string($conn, $_GET['tahun'])
    : '';

/* ================= PAGINATION ================= */

$per_page = 8;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if ($page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $per_page;

/* ================= QUERY DASAR ================= */

$where = "WHERE 1=1";

if ($keyword !== '') {
    $where .= " AND nama LIKE '%$keyword%'";
}

if ($jurusan_filter !== '') {
    $where .= " AND jurusan = '$jurusan_filter'";
}

if ($tahun_filter !== '') {
    $where .= " AND tahun_lulus = '$tahun_filter'";
}

/* ================= JUMLAH DATA ================= */

$query_total = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM alumni $where"
);

$data_total = mysqli_fetch_assoc($query_total);
$total_alumni = $data_total['total'];

$total_page = ceil($total_alumni / $per_page);

/* ================= DATA ALUMNI ================= */

$query_alumni = mysqli_query(
    $conn,
    "SELECT *
     FROM alumni
     $where
     ORDER BY nama ASC
     LIMIT $offset, $per_page"
);

/* ================= DATA JURUSAN ================= */

$query_jurusan = mysqli_query(
    $conn,
    "SELECT DISTINCT jurusan
     FROM alumni
     WHERE jurusan IS NOT NULL
     AND jurusan != ''
     ORDER BY jurusan ASC"
);

/* ================= DATA ANGKATAN ================= */

$query_tahun = mysqli_query(
    $conn,
    "SELECT DISTINCT tahun_lulus
     FROM alumni
     WHERE tahun_lulus IS NOT NULL
     ORDER BY tahun_lulus DESC"
);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Alumni Kami - SMK ISFI Banjarmasin</title>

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
        }

        /* ================= HEADER ================= */

        .header {
            text-align: center;
            padding: 75px 20px 35px;
        }

        .header-small {
            font-size: 20px;
            letter-spacing: 8px;
            color: #5aa9cf;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .header h1 {
            font-size: 62px;
            margin-bottom: 15px;
        }

        .header p {
            font-size: 23px;
            color: #648494;
        }

        /* ================= FILTER ================= */

        .filter-box {
            width: 90%;
            max-width: 1150px;
            margin: 30px auto 25px;
            padding: 22px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 6px 20px rgba(39, 87, 106, 0.10);
        }

        .filter-form {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-form input,
        .filter-form select {
            height: 45px;
            padding: 0 15px;
            border: 1px solid #d5e3e8;
            border-radius: 10px;
            background: #fafdfe;
            color: #31596b;
            font-size: 14px;
            outline: none;
        }

        .filter-form input {
            width: 280px;
        }

        .filter-form select {
            width: 190px;
        }

        .filter-form button {
            height: 45px;
            padding: 0 20px;
            border: none;
            border-radius: 10px;
            background: #5aa9cf;
            color: white;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-reset {
            height: 45px;
            padding: 0 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #edf5f7;
            color: #28566a;
            text-decoration: none;
            font-size: 14px;
        }

        .hasil-filter {
            margin-top: 15px;
            text-align: center;
            color: #6c8792;
            font-size: 14px;
        }

        /* ================= ALUMNI ================= */

        .alumni-container {
            width: 90%;
            max-width: 1200px;
            margin: auto;
        }

        .alumni-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
        }

        .alumni-card {
            background: white;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(39, 87, 106, 0.10);
        }

        .alumni-card img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            display: block;
        }

        .foto-kosong {
            width: 100%;
            height: 300px;
            background: #dff3fa;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 70px;
        }

        .alumni-info {
            padding: 20px;
        }

        .alumni-info h3 {
            font-size: 22px;
            margin-bottom: 12px;
            color: #28566a;
        }

        .alumni-info p {
            color: #68828e;
            font-size: 14px;
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .cerita {
            margin-top: 12px;
            color: #718b95;
            line-height: 1.6;
        }

        /* ================= PAGINATION ================= */

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin: 40px 0 60px;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span {
            min-width: 42px;
            height: 42px;
            padding: 0 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
        }

        .pagination a {
            background: white;
            color: #28566a;
            border: 1px solid #d6e7ed;
        }

        .pagination .active {
            background: #5aa9cf;
            color: white;
            border: 1px solid #5aa9cf;
        }

        .pagination .disabled {
            background: #edf5f7;
            color: #a5b7be;
            border: 1px solid #e0eaed;
        }

        /* ================= BACK ================= */

        .back {
            text-align: center;
            margin: 0 0 60px;
        }

        .back a {
            display: inline-block;
            padding: 12px 22px;
            background: white;
            color: #28566a;
            border-radius: 10px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(39, 87, 106, 0.08);
        }

        /* ================= RESPONSIVE ================= */

        @media (max-width: 1000px) {

            .alumni-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .header h1 {
                font-size: 48px;
            }
        }

        @media (max-width: 600px) {

            .header {
                padding-top: 45px;
            }

            .header-small {
                font-size: 14px;
                letter-spacing: 5px;
            }

            .header h1 {
                font-size: 38px;
            }

            .header p {
                font-size: 17px;
            }

            .filter-form {
                flex-direction: column;
            }

            .filter-form input,
            .filter-form select,
            .filter-form button,
            .btn-reset {
                width: 100%;
            }

            .alumni-grid {
                grid-template-columns: 1fr;
            }

            .alumni-card img,
            .foto-kosong {
                height: 330px;
            }
        }

    </style>
</head>

<body>

    <!-- ================= HEADER ================= -->

    <div class="header">

        <div class="header-small">
            JEJAK LULUSAN
        </div>

        <h1>Alumni Kami</h1>

        <p>Daftar alumni SMK ISFI Banjarmasin</p>

    </div>


    <!-- ================= FILTER ================= -->

    <div class="filter-box">

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="keyword"
                placeholder="🔎 Cari nama alumni..."
                value="<?= htmlspecialchars($keyword) ?>"
            >

            <select name="jurusan">

                <option value="">
                    Semua Jurusan
                </option>

                <option value="RPL"
                    <?= ($jurusan_filter == "RPL") ? "selected" : "" ?>>
                    RPL
                </option>

                <option value="DKV"
                    <?= ($jurusan_filter == "DKV") ? "selected" : "" ?>>
                    DKV
                </option>

                <option value="Farmasi"
                    <?= ($jurusan_filter == "Farmasi") ? "selected" : "" ?>>
                    Farmasi
                </option>

                <option value="TKKR"
                    <?= ($jurusan_filter == "TKKR") ? "selected" : "" ?>>
                    TKKR
                </option>

                <option value="Keperawatan"
                    <?= ($jurusan_filter == "Keperawatan") ? "selected" : "" ?>>
                    Keperawatan
                </option>

            </select>


            <select name="tahun">

                <option value="">
                    Semua Angkatan
                </option>

                <?php while ($t = mysqli_fetch_assoc($query_tahun)) : ?>

                    <option
                        value="<?= $t['tahun_lulus'] ?>"
                        <?= ($tahun_filter == $t['tahun_lulus']) ? "selected" : "" ?>
                    >
                        <?= $t['tahun_lulus'] ?>
                    </option>

                <?php endwhile; ?>

            </select>


            <button type="submit">
                Cari Alumni
            </button>


            <?php if ($keyword !== '' || $jurusan_filter !== '' || $tahun_filter !== '') : ?>

                <a href="alumni_semua.php" class="btn-reset">
                    Reset
                </a>

            <?php endif; ?>

        </form>


        <div class="hasil-filter">

            <?= $total_alumni ?> alumni ditemukan

        </div>

    </div>


    <!-- ================= DAFTAR ALUMNI ================= -->

    <div class="alumni-container">

        <?php if (mysqli_num_rows($query_alumni) > 0) : ?>

            <div class="alumni-grid">

                <?php while ($alumni = mysqli_fetch_assoc($query_alumni)) : ?>

                    <div class="alumni-card">

                        <?php

                        $foto = $alumni['foto'];

                        if (!empty($foto)) {

                            if (file_exists("assets/images/alumni/" . $foto)) {
                                $foto_path = "assets/images/alumni/" . $foto;
                            } else {
                                $foto_path = "assets/images/" . $foto;
                            }

                        }

                        ?>

                        <?php if (!empty($foto)) : ?>

                            <img
                                src="<?= htmlspecialchars($foto_path) ?>"
                                alt="<?= htmlspecialchars($alumni['nama']) ?>"
                            >

                        <?php else : ?>

                            <div class="foto-kosong">
                                👤
                            </div>

                        <?php endif; ?>


                        <div class="alumni-info">

                            <h3>
                                <?= htmlspecialchars($alumni['nama']) ?>
                            </h3>

                            <p>
                                🎓 <?= htmlspecialchars($alumni['jurusan'] ?? '-') ?>
                            </p>

                            <p>
                                📅 Angkatan <?= htmlspecialchars($alumni['tahun_lulus'] ?? '-') ?>
                            </p>

                            <p>
                                💼 <?= htmlspecialchars($alumni['pekerjaan'] ?? '-') ?>
                            </p>

                            <?php if (!empty($alumni['cerita'])) : ?>

                                <p class="cerita">
                                    <?= htmlspecialchars($alumni['cerita']) ?>
                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>


            <!-- ================= PAGINATION ================= -->

            <?php if ($total_page > 1) : ?>

                <div class="pagination">

                    <?php if ($page > 1) : ?>

                        <a href="?<?= http_build_query([
                            'keyword' => $keyword,
                            'jurusan' => $jurusan_filter,
                            'tahun' => $tahun_filter,
                            'page' => $page - 1
                        ]) ?>">
                            ←
                        </a>

                    <?php else : ?>

                        <span class="disabled">
                            ←
                        </span>

                    <?php endif; ?>


                    <?php for ($i = 1; $i <= $total_page; $i++) : ?>

                        <?php if ($i == $page) : ?>

                            <span class="active">
                                <?= $i ?>
                            </span>

                        <?php else : ?>

                            <a href="?<?= http_build_query([
                                'keyword' => $keyword,
                                'jurusan' => $jurusan_filter,
                                'tahun' => $tahun_filter,
                                'page' => $i
                            ]) ?>">
                                <?= $i ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>


                    <?php if ($page < $total_page) : ?>

                        <a href="?<?= http_build_query([
                            'keyword' => $keyword,
                            'jurusan' => $jurusan_filter,
                            'tahun' => $tahun_filter,
                            'page' => $page + 1
                        ]) ?>">
                            →
                        </a>

                    <?php else : ?>

                        <span class="disabled">
                            →
                        </span>

                    <?php endif; ?>

                </div>

            <?php endif; ?>


        <?php else : ?>

            <p style="
                text-align:center;
                margin:50px 0;
                color:#718b95;
            ">
                Alumni yang dicari tidak ditemukan.
            </p>

        <?php endif; ?>

    </div>


    <!-- ================= KEMBALI ================= -->

    <div class="back">

        <a href="index.php#alumni">
            ← Kembali ke Alumni
        </a>

    </div>

</body>

</html>