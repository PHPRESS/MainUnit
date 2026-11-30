# テーマの作り方

テーマを使うと、閲覧側（記事の一覧・記事のページ・ログイン画面・プラグインのページなど）の見た目を切り替えられます。
管理画面の「サイト設定」→「テーマ」（管理者のみ）で選びます。管理画面の見た目は変わりません。

色・フォント・余白はすべて CSS 変数にまとめてあるので、**ほとんどのテーマは CSS 変数を上書きするだけ**で作れます。
もっと変えたいときは、テーマの CSS で本体のクラスを上書きしたり、ビュー（HTML テンプレート）を差し替えたりできます。

付属のテーマ：

| ID | 名前 | 内容 |
|---|---|---|
| （なし） | 既定 | 本体の標準のデザイン（テーマのフォルダは不要） |
| `forest` | フォレスト | 色違いの例。生成り × 深緑、見出しを明朝体に。フッターのビューを差し替える例も含む |
| `dark` | ダーク | ダークテーマの例。CSS 変数の上書きだけで作っている |
| `tiles` | タイル | 記事の一覧をタイル状に並べる例。一覧のビュー（`front/list.php`・`front/_card.php`）を差し替え、サイドバーの項目も色付きのタイルにしている |

## フォルダ構成

```
include/themes/
└─ my-theme/                 ← テーマ ID（英小文字・数字・- _、40 文字まで）
   ├─ theme.json             必須：名前など
   ├─ assets/                /theme-assets/my-theme/... で配信される（CSS・画像・フォント・JS）
   │  └─ css/theme.css       本体の CSS の後に読み込まれる（ここで CSS 変数を上書きする）
   └─ views/                 任意：本体のビューの差し替え
      ├─ front/_footer.php   include/views/front/_footer.php の代わりに使われる
      └─ plugins/pages/page.php   プラグイン pages の views/page.php の代わりに使われる
```

テーマは `public/` の外（`include/` の中）に置きます。ビューは PHP なので、Web から直接開けないようにするためです。
`assets/` の中のファイルだけを、PHP 経由で `/theme-assets/{テーマID}/...` から配信します
（配信できる拡張子は css・js・json・画像・フォント・音声のみ。`theme.json` や `views/` は配信されません）。
ログインしていない人にも配信されるので、公開してはいけないファイルは置かないでください。

## theme.json

```json
{
    "name": "マイテーマ",
    "description": "管理画面のテーマ一覧に表示する説明",
    "version": "1.0.0",
    "author": "作者名"
}
```

`name` 以外は省略できます。読み込む CSS を変えたいときは `"styles": ["css/theme.css", "css/extra.css"]` のように
`assets/` からのパスで指定します（省略時は `css/theme.css` があれば読み込みます）。

## いちばん簡単なテーマ（CSS 変数の上書きだけ）

`include/themes/my-theme/theme.json` と `include/themes/my-theme/assets/css/theme.css` の 2 つを作ります。

```css
:root {
  --c-primary: #be185d;        /* リンク・操作の色 */
  --c-primary-dark: #9d174d;
  --c-primary-soft: #fce7f3;
  --c-ink: #4a044e;            /* 主ボタン・見出しの線 */
  --c-ink-hover: #701a75;
  --radius: 14px;
}
```

管理画面の「サイト設定」→「テーマ」に「マイテーマ」が出るので、選んで保存すれば切り替わります。

## CSS 変数の一覧

既定の値は `public/assets/css/base.css` の `:root` にあります。テーマでは変えたいものだけを上書きしてください。

| 変数 | 使われている所 |
|---|---|
| `--c-bg` | ページの背景 |
| `--c-surface` | カード・ウィジェット・記事などの面、スマホのメニュー |
| `--c-surface-muted` | ホバー時の背景、バッジ、画像なしのサムネイル |
| `--c-subtle` | インラインコード（`--c-code-bg` の既定）、件数の丸 |
| `--c-text` / `--c-text-soft` / `--c-muted` | 本文の文字 / 記事一覧の抜粋 / 日付などの補足 |
| `--c-placeholder` | 画像なしのサムネイルの文字 |
| `--c-ink` / `--c-ink-hover` | 主ボタン、見出し・ウィジェットの線、現在のページ番号 |
| `--c-on-ink` | `--c-ink` の上に乗る文字（ダークテーマでは暗い色にする） |
| `--c-border` / `--c-border-strong` | 罫線 / 入力欄・ボタンの枠 |
| `--c-input-bg` | 入力欄の背景 |
| `--c-header-bg` | ヘッダーの背景（少し透ける） |
| `--c-chip-bg` | タグクラウドのタグ |
| `--c-overlay` | ミニゲームの「ゲームオーバー」などの覆い（未指定なら白の半透明） |
| `--c-primary` / `--c-primary-dark` / `--c-primary-soft` / `--c-primary-border` | リンク・操作の色 / ホバー / 淡い背景 / 淡い枠 |
| `--c-focus-ring` / `--c-focus-ring-soft` | 入力欄・検索欄のフォーカスの輪 |
| `--c-accent` / `--c-accent-soft` / `--c-accent-text` | 固定表示の記事など |
| `--c-danger*` / `--c-success*` / `--c-warn*` | エラー・完了・注意の表示（`-soft` 背景、`-border` 枠、`-text` 文字） |
| `--c-quote-bg` / `--c-quote-text` | 記事本文の引用 |
| `--c-code-bg` / `--c-pre-bg` / `--c-pre-text` | インラインコード / コードブロック |
| `--c-table-head-bg` | 表の見出しセル |
| `--c-footer-bg` / `--c-footer-text` / `--c-footer-muted` / `--c-footer-line` / `--c-footer-link-hover` | フッター |
| `--radius` / `--radius-sm` | 角の丸み（カード / ボタン・入力欄など） |
| `--shadow` / `--shadow-lg` | 影（カード / メニュー・ログイン画面） |
| `--font` | 本文のフォント |
| `--font-heading` | 見出し・サイト名のフォント（未指定なら周りと同じ） |
| `--font-mono` | コードのフォント |
| `--font-size` / `--line-height` | 基本の文字の大きさ・行の高さ |
| `--entry-font-size` / `--entry-line-height` | 記事本文の文字の大きさ・行の高さ |
| `--container-width` | ページの最大幅 |
| `--gutter` | 画面の左右の余白 |
| `--sidebar-width` / `--layout-gap` | サイドバーの幅 / 本文との間 |
| `--card-gap` | 記事カード・ウィジェットの間 |

