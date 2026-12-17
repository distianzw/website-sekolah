<?php

session_start();

require_once __DIR__ . '/config/database.php';


/* =========================================================
   FUNGSI ESCAPE HTML
   ========================================================= */

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   SUDAH LOGIN
   ========================================================= */

if (isset($_SESSION['ppdb_id'])) {

    header('Location: ppdb.php');
    exit;

}


/* =========================================================
   MODE
   ========================================================= */

$mode = $_POST['mode'] ?? 'register';

if ($mode !== 'login' && $mode !== 'register') {
    $mode = 'register';
}

$error = '';


/* =========================================================
   PROSES FORM
   ========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    /* =====================================================
       LOGIN
       ===================================================== */

    if ($mode === 'login') {

        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($login === '' || $password === '') {

            $error = 'Email/NISN dan password wajib diisi.';

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id, nama, email, nisn, password_hash, status
                 FROM ppdb
                 WHERE email = ? OR nisn = ?
                 LIMIT 1"
            );

            if (!$stmt) {

                $error = 'Terjadi kesalahan pada sistem database.';

            } else {

                mysqli_stmt_bind_param(
                    $stmt,
                    'ss',
                    $login,
                    $login
                );

                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);

                $user = $result
                    ? mysqli_fetch_assoc($result)
                    : null;

                mysqli_stmt_close($stmt);


                if (
                    !$user ||
                    empty($user['password_hash']) ||
                    !password_verify(
                        $password,
                        $user['password_hash']
                    )
                ) {

                    $error = 'Email/NISN atau password salah.';

                } else {

                    session_regenerate_id(true);

                    $_SESSION['ppdb_id'] =
                        (int) $user['id'];

                    $_SESSION['ppdb_nama'] =
                        $user['nama'];

                    $_SESSION['ppdb_email'] =
                        $user['email'];

                    $_SESSION['ppdb_nisn'] =
                        $user['nisn'];

                    header('Location: ppdb.php');
                    exit;
                }
            }
        }


    /* =====================================================
       REGISTER
       ===================================================== */

    } else {

        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $nisn = trim($_POST['nisn'] ?? '');

        $password =
            $_POST['password'] ?? '';

        $password2 =
            $_POST['password2'] ?? '';


        /* =================================================
           VALIDASI
           ================================================= */

        if (
            $nama === '' ||
            $email === '' ||
            $nisn === '' ||
            $password === '' ||
            $password2 === ''
        ) {

            $error =
                'Semua data wajib diisi.';

        } elseif (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {

            $error =
                'Format email tidak valid.';

        } elseif (
            !preg_match(
                '/^[0-9]{10}$/',
                $nisn
            )
        ) {

            $error =
                'NISN harus terdiri dari 10 digit angka.';

        } elseif (
            strlen($password) < 6
        ) {

            $error =
                'Password minimal 6 karakter.';

        } elseif (
            $password !== $password2
        ) {

            $error =
                'Konfirmasi password tidak sama.';

        } else {


            /* =================================================
               CEK NISN
               ================================================= */

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id, password_hash
                 FROM ppdb
                 WHERE nisn = ?
                 LIMIT 1"
            );


            if (!$stmt) {

                $error =
                    'Terjadi kesalahan pada sistem database.';

            } else {

                mysqli_stmt_bind_param(
                    $stmt,
                    's',
                    $nisn
                );

                mysqli_stmt_execute($stmt);

                $result =
                    mysqli_stmt_get_result($stmt);

                $existing =
                    $result
                        ? mysqli_fetch_assoc($result)
                        : null;

                mysqli_stmt_close($stmt);


                /* =========================================
                   NISN SUDAH MEMILIKI AKUN
                   ========================================= */

                if (
                    $existing &&
                    !empty($existing['password_hash'])
                ) {

                    $error =
                        'NISN tersebut sudah memiliki akun. Silakan gunakan menu Login.';

                } else {


                    /* =====================================
                       CEK EMAIL
                       ===================================== */

                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT id
                         FROM ppdb
                         WHERE email = ?
                         LIMIT 1"
                    );


                    if (!$stmt) {

                        $error =
                            'Terjadi kesalahan pada sistem database.';

                    } else {

                        mysqli_stmt_bind_param(
                            $stmt,
                            's',
                            $email
                        );

                        mysqli_stmt_execute($stmt);

                        $result =
                            mysqli_stmt_get_result($stmt);

                        $emailExists =
                            $result
                                ? mysqli_fetch_assoc($result)
                                : null;

                        mysqli_stmt_close($stmt);


                        if (
                            $emailExists &&
                            (
                                !$existing ||
                                (int) $emailExists['id']
                                !==
                                (int) $existing['id']
                            )
                        ) {

                            $error =
                                'Email tersebut sudah digunakan.';

                        } else {


                            /* =================================
                               PASSWORD HASH
                               ================================= */

                            $hash =
                                password_hash(
                                    $password,
                                    PASSWORD_DEFAULT
                                );


                            /* =================================
                               NISN SUDAH ADA
                               TAPI BELUM PUNYA AKUN
                               ================================= */

                            if ($existing) {

                                $id =
                                    (int) $existing['id'];


                                $stmt = mysqli_prepare(
                                    $conn,
                                    "UPDATE ppdb
                                     SET nama = ?,
                                         email = ?,
                                         password_hash = ?,
                                         nik = NULL,
                                         tempat_lahir = NULL,
                                         tanggal_lahir = NULL,
                                         jenis_kelamin = NULL,
                                         alamat = NULL,
                                         no_hp = NULL,
                                         nama_ayah = NULL,
                                         pekerjaan_ayah = NULL,
                                         nama_ibu = NULL,
                                         pekerjaan_ibu = NULL,
                                         no_hp_ortu = NULL,
                                         jurusan = NULL,
                                         nomor_pendaftaran = NULL,
                                         file_kk = NULL,
                                         file_akta = NULL,
                                         file_ijazah = NULL,
                                         file_pas_foto = NULL,
                                         status = 'Draft',
                                         step = 1,
                                         tanggal_submit = NULL
                                     WHERE id = ?"
                                );


                                if (!$stmt) {

                                    $ok = false;

                                } else {

                                    mysqli_stmt_bind_param(
                                        $stmt,
                                        'sssi',
                                        $nama,
                                        $email,
                                        $hash,
                                        $id
                                    );

                                    $ok =
                                        mysqli_stmt_execute(
                                            $stmt
                                        );

                                    mysqli_stmt_close($stmt);
                                }


                            /* =================================
                               NISN BELUM ADA
                               ================================= */

                            } else {

                                $stmt = mysqli_prepare(
                                    $conn,
                                    "INSERT INTO ppdb
                                     (
                                        nama,
                                        email,
                                        nisn,
                                        password_hash,
                                        status,
                                        step
                                     )
                                     VALUES
                                     (
                                        ?,
                                        ?,
                                        ?,
                                        ?,
                                        'Draft',
                                        1
                                     )"
                                );


                                if (!$stmt) {

                                    $ok = false;

                                } else {

                                    mysqli_stmt_bind_param(
                                        $stmt,
                                        'ssss',
                                        $nama,
                                        $email,
                                        $nisn,
                                        $hash
                                    );

                                    $ok =
                                        mysqli_stmt_execute(
                                            $stmt
                                        );

                                    $id =
                                        mysqli_insert_id(
                                            $conn
                                        );

                                    mysqli_stmt_close($stmt);
                                }
                            }


                            /* =================================
                               BERHASIL
                               ================================= */

                            if ($ok) {

                                session_regenerate_id(true);

                                $_SESSION['ppdb_id'] =
                                    (int) $id;

                                $_SESSION['ppdb_nama'] =
                                    $nama;

                                $_SESSION['ppdb_email'] =
                                    $email;

                                $_SESSION['ppdb_nisn'] =
                                    $nisn;

                                header(
                                    'Location: ppdb.php'
                                );

                                exit;

                            } else {

                                $error =
                                    'Pendaftaran akun gagal: ' .
                                    mysqli_error($conn);
                            }
                        }
                    }
                }
            }
        }
    }
}

