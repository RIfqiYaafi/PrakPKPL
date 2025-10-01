<?php
session_start();

// Jika user belum login, redirect ke login.html
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
?>