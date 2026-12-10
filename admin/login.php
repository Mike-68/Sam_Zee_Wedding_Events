<?php
require '../config.php';
if(is_admin()){header('Location: index.php');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $q=db()->prepare('SELECT * FROM admins WHERE username=?');
  $q->execute([trim($_POST['username']??'')]);
  $a=$q->fetch();
  if($a&&password_verify($_POST['password']??'',$a['password_hash'])){
    session_regenerate_id(true);
    $_SESSION['admin_id']=$a['id'];
    $_SESSION['admin_name']=$a['username'];
    $_SESSION['admin_avatar']=$a['avatar_path']??'';
    header('Location: index.php');
    exit;
  }
  $err='Incorrect username or password.';
}
?>
<!doctype html>
<html lang="en">
<head><?php $admin_title='Admin Login'; require __DIR__.'/partials/head.php'; ?></head>
<body class="admin-body admin-login-body">
  <form class="login-box" method="post">
    <a class="admin-login-brand" href="../index.php">
      <img src="../assets/sam-zee-logo.png" alt="Sam Zee Wedding & Events">
      <span>ADMIN<small>MANAGEMENT PORTAL</small></span>
    </a>
    <h2 style="font-family:'Cormorant Garamond',Georgia,serif;margin-top:30px">Admin sign in</h2>
    <p class="muted">Manage inquiries and portfolio content.</p>
    <?php if($err): ?><div class="notice error"><?=e($err)?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <label>Username<input required name="username" autocomplete="username"></label>
    <label>Password<input required type="password" name="password" autocomplete="current-password"></label>
    <button class="btn btn-gold full">Sign in</button>
    <p><a class="text-link" href="forgot-password.php">Forgot password?</a></p>
    <p><a class="text-link" href="../index.php">← Back to website</a></p>
  </form>
</body>
</html>