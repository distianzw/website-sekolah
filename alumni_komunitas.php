<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . "/config/database.php";

/* =====================================================
   CEK LOGIN ALUMNI
===================================================== */

if (
    !isset($_SESSION["alumni_login"]) ||
    $_SESSION["alumni_login"] !== true ||
    empty($_SESSION["alumni_id"]) ||
    empty($_SESSION["alumni_akun_id"])
) {
    header("Location: alumni_login.php");
    exit;
}

$alumni_id = (int) $_SESSION["alumni_id"];
$akun_id = (int) $_SESSION["alumni_akun_id"];

/* =====================================================
   CEK STATUS AKUN
===================================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT status FROM alumni_akun
     WHERE id = ? AND alumni_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "ii", $akun_id, $alumni_id);
mysqli_stmt_execute($stmt);

$account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$account || $account["status"] !== "Aktif") {
    session_unset();
    session_destroy();

    header("Location: alumni_login.php");
    exit;
}

/* =====================================================
   PERSIAPAN
===================================================== */

if (empty($_SESSION["csrf_komunitas"])) {
    $_SESSION["csrf_komunitas"] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION["csrf_komunitas"];

function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function textLength($value)
{
    return function_exists("mb_strlen")
        ? mb_strlen($value, "UTF-8")
        : strlen($value);
}

function goCommunity($message = "")
{
    $url = "alumni_komunitas.php";

    if ($message !== "") {
        $url .= "?msg=" . urlencode($message);
    }

    header("Location: " . $url);
    exit;
}

/* =====================================================
   AMBIL DATA PROFIL
===================================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT nama, foto, jurusan, tahun_lulus
     FROM alumni
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $alumni_id);
mysqli_stmt_execute($stmt);

$me = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$me) {
    header("Location: alumni_logout.php");
    exit;
}

$myPhoto = trim($me["foto"] ?? "");

$myPhotoUrl = $myPhoto !== ""
    ? "assets/images/" . basename($myPhoto)
    : "assets/images/logo.png";

/* =====================================================
   PROSES FORM
===================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !hash_equals(
            $csrf,
            (string) ($_POST["csrf"] ?? "")
        )
    ) {
        goCommunity("Sesi formulir tidak valid. Silakan coba lagi.");
    }

    $action = $_POST["action"] ?? "";

    /* BUAT POSTINGAN */

    if ($action === "post") {

        $isi = trim($_POST["isi"] ?? "");

        if ($isi === "" || textLength($isi) > 2000) {
            goCommunity("Posting wajib diisi dan maksimal 2.000 karakter.");
        }

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO alumni_postingan (alumni_id, isi)
             VALUES (?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "is", $alumni_id, $isi);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        goCommunity("Posting berhasil dibagikan.");
    }

    /* EDIT POSTINGAN */

    if ($action === "edit_post") {

        $post_id = (int) ($_POST["post_id"] ?? 0);
        $isi = trim($_POST["isi"] ?? "");

        if ($isi === "" || textLength($isi) > 2000) {
            goCommunity("Isi posting tidak boleh kosong dan maksimal 2.000 karakter.");
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE alumni_postingan
             SET isi = ?
             WHERE id = ? AND alumni_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sii",
            $isi,
            $post_id,
            $alumni_id
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        goCommunity("Posting berhasil diperbarui.");
    }

    /* HAPUS POSTINGAN */

    if ($action === "delete_post") {

        $post_id = (int) ($_POST["post_id"] ?? 0);

        mysqli_begin_transaction($conn);

        try {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM alumni_komentar
                 WHERE postingan_id = ?
                 AND EXISTS (
                    SELECT 1 FROM alumni_postingan
                    WHERE id = ? AND alumni_id = ?
                 )"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "iii",
                $post_id,
                $post_id,
                $alumni_id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM alumni_suka
                 WHERE postingan_id = ?
                 AND EXISTS (
                    SELECT 1 FROM alumni_postingan
                    WHERE id = ? AND alumni_id = ?
                 )"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "iii",
                $post_id,
                $post_id,
                $alumni_id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM alumni_postingan
                 WHERE id = ? AND alumni_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $post_id,
                $alumni_id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

        } catch (Throwable $error) {
            mysqli_rollback($conn);
            throw $error;
        }

        goCommunity("Posting berhasil dihapus.");
    }

    /* TAMBAH KOMENTAR */

    if ($action === "comment") {

        $post_id = (int) ($_POST["post_id"] ?? 0);
        $isi = trim($_POST["isi"] ?? "");

        if ($isi === "" || textLength($isi) > 1000) {
            goCommunity("Komentar wajib diisi dan maksimal 1.000 karakter.");
        }

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM alumni_postingan
             WHERE id = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "i", $post_id);
        mysqli_stmt_execute($stmt);

        $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        mysqli_stmt_close($stmt);

        if (!$exists) {
            goCommunity("Postingan tidak ditemukan.");
        }

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO alumni_komentar
             (postingan_id, alumni_id, isi)
             VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "iis",
            $post_id,
            $alumni_id,
            $isi
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        goCommunity("Komentar berhasil dikirim.");
    }

    /* HAPUS KOMENTAR */

    if ($action === "delete_comment") {

        $comment_id = (int) ($_POST["comment_id"] ?? 0);

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM alumni_komentar
             WHERE id = ? AND alumni_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $comment_id,
            $alumni_id
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        goCommunity("Komentar berhasil dihapus.");
    }

    /* SUKA POSTINGAN */

    if ($action === "like") {

        $post_id = (int) ($_POST["post_id"] ?? 0);

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM alumni_suka
             WHERE postingan_id = ? AND alumni_id = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $post_id,
            $alumni_id
        );

        mysqli_stmt_execute($stmt);

        $liked = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        mysqli_stmt_close($stmt);

        if ($liked) {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM alumni_suka
                 WHERE postingan_id = ? AND alumni_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $post_id,
                $alumni_id
            );

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT IGNORE INTO alumni_suka
                 (postingan_id, alumni_id)
                 SELECT id, ? FROM alumni_postingan
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $alumni_id,
                $post_id
            );
        }

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        goCommunity();
    }

    goCommunity("Aksi tidak dikenali.");
}

