<?php
require '../config.php';
require_admin();
require __DIR__ . '/partials/media.php';

$pdo = db();
$error = '';
$categories = ['Wedding', 'Engagement', 'Birthday', 'Corporate Event', 'Decoration', 'DJ & Entertainment', 'Stage & Lighting', 'Other'];
$empty = ['title' => '', 'category' => 'Wedding', 'description' => '', 'featured' => 0];
$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM portfolio WHERE id=?');
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch() ?: null;
}
$form = array_merge($empty, $edit ?: []);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $q = $pdo->prepare('SELECT image FROM portfolio WHERE id=?');
        $q->execute([$id]);
        $image = $q->fetchColumn();
        if ($image === false) {
            $error = 'That portfolio item could not be found.';
        } else {
            $pdo->prepare('DELETE FROM portfolio WHERE id=?')->execute([$id]);
            admin_remove_media((string)$image, 'portfolio');
            header('Location: portfolio.php');
            exit;
        }
    } elseif ($action === 'save') {
        $q = $pdo->prepare('SELECT * FROM portfolio WHERE id=?');
        $q->execute([$id]);
        $existing = $id ? ($q->fetch() ?: null) : null;
        $edit = $existing;
        $form = array_merge($empty, $existing ?: [], $_POST);
        $title = trim((string)($_POST['title'] ?? ''));
        $category = (string)($_POST['category'] ?? '');
        $description = trim((string)($_POST['description'] ?? ''));
        $mediaType = (string)($_POST['media_type'] ?? 'image');

        if ($id && !$existing) {
            $error = 'That portfolio item could not be found.';
        } elseif ($title === '' || strlen($title) > 180) {
            $error = 'Enter a project title up to 180 characters.';
        } elseif (!in_array($category, $categories, true)) {
            $error = 'Choose a supported project category.';
        } elseif (!in_array($mediaType, ['image', 'video'], true)) {
            $error = 'Choose an image or video for the portfolio item.';
        }

        $newMedia = null;
        $audioRemoved = false;
        $image = (string)($existing['image'] ?? '');
        $upload = $_FILES['media'] ?? ['error' => UPLOAD_ERR_NO_FILE];
        if (!$error && (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $mimeTypes = $mediaType === 'video'
                    ? ['video/mp4' => 'mp4', 'video/quicktime' => 'mp4', 'video/webm' => 'webm']
                    : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $newMedia = admin_store_media(
                    $upload,
                    'portfolio',
                    $mimeTypes,
                    $mediaType === 'video' ? admin_video_max_bytes() : 5 * 1024 * 1024,
                    $audioRemoved
                );
                $image = $newMedia;
            } catch (RuntimeException $uploadError) {
                $error = $uploadError->getMessage();
            }
        } elseif (!$error && !$existing) {
            $error = 'Upload a project image or video.';
        } elseif (!$error && $existing && $mediaType !== ($existing['media_type'] ?? 'image')) {
            $error = 'Upload a replacement file when changing the media type.';
        }

        if (!$error) {
            try {
                if ($existing) {
                    $pdo->prepare('UPDATE portfolio SET title=?,category=?,description=?,image=?,media_type=?,featured=? WHERE id=?')
                        ->execute([$title, $category, $description, $image, $mediaType, isset($_POST['featured']) ? 1 : 0, $id]);
                } else {
                    $pdo->prepare('INSERT INTO portfolio(title,category,description,image,media_type,featured) VALUES(?,?,?,?,?,?)')
                        ->execute([$title, $category, $description, $image, $mediaType, isset($_POST['featured']) ? 1 : 0]);
                }
            } catch (PDOException $saveError) {
                if ($newMedia) {
                    admin_remove_media($newMedia, 'portfolio');
                }
                throw $saveError;
            }

            if ($newMedia && !empty($existing['image'])) {
                admin_remove_media($existing['image'], 'portfolio');
            }
            admin_set_audio_removed_notice($audioRemoved);
            header('Location: portfolio.php');
            exit;
        }
    } else {
        $error = 'Choose a valid portfolio action.';
    }
}

