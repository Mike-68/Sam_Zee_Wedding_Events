<?php
require '../config.php';
require_admin();
require __DIR__ . '/partials/media.php';

$pdo = db();
$error = '';
$pageCards = require __DIR__ . '/../partials/service-cards.php';
$empty = [
    'title' => '',
    'description' => '',
    'icon' => '✦',
    'target_url' => 'booking.php',
    'sort_order' => 0,
    'is_active' => 1,
    'media_type' => '',
    'media_path' => '',
];
$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM services WHERE id=?');
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $q = $pdo->prepare('SELECT media_path FROM services WHERE id=?');
        $q->execute([$id]);
        $existing = $q->fetch();
        if (!$existing) {
            $error = 'That service could not be found.';
        } else {
            $pdo->prepare('DELETE FROM services WHERE id=?')->execute([$id]);
            admin_remove_media($existing['media_path'], 'services');
            header('Location: services.php');
            exit;
        }
    } elseif ($action === 'save') {
        $q = $pdo->prepare('SELECT * FROM services WHERE id=?');
        $q->execute([$id]);
        $existing = $id ? ($q->fetch() ?: null) : null;
        $edit = $existing;
        $form = array_merge($empty, $existing ?: [], $_POST);
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $icon = trim((string)($_POST['icon'] ?? ''));
        $targetUrl = (string)($_POST['target_url'] ?? '');
        $sortOrder = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $mediaType = (string)($_POST['media_type'] ?? '');
        $hasUpload = !empty($_FILES['media']['name']);
        $removeMedia = isset($_POST['remove_media']);
        $allowedUrls = ['dj-services.php', 'event-services.php', 'event-services.php#sound', 'booking.php'];

        if ($title === '' || $description === '' || $icon === '') {
            $error = 'Enter a service title, description and icon.';
        } elseif (strlen($icon) > 64) {
            $error = 'The icon field must be 16 characters or fewer.';
        } elseif (!in_array($targetUrl, $allowedUrls, true)) {
            $error = 'Choose a supported service destination.';
        } elseif ($sortOrder === false) {
            $error = 'Display order must be a whole number.';
        } elseif ($mediaType !== '' && !in_array($mediaType, ['image', 'video'], true)) {
            $error = 'Choose an image or video media type.';
        }

        $newMediaPath = null;
        $audioRemoved = false;
        $mediaPath = $existing['media_path'] ?? null;
        $savedMediaType = $existing['media_type'] ?? null;
        if (!$error && $hasUpload) {
            if (!in_array($mediaType, ['image', 'video'], true)) {
                $error = 'Choose whether the service media is an image or video.';
            } else {
                try {
                    $mimeTypes = $mediaType === 'video'
                        ? ['video/mp4' => 'mp4', 'video/quicktime' => 'mp4', 'video/webm' => 'webm']
                        : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $newMediaPath = admin_store_media(
                        $_FILES['media'],
                        'services',
                        $mimeTypes,
                        $mediaType === 'video' ? admin_video_max_bytes() : 5 * 1024 * 1024,
                        $audioRemoved
                    );
                    $mediaPath = $newMediaPath;
                    $savedMediaType = $mediaType;
                } catch (RuntimeException $uploadError) {
                    $error = $uploadError->getMessage();
                }
            }
        } elseif (!$error && $removeMedia) {
            $mediaPath = null;
            $savedMediaType = null;
        } elseif (!$error && $existing && $mediaPath && $mediaType !== $savedMediaType) {
            $error = 'Upload a replacement file when changing the media type.';
        }

        if (!$error) {
            try {
                $values = [$title, $description, $icon, $targetUrl, $sortOrder, $isActive, $savedMediaType, $mediaPath];
                if ($existing) {
                    $values[] = $id;
                    $pdo->prepare('UPDATE services SET title=?,description=?,icon=?,target_url=?,sort_order=?,is_active=?,media_type=?,media_path=? WHERE id=?')->execute($values);
                } else {
                    $pdo->prepare('INSERT INTO services (title,description,icon,target_url,sort_order,is_active,media_type,media_path) VALUES (?,?,?,?,?,?,?,?)')->execute($values);
                }
            } catch (PDOException $saveError) {
                if ($newMediaPath) {
                    admin_remove_media($newMediaPath, 'services');
                }
                throw $saveError;
            }

            if ($existing && !empty($existing['media_path']) && $existing['media_path'] !== $mediaPath) {
                admin_remove_media($existing['media_path'], 'services');
            }
            admin_set_audio_removed_notice($audioRemoved);
            header('Location: services.php');
            exit;
        }
    } elseif ($action === 'save-page-media') {
        $pageKey = (string)($_POST['page_key'] ?? '');
        $cardKey = (string)($_POST['card_key'] ?? '');
        $mediaType = (string)($_POST['media_type'] ?? '');
        $hasUpload = !empty($_FILES['media']['name']);
        $audioRemoved = false;
        $removeMedia = isset($_POST['remove_media']);
        $cardKeys = array_column($pageCards[$pageKey] ?? [], 'key');

        if (!in_array($pageKey, ['dj', 'event'], true) || !in_array($cardKey, $cardKeys, true)) {
            $error = 'Choose a valid DJ or Event service card.';
        } elseif (!$hasUpload && !$removeMedia) {
            $error = 'Choose an image or video to upload, or select the removal option.';
        } elseif ($hasUpload && !in_array($mediaType, ['image', 'video'], true)) {
            $error = 'Choose whether the service media is an image or video.';
        } else {
            $q = $pdo->prepare('SELECT media_type,media_path FROM service_page_media WHERE page_key=? AND card_key=?');
            $q->execute([$pageKey, $cardKey]);
            $existing = $q->fetch() ?: null;
            if ($hasUpload) {
                try {
                    $mimeTypes = $mediaType === 'video'
                        ? ['video/mp4' => 'mp4', 'video/quicktime' => 'mp4', 'video/webm' => 'webm']
                        : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $newMediaPath = admin_store_media(
                        $_FILES['media'],
                        'service-pages',
                        $mimeTypes,
                        $mediaType === 'video' ? admin_video_max_bytes() : 5 * 1024 * 1024,
                        $audioRemoved
                    );
                    try {
                        $q = $pdo->prepare('INSERT INTO service_page_media (page_key,card_key,media_type,media_path) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE media_type=VALUES(media_type),media_path=VALUES(media_path)');
                        $q->execute([$pageKey, $cardKey, $mediaType, $newMediaPath]);
                    } catch (PDOException $saveError) {
                        admin_remove_media($newMediaPath, 'service-pages');
                        throw $saveError;
                    }
                    if ($existing) {
                        admin_remove_media($existing['media_path'], 'service-pages');
                    }
                    admin_set_audio_removed_notice($audioRemoved);
                } catch (RuntimeException $uploadError) {
                    $error = $uploadError->getMessage();
                }
            } elseif ($existing) {
                $q = $pdo->prepare('DELETE FROM service_page_media WHERE page_key=? AND card_key=?');
                $q->execute([$pageKey, $cardKey]);
                admin_remove_media($existing['media_path'], 'service-pages');
            }

            if (!$error) {
                header('Location: services.php');
                exit;
            }
        }
    } elseif ($action === 'save-portrait') {
        $existingPath = setting('experience_portrait');
        $hasUpload = !empty($_FILES['portrait']['name']);
        $removePortrait = isset($_POST['remove_portrait']);
        if (!$hasUpload && !$removePortrait) {
            $error = 'Choose a portrait photo or select the removal option.';
        } elseif ($hasUpload) {
            try {
                $newPortraitPath = admin_store_media(
                    $_FILES['portrait'],
                    'experience',
                    ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
                    5 * 1024 * 1024
                );
                try {
                    $q = $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                    $q->execute(['experience_portrait', $newPortraitPath]);
                } catch (PDOException $saveError) {
                    admin_remove_media($newPortraitPath, 'experience');
                    throw $saveError;
                }
                if ($existingPath) {
                    admin_remove_media($existingPath, 'experience');
                }
            } catch (RuntimeException $uploadError) {
                $error = $uploadError->getMessage();
            }
        } else {
            $q = $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            $q->execute(['experience_portrait', '']);
            if ($existingPath) {
                admin_remove_media($existingPath, 'experience');
            }
        }

        if (!$error) {
            header('Location: services.php');
            exit;
        }
    } else {
        $error = 'Choose a valid service media action.';
    }
}

