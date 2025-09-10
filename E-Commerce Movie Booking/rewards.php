<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . '/includes/db.php';
if (empty($_SESSION['user_id'])) { header('Location: main.php'); exit; }
$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT points FROM users WHERE id=?");
$stmt->execute([$user_id]);
$points = (int)$stmt->fetchColumn();

$info = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['redeem'])) {
  // Example policy: 100 points => one 5% coupon
  if ($points < 100) { $info = 'Not enough points to redeem. Need at least 100.'; }
  else {
    // Deduct 100, generate coupon
    $pdo->beginTransaction();
    try {
      $pdo->prepare("UPDATE users SET points = points - 100 WHERE id=?")->execute([$user_id]);
      $code = 'CINE'.strtoupper(bin2hex(random_bytes(3)));
      $pdo->prepare("INSERT INTO coupons(code,discount_percent,user_id) VALUES(?,?,?)")
          ->execute([$code, 5, $user_id]);
      $pdo->commit();
      $points -= 100;
      $info = "Redeemed! Your 5% coupon code is: $code. Apply at checkout (enter code).";
      $_SESSION['coupon_code'] = $code; // convenience
    } catch(Exception $e){
      $pdo->rollBack();
      $info = 'Could not redeem right now. Please try again.';
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Rewards | CineVerse</title>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
  <style>
    body{background:#0a0a13;color:#f6f6f6;font-family:'Quicksand',sans-serif;margin:0}
    .wrap{max-width:780px;margin:28px auto;padding:0 16px}
    h1{font-family:'Montserrat',sans-serif;color:#ffe81f}
    .card{background:#171725;border-radius:16px;padding:18px;box-shadow:0 4px 18px rgba(34,34,61,.13)}
    .ok{background:#0b5;color:#fff;padding:10px;border-radius:8px;margin-bottom:12px}
    button{background:linear-gradient(90deg,#e50914 60%,#ffe81f 100%);border:0;border-radius:10px;padding:12px 14px;font-weight:900;cursor:pointer}
  </style>
</head>
<body>
  <div class="wrap">
    <h1>Loyalty & Rewards</h1>
    <?php if ($info): ?><div class="ok"><?= htmlspecialchars($info) ?></div><?php endif; ?>
    <div class="card">
      <p><strong>Your Points:</strong> <?= (int)$points ?></p>
      <p>Redeem <strong>100 points</strong> for a <strong>5% off coupon</strong>.</p>
      <form method="post">
        <button name="redeem" value="1" type="submit">Redeem 100 Points</button>
      </form>
    </div>
  </div>
</body>
</html>
