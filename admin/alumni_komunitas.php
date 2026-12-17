
<?php
session_start();
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

function e($v) {
    return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $id = (int)($_POST["id"] ?? 0);

    if ($id > 0 && $action === "hapus_post") {
        $st = mysqli_prepare($conn, "DELETE FROM alumni_postingan WHERE id=?");
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }

    if ($id > 0 && $action === "hapus_komentar") {
        $st = mysqli_prepare($conn, "DELETE FROM alumni_komentar WHERE id=?");
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }

    header("Location: alumni_komunitas.php?ok=1");
    exit;
}

$posts = mysqli_query($conn, "
    SELECT p.*, a.nama, a.tahun_lulus,
    (SELECT COUNT(*) FROM alumni_komentar k
     WHERE k.postingan_id=p.id) AS total_komentar
    FROM alumni_postingan p
    INNER JOIN alumni a ON a.id=p.alumni_id
    ORDER BY p.created_at DESC
    LIMIT 100
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Moderasi Ruang Alumni</title>

<link rel="stylesheet" href="../assets/css/admin.css">
<link rel="stylesheet" href="../assets/css/admin_7_fitur_aesthetic.css">

<style>
/* =====================================================
   MODERASI RUANG ALUMNI - PREMIUM STYLE
===================================================== */

.mod-wrap {
    max-width: 1250px;
    margin: auto;
}

/* HEADER */

.mod-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.mod-head-left {
    display: flex;
    align-items: center;
    gap: 16px;
}

.mod-head-icon {
    width: 58px;
    height: 58px;
    border-radius: 18px;
    background: linear-gradient(135deg, #e0f2fe, #c8e8f8);
    color: #28566a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
    flex-shrink: 0;
}

.mod-head h1 {
    font-size: 25px;
    font-weight: 750;
    color: #28566a;
    margin: 0;
    letter-spacing: -.4px;
}

.mod-head p {
    font-size: 13px;
    color: #8299a7;
    margin: 7px 0 0;
    line-height: 1.7;
}

.mod-head-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #edf8fd;
    border: 1px solid #dceef7;
    color: #4284a4;
    border-radius: 50px;
    padding: 10px 15px;
    font-size: 12px;
    font-weight: 600;
}

/* INFO BOX */

.mod-info {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    padding: 17px 20px;
    background: linear-gradient(135deg, #f0f9ff, #f8fcff);
    border: 1px solid #deeff8;
    border-radius: 15px;
    margin-bottom: 24px;
}

.mod-info-icon {
    width: 38px;
    height: 38px;
    background: #dceffd;
    color: #4286ab;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 17px;
}

.mod-info strong {
    display: block;
    color: #315e77;
    font-size: 13px;
    margin-bottom: 4px;
}

.mod-info p {
    color: #8099a8;
    font-size: 12px;
    margin: 0;
    line-height: 1.6;
}

/* SUCCESS */

.mod-success {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 17px;
    background: #effaf4;
    color: #27845b;
    border: 1px solid #d5efdf;
    border-radius: 12px;
    font-size: 13px;
    margin-bottom: 20px;
}

/* SECTION */

.mod-section-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 17px;
    gap: 12px;
}

.mod-section-title h2 {
    color: #315b72;
    font-size: 16px;
    margin: 0;
    font-weight: 700;
}

.mod-section-title span {
    font-size: 12px;
    color: #8ca1ae;
}

/* POST CARD */

.mod-card {
    background: #fff;
    border: 1px solid #e4edf3;
    border-radius: 20px;
    padding: 24px;
    margin-bottom: 22px;
    box-shadow: 0 4px 15px rgba(55, 101, 128, .045);
    transition: .25s ease;
}

.mod-card:hover {
    border-color: #cde5f2;
    box-shadow: 0 8px 24px rgba(55, 101, 128, .08);
}

.mod-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
}

.mod-user {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
}

.mod-avatar {
    width: 49px;
    height: 49px;
    background: linear-gradient(135deg, #e6f4fc, #d0e9f7);
    color: #4382a5;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 700;
    flex-shrink: 0;
}

.mod-user-info {
    min-width: 0;
}

.mod-user-info strong {
    color: #28566a;
    font-size: 15px;
    font-weight: 700;
    display: block;
    overflow-wrap: anywhere;
}

.mod-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    align-items: center;
    font-size: 11px;
    color: #91a3af;
    margin-top: 7px;
}

.mod-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.mod-dot {
    color: #c2d1dc;
}

.mod-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border-radius: 50px;
    font-size: 11px;
    font-weight: 600;
    background: #f0f8fd;
    color: #5386a5;
    white-space: nowrap;
}

