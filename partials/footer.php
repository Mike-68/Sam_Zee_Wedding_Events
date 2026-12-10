<footer class="footer">
  <div class="container footer-grid">
    <div>
      <a class="brand footer-brand" href="index.php"><img class="brand-logo" src="assets/sam-zee-logo.png" alt="Sam Zee Wedding & Events"></a>
      <p>Professional entertainment and event services shaped around your occasion.</p>
    </div>
    <div>
      <h4>Explore</h4>
      <a href="about.php">About us</a>
      <a href="dj-services.php">DJ services</a>
      <a href="event-services.php">Event services</a>
      <a href="portfolio.php">Portfolio</a>
    </div>
    <div>
      <h4>Contact</h4>
      <a href="tel:0911122654">0911 122 654</a>
      <a href="tel:0969000006">0969 000 006</a>
      <a href="mailto:samuelzekariyas3@gmail.com">samuelzekariyas3@gmail.com</a>
      <span>Bole, Addis Ababa, Ethiopia</span>
    </div>
    <div>
      <h4>Follow</h4>
      <a target="_blank" rel="noopener noreferrer" href="<?=e(setting('instagram','https://instagram.com/dj_sam_zee_wedding_events'))?>">Instagram</a>
      <a target="_blank" rel="noopener noreferrer" href="<?=e(setting('tiktok','https://tiktok.com/@djsamzee16'))?>">TikTok</a>
      <a target="_blank" rel="noopener noreferrer" href="<?=e(setting('telegram','https://t.me/Dj_sam_16'))?>">Telegram</a>
      <a href="admin/login.php">Admin</a>
    </div>
  </div>
  <div class="container copyright">© <?=date('Y')?> Sam Zee Wedding & Events. All rights reserved.</div>
</footer>
<nav class="contact-widget" aria-label="Quick contact">
  <a class="contact-widget__button contact-widget__button--call" href="tel:+251911122654" aria-label="Call Sam Zee">
    <span class="contact-widget__icon" aria-hidden="true">☎</span><span>Call</span>
  </a>
  <a class="contact-widget__button contact-widget__button--whatsapp" href="https://wa.me/251911122654" target="_blank" rel="noopener noreferrer" aria-label="Message Sam Zee on WhatsApp">
    <span class="contact-widget__icon" aria-hidden="true">
      <svg class="contact-widget__whatsapp-logo" viewBox="0 0 24 24" focusable="false">
        <path d="M12 3.25a8.75 8.75 0 0 0-7.5 13.27L3.25 21l4.61-1.2A8.75 8.75 0 1 0 12 3.25Z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
        <path d="M8.15 7.4c-.2-.45-.4-.46-.65-.47h-.56c-.2 0-.5.08-.76.37-.27.3-1 1-1 2.43s1.03 2.82 1.18 3.02c.14.2 2 3.2 4.93 4.35 2.44.96 2.94.77 3.47.72.53-.05 1.7-.7 1.94-1.37.24-.67.24-1.24.17-1.36-.07-.12-.27-.2-.57-.35-.29-.15-1.7-.84-1.96-.94-.27-.1-.46-.15-.66.15-.2.3-.75.94-.92 1.13-.17.2-.34.22-.63.07-.3-.15-1.24-.46-2.36-1.46-.87-.77-1.46-1.72-1.63-2.01-.17-.3-.02-.45.13-.6.13-.13.3-.34.44-.5.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.65-1.57-.9-2.16Z" fill="currentColor"/>
      </svg>
    </span><span>WhatsApp</span>
  </a>
  <a class="contact-widget__button contact-widget__button--telegram" href="<?=e(setting('telegram','https://t.me/Dj_sam_16'))?>" target="_blank" rel="noopener noreferrer" aria-label="Message Sam Zee on Telegram">
    <span class="contact-widget__icon" aria-hidden="true">➤</span><span>Telegram</span>
  </a>
</nav>
<script src="assets/site.js"></script>
<script src="assets/upload-progress.js?v=<?=filemtime(__DIR__ . '/../assets/upload-progress.js')?>"></script>
