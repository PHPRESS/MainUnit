<?php
/**
 * 記事一覧の 1 件（タイル）
 * 本体の include/views/front/_card.php を、このテーマ用に差し替えたもの。
 * タイル全体がリンクになる（タイトルのリンクの ::after を全体に広げている）。
 *
 * @var array $post
 * @var array $tags
 * @var bool  $showSticky
 * @var bool  $featured   先頭の大きなタイルにするか
 */
$sticky = $showSticky && (int) $post['is_sticky'] === 1;
$featured = !empty($featured);
$classes = 'tile tile--c' . ((int) $post['id'] % 6);
if ($featured) {
    $classes .= ' tile--featured';
}
if ($sticky) {
    $classes .= ' tile--sticky';
}
if ($post['eyecatch_media_id']) {
    $classes .= ' tile--image';
}
?>
<article class="<?= e($classes) ?>">
  <?php if ($post['eyecatch_media_id']): ?>
    <img class="tile__img" src="<?= e(media_url($post['eyecatch_media_id'], $featured ? 'medium' : 'thumb')) ?>" alt="" loading="lazy">
  <?php else: ?>
    <span class="tile__initial" aria-hidden="true"><?= e(mb_substr((string) $post['title'], 0, 1)) ?></span>
  <?php endif; ?>
  <div class="tile__body">
    <div class="tile__meta">
      <?php if ($sticky): ?><span class="tile__badge tile__badge--sticky">固定</span><?php endif; ?>
      <?php if ($post['category_slug']): ?>
        <a class="tile__badge" href="<?= e(category_url($post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
      <?php endif; ?>
      <time class="tile__date" datetime="<?= e(fmt_date($post['published_at'], 'c')) ?>"><?= e(fmt_date($post['published_at'])) ?></time>
    </div>
    <h2 class="tile__title"><a class="tile__link" href="<?= e(post_url($post['id'])) ?>"><?= e($post['title']) ?></a></h2>
    <?php if ($featured): ?>
      <p class="tile__excerpt"><?= e(Html::excerpt((string) $post['content'])) ?></p>
    <?php endif; ?>
    <?php if ($tags || (comments_enabled() && (int) $post['comment_count'] > 0)): ?>
      <div class="tile__foot">
        <?php foreach ($tags as $t): ?>
          <a class="tile__tag" href="<?= e(tag_url($t['name'])) ?>">#<?= e($t['name']) ?></a>
        <?php endforeach; ?>
        <?php if (comments_enabled() && (int) $post['comment_count'] > 0): ?>
          <span class="tile__comments">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.6A8 8 0 1 1 21 12Z"/></svg>
            <span class="visually-hidden">コメント</span><?= (int) $post['comment_count'] ?>
          </span>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</article>