.mod-content {
    margin-top: 21px;
    padding: 19px;
    border-radius: 14px;
    background: #f8fbfd;
    border: 1px solid #edf3f6;
}

.mod-text {
    color: #45677a;
    font-size: 14px;
    line-height: 1.8;
    white-space: pre-line;
    overflow-wrap: anywhere;
    margin: 0;
}

/* ACTION */

.mod-actions {
    margin-top: 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

.mod-actions-info {
    color: #98aab5;
    font-size: 11px;
}

.mod-delete-post {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: 1px solid #f4dddd;
    background: #fff5f4;
    color: #c65c58;
    padding: 10px 15px;
    border-radius: 11px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
}

.mod-delete-post:hover {
    background: #fee9e7;
    border-color: #f1c7c4;
    transform: translateY(-1px);
}

.mod-delete-post form {
    margin: 0;
}

/* COMMENTS */

.mod-comments {
    margin-top: 24px;
    padding-top: 21px;
    border-top: 1px solid #edf2f5;
}

.mod-comment-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
}

.mod-comment-heading strong {
    color: #45677a;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 9px;
}

.mod-comment-count {
    background: #f0f7fb;
    color: #6c96ae;
    padding: 5px 10px;
    border-radius: 50px;
    font-size: 10px;
    font-weight: 600;
}

.mod-comment {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    padding: 15px;
    background: #fbfdfe;
    border: 1px solid #edf2f5;
    border-radius: 13px;
    margin-bottom: 10px;
}

.mod-comment-user {
    min-width: 0;
    flex: 1;
}

.mod-comment-user strong {
    color: #42667a;
    font-size: 12px;
}

.mod-comment-date {
    color: #a0b0ba;
    font-size: 10px;
    margin-left: 7px;
}

.mod-comment-text {
    color: #708b9c;
    font-size: 12px;
    line-height: 1.7;
    margin: 8px 0 0;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

.mod-delete-comment {
    border: 1px solid #f3e1e1;
    background: #fff7f6;
    color: #c76b65;
    padding: 8px 11px;
    border-radius: 9px;
    font-size: 11px;
    cursor: pointer;
    transition: .2s;
    flex-shrink: 0;
}

.mod-delete-comment:hover {
    background: #ffebea;
}

.mod-comment-empty {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 17px;
    background: #fafcfd;
    border: 1px dashed #dce8ee;
    border-radius: 13px;
}

.mod-comment-empty-icon {
    width: 38px;
    height: 38px;
    background: #eef6fb;
    color: #7da5bb;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.mod-comment-empty strong {
    display: block;
    font-size: 12px;
    color: #658396;
    margin-bottom: 4px;
}

.mod-comment-empty p {
    margin: 0;
    font-size: 11px;
    color: #98aab5;
}

/* EMPTY POSTS */

.mod-empty {
    text-align: center;
    padding: 65px 25px;
    background: #fff;
    border: 1px dashed #d9e8f0;
    border-radius: 20px;
}

.mod-empty-icon {
    width: 75px;
    height: 75px;
    margin: 0 auto 18px;
    border-radius: 22px;
    background: #edf7fd;
    color: #75a7c4;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
}

.mod-empty h3 {
    color: #42677d;
    font-size: 17px;
    margin: 0 0 8px;
}

.mod-empty p {
    color: #94a8b5;
    font-size: 12px;
    line-height: 1.7;
    max-width: 350px;
    margin: auto;
}

/* RESPONSIVE */

@media(max-width:768px) {
    .mod-head {
        align-items: flex-start;
    }

    .mod-head h1 {
        font-size: 21px;
    }

    .mod-head-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
    }

    .mod-head-label {
        display: none;
    }

    .mod-card {
        padding: 17px;
        border-radius: 16px;
    }

    .mod-meta {
        line-height: 1.7;
    }

    .mod-comment {
        padding: 12px;
    }

    .mod-comment-date {
        display: block;
        margin: 6px 0 0;
    }

    .mod-actions {
        align-items: flex-start;
    }

    .mod-info {
        padding: 14px;
    }
}

@media(max-width:480px) {
    .mod-card-top {
        flex-direction: column;
    }

    .mod-content {
        padding: 15px;
    }

    .mod-comment {
        flex-direction: column;
    }

    .mod-delete-comment {
        align-self: flex-start;
    }
}
</style>
</head>

<body class="admin-page">

<?php include "sidebar.php"; ?>

<main class="admin-main">
<div class="admin-content">
<div class="mod-wrap">

<!-- HEADER -->
<header class="mod-head">
    <div class="mod-head-left">
        <div class="mod-head-icon">☰</div>
        <div>
            <h1>Moderasi Ruang Alumni</h1>
            <p>Kelola postingan dan komentar yang dibagikan alumni.</p>
        </div>
    </div>

    <div class="mod-head-label">
        ✦ Panel Moderasi
    </div>
