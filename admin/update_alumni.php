<?php
session_start();
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function fotoUpdate($foto) {
    if (empty($foto)) return "";
    $foto = trim(str_replace("\\", "/", $foto));
    if (preg_match("#^https?://#i", $foto)) return $foto;
    $foto = preg_replace("#^(\.\./)+#", "", $foto);
    $candidates = [];
    if (strpos($foto, "assets/images/") === 0) {
        $candidates[] = "../" . $foto;
    } else {
        $candidates[] = "../assets/images/" . ltrim($foto, "/");
        $candidates[] = "../assets/images/update_alumni/" . basename($foto);
        $candidates[] = "../uploads/" . ltrim($foto, "/");
    }
    foreach ($candidates as $path) {
        if (is_file(__DIR__ . "/" . $path)) return $path;
    }
    return "";
}

$query = mysqli_query($conn, "SELECT * FROM update_alumni ORDER BY tanggal DESC, id DESC");
if (!$query) die("Gagal mengambil data: " . mysqli_error($conn));
$totalUpdate = mysqli_num_rows($query);
$rows = [];
while ($r = mysqli_fetch_assoc($query)) $rows[] = $r;
$latestDate = !empty($rows[0]['tanggal']) ? date("d M Y", strtotime($rows[0]['tanggal'])) : "Belum tersedia";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Update Alumni - Admin</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<link rel="stylesheet" href="../assets/css/admin_7_fitur_aesthetic.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
body.update-alumni-admin{background:#f2f7fd;color:#213b5a}
.update-alumni-admin .admin-container{width:100%;max-width:1600px;margin:auto;padding:28px 30px}
.ua-hero{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:24px;min-height:180px;padding:30px 36px;margin-bottom:22px;border:1px solid #d8e8fa;border-radius:25px;background:linear-gradient(110deg,#eaf4ff 0%,#dcecff 54%,#c8e1fb 100%);box-shadow:0 10px 30px rgba(52,110,180,.08)}
.ua-hero:before{content:"";position:absolute;width:350px;height:350px;border-radius:50%;background:rgba(255,255,255,.35);right:8%;top:-210px}
.ua-hero:after{content:"";position:absolute;width:230px;height:230px;border-radius:50%;background:rgba(93,158,232,.12);right:-60px;bottom:-150px}
.ua-hero-copy,.ua-hero-action{position:relative;z-index:1}
.ua-hero-copy{display:flex;align-items:center;gap:22px;max-width:780px}
.ua-hero-icon{width:82px;height:82px;flex:0 0 82px;display:flex;align-items:center;justify-content:center;border-radius:25px;background:rgba(255,255,255,.72);color:#2877dc;font-size:36px;box-shadow:0 8px 20px rgba(67,126,190,.1)}
.ua-hero h1{margin:0;color:#173b68;font-size:29px;font-weight:800;letter-spacing:-.5px}
.ua-hero p{margin:9px 0 0;color:#58799d;font-size:13px;line-height:1.8;max-width:600px}
.ua-hero-line{width:74px;height:5px;border-radius:99px;background:linear-gradient(90deg,#2678e7,#a9d1ff);margin-top:14px}
.ua-btn-primary{display:inline-flex;align-items:center;justify-content:center;gap:10px;padding:13px 20px;border-radius:13px;background:linear-gradient(135deg,#2879f5,#155bd5);color:#fff!important;text-decoration:none!important;font-size:13px;font-weight:750;box-shadow:0 9px 22px rgba(37,99,235,.22);transition:.2s;white-space:nowrap}
.ua-btn-primary:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(37,99,235,.28)}
.ua-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:23px}
.ua-stat{display:flex;align-items:center;gap:16px;padding:21px 23px;background:#fff;border:1px solid #e4edf8;border-radius:19px;box-shadow:0 6px 20px rgba(43,91,145,.045)}
.ua-stat-icon{width:58px;height:58px;flex:0 0 58px;display:flex;align-items:center;justify-content:center;border-radius:19px;background:#eaf3ff;color:#2877df;font-size:23px}
.ua-stat small{display:block;color:#8095af;font-size:11px;font-weight:650;margin-bottom:5px}
.ua-stat strong{display:block;color:#23466e;font-size:20px;font-weight:800;line-height:1.3}
.ua-stat span{display:block;color:#92a4b8;font-size:11px;margin-top:4px}
.ua-tools{display:flex;gap:12px;align-items:center;margin-bottom:20px}
.ua-search{flex:1;display:flex;align-items:center;gap:11px;min-width:0;padding:0 16px;height:47px;border:1px solid #dce8f6;background:#fff;border-radius:14px;color:#7b9bb9;box-shadow:0 3px 12px rgba(43,91,145,.025)}
.ua-search input{width:100%;border:0;outline:0;background:transparent;color:#315576;font-size:13px}
.ua-search input::placeholder{color:#99adc2}
.ua-sort{height:47px;display:flex;align-items:center;gap:9px;padding:0 15px;border:1px solid #dce8f6;background:#fff;border-radius:14px;color:#537594;font-size:12px;font-weight:700}
.ua-section-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:5px 0 17px}
.ua-section-head h2{margin:0;color:#294c70;font-size:16px;font-weight:800}
.ua-section-head span{font-size:11px;color:#8da3b9}
.ua-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px;align-items:stretch}
.ua-card{overflow:hidden;display:flex;flex-direction:column;min-width:0;background:#fff;border:1px solid #e3edf8;border-radius:21px;box-shadow:0 7px 22px rgba(39,86,142,.055);transition:.25s}
.ua-card:hover{transform:translateY(-4px);box-shadow:0 14px 30px rgba(39,86,142,.11);border-color:#d2e5f7}
.ua-photo{position:relative;height:205px;overflow:hidden;background:linear-gradient(135deg,#e6f1ff,#cbdff6)}
.ua-photo img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s}
.ua-card:hover .ua-photo img{transform:scale(1.04)}
.ua-photo-placeholder{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;color:#91aac7;background:linear-gradient(135deg,#eaf3ff,#dceafd)}
.ua-photo-placeholder i{font-size:40px}.ua-photo-placeholder span{font-size:11px;font-weight:700}
.ua-date{position:absolute;left:14px;top:14px;display:inline-flex;align-items:center;gap:7px;padding:9px 12px;border-radius:99px;background:rgba(255,255,255,.94);color:#2874d7;font-size:10px;font-weight:800;box-shadow:0 4px 12px rgba(30,70,110,.1)}
.ua-card-content{padding:19px 20px 17px;display:flex;flex-direction:column;flex:1}
.ua-card-content h3{margin:0 0 10px;color:#294a6b;font-size:16px;font-weight:800;line-height:1.5;overflow-wrap:anywhere}
.ua-card-content p{margin:0;color:#788fa8;font-size:12px;line-height:1.8;overflow-wrap:anywhere;display:-webkit-box;-webkit-line-clamp:5;-webkit-box-orient:vertical;overflow:hidden}
.ua-card-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:auto;padding-top:17px;border-top:1px solid #edf2f8}
.ua-label{display:inline-flex;align-items:center;gap:7px;color:#8da4bb;font-size:10px;font-weight:700}.ua-label i{color:#5a98df}
.ua-actions{display:flex;gap:8px}
.ua-action{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:34px;padding:0 12px;border-radius:10px;text-decoration:none!important;font-size:11px;font-weight:750;transition:.2s}
.ua-action:hover{transform:translateY(-1px)}
.ua-edit{background:#eef5ff;color:#2675db!important;border:1px solid #d5e6ff}
.ua-delete{background:#fff1f2;color:#e0525c!important;border:1px solid #ffd9dc}
.ua-add-card{min-height:100%;display:flex;align-items:center;justify-content:center;text-align:center;padding:30px 22px;border:1.5px dashed #b9d5f5;border-radius:21px;background:linear-gradient(145deg,#f8fbff,#eef6ff);color:#5e89b4}
.ua-add-inner{max-width:260px}
.ua-add-icon{width:78px;height:78px;margin:0 auto 17px;border-radius:24px;display:flex;align-items:center;justify-content:center;background:#e2efff;color:#337fdf;font-size:30px;box-shadow:0 8px 20px rgba(70,130,200,.08)}
.ua-add-card h3{margin:0 0 9px;color:#31577d;font-size:16px;font-weight:800}
.ua-add-card p{margin:0 0 20px;color:#849eb8;font-size:12px;line-height:1.7}
.ua-empty{padding:55px 25px;text-align:center;background:#fff;border:1px dashed #cbdced;border-radius:20px}
.ua-empty-icon{width:75px;height:75px;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;border-radius:22px;background:#eaf4ff;color:#3984dc;font-size:29px}
.ua-empty h3{margin:0 0 8px;color:#31577d;font-size:18px}.ua-empty p{margin:0 0 22px;color:#8ca2b8;font-size:12px}
.ua-hidden{display:none!important}
@media(max-width:1200px){.ua-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ua-summary{gap:12px}.ua-stat{padding:18px}}
@media(max-width:850px){.update-alumni-admin .admin-container{padding:22px 18px}.ua-hero{padding:24px;min-height:auto}.ua-hero-icon{width:66px;height:66px;flex-basis:66px;font-size:29px}.ua-hero h1{font-size:25px}.ua-summary{grid-template-columns:1fr}.ua-stat{padding:17px 19px}}
@media(max-width:650px){.update-alumni-admin .admin-container{padding:18px 14px}.ua-hero{align-items:flex-start;flex-direction:column;padding:21px}.ua-hero-copy{gap:14px}.ua-hero-icon{width:52px;height:52px;flex-basis:52px;border-radius:16px;font-size:24px}.ua-hero h1{font-size:22px}.ua-hero p{font-size:12px}.ua-hero-action,.ua-btn-primary{width:100%}.ua-tools{flex-direction:column;align-items:stretch}.ua-search,.ua-sort{width:100%;box-sizing:border-box}.ua-grid{grid-template-columns:1fr}.ua-photo{height:220px}.ua-card-footer{align-items:flex-start;flex-direction:column}.ua-actions{width:100%}.ua-action{flex:1}.ua-add-card{min-height:260px}}
</style>
</head>
<body class="update-alumni-admin">
<?php include "sidebar.php"; ?>
<main class="admin-main">
<div class="admin-container">

<section class="ua-hero">
    <div class="ua-hero-copy">
        <div class="ua-hero-icon"><i class="fa-solid fa-bullhorn"></i></div>
        <div>
            <h1>Update Alumni</h1>
            <p>Bagikan informasi terbaru dari alumni SMK ISFI Banjarmasin sebagai bentuk silaturahmi dan kebersamaan.</p>
            <div class="ua-hero-line"></div>
        </div>
    </div>
    <div class="ua-hero-action">
        <a href="update_alumni_tambah.php" class="ua-btn-primary"><i class="fa-solid fa-plus"></i> Tambah Update</a>
    </div>
</section>

<section class="ua-summary">
    <div class="ua-stat">
        <div class="ua-stat-icon"><i class="fa-solid fa-users"></i></div>
        <div><small>Total Update</small><strong><?= (int)$totalUpdate; ?></strong><span>Informasi alumni</span></div>
    </div>
    <div class="ua-stat">
        <div class="ua-stat-icon"><i class="fa-regular fa-calendar"></i></div>
        <div><small>Update Terbaru</small><strong><?= e($latestDate); ?></strong><span>Urutan berdasarkan tanggal</span></div>
    </div>
    <div class="ua-stat">
        <div class="ua-stat-icon"><i class="fa-solid fa-star"></i></div>
        <div><small>Komunitas Alumni</small><strong>SMK ISFI Banjarmasin</strong><span>Tetap terhubung ♡</span></div>
    </div>
</section>

<div class="ua-tools">
    <label class="ua-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="uaSearch" placeholder="Cari update alumni..." aria-label="Cari update alumni"></label>
    <div class="ua-sort"><i class="fa-solid fa-filter"></i> Terbaru</div>
</div>

<div class="ua-section-head"><h2>Daftar Update Alumni</h2><span><?= (int)$totalUpdate; ?> informasi</span></div>

<?php if ($totalUpdate > 0): ?>
<div class="ua-grid" id="uaGrid">
<?php foreach ($rows as $row): ?>
<?php
$foto = fotoUpdate($row["foto"] ?? "");
$tanggal = !empty($row["tanggal"]) ? date("d M Y", strtotime($row["tanggal"])) : "-";
$searchText = strtolower(($row["judul"] ?? "") . " " . ($row["isi"] ?? "") . " " . $tanggal);
?>
<article class="ua-card" data-search="<?= e($searchText); ?>">
    <div class="ua-photo">
        <div class="ua-photo-placeholder"><i class="fa-regular fa-image"></i><span>Foto Update Alumni</span></div>
        <?php if ($foto): ?><img src="<?= e($foto); ?>" alt="<?= e($row["judul"] ?? "Update Alumni"); ?>" loading="lazy" onerror="this.style.display='none';"><?php endif; ?>
        <div class="ua-date"><i class="fa-regular fa-calendar"></i><?= e($tanggal); ?></div>
    </div>
    <div class="ua-card-content">
        <h3><?= e($row["judul"] ?? "Tanpa Judul"); ?></h3>
        <p><?= nl2br(e($row["isi"] ?? "")); ?></p>
        <div class="ua-card-footer">
            <span class="ua-label"><i class="fa-solid fa-circle-info"></i> Update Alumni</span>
            <div class="ua-actions">
                <a href="update_alumni_edit.php?id=<?= (int)$row["id"]; ?>" class="ua-action ua-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                <a href="update_alumni_hapus.php?id=<?= (int)$row["id"]; ?>" class="ua-action ua-delete" onclick="return confirm('Yakin ingin menghapus update ini?');"><i class="fa-solid fa-trash"></i> Hapus</a>
            </div>
        </div>
    </div>
</article>
<?php endforeach; ?>

<div class="ua-add-card" id="uaAddCard">
    <div class="ua-add-inner">
        <div class="ua-add-icon"><i class="fa-solid fa-file-circle-plus"></i></div>
        <h3>Belum ada update lainnya?</h3>
        <p>Tambahkan informasi terbaru untuk menjaga alumni tetap terhubung.</p>
        <a href="update_alumni_tambah.php" class="ua-btn-primary"><i class="fa-solid fa-plus"></i> Tambah Update</a>
    </div>
</div>
</div>
<div class="ua-empty ua-hidden" id="uaNoSearch"><div class="ua-empty-icon"><i class="fa-solid fa-magnifying-glass"></i></div><h3>Update tidak ditemukan</h3><p>Coba gunakan kata kunci yang berbeda.</p></div>
<?php else: ?>
<div class="ua-empty"><div class="ua-empty-icon"><i class="fa-regular fa-newspaper"></i></div><h3>Belum Ada Update Alumni</h3><p>Belum ada informasi alumni yang ditambahkan. Yuk, tambahkan update alumni pertama.</p><a href="update_alumni_tambah.php" class="ua-btn-primary"><i class="fa-solid fa-plus"></i> Tambah Update Pertama</a></div>
<?php endif; ?>

</div>
</main>
<script>
(function(){
 const search=document.getElementById('uaSearch');
 const cards=[...document.querySelectorAll('.ua-card')];
 const addCard=document.getElementById('uaAddCard');
 const noSearch=document.getElementById('uaNoSearch');
 if(!search)return;
 search.addEventListener('input',function(){
   const term=this.value.trim().toLowerCase(); let visible=0;
   cards.forEach(card=>{const match=(card.dataset.search||'').includes(term);card.classList.toggle('ua-hidden',!match);if(match)visible++;});
   if(addCard)addCard.classList.toggle('ua-hidden',term.length>0);
   if(noSearch)noSearch.classList.toggle('ua-hidden',visible>0||term.length===0);
 });
})();
</script>
</body>
</html>
