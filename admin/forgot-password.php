<?php
require '../config.php';
if (is_admin()) {
    header('Location: index.php');
    exit;
}

$error = '';
$notice = '';
$mailConfigured = MAIL_FROM_ADDRESS !== '' && filter_var(MAIL_FROM_ADDRESS, FILTER_VALIDATE_EMAIL) && function_exists('mail');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$mailConfigured) {
        $error = 'Password recovery email is not configured yet. Ask the administrator to configure mail delivery.';
    } else {
        $notice = 'If the username and recovery email match an account, a reset link will be sent. If no email arrives, contact the site administrator.';
        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['recovery_email'] ?? ''));
        if ($username !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pdo = db();
            $q = $pdo->prepare('SELECT id,recovery_email FROM admins WHERE username=? AND recovery_email=?');
            $q->execute([$username, $email]);
            $admin = $q->fetch();
            if ($admin) {
                $recent = $pdo->prepare('SELECT COUNT(*) FROM admin_password_resets WHERE admin_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 60 SECOND)');
                $recent->execute([(int)$admin['id']]);
                if (!(int)$recent->fetchColumn()) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $pdo->beginTransaction();
                    try {
                        $pdo->prepare('DELETE FROM admin_password_resets WHERE admin_id=?')->execute([(int)$admin['id']]);
                        $pdo->prepare('INSERT INTO admin_password_resets (admin_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))')
                            ->execute([(int)$admin['id'], $tokenHash]);
                        $pdo->commit();
                    } catch (PDOException $saveError) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        throw $saveError;
                    }

                    $resetUrl = SITE_URL . '/admin/reset-password.php?token=' . rawurlencode($token);
                    $subject = 'Reset your Sam Zee admin password';
                    $body = "A password reset was requested for your Sam Zee admin account.\n\n"
                        . "Use this one-time link within one hour:\n" . $resetUrl . "\n\n"
                        . "If you did not request this, you can ignore this message.";
                    $headers = [
                        'From: ' . SITE_NAME . ' <' . MAIL_FROM_ADDRESS . '>',
                        'Content-Type: text/plain; charset=UTF-8',
                    ];
                    if (!mail($admin['recovery_email'], $subject, $body, implode("\r\n", $headers))) {
                        $pdo->prepare('DELETE FROM admin_password_resets WHERE admin_id=?')->execute([(int)$admin['id']]);
                        error_log('Unable to deliver an administrator password reset email.');
                        $error = 'The reset email could not be sent. Ask the administrator to check the mail configuration.';
                    }
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <?php $admin_title='Forgot Password'; require __DIR__.'/partials/head.php'; ?>
  <meta name="referrer" content="no-referrer">
</head>
<body class="admin-body admin-login-body">
  <main class="login-box">
    <a class="admin-login-brand" href="../index.php">
      <img src="../assets/sam-zee-logo.png" alt="Sam Zee Wedding & Events">
      <span>ADMIN<small>ACCOUNT RECOVERY</small></span>
    </a>
    <h2 style="font-family:'Cormorant Garamond',Georgia,serif;margin-top:30px">Forgot password?</h2>
    <p class="muted">Enter your username and saved recovery email to request a reset link.</p>
    <?php if(!$mailConfigured && !$error): ?><div class="notice error">Password-reset email delivery is not configured yet.</div><?php endif; ?>
    <?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
    <?php if($notice): ?><div class="notice success"><?=e($notice)?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <label>Username<input required name="username" autocomplete="username"></label>
      <label>Recovery email<input required type="email" name="recovery_email" autocomplete="email"></label>
      <button class="btn btn-gold full">Send reset link</button>
    </form>
    <p><a class="text-link" href="login.php">← Back to sign in</a></p>
  </main>
</body>
</html>
