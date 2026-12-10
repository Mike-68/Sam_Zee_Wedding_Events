<?php
$page_title = 'About';
$meta_description = 'Learn about Samuel Zekariyas and Sam Zee Wedding & Events, with over 10 years of event and entertainment experience.';
require 'config.php';
?>
<!doctype html>
<html lang="en">
<head><?php include 'partials/head.php'; ?></head>
<body>
<?php include 'partials/nav.php'; ?>
<section class="page-hero page-hero--about">
  <div class="container">
    <span class="eyebrow">THE STORY BEHIND THE EXPERIENCE</span>
    <h1>About <em>Sam Zee</em></h1>
    <p>Creative event experiences, built on professionalism and more than a decade of experience.</p>
  </div>
</section>
<section class="section">
  <div class="container two-col">
    <div>
      <span class="eyebrow">COMPANY OVERVIEW</span>
      <h2>Every occasion deserves its own atmosphere.</h2>
      <p>Samuel Zekariyas, operating under the brand Sam Zee Wedding & Events, is an entertainment and event services business based in Bole, Addis Ababa, Ethiopia.</p>
      <p>We provide professional DJ services, event decoration, sound system services, stage and lighting support, wedding and birthday entertainment, corporate event services, and radio- and media-related activities.</p>
      <p>Our approach combines creative presentation, dependable coordination and quality service delivery for individuals, families, companies, institutions and event partners.</p>
    </div>
    <div class="about-media">
      <div class="about-video-placeholder" role="img" aria-label="Company overview video will be added here">
        <span class="about-video-play" aria-hidden="true">▶</span>
        <strong>Company overview video</strong>
        <span>Video will be added here</span>
      </div>
      <div class="stat-panel">
        <div><strong>10+</strong><span>Years of industry experience</span></div>
        <div><strong>ADDIS</strong><span>Based in Bole, Ethiopia</span></div>
        <div><strong>360°</strong><span>Event and entertainment support</span></div>
      </div>
    </div>
  </div>
</section>
<section class="dark-band">
  <div class="container two-col">
    <div>
      <span class="eyebrow">FOUNDER & OWNER</span>
      <h2>Samuel Zekariyas</h2>
      <p>Samuel is an entrepreneur and entertainment professional with more than 10 years of experience across DJ services, event decoration, entertainment coordination, sound systems, stage and lighting arrangements, and radio-related activities.</p>
      <p>He leads the business, oversees service delivery, maintains client relationships and guides the development of the Sam Zee brand.</p>
    </div>
    <div>
      <span class="eyebrow">OUR VISION</span>
      <h2>To become a trusted name in Ethiopia.</h2>
      <p>Recognized for creativity, quality, professionalism and customer satisfaction.</p>
      <span class="eyebrow">OUR MISSION</span>
      <p>To deliver professional, creative and reliable event services that meet client expectations and create memorable experiences.</p>
    </div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">WHAT GUIDES US</span>
      <h2>Our core values</h2>
    </div>
    <div class="value-grid">
      <?php foreach ([
          'Professionalism' => 'Maintaining high standards in every service.',
          'Creativity' => 'Developing unique and attractive event concepts.',
          'Quality' => 'Delivering services that meet agreed expectations.',
          'Reliability' => 'Honouring commitments and coordinating responsibly.',
          'Customer satisfaction' => 'Making client needs and expectations a priority.',
          'Integrity & innovation' => 'Building trust and continuously improving our solutions.',
      ] as $key => $value): ?>
        <article class="value-card">
          <h3><?=e($key)?></h3>
          <p><?=e($value)?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include 'partials/footer.php'; ?>
</body>
</html>
