<?php
/** @var string $content */
$siteName = site_name_text();
$theme = Theme::active();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e(($title ?? 'ログイン') . ' | ' . $siteName) ?></title>
<link rel="stylesheet" href="<?= e(theme_asset('css/base.css')) ?>">
<link rel="stylesheet" href="<?= e(theme_asset('css/site.css')) ?>">
<?php foreach (Theme::styles() as $href): ?><link rel="stylesheet" href="<?= e($href) ?>">
<?php endforeach; ?>
</head>
<body class="auth<?= $theme !== '' ? ' theme-' . e($theme) : '' ?>">
<main class="auth-card">
  <p class="auth-card__site"><?php if (!App::isPrivate()): ?><a href="<?= e(url('/')) ?>"><?= site_name_html() ?></a><?php else: ?><?= site_name_html() ?><?php endif; ?></p>
  <?= render('partials/flash') ?>
  <?= $content ?>
</main>
</body>
</html>