?>


<!DOCTYPE html>

<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    PPDB - SMK ISFI Banjarmasin
</title>


<style>

/* =========================================================
   RESET
   ========================================================= */

* {

    box-sizing: border-box;

    margin: 0;

    padding: 0;
}


/* =========================================================
   BODY
   ========================================================= */

body {

    font-family: Arial, sans-serif;

    background:
        linear-gradient(
            135deg,
            #eaf8fc,
            #d8f1f8
        );

    min-height: 100vh;

    display: flex;

    justify-content: center;

    align-items: center;

    padding: 25px;

    color: #28566a;
}


/* =========================================================
   CONTAINER
   ========================================================= */

.container {

    width: 980px;

    max-width: 100%;

    display: grid;

    grid-template-columns:
        0.9fr 1.1fr;

    background: #ffffff;

    border-radius: 26px;

    overflow: hidden;

    box-shadow:
        0 20px 55px
        rgba(40, 86, 106, 0.16);
}


/* =========================================================
   BAGIAN KIRI
   ========================================================= */

.left {

    background:
        linear-gradient(
            145deg,
            #28566a,
            #4c94af,
            #67b4ce
        );

    color: #ffffff;

    padding: 55px 42px;
}


.left h4 {

    letter-spacing: 1.5px;

    margin-bottom: 32px;
}


