<?php
/**
 * 閲覧側の共通レイアウト。ヘッダーは front/_header、フッターは front/_footer
 * （テーマでは、必要な部分のビューだけを差し替えられる）
 *
 * @var string $content
 */
$siteName = site_name_text();
$siteDesc = App::setting('site_description');
$user = current_user();
$pageTitle = isset($title) && $title !== '' && $title !== null ? $title . ' | ' . $siteName : $siteName;
$theme = Theme::active();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<?php if ($siteDesc !== ''): ?><meta name="description" content="<?= e($siteDesc) ?>"><?php endif; ?>
<?php if (App::isPrivate()): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<link rel="stylesheet" href="<?= e(theme_asset('css/base.css')) ?>">
<link rel="stylesheet" href="<?= e(theme_asset('css/site.css')) ?>">
<script src="<?= e(theme_asset('js/site.js')) ?>" defer></script>
<?php foreach (Plugins::styles() as $href): ?><link rel="stylesheet" href="<?= e($href) ?>">
<?php endforeach; ?>
<?php foreach (Theme::styles() as $href): ?><link rel="stylesheet" href="<?= e($href) ?>">
<?php endforeach; ?>
<?php foreach (Plugins::scripts() as $src): ?><script src="<?= e($src) ?>" defer></script>
<?php endforeach; ?>
</head>
<body class="site<?= $theme !== '' ? ' theme-' . e($theme) : '' ?>">
<?= render('front/_header', ['siteDesc' => $siteDesc, 'user' => $user, 'search' => $search ?? '']) ?>

<main class="site-main">
  <div class="container">
    <?= render('partials/flash') ?>
    <?= $content ?>
  </div>
</main>

<?= render('front/_footer', ['siteName' => $siteName, 'siteDesc' => $siteDesc]) ?>
</body>
</html>
