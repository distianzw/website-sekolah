<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- =====================================================
     ADMIN SIDEBAR
===================================================== -->

<link rel="stylesheet" href="../assets/css/admin.css">

<aside class="admin-sidebar">

    <!-- BRAND -->
    <a href="dashboard.php" class="admin-brand">
        <img
            src="../assets/images/logo.png"
            alt="Logo SMK ISFI"
            class="admin-brand-logo"
        >

        <div class="admin-brand-text">
            <h2>SMK ISFI</h2>
            <span>BANJARMASIN</span>
        </div>
    </a>

    <!-- MENU UTAMA -->
    <div class="admin-menu-label">Menu Utama</div>

    <nav class="admin-menu">

        <!-- DASHBOARD -->
        <a href="dashboard.php"
           class="<?= $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/dashboard.svg" alt="">
            </span>
            <span>Dashboard</span>
        </a>

        <!-- JURUSAN -->
        <a href="jurusan.php"
           class="<?= $current_page === 'jurusan.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/jurusan.svg" alt="">
            </span>
            <span>Jurusan</span>
        </a>

        <!-- GURU -->
        <a href="guru.php"
           class="<?= $current_page === 'guru.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/guru.svg" alt="">
            </span>
            <span>Guru</span>
        </a>

        <!-- PRESTASI -->
        <a href="prestasi.php"
           class="<?= $current_page === 'prestasi.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/prestasi.svg" alt="">
            </span>
            <span>Prestasi</span>
        </a>

        <!-- GALERI -->
        <a href="galeri.php"
           class="<?= $current_page === 'galeri.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/galeri.svg" alt="">
            </span>
            <span>Galeri</span>
        </a>

        <!-- ALUMNI -->
        <div class="admin-menu-label">Alumni</div>

        <a href="alumni.php"
           class="<?= in_array($current_page, ['alumni.php', 'alumni_detail.php'], true) ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/alumni.svg" alt="">
            </span>
            <span>Alumni</span>
        </a>

        <!-- UPDATE ALUMNI -->
        <a href="alumni_komunitas.php"
           class="<?= $current_page === 'alumni_komunitas.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/alumni.svg" alt="">
            </span>
            <span>Moderasi Ruang Alumni</span>
        </a>

        <a href="update_alumni.php"
           class="<?= $current_page === 'update_alumni.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/update.svg" alt="">
            </span>
            <span>Update Alumni</span>
        </a>

        <!-- KENANGAN ALUMNI -->
        <a href="kenangan_alumni.php"
           class="<?= $current_page === 'kenangan_alumni.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/kenangan.svg" alt="">
            </span>
            <span>Kenangan Alumni</span>
        </a>

        <!-- PRESTASI ALUMNI -->
        <a href="alumni_prestasi.php"
           class="<?= $current_page === 'alumni_prestasi.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/medal.svg" alt="">
            </span>
            <span>Prestasi Alumni</span>
        </a>

        <!-- AGENDA ALUMNI -->
        <a href="alumni_agenda.php"
           class="<?= $current_page === 'alumni_agenda.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/agenda.svg" alt="">
            </span>
            <span>Agenda Alumni</span>
        </a>

        <!-- LAINNYA -->
        <div class="admin-menu-label">Lainnya</div>

        <!-- PESAN -->
        <a href="pesan.php"
           class="<?= $current_page === 'pesan.php' ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/pesan.svg" alt="">
            </span>
            <span>Pesan</span>
        </a>

        <!-- PPDB -->
        <a href="ppdb.php"
           class="<?= in_array($current_page, [
               'ppdb.php',
               'ppdb_detail.php',
               'ppdb_hapus.php'
           ], true) ? 'active' : ''; ?>">
            <span class="admin-menu-icon">
                <img src="../assets/admin/icons/ppdb.svg" alt="">
            </span>
            <span>PPDB</span>
        </a>

    </nav>

    <!-- LOGOUT -->
    <a href="logout.php" class="admin-logout">
        <span>Logout</span>
    </a>

</aside>

<style>
.admin-menu-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.admin-menu-icon img {
    width: 21px;
    height: 21px;
    display: block;
    object-fit: contain;
}

/* Ikon pada menu aktif */
.admin-menu a.active .admin-menu-icon img {
    width: 22px;
    height: 22px;
}

/* Efek hover */
.admin-menu a .admin-menu-icon img {
    transition: transform .25s ease;
}

.admin-menu a:hover .admin-menu-icon img {
    transform: scale(1.12);
}
</style>

