<?php
require '../config.php';
require_admin();
require __DIR__ . '/partials/media.php';
$statuses = ['New', 'Contacted', 'Confirmed', 'Completed', 'Cancelled'];
$error = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $action = (string)($_POST['action'] ?? 'update-status');
  $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
  if (!$id) {
    $error = 'Choose a valid booking.';
  } elseif ($action === 'delete') {
    $q = db()->prepare('SELECT media_path FROM bookings WHERE id=?');
    $q->execute([$id]);
    $booking = $q->fetch();
    if (!$booking) {
      $error = 'That booking could not be found.';
    } else {
      db()->prepare('DELETE FROM bookings WHERE id=?')->execute([$id]);
      admin_remove_media($booking['media_path'], 'bookings');
      header('Location: bookings.php');
      exit;
    }
  } elseif ($action === 'update-status') {
    $status = (string)($_POST['status'] ?? '');
    if (!in_array($status, $statuses, true)) {
      $error = 'Choose a valid booking status.';
    } else {
      $q = db()->prepare('SELECT id FROM bookings WHERE id=?');
      $q->execute([$id]);
      if (!$q->fetchColumn()) {
        $error = 'That booking could not be found.';
      } else {
        $q = db()->prepare('UPDATE bookings SET status=? WHERE id=?');
        $q->execute([$status, $id]);
        header('Location: bookings.php');
        exit;
      }
    }
  } else {
    $error = 'Choose a valid booking action.';
  }
}
$rows=db()->query('SELECT * FROM bookings ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head><?php $admin_title='Bookings'; require __DIR__.'/partials/head.php'; ?></head>
<body class="admin-body">
  <div class="admin-shell">
    <?php $admin_section='bookings'; require __DIR__.'/partials/sidebar.php'; ?>
    <main class="admin-main">
      <div class="admin-wrap">
        <header class="admin-page-header">
          <span class="eyebrow">EVENT REQUESTS</span>
          <h1>Booking inquiries</h1>
        </header>
        <?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
        <section class="admin-card table-scroll">
          <table class="admin-table">
            <thead><tr><th>ID</th><th>Received</th><th>Client / Contact</th><th>Event details</th><th>Services / Notes</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach($rows as $b): ?>
              <tr>
                <td>#<?=e($b['id'])?></td>
                <td><?=e($b['created_at'])?></td>
                <td><b><?=e($b['full_name'])?></b><br><?=e($b['phone'])?><br><?=e($b['email'])?></td>
                <td><?=e($b['event_type'])?><br><?=e($b['event_date']?:'Date not set')?><br><?=e($b['venue'])?><br>Guests: <?=e($b['guest_count']?:'—')?><br>Budget: <?=e($b['budget'])?></td>
                <td>
                  <?=e($b['services'])?><br><?=e($b['message'])?>
                  <?php if(!empty($b['media_path'])): ?><br><video class="booking-attachment-video" controls preload="metadata" src="<?=e(media_url($b['media_path'], '../'))?>"></video><?php endif; ?>
                </td>
                <td>
                  <form method="post">
                    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                    <input type="hidden" name="action" value="update-status">
                    <input type="hidden" name="id" value="<?=$b['id']?>">
                    <select name="status"><?php foreach($statuses as $s): ?><option value="<?=e($s)?>" <?=$b['status']===$s?'selected':''?>><?=e($s)?></option><?php endforeach; ?></select>
                    <button class="small-btn">Save</button>
                  </form>
                </td>
                <td>
                  <form method="post" onsubmit="return confirm('Delete booking #<?=e($b['id'])?>? This cannot be undone.');">
                    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?=e($b['id'])?>">
                    <button class="small-btn danger" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if(!$rows): ?><tr><td colspan="7">No booking inquiries yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </section>
      </div>
    </main>
  </div>
</body>
</html>