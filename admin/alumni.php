
<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

$upload_dir = "../assets/images/";

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

function e($text) {
    return htmlspecialchars((string)($text ?? ""), ENT_QUOTES, "UTF-8");
}

function redirectAlumni() {
    header("Location: alumni.php");
    exit;
}

/* =========================================================
   UPLOAD FOTO
========================================================= */

function uploadFoto($file, $upload_dir) {
    if (!isset($file) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return "";
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        return "";
    }

    if ($file["size"] > 2 * 1024 * 1024) {
        return "";
    }

    $allowed = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    $mime = mime_content_type($file["tmp_name"]);

    if (!isset($allowed[$mime])) {
        return "";
    }

    $extension = $allowed[$mime];
    $filename = time() . "_" . bin2hex(random_bytes(5)) . "." . $extension;

    if (move_uploaded_file($file["tmp_name"], $upload_dir . $filename)) {
        return $filename;
    }

    return "";
}

/* =========================================================
   VERIFIKASI AKUN ALUMNI
========================================================= */

if (isset($_POST["verifikasi_akun"])) {
    $akun_id = (int)($_POST["akun_id"] ?? 0);
    $aksi = $_POST["aksi_verifikasi"] ?? "";

    if ($akun_id > 0 && in_array($aksi, ["terima", "tolak"], true)) {
        $status_baru = $aksi === "terima" ? "Aktif" : "Ditolak";

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE alumni_akun
             SET status = ?
             WHERE id = ?
             AND status = 'Menunggu Verifikasi'"
        );

        mysqli_stmt_bind_param($stmt, "si", $status_baru, $akun_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    redirectAlumni();
}

/* =========================================================
   HAPUS ALUMNI
========================================================= */

if (isset($_GET["hapus"])) {
    $id = (int)$_GET["hapus"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT foto FROM alumni WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($data) {
        if (!empty($data["foto"])) {
            $file = $upload_dir . basename($data["foto"]);

            if (is_file($file)) {
                unlink($file);
            }
        }

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM alumni_akun WHERE alumni_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM alumni WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    redirectAlumni();
}

/* =========================================================
   TAMBAH ALUMNI
========================================================= */

if (isset($_POST["tambah"])) {
    $nama = trim($_POST["nama"] ?? "");
    $jurusan = trim($_POST["jurusan"] ?? "");
    $tahun_lulus = trim($_POST["tahun_lulus"] ?? "");
    $pekerjaan = trim($_POST["pekerjaan"] ?? "");
    $cerita = trim($_POST["cerita"] ?? "");

    $foto = uploadFoto($_FILES["foto"] ?? null, $upload_dir);

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO alumni
        (nama, jurusan, tahun_lulus, pekerjaan, foto, cerita)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssssss",
        $nama,
        $jurusan,
        $tahun_lulus,
        $pekerjaan,
        $foto,
        $cerita
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    redirectAlumni();
}

/* =========================================================
   EDIT ALUMNI
========================================================= */

if (isset($_POST["edit"])) {
    $id = (int)($_POST["id"] ?? 0);
    $nama = trim($_POST["nama"] ?? "");
    $jurusan = trim($_POST["jurusan"] ?? "");
    $tahun_lulus = trim($_POST["tahun_lulus"] ?? "");
    $pekerjaan = trim($_POST["pekerjaan"] ?? "");
    $cerita = trim($_POST["cerita"] ?? "");

    $stmt = mysqli_prepare(
        $conn,
        "SELECT foto FROM alumni WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($data) {
        $foto = $data["foto"] ?? "";
        $foto_baru = uploadFoto($_FILES["foto"] ?? null, $upload_dir);

        if ($foto_baru !== "") {
            if (!empty($foto)) {
                $old_file = $upload_dir . basename($foto);

                if (is_file($old_file)) {
                    unlink($old_file);
                }
            }

            $foto = $foto_baru;
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE alumni
             SET nama = ?,
                 jurusan = ?,
                 tahun_lulus = ?,
                 pekerjaan = ?,
                 foto = ?,
                 cerita = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ssssssi",
            $nama,
            $jurusan,
            $tahun_lulus,
            $pekerjaan,
            $foto,
            $cerita,
            $id
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    redirectAlumni();
}

/* =========================================================
   DATA PERMINTAAN AKUN ALUMNI
========================================================= */

$permintaan_result = mysqli_query(
    $conn,
    "SELECT
        aa.id AS akun_id,
        aa.email,
        aa.status,
        aa.created_at,
        a.id AS alumni_id,
        a.nama,
        a.jurusan,
        a.tahun_lulus,
        a.pekerjaan,
        a.foto
     FROM alumni_akun aa
     INNER JOIN alumni a ON aa.alumni_id = a.id
     WHERE aa.status = 'Menunggu Verifikasi'
     ORDER BY aa.created_at DESC, aa.id DESC"
);

if (!$permintaan_result) {
    die("Gagal mengambil permintaan akun: " . mysqli_error($conn));
}

$total_permintaan = mysqli_num_rows($permintaan_result);

/* =========================================================
   SEARCH DAN FILTER ALUMNI
========================================================= */

$keyword = trim($_GET["cari"] ?? "");
$filter_jurusan = trim($_GET["jurusan"] ?? "");
$filter_angkatan = trim($_GET["angkatan"] ?? "");

$where = [];
$params = [];
$types = "";

if ($keyword !== "") {
    $where[] = "(
        alumni.nama LIKE ?
        OR alumni.jurusan LIKE ?
        OR alumni.tahun_lulus LIKE ?
        OR alumni.pekerjaan LIKE ?
        OR alumni.cerita LIKE ?
        OR EXISTS (
            SELECT 1
            FROM alumni_akun aa
            WHERE aa.alumni_id = alumni.id
            AND aa.email LIKE ?
        )
    )";

    $search = "%" . $keyword . "%";

    for ($i = 0; $i < 6; $i++) {
        $params[] = $search;
        $types .= "s";
    }
}

if ($filter_jurusan !== "") {
    $where[] = "alumni.jurusan = ?";
    $params[] = $filter_jurusan;
    $types .= "s";
}

if ($filter_angkatan !== "") {
    $where[] = "alumni.tahun_lulus = ?";
    $params[] = $filter_angkatan;
    $types .= "s";
}

$sql = "SELECT alumni.*,
        (
            SELECT GROUP_CONCAT(
                aa.email ORDER BY aa.id DESC SEPARATOR ', '
            )
            FROM alumni_akun aa
            WHERE aa.alumni_id = alumni.id
        ) AS email_akun,
        (
            SELECT GROUP_CONCAT(
                aa.status ORDER BY aa.id DESC SEPARATOR ', '
            )
            FROM alumni_akun aa
            WHERE aa.alumni_id = alumni.id
        ) AS status_akun
        FROM alumni";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY alumni.tahun_lulus DESC, alumni.nama ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    $bind_params = [$stmt, $types];

    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }

    call_user_func_array("mysqli_stmt_bind_param", $bind_params);
}

mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);

$total_alumni = mysqli_num_rows($query);

/* =========================================================
   PILIHAN FILTER
========================================================= */

$jurusan_result = mysqli_query(
    $conn,
    "SELECT DISTINCT jurusan
     FROM alumni
     WHERE jurusan IS NOT NULL AND jurusan != ''
     ORDER BY jurusan ASC"
);

$daftar_jurusan = [];

while ($item = mysqli_fetch_assoc($jurusan_result)) {
    $daftar_jurusan[] = $item["jurusan"];
}

$angkatan_result = mysqli_query(
    $conn,
    "SELECT DISTINCT tahun_lulus
     FROM alumni
     WHERE tahun_lulus IS NOT NULL AND tahun_lulus != ''
     ORDER BY tahun_lulus DESC"
);

$daftar_angkatan = [];

while ($item = mysqli_fetch_assoc($angkatan_result)) {
    $daftar_angkatan[] = $item["tahun_lulus"];
}

/* =========================================================
   STATISTIK
========================================================= */

$total_semua_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM alumni"
);

