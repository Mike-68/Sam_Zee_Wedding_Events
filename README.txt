SAM ZEE WEDDING & EVENTS — PHP + MYSQL WEBSITE

INCLUDED
- Public pages: Home, About, DJ Services, Event Services, Portfolio, Booking, Contact
- Supplied Sam Zee logo used across the public site (assets/sam-zee-logo.png)
- Cropped transparent favicon derived from the logo for public and admin pages
- Homepage hero-slide CRUD with image/video backgrounds and rotating slides
- Homepage service-card CRUD with image/video media, backed by MySQL
- DJ and Event Services card media management from Admin > Services
- Experience section portrait upload and removal from Admin > Services
- Floating Call, WhatsApp and Telegram contact buttons on public pages
- Reserved video space beside the About page company overview
- Responsive layout and basic SEO metadata
- Booking inquiry form saved to MySQL
- Branded admin sidebar, dashboard, booking status management and portfolio CRUD
- Admin avatar and recovery email profile, authenticated password changes, and expiring reset links
- Dashboard website visits count public visitor sessions (one per browser session)
- Image upload validation and optimization (JPG/PNG/WEBP, max 5MB; resized to 2560px maximum dimension and recompressed); hero, service, portfolio and booking videos accept MP4/MOV/WEBM up to 100MB and are re-encoded with FFmpeg. If Apple Positional Audio (apple_apac) cannot be decoded, the video is optimized without audio and the uploader is notified.
- Google Maps embed centered on Bole, Addis Ababa
- CSRF protection and password hashing

REQUIREMENTS
- PHP 8.0+ (PDO MySQL, fileinfo, GD; FFmpeg required for video uploads)
- MySQL 5.7+ / MariaDB
- Apache (XAMPP, WAMP, LAMP or hosting)

LOCAL INSTALL (XAMPP)
1. Copy folder sam_zee_wedding_events into htdocs.
2. Start Apache and MySQL.
3. Open phpMyAdmin and import database.sql.
4. For an existing database, run `php migrations/upgrade_admin_content.php` once from the project folder.
   The migration is safe to rerun and adds the hero, service-media, portfolio-video, booking-video, profile and reset-token schema.
5. Edit config.php if your MySQL username/password differs.
   Ensure GD is enabled for the web server's PHP runtime (in XAMPP, uncomment `extension=gd` in `php.ini` and restart Apache).
6. Visit http://localhost/sam_zee_wedding_events/setup_admin.php ONCE.
7. Log in at http://localhost/sam_zee_wedding_events/admin/login.php
   Username: admin
   Password: ChangeMe_123!
8. Immediately delete setup_admin.php from the project/server.
9. Open Admin > Account to set an avatar, recovery email and a new password.
10. Manage homepage hero slides, homepage service cards, DJ/Event card media and the experience portrait from Admin > Services.

LIVE HOSTING
- Upload files to your domain's document root.
- Create a MySQL database and user in hosting control panel.
- Import database.sql (if the host does not allow CREATE DATABASE, remove the first two lines and select your database first).
- Update DB_HOST, DB_NAME, DB_USER and DB_PASS in config.php.
- For an existing database, run `php migrations/upgrade_admin_content.php` from the project folder.
- Set `SAM_ZEE_SITE_URL` to the canonical site base URL and `SAM_ZEE_MAIL_FROM` to a verified sender address.
- Set a recovery email under Admin > Account. Password recovery uses PHP `mail()` and will not send until the host's mail transport is configured.
- Ensure uploads/ is writable by PHP (typically 755 or 775 depending on host).
- Configure PHP `upload_max_filesize=100M`, `post_max_size=120M`, `max_input_time=300` and `max_execution_time=300`, then restart PHP/Apache. Install FFmpeg with H.264/AAC and VP9/Opus encoders for video uploads; if it is not on the web server's PATH, set `SAM_ZEE_FFMPEG` to its executable path. Videos with unsupported Apple Positional Audio are still accepted, but their audio is removed during optimization.
- Enable HTTPS and keep PHP updated.
- Delete setup_admin.php after creating the first administrator.
- Back up database and uploaded images regularly.

VERCEL DEPLOYMENT
- Vercel runs the application in a PHP/Apache container. The database must be hosted separately and reachable from Vercel.
- Create a public Vercel Blob store and connect it to the project. Enable the read-write token for PHP uploads.
- Add these values as Vercel Secret environment variables for Production and Preview:
  DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSL_CA (when required),
  SAM_ZEE_SITE_URL, SAM_ZEE_MAIL_FROM, SAM_ZEE_STORAGE=blob,
  SAM_ZEE_SETUP_TOKEN, SAM_ZEE_ADMIN_USERNAME, SAM_ZEE_ADMIN_PASSWORD,
  and BLOB_READ_WRITE_TOKEN.
- Run the migration once through the protected setup route, or from a local CLI connected to the hosted database.
- Deploy with `npx vercel@latest` and select the Container framework when prompted.
- Visit `/setup_admin.php?token=<SAM_ZEE_SETUP_TOKEN>` once, then remove the setup token and password variables and redeploy.
- Keep database and Blob credentials out of source control. Never commit `.env` files.
- Vercel's container filesystem is ephemeral. Uploaded media is stored in Vercel Blob; local `uploads/` storage is for development only.

IMPORTANT SECURITY / PRODUCTION NOTES
- This is a starter production-oriented implementation, but before public launch:
  * Change the default admin password and configure a verified recovery email plus working mail delivery.
  * Add rate limiting / CAPTCHA to public booking submissions to reduce spam.
  * Configure transactional email or SMTP notifications if the business wants booking alerts.
  * Confirm exact map pin/address; current map is a general Bole-area map.
  * Replace external demo hero background with licensed client photography.
  * Configure correct SITE_URL and add sitemap.xml / robots.txt for the final domain.
- Booking submissions are stored in the database. The form does not automatically send email.
- A submitted inquiry is not an automatically confirmed reservation.
- Password reset tokens are single-use, expire after one hour, and are stored hashed in the database.