/* =====================================================
   AMBIL POSTINGAN ALUMNI
===================================================== */

$posts = mysqli_query(
    $conn,
    "SELECT
        p.id,
        p.alumni_id,
        p.isi,
        p.created_at,
        a.nama,
        a.foto,
        a.jurusan,
        a.tahun_lulus,

        (SELECT COUNT(*)
         FROM alumni_suka s
         WHERE s.postingan_id = p.id) AS total_suka,

        (SELECT COUNT(*)
         FROM alumni_komentar k
         WHERE k.postingan_id = p.id) AS total_komentar,

        EXISTS(
            SELECT 1
            FROM alumni_suka s2
            WHERE s2.postingan_id = p.id
            AND s2.alumni_id = $alumni_id
        ) AS saya_suka

     FROM alumni_postingan p

     INNER JOIN alumni a
        ON a.id = p.alumni_id

     ORDER BY p.created_at DESC, p.id DESC

     LIMIT 50"
);

$message = trim($_GET["msg"] ?? "");

?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Ruang Alumni | SMK ISFI Banjarmasin</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f3f7fa;
    color: #29465e;
    min-height: 100vh;
}

a {
    text-decoration: none;
    color: inherit;
}

button,
input,
textarea {
    font: inherit;
}

.layout {
    max-width: 1050px;
    margin: 0 auto;
    padding: 34px 20px;
}

/* HEADER */

.top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.top h1 {
    font-size: 27px;
    color: #194b70;
}

.top p {
    font-size: 13px;
    color: #8295a2;
    margin-top: 6px;
}

.back {
    padding: 11px 16px;
    background: #e6f2f9;
    color: #245c7e;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
}

/* INTRO */

.intro {
    background: linear-gradient(120deg, #194e78, #3989bd);
    color: white;
    padding: 25px 28px;
    border-radius: 18px;
    margin-bottom: 20px;
    box-shadow: 0 12px 28px #194e781c;
}

.intro h2 {
    font-size: 21px;
    margin-bottom: 8px;
}

.intro p {
    font-size: 13px;
    line-height: 1.7;
    color: #e7f3fb;
}

/* CARD */

.composer,
.post,
.empty,
.notice {
    background: white;
    border: 1px solid #e2ebf1;
    border-radius: 16px;
    box-shadow: 0 5px 18px #234e6810;
}

/* COMPOSER */

.composer {
    padding: 20px;
    margin-bottom: 20px;
}

.composer-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}

.avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
    background: #eaf3f8;
    flex-shrink: 0;
}

.composer-head strong {
    font-size: 14px;
    color: #204f70;
}

.composer-head small {
    display: block;
    color: #8799a4;
    font-size: 11px;
    margin-top: 4px;
}