$items = $pdo->query('SELECT * FROM portfolio ORDER BY created_at DESC')->fetchAll();
$audioRemovedNotice = admin_take_audio_removed_notice();
?>
<!doctype html>
<html lang="en">
<head><?php $admin_title='Portfolio'; require __DIR__.'/partials/head.php'; ?></head>
<body class="admin-body">
  <div class="admin-shell">
    <?php $admin_section='portfolio'; require __DIR__.'/partials/sidebar.php'; ?>
    <main class="admin-main">
      <div class="admin-wrap">
        <header class="admin-page-header">
          <span class="eyebrow">MANAGE YOUR WORK</span>
          <h1>Portfolio manager</h1>
        </header>
        <?php if($audioRemovedNotice): ?><div class="notice success">The video was uploaded without audio because its Apple Positional Audio track is not supported.</div><?php endif; ?>
        <section class="admin-card">
          <h2><?=$edit?'Edit portfolio item':'Add portfolio item'?></h2>
          <?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
          <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?=e($edit['id']??'')?>">
            <label>Project title<input required maxlength="180" name="title" value="<?=e($form['title'])?>"></label>
            <label>Category<select name="category"><?php foreach($categories as $categoryOption): ?><option value="<?=e($categoryOption)?>" <?=$form['category']===$categoryOption?'selected':''?>><?=e($categoryOption)?></option><?php endforeach; ?></select></label>
            <label class="wide">Description<textarea name="description" rows="3"><?=e($form['description'])?></textarea></label>
            <label>Media type<select name="media_type"><option value="image" <?=($form['media_type']??'image')==='image'?'selected':''?>>Image</option><option value="video" <?=($form['media_type']??'image')==='video'?'selected':''?>>Video</option></select></label>
            <label>Project media (JPG, PNG, WEBP up to 5 MB; MP4, MOV or WEBM up to 100 MB)<input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,.mov,video/webm" <?=$edit?'':'required'?>></label>
            <label><span><input type="checkbox" name="featured" value="1" <?=!empty($form['featured'])?'checked':''?>> Feature this project</span>
              <?php if($edit): ?><br>
                <?php if(($edit['media_type']??'image')==='video'): ?><video class="admin-thumbnail" controls muted preload="metadata" src="<?=e(media_url($edit['image'], '../'))?>"></video>
                <?php else: ?><img style="width:90px;margin-top:10px" src="<?=e(media_url($edit['image'], '../'))?>" alt="Current project media"><?php endif; ?>
              <?php endif; ?>
            </label>
            <div class="wide admin-actions">
              <button class="btn btn-gold">Save project</button>
              <?php if($edit): ?><a class="small-btn" href="portfolio.php">Cancel edit</a><?php endif; ?>
            </div>
          </form>
        </section>
        <section class="admin-card">
          <h2>Published projects</h2>
          <div class="table-scroll">
            <table class="admin-table">
              <thead><tr><th>Media</th><th>Project</th><th>Category</th><th>Featured</th><th>Actions</th></tr></thead>
              <tbody>
              <?php foreach($items as $item): ?>
                <tr>
                  <td><?php if(($item['media_type']??'image')==='video'): ?><video class="admin-thumbnail" controls muted preload="metadata" src="<?=e(media_url($item['image'], '../'))?>"></video><?php else: ?><img src="<?=e(media_url($item['image'], '../'))?>" alt=""><?php endif; ?></td>
                  <td><?=e($item['title'])?></td><td><?=e($item['category'])?></td><td><?=$item['featured']?'Yes':'No'?></td>
                  <td><div class="admin-actions">
                    <a class="small-btn" href="?edit=<?=$item['id']?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this portfolio item?')">
                      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?=$item['id']?>">
                      <button class="small-btn danger">Delete</button>
                    </form>
                  </div></td>
                </tr>
              <?php endforeach; ?>
              <?php if(!$items): ?><tr><td colspan="5">No portfolio projects added.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
