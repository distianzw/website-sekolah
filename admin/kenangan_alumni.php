<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

$query = mysqli_query($conn, "SELECT * FROM kenangan_alumni ORDER BY tahun_lulus DESC, tanggal DESC, id DESC");
if (!$query) die("Error database: " . mysqli_error($conn));

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
function fotoKenangan($foto) {
    if (empty($foto)) return "";
    $foto = trim(str_replace("\\", "/", $foto));
    if (strpos($foto, "http://") === 0 || strpos($foto, "https://") === 0) return $foto;
    $foto = preg_replace("#^(\\.\\./)+#", "", $foto);
    if (strpos($foto, "assets/images/") === 0) return "../" . $foto;
    return "../assets/images/" . basename($foto);
}

$totalKenangan = mysqli_num_rows($query);
$qAngkatan = mysqli_query($conn, "SELECT COUNT(DISTINCT tahun_lulus) AS total FROM kenangan_alumni WHERE tahun_lulus IS NOT NULL AND tahun_lulus != ''");
$dAngkatan = $qAngkatan ? mysqli_fetch_assoc($qAngkatan) : [];
$totalAngkatan = (int)($dAngkatan["total"] ?? 0);
$qTahun = mysqli_query($conn, "SELECT tahun_lulus FROM kenangan_alumni WHERE tahun_lulus IS NOT NULL AND tahun_lulus != '' ORDER BY tahun_lulus DESC LIMIT 1");
$dTahun = $qTahun ? mysqli_fetch_assoc($qTahun) : [];
$tahunTerbaru = $dTahun["tahun_lulus"] ?? "-";
$qFoto = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kenangan_alumni WHERE foto IS NOT NULL AND foto != ''");
$dFoto = $qFoto ? mysqli_fetch_assoc($qFoto) : [];
$totalFoto = (int)($dFoto["total"] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kenangan Alumni - Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="../assets/css/admin.css">
<link rel="stylesheet" href="../assets/css/admin_7_fitur_aesthetic.css">
<style>
:root{--memory-blue:#2879df;--memory-navy:#173b59;--memory-muted:#71859a;--memory-bg:#edf8ff;--memory-border:#e3edf6}
body{background:var(--memory-bg)}
.ka-page{max-width:1540px;margin:auto;padding:34px 36px 50px}
.ka-hero{position:relative;overflow:hidden;border-radius:25px;padding:30px 34px;background:linear-gradient(120deg,#e0f1ff 0%,#f5fbff 58%,#d8ecff 100%);border:1px solid #d9eafb;margin-bottom:25px;display:flex;align-items:center;justify-content:space-between;gap:25px}
.ka-hero:after{content:"";position:absolute;width:240px;height:240px;border-radius:50%;right:100px;top:-120px;background:rgba(255,255,255,.42)}
.ka-hero-copy,.ka-hero-action{position:relative;z-index:1}
.ka-eyebrow{display:inline-flex;align-items:center;gap:8px;background:#fff;color:#3179c8;padding:8px 12px;border-radius:30px;font-size:11px;font-weight:800;letter-spacing:.4px;margin-bottom:12px}
.ka-title{margin:0;color:#173b59;font-size:clamp(26px,3vw,35px);font-weight:800;letter-spacing:-.7px}
.ka-title i{color:var(--memory-blue);margin-right:11px}
.ka-subtitle{margin:9px 0 0;color:#67849d;font-size:14px;line-height:1.65}
.ka-add{display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:14px 19px;border-radius:13px;background:linear-gradient(135deg,#3689ef,#236bd1);color:#fff!important;text-decoration:none!important;font-size:13px;font-weight:750;box-shadow:0 10px 25px rgba(35,107,209,.2);transition:.2s;white-space:nowrap}
.ka-add:hover{transform:translateY(-2px);box-shadow:0 13px 28px rgba(35,107,209,.28)}
.ka-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:17px;margin-bottom:30px}
.ka-stat{background:#fff;border:1px solid var(--memory-border);border-radius:20px;padding:21px 22px;box-shadow:0 8px 22px rgba(32,77,115,.045);position:relative;overflow:hidden}
.ka-stat:after{content:"";position:absolute;width:90px;height:90px;right:-36px;bottom:-44px;border-radius:50%;background:#f2f8ff}
.ka-stat-icon{width:46px;height:46px;display:flex;align-items:center;justify-content:center;border-radius:14px;background:#eaf4ff;color:#2879df;font-size:17px;margin-bottom:15px}
.ka-stat-number{margin:0;color:#173b59;font-size:28px;font-weight:800;line-height:1.2}
.ka-stat-label{margin:6px 0 0;color:#7a8fa3;font-size:12px;font-weight:650}
.ka-stat-note{margin-top:11px;color:#96a9bb;font-size:10px}
.ka-toolbar{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;margin-bottom:19px}
.ka-section h2{margin:0;color:#173b59;font-size:22px;font-weight:800}
.ka-section p{margin:6px 0 0;color:#7b91a5;font-size:13px}
.ka-search{width:min(340px,100%);position:relative}
.ka-search i{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:#8ba4bc}
.ka-search input{width:100%;box-sizing:border-box;border:1px solid #e1ebf5;background:#fff;border-radius:13px;padding:13px 15px 13px 43px;outline:none;font-size:13px;color:#36566f;transition:.2s}
.ka-search input:focus{border-color:#84b8f3;box-shadow:0 0 0 4px rgba(40,121,223,.08)}
.ka-content{display:grid;grid-template-columns:minmax(0,1fr) 270px;gap:22px;align-items:start}
.ka-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}
.ka-card{background:#fff;border:1px solid #e2edf6;border-radius:21px;overflow:hidden;box-shadow:0 9px 24px rgba(32,77,115,.05);transition:.25s}
.ka-card:hover{transform:translateY(-4px);box-shadow:0 17px 35px rgba(40,121,223,.12)}
.ka-image{height:235px;position:relative;overflow:hidden;background:linear-gradient(135deg,#e8f3ff,#d8e9f8)}
.ka-image img{width:100%;height:100%;object-fit:cover;display:block;transition:.45s}
.ka-card:hover .ka-image img{transform:scale(1.045)}
.ka-no-image{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#92acc5;font-size:44px}
.ka-year{position:absolute;top:14px;left:14px;padding:9px 12px;border-radius:30px;background:rgba(255,255,255,.96);color:#2879df;font-size:11px;font-weight:800;box-shadow:0 4px 15px rgba(18,50,80,.12)}
.ka-date{position:absolute;bottom:14px;left:14px;padding:8px 11px;border-radius:30px;background:rgba(23,59,89,.86);color:#fff;font-size:10px;font-weight:700}
.ka-body{padding:20px 21px}
.ka-body h3{margin:0 0 10px;color:#173b59;font-size:18px;line-height:1.4}
.ka-description{margin:0;color:#70869a;font-size:13px;line-height:1.75;display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;overflow:hidden;min-height:22px}
.ka-footer{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:18px;padding-top:15px;border-top:1px solid #edf3f8}
.ka-label{color:#9aabba;font-size:11px;white-space:nowrap}
.ka-actions{display:flex;gap:8px}
.ka-btn{display:inline-flex;align-items:center;gap:7px;padding:9px 12px;border-radius:10px;text-decoration:none!important;font-size:12px;font-weight:750;transition:.18s}
.ka-edit{background:#fff8ed;color:#d97706!important;border:1px solid #fde1bd}
.ka-edit:hover{background:#ffefd9}
.ka-delete{background:#fff1f1;color:#dc4c4c!important;border:1px solid #ffd3d3}
.ka-delete:hover{background:#ffe5e5}
.ka-side-panel{background:#fff;border:1px solid var(--memory-border);border-radius:22px;padding:23px;box-shadow:0 9px 24px rgba(32,77,115,.05);position:sticky;top:25px}
.ka-side-art{height:150px;border-radius:17px;background:linear-gradient(140deg,#dcedff,#eff8ff);display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden;margin-bottom:18px}
.ka-side-art:before,.ka-side-art:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.55)}
.ka-side-art:before{width:140px;height:140px;top:-40px;right:-20px}
.ka-side-art:after{width:100px;height:100px;bottom:-45px;left:-20px}
.ka-side-art i{font-size:52px;color:#3986df;position:relative;z-index:1}
.ka-side-panel h3{color:#173b59;font-size:17px;margin:0 0 9px}
.ka-side-panel p{color:#7b91a5;font-size:12px;line-height:1.75;margin:0}
.ka-side-points{list-style:none;padding:0;margin:18px 0 0;display:grid;gap:12px}
.ka-side-points li{display:flex;gap:10px;align-items:flex-start;color:#688197;font-size:12px;line-height:1.55}
.ka-side-points i{color:#3986df;margin-top:2px}
.ka-side-panel .ka-add{width:100%;box-sizing:border-box;margin-top:20px}
.ka-empty{grid-column:1/-1;padding:55px 25px;background:#fff;border:1px dashed #cbdff2;border-radius:22px;text-align:center}
.ka-empty i{color:#3986df;font-size:42px;margin-bottom:15px}
.ka-empty h3{margin:0 0 8px;color:#173b59}
.ka-empty p{margin:0 0 20px;color:#7b91a5;font-size:13px}
.ka-no-result{display:none;padding:40px;background:#fff;border:1px dashed #cbdff2;border-radius:18px;text-align:center;color:#7890a5;grid-column:1/-1}
@media(max-width:1200px){.ka-content{grid-template-columns:minmax(0,1fr)}.ka-side-panel{position:relative;top:auto;display:grid;grid-template-columns:150px 1fr;gap:18px;align-items:center}.ka-side-art{margin:0}.ka-side-panel .ka-add{grid-column:2}.ka-side-points{grid-column:2}}
@media(max-width:900px){.ka-page{padding:24px}.ka-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.ka-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:650px){.ka-page{padding:17px}.ka-hero{padding:23px;flex-direction:column;align-items:flex-start}.ka-hero-action,.ka-hero-action .ka-add{width:100%}.ka-stats{grid-template-columns:1fr 1fr;gap:12px}.ka-stat{padding:17px}.ka-stat-number{font-size:24px}.ka-toolbar{flex-direction:column;align-items:stretch}.ka-search{width:100%}.ka-grid{grid-template-columns:1fr}.ka-side-panel{display:block}.ka-side-art{margin-bottom:18px}.ka-side-panel .ka-add{margin-top:20px}.ka-side-points{margin-top:18px}}
@media(max-width:420px){.ka-stats{grid-template-columns:1fr}.ka-actions{gap:5px}.ka-btn{padding:8px 9px}.ka-footer{align-items:flex-start;flex-direction:column}}
</style>
</head>
<body>
<?php include "sidebar.php"; ?>
<main class="admin-main">
<div class="ka-page">
    <header class="ka-hero">
        <div class="ka-hero-copy">
            <div class="ka-eyebrow"><i class="fa-solid fa-camera-retro"></i> ALUMNI MEMORY ARCHIVE</div>
            <h1 class="ka-title"><i class="fa-solid fa-images"></i>Kenangan Alumni</h1>
            <p class="ka-subtitle">Simpan, kelola, dan rayakan cerita berharga dari perjalanan alumni SMK ISFI Banjarmasin.</p>
        </div>
        <div class="ka-hero-action">
            <a href="kenangan_alumni_tambah.php" class="ka-add"><i class="fa-solid fa-plus"></i> Tambah Kenangan</a>
        </div>
    </header>

    <section class="ka-stats">
        <div class="ka-stat"><div class="ka-stat-icon"><i class="fa-solid fa-photo-film"></i></div><p class="ka-stat-number"><?= $totalKenangan; ?></p><p class="ka-stat-label">Total Kenangan</p><div class="ka-stat-note">Dokumentasi yang tersimpan</div></div>
        <div class="ka-stat"><div class="ka-stat-icon"><i class="fa-solid fa-graduation-cap"></i></div><p class="ka-stat-number"><?= $totalAngkatan; ?></p><p class="ka-stat-label">Angkatan Terdokumentasi</p><div class="ka-stat-note">Cerita dari berbagai angkatan</div></div>
        <div class="ka-stat"><div class="ka-stat-icon"><i class="fa-solid fa-calendar-days"></i></div><p class="ka-stat-number"><?= e($tahunTerbaru); ?></p><p class="ka-stat-label">Angkatan Terbaru</p><div class="ka-stat-note">Tahun kelulusan paling baru</div></div>
        <div class="ka-stat"><div class="ka-stat-icon"><i class="fa-solid fa-camera"></i></div><p class="ka-stat-number"><?= $totalFoto; ?></p><p class="ka-stat-label">Dokumentasi Foto</p><div class="ka-stat-note">Foto dalam koleksi kenangan</div></div>
    </section>

    <div class="ka-toolbar">
        <div class="ka-section"><h2>Galeri Kenangan</h2><p>Jelajahi dokumentasi dan cerita yang telah dibagikan alumni.</p></div>
        <div class="ka-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="memorySearch" placeholder="Cari judul atau angkatan..." aria-label="Cari kenangan"></div>
    </div>

    <div class="ka-content">
        <section class="ka-grid" id="memoryGrid">
            <?php if ($totalKenangan > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($query)): ?>
                    <?php
                    $foto = fotoKenangan($row["foto"] ?? "");
                    $judul = !empty($row["judul"]) ? $row["judul"] : "Kenangan Alumni";
                    $tahun = $row["tahun_lulus"] ?? "-";
                    $deskripsi = $row["deskripsi"] ?? "";
                    $tanggal = !empty($row["tanggal"]) ? date("d M Y", strtotime($row["tanggal"])) : "-";
                    ?>
                    <article class="ka-card" data-search="<?= e($judul . " " . $tahun . " " . $deskripsi); ?>">
                        <div class="ka-image">
                            <?php if ($foto): ?>
                                <img src="<?= e($foto); ?>" alt="<?= e($judul); ?>" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                <div class="ka-no-image" style="display:none"><i class="fa-regular fa-image"></i></div>
                            <?php else: ?>
                                <div class="ka-no-image"><i class="fa-regular fa-image"></i></div>
                            <?php endif; ?>
                            <div class="ka-year"><i class="fa-solid fa-graduation-cap"></i> Angkatan <?= e($tahun); ?></div>
                            <div class="ka-date"><i class="fa-regular fa-calendar"></i> <?= e($tanggal); ?></div>
                        </div>
                        <div class="ka-body">
                            <h3><?= e($judul); ?></h3>
                            <p class="ka-description"><?= $deskripsi !== "" ? nl2br(e($deskripsi)) : "Belum ada cerita untuk kenangan ini."; ?></p>
                            <div class="ka-footer">
                                <span class="ka-label"><i class="fa-solid fa-heart"></i> Kenangan Alumni</span>
                                <div class="ka-actions">
                                    <a href="kenangan_alumni_edit.php?id=<?= (int)$row["id"]; ?>" class="ka-btn ka-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="kenangan_alumni_hapus.php?id=<?= (int)$row["id"]; ?>" class="ka-btn ka-delete" onclick="return confirm('Yakin ingin menghapus kenangan alumni ini?')"><i class="fa-solid fa-trash"></i> Hapus</a>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="ka-empty" id="emptyState">
                    <i class="fa-solid fa-images"></i><h3>Belum Ada Kenangan Alumni</h3>
                    <p>Mulai isi galeri dengan dokumentasi dan cerita kenangan alumni.</p>
                    <a href="kenangan_alumni_tambah.php" class="ka-add"><i class="fa-solid fa-plus"></i> Tambah Kenangan Pertama</a>
                </div>
            <?php endif; ?>
            <div class="ka-no-result" id="noResult"><i class="fa-solid fa-magnifying-glass"></i><p>Kenangan yang dicari belum ditemukan.</p></div>
        </section>

        <aside class="ka-side-panel">
            <div class="ka-side-art"><i class="fa-solid fa-camera-retro"></i></div>
            <div>
                <h3>Jaga Cerita Tetap Hidup</h3>
                <p>Setiap foto punya cerita. Dokumentasikan momen alumni agar dapat dikenang dan dibagikan kembali.</p>
            </div>
            <ul class="ka-side-points">
                <li><i class="fa-solid fa-circle-check"></i><span>Tambahkan foto dan judul kenangan yang jelas.</span></li>
                <li><i class="fa-solid fa-circle-check"></i><span>Lengkapi tahun angkatan serta cerita singkat.</span></li>
                <li><i class="fa-solid fa-circle-check"></i><span>Kelola dokumentasi secara teratur.</span></li>
            </ul>
            <a href="kenangan_alumni_tambah.php" class="ka-add"><i class="fa-solid fa-plus"></i> Tambahkan Kenangan</a>
        </aside>
    </div>
</div>
</main>
<script>
const searchInput = document.getElementById('memorySearch');
const memoryCards = Array.from(document.querySelectorAll('.ka-card'));
const noResult = document.getElementById('noResult');
searchInput.addEventListener('input', function(){
    const term = this.value.trim().toLowerCase();
    let visible = 0;
    memoryCards.forEach(card => {
        const matches = (card.dataset.search || '').toLowerCase().includes(term);
        card.style.display = matches ? '' : 'none';
        if(matches) visible++;
    });
    noResult.style.display = (term && visible === 0) ? 'block' : 'none';
});
</script>
</body>
</html>