$form = $edit ? array_merge($empty, $edit) : $empty;
if (($_POST['action'] ?? '') === 'save' && $error !== '') {
    $form = array_merge($form, $_POST);
}
$services = $pdo->query('SELECT * FROM services ORDER BY sort_order,id')->fetchAll();
$mediaRows = $pdo->query('SELECT page_key,card_key,media_type,media_path FROM service_page_media')->fetchAll();
$pageMedia = [];
foreach ($mediaRows as $mediaRow) {
    $pageMedia[$mediaRow['page_key']][$mediaRow['card_key']] = $mediaRow;
}
$experiencePortrait = setting('experience_portrait');
$audioRemovedNotice = admin_take_audio_removed_notice();
?>
<!doctype html>
<html lang="en">
<head><?php $admin_title='Services'; require __DIR__.'/partials/head.php'; ?></head>
<body class="admin-body">
  <div class="admin-shell">
    <?php $admin_section='services'; require __DIR__.'/partials/sidebar.php'; ?>
    <main class="admin-main">
      <div class="admin-wrap">
        <header class="admin-page-header">
          <span class="eyebrow">HOMEPAGE & SERVICE CONTENT</span>
          <h1>Services & media</h1>
          <p class="muted">Manage homepage service cards, DJ and Event page media, and the experience portrait.</p>
        </header>
        <?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
        <?php if($audioRemovedNotice): ?><div class="notice success">The video was uploaded without audio because its Apple Positional Audio track is not supported.</div><?php endif; ?>
        <section class="admin-card">
          <h2><?=$edit?'Edit homepage service':'Add homepage service'?></h2>
          <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?=e($edit['id']??'')?>">
            <label>Service title<input required maxlength="180" name="title" value="<?=e($form['title'])?>"></label>
            <label>Icon / symbol<input required maxlength="16" name="icon" value="<?=e($form['icon'])?>" placeholder="♫"></label>
            <label class="wide">Description<textarea required name="description" rows="3"><?=e($form['description'])?></textarea></label>
            <label>Card destination<select name="target_url"><?php foreach(['dj-services.php'=>'DJ Services','event-services.php'=>'Event Services','event-services.php#sound'=>'Sound & Lighting','booking.php'=>'Booking'] as $url=>$label): ?><option value="<?=e($url)?>" <?=$form['target_url']===$url?'selected':''?>><?=$label?></option><?php endforeach; ?></select></label>
            <label>Display order<input type="number" name="sort_order" value="<?=e($form['sort_order'])?>"></label>
            <label>Card image or video type<select name="media_type"><option value="image" <?=($form['media_type']?:'image')==='image'?'selected':''?>>Image</option><option value="video" <?=$form['media_type']==='video'?'selected':''?>>Video</option></select></label>
            <label class="wide">Card media (JPG, PNG, WEBP up to 5 MB; MP4, MOV or WEBM video up to 100 MB)
              <input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,.mov,video/webm">
              <?php if(!empty($form['media_path'])): ?><small>Choose a new file to replace the current one, or select the removal option below.</small><?php endif; ?>
            </label>
            <?php if($edit && !empty($edit['media_path'])): ?>
              <div class="wide hero-media-preview">
                <?php if($edit['media_type']==='video'): ?><video controls preload="metadata" src="<?=e(media_url($edit['media_path'], '../'))?>"></video><?php else: ?><img src="<?=e(media_url($edit['media_path'], '../'))?>" alt="Current service media"><?php endif; ?>
              </div>
              <label class="wide"><span><input type="checkbox" name="remove_media" value="1"> Remove current service media</span></label>
            <?php endif; ?>
            <label><span><input type="checkbox" name="is_active" value="1" <?=!empty($form['is_active'])?'checked':''?>> Show this service on the homepage</span></label>
            <div class="wide admin-actions">
              <button class="btn btn-gold"><?=$edit?'Save changes':'Create service'?></button>
              <?php if($edit): ?><a class="small-btn" href="services.php">Cancel edit</a><?php endif; ?>
            </div>
          </form>
        </section>
        <section class="admin-card">
          <h2>Homepage services</h2>
          <div class="table-scroll">
            <table class="admin-table">
              <thead><tr><th>Icon</th><th>Service</th><th>Media</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
              <?php foreach($services as $service): ?>
                <tr>
                  <td class="service-icon"><?=e($service['icon'])?></td>
                  <td><?=e($service['title'])?><br><span class="muted"><?=e($service['description'])?></span></td>
                  <td><?=e($service['media_type'] ?: 'None')?></td>
                  <td><?=e($service['sort_order'])?></td>
                  <td><?=$service['is_active']?'Active':'Hidden'?></td>
                  <td><div class="admin-actions">
                    <a class="small-btn" href="?edit=<?=$service['id']?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this service card?')">
                      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?=$service['id']?>">
                      <button class="small-btn danger">Delete</button>
                    </form>
                  </div></td>
                </tr>
              <?php endforeach; ?>
              <?php if(!$services): ?><tr><td colspan="6">No services created yet.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
        <?php foreach(['dj'=>'DJ Services','event'=>'Event Services'] as $pageKey=>$pageTitle): ?>
          <section class="admin-card">
            <h2><?=$pageTitle?> page media</h2>
            <p class="muted">Keep the existing card text and add an optional image or video preview.</p>
            <div class="service-media-admin-grid">
              <?php foreach($pageCards[$pageKey] as $card): $media=$pageMedia[$pageKey][$card['key']]??null; ?>
                <article class="service-media-admin-card">
                  <h3><?=e($card['title'])?></h3>
                  <?php if($media): ?>
                    <div class="hero-media-preview">
                      <?php if($media['media_type']==='video'): ?><video controls preload="metadata" src="<?=e(media_url($media['media_path'], '../'))?>"></video><?php else: ?><img src="<?=e(media_url($media['media_path'], '../'))?>" alt="<?=e($card['title'])?> current media"><?php endif; ?>
                    </div>
                  <?php else: ?>
                    <div class="service-media-admin-empty">No media uploaded</div>
                  <?php endif; ?>
                  <form class="service-media-admin-form" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                    <input type="hidden" name="action" value="save-page-media">
                    <input type="hidden" name="page_key" value="<?=e($pageKey)?>">
                    <input type="hidden" name="card_key" value="<?=e($card['key'])?>">
                    <label>Media type<select name="media_type"><option value="image" <?=!$media||$media['media_type']==='image'?'selected':''?>>Image</option><option value="video" <?=$media&&$media['media_type']==='video'?'selected':''?>>Video</option></select></label>
                    <label>Upload image/video (video up to 100 MB)<input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,.mov,video/webm"></label>
                    <?php if($media): ?><label class="checkbox-label"><input type="checkbox" name="remove_media" value="1"> Remove current media</label><?php endif; ?>
                    <button class="small-btn">Save media</button>
                  </form>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>
        <section class="admin-card">
          <h2>Experience section portrait</h2>
          <p class="muted">This portrait appears beside the “Experience You Can Count On” section on the homepage.</p>
          <?php if($experiencePortrait): ?><div class="experience-portrait-preview"><img src="<?=e(media_url($experiencePortrait, '../'))?>" alt="Current experience portrait"></div><?php else: ?><div class="service-media-admin-empty experience-portrait-preview">No portrait uploaded</div><?php endif; ?>
          <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="save-portrait">
            <label class="wide">Portrait photo (JPG, PNG or WEBP up to 5 MB)<input type="file" name="portrait" accept="image/jpeg,image/png,image/webp"></label>
            <?php if($experiencePortrait): ?><label class="wide"><span><input type="checkbox" name="remove_portrait" value="1"> Remove current portrait</span></label><?php endif; ?>
            <div class="wide admin-actions"><button class="btn btn-gold">Save portrait</button></div>
          </form>
        </section>
      </div>
    </main>
  </div>
  <script>
    document.querySelectorAll('input[type="file"][name="media"]').forEach(function (input) {
      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        var form = input.closest('form');
        var mediaType = form && form.querySelector('select[name="media_type"]');
        if (!file || !mediaType) {
          return;
        }
        if (/^video\//i.test(file.type) || /\.(mp4|mov|webm)$/i.test(file.name)) {
          mediaType.value = 'video';
        } else if (/^image\//i.test(file.type)) {
          mediaType.value = 'image';
        }
      });
    });
  </script>
</body>
</html>
