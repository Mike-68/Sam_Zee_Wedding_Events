<?php
$page_title = 'Event Services';
require 'config.php';
require_once __DIR__ . '/partials/service-media.php';
$serviceCards = require __DIR__ . '/partials/service-cards.php';
$mediaRows = db()->query("SELECT card_key,media_type,media_path FROM service_page_media WHERE page_key='event'")->fetchAll();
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
<section class="page-hero page-hero--event">
  <div class="container">
    <span class="eyebrow">THOUGHTFUL DETAILS. STRONG IMPACT.</span>
    <h1>Event <em>Services</em></h1>
    <p>Event presentation and technical support coordinated around your venue, theme and requirements.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="service-grid">
      <?php foreach ($serviceCards['event'] as $card): ?>
        <article class="service-card"<?=$card['id'] ?? '' ? ' id="' . e($card['id']) . '"' : ''?>>
          <?php render_service_card_media($serviceMedia[$card['key']] ?? null, $card['title']); ?>
          <div class="service-card__body">
            <div class="service-icon"><?=e($card['icon'])?></div>
            <h3><?=e($card['title'])?></h3>
            <p><?=e($card['description'])?></p>
            <ul><?php foreach ($card['features'] as $feature): ?><li><?=e($feature)?></li><?php endforeach; ?></ul>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="dark-band">
  <div class="container band-inner">
    <div><span class="eyebrow">PERSONAL · SOCIAL · ORGANIZATIONAL</span><h2>One event, a coordinated experience.</h2></div>
    <p>We support weddings and engagements, birthdays and anniversaries, corporate events, private functions, and radio- or media-related activities.</p>
    <a class="btn btn-gold" href="booking.php">Discuss Your Event</a>
  </div>
</section>
<?php include 'partials/footer.php'; ?>
</body>
</html>