.composer textarea {
    width: 100%;
    min-height: 95px;
    resize: vertical;
    border: 1px solid #dce7ee;
    border-radius: 12px;
    padding: 13px;
    outline: none;
    color: #29465e;
}

.composer textarea:focus,
.comment-form input:focus {
    border-color: #58a9cc;
    box-shadow: 0 0 0 3px #58a9cc20;
}

.composer-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-top: 12px;
    flex-wrap: wrap;
}

.hint {
    font-size: 11px;
    color: #91a0a9;
}

.primary {
    border: 0;
    background: #2e7eaa;
    color: white;
    padding: 11px 18px;
    border-radius: 10px;
    font-weight: 700;
    cursor: pointer;
}

.primary:hover {
    background: #22698f;
}

/* NOTIFICATION */

.notice {
    padding: 13px 16px;
    margin-bottom: 17px;
    color: #286b50;
    background: #effaf4;
    font-size: 13px;
}

/* FEED */

.feed-title {
    font-size: 17px;
    color: #234f6b;
    margin: 24px 0 13px;
}

.post {
    padding: 20px;
    margin-bottom: 16px;
}

.post-head {
    display: flex;
    align-items: center;
    gap: 11px;
}

.post-author {
    flex: 1;
    min-width: 0;
}

.post-author strong {
    font-size: 14px;
    color: #214f6d;
}

.post-author small {
    display: block;
    font-size: 11px;
    color: #8a9aa4;
    margin-top: 4px;
}

.post-text {
    white-space: pre-line;
    overflow-wrap: anywhere;
    font-size: 14px;
    line-height: 1.8;
    color: #405d70;
    margin: 17px 0;
}

.post-meta {
    display: flex;
    gap: 15px;
    border-top: 1px solid #edf1f4;
    padding-top: 12px;
    color: #8496a0;
    font-size: 11px;
}

.post-actions {
    display: flex;
    gap: 9px;
    align-items: center;
    margin-top: 12px;
    flex-wrap: wrap;
}

.post-actions form {
    display: inline-flex;
}

.action-btn {
    border: 1px solid #e1eaf0;
    background: #f8fbfd;
    color: #42677e;
    padding: 8px 12px;
    border-radius: 9px;
    font-size: 12px;
    cursor: pointer;
}

.action-btn.liked {
    background: #e8f4fb;
    border-color: #c8e1f0;
    color: #236d9a;
}

.danger {
    color: #b84c4c;
}

/* EDIT */

.edit-box {
    display: none;
    margin-top: 12px;
}

.edit-box.show {
    display: block;
}

.edit-box textarea {
    width: 100%;
    min-height: 75px;
    border: 1px solid #dce7ee;
    border-radius: 10px;
    padding: 10px;
}

.edit-box button {
    margin-top: 8px;
}

/* COMMENTS */

.comments {
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid #edf1f4;
}

.comments h4 {
    font-size: 12px;
    color: #557286;
    margin-bottom: 12px;
}

.comment {
    display: flex;
    gap: 9px;
    margin: 11px 0;
}

.comment-avatar {
    width: 31px;
    height: 31px;
    border-radius: 50%;
    object-fit: cover;
    background: #eaf3f8;
    flex-shrink: 0;
}

.comment-body {
    flex: 1;
    background: #f7fafc;
    border-radius: 11px;
    padding: 10px 12px;
    min-width: 0;
}

.comment-body strong {
    font-size: 11px;
    color: #315e78;
}

.comment-body small {
    font-size: 10px;
    color: #96a3aa;
    margin-left: 7px;
}

