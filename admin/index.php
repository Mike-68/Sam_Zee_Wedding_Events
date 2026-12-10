<?php
require '../config.php';
require_admin();
$counts=db()->query("SELECT COUNT(*) total, SUM(status='New') new_count, SUM(status='Confirmed') confirmed_count FROM bookings")->fetch();
$portfolio_count=db()->query('SELECT COUNT(*) FROM portfolio')->fetchColumn();
$bookings=db()->query('SELECT * FROM bookings ORDER BY created_at DESC LIMIT 8')->fetchAll();
$website_visits=setting('website_visits','0');
?>
<!doctype html>
<html lang="en">
<head><?php $admin_title='Dashboard'; require __DIR__.'/partials/head.php'; ?></head>
<body class="admin-body">
  <div class="admin-shell">
    <?php $admin_section='dashboard'; require __DIR__.'/partials/sidebar.php'; ?>
    <main class="admin-main">
      <div class="admin-wrap">
        <header class="admin-page-header">
          <span class="eyebrow">SAM ZEE WEDDING & EVENTS</span>
          <h1>Dashboard</h1>
          <span class="admin-page-header__welcome">Welcome, <?=e($_SESSION['admin_name'])?></span>
        </header>
        <div class="dash-stats admin-dashboard-stats">
          <div><strong><?=e($counts['total']??0)?></strong><span>Total inquiries</span></div>
          <div><strong><?=e($counts['new_count']??0)?></strong><span>New inquiries</span></div>
          <div><strong><?=e($counts['confirmed_count']??0)?></strong><span>Confirmed events</span></div>
          <div><strong><?=e($portfolio_count)?></strong><span>Portfolio items</span></div>
          <div><strong><?=e($website_visits)?></strong><span>Website visits</span></div>
        </div>
        <section class="admin-card">
          <div class="admin-top">
            <h2>Recent booking inquiries</h2>
            <a class="small-btn" href="bookings.php">Manage all bookings →</a>
          </div>
          <div class="table-scroll">
            <table class="admin-table">
              <thead><tr><th>Client</th><th>Event</th><th>Date</th><th>Phone</th><th>Status</th></tr></thead>
              <tbody>
              <?php foreach($bookings as $b): ?>
                <tr><td><?=e($b['full_name'])?></td><td><?=e($b['event_type'])?></td><td><?=e($b['event_date']?:'Not set')?></td><td><?=e($b['phone'])?></td><td><?=e($b['status'])?></td></tr>
              <?php endforeach; ?>
              <?php if(!$bookings): ?><tr><td colspan="5">No inquiries received yet.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
        <section class="admin-card">
          <h2>Portfolio management</h2>
          <p class="muted">Add event photos, update descriptions, select featured projects and remove old items.</p>
          <a class="btn btn-gold" href="portfolio.php">Manage portfolio</a>
        </section>
      </div>
    </main>
  </div>
</body>
</html>