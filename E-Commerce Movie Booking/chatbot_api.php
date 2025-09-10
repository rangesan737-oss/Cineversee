<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

require __DIR__ . '/includes/db.php';

$user_id = $_SESSION['user_id'] ?? null;
$name = $_SESSION['user_name'] ?? 'there';
$q = strtolower(trim($_POST['q'] ?? ''));

// Helper: simple responses
function say($text){ echo json_encode(['answer'=>$text]); exit; }

// 1) Loyalty queries
if (preg_match('/(point|loyalty|reward)/', $q)) {
  if (!$user_id) say("You’re not logged in. Please login to see your points.");
  $stmt = $pdo->prepare("SELECT points FROM users WHERE id=?");
  $stmt->execute([$user_id]);
  $points = (int)$stmt->fetchColumn();
  say("You currently have **{$points} points**.\n\nEarn points with every booking. You can also redeem 100 points for a 5% discount (see Rewards page).");
}

// 2) Showtimes / today (demo: pull next 8 movies)
if (preg_match('/(showing|today|now showing|showtime|schedule)/', $q)) {
  $stmt = $pdo->query("SELECT id,title,poster FROM movies ORDER BY id DESC LIMIT 8");
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if (!$rows) say("I don't have showtimes right now, but you can browse all movies on the Movies page.");
  $lines = array_map(fn($r)=>"• {$r['title']} — book: booking.php?movie_id={$r['id']}", $rows);
  say("Here’s what’s playing:\n".implode("\n",$lines));
}

// 3) Ratings help
if (preg_match('/(rate|rating|feedback|review)/', $q)) {
  say("To rate a movie: go to **History** after your purchase and click **Rate this movie**.\nYou can give 1–5 stars and leave feedback. Your rating updates the movie’s average.");
}

// 4) Refund / help (demo)
if (preg_match('/(refund|cancel)/', $q)) {
  say("For refunds/cancellations, contact support via **Contact** page within 24 hours of booking. Policies may vary by theater.");
}

// 5) Greetings / default
if (preg_match('/(hello|hi|help|hey)/', $q)) {
  say("Hi $name! Ask me about **points**, **what’s showing**, **how to rate**, or **contact support**.");
}

// Fallback
say("I’m still learning 🤖. Try asking:\n• “How many points do I have?”\n• “What’s showing today?”\n• “How to rate a movie?”");