</header>

<!-- INFO -->
<div class="mod-info">
    <div class="mod-info-icon">ℹ</div>
    <div>
        <strong>Pengelolaan Ruang Alumni</strong>
        <p>
            Admin dapat memantau postingan dan komentar alumni.
            Hapus konten yang tidak sesuai dengan aturan komunitas.
        </p>
    </div>
</div>

<!-- SUCCESS -->
<?php if(isset($_GET['ok'])): ?>
<div class="mod-success">
    <span>✓</span>
    <span>Konten berhasil diproses.</span>
</div>
<?php endif; ?>

<!-- SECTION -->
<div class="mod-section-title">
    <h2>Postingan Alumni</h2>
    <span>Konten terbaru</span>
</div>

<?php if($posts && mysqli_num_rows($posts)>0): ?>

<?php while($p=mysqli_fetch_assoc($posts)): ?>

<article class="mod-card">

    <!-- POST HEADER -->
    <div class="mod-card-top">
        <div class="mod-user">

            <div class="mod-avatar">
                <?= strtoupper(substr(trim($p['nama']),0,1)) ?>
            </div>

            <div class="mod-user-info">
                <strong><?= e($p['nama']) ?></strong>

                <div class="mod-meta">
                    <span class="mod-meta-item">
                        Angkatan <?= e($p['tahun_lulus'] ?: '-') ?>
                    </span>

                    <span class="mod-dot">•</span>

                    <span class="mod-meta-item">
                        <?= e($p['created_at']) ?>
                    </span>

                    <span class="mod-dot">•</span>

                    <span class="mod-meta-item">
                        <?= (int)$p['total_komentar'] ?> komentar
                    </span>
                </div>
            </div>
        </div>

        <div class="mod-badge">
            ✦ Postingan Alumni
        </div>
    </div>

    <!-- POST CONTENT -->
    <div class="mod-content">
        <p class="mod-text"><?= e($p['isi']) ?></p>
    </div>

    <!-- ACTION -->
    <div class="mod-actions">
        <span class="mod-actions-info">
            Tindakan moderasi untuk postingan ini
        </span>

        <form method="POST"
              onsubmit="return confirm('Hapus posting ini dan semua komentarnya?')">

            <input type="hidden" name="action" value="hapus_post">
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

            <button type="submit" class="mod-delete-post">
                <span>✕</span>
                Hapus Posting
            </button>
        </form>
    </div>

    <!-- COMMENTS -->
    <div class="mod-comments">

        <?php
        $pid = (int)$p['id'];

        $cs = mysqli_query($conn, "
            SELECT k.id,k.isi,k.created_at,a.nama
            FROM alumni_komentar k
            INNER JOIN alumni a ON a.id=k.alumni_id
            WHERE k.postingan_id=$pid
            ORDER BY k.created_at ASC
        ");
        ?>

        <div class="mod-comment-heading">
            <strong>
                <span>▤</span>
                Komentar
            </strong>

            <span class="mod-comment-count">
                <?= (int)$p['total_komentar'] ?> komentar
            </span>
        </div>

        <?php if($cs && mysqli_num_rows($cs)>0): ?>

            <?php while($c=mysqli_fetch_assoc($cs)): ?>

            <div class="mod-comment">

                <div class="mod-comment-user">
                    <strong><?= e($c['nama']) ?></strong>

                    <span class="mod-comment-date">
                        <?= e($c['created_at']) ?>
                    </span>

                    <p class="mod-comment-text">
                        <?= e($c['isi']) ?>
                    </p>
                </div>

                <form method="POST"
                      onsubmit="return confirm('Hapus komentar ini?')">

                    <input type="hidden" name="action" value="hapus_komentar">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">

                    <button type="submit" class="mod-delete-comment">
                        Hapus
                    </button>
                </form>

            </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="mod-comment-empty">
                <div class="mod-comment-empty-icon">
                    ▤
                </div>

                <div>
                    <strong>Belum ada komentar</strong>
                    <p>Postingan ini belum mendapatkan komentar.</p>
                </div>
            </div>

        <?php endif; ?>

    </div>

</article>

<?php endwhile; ?>

<?php else: ?>

<div class="mod-empty">
    <div class="mod-empty-icon">▤</div>
    <h3>Belum ada postingan alumni</h3>
    <p>
        Postingan alumni yang dibagikan melalui Ruang Alumni
        akan muncul di halaman moderasi ini.
    </p>
</div>

<?php endif; ?>

</div>
</div>
</main>

</body>
</html>
