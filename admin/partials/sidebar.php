<aside class="admin-sidebar">
  <div class="admin-sidebar__brand">
    <a href="index.php" aria-label="Sam Zee administration home">
      <img src="../assets/sam-zee-logo.png" alt="Sam Zee Wedding & Events">
    </a>
    <span>ADMINISTRATION</span>
  </div>
  <nav class="admin-nav" aria-label="Admin navigation">
    <a class="<?=($admin_section ?? '')==='dashboard'?'is-active':''?>" href="index.php" <?=($admin_section ?? '')==='dashboard'?'aria-current="page"':''?>>
      <span class="admin-nav__icon" aria-hidden="true">⌂</span>Dashboard
    </a>
    <a class="<?=($admin_section ?? '')==='portfolio'?'is-active':''?>" href="portfolio.php" <?=($admin_section ?? '')==='portfolio'?'aria-current="page"':''?>>
      <span class="admin-nav__icon" aria-hidden="true">▧</span>Portfolio
    </a>
    <a class="<?=($admin_section ?? '')==='hero'?'is-active':''?>" href="hero.php" <?=($admin_section ?? '')==='hero'?'aria-current="page"':''?>>
      <span class="admin-nav__icon" aria-hidden="true">✦</span>Hero
    </a>
    <a class="<?=($admin_section ?? '')==='bookings'?'is-active':''?>" href="bookings.php" <?=($admin_section ?? '')==='bookings'?'aria-current="page"':''?>>
      <span class="admin-nav__icon" aria-hidden="true">▣</span>Booking
    </a>
    <a class="<?=($admin_section ?? '')==='services'?'is-active':''?>" href="services.php" <?=($admin_section ?? '')==='services'?'aria-current="page"':''?>>
      <span class="admin-nav__icon" aria-hidden="true">◈</span>Services
    </a>
  </nav>
  <div class="admin-sidebar__actions">
    <a class="admin-account-link <?=($admin_section ?? '')==='account'?'is-active':''?>" href="account.php">
      <?php if(!empty($_SESSION['admin_avatar'])): ?>
        <img src="<?=e(media_url($_SESSION['admin_avatar'], '../'))?>" alt="">
      <?php else: ?>
        <span class="admin-account-link__initial" aria-hidden="true"><?=e(strtoupper(substr($_SESSION['admin_name']??'A',0,1)))?></span>
      <?php endif; ?>
      <span class="admin-account-link__name"><?=e($_SESSION['admin_name']??'Admin')?><small>Account settings</small></span>
    </a>
    <a href="../index.php" target="_blank" rel="noopener noreferrer">View website <span aria-hidden="true">↗</span></a>
    <a href="logout.php">Log out <span aria-hidden="true">→</span></a>
  </div>
</aside>
