<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>AI Chat Bot | CineVerse</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
  <style>
    :root{--bg:#0a0a13;--panel:#161622;--muted:#b0b0b0;--text:#f6f6f6;--primary:#e50914;--accent:#ffe81f}
    body{margin:0;background:var(--bg);color:var(--text);font-family:'Quicksand',sans-serif}
    .wrap{max-width:960px;margin:0 auto;padding:18px}
    h1{font-family:'Montserrat',sans-serif;color:var(--accent);font-size:1.6rem}
    .chat{background:var(--panel);border-radius:16px;min-height:60vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 4px 18px rgba(34,34,61,.13)}
    .msgs{flex:1;overflow:auto;padding:16px}
    .msg{max-width:72%;margin:8px 0;padding:12px 14px;border-radius:12px;line-height:1.35}
    .bot{background:#19192a}
    .me{background:#22223b;margin-left:auto}
    .meta{font-size:.8rem;color:var(--muted);margin-top:6px}
    .composer{display:flex;gap:8px;padding:12px;background:#141425;border-top:1px solid #232336}
    .composer input{flex:1;padding:12px;border-radius:10px;border:1px solid #232336;background:#19192a;color:#fff}
    .composer button{background:linear-gradient(90deg,#e50914 60%,#ffe81f 100%);border:0;border-radius:10px;padding:12px 16px;font-weight:900;cursor:pointer}
  </style>
</head>
<body>
  <div class="wrap">
    <h1>AI Chat Bot</h1>
    <div class="chat">
      <div id="msgs" class="msgs">
        <div class="msg bot">
          Hi<?= isset($_SESSION['user_name']) ? ', '.htmlspecialchars($_SESSION['user_name']).'!' : '!' ?> I’m CineBot. Ask me about showtimes, loyalty points, bookings, or refunds.
          <div class="meta">Tip: “How many points do I have?” · “What’s showing today?” · “How to rate a movie?”</div>
        </div>
      </div>
      <form id="composer" class="composer" action="chatbot_api.php" method="post">
        <input id="q" name="q" placeholder="Type your message..." required autocomplete="off">
        <button type="submit">Send</button>
      </form>
    </div>
  </div>
  <script>
    const form = document.getElementById('composer');
    const input = document.getElementById('q');
    const msgs = document.getElementById('msgs');

    function addBubble(text, who='me'){
      const div = document.createElement('div');
      div.className = 'msg ' + (who==='me'?'me':'bot');
      div.innerHTML = text.replace(/\n/g,'<br>');
      msgs.appendChild(div);
      msgs.scrollTop = msgs.scrollHeight;
    }

    form.addEventListener('submit', async (e)=>{
      e.preventDefault();
      const q = input.value.trim();
      if(!q) return;
      addBubble(q,'me');
      input.value = '';
      const fd = new FormData(); fd.append('q', q);
      const res = await fetch('chatbot_api.php', { method:'POST', body: fd });
      const data = await res.json();
      addBubble(data.answer || 'Sorry, I had trouble answering that.','bot');
    });
  </script>
</body>
</html>
