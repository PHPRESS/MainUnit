<?php
/**
 * @var string $next
 * @var array<string, array> $forms      ユーザー名＋パスワードの認証方式（プラグイン）
 * @var array<string, array> $redirects  外部の認証サーバーへ移動する認証方式（プラグイン）
 */
$leads = array_values(array_filter(array_map(static fn(array $p) => $p['lead'], $forms)));
// 外部の認証サーバー（Google など）だけのときは、ユーザー名＋パスワードのフォームは管理者しか使わないので、
// ふだんは畳んでおく（「管理者用」とは書かない）。入力し直すとき（ログインに失敗したとき）は開いておく
$collapse = $redirects && !$forms;
$open = old('username') !== '';
?>
<h1 class="auth-card__title">ログイン</h1>
<?php if ($leads): ?>
  <?php foreach ($leads as $lead): ?><p class="auth-card__lead"><?= e($lead) ?></p><?php endforeach; ?>
<?php elseif (!$redirects): ?>
  <p class="auth-card__lead">ユーザー名とパスワードを入力してください。</p>
<?php endif; ?>
<?php if ($redirects): ?>
  <div class="auth-providers">
    <?php foreach ($redirects as $key => $p): ?>
      <a class="btn btn--block" href="<?= e(url('/login/' . $key, $next !== '' ? ['next' => $next] : [])) ?>"><?= e($p['button']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if ($forms): ?>
    <p class="auth-sep"><span>または</span></p>
  <?php endif; ?>
<?php endif; ?>
<?php if ($collapse): ?>
<details class="auth-more"<?= $open ? ' open' : '' ?>>
  <summary>ユーザー名とパスワードでログイン</summary>
<?php endif; ?>
<form action="<?= e(url('/login')) ?>" method="post" class="auth-form">
  <?= csrf_field() ?>
  <input type="hidden" name="next" value="<?= e($next) ?>">
  <div class="form-row">
    <label class="form-label" for="username">ユーザー名</label>
    <input class="form-control" type="text" id="username" name="username" required<?= $redirects ? '' : ' autofocus' ?>
           autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e(old('username')) ?>">
  </div>
  <div class="form-row">
    <label class="form-label" for="password">パスワード</label>
    <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"<?= $collapse && $open ? ' autofocus' : '' ?>>
  </div>
  <button class="btn btn--primary btn--block" type="submit">ログイン</button>
</form>
<?php if ($collapse): ?>
</details>
<?php endif; ?>
