<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php?next=" . urlencode($_SERVER['REQUEST_URI']));
  exit;
}
