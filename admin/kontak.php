<?php
include "../config/database.php";

/* TAMBAH DATA */
if (isset($_POST['tambah'])) {

    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $instagram = mysqli_real_escape_string($conn, $_POST['instagram']);
    $whatsapp = mysqli_real_escape_string($conn, $_POST['whatsapp']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $maps = mysqli_real_escape_string($conn, $_POST['maps']);

    mysqli_query($conn, "INSERT INTO kontak
        (email, instagram, whatsapp, alamat, maps)
        VALUES
        ('$email', '$instagram', '$whatsapp', '$alamat', '$maps')");

    header("Location: kontak.php");
    exit;
}


/* HAPUS DATA */
if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    mysqli_query($conn, "DELETE FROM kontak WHERE id = $id");

    header("Location: kontak.php");
    exit;
}


/* EDIT DATA */
if (isset($_POST['edit'])) {

    $id = (int) $_POST['id'];

    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $instagram = mysqli_real_escape_string($conn, $_POST['instagram']);
    $whatsapp = mysqli_real_escape_string($conn, $_POST['whatsapp']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $maps = mysqli_real_escape_string($conn, $_POST['maps']);

    mysqli_query($conn, "UPDATE kontak SET
        email = '$email',
        instagram = '$instagram',
        whatsapp = '$whatsapp',
        alamat = '$alamat',
        maps = '$maps'
        WHERE id = $id");

    header("Location: kontak.php");
    exit;
}


/* AMBIL DATA */
$query = mysqli_query($conn, "SELECT * FROM kontak ORDER BY id DESC");

$data_edit = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $hasil = mysqli_query(
        $conn,
        "SELECT * FROM kontak WHERE id = $id"
    );

    $data_edit = mysqli_fetch_assoc($hasil);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Kontak</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #eefaff;
            color: #28566a;
            padding: 40px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            margin-bottom: 25px;
        }

        .form-box {
            background: white;
            padding: 25px;
            border-radius: 18px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(40, 86, 106, .08);
        }

        .form-box h2 {
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #c9e4ed;
            border-radius: 8px;
            font-size: 14px;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

        button {
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            background: #5da9c6;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .batal {
            background: #999;
            text-decoration: none;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            margin-left: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
        }

        th,
        td {
            padding: 15px;
            border-bottom: 1px solid #e5f1f5;
            text-align: left;
        }

        th {
            background: #28566a;
            color: white;
        }

        .aksi a {
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 6px;
            color: white;
            font-size: 13px;
        }

        .edit {
            background: #5da9c6;
        }

        .hapus {
            background: #d96b6b;
        }

    </style>
</head>

<body>

<div class="container">

    <h1>Kelola Kontak Sekolah</h1>


    <!-- FORM -->
    <div class="form-box">

        <h2>
            <?php echo $data_edit ? "Edit Kontak" : "Tambah Kontak"; ?>
        </h2>

        <form method="POST">

            <?php if ($data_edit): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo $data_edit['id']; ?>"
                >

            <?php endif; ?>


            <div class="form-group">
                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    required
                    value="<?php echo htmlspecialchars($data_edit['email'] ?? ''); ?>"
                >
            </div>


            <div class="form-group">
                <label>Instagram</label>

                <input
                    type="text"
                    name="instagram"
                    value="<?php echo htmlspecialchars($data_edit['instagram'] ?? ''); ?>"
                >
            </div>


            <div class="form-group">
                <label>WhatsApp</label>

                <input
                    type="text"
                    name="whatsapp"
                    value="<?php echo htmlspecialchars($data_edit['whatsapp'] ?? ''); ?>"
                >
            </div>


            <div class="form-group">
                <label>Alamat</label>

                <textarea
                    name="alamat"
                ><?php echo htmlspecialchars($data_edit['alamat'] ?? ''); ?></textarea>
            </div>


            <div class="form-group">
                <label>Link Google Maps</label>

                <input
                    type="text"
                    name="maps"
                    value="<?php echo htmlspecialchars($data_edit['maps'] ?? ''); ?>"
                >
            </div>


            <?php if ($data_edit): ?>

                <button type="submit" name="edit">
                    Simpan Perubahan
                </button>

                <a href="kontak.php" class="batal">
                    Batal
                </a>

            <?php else: ?>

                <button type="submit" name="tambah">
                    Tambah Kontak
                </button>

            <?php endif; ?>

        </form>

    </div>


    <!-- DATA KONTAK -->
    <table>

        <tr>
            <th>Email</th>
            <th>Instagram</th>
            <th>WhatsApp</th>
            <th>Alamat</th>
            <th>Aksi</th>
        </tr>

        <?php while ($kontak = mysqli_fetch_assoc($query)): ?>

        <tr>

            <td>
                <?php echo htmlspecialchars($kontak['email']); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($kontak['instagram']); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($kontak['whatsapp']); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($kontak['alamat']); ?>
            </td>

            <td class="aksi">

                <a
                    class="edit"
                    href="kontak.php?edit=<?php echo $kontak['id']; ?>"
                >
                    Edit
                </a>

                <a
                    class="hapus"
                    href="kontak.php?hapus=<?php echo $kontak['id']; ?>"
                    onclick="return confirm('Hapus data kontak ini?')"
                >
                    Hapus
                </a>

            </td>

        </tr>

        <?php endwhile; ?>

    </table>

</div>

</body>
</html>