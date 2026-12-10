<?php
require 'config.php';
$items=db()->query("SELECT * FROM portfolio ORDER BY featured DESC, created_at DESC LIMIT 6")->fetchAll();
$heroSlides=db()->query('SELECT * FROM hero_slides WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
$services=db()->query('SELECT * FROM services WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
$experiencePortrait=setting('experience_portrait', 'assets/djsamzee.jpg');
require_once __DIR__.'/partials/service-media.php';
?>
<!doctype html><html lang="en"><head><?php include 'partials/head.php'; ?></head><body>
<?php include 'partials/nav.php'; ?>
<section class="hero" id="hero" data-hero-slider>
<?php foreach($heroSlides as $i=>$slide): ?>
  <article class="hero-slider__slide<?=$i===0?' is-active':''?>" data-hero-slide aria-hidden="<?=$i===0?'false':'true'?>">
    <?php if($slide['media_type']==='video'): ?>
      <video class="hero-slider__media" src="<?=e(media_url($slide['media_path']))?>" <?=$i===0?'autoplay':''?> muted playsinline loop preload="metadata" aria-hidden="true"></video>
    <?php else: ?>
      <img class="hero-slider__media" src="<?=e(media_url($slide['media_path']))?>" alt="">
    <?php endif; ?>
    <div class="hero-shade"></div>
    <div class="container hero-content">
      <span class="eyebrow"><?=e($slide['eyebrow'])?></span>
      <h1><?=e($slide['title'])?><br><em><?=e($slide['highlight'])?></em></h1>
      <p><?=e($slide['description'])?></p>
      <div class="actions">
        <a class="btn btn-gold" href="<?=e($slide['primary_url'])?>"><?=e($slide['primary_label'])?></a>
        <?php if($slide['secondary_label']): ?><a class="btn btn-outline-light" href="<?=e($slide['secondary_url'])?>"><?=e($slide['secondary_label'])?></a><?php endif; ?>
      </div>
      <div class="hero-proof"><b><?=e($slide['proof_value'])?></b><span><?=e($slide['proof_label'])?></span></div>
    </div>
  </article>
<?php endforeach; ?>
<?php if(count($heroSlides)>1): ?>
  <div class="hero-slider__controls" data-hero-controls aria-label="Hero slideshow controls">
    <button type="button" data-hero-prev aria-label="Previous hero slide">‹</button>
    <div class="hero-slider__dots">
      <?php foreach($heroSlides as $i=>$slide): ?><button class="hero-slider__dot" type="button" data-hero-to="<?=$i?>" aria-label="Show hero slide <?=$i+1?>" aria-current="<?=$i===0?'true':'false'?>"></button><?php endforeach; ?>
    </div>
    <button type="button" data-hero-next aria-label="Next hero slide">›</button>
  </div>
<?php endif; ?>
</section>
<section class="section" id="services"><div class="container"><div class="section-head"><span class="eyebrow">WHAT WE DO</span><h2>One team. Every detail.</h2><p>Bring the key elements of your event together with one experienced team.</p></div><div class="service-grid">
<?php foreach($services as $service): ?>
<article class="service-card">
  <?php render_service_card_media($service,$service['title']); ?>
  <div class="service-card__body">
    <div class="service-icon"><?=e($service['icon'])?></div>
    <h3><?=e($service['title'])?></h3>
    <p><?=e($service['description'])?></p>
    <a class="service-card__link" href="<?=e($service['target_url'])?>">Explore service →</a>
  </div>
</article>
<?php endforeach; ?>
<?php if(!$services): ?><p class="muted">Our services are being updated. Please check back soon.</p><?php endif; ?>
</div></div></section>
<section class="dark-band"><div class="container band-inner experience-band-inner">
  <div>
    <span class="eyebrow">EXPERIENCE YOU CAN COUNT ON</span>
    <h2>More than an event service.<br><em>We're part of your moment.</em></h2>
    <p>Led by founder Samuel Zekariyas, Sam Zee Wedding & Events brings over a decade of experience across DJ entertainment, event presentation, sound, stage and media-related work.</p>
    <a class="btn btn-gold" href="about.php">Meet Sam Zee</a>
  </div>
  <figure class="experience-portrait">
    <?php if($experiencePortrait): ?>
      <img src="<?=e(media_url($experiencePortrait))?>" alt="Sam Zee portrait" loading="lazy">
    <?php else: ?>
      <div class="experience-portrait__empty" role="img" aria-label="Portrait photo space"><span>Portrait photo</span></div>
    <?php endif; ?>
  </figure>
</div></section>
<section class="section">
  <div class="container">
    <div class="section-head row-head">
      <div><span class="eyebrow">SELECTED MOMENTS</span><h2>Our portfolio</h2></div>
      <a class="text-link" href="portfolio.php">View all work →</a>
    </div>
    <div class="gallery-grid">
      <?php foreach($items as $it): ?>
        <a class="gallery-item" href="portfolio.php">
          <?php if(($it['media_type']??'image')==='video'): ?>
            <video autoplay muted loop playsinline preload="metadata" aria-label="<?=e($it['title'])?> video" src="<?=e(media_url($it['image']))?>"></video>
          <?php else: ?>
            <img src="<?=e(media_url($it['image']))?>" alt="<?=e($it['title'])?>">
          <?php endif; ?>
          <div><small><?=e($it['category'])?></small><h3><?=e($it['title'])?></h3></div>
        </a>
      <?php endforeach; ?>
      <?php if(!$items): ?><p class="muted">Our event gallery is being prepared. Contact us to discuss your event.</p><?php endif; ?>
    </div>
  </div>
</section>
<section class="cta"><div class="container"><span class="eyebrow">YOUR DATE. YOUR VISION. OUR EXPERIENCE.</span><h2>Let's create something memorable.</h2><a class="btn btn-dark" href="booking.php">Request a Booking</a></div></section>
<?php include 'partials/footer.php'; ?></body></html>