.left h1 {

    font-size: 38px;

    line-height: 1.15;

    margin-bottom: 18px;
}


.left p {

    line-height: 1.8;

    opacity: 0.92;
}


/* =========================================================
   STEP
   ========================================================= */

.steps {

    margin-top: 35px;
}


.step {

    display: flex;

    align-items: center;

    gap: 12px;

    margin: 18px 0;

    font-size: 14px;
}


.num {

    width: 30px;

    height: 30px;

    border-radius: 50%;

    display: grid;

    place-items: center;

    background:
        rgba(255, 255, 255, 0.18);

    font-weight: bold;
}


/* =========================================================
   BAGIAN KANAN
   ========================================================= */

.right {

    padding: 42px;
}


.right h2 {

    font-size: 28px;

    margin-bottom: 8px;
}


.subtitle {

    color: #71838b;

    line-height: 1.6;

    margin-bottom: 22px;
}


/* =========================================================
   TAB
   ========================================================= */

.tabs {

    display: grid;

    grid-template-columns: 1fr 1fr;

    background: #eef7fa;

    padding: 5px;

    border-radius: 12px;

    margin-bottom: 22px;
}


.tabs button {

    border: none;

    background: transparent;

    color: #55717d;

    padding: 12px;

    border-radius: 9px;

    font-weight: bold;

    cursor: pointer;

    transition: 0.3s ease;
}


.tabs button:hover {

    background: #dff3f9;

    color: #28566a;

    transform: translateY(-2px);
}


.tabs button.active {

    background: #ffffff;

    color: #28566a;

    box-shadow:
        0 4px 12px
        rgba(40, 86, 106, 0.10);
}


/* =========================================================
   ERROR
   ========================================================= */

.error {

    background: #ffe8e8;

    color: #a53d3d;

    padding: 12px;

    border-radius: 10px;

    margin-bottom: 18px;

    font-size: 14px;
}


/* =========================================================
   FORM
   ========================================================= */

.form {

    display: none;

    width: 100%;
}


.form.active {

    display: block;
}


.field {

    margin-bottom: 15px;

    width: 100%;
}


.field label {

    display: block;

    font-weight: bold;

    font-size: 13px;

    margin-bottom: 7px;

    color: #28566a;
}


.field input {

    display: block;

    width: 100%;

    min-height: 46px;

    padding: 13px 14px;

    border:
        1px solid #d8e6eb;

    border-radius: 10px;

    outline: none;

    font-size: 14px;

    color: #28566a;

    background: #ffffff;

    transition: 0.3s ease;
}


.field input:focus {

    border-color: #5da9c6;

    box-shadow:
        0 0 0 3px
        rgba(93, 169, 198, 0.13);
}


/* =========================================================
   BUTTON
   ========================================================= */

.btn {

    display: block;

    width: 100%;

    padding: 14px;

    border: none;

    border-radius: 10px;

    background:
        linear-gradient(
            135deg,
            #4d9fbd,
            #65b6d2
        );

    color: #ffffff;

    font-weight: bold;

    font-size: 15px;

    cursor: pointer;

    margin-top: 4px;

    transition: 0.3s ease;
}


.btn:hover {

    background:
        linear-gradient(
            135deg,
            #28566a,
            #4d9fbd
        );

    transform: translateY(-2px);

    box-shadow:
        0 7px 18px
        rgba(40, 86, 106, 0.25);
}


/* =========================================================
   BACK
   ========================================================= */

.back {

    display: block;

    text-align: center;

    margin-top: 18px;

    color: #5da9c6;

    text-decoration: none;

    font-size: 13px;

    transition: 0.3s ease;
}


.back:hover {

    color: #28566a;

    transform: translateY(-1px);
}


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media (max-width: 700px) {

    .container {

        grid-template-columns: 1fr;
    }


    .left {

        padding: 35px 28px;
    }


    .right {

        padding: 30px 24px;
    }

}

</style>

</head>


<body>


