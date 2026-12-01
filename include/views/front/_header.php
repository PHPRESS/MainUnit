<?php
/**
 * 閲覧側のヘッダー（サイト名・メニュー・検索・ログイン）
 *
 * @var string     $siteDesc サイトの説明
 * @var array|null $user     ログイン中のユーザー
 * @var string     $search   検索キーワード（検索ページのみ）
 */
$showNav = !App::isPrivate() || $user !== null;
?>
<header class="site-header">
  <div class="container site-header__inner">
    <div class="site-brand">
      <a class="site-brand__name" href="<?= e(url('/')) ?>"><?= site_name_html() ?></a>
      <?php if ($siteDesc !== ''): ?><p class="site-brand__desc"><?= e($siteDesc) ?></p><?php endif; ?>
    </div>
    <?php if ($showNav): ?>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
      <span class="nav-toggle__bar" aria-hidden="true"></span>
      <span class="visually-hidden">メニュー</span>
    </button>
    <nav class="site-nav" id="site-nav" aria-label="メインメニュー">
      <ul class="site-nav__list">
        <li><a class="site-nav__link" href="<?= e(url('/')) ?>">ホーム</a></li>
        <?php foreach (Plugins::navLinks() as $link): ?>
          <li><a class="site-nav__link" href="<?= e(url($link['path'])) ?>"><?= e($link['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="site-nav__tools">
        <?php if (blog_enabled()): ?>
        <form class="search-mini" action="<?= e(url('/search')) ?>" method="get" role="search">
          <input class="search-mini__input" type="search" name="q" placeholder="記事を検索" value="<?= e($search) ?>" aria-label="キーワード">
          <button class="search-mini__btn" type="submit" aria-label="検索">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M10 2a8 8 0 0 1 6.32 12.9l5.39 5.4-1.41 1.4-5.4-5.38A8 8 0 1 1 10 2Zm0 2a6 6 0 1 0 0 12 6 6 0 0 0 0-12Z"/></svg>
          </button>
        </form>
        <?php endif; ?>
        <?php if ($user): ?>
          <?php if (Auth::atLeast('author')): ?>
            <a class="site-nav__link site-nav__link--admin" href="<?= e(url('/admin')) ?>">管理画面</a>
          <?php else: ?>
            <a class="site-nav__link" href="<?= e(url('/admin/account')) ?>">アカウント</a>
          <?php endif; ?>
          <form action="<?= e(url('/logout')) ?>" method="post" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="site-nav__link site-nav__link--btn">ログアウト</button>
          </form>
        <?php elseif (Layout::showLoginLink()): ?>
          <?php $here = current_path(); ?>
          <a class="site-nav__link site-nav__link--admin" href="<?= e(url('/login', $here !== '/' && safe_next($here) !== '' ? ['next' => $here] : [])) ?>">ログイン</a>
        <?php endif; ?>
      </div>
    </nav>
    <?php endif; ?>
  </div>
</header>
