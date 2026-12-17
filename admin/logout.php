
<?php
session_start();

// Hapus session admin
$_SESSION = [];
session_destroy();

// Redirect ke halaman utama website
header("Location: ../index.php");
exit;
?>
