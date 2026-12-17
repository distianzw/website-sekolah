
<?php
session_start();
require_once __DIR__ . "/config/database.php";

$error = "";
$success = "";

$mode = $_GET["mode"] ?? "login";
$mode = in_array($mode, ["login", "register"], true) ? $mode : "login";

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Token keamanan formulir.
if (empty($_SESSION["alumni_csrf"])) {
    $_SESSION["alumni_csrf"] = bin2hex(random_bytes(32));
}

// Jika sudah login, arahkan ke dashboard.
if (
    isset($_SESSION["alumni_login"]) &&
    $_SESSION["alumni_login"] === true
) {
    header("Location: alumni_dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "login";

    if (!hash_equals(
        $_SESSION["alumni_csrf"],
        $_POST["csrf_token"] ?? ""
    )) {
        $error = "Sesi formulir tidak valid. Silakan muat ulang halaman.";
        $mode = in_array($aksi, ["login", "register"], true)
            ? $aksi
            : "login";
    } elseif ($aksi === "login") {

        $email = strtolower(trim($_POST["email"] ?? ""));
        $password = $_POST["password"] ?? "";
        $mode = "login";

        if ($email === "" || $password === "") {
            $error = "Email dan password wajib diisi.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format email tidak valid.";
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT
                    aa.id,
                    aa.alumni_id,
                    aa.email,
                    aa.password,
                    aa.status,
                    a.nama,
                    a.tahun_lulus,
                    a.pekerjaan,
                    a.foto
                 FROM alumni_akun aa
                 INNER JOIN alumni a ON aa.alumni_id = a.id
                 WHERE aa.email = ?
                 LIMIT 1"
            );

            if (!$stmt) {
                $error = "Terjadi kesalahan saat memeriksa akun.";
            } else {
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $akun = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                if (!$akun) {
                    $error = "Email atau password salah.";
                } else {
                    $storedPassword = (string) $akun["password"];

                    $passwordInfo = password_get_info($storedPassword);
                    $isHashed = !empty($passwordInfo["algo"]);

                    $passwordValid = $isHashed
                        ? password_verify($password, $storedPassword)
                        : hash_equals($storedPassword, $password);

                    if (!$passwordValid) {
                        $error = "Email atau password salah.";
                    } elseif ($akun["status"] === "Menunggu Verifikasi") {
                        $error = "Pendaftaran kamu masih menunggu verifikasi admin. Silakan coba lagi setelah disetujui.";
                    } elseif ($akun["status"] === "Ditolak") {
                        $error = "Pendaftaran akun kamu ditolak. Silakan hubungi admin sekolah.";
                    } elseif ($akun["status"] !== "Aktif") {
                        $error = "Akun alumni sedang dinonaktifkan. Silakan hubungi admin sekolah.";
                    } else {

                        // Migrasi password lama ke format hash.
                        if (!$isHashed) {
                            $newHash = password_hash(
                                $password,
                                PASSWORD_DEFAULT
                            );

                            if ($newHash !== false) {
                                $update = mysqli_prepare(
                                    $conn,
                                    "UPDATE alumni_akun
                                     SET password = ?
                                     WHERE id = ?"
                                );

                                if ($update) {
                                    mysqli_stmt_bind_param(
                                        $update,
                                        "si",
                                        $newHash,
                                        $akun["id"]
                                    );

                                    mysqli_stmt_execute($update);
                                    mysqli_stmt_close($update);
                                }
                            }
                        }

                        session_regenerate_id(true);

                        $_SESSION["alumni_login"] = true;
                        $_SESSION["alumni_akun_id"] = (int) $akun["id"];
                        $_SESSION["alumni_id"] = (int) $akun["alumni_id"];
                        $_SESSION["alumni_nama"] = $akun["nama"];

                        header("Location: alumni_dashboard.php");
                        exit;
                    }
                }
            }
        }

    } elseif ($aksi === "register") {

        $nama = preg_replace(
            '/\s+/',
            ' ',
            trim($_POST["nama"] ?? "")
        );

        $email = strtolower(trim($_POST["email"] ?? ""));
        $tahunLulus = trim($_POST["tahun_lulus"] ?? "");
        $password = $_POST["password"] ?? "";
        $konfirmasi = $_POST["konfirmasi_password"] ?? "";

        $mode = "register";

        if (
            $nama === "" ||
            $email === "" ||
            $tahunLulus === "" ||
            $password === "" ||
            $konfirmasi === ""
        ) {
            $error = "Semua kolom wajib diisi.";

        } elseif (mb_strlen($nama, "UTF-8") > 100) {
            $error = "Nama lengkap maksimal 100 karakter.";

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100
        ) {
            $error = "Format email tidak valid atau terlalu panjang.";

        } elseif (
            !preg_match('/^\d{4}$/', $tahunLulus) ||
            (int) $tahunLulus < 1965 ||
            (int) $tahunLulus > (int) date("Y")
        ) {
            $error = "Tahun lulus tidak valid. Silakan periksa kembali.";

        } elseif (strlen($password) < 8) {
            $error = "Password minimal 8 karakter.";

        } elseif (strlen($password) > 72) {
            $error = "Password terlalu panjang. Maksimal 72 byte.";

        } elseif ($password !== $konfirmasi) {
            $error = "Konfirmasi password tidak sama.";

        } else {

            try {
                if (!mysqli_begin_transaction($conn)) {
                    throw new Exception("Pendaftaran belum dapat diproses.");
                }

                // Periksa email yang sudah digunakan.
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id
                     FROM alumni_akun
                     WHERE email = ?
                     LIMIT 1
                     FOR UPDATE"
                );

                if (!$stmt) {
                    throw new Exception("Tidak dapat memeriksa email.");
                }

                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);

                $emailResult = mysqli_stmt_get_result($stmt);
                $emailExists = mysqli_fetch_assoc($emailResult);

                mysqli_stmt_close($stmt);

                if ($emailExists) {
                    throw new Exception(
                        "Email sudah terdaftar. Silakan login atau hubungi admin."
                    );
                }

                // Cocokkan nama dan tahun lulus dengan profil alumni.
                $tahun = (int) $tahunLulus;

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id, nama, tahun_lulus
                     FROM alumni
                     WHERE TRIM(LOWER(nama)) = TRIM(LOWER(?))
                     AND tahun_lulus = ?
                     ORDER BY id ASC
                     FOR UPDATE"
                );

                if (!$stmt) {
                    throw new Exception(
                        "Tidak dapat mencocokkan data alumni."
                    );
                }

                mysqli_stmt_bind_param(
                    $stmt,
                    "si",
                    $nama,
                    $tahun
                );

                mysqli_stmt_execute($stmt);

                $profileResult = mysqli_stmt_get_result($stmt);

                $profiles = [];

                while ($row = mysqli_fetch_assoc($profileResult)) {
                    $profiles[] = $row;
                }

                mysqli_stmt_close($stmt);

                if (count($profiles) === 0) {
                    throw new Exception(
                        "Data alumni tidak ditemukan. Pastikan nama dan tahun lulus sesuai dengan data yang dimasukkan admin sekolah. Jika data belum lengkap, silakan hubungi admin."
                    );
                }

                if (count($profiles) > 1) {
                    throw new Exception(
                        "Ditemukan lebih dari satu data alumni yang cocok. Silakan hubungi admin sekolah untuk pemeriksaan."
                    );
                }

                $alumniId = (int) $profiles[0]["id"];

                // Pastikan profil belum terhubung ke akun lain.
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id
                     FROM alumni_akun
                     WHERE alumni_id = ?
                     LIMIT 1
                     FOR UPDATE"
                );

                if (!$stmt) {
                    throw new Exception(
                        "Tidak dapat memeriksa hubungan akun alumni."
                    );
                }

                mysqli_stmt_bind_param($stmt, "i", $alumniId);
                mysqli_stmt_execute($stmt);

                $linkedResult = mysqli_stmt_get_result($stmt);
                $alreadyLinked = mysqli_fetch_assoc($linkedResult);

                mysqli_stmt_close($stmt);

                if ($alreadyLinked) {
                    throw new Exception(
                        "Profil alumni ini sudah terhubung dengan akun. Jika akun tersebut milik kamu, silakan login atau hubungi admin sekolah."
                    );
                }

                // Hash password sebelum disimpan.
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($passwordHash === false) {
                    throw new Exception(
                        "Password tidak dapat diproses."
                    );
                }

                // Simpan akun dengan status menunggu persetujuan admin.
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO alumni_akun
                        (alumni_id, email, password, status)
                     VALUES (?, ?, ?, 'Menunggu Verifikasi')"
                );

                if (!$stmt) {
                    throw new Exception(
                        "Tidak dapat menyimpan pendaftaran akun."
                    );
                }

                mysqli_stmt_bind_param(
                    $stmt,
                    "iss",
                    $alumniId,
                    $email,
                    $passwordHash
                );

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);

                    throw new Exception(
                        "Pendaftaran gagal disimpan. Silakan coba kembali atau hubungi admin."
                    );
                }

                mysqli_stmt_close($stmt);

                mysqli_commit($conn);

                $success = "Pendaftaran berhasil dikirim! Akun kamu sedang menunggu verifikasi admin. Kamu dapat login setelah akun disetujui.";

                $mode = "login";
                $_POST = [];

                // Perbarui token setelah pendaftaran berhasil.
                $_SESSION["alumni_csrf"] = bin2hex(random_bytes(32));

            } catch (Throwable $ex) {
                mysqli_rollback($conn);

                $error = $ex->getMessage();
                $mode = "register";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ruang Alumni | SMK ISFI Banjarmasin</title>

    <style>
        :root {
            --primary: #347e9d;
            --primary-dark: #245b7a;
            --primary-light: #e9f6fb;
            --text: #28566a;
            --muted: #7b98a8;
            --border: #dcebf1;
            --background: #f1f9fc;
            --white: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            padding: 35px 18px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background:
                radial-gradient(
                    circle at 8% 12%,
                    rgba(85, 168, 197, .14),
                    transparent 28%
                ),
                radial-gradient(
                    circle at 92% 88%,
                    rgba(85, 168, 197, .12),
                    transparent 30%
                ),
                var(--background);
        }

        .login-box {
            width: 100%;
            max-width: 490px;
            padding: 38px 42px 34px;
            background: var(--white);
            border: 1px solid rgba(255, 255, 255, .9);
            border-radius: 25px;
            box-shadow: 0 20px 65px rgba(40, 86, 106, .12);
            position: relative;
            overflow: hidden;
            animation: cardIn .55s ease;
        }

        .login-box::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(
                90deg,
                #347e9d,
                #78c5df,
                #347e9d
            );
        }

        @keyframes cardIn {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            display: block;
            width: 76px;
            height: 76px;
            object-fit: contain;
            margin: 0 auto 15px;
        }

        .heading {
            text-align: center;
            margin-bottom: 25px;
        }

        .title {
            color: var(--primary-dark);
            font-size: 29px;
            font-weight: 700;
            letter-spacing: -.5px;
            margin-bottom: 7px;
        }

        .subtitle {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .alert {
            padding: 13px 15px;
            margin-bottom: 19px;
            border-radius: 12px;
            font-size: 13px;
            line-height: 1.6;
        }

        .error {
            color: #a93636;
            background: #fff1f1;
            border: 1px solid #f6dada;
        }

        .success {
            color: #237343;
            background: #effaf2;
            border: 1px solid #d8efdf;
        }

        .tabs {
            display: flex;
            gap: 5px;
            padding: 5px;
            margin-bottom: 24px;
            background: #eff7fa;
            border: 1px solid #e5f0f4;
            border-radius: 13px;
        }

        .tab {
            flex: 1;
            padding: 12px 10px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: #7893a1;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: .25s;
        }

        .tab:hover {
            color: var(--primary-dark);
        }

        .tab.active {
            color: var(--primary-dark);
            background: var(--white);
            box-shadow: 0 3px 12px rgba(40, 86, 106, .09);
        }

        .form {
            display: none;
        }

        .form.active {
            display: block;
            animation: formIn .3s ease;
        }

        @keyframes formIn {
            from {
                opacity: 0;
                transform: translateY(7px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary-dark);
            font-size: 13px;
            font-weight: 700;
        }

        input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid var(--border);
            border-radius: 11px;
            outline: none;
            background: #fbfdfe;
            color: var(--text);
            font-family: inherit;
            font-size: 14px;
            transition: .25s;
        }

        input:hover {
            border-color: #a9cfdd;
        }

        input:focus {
            border-color: var(--primary);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(52, 126, 157, .10);
        }

        input::placeholder {
            color: #a1b4be;
        }

        .field-note {
            display: block;
            margin-top: 7px;
            color: #8ba1ac;
            font-size: 11px;
            line-height: 1.5;
        }

        .btn {
            width: 100%;
            margin-top: 5px;
            padding: 14px 16px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(
                135deg,
                #438eaa,
                #347e9d
            );
            color: var(--white);
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 7px 17px rgba(52, 126, 157, .18);
            transition: .25s;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(52, 126, 157, .25);
        }

        .btn:active {
            transform: translateY(0);
        }

        .info {
            margin-top: 14px;
            padding: 12px;
            border-radius: 10px;
            background: #f1f8fb;
            color: #718e9d;
            font-size: 11px;
            line-height: 1.6;
            text-align: center;
        }

        .back {
            display: block;
            width: fit-content;
            margin: 24px auto 0;
            color: #64899c;
            font-size: 13px;
            text-decoration: none;
            transition: .2s;
        }

        .back:hover {
            color: var(--primary-dark);
            transform: translateX(-3px);
        }

        @media (max-width: 520px) {
            body {
                padding: 20px 13px;
                align-items: flex-start;
            }

            .login-box {
                margin: auto 0;
                padding: 30px 22px 27px;
                border-radius: 20px;
            }

            .logo {
                width: 68px;
                height: 68px;
            }

            .title {
                font-size: 25px;
            }

            .subtitle {
                font-size: 13px;
            }

            input {
                padding: 13px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>

<div class="login-box">

    <img
        src="assets/images/logo.png"
        alt="Logo SMK ISFI Banjarmasin"
        class="logo"
    >

    <div class="heading">
        <h1 class="title">Ruang Alumni</h1>
        <p class="subtitle">
            Selamat datang di Ruang Alumni<br>
            SMK ISFI Banjarmasin
        </p>
    </div>

    <?php if ($error !== ""): ?>
        <div class="alert error" role="alert">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="alert success" role="status">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <div class="tabs">
        <button
            type="button"
            class="tab <?= $mode === 'login' ? 'active' : '' ?>"
            id="loginTab"
            onclick="showForm('login')"
        >
            Login
        </button>

        <button
            type="button"
            class="tab <?= $mode === 'register' ? 'active' : '' ?>"
            id="registerTab"
            onclick="showForm('register')"
        >
            Daftar Baru
        </button>
    </div>

    <!-- FORM LOGIN -->
    <form
        method="POST"
        class="form <?= $mode === 'login' ? 'active' : '' ?>"
        id="loginForm"
    >
        <input type="hidden" name="aksi" value="login">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION["alumni_csrf"]) ?>"
        >

        <div class="form-group">
            <label for="loginEmail">Email</label>
            <input
                type="email"
                id="loginEmail"
                name="email"
                placeholder="Masukkan email kamu"
                value="<?= $mode === 'login' ? e($_POST["email"] ?? "") : "" ?>"
                maxlength="100"
                autocomplete="email"
                required
            >
        </div>

        <div class="form-group">
            <label for="loginPassword">Password</label>
            <input
                type="password"
                id="loginPassword"
                name="password"
                placeholder="Masukkan password"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit" class="btn">
            Masuk ke Dashboard
        </button>
    </form>

    <!-- FORM REGISTER -->
    <form
        method="POST"
        class="form <?= $mode === 'register' ? 'active' : '' ?>"
        id="registerForm"
    >
        <input type="hidden" name="aksi" value="register">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION["alumni_csrf"]) ?>"
        >

        <div class="form-group">
            <label for="registerNama">Nama Lengkap</label>
            <input
                type="text"
                id="registerNama"
                name="nama"
                placeholder="Masukkan nama sesuai data alumni"
                value="<?= $mode === 'register' ? e($_POST["nama"] ?? "") : "" ?>"
                maxlength="100"
                autocomplete="name"
                required
            >
        </div>

        <div class="form-group">
            <label for="registerTahun">Tahun Lulus</label>
            <input
                type="number"
                id="registerTahun"
                name="tahun_lulus"
                placeholder="Contoh: 2024"
                value="<?= $mode === 'register' ? e($_POST["tahun_lulus"] ?? "") : "" ?>"
                min="1965"
                max="<?= date("Y") ?>"
                step="1"
                inputmode="numeric"
                required
            >
            <small class="field-note">
                Masukkan tahun lulus sesuai dengan data alumni sekolah.
            </small>
        </div>

        <div class="form-group">
            <label for="registerEmail">Email</label>
            <input
                type="email"
                id="registerEmail"
                name="email"
                placeholder="Masukkan email aktif"
                value="<?= $mode === 'register' ? e($_POST["email"] ?? "") : "" ?>"
                maxlength="100"
                autocomplete="email"
                required
            >
        </div>

        <div class="form-group">
            <label for="registerPassword">Password</label>
            <input
                type="password"
                id="registerPassword"
                name="password"
                placeholder="Minimal 8 karakter"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                required
            >
        </div>

        <div class="form-group">
            <label for="confirmPassword">Konfirmasi Password</label>
            <input
                type="password"
                id="confirmPassword"
                name="konfirmasi_password"
                placeholder="Masukkan ulang password"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit" class="btn">
            Daftar Sekarang
        </button>

        <div class="info">
            Setelah mendaftar, akun akan diperiksa oleh admin sekolah.
            Kamu dapat login setelah akun disetujui.
        </div>
    </form>

    <a href="index.php" class="back">
        ← Kembali ke Website Utama
    </a>

</div>

<script>
function showForm(type) {
    const loginForm = document.getElementById("loginForm");
    const registerForm = document.getElementById("registerForm");

    const loginTab = document.getElementById("loginTab");
    const registerTab = document.getElementById("registerTab");

    if (type === "login") {
        loginForm.classList.add("active");
        registerForm.classList.remove("active");

        loginTab.classList.add("active");
        registerTab.classList.remove("active");

        history.replaceState(
            null,
            "",
            "alumni_login.php?mode=login"
        );
    } else {
        loginForm.classList.remove("active");
        registerForm.classList.add("active");

        loginTab.classList.remove("active");
        registerTab.classList.add("active");

        history.replaceState(
            null,
            "",
            "alumni_login.php?mode=register"
        );
    }
}
</script>

</body>
</html>
