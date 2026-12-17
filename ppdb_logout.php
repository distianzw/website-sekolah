<?php
session_start();
unset($_SESSION['ppdb_id'], $_SESSION['ppdb_nama'], $_SESSION['ppdb_email'], $_SESSION['ppdb_nisn']);
header('Location: ppdb_login.php');
exit;