$total_semua_alumni = (int)(
    mysqli_fetch_assoc($total_semua_result)["total"] ?? 0
);

$total_tahun_result = mysqli_query(
    $conn,
    "SELECT COUNT(DISTINCT tahun_lulus) AS total
     FROM alumni
     WHERE tahun_lulus IS NOT NULL AND tahun_lulus != ''"
);

$total_tahun = (int)(
    mysqli_fetch_assoc($total_tahun_result)["total"] ?? 0
);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Alumni - Admin SMK ISFI</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        /* =================================================
           ALUMNI PAGE
        ================================================= */

        .admin-page .alumni-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            overflow: hidden;
            padding: 27px 30px;
            border: 1px solid #dceefa;
            border-radius: 18px;
            background: linear-gradient(120deg, #edf8ff, #e6f3ff 65%, #f9fcff);
        }

        .alumni-hero-decoration {
            font-size: 76px;
            opacity: .13;
        }

        .alumni-mini-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 22px 0 28px;
        }

        .alumni-mini-card {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px;
            border: 1px solid #e1edf5;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 5px 20px rgba(40, 86, 107, .045);
            transition: .25s ease;
        }

        .alumni-mini-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 25px rgba(40, 86, 107, .09);
        }

        .alumni-mini-icon {
            width: 46px;
            height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border-radius: 13px;
            background: #edf7ff;
            color: #347fb8;
            font-size: 20px;
        }

        .alumni-mini-card span {
            display: block;
            margin-bottom: 5px;
            color: #91a6b5;
            font-size: 11px;
        }

        .alumni-mini-card strong {
            color: #28566b;
            font-size: 21px;
        }

        /* HEADER */

        .admin-page .admin-content-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin: 25px 0 17px;
        }

        .admin-page .admin-content-header h2 {
            margin: 5px 0 0;
            color: #28566b;
            font-size: 20px;
        }

        .alumni-header-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 9px;
        }

        .alumni-total-badge {
            padding: 10px 13px;
            border: 1px solid #e0edf5;
            border-radius: 10px;
            background: #fff;
            color: #7893a6;
            font-size: 11px;
        }

        .alumni-total-badge strong {
            color: #2474e8;
        }

        .alumni-refresh-btn,
        .alumni-add-btn {
            min-height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 0 16px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: .25s ease;
        }

        .alumni-refresh-btn {
            border: 1px solid #dceaf4;
            background: #fff;
            color: #527b98;
        }

        .alumni-add-btn {
            border: 1px solid #2474e8;
            background: linear-gradient(135deg, #2474e8, #4ca5ff);
            color: #fff;
            box-shadow: 0 5px 13px rgba(36, 116, 232, .19);
        }

        .alumni-refresh-btn:hover,
        .alumni-add-btn:hover {
            transform: translateY(-2px);
        }

        /* FILTER */

        .alumni-filter-panel {
            margin-bottom: 24px;
            padding: 20px;
            border: 1px solid #e1edf5;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 5px 20px rgba(40, 86, 107, .04);
        }

        .alumni-filter-heading {
            margin-bottom: 15px;
        }

        .alumni-filter-heading h3 {
            margin: 0 0 5px;
            color: #315f82;
            font-size: 15px;
        }

        .alumni-filter-heading p {
            margin: 0;
            color: #91a6b5;
            font-size: 11px;
        }

        .alumni-filter-controls {
            display: grid;
            grid-template-columns: minmax(180px, 1fr) 170px 155px auto auto;
            align-items: center;
            gap: 9px;
        }

        .alumni-search-input {
            display: flex;
            align-items: center;
            gap: 9px;
            min-height: 42px;
            padding: 0 12px;
            border: 1px solid #dceaf3;
            border-radius: 10px;
            background: #fbfdff;
        }

        .alumni-search-input span {
            color: #75a1bf;
            font-size: 19px;
        }

        .alumni-search-input input {
            width: 100%;
            min-width: 0;
            border: 0;
            outline: none;
            background: transparent;
            color: #416b89;
            font-family: inherit;
            font-size: 11px;
        }

        .alumni-filter-select select {
            width: 100%;
            min-height: 42px;
            padding: 0 10px;
            border: 1px solid #dceaf3;
            border-radius: 10px;
            outline: none;
            background: #fbfdff;
            color: #52758e;
            font-family: inherit;
            font-size: 11px;
        }

        .alumni-search-btn,
        .alumni-reset-btn {
            min-height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 15px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
        }

        .alumni-search-btn {
            border: 0;
            background: #2474e8;
            color: #fff;
        }

        .alumni-reset-btn {
            border: 1px solid #dce8f1;
            background: #fff;
            color: #7892a5;
        }

        .alumni-filter-info {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px;
            padding-top: 13px;
            border-top: 1px solid #edf3f7;
            color: #8ba0af;
            font-size: 10px;
        }

        .alumni-filter-info strong {
            color: #397fb4;
        }

        .alumni-active-filter {
            padding: 6px 9px;
            border-radius: 7px;
            background: #edf7ff;
            color: #397fb4;
            font-weight: 700;
        }

        /* =================================================
           PERMINTAAN AKUN
        ================================================= */

        .alumni-request-section {
            margin: 30px 0 35px;
        }

        .alumni-request-subtitle {
            margin-top: 7px;
            color: #91a6b5;
            font-size: 11px;
        }

        .alumni-request-count {
            padding: 10px 14px;
            border: 1px solid #f5dfb8;
            border-radius: 10px;
            background: #fff8e9;
            color: #bd852b;
            font-size: 11px;
            font-weight: 800;
        }

        .alumni-request-list {
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .alumni-request-card {
            display: flex;
            align-items: center;
            gap: 17px;
            padding: 19px;
            border: 1px solid #e1edf5;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(40, 86, 107, .04);
            transition: .2s ease;
        }

        .alumni-request-card:hover {
            border-color: #c8e1f1;
            box-shadow: 0 9px 23px rgba(40, 86, 107, .08);
        }

        .alumni-request-avatar {
            width: 58px;
            height: 58px;
            flex-shrink: 0;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: #eaf5fc;
            color: #4386b3;
            font-size: 22px;
            font-weight: 800;
        }

        .alumni-request-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .alumni-request-info {
            flex: 1;
            min-width: 0;
        }

        .alumni-request-name {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 9px;
            margin-bottom: 10px;
        }

        .alumni-request-name h3 {
            margin: 0;
            color: #315f82;
            font-size: 14px;
        }

        .alumni-pending-badge {
            padding: 5px 8px;
            border-radius: 7px;
            background: #fff6e7;
            color: #c08a35;
            font-size: 9px;
            font-weight: 800;
        }

        .alumni-request-details {
            display: flex;
            flex-wrap: wrap;
            gap: 9px 16px;
            color: #8199aa;
            font-size: 10px;
        }

        .alumni-request-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex-shrink: 0;
        }

        .alumni-request-actions form {
            margin: 0;
        }

        .alumni-approve-btn,
        .alumni-reject-btn {
            width: 105px;
            min-height: 36px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 10px;
            font-weight: 800;
            cursor: pointer;
            transition: .2s ease;
        }

        .alumni-approve-btn {
            border: 1px solid #ccebdc;
            background: #eaf8f0;
            color: #329467;
        }

        .alumni-reject-btn {
            border: 1px solid #f3d9dc;
            background: #fff0f1;
            color: #cc6875;
        }

        .alumni-approve-btn:hover,
        .alumni-reject-btn:hover {
            transform: translateY(-2px);
        }

        .alumni-request-empty {
            padding: 35px 20px;
            border: 1px solid #e1edf5;
            border-radius: 15px;
            background: #fff;
            text-align: center;
        }

        .alumni-request-empty div {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            border-radius: 50%;
            background: #eaf8f0;
            color: #329467;
            font-size: 22px;
        }

        .alumni-request-empty h3 {
            margin: 0 0 7px;
            color: #416b89;
            font-size: 14px;
        }

        .alumni-request-empty p {
            margin: 0;
            color: #91a7b8;
            font-size: 11px;
        }

        /* CARD ALUMNI */

        .alumni-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .alumni-card {
            overflow: hidden;
            border: 1px solid #e1edf4;
            border-radius: 17px;
            background: #fff;
            box-shadow: 0 6px 22px rgba(43, 93, 126, .055);
            transition: .25s ease;
        }

        .alumni-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 32px rgba(42, 105, 150, .12);
        }

        .alumni-photo {
            position: relative;
            height: 205px;
            overflow: hidden;
            background: linear-gradient(135deg, #edf7fc, #f8fbfd);
        }

        .alumni-photo img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            transition: transform .4s ease;
        }

        .alumni-card:hover .alumni-photo img {
            transform: scale(1.05);
        }

        .alumni-photo-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .alumni-photo-placeholder span {
            width: 76px;
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #dceefa;
            color: #4c86ad;
            font-size: 30px;
            font-weight: 800;
        }

        .alumni-photo-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: flex-end;
            padding: 13px;
            background: linear-gradient(transparent 55%, rgba(22, 58, 82, .35));
        }

        .alumni-photo-overlay span {
            color: #fff;
            font-size: 10px;
            font-weight: 800;
        }

        .alumni-year-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 7px 10px;
            border: 1px solid rgba(255,255,255,.7);
            border-radius: 8px;
            background: rgba(255,255,255,.94);
            color: #467595;
            font-size: 10px;
            font-weight: 800;
        }

        .alumni-card-content {
            padding: 17px;
        }

        .alumni-card-content h3 {
            margin: 0 0 12px;
            color: #315f82;
            font-size: 15px;
        }

        .alumni-job {
            margin-bottom: 9px;
            color: #7794a8;
            font-size: 11px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .alumni-story {
            display: -webkit-box;
            overflow: hidden;
            min-height: 42px;
            margin: 12px 0 0;
            color: #8ba0af;
            font-size: 11px;
            line-height: 1.7;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
        }

        .alumni-story.empty {
            color: #a7b6c1;
            font-style: italic;
        }

        .alumni-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 16px;
            padding-top: 13px;
            border-top: 1px solid #edf3f7;
        }

        .alumni-status {
            color: #5ca3cf;
            font-size: 10px;
            font-weight: 800;
        }

        .alumni-actions {
            display: flex;
            gap: 7px;
        }

        .alumni-action {
            min-height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 0 11px;
            border: 1px solid transparent;
            border-radius: 8px;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .alumni-action.detail {
            background: #e8f4fb;
            color: #28658b;
        }

        .alumni-action.edit {
            border-color: #d7eafa;
            background: #edf7ff;
            color: #397bb0;
        }

        .alumni-action.delete {
            border-color: #f5dfe2;
            background: #fff1f3;
            color: #d66d78;
        }

        /* EMPTY STATE */

        .alumni-empty {
            padding: 55px 20px;
            text-align: center;
            border: 1px solid #e1edf5;
            border-radius: 16px;
            background: #fff;
        }

        .alumni-empty-icon {
            margin-bottom: 12px;
            font-size: 40px;
            opacity: .55;
        }

        .alumni-empty h3 {
            margin: 0 0 8px;
            color: #416b89;
            font-size: 17px;
        }

        .alumni-empty p {
            margin: 0 0 18px;
            color: #91a7b8;
            font-size: 11px;
        }

        /* MODAL */

        .alumni-modal {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
        }

        .alumni-modal.show {
            display: flex;
        }

        .alumni-modal-overlay {
            position: absolute;
            inset: 0;
            background: rgba(20, 56, 82, .52);
            backdrop-filter: blur(5px);
        }

        .alumni-modal-box {
            position: relative;
            z-index: 2;
            width: min(650px, 100%);
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 19px;
            background: #fff;
            box-shadow: 0 25px 70px rgba(24, 72, 110, .2);
        }

        .alumni-modal-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            padding: 22px 24px 17px;
            border-bottom: 1px solid #edf3f7;
        }

        .alumni-modal-header h2 {
            margin: 6px 0 0;
            color: #315f88;
            font-size: 19px;
        }

        .modal-close {
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 10px;
            background: #f2f7fb;
            color: #7690a4;
            font-size: 22px;
            cursor: pointer;
        }

        .alumni-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
            padding: 21px 24px;
        }

        .alumni-form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 0;
        }

        .alumni-form-group.full {
            grid-column: 1 / -1;
        }

        .alumni-form-group label {
            color: #587791;
            font-size: 11px;
            font-weight: 800;
        }

        .alumni-form-group input,
        .alumni-form-group select,
        .alumni-form-group textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 12px;
            border: 1px solid #dceaf4;
            border-radius: 10px;
            outline: none;
            background: #fbfdff;
            color: #41647e;
            font-family: inherit;
            font-size: 12px;
        }

        .alumni-form-group textarea {
            resize: vertical;
        }

        .alumni-form-group small {
            color: #96aebe;
            font-size: 10px;
        }

        .alumni-preview {
            grid-column: 1 / -1;
            height: 165px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 7px;
            overflow: hidden;
            border: 1px dashed #cbdfea;
            border-radius: 13px;
            background: #f9fcfe;
            color: #9aafbd;
            font-size: 10px;
        }

        .alumni-preview img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .alumni-preview-placeholder {
            font-size: 35px;
            opacity: .4;
        }

        .alumni-modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
            padding: 17px 24px 21px;
            border-top: 1px solid #edf3f7;
        }

        .modal-cancel,
        .modal-submit {
            min-height: 39px;
            padding: 0 16px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
        }

        .modal-cancel {
            border: 1px solid #dce9f2;
            background: #fff;
            color: #7690a5;
        }

        .modal-submit {
            border: 0;
            background: linear-gradient(135deg, #2474e8, #4ca5ff);
            color: #fff;
        }

        /* RESPONSIVE */

        @media (max-width: 1100px) {
            .alumni-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .alumni-filter-controls {
                grid-template-columns: 1fr 1fr;
            }

            .alumni-search-input {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 750px) {
            .alumni-mini-stats {
                grid-template-columns: 1fr;
            }

            .alumni-grid {
                grid-template-columns: 1fr;
            }

            .alumni-filter-controls {
                grid-template-columns: 1fr;
            }

            .alumni-search-input {
                grid-column: auto;
            }

            .alumni-search-btn,
            .alumni-reset-btn {
                width: 100%;
                box-sizing: border-box;
            }

            .alumni-hero-decoration {
                display: none;
            }

            .admin-page .admin-content-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .alumni-header-actions {
                width: 100%;
            }

            .alumni-request-card {
                align-items: flex-start;
                flex-wrap: wrap;
            }

            .alumni-request-info {
                width: calc(100% - 75px);
                flex: none;
            }

            .alumni-request-actions {
                width: 100%;
                flex-direction: row;
            }

            .alumni-request-actions form {
                flex: 1;
            }

            .alumni-approve-btn,
            .alumni-reject-btn {
                width: 100%;
            }

            .alumni-form-grid {
                grid-template-columns: 1fr;
                padding: 17px;
            }

            .alumni-form-group.full {
                grid-column: auto;
            }

            .alumni-modal {
                padding: 10px;
            }

            .alumni-modal-header,
            .alumni-modal-footer {
                padding-left: 17px;
                padding-right: 17px;
            }

            .alumni-card-footer {
                align-items: flex-start;
            }
        }

        @media (max-width: 420px) {
            .alumni-header-actions {
                align-items: stretch;
                flex-direction: column;
            }

            .alumni-total-badge {
                text-align: center;
            }

            .alumni-refresh-btn,
            .alumni-add-btn {
                width: 100%;
                box-sizing: border-box;
            }

            .alumni-actions {
                width: 100%;
            }

            .alumni-action {
                flex: 1;
            }
        }
    </style>
</head>

<body class="admin-page">

<?php include "sidebar.php"; ?>

<main class="admin-main">
<div class="admin-container">

    <!-- TOPBAR -->

    <div class="admin-topbar">
        <div class="admin-page-title">
            <h1>Data Alumni</h1>
            <p>Kelola database alumni SMK ISFI Banjarmasin.</p>
        </div>

        <div class="admin-profile">
            <div class="admin-profile-avatar">🎓</div>

            <div class="admin-profile-info">
                <strong>
                    <?= e(
                        is_string($_SESSION["admin"] ?? null)
                            ? $_SESSION["admin"]
                            : "Administrator"
                    ); ?>
                </strong>
                <span>Administrator</span>
            </div>
        </div>
    </div>

    <!-- HERO -->

    <section class="admin-inner-hero alumni-hero">
        <div class="inner-hero-content">
            <div class="inner-hero-icon">🎓</div>

            <div>
                <span class="admin-section-label">ALUMNI DIRECTORY</span>
                <h2>Jejak Alumni</h2>
                <p>
                    Kelola dan dokumentasikan perjalanan
                    para lulusan SMK ISFI Banjarmasin.
                </p>
            </div>
        </div>

        <div class="alumni-hero-decoration">🎓</div>
    </section>

    <!-- STATISTIK -->

    <div class="alumni-mini-stats">

        <div class="alumni-mini-card">
            <div class="alumni-mini-icon">👥</div>
            <div>
                <span>Total Alumni</span>
                <strong><?= $total_semua_alumni; ?></strong>
            </div>
        </div>

        <div class="alumni-mini-card">
            <div class="alumni-mini-icon">📚</div>
            <div>
                <span>Jumlah Angkatan</span>
                <strong><?= $total_tahun; ?></strong>
            </div>
        </div>

        <div class="alumni-mini-card">
            <div class="alumni-mini-icon">✉</div>
            <div>
                <span>Permintaan Akun</span>
                <strong><?= $total_permintaan; ?></strong>
            </div>
        </div>

    </div>

    <!-- PERMINTAAN AKUN -->

    <section class="alumni-request-section">

        <div class="admin-content-header">
            <div>
                <span class="admin-section-label">ACCOUNT VERIFICATION</span>
                <h2>Permintaan Akun Alumni</h2>
                <p class="alumni-request-subtitle">
                    Periksa dan verifikasi akun alumni yang baru mendaftar.
                </p>
            </div>

            <span class="alumni-request-count">
                <?= $total_permintaan; ?> Menunggu Verifikasi
            </span>
        </div>

        <?php if ($total_permintaan > 0): ?>

            <div class="alumni-request-list">

                <?php while ($request = mysqli_fetch_assoc($permintaan_result)): ?>

                    <article class="alumni-request-card">

                        <div class="alumni-request-avatar">

                            <?php
                            $foto_request = !empty($request["foto"])
                                ? $upload_dir . basename($request["foto"])
                                : "";
                            ?>

                            <?php if ($foto_request && is_file($foto_request)): ?>

                                <img
                                    src="../assets/images/<?= e(basename($request["foto"])); ?>"
                                    alt="<?= e($request["nama"]); ?>"
                                >

                            <?php else: ?>

                                <span>
                                    <?= e(strtoupper(substr(trim($request["nama"]), 0, 1))); ?>
                                </span>

                            <?php endif; ?>

                        </div>

                        <div class="alumni-request-info">

                            <div class="alumni-request-name">
                                <h3><?= e($request["nama"]); ?></h3>

                                <span class="alumni-pending-badge">
                                    ● Menunggu Verifikasi
                                </span>
                            </div>

                            <div class="alumni-request-details">

                                <span>
                                    ✉ <?= e($request["email"]); ?>
                                </span>

                                <span>
                                    🎓 <?= e($request["jurusan"]); ?>
                                </span>

                                <span>
                                    Angkatan <?= e($request["tahun_lulus"]); ?>
                                </span>

                                <span>
                                    💼 <?= e($request["pekerjaan"] ?: "Belum diisi"); ?>
                                </span>

                                <span>
                                    Terdaftar:
                                    <?= e(date(
                                        "d/m/Y H:i",
                                        strtotime($request["created_at"])
                                    )); ?>
                                </span>

                            </div>
                        </div>

                        <div class="alumni-request-actions">

                            <form method="POST"
                                onsubmit="return confirm('Setujui akun alumni ini? Alumni dapat login setelah akun diaktifkan.');">

                                <input
                                    type="hidden"
                                    name="akun_id"
                                    value="<?= (int)$request["akun_id"]; ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi_verifikasi"
                                    value="terima"
                                >

                                <button
                                    type="submit"
                                    name="verifikasi_akun"
                                    class="alumni-approve-btn"
                                >
                                    ✓ Terima
                                </button>

                            </form>

                            <form method="POST"
                                onsubmit="return confirm('Yakin ingin menolak permintaan akun ini?');">

                                <input
                                    type="hidden"
                                    name="akun_id"
                                    value="<?= (int)$request["akun_id"]; ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi_verifikasi"
                                    value="tolak"
                                >

                                <button
                                    type="submit"
                                    name="verifikasi_akun"
                                    class="alumni-reject-btn"
                                >
                                    ✕ Tolak
                                </button>

                            </form>

                        </div>

                    </article>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="alumni-request-empty">
                <div>✓</div>
                <h3>Tidak Ada Permintaan Baru</h3>
                <p>
                    Belum ada akun alumni yang menunggu verifikasi.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <!-- HEADER ALUMNI -->

    <div class="admin-content-header">
        <div>
            <span class="admin-section-label">ALUMNI DIRECTORY</span>
            <h2>Semua Alumni</h2>
        </div>

        <div class="alumni-header-actions">

            <span class="alumni-total-badge">
                <strong><?= $total_alumni; ?></strong>
                dari <?= $total_semua_alumni; ?> Alumni
            </span>

            <a href="alumni.php" class="alumni-refresh-btn">
                ↻ Refresh
            </a>

            <button
                type="button"
                class="alumni-add-btn"
                onclick="openAlumniModal()"
            >
                ＋ Tambah Alumni
            </button>

        </div>
    </div>

    <!-- SEARCH DAN FILTER -->

    <form method="GET" class="alumni-filter-panel">

        <div class="alumni-filter-heading">
            <h3>Temukan Alumni</h3>
            <p>
                Cari dan kelompokkan alumni berdasarkan jurusan
                serta angkatan.
            </p>
        </div>

        <div class="alumni-filter-controls">

            <div class="alumni-search-input">
                <span>⌕</span>

                <input
                    type="text"
                    name="cari"
                    value="<?= e($keyword); ?>"
                    placeholder="Cari nama, email, jurusan, tahun lulus, atau pekerjaan..."
                >
            </div>

            <div class="alumni-filter-select">
                <select name="jurusan">
                    <option value="">Semua Jurusan</option>

                    <?php foreach ($daftar_jurusan as $jurusan): ?>
                        <option
                            value="<?= e($jurusan); ?>"
                            <?= $filter_jurusan === $jurusan ? "selected" : ""; ?>
                        >
                            <?= e($jurusan); ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="alumni-filter-select">
                <select name="angkatan">
                    <option value="">Semua Angkatan</option>

                    <?php foreach ($daftar_angkatan as $angkatan): ?>
                        <option
                            value="<?= e($angkatan); ?>"
                            <?= $filter_angkatan === (string)$angkatan ? "selected" : ""; ?>
                        >
                            Angkatan <?= e($angkatan); ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit" class="alumni-search-btn">
                ⌕ Cari
            </button>

            <a href="alumni.php" class="alumni-reset-btn">
                Reset
            </a>

        </div>

        <div class="alumni-filter-info">
            <span>
                Menampilkan <strong><?= $total_alumni; ?></strong> alumni
            </span>

            <?php if ($filter_jurusan !== ""): ?>
                <span class="alumni-active-filter">
                    Jurusan: <?= e($filter_jurusan); ?>
                </span>
            <?php endif; ?>

            <?php if ($filter_angkatan !== ""): ?>
                <span class="alumni-active-filter">
                    Angkatan: <?= e($filter_angkatan); ?>
                </span>
            <?php endif; ?>
        </div>

    </form>

    <!-- DAFTAR ALUMNI -->

    <?php if ($total_alumni > 0): ?>

        <div class="alumni-grid">

            <?php while ($row = mysqli_fetch_assoc($query)): ?>

                <article class="alumni-card">

                    <div class="alumni-photo">

                        <?php
                        $foto_file = !empty($row["foto"])
                            ? $upload_dir . basename($row["foto"])
                            : "";
                        ?>

                        <?php if ($foto_file && is_file($foto_file)): ?>

                            <img
                                src="../assets/images/<?= e(basename($row["foto"])); ?>"
                                alt="<?= e($row["nama"]); ?>"
                            >

                        <?php else: ?>

                            <div class="alumni-photo-placeholder">
                                <span>
                                    <?= e(strtoupper(substr($row["nama"] ?? "A", 0, 1))); ?>
                                </span>
                            </div>

                        <?php endif; ?>

                        <div class="alumni-photo-overlay">
                            <span>ALUMNI SMK ISFI</span>
                        </div>

                        <div class="alumni-year-badge">
                            <?= e($row["tahun_lulus"]); ?>
                        </div>

                    </div>

                    <div class="alumni-card-content">

                        <h3><?= e($row["nama"]); ?></h3>

                        <div class="alumni-job">
                            🎓 <?= e($row["jurusan"] ?: "Jurusan belum diisi"); ?>
                        </div>

                        <div class="alumni-job">
                            💼 <?= e($row["pekerjaan"] ?: "Belum ada pekerjaan"); ?>
                        </div>

                        <div class="alumni-job alumni-email-line">
                            ✉ <?= e($row["email_akun"] ?: "Belum memiliki akun login"); ?>
                        </div>

                        <?php if (!empty($row["cerita"])): ?>
                            <p class="alumni-story">
                                “<?= e($row["cerita"]); ?>”
                            </p>
                        <?php else: ?>
                            <p class="alumni-story empty">
                                Belum ada cerita alumni.
                            </p>
                        <?php endif; ?>

                        <div class="alumni-card-footer">

                            <span class="alumni-status">● Alumni</span>

                            <div class="alumni-actions">

                                <a
                                    href="alumni_detail.php?id=<?= (int)$row["id"]; ?>"
                                    class="alumni-action detail"
                                >
                                    Detail
                                </a>

                                <button
                                    type="button"
                                    class="alumni-action edit"
                                    onclick='editAlumni(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG |
                                        JSON_HEX_APOS |
                                        JSON_HEX_QUOT |
                                        JSON_HEX_AMP
                                    ); ?>)'
                                >
                                    ✎ Edit
                                </button>

                                <a
                                    href="alumni.php?hapus=<?= (int)$row["id"]; ?>"
                                    class="alumni-action delete"
                                    onclick="return confirm('Yakin ingin menghapus alumni ini beserta akun login yang terhubung?');"
                                >
                                    ✕ Hapus
                                </a>

                            </div>

                        </div>

                    </div>

                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="alumni-empty">
            <div class="alumni-empty-icon">🎓</div>

            <h3>Alumni Tidak Ditemukan</h3>

            <p>
                <?php if ($keyword !== "" || $filter_jurusan !== "" || $filter_angkatan !== ""): ?>
                    Tidak ada alumni yang sesuai dengan pencarian atau filter.
                <?php else: ?>
                    Belum ada data alumni yang tersimpan.
                <?php endif; ?>
            </p>

            <?php if ($keyword !== "" || $filter_jurusan !== "" || $filter_angkatan !== ""): ?>

                <a href="alumni.php" class="alumni-reset-btn">
                    Lihat Semua Alumni
                </a>

            <?php else: ?>

                <button
                    type="button"
                    class="alumni-add-btn"
                    onclick="openAlumniModal()"
                >
                    ＋ Tambah Alumni
                </button>

            <?php endif; ?>
        </div>

    <?php endif; ?>

    <footer class="admin-footer">
        © <?= date("Y"); ?> SMK ISFI Banjarmasin • Admin Panel
    </footer>

