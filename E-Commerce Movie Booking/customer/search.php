<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../dbconnect.php'; // this must define $conn (mysqli)

$q = trim($_GET['query'] ?? '');
if ($q === '') { header('Location: index.php'); exit; }

$sql = "SELECT id, title, genre, description, imagePath, release_date
        FROM movies
        WHERE title LIKE CONCAT('%', ?, '%') OR description LIKE CONCAT('%', ?, '%')
        ORDER BY title ASC
        LIMIT 50";

$results = [];
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("ss", $q, $q);
    $stmt->execute();
    $res = $stmt->get_result();
    $results = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
}

/** ---------- Fallback if DB has no rows (optional) ---------- */
if (!$results) {
    $results = [
        [
            'id'=>10,
            'title'=>'Oppenheimer',
            'description'=>'The story of J. Robert Oppenheimer...',
            'poster'=>'https://images4.alphacoders.com/132/thumb-1920-1326785.jpeg'
        ],
        [
            'id'=>11,
            'title'=>'Inside Out 2',
            'description'=>'Return to Riley’s mind...',
            'poster'=>'https://ik.imagekit.io/9ifn2ouyo26/movies/inside-out-2/inside-out-2-poster.jpg'
        ],
    ];
    $results = array_values(array_filter($results, function($m) use ($q) {
        return stripos($m['title'], $q) !== false || stripos($m['description'], $q) !== false;
    }));
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Search: <?= htmlspecialchars($q) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
  <style>
    body{background:#0a0a13;color:#f6f6f6;font-family:'Quicksand',sans-serif;margin:0}
    .wrap{max-width:1100px;margin:28px auto;padding:0 16px}
    .title{font-family:'Montserrat',sans-serif;color:#ffe81f;font-size:1.4rem;margin:12px 0 22px}
    .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:22px}
    .card{background:#171725;border-radius:16px;overflow:hidden;box-shadow:0 4px 18px rgba(34,34,61,.13)}
    .poster{width:100%;height:280px;object-fit:cover;background:#111}
    .info{padding:14px}
    .name{font-weight:800;font-family:'Montserrat';color:#ffe81f}
    .desc{font-size:.98rem;color:#e2e2e2;margin:8px 0 14px}
    .btn{display:inline-block;background:linear-gradient(90deg,#e50914 60%,#ffe81f 100%);color:#19192a;
         padding:10px 14px;border-radius:8px;text-decoration:none;font-weight:900}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="title">Results for “<?= htmlspecialchars($q) ?>”</div>
    <?php if (!$results): ?>
      <p>No movies found.</p>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($results as $m): ?>
          <div class="card">
            <img class="poster" src="<?= htmlspecialchars($m['poster'] ?? '') ?>" alt="">
            <div class="info">
              <div class="name"><?= htmlspecialchars($m['title']) ?></div>
              <div class="desc"><?= htmlspecialchars($m['description'] ?? '') ?></div>
              <!-- booking.php is outside /customer/ -->
              <a class="btn" href="booking.php?movie_id=<?= (int)$m['id'] ?>">Book Now</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
