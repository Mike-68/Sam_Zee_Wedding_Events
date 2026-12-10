<?php
require '../config.php';
require_admin();
require __DIR__ . '/partials/media.php';

$pdo = db();
$q = $pdo->prepare('SELECT * FROM admins WHERE id=?');
$q->execute([(int)$_SESSION['admin_id']]);
$admin = $q->fetch();
if (!$admin) {
    http_response_code(403);
    exit('The administrator account could not be found.');
}

$error = '';
$profileEmail = (string)($admin['recovery_email'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        $recoveryEmail = trim((string)($_POST['recovery_email'] ?? ''));
        $profileEmail = $recoveryEmail;
        $currentPassword = (string)($_POST['current_password'] ?? '');
        if (!password_verify($currentPassword, $admin['password_hash'])) {
            $error = 'Enter your current password to save account changes.';
        } elseif ($recoveryEmail !== '' && (!filter_var($recoveryEmail, FILTER_VALIDATE_EMAIL) || strlen($recoveryEmail) > 190)) {
            $error = 'Enter a valid recovery email address, up to 190 characters.';
        } elseif (!empty($_FILES['avatar']['name']) && !empty($_POST['remove_avatar'])) {
            $error = 'Choose either a new avatar or remove the current avatar, not both.';
        } else {
            $avatarPath = $admin['avatar_path'] ?? '';
            $newAvatar = null;
            if (!empty($_FILES['avatar']['name'])) {
                try {
                    $newAvatar = admin_store_media(
                        $_FILES['avatar'],
                        'admin-avatar',
                        ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'],
                        5 * 1024 * 1024
                    );
                    $avatarPath = $newAvatar;
                } catch (RuntimeException $uploadError) {
                    $error = $uploadError->getMessage();
                }
            } elseif (!empty($_POST['remove_avatar'])) {
                $avatarPath = '';
            }

            if (!$error) {
                try {
                    $pdo->prepare('UPDATE admins SET recovery_email=?,avatar_path=? WHERE id=?')
                        ->execute([$recoveryEmail !== '' ? $recoveryEmail : null, $avatarPath !== '' ? $avatarPath : null, (int)$admin['id']]);
                } catch (PDOException $saveError) {
                    if ($newAvatar) {
                        admin_remove_media($newAvatar, 'admin-avatar');
                    }
                    throw $saveError;
                }
                if (($newAvatar || !empty($_POST['remove_avatar'])) && !empty($admin['avatar_path'])) {
                    admin_remove_media($admin['avatar_path'], 'admin-avatar');
                }
                $_SESSION['admin_avatar'] = $avatarPath;
                header('Location: account.php?saved=profile');
                exit;
            }
        }
    } elseif ($action === 'password') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        if (!password_verify($currentPassword, $admin['password_hash'])) {
            $error = 'Your current password is incorrect.';
        } elseif (strlen($newPassword) < 12) {
            $error = 'Choose a new password with at least 12 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'The new password and confirmation do not match.';
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE admins SET password_hash=? WHERE id=?')
                    ->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$admin['id']]);
                $pdo->prepare('DELETE FROM admin_password_resets WHERE admin_id=?')->execute([(int)$admin['id']]);
                $pdo->commit();
            } catch (PDOException $saveError) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $saveError;
            }
            session_regenerate_id(true);
            header('Location: account.php?saved=password');
            exit;
        }
    }

    $q->execute([(int)$_SESSION['admin_id']]);
    $admin = $q->fetch();
}

$saved = $_GET['saved'] ?? '';
?>
<!doctype html>
<html lang="en">
<head><?php $admin_title='Account'; require __DIR__.'/partials/head.php'; ?></head>
<body class="admin-body">
  <div class="admin-shell">
    <?php $admin_section='account'; require __DIR__.'/partials/sidebar.php'; ?>
    <main class="admin-main">
      <div class="admin-wrap">
        <header class="admin-page-header">
          <span class="eyebrow">SECURITY & PROFILE</span>
          <h1>Account settings</h1>
          <p class="muted">Update your account avatar, recovery email and password.</p>
        </header>
        <?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
        <?php if($saved==='profile'): ?><div class="notice success">Your profile settings were saved.</div><?php endif; ?>
        <?php if($saved==='password'): ?><div class="notice success">Your password was changed and outstanding reset links were invalidated.</div><?php endif; ?>
        <section class="admin-card">
          <h2>Profile and recovery email</h2>
          <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="profile">
            <div class="admin-profile-avatar">
              <?php if(!empty($admin['avatar_path'])): ?>
                <img src="<?=e(media_url($admin['avatar_path'], '../'))?>" alt="Current admin avatar">
              <?php else: ?>
                <span aria-hidden="true"><?=e(strtoupper(substr($admin['username'],0,1)))?></span>
              <?php endif; ?>
            </div>
            <div class="admin-profile-fields">
              <label>Recovery email<input type="email" name="recovery_email" maxlength="190" value="<?=e($profileEmail)?>" autocomplete="email" placeholder="name@example.com"></label>
              <small>Password-reset links will be sent to this address once mail delivery is configured.</small>
            </div>
            <label class="wide">Avatar photo (JPG, PNG or WEBP; max 5 MB)<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label>
            <?php if(!empty($admin['avatar_path'])): ?><label class="wide"><span><input type="checkbox" name="remove_avatar" value="1"> Remove current avatar</span></label><?php endif; ?>
            <label class="wide">Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
            <div class="wide admin-actions"><button class="btn btn-gold">Save profile</button></div>
          </form>
        </section>
        <section class="admin-card">
          <h2>Change password</h2>
          <form class="admin-form" method="post">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="password">
            <label>Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
            <label>New password<input required type="password" name="new_password" minlength="12" autocomplete="new-password"></label>
            <label>Confirm new password<input required type="password" name="confirm_password" minlength="12" autocomplete="new-password"></label>
            <div class="wide admin-actions"><button class="btn btn-gold">Change password</button></div>
          </form>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