<div class="container">


    <!-- =====================================================
         BAGIAN KIRI
         ===================================================== -->

    <div class="left">

        <h4>
            SMK ISFI BANJARMASIN
        </h4>


        <h1>
            PPDB 🎓
        </h1>


        <p>
            Daftarkan diri kamu dan lengkapi seluruh
            persyaratan penerimaan peserta didik baru
            secara online.
        </p>


        <div class="steps">


            <div class="step">

                <span class="num">
                    1
                </span>

                <span>
                    Buat akun / Login
                </span>

            </div>


            <div class="step">

                <span class="num">
                    2
                </span>

                <span>
                    Lengkapi data &amp; berkas
                </span>

            </div>


            <div class="step">

                <span class="num">
                    3
                </span>

                <span>
                    Review &amp; kirim pendaftaran
                </span>

            </div>


        </div>

    </div>


    <!-- =====================================================
         BAGIAN KANAN
         ===================================================== -->

    <div class="right">


        <h2>
            PPDB SMK ISFI
        </h2>


        <p class="subtitle">

            Pilih apakah kamu ingin membuat akun baru
            atau melanjutkan pendaftaran.

        </p>


        <!-- =================================================
             TAB
             ================================================= -->

        <div class="tabs">

            <button
                type="button"
                class="tab <?= $mode === 'register' ? 'active' : '' ?>"
                data-target="register"
            >

                Daftar Baru

            </button>


            <button
                type="button"
                class="tab <?= $mode === 'login' ? 'active' : '' ?>"
                data-target="login"
            >

                Login

            </button>

        </div>


        <!-- =================================================
             ERROR
             ================================================= -->

        <?php if ($error !== ''): ?>

            <div class="error">

                <?= e($error) ?>

            </div>

        <?php endif; ?>


        <!-- =================================================
             FORM DAFTAR
             ================================================= -->

        <form
            class="form <?= $mode === 'register' ? 'active' : '' ?>"
            id="register"
            method="POST"
            autocomplete="off"
        >

            <input
                type="hidden"
                name="mode"
                value="register"
            >


            <div class="field">

                <label for="nama">
                    Nama Lengkap
                </label>

                <input
                    id="nama"
                    type="text"
                    name="nama"
                    placeholder="Masukkan nama lengkap"
                    value="<?= e($_POST['nama'] ?? '') ?>"
                    autocomplete="name"
                    required
                >

            </div>


            <div class="field">

                <label for="email">
                    Email
                </label>

                <input
                    id="email"
                    type="email"
                    name="email"
                    placeholder="contoh@email.com"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    autocomplete="email"
                    required
                >

            </div>


            <div class="field">

                <label for="nisn">
                    NISN
                </label>

                <input
                    id="nisn"
                    type="text"
                    name="nisn"
                    maxlength="10"
                    inputmode="numeric"
                    pattern="[0-9]{10}"
                    placeholder="10 digit NISN"
                    value="<?= e($_POST['nisn'] ?? '') ?>"
                    required
                >

            </div>


            <div class="field">

                <label for="password-register">
                    Password
                </label>

                <input
                    id="password-register"
                    type="password"
                    name="password"
                    minlength="6"
                    placeholder="Minimal 6 karakter"
                    autocomplete="new-password"
                    required
                >

            </div>


            <div class="field">

                <label for="password2">
                    Konfirmasi Password
                </label>

                <input
                    id="password2"
                    type="password"
                    name="password2"
                    minlength="6"
                    placeholder="Ulangi password"
                    autocomplete="new-password"
                    required
                >

            </div>


            <button
                class="btn"
                type="submit"
            >

                Buat Akun &amp; Lanjut →

            </button>

        </form>


        <!-- =================================================
             FORM LOGIN
             ================================================= -->

        <form
            class="form <?= $mode === 'login' ? 'active' : '' ?>"
            id="login"
            method="POST"
            autocomplete="off"
        >

            <input
                type="hidden"
                name="mode"
                value="login"
            >


            <div class="field">

                <label for="login-user">
                    Email atau NISN
                </label>

                <input
                    id="login-user"
                    type="text"
                    name="login"
                    placeholder="Masukkan email atau NISN"
                    autocomplete="username"
                    required
                >

            </div>


            <div class="field">

                <label for="password-login">
                    Password
                </label>

                <input
                    id="password-login"
                    type="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >

            </div>


            <button
                class="btn"
                type="submit"
            >

                Login ke Dashboard →

            </button>

        </form>


        <!-- =================================================
             KEMBALI
             ================================================= -->

        <a
            href="index.php"
            class="back"
        >

            ← Kembali ke Website Sekolah

        </a>


    </div>

</div>


<!-- =========================================================
     JAVASCRIPT TAB
     ========================================================= -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const tabs =
        document.querySelectorAll('.tab');

    const forms =
        document.querySelectorAll('.form');


    tabs.forEach(function (button) {

        button.addEventListener('click', function () {

            const target =
                button.getAttribute('data-target');


            tabs.forEach(function (tab) {

                tab.classList.remove('active');

            });


            forms.forEach(function (form) {

                form.classList.remove('active');

            });


            button.classList.add('active');


            const targetForm =
                document.getElementById(target);


            if (targetForm) {

                targetForm.classList.add('active');

            }

        });

    });

});

</script>


</body>

</html>
