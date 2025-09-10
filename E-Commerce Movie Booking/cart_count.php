<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$count = 0;

// Compute count from cart array if present and valid
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
  foreach ($_SESSION['cart'] as $line) {
    $qty = (int)($line['qty'] ?? 1);
    $count += max($qty, 0);
  }
} elseif (isset($_SESSION['cart_count'])) {
  // Only use cached count if cart is empty
  $count = max(0, (int)$_SESSION['cart_count']);
}

header('Content-Type: application/json');
echo json_encode(['count' => $count]);