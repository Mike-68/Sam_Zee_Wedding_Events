<?php
require 'config.php';

$cats = db()->query('SELECT DISTINCT category FROM portfolio ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$filter = trim($_GET['category'] ?? '');
if ($filter) {
    $q = db()->prepare('SELECT * FROM portfolio WHERE category=? ORDER BY created_at DESC');
    $q->execute([$filter]);
    $items = $q->fetchAll();
} else {
    $items = db()->query('SELECT * FROM portfolio ORDER BY featured DESC,created_at DESC')->fetchAll();
}
$page_title = 'Portfolio';
?>
<!doctype html>
<html lang="en">
<head><?php include 'partials/head.php'; ?></head>
<body>
<?php include 'partials/nav.php'; ?>
<section class="page-hero page-hero--portfolio">
  <div class="container">
    <span class="eyebrow">A LOOK AT OUR WORK</span>
    <h1>Moments & <em>Memories</em></h1>
    <p>Explore selected event projects and creative presentations from Sam Zee.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="filters">
      <a class="<?=!$filter?'active':''?>" href="portfolio.php">All</a>
      <?php foreach($cats as $category): ?><a class="<?=$filter===$category?'active':''?>" href="?category=<?=urlencode($category)?>"><?=e($category)?></a><?php endforeach; ?>
    </div>
    <div class="gallery-grid">
      <?php foreach($items as $item): ?>
        <article class="gallery-item">
          <?php if(($item['media_type']??'image')==='video'): ?>
            <video controls playsinline preload="metadata" aria-label="<?=e($item['title'])?> video" src="<?=e(media_url($item['image']))?>"></video>
          <?php else: ?>
            <img src="<?=e(media_url($item['image']))?>" alt="<?=e($item['title'])?>">
          <?php endif; ?>
          <div>
            <small><?=e($item['category'])?></small>
            <h3><?=e($item['title'])?></h3>
            <p><?=e($item['description'])?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if(!$items): ?>
      <div class="empty-state"><h3>Gallery coming soon</h3><p>New event highlights will appear here. Get in touch to discuss your plans.</p></div>
    <?php endif; ?>
  </div>
</section>
<?php include 'partials/footer.php'; ?>
</body>
</html>