.comment-body p {
    font-size: 12px;
    line-height: 1.6;
    color: #526d7e;
    margin-top: 5px;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

.comment-delete {
    border: 0;
    background: transparent;
    color: #b65c5c;
    font-size: 10px;
    cursor: pointer;
    margin-top: 6px;
}

.comment-form {
    display: flex;
    gap: 8px;
    margin-top: 13px;
}

.comment-form input {
    flex: 1;
    min-width: 0;
    border: 1px solid #dce7ee;
    border-radius: 10px;
    padding: 10px 12px;
    outline: none;
    font-size: 12px;
}

.comment-form button {
    border: 0;
    background: #e6f2f9;
    color: #28688c;
    border-radius: 10px;
    padding: 0 14px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

/* EMPTY */

.empty {
    text-align: center;
    padding: 35px 20px;
    color: #8194a1;
    font-size: 13px;
}

/* FOOTER */

.footer {
    text-align: center;
    color: #9aa8b0;
    font-size: 11px;
    padding: 18px;
}

/* RESPONSIVE */

@media (max-width: 600px) {

    .layout {
        padding: 22px 13px;
    }

    .intro {
        padding: 21px;
    }

    .post,
    .composer {
        padding: 15px;
    }

    .top h1 {
        font-size: 23px;
    }

    .comment-form {
        flex-direction: column;
    }

    .comment-form button {
        padding: 10px;
    }

}

</style>
</head>

<body>

<main class="layout">

    <header class="top">

        <div>
            <h1>Ruang Alumni</h1>

            <p>
                Tempat berbagi kabar dan tetap terhubung
                dengan teman satu almamater.
            </p>
        </div>

        <a class="back" href="alumni_dashboard.php">
            ← Dashboard
        </a>

    </header>

    <section class="intro">

        <h2>
            Halo, <?= e(explode(' ', trim($me['nama']))[0]) ?>!
        </h2>

        <p>
            Bagikan cerita, kabar terbaru, pengalaman kerja,
            atau kenangan sekolah. Saling menghargai dan
            jaga ruang ini tetap nyaman untuk semua alumni.
        </p>

    </section>

    <?php if ($message !== ""): ?>

        <div class="notice">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <!-- FORM POSTINGAN -->

    <section class="composer">

        <div class="composer-head">

            <img
                class="avatar"
                src="<?= e($myPhotoUrl) ?>"
                onerror="this.src='assets/images/logo.png'"
                alt="Foto profil"
            >

            <div>

                <strong><?= e($me['nama']) ?></strong>

                <small>
                    <?= e($me['jurusan'] ?: 'Alumni') ?>
                    · Angkatan <?= e($me['tahun_lulus'] ?: '-') ?>
                </small>

            </div>

        </div>

        <form method="POST">

            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

            <input type="hidden" name="action" value="post">

            <textarea
                name="isi"
                maxlength="2000"
                required
                placeholder="Apa kabar? Ceritakan sesuatu kepada teman-teman alumni..."
            ></textarea>

            <div class="composer-bottom">

                <span class="hint">
                    Maksimal 2.000 karakter.
                    Posting akan terlihat oleh alumni yang login.
                </span>

                <button class="primary" type="submit">
                    Bagikan Posting
                </button>

            </div>

        </form>

    </section>

    <h3 class="feed-title">
        Aktivitas Alumni
    </h3>

    <!-- DAFTAR POSTINGAN -->

    <?php if ($posts && mysqli_num_rows($posts) > 0): ?>

        <?php while ($post = mysqli_fetch_assoc($posts)): ?>

            <?php

            $postPhoto = trim($post['foto'] ?? '');

            $postPhotoUrl = $postPhoto !== ""
                ? "assets/images/" . basename($postPhoto)
                : "assets/images/logo.png";

            $pid = (int) $post['id'];

            ?>

            <article class="post">

                <div class="post-head">

                    <img
                        class="avatar"
                        src="<?= e($postPhotoUrl) ?>"
                        onerror="this.src='assets/images/logo.png'"
                        alt="Foto alumni"
                    >

                    <div class="post-author">

                        <strong>
                            <?= e($post['nama']) ?>
                        </strong>

                        <small>
                            <?= e($post['jurusan'] ?: 'Alumni') ?>
                            · Angkatan <?= e($post['tahun_lulus'] ?: '-') ?>
                            · <?= e(date('d M Y, H:i', strtotime($post['created_at']))) ?>
                        </small>

                    </div>

                </div>

                <div class="post-text" id="postText<?= $pid ?>">
                    <?= e($post['isi']) ?>
                </div>

                <div class="post-meta">

                    <span>
                        <?= (int) $post['total_suka'] ?> suka
                    </span>

                    <span>
                        <?= (int) $post['total_komentar'] ?> komentar
                    </span>

                </div>

                <div class="post-actions">

                    <!-- SUKA -->

                    <form method="POST">

                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                        <input type="hidden" name="action" value="like">

                        <input type="hidden" name="post_id" value="<?= $pid ?>">

                        <button
                            class="action-btn <?= ((int)$post['saya_suka'] === 1 ? 'liked' : '') ?>"
                            type="submit"
                        >
                            <?= ((int)$post['saya_suka'] === 1 ? '♥ Disukai' : '♡ Suka') ?>
                        </button>

                    </form>

                    <!-- EDIT DAN HAPUS -->

                    <?php if ((int)$post['alumni_id'] === $alumni_id): ?>

                        <button
                            class="action-btn"
                            type="button"
                            onclick="toggleEdit(<?= $pid ?>)"
                        >
                            Edit
                        </button>

                        <form
                            method="POST"
                            onsubmit="return confirm('Hapus postingan ini beserta komentarnya?')"
                        >

                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                            <input type="hidden" name="action" value="delete_post">

                            <input type="hidden" name="post_id" value="<?= $pid ?>">

                            <button class="action-btn danger" type="submit">
                                Hapus
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

                <!-- FORM EDIT -->

                <?php if ((int)$post['alumni_id'] === $alumni_id): ?>

                    <form
                        method="POST"
                        class="edit-box"
                        id="editBox<?= $pid ?>"
                    >

                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                        <input type="hidden" name="action" value="edit_post">

                        <input type="hidden" name="post_id" value="<?= $pid ?>">

                        <textarea
                            name="isi"
                            maxlength="2000"
                            required
                        ><?= e($post['isi']) ?></textarea>

                        <button class="primary" type="submit">
                            Simpan Perubahan
                        </button>

                    </form>

                <?php endif; ?>

                <!-- KOMENTAR -->

                <div class="comments">

                    <h4>Komentar</h4>

                    <?php

                    $commentQuery = mysqli_prepare(
                        $conn,
                        "SELECT
                            k.id,
                            k.alumni_id,
                            k.isi,
                            k.created_at,
                            a.nama,
                            a.foto
                         FROM alumni_komentar k
                         INNER JOIN alumni a ON a.id = k.alumni_id
                         WHERE k.postingan_id = ?
                         ORDER BY k.created_at ASC, k.id ASC"
                    );

                    mysqli_stmt_bind_param($commentQuery, "i", $pid);
                    mysqli_stmt_execute($commentQuery);

                    $comments = mysqli_stmt_get_result($commentQuery);

                    ?>

                    <?php if (mysqli_num_rows($comments) > 0): ?>

                        <?php while ($comment = mysqli_fetch_assoc($comments)): ?>

                            <?php

                            $cf = trim($comment['foto'] ?? '');

                            $cfu = $cf !== ""
                                ? "assets/images/" . basename($cf)
                                : "assets/images/logo.png";

                            ?>

                            <div class="comment">

                                <img
                                    class="comment-avatar"
                                    src="<?= e($cfu) ?>"
                                    onerror="this.src='assets/images/logo.png'"
                                    alt="Foto alumni"
                                >

                                <div class="comment-body">

                                    <strong>
                                        <?= e($comment['nama']) ?>
                                    </strong>

                                    <small>
                                        <?= e(date('d M Y H:i', strtotime($comment['created_at']))) ?>
                                    </small>

                                    <p>
                                        <?= e($comment['isi']) ?>
                                    </p>

                                    <?php if ((int)$comment['alumni_id'] === $alumni_id): ?>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Hapus komentar ini?')"
                                        >

                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                                            <input type="hidden" name="action" value="delete_comment">

                                            <input
                                                type="hidden"
                                                name="comment_id"
                                                value="<?= (int)$comment['id'] ?>"
                                            >

                                            <button class="comment-delete" type="submit">
                                                Hapus komentar
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <p class="hint">
                            Belum ada komentar. Jadilah yang pertama berkomentar.
                        </p>

                    <?php endif; ?>

                    <?php mysqli_stmt_close($commentQuery); ?>

                    <!-- FORM TAMBAH KOMENTAR -->

                    <form method="POST" class="comment-form">

                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                        <input type="hidden" name="action" value="comment">

                        <input type="hidden" name="post_id" value="<?= $pid ?>">

                        <input
                            name="isi"
                            maxlength="1000"
                            required
                            placeholder="Tulis komentar..."
                        >

                        <button type="submit">
                            Kirim
                        </button>

                    </form>

                </div>

            </article>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">

            Belum ada postingan alumni.

            <br><br>

            Mulai percakapan dengan membagikan kabar pertamamu.

        </div>

    <?php endif; ?>

    <footer class="footer">
        © <?= date('Y') ?> SMK ISFI Banjarmasin · Ruang Alumni
    </footer>

</main>

<script>

function toggleEdit(id) {

    const box = document.getElementById("editBox" + id);

    if (box) {
        box.classList.toggle("show");
    }

}

</script>

</body>
</html>