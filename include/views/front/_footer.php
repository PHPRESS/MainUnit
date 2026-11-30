<?php
/**
 * 閲覧側のフッター
 *
 * @var string $siteName サイト名（テキスト）
 * @var string $siteDesc サイトの説明
 */
?>
<footer class="site-footer">
  <div class="container site-footer__inner">
    <p class="site-footer__copy">&copy; <?= date('Y') ?> <?= e($siteName) ?></p>
    <p class="site-footer__credit">Built with <a href="https://claude.com/claude-code" target="_blank" rel="noopener">Claude Code</a></p>
  </div>
</footer>
