<?php
/**
 * フッター（本体の include/views/front/_footer.php をこのテーマ用に差し替えたもの）
 * サイトの説明を著作権表示の下に追加している。
 *
 * @var string $siteName サイト名（テキスト）
 * @var string $siteDesc サイトの説明
 */
?>
<footer class="site-footer">
  <div class="container site-footer__inner">
    <p class="site-footer__copy">&copy; <?= date('Y') ?> <?= e($siteName) ?></p>
    <p class="site-footer__credit">Built with <a href="https://claude.com/claude-code" target="_blank" rel="noopener">Claude Code</a></p>
    <?php if ($siteDesc !== ''): ?><p class="site-footer__desc"><?= e($siteDesc) ?></p><?php endif; ?>
  </div>
</footer>
