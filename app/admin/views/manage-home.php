<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';
$c = db()->table('homepage_content')->get() ?: [];
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div class="page-title mb-2">Manage Homepage 🏠</div>
<div class="page-sub mb-4">Edit the public homepage content</div>
<div style="max-width:700px;">
<div class="card" style="padding:32px;">
<form method="POST" action="<?= url('/admin/manage-home/update') ?>">
  <div style="background:rgba(14,165,233,.06);border:1px solid rgba(14,165,233,.15);border-radius:var(--radius);padding:20px;margin-bottom:22px;">
    <div style="font-size:.8rem;font-weight:700;color:var(--primary);margin-bottom:14px;text-transform:uppercase;">🦸 Hero Section</div>
    <div class="form-group"><label>Hero Title</label><input type="text" name="hero_title" value="<?= esc($c['hero_title']??'Travel Smarter with SakayXpress') ?>" required></div>
    <div class="form-group"><label>Hero Subtitle</label><textarea name="hero_subtitle" rows="2"><?= esc($c['hero_subtitle']??'') ?></textarea></div>
  </div>
  <?php foreach([1=>'var(--primary)',2=>'var(--accent)',3=>'var(--success)'] as $n=>$col): ?>
  <div style="background:var(--bg3);border:1px solid var(--card-border);border-radius:var(--radius);padding:20px;margin-bottom:16px;">
    <div style="font-size:.8rem;font-weight:700;color:<?= $col ?>;margin-bottom:14px;text-transform:uppercase;">Feature <?= $n ?></div>
    <div class="form-group"><label>Title</label><input type="text" name="feature<?= $n ?>_title" value="<?= esc($c["feature{$n}_title"]??'') ?>"></div>
    <div class="form-group"><label>Description</label><input type="text" name="feature<?= $n ?>_desc" value="<?= esc($c["feature{$n}_desc"]??'') ?>"></div>
  </div>
  <?php endforeach; ?>
  <div class="flex gap-2">
    <button type="submit" class="btn btn-primary">💾 Save Changes</button>
    <a href="<?= url('/') ?>" target="_blank" class="btn btn-outline">👁 Preview Homepage</a>
  </div>
</form>
</div>
</div>
</div><script src="<?= url('/public/js/app.js') ?>"></script></body></html>
