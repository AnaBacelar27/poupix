<?php
session_start();

if (!isset($_SESSION['idtbUsuario'])) {
    header("Location: login.php");
    exit;
}
?>