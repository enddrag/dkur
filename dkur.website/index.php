<?
session_start();
if (!empty($_SESSION['id']))header("location: main.php");
else header("location: signin.php");
exit();
?>