ダークテーマでは、`:root { color-scheme: dark; }` も指定すると、スクロールバーや入力欄の文字もブラウザの暗い配色になります
（付属の `dark` を参照）。

## 本体のクラスを上書きする

テーマの CSS は本体とプラグインの CSS の後に読み込まれるので、同じセレクタで書けば上書きできます。
また `<body>` に `theme-{テーマID}` のクラスが付くので、プラグインの CSS などより強くしたいときに使えます。

```css
.entry-content h2 { border-bottom-style: double; }
.theme-my-theme .post-card { border-width: 2px; }
```

## アセットの差し替え

`assets/` に本体の `public/assets/` と同じパスのファイルを置くと、本体の代わりにそちらが読み込まれます。

| テーマのファイル | 代わりになる本体のファイル |
|---|---|
| `assets/css/base.css` | `public/assets/css/base.css`（閲覧側のみ。管理画面は本体のまま） |
| `assets/css/site.css` | `public/assets/css/site.css` |
| `assets/css/minigame.css` | `public/assets/css/minigame.css` |
| `assets/js/site.js` | `public/assets/js/site.js` |

丸ごと置き換えると、本体の更新が反映されなくなります。できるだけ `theme.css` での上書きで済ませてください。
ビューの中でテーマの画像などを使うときは、`theme_asset('img/logo.png')` で URL を取得できます
（テーマに無ければ本体の `public/assets/img/logo.png` の URL になります）。

## ビューの差し替え

`views/` に本体の `include/views/` と同じパスのファイルを置くと、そちらが使われます。テーマに無いビューは本体のものを使います。
本体のビューをコピーして、必要な所だけ直すのがおすすめです。

| よく差し替えるビュー | 内容 |
|---|---|
| `front/layout.php` | 閲覧側のページ全体（`<head>`・ヘッダー・フッターの配置） |
| `front/_header.php` | ヘッダー（サイト名・メニュー・検索） |
| `front/_footer.php` | フッター |
| `front/_card.php` | 記事一覧の 1 件 |
| `front/list.php` / `front/post.php` | 記事の一覧 / 記事のページ |
| `front/_sidebar.php` / `front/widgets/*.php` | サイドバー / 本体のウィジェット |
| `auth/layout.php` / `auth/login.php` | ログイン画面 |
| `error.php` | エラーページ |

- 管理画面のビュー（`admin/`）は差し替えられません。
- `partials/`（お知らせ・ページ送り）は管理画面でも使われるので、差し替えると管理画面にも反映されます。
- プラグインのビューは `views/plugins/{プラグインID}/{テンプレート名}.php` に置くと差し替えられます
  （プラグインの `$api->render()` / `$api->view()` で使われるもの）。変数は元のビューと同じものが渡されます。
- インラインの `<script>` や `style` 属性は Content-Security-Policy で禁止されています。
  CSS・JS は `assets/` に置き、`<link>` / `<script src>` で読み込んでください。
- ビューは PHP として実行されます。プラグインと同じく、信頼できるテーマだけを置いてください。
  出力する値は `e()` でエスケープしてください。

## プラグインを作る人へ

プラグインの CSS でも、色は `var(--c-text)`・`var(--c-surface)`・`var(--c-border)` などの本体の CSS 変数を使ってください。
そうすると、テーマ（特にダークテーマ）を選んだときもサイトの見た目に合わせて変わります。

## テーマの管理

- 使用中のテーマのフォルダを削除した場合や、`theme.json` が壊れている場合は、既定のテーマで表示します
  （「サイト設定」にその旨が表示されます）。
- 付属以外のテーマも、プラグインと同じく別のリポジトリで管理して `include/themes/` に置けます。