</div>
</main>

<!-- =====================================================
     MODAL TAMBAH DAN EDIT
===================================================== -->

<div class="alumni-modal" id="alumniModal">

    <div
        class="alumni-modal-overlay"
        onclick="closeAlumniModal()"
    ></div>

    <div class="alumni-modal-box">

        <div class="alumni-modal-header">
            <div>
                <span class="admin-section-label">ALUMNI DIRECTORY</span>
                <h2 id="alumniModalTitle">Tambah Alumni</h2>
            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeAlumniModal()"
            >
                ×
            </button>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id" id="alumniId">

            <div class="alumni-form-grid">

                <div class="alumni-form-group full">
                    <label>Nama Lengkap</label>

                    <input
                        type="text"
                        name="nama"
                        id="alumniNama"
                        placeholder="Masukkan nama alumni"
                        required
                    >
                </div>

                <div class="alumni-form-group">
                    <label>Jurusan</label>

                    <select name="jurusan" id="alumniJurusan" required>
                        <option value="">Pilih Jurusan</option>
                        <option value="RPL">RPL</option>
                        <option value="DKV">DKV</option>
                        <option value="Farmasi">Farmasi</option>
                        <option value="TKKR">TKKR</option>
                        <option value="Keperawatan">Keperawatan</option>
                    </select>
                </div>

                <div class="alumni-form-group">
                    <label>Tahun Lulus</label>

                    <input
                        type="number"
                        name="tahun_lulus"
                        id="alumniTahun"
                        placeholder="Contoh: 2026"
                        min="1900"
                        max="2100"
                        required
                    >
                </div>

                <div class="alumni-form-group full">
                    <label>Pekerjaan / Aktivitas</label>

                    <input
                        type="text"
                        name="pekerjaan"
                        id="alumniPekerjaan"
                        placeholder="Contoh: Mahasiswa"
                    >
                </div>

                <div class="alumni-form-group full">
                    <label>Foto Alumni</label>

                    <input
                        type="file"
                        name="foto"
                        id="alumniFoto"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small>JPG, JPEG, PNG atau WEBP. Maksimal 2 MB.</small>
                </div>

                <div class="alumni-form-group full">
                    <label>Cerita Alumni</label>

                    <textarea
                        name="cerita"
                        id="alumniCerita"
                        rows="5"
                        placeholder="Tuliskan cerita atau pengalaman alumni..."
                    ></textarea>
                </div>

                <div class="alumni-preview" id="alumniPreview">
                    <div class="alumni-preview-placeholder">👤</div>
                    <span>Preview foto alumni</span>
                </div>

            </div>

            <div class="alumni-modal-footer">

                <button
                    type="button"
                    class="modal-cancel"
                    onclick="closeAlumniModal()"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    name="tambah"
                    id="alumniSubmitTambah"
                    class="modal-submit"
                >
                    Simpan Alumni
                </button>

                <button
                    type="submit"
                    name="edit"
                    id="alumniSubmitEdit"
                    class="modal-submit"
                    style="display:none;"
                >
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>
</div>

