<?php

session_start();

require_once __DIR__ . '/../config/database.php';

/* =========================================================
   CEK LOGIN ADMIN
========================================================= */

if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

/* =========================================================
   AMBIL ID
========================================================= */

$id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

/* =========================================================
   HAPUS DATA
========================================================= */

if ($id > 0) {

    /*
     * Ambil nama/path berkas terlebih dahulu
     * agar file fisik juga ikut dihapus.
     */

    $stmt = mysqli_prepare(
        $conn,
        'SELECT file_kk, file_akta, file_ijazah, file_pas_foto
         FROM ppdb
         WHERE id = ?'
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


    /* =====================================================
       HAPUS FILE PENDAFTAR
    ===================================================== */

    if ($data) {

        $files = [
            'file_kk',
            'file_akta',
            'file_ijazah',
            'file_pas_foto'
        ];

        foreach ($files as $field) {

            if (!empty($data[$field])) {

                $path = __DIR__ . '/../' . $data[$field];

                if (is_file($path)) {
                    @unlink($path);
                }

            }

        }


        /* =================================================
           HAPUS DATA DARI DATABASE
        ================================================= */

        $stmt = mysqli_prepare(
            $conn,
            'DELETE FROM ppdb WHERE id = ?'
        );

        mysqli_stmt_bind_param(
            $stmt,
            'i',
            $id
        );

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

    }

}

/* =========================================================
   KEMBALI KE HALAMAN PPDB
========================================================= */

header('Location: ppdb.php');
exit;

?>