<?php

session_start();

require_once __DIR__ . '/../config/database.php';

$error = "";

/* =========================================================
   PROSES LOGIN
========================================================= */

if (isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = "Username dan password wajib diisi!";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM admin WHERE username = ? LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $username
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        $admin = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        /* =================================================
           CEK USERNAME & PASSWORD
        ================================================= */

        if ($admin) {

            /*
             * Saat ini sistem menggunakan password
             * yang tersimpan langsung di database.
             */

            if ($password === $admin['password']) {

                $_SESSION['admin'] = $admin['username'];

                header("Location: dashboard.php");
                exit;

            } else {

                $error = "Password salah!";

            }

        } else {

            $error = "Username tidak ditemukan!";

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

    <title>Login Admin - SMK ISFI</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {

            font-family: Arial, sans-serif;

            min-height: 100vh;

            display: flex;

            justify-content: center;

            align-items: center;

            background: #eaf8fd;

        }

        .login-box {

            width: 380px;

            padding: 35px;

            background: white;

            border-radius: 18px;

            box-shadow:
                0 10px 30px
                rgba(40, 86, 106, 0.15);

        }

        .login-box h1 {

            text-align: center;

            color: #28566a;

            margin-bottom: 8px;

        }

        .login-box p {

            text-align: center;

            color: #71838b;

            margin-bottom: 28px;

            font-size: 14px;

        }

        label {

            display: block;

            margin-bottom: 7px;

            color: #28566a;

            font-weight: bold;

            font-size: 14px;

        }

        input {

            width: 100%;

            padding: 12px;

            margin-bottom: 18px;

            border: 1px solid #cfe3ea;

            border-radius: 8px;

            outline: none;

            font-size: 14px;

        }

        input:focus {

            border-color: #5da9c6;

            box-shadow:
                0 0 0 3px
                rgba(93, 169, 198, 0.12);

        }

        button {

            width: 100%;

            padding: 13px;

            border: none;

            border-radius: 8px;

            background: #5da9c6;

            color: white;

            font-weight: bold;

            cursor: pointer;

            font-size: 15px;

            transition: 0.25s ease;

        }

        button:hover {

            background: #28566a;

            transform: translateY(-1px);

        }

        .error {

            background: #ffe5e5;

            color: #c0392b;

            padding: 10px;

            border-radius: 7px;

            margin-bottom: 18px;

            text-align: center;

            font-size: 13px;

        }

        @media (max-width: 450px) {

            .login-box {

                width: calc(100% - 30px);

                padding: 25px;

            }

        }

    </style>

</head>

<body>

    <div class="login-box">

        <h1>
            SMK ISFI
        </h1>

        <p>
            Login Admin Website
        </p>


        <?php if ($error !== ""): ?>

            <div class="error">

                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>

            </div>

        <?php endif; ?>


        <form method="POST">

            <label>
                Username
            </label>

            <input
                type="text"
                name="username"
                placeholder="Masukkan username"
                autocomplete="username"
                required
            >


            <label>
                Password
            </label>

            <input
                type="password"
                name="password"
                placeholder="Masukkan password"
                autocomplete="current-password"
                required
            >


            <button
                type="submit"
                name="login"
            >
                Login
            </button>

        </form>

    </div>

</body>

</html>