<script>
/* =========================================================
   MODAL TAMBAH
========================================================= */

function openAlumniModal() {
    const modal = document.getElementById("alumniModal");

    modal.classList.add("show");
    document.body.style.overflow = "hidden";

    document.getElementById("alumniModalTitle").textContent = "Tambah Alumni";

    document.getElementById("alumniId").value = "";
    document.getElementById("alumniNama").value = "";
    document.getElementById("alumniJurusan").value = "";
    document.getElementById("alumniTahun").value = "";
    document.getElementById("alumniPekerjaan").value = "";
    document.getElementById("alumniCerita").value = "";
    document.getElementById("alumniFoto").value = "";

    document.getElementById("alumniSubmitTambah").style.display = "inline-flex";
    document.getElementById("alumniSubmitEdit").style.display = "none";

    document.getElementById("alumniPreview").innerHTML = `
        <div class="alumni-preview-placeholder">👤</div>
        <span>Preview foto alumni</span>
    `;
}

/* =========================================================
   MODAL EDIT
========================================================= */

function editAlumni(data) {
    document.getElementById("alumniModal").classList.add("show");
    document.body.style.overflow = "hidden";

    document.getElementById("alumniModalTitle").textContent = "Edit Data Alumni";

    document.getElementById("alumniId").value = data.id || "";
    document.getElementById("alumniNama").value = data.nama || "";
    document.getElementById("alumniJurusan").value = data.jurusan || "";
    document.getElementById("alumniTahun").value = data.tahun_lulus || "";
    document.getElementById("alumniPekerjaan").value = data.pekerjaan || "";
    document.getElementById("alumniCerita").value = data.cerita || "";
    document.getElementById("alumniFoto").value = "";

    document.getElementById("alumniSubmitTambah").style.display = "none";
    document.getElementById("alumniSubmitEdit").style.display = "inline-flex";

    if (data.foto) {
        const foto = data.foto.split("/").pop();

        document.getElementById("alumniPreview").innerHTML = `
            <img
                src="../assets/images/${encodeURIComponent(foto)}"
                alt="Foto alumni"
            >
        `;
    } else {
        document.getElementById("alumniPreview").innerHTML = `
            <div class="alumni-preview-placeholder">👤</div>
            <span>Belum ada foto</span>
        `;
    }
}

/* =========================================================
   TUTUP MODAL
========================================================= */

function closeAlumniModal() {
    document.getElementById("alumniModal").classList.remove("show");
    document.body.style.overflow = "";
}

/* =========================================================
   PREVIEW FOTO
========================================================= */

document.getElementById("alumniFoto").addEventListener("change", function() {
    const file = this.files[0];

    if (!file) return;

    const allowed = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowed.includes(file.type)) {
        alert("Format foto harus JPG, JPEG, PNG atau WEBP.");
        this.value = "";
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        alert("Ukuran foto maksimal 2 MB.");
        this.value = "";
        return;
    }

    const reader = new FileReader();

    reader.onload = function(event) {
        document.getElementById("alumniPreview").innerHTML = `
            <img src="${event.target.result}" alt="Preview foto alumni">
        `;
    };

    reader.readAsDataURL(file);
});

/* =========================================================
   TUTUP MODAL DENGAN ESC
========================================================= */

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        closeAlumniModal();
    }
});
</script>

</body>
</html>


