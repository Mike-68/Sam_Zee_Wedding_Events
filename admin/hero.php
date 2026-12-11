<?php
require '../config.php';
require_admin();
require __DIR__ . '/partials/media.php';

$pdo = db();
$error = '';
$empty = [
    'eyebrow' => 'MAKE EVERY MOMENT MATTER',
    'title' => '',
    'highlight' => '',
    'description' => '',
    'media_type' => 'image',
    'media_path' => '',
    'primary_label' => 'Plan Your Event',
    'primary_url' => 'booking.php',
    'secondary_label' => 'Explore Our Work',
    'secondary_url' => 'portfolio.php',
    'proof_value' => '10+ years',
    'proof_label' => 'of entertainment experience',
    'sort_order' => 0,
    'is_active' => 1,
];
$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM hero_slides WHERE id=?');
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $q = $pdo->prepare('SELECT media_path,is_active FROM hero_slides WHERE id=?');
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            $error = 'That hero slide could not be found.';
        } else {
            $activeCount = (int)$pdo->query('SELECT COUNT(*) FROM hero_slides WHERE is_active=1')->fetchColumn();
            if ($row['is_active'] && $activeCount <= 1) {
                $error = 'Keep at least one active hero slide. Add or activate another slide before deleting this one.';
            } else {
                $pdo->prepare('DELETE FROM hero_slides WHERE id=?')->execute([$id]);
                admin_remove_media($row['media_path'], 'hero');
                header('Location: hero.php');
                exit;
            }
        }
    } elseif ($action === 'save') {
        $q = $pdo->prepare('SELECT * FROM hero_slides WHERE id=?');
        $q->execute([$id]);
        $existing = $id ? ($q->fetch() ?: null) : null;
        $edit = $existing;
        $form = array_merge($empty, $existing ?: [], $_POST);
        $eyebrow = trim((string)($_POST['eyebrow'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $highlight = trim((string)($_POST['highlight'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $mediaType = (string)($_POST['media_type'] ?? '');
        $primaryLabel = trim((string)($_POST['primary_label'] ?? ''));
        $primaryUrl = (string)($_POST['primary_url'] ?? '');
        $secondaryLabel = trim((string)($_POST['secondary_label'] ?? ''));
        $secondaryUrl = (string)($_POST['secondary_url'] ?? 'portfolio.php');
        $proofValue = trim((string)($_POST['proof_value'] ?? ''));
        $proofLabel = trim((string)($_POST['proof_label'] ?? ''));
        $sortOrder = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $allowedUrls = ['booking.php', 'portfolio.php', 'contact.php', 'about.php'];

        if ($eyebrow === '' || $title === '' || $highlight === '' || $description === '' || $primaryLabel === '' || $proofValue === '' || $proofLabel === '') {
            $error = 'Complete all required hero text and button fields.';
        } elseif (!in_array($mediaType, ['image', 'video'], true)) {
            $error = 'Choose an image or video for the hero media type.';
        } elseif (!in_array($primaryUrl, $allowedUrls, true)
            || ($secondaryLabel !== '' && !in_array($secondaryUrl, $allowedUrls, true))) {
            $error = 'Choose a supported destination for each hero button.';
        } elseif ($sortOrder === false) {
            $error = 'Display order must be a whole number.';
        } elseif (!$isActive && (int)$pdo->query('SELECT COUNT(*) FROM hero_slides WHERE is_active=1' . ($id ? ' AND id<>' . $id : ''))->fetchColumn() === 0) {
            $error = 'At least one hero slide must remain active.';
        }

        $newMediaPath = null;
        $audioRemoved = false;
        $mediaPath = (string)($existing['media_path'] ?? '');
        $remoteMediaUrl = trim((string)($_POST['media_blob_url'] ?? ''));
        if (!$error && $remoteMediaUrl !== '') {
            try {
                $mimeTypes = $mediaType === 'video'
                    ? ['video/mp4' => 'mp4', 'video/quicktime' => 'mp4', 'video/webm' => 'webm']
                    : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $newMediaPath = admin_store_remote_media(
                    $remoteMediaUrl,
                    'hero',
                    $mimeTypes,
                    $mediaType === 'video' ? admin_video_max_bytes() : 5 * 1024 * 1024,
                    $audioRemoved
                );
                $mediaPath = $newMediaPath;
            } catch (RuntimeException $uploadError) {
                $error = $uploadError->getMessage();
            }
        } elseif (!$error && !empty($_FILES['media']['name'])) {
            try {
                $mimeTypes = $mediaType === 'video'
                    ? ['video/mp4' => 'mp4', 'video/quicktime' => 'mp4', 'video/webm' => 'webm']
                    : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $newMediaPath = admin_store_media(
                    $_FILES['media'],
                    'hero',
                    $mimeTypes,
                    $mediaType === 'video' ? admin_video_max_bytes() : 5 * 1024 * 1024,
                    $audioRemoved
                );
                $mediaPath = $newMediaPath;
            } catch (RuntimeException $uploadError) {
                $error = $uploadError->getMessage();
            }
        } elseif (!$error && (!$existing || $existing['media_type'] !== $mediaType)) {
            $error = 'Upload a new file when creating a slide or changing its media type.';
        }

        if (!$error) {
            try {
                $values = [
                    $eyebrow, $title, $highlight, $description, $mediaType, $mediaPath,
                    $primaryLabel, $primaryUrl, $secondaryLabel,
                    $secondaryLabel === '' ? 'portfolio.php' : $secondaryUrl,
                    $proofValue, $proofLabel,
                    $sortOrder, $isActive,
                ];
                if ($existing) {
                    $values[] = $id;
                    $pdo->prepare('UPDATE hero_slides SET eyebrow=?,title=?,highlight=?,description=?,media_type=?,media_path=?,primary_label=?,primary_url=?,secondary_label=?,secondary_url=?,proof_value=?,proof_label=?,sort_order=?,is_active=? WHERE id=?')->execute($values);
                } else {
                    $pdo->prepare('INSERT INTO hero_slides (eyebrow,title,highlight,description,media_type,media_path,primary_label,primary_url,secondary_label,secondary_url,proof_value,proof_label,sort_order,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($values);
                }
            } catch (PDOException $saveError) {
                if ($newMediaPath) {
                    admin_remove_media($newMediaPath, 'hero');
                }
                throw $saveError;
            }

            if ($newMediaPath && !empty($existing['media_path'])) {
                admin_remove_media($existing['media_path'], 'hero');
            }
            admin_set_audio_removed_notice($audioRemoved);
            header('Location: hero.php');
            exit;
        }
    }
}

$form = $edit ? array_merge($empty, $edit) : $empty;
if (($_POST['action'] ?? '') === 'save' && $error !== '') {
    $form = array_merge($form, $_POST);
}
$slides = $pdo->query('SELECT * FROM hero_slides ORDER BY sort_order,id')->fetchAll();
$audioRemovedNotice = admin_take_audio_removed_notice();
?>
<!doctype html>
<html lang="en">
<head><?php $admin_title='Hero'; require __DIR__.'/partials/head.php'; ?></head>
<body class="admin-body">
  <div class="admin-shell">
    <?php $admin_section='hero'; require __DIR__.'/partials/sidebar.php'; ?>
    <main class="admin-main">
      <div class="admin-wrap">
        <header class="admin-page-header">
          <span class="eyebrow">HOMEPAGE CONTENT</span>
          <h1>Hero slides</h1>
          <p class="muted">Manage the homepage headline and its background image or video.</p>
        </header>
        <?php if($audioRemovedNotice): ?><div class="notice success">The video was uploaded without audio because its Apple Positional Audio track is not supported.</div><?php endif; ?>
        <section class="admin-card">
          <h2><?=$edit ? 'Edit hero slide' : 'Add hero slide'?></h2>
          <?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
          <form class="admin-form" method="post" enctype="multipart/form-data" data-media-folder="hero">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?=e($edit['id']??'')?>">
            <label>Eyebrow<input required maxlength="120" name="eyebrow" value="<?=e($form['eyebrow'])?>"></label>
            <label>Headline<input required maxlength="180" name="title" value="<?=e($form['title'])?>"></label>
            <label>Highlighted headline<input required maxlength="180" name="highlight" value="<?=e($form['highlight'])?>"></label>
            <label>Media type<select required name="media_type"><option value="image" <?=$form['media_type']==='image'?'selected':''?>>Image</option><option value="video" <?=$form['media_type']==='video'?'selected':''?>>Video</option></select></label>
            <label class="wide">Description<textarea required name="description" rows="3"><?=e($form['description'])?></textarea></label>
            <label class="wide">Background media (JPG, PNG, WEBP up to 5 MB; MP4, MOV or WEBM video up to 100 MB; PHP upload settings also apply)
              <input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,.mov,video/webm" <?=$edit?'':'required'?>>
              <?php if($edit): ?><small>Leave empty to keep the current media. Changing media type requires a replacement file.</small><?php endif; ?>
            </label>
            <?php if($edit): ?>
              <div class="wide hero-media-preview">
                <?php if($edit['media_type']==='video'): ?>
                  <video controls muted src="<?=e(media_url($edit['media_path'], '../'))?>"></video>
                <?php else: ?>
                  <img src="<?=e(media_url($edit['media_path'], '../'))?>" alt="Current hero media">
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <label>Primary button label<input required maxlength="80" name="primary_label" value="<?=e($form['primary_label'])?>"></label>
            <label>Primary button destination<select name="primary_url"><?php foreach(['booking.php'=>'Booking','portfolio.php'=>'Portfolio','contact.php'=>'Contact','about.php'=>'About'] as $url=>$label): ?><option value="<?=e($url)?>" <?=$form['primary_url']===$url?'selected':''?>><?=$label?></option><?php endforeach; ?></select></label>
            <label>Secondary button label<input maxlength="80" name="secondary_label" value="<?=e($form['secondary_label'])?>" placeholder="Optional"></label>
            <label>Secondary button destination<select name="secondary_url"><?php foreach(['portfolio.php'=>'Portfolio','booking.php'=>'Booking','contact.php'=>'Contact','about.php'=>'About'] as $url=>$label): ?><option value="<?=e($url)?>" <?=$form['secondary_url']===$url?'selected':''?>><?=$label?></option><?php endforeach; ?></select></label>
            <label>Proof value<input required maxlength="80" name="proof_value" value="<?=e($form['proof_value'])?>"></label>
            <label>Proof description<input required maxlength="120" name="proof_label" value="<?=e($form['proof_label'])?>"></label>
            <label>Display order<input type="number" name="sort_order" value="<?=e($form['sort_order'])?>"></label>
            <label><span><input type="checkbox" name="is_active" value="1" <?=!empty($form['is_active'])?'checked':''?>> Show this slide on the homepage</span></label>
            <div class="wide admin-actions">
              <button class="btn btn-gold"><?=$edit?'Save changes':'Create slide'?></button>
              <?php if($edit): ?><a class="small-btn" href="hero.php">Cancel edit</a><?php endif; ?>
            </div>
          </form>
        </section>
        <section class="admin-card">
          <h2>All hero slides</h2>
          <div class="table-scroll">
            <table class="admin-table">
              <thead><tr><th>Media</th><th>Headline</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
              <?php foreach($slides as $slide): ?>
                <tr>
                  <td>
                    <?php if($slide['media_type']==='video'): ?><video class="admin-thumbnail" controls muted src="<?=e(media_url($slide['media_path'], '../'))?>"></video>
                    <?php else: ?><img src="<?=e(media_url($slide['media_path'], '../'))?>" alt=""><?php endif; ?>
                  </td>
                  <td><?=e($slide['title'])?><br><span class="muted"><?=e($slide['highlight'])?></span></td>
                  <td><?=e($slide['sort_order'])?></td>
                  <td><?=$slide['is_active']?'Active':'Hidden'?></td>
                  <td><div class="admin-actions">
                    <a class="small-btn" href="?edit=<?=$slide['id']?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this hero slide and its uploaded media?')">
                      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?=$slide['id']?>">
                      <button class="small-btn danger">Delete</button>
                    </form>
                  </div></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
