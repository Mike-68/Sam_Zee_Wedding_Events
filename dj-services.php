<?php
$page_title = 'DJ Services';
require 'config.php';
require_once __DIR__ . '/partials/service-media.php';
$serviceCards = require __DIR__ . '/partials/service-cards.php';
$mediaRows = db()->query("SELECT card_key,media_type,media_path FROM service_page_media WHERE page_key='dj'")->fetchAll();
$serviceMedia = [];
foreach ($mediaRows as $mediaRow) {
    $serviceMedia[$mediaRow['card_key']] = $mediaRow;
}
?>
<!doctype html>
<html lang="en">
<head><?php include 'partials/head.php'; ?></head>
<body>
<?php include 'partials/nav.php'; ?>
<section class="page-hero page-hero--dj">
  <div class="container">
    <span class="eyebrow">MUSIC THAT MOVES THE MOMENT</span>
    <h1>Professional <em>DJ Services</em></h1>
    <p>Music and entertainment tailored to your audience, occasion and event programme.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Set the right tone for your event.</h2>
      <p>From meaningful wedding moments to lively celebrations, we coordinate music around the flow of your occasion.</p>
    </div>
    <div class="service-grid">
      <?php foreach ($serviceCards['dj'] as $card): ?>
        <article class="service-card">
          <?php render_service_card_media($serviceMedia[$card['key']] ?? null, $card['title']); ?>
          <div class="service-card__body">
            <div class="service-icon"><?=e($card['icon'])?></div>
            <h3><?=e($card['title'])?></h3>
            <p><?=e($card['description'])?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="center mt"><a class="btn btn-gold" href="booking.php?service=DJ%20Services">Request DJ Service</a></div>
  </div>
</section>
<?php include 'partials/footer.php'; ?>
</body>
</html>
