<?php
/**
 * ブログ機能がオフで、トップページも選ばれていないときのトップページ
 * （管理画面の「サイト設定 → トップページ」で固定ページなどを選ぶと、そちらが表示される）
 */
$desc = App::setting('site_description');
?>
<div class="layout">
  <div class="layout__main">
    <header class="page-heading">
      <h1 class="page-heading__title"><?= e(site_name_text()) ?></h1>
      <?php if ($desc !== ''): ?><p class="page-heading__desc"><?= e($desc) ?></p><?php endif; ?>
    </header>
    <?php if (Auth::atLeast('admin')): ?>
      <p class="empty-state">
        トップページに表示するものが選ばれていません。
        <a href="<?= e(url('/admin/settings')) ?>#front">サイト設定 → トップページ</a>で選んでください。
      </p>
    <?php endif; ?>
  </div>
  <?= render('front/_sidebar') ?>
</div>
