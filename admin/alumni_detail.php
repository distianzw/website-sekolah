<?php
session_start();
require_once __DIR__ . "/../config/database.php";
if (!isset($_SESSION["admin"])) { header("Location: login.php"); exit; }
function e($v) { return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8"); }
$id = (int)($_GET["id"] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT * FROM alumni WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$alumni = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$alumni) { header("Location: alumni.php?status=notfound"); exit; }
$stmt = mysqli_prepare($conn, "SELECT email, status, created_at FROM alumni_akun WHERE alumni_id = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$akunResult = mysqli_stmt_get_result($stmt);
$akun = [];
while ($row = mysqli_fetch_assoc($akunResult)) $akun[] = $row;
mysqli_stmt_close($stmt);
$foto = trim($alumni["foto"] ?? "");
$fotoPath = $foto !== "" ? "../assets/images/" . rawurlencode(basename($foto)) : "";
$fotoExists = $foto !== "" && is_file(__DIR__ . "/../assets/images/" . basename($foto));
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Detail Alumni | Admin SMK ISFI</title><link rel="stylesheet" href="../assets/css/admin.css">
<style>
.detail-wrap{max-width:1100px;margin:0 auto}.detail-head{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:22px;flex-wrap:wrap}.detail-head h1{font-size:25px;color:#28566a;margin:0 0 6px}.detail-head p{color:#7b929e;font-size:13px}.back-btn{display:inline-flex;padding:11px 16px;border-radius:10px;background:#eaf5fb;color:#285f7e;text-decoration:none;font-weight:700;font-size:13px}.detail-card{background:#fff;border:1px solid #e1edf3;border-radius:18px;padding:26px;box-shadow:0 8px 24px rgba(40,86,106,.05);margin-bottom:20px}.detail-profile{display:flex;gap:22px;align-items:center;padding-bottom:22px;border-bottom:1px solid #edf2f5}.detail-photo{width:118px;height:118px;border-radius:18px;object-fit:cover;background:#edf5f8}.detail-avatar{width:118px;height:118px;border-radius:18px;background:#eaf5fb;display:grid;place-items:center;font-size:42px;color:#3b85a8;font-weight:700}.detail-profile h2{font-size:23px;color:#28566a;margin-bottom:8px}.detail-profile p{color:#6f8793;font-size:13px;line-height:1.7}.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:22px}.detail-item{background:#f8fbfd;border:1px solid #e9f0f4;border-radius:12px;padding:16px;min-width:0}.detail-item small{display:block;color:#8095a0;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;margin-bottom:7px}.detail-item strong,.detail-item div{font-size:14px;color:#31566a;line-height:1.6;overflow-wrap:anywhere}.detail-story{margin-top:16px;background:#f8fbfd;border:1px solid #e9f0f4;border-radius:12px;padding:18px}.detail-story h3{font-size:15px;color:#28566a;margin-bottom:9px}.detail-story p{font-size:14px;color:#607d8b;line-height:1.8;white-space:pre-line}.account-table{width:100%;border-collapse:collapse;margin-top:14px}.account-table th,.account-table td{text-align:left;padding:12px;border-bottom:1px solid #edf2f5;font-size:13px}.account-table th{color:#78909c;background:#f7fafc}.status-pill{display:inline-block;border-radius:20px;padding:5px 10px;font-size:11px;font-weight:700;background:#e8f7ef;color:#258052}.status-pill.off{background:#fff0ee;color:#b64a3f}.empty-account{padding:18px;border-radius:12px;background:#fff9ed;color:#98743c;font-size:13px;margin-top:14px}@media(max-width:650px){.detail-card{padding:18px}.detail-profile{align-items:flex-start}.detail-photo,.detail-avatar{width:84px;height:84px}.detail-grid{grid-template-columns:1fr}.account-table{display:block;overflow-x:auto;white-space:nowrap}}
</style><link rel="stylesheet" href="../assets/css/admin_7_fitur_aesthetic.css">
</head><body class="admin-page">
<?php include "sidebar.php"; ?>
<main class="admin-main"><div class="admin-container"><div class="detail-wrap">
<div class="detail-head"><div><h1>Detail Alumni</h1><p>Informasi lengkap data alumni dan akun portalnya.</p></div><a class="back-btn" href="alumni.php">← Kembali ke Data Alumni</a></div>
<section class="detail-card"><div class="detail-profile">
<?php if($fotoExists): ?><img class="detail-photo" src="<?=e($fotoPath)?>" alt="Foto <?=e($alumni['nama'])?>"><?php else: ?><div class="detail-avatar"><?=e(strtoupper(substr($alumni['nama'] ?: 'A',0,1)))?></div><?php endif; ?>
<div><h2><?=e($alumni['nama'])?></h2><p><?=e($alumni['jurusan'] ?: 'Jurusan belum diisi')?> · Angkatan <?=e($alumni['tahun_lulus'] ?: '-')?></p><p><?=e($alumni['pekerjaan'] ?: 'Pekerjaan belum diisi')?></p></div></div>
<div class="detail-grid">
<div class="detail-item"><small>ID Alumni</small><strong>#<?=e($alumni['id'])?></strong></div>
<div class="detail-item"><small>Nama Lengkap</small><strong><?=e($alumni['nama'])?></strong></div>
<div class="detail-item"><small>Jurusan</small><strong><?=e($alumni['jurusan'] ?: '-')?></strong></div>
<div class="detail-item"><small>Tahun Lulus</small><strong><?=e($alumni['tahun_lulus'] ?: '-')?></strong></div>
<div class="detail-item"><small>Pekerjaan / Aktivitas</small><strong><?=e($alumni['pekerjaan'] ?: '-')?></strong></div>
<div class="detail-item"><small>Foto</small><strong><?=e($alumni['foto'] ?: 'Belum ada foto')?></strong></div>
</div><div class="detail-story"><h3>Cerita Alumni</h3><p><?=e($alumni['cerita'] ?: 'Belum ada cerita yang diisi.')?></p></div></section>
<section class="detail-card"><h2 style="font-size:18px;color:#28566a">Akun Login Alumni</h2><p style="font-size:13px;color:#7b929e;margin-top:6px">Email dan status akun yang terhubung dengan profil ini. Password tidak ditampilkan.</p>
<?php if($akun): ?><table class="account-table"><thead><tr><th>Email</th><th>Status</th><th>Tanggal Dibuat</th></tr></thead><tbody><?php foreach($akun as $a): ?><tr><td><?=e($a['email'])?></td><td><span class="status-pill <?=($a['status'] ?? '')==='Aktif'?'':'off'?>"><?=e($a['status'] ?: '-')?></span></td><td><?=e($a['created_at'] ?: '-')?></td></tr><?php endforeach; ?></tbody></table><?php else: ?><div class="empty-account">Belum ada akun login yang terhubung dengan data alumni ini. Email belum dapat ditampilkan.</div><?php endif; ?>
</section></div></div></main></body></html>
