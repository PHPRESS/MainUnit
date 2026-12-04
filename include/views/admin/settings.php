<?php
/**
 * @var array $settings
 * @var array $sidebar   Layout::sidebar()
 * @var array $navLinks  Layout::navDefs()
 * @var array $hiddenNav Layout::hiddenNav()
 * @var array $themes    Theme::all()
 * @var string $theme      使用中のテーマの ID（'' は既定）
 * @var string $savedTheme 設定に保存されているテーマの ID
 */
?>
<div class="adm-head">
  <h1 class="adm-head__title">サイト設定</h1>
</div>

<section class="panel panel--narrow">
  <form method="post" action="<?= e(url('/admin/settings')) ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <label class="form-label" for="site_name">サイト名</label>
      <input class="form-control" type="text" id="site_name" name="site_name" maxlength="500" required value="<?= e($settings['site_name']) ?>">
      <p class="form-help">
        ロゴ画像などの HTML タグが使えます（img・span・strong・b・em・i・small・br のみ）。<br>
        例: <code>&lt;img src="/assets/logo.png" alt="〇〇ブログ"&gt;</code>（public/assets/ に置いたファイル）や、
        メディアにアップロードした画像の <code>/media/番号</code>。<br>
        画像だけにする場合は、ブラウザのタブなどに表示されるので alt にサイト名を書いてください。
      </p>
    </div>
    <div class="form-row">
      <label class="form-label" for="site_description">サイトの説明</label>
      <input class="form-control" type="text" id="site_description" name="site_description" maxlength="200" value="<?= e($settings['site_description']) ?>">
      <p class="form-help">ヘッダーのサイト名の下と、検索エンジン向けの説明に使われます。</p>
    </div>
    <div class="form-row">
      <label class="form-label" for="posts_per_page">1 ページに表示する記事数</label>
      <input class="form-control form-control--short" type="number" id="posts_per_page" name="posts_per_page" min="1" max="50" value="<?= e($settings['posts_per_page']) ?>">
    </div>
    <div class="form-row">
      <label class="check"><input type="checkbox" name="comments_enabled" value="1"<?= $settings['comments_enabled'] ? ' checked' : '' ?>> コメントを使う</label>
      <p class="form-help">
        オフにすると、記事のコメント欄（これまでのコメントと入力欄）と、一覧のコメント数を表示しません。新しいコメントも受け付けません。
        これまでのコメントは消えないので、オンに戻せばまた表示されます。
      </p>
    </div>
    <div class="form-row">
      <label class="form-label" for="comment_approval">コメントの承認が必要な人</label>
      <select class="form-control" id="comment_approval" name="comment_approval">
        <?php foreach (COMMENT_APPROVAL_LEVELS as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $settings['comment_approval'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="form-help">
        選んだロール以下の人のコメントは、編集者以上が「コメント」画面で承認するまで表示されません（ログインしていない人は閲覧者より下の扱い）。
        管理者のコメントは常にすぐ表示されます。
      </p>
    </div>
    <button class="btn btn--primary" type="submit">保存</button>
  </form>
</section>

<section class="panel panel--narrow" id="front">
  <h2 class="panel__title">トップページとブログ</h2>
  <form method="post" action="<?= e(url('/admin/settings/front')) ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <label class="form-label" for="front_page">トップページに表示するもの</label>
      <select class="form-control" id="front_page" name="front_page">
        <option value=""<?= $frontPage === '' ? ' selected' : '' ?>><?= $blogEnabled ? '記事の一覧（ブログ）' : 'サイト名と説明だけ' ?></option>
        <?php foreach ($frontOptions as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $frontPage === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
        <?php if ($frontPage !== '' && !isset($frontOptions[$frontPage])): ?>
          <option value="<?= e($frontPage) ?>" selected>（見つかりません：プラグインが無効か、ページが非公開・削除済み）</option>
        <?php endif; ?>
      </select>
      <p class="form-help">
        固定ページ（pages プラグイン）などを選べます。選んだものが見つからないときは、記事の一覧を表示します。
      </p>
    </div>
    <div class="form-row">
      <label class="check">
        <input type="checkbox" name="blog_enabled" value="1"<?= $blogEnabled ? ' checked' : '' ?>>
        ブログ機能を使う
      </label>
      <p class="form-help">
        オフにすると、記事・カテゴリー・タグ・コメント・検索のページと管理メニュー、サイドバーの記事の項目を出さなくなります
        （記事のデータは消えません。オンに戻せば元どおり表示されます）。企業サイトなど、固定ページだけのサイトに使います。
      </p>
    </div>
    <button class="btn btn--primary" type="submit">保存</button>
  </form>
</section>

<section class="panel panel--narrow" id="theme">
  <h2 class="panel__title">テーマ</h2>
  <p class="muted small">
    閲覧側（記事の一覧・記事・ログイン画面など）の見た目を選べます。管理画面の見た目は変わりません。
    テーマは include/themes/ に置きます（作り方は include/themes/README.md）。
  </p>
  <form method="post" action="<?= e(url('/admin/settings/theme')) ?>">
    <?= csrf_field() ?>
    <label class="check">
      <input type="radio" name="theme" value=""<?= $theme === '' ? ' checked' : '' ?>>
      <span><strong>既定</strong> <span class="muted small">（本体の標準のデザイン）</span></span>
    </label>
    <?php foreach ($themes as $t): ?>
      <label class="check">
        <input type="radio" name="theme" value="<?= e($t['id']) ?>"<?= $theme === $t['id'] ? ' checked' : '' ?>>
        <span>
          <strong><?= e($t['name']) ?></strong>
          <span class="muted small">（<?= e($t['id']) ?><?= $t['version'] !== '' ? ' ・ ' . e($t['version']) : '' ?><?= $t['author'] !== '' ? ' ・ ' . e($t['author']) : '' ?>）</span>
          <?php if ($t['description'] !== ''): ?><br><span class="muted small"><?= e($t['description']) ?></span><?php endif; ?>
        </span>
      </label>
    <?php endforeach; ?>
    <?php if ($savedTheme !== '' && $theme === ''): ?>
      <p class="alert alert--error small">設定されているテーマ「<?= e($savedTheme) ?>」が見つからないため、既定のテーマで表示しています。</p>
    <?php endif; ?>
    <button class="btn btn--primary" type="submit">保存</button>
  </form>
</section>

<section class="panel panel--narrow" id="sidebar">
  <h2 class="panel__title">サイドバー</h2>
  <p class="muted small">↑↓ で表示する順番を、チェックで表示・非表示を変えられます。後から有効にしたプラグインの項目は一番下に追加されます。</p>
  <form method="post" action="<?= e(url('/admin/settings/sidebar')) ?>">
    <?= csrf_field() ?>
    <ol class="order-list" data-order-list>
      <?php foreach ($sidebar as $b): ?>
        <li class="order-list__item">
          <input type="hidden" name="order[]" value="<?= e($b['key']) ?>">
          <label class="check order-list__label">
            <input type="checkbox" name="visible[]" value="<?= e($b['key']) ?>"<?= $b['visible'] ? ' checked' : '' ?>>
            <span><?= e($b['title']) ?> <span class="muted small">（<?= e($b['source']) ?>）</span></span>
          </label>
          <span class="order-list__buttons">
            <button type="button" class="btn btn--sm" data-move="up" aria-label="「<?= e($b['title']) ?>」を上へ">↑</button>
            <button type="button" class="btn btn--sm" data-move="down" aria-label="「<?= e($b['title']) ?>」を下へ">↓</button>
          </span>
        </li>
      <?php endforeach; ?>
    </ol>
    <button class="btn btn--primary" type="submit">保存</button>
  </form>
</section>

<section class="panel panel--narrow" id="nav">
  <h2 class="panel__title">ヘッダーのメニュー</h2>
  <?php if (!$navLinks): ?>
    <p class="muted small">表示を切り替えられるヘッダーのリンクはありません（ヘッダーにリンクを追加している、有効なプラグインはありません）。</p>
  <?php else: ?>
    <p class="muted small">ヘッダーのリンクのうち、表示するものにチェックを付けてください。</p>
    <form method="post" action="<?= e(url('/admin/settings/nav')) ?>">
      <?= csrf_field() ?>
      <?php foreach ($navLinks as $l): ?>
        <label class="check">
          <input type="checkbox" name="shown[]" value="<?= e($l['key']) ?>"<?= in_array($l['key'], $hiddenNav, true) ? '' : ' checked' ?>>
          <span><?= e($l['label']) ?> <span class="muted small">（<?= e($l['pluginName']) ?> ・ <?= e($l['path']) ?>）</span></span>
        </label>
      <?php endforeach; ?>
      <button class="btn btn--primary nav-save" type="submit">保存</button>
    </form>
  <?php endif; ?>
</section>

<section class="panel panel--narrow">
  <h2 class="panel__title">サイトの種類</h2>
  <p>
    現在: <strong><?= App::isPrivate() ? '会員限定サイト（ログインした人のみ閲覧可）' : '一般公開サイト（誰でも閲覧可）' ?></strong>
  </p>
  <p class="muted small">変更する場合はサーバー上の include/config.php の <code>site_mode</code> を編集してください。</p>
</section>
