<?php
session_start();
header('Content-Type: application/json');
if (isset($_SESSION['confirmation_code'])) {
    echo json_encode(['code' => $_SESSION['confirmation_code']]);
    unset($_SESSION['confirmation_code']);
} else {
    echo json_encode(['code' => null]);
}