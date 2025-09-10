<?php
session_start();
require_once __DIR__ . '/../dbconnect.php';
require_once __DIR__ . '/admin_log_check.php';

$id = (int)($_GET['id'] ?? 0);
$err=""; $ok="";
$user = ["name"=>"","email"=>"","role"=>"staff","is_active"=>1];

if ($id){
  $st=$conn->prepare("SELECT id,name,email,role,is_active FROM users WHERE id=?");
  $st->bind_param("i",$id); $st->execute();
  if ($tmp=$st->get_result()->fetch_assoc()) $user=$tmp; else $id=0;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (isset($_POST['delete']) && $id){
    $st=$conn->prepare("DELETE FROM users WHERE id=?"); $st->bind_param("i",$id);
    if($st->execute()){ header("Location: admin_users.php?msg=deleted"); exit; } else $err="Delete failed.";
  } else {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'staff';
    $active = isset($_POST['is_active']) ? 1 : 0;
    $pwd = $_POST['password'] ?? '';

    if($name==='' || $email==='') $err="Name and email are required.";
    if(!$err){
      if($id){
        if($pwd!==''){
          $hash = password_hash($pwd, PASSWORD_BCRYPT);
          $st=$conn->prepare("UPDATE users SET name=?, email=?, role=?, is_active=?, password_hash=? WHERE id=?");
          $st->bind_param("sssisi",$name,$email,$role,$active,$hash,$id);
        } else {
          $st=$conn->prepare("UPDATE users SET name=?, email=?, role=?, is_active=? WHERE id=?");
          $st->bind_param("sssii",$name,$email,$role,$active,$id);
        }
        $ok=$st->execute()?"Updated.":"Update failed.";
      } else {
        if($pwd===''){ $err="Password is required for new user."; }
        else {
          $hash = password_hash($pwd, PASSWORD_BCRYPT);
          $st=$conn->prepare("INSERT INTO users (name,email,role,is_active,password_hash,created_at) VALUES (?,?,?,?,?,NOW())");
          $st->bind_param("sssis",$name,$email,$role,$active,$hash);
          if($st->execute()){ header("Location: admin_users.php?msg=added"); exit; } else $err="Insert failed.";
        }
      }
    }
    if($id){ $st=$conn->prepare("SELECT id,name,email,role,is_active FROM users WHERE id=?"); $st->bind_param("i",$id); $st->execute(); $user=$st->get_result()->fetch_assoc() ?: $user; }
    else { $user = ["name"=>$name,"email"=>$email,"role"=>$role,"is_active"=>$active]; }
  }
}
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $id ? 'Edit' : 'Add' ?> User · Admin</title>
<link rel="stylesheet" href="/style.css">
<link href="https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css" rel="stylesheet">
<style>
  #sidebar{position:fixed;left:0;top:0;bottom:0;width:220px;background:#11151b;border-right:1px solid #222;padding:18px 16px}
  #content{margin-left:220px}
  nav{height:64px;display:flex;align-items:center;gap:14px;padding:0 18px;border-bottom:1px solid #222;background:#0f141a}
  .wrap{max-width:900px;margin:110px auto 40px;padding:0 18px}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  label{color:#9aa4af;font-size:13px;margin-bottom:6px;display:block}
  input,select{background:#0f141a;color:#e6edf3;border:1px solid #222;border-radius:10px;padding:10px;width:100%}
  .row{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
  .btn{border:1px solid #2b74ff;color:#e6edf3;border-radius:999px;padding:10px 16px;display:inline-block}
  .danger{border-color:#ff6b6b}
  .muted{color:#9aa4af;font-size:12px}
</style>
</head><body>
<section id="sidebar">
  <a class="brand" href="../main.php" style="display:flex;gap:10px;color:#fff"><img src="../image/logo.png" style="width:32px;height:32px">CINEVERSE</a>
  <ul class="side-menu top">
    <li><a href="admin_dashboard.php"><i class='bx bxs-dashboard'></i><span class="text">Dashboard</span></a></li>
    <li class="active"><a href="admin_users.php"><i class='bx bxs-group'></i><span class="text">Users</span></a></li>
  </ul>
  <ul class="side-menu"><li><a class="logout" href="../logout.php"><i class='bx bxs-log-out-circle'></i><span class="text">Logout</span></a></li></ul>
</section>

<section id="content">
  <nav><i class='bx bx-menu'></i><h3 style="margin:0"><?= $id ? 'Edit User' : 'Add User' ?></h3></nav>
  <main class="wrap">
    <?php if($err): ?><div style="color:#ff6b6b;margin:10px 0"><?=$err?></div><?php endif; ?>
    <?php if($ok):  ?><div style="color:#66d9a3;margin:10px 0"><?=$ok?></div><?php endif; ?>

    <form method="post">
      <div class="grid">
        <div><label>Name</label><input name="name" value="<?= htmlspecialchars($user['name']) ?>" required></div>
        <div><label>Email</label><input name="email" type="email" value="<?= htmlspecialchars($user['email']) ?>" required></div>
        <div>
          <label>Role</label>
          <select name="role">
            <?php foreach(['admin','staff','customer'] as $r): ?>
              <option value="<?= $r ?>" <?= ($user['role']===$r)?'selected':''; ?>><?= ucfirst($r) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div><label>Status</label><br><input type="checkbox" name="is_active" <?= !empty($user['is_active'])?'checked':''; ?>> Active</div>
        <div style="grid-column:1/-1">
          <label>Password <?= $id ? '<span class="muted">(leave blank to keep current)</span>' : '' ?></label>
          <input name="password" type="password" <?= $id ? '' : 'required' ?>>
        </div>
      </div>
      <div class="row">
        <button class="btn" type="submit">Save</button>
        <a class="btn" href="admin_users.php">Back</a>
        <?php if($id): ?><button class="btn danger" name="delete" value="1" onclick="return confirm('Delete user?')">Delete</button><?php endif; ?>
      </div>
    </form>
  </main>
</section>

<script>
const menuBar=document.querySelector('#content nav .bx.bx-menu');
const sidebar=document.getElementById('sidebar');
menuBar.addEventListener('click',()=>sidebar.classList.toggle('hide'));
if(window.innerWidth<768) sidebar.classList.add('hide');
</script>
</body></html>
