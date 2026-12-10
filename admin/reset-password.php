<?php
require '../config.php';
if (is_admin()) {
    header('Location: index.php');
    exit;
}

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$tokenValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
$error = '';
$success = false;
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!$tokenValid) {
        $error = 'This reset link is invalid or has expired. Request a new one.';
    } elseif (strlen($password) < 12) {
        $error = 'Choose a new password with at least 12 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The new password and confirmation do not match.';
    } else {
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT admin_id FROM admin_password_resets WHERE token_hash=? AND expires_at>NOW() FOR UPDATE');
            $q->execute([hash('sha256', $token)]);
            $reset = $q->fetch();
            if (!$reset) {
                $pdo->rollBack();
                $tokenValid = false;
                $error = 'This reset link is invalid or has expired. Request a new one.';
            } else {
                $pdo->prepare('UPDATE admins SET password_hash=? WHERE id=?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$reset['admin_id']]);
                $pdo->prepare('DELETE FROM admin_password_resets WHERE admin_id=?')->execute([(int)$reset['admin_id']]);
                $pdo->commit();
                $success = true;
            }
        } catch (PDOException $saveError) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $saveError;
        }
    }
} elseif ($tokenValid) {
    $q = $pdo->prepare('SELECT id FROM admin_password_resets WHERE token_hash=? AND expires_at>NOW()');
    $q->execute([hash('sha256', $token)]);
    $tokenValid = (bool)$q->fetchColumn();
}
?>
<!doctype html>
<html lang="en">
<head>
  <?php $admin_title='Reset Password'; require __DIR__.'/partials/head.php'; ?>
  <meta name="referrer" content="no-referrer">
</head>
<body class="admin-body admin-login-body">
  <main class="login-box">
    <a class="admin-login-brand" href="../index.php">
      <img src="../assets/sam-zee-logo.png" alt="Sam Zee Wedding & Events">
      <span>ADMIN<small>RESET PASSWORD</small></span>
    </a>
    <h2 style="font-family:'Cormorant Garamond',Georgia,serif;margin-top:30px">Choose a new password</h2>
    <?php if($success): ?>
      <div class="notice success">Your password has been reset. You can now sign in.</div>
      <p><a class="btn btn-gold full" href="login.php">Go to sign in</a></p>
    <?php elseif(!$tokenValid): ?>
      <div class="notice error"><?=e($error ?: 'This reset link is invalid or has expired. Request a new one.')?></div>
      <p><a class="text-link" href="forgot-password.php">Request another reset link</a></p>
    <?php else: ?>
      <?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
        <input type="hidden" name="token" value="<?=e($token)?>">
        <label>New password<input required type="password" name="password" minlength="12" autocomplete="new-password"></label>
        <label>Confirm new password<input required type="password" name="confirm_password" minlength="12" autocomplete="new-password"></label>
        <button class="btn btn-gold full">Reset password</button>
      </form>
    <?php endif; ?>
  </main>
</body>
</html>
