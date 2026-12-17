# プラグインの作り方

`include/plugins/{ID}/plugin.php` を置くと、管理画面の「プラグイン」に表示されます。
「有効にする」を押すと動き始めます。無効にしても、プラグインが保存したデータは消えません。

- ID（フォルダ名）は半角英小文字・数字・`-`・`_` で 40 文字以内
- プラグインは PHP のコードなので、**信頼できるものだけ**を置いてください（管理画面からはアップロードできません）

## フォルダ構成

```
include/plugins/my-plugin/
├─ plugin.php        必須。設定と処理を return する
├─ views/            テンプレート（$api->view() / render() で使う）
└─ assets/           CSS・JS・画像（/plugin-assets/my-plugin/... で配信される）
```

## plugin.php の最小例

```php
<?php
declare(strict_types=1);

return [
    'name'        => 'こんにちは',
    'version'     => '1.0.0',
    'description' => 'サンプル',
    'author'      => 'あなたの名前',

    // 任意：有効にしたとき 1 回だけ呼ばれる（テーブル作成など。何度呼ばれても大丈夫な書き方に）
    'install' => static function (PluginApi $api): void {
        $api->db()->exec('CREATE TABLE IF NOT EXISTS ' . $api->table('items') . ' (id INTEGER PRIMARY KEY, name TEXT)');
    },

    // 必須：有効な間、毎リクエスト呼ばれる。ここでページやウィジェットを登録する
    'boot' => static function (PluginApi $api): void {
        $api->navLink('こんにちは', '/hello');
        $api->get('/hello', static function () use ($api): void {
            $api->view('hello', ['name' => 'World'], 'こんにちは');   // views/hello.php を表示
        });
    },
];
```

## PluginApi でできること

| メソッド | 内容 |
|---|---|
| `get($path, $fn, $access)` / `post(...)` | 閲覧側のページを追加。`/events/{id}` の `{id}` は `$fn(string $id)` に渡る。POST は CSRF トークンを自動で確認 |
| `adminPage($slug, $label, $fn, $role)` | 管理画面にページを追加（`/admin/plugin/{ID}/{slug}`）。メニューにも出る。GET と POST の両方で呼ばれる |
| `widget($title, $fn, $order, $access)` | サイドバーにウィジェットを追加。`$fn` は HTML を返す（空文字なら非表示） |
| `navLink($label, $path, $access)` | ヘッダーのメニューにリンクを追加 |
| `frontPage($key, $label, $fn)` | トップページ（`/`）の候補を追加。「サイト設定 → トップページとブログ」で選ばれると、`/` で `$fn` が呼ばれる（`view()` などで表示）。保存される値は `frontPageKey($key)` |
| `fallback($fn)` | 本体やプラグインのどのページにも当たらなかった GET を受け取る。`$fn(string $path): bool` で、受け取るなら表示して終了、受け取らないなら `false`（`/about` のような直下の URL に使う。`Plugins::pathTaken($path)` で本体などと重ならないか確かめられる） |
| `view($tpl, $vars, $title)` / `adminView(...)` | `views/{$tpl}.php` をサイト／管理画面のレイアウトで表示して終了 |
| `render($tpl, $vars)` | テンプレートを文字列で返す（ウィジェット用） |
| `addStyle($file)` / `addScript($file)` | そのページに `assets/` の CSS・JS を読み込む |
| `url($path)` / `adminUrl($slug)` / `asset($file)` | 設置パス付きの URL |
| `db()` / `table($name)` | PDO と、他とぶつからないテーブル名（`plg_{ID}_{name}`） |
| `setting($key)` / `saveSetting($key, $value)` | プラグイン専用の設定値 |
| `user()` / `can($access)` | ログイン中のユーザーと権限の確認 |
| `authProvider($key, $def)` | ログイン方法（認証方式）を追加。下の「認証プラグイン」を参照 |
| `config($key)` | `config.php` の `'plugins' => ['{ID}' => [...]]` の値（秘密情報用） |
| `onUserDeleted($fn)` | 管理者がユーザーを削除した後に `$fn(array $user)` が呼ばれる。プラグインがユーザーに結び付けて持っているデータの後片付けに使う |

`$access` / `$role` には `'public'`（誰でも）・`'login'`（ログインした人。閲覧者を含む）・`'author'`・`'editor'`・`'admin'` を指定します。
閲覧者は管理画面に入れないので、`adminPage()` は `'author'` 以上になります。
会員限定サイトでは、`'public'` でもログインしていない人は見られません。

テンプレートの中では `$api` が使えます。本体のヘルパー（`e()` でのエスケープ、`csrf_field()`、`flash()`、`redirect()`、`db_all()` など）もそのまま使えます。
**出力するときは必ず `e()` でエスケープしてください。**

## 注意

- `/admin`・`/post`・`/media`・`/login` など本体が使っているパスは登録できません。
- 本体のページの見た目に合わせたいときは、`page-heading`・`entry`・`btn`・`form-control`・`widget-list` などの本体の CSS クラスが使えます。
- インラインの `<script>` や `style` 属性は CSP で禁止されています。JS・CSS は `assets/` に置いて `addScript()` / `addStyle()` で読み込んでください。
- CSS の色は、`var(--c-text)`・`var(--c-surface)`・`var(--c-border)`・`var(--c-primary)` などの本体の CSS 変数を使ってください。
  サイトの[テーマ](../themes/README.md)（ダークテーマなど）を変えたときも、見た目が合うようになります。
- テーマで `views/plugins/{プラグインID}/{テンプレート名}.php` を用意すると、`$api->render()` / `$api->view()` のテンプレートが差し替えられます。
  テンプレートに渡す変数の名前を変えるときは注意してください。

## 認証プラグイン

`$api->authProvider($key, $def)` でログイン方法を追加できます。

- `$key` はユーザーの `auth_type` に保存される値です（半角英小文字・数字・`_` で 20 文字以内。`local` は使えません）。
  同じ人は「`auth_type` ＋ユーザー名」で見分けるので、**一度運用を始めたらキーを変えないでください**。
- 管理者のローカルアカウントは本体が最初に確認します。同じユーザー名のローカルアカウントがあれば、プラグインには回しません。
- 次のことは本体が行うので、プラグインで書く必要はありません。
  - ログイン失敗のロック（15 分間に、同じユーザー名・同じ IP で 5 回、同じ IP で 20 回、同じユーザー名で 100 回）
  - CSRF の確認（リダイレクト型のコールバックは代わりに `state` を確認）
  - 「無効」ユーザーの拒否
  - 初回ログイン時の自動登録（ロールは `default_role`）と、2 回目以降の表示名・メールアドレスの更新
  - ログイン（セッション ID の再生成）
- 例外を投げたり不具合があったりしても、ログに記録して次の方式に進みます。ログイン画面や管理者のログインは止まりません。

### $def の項目

| 項目 | 内容 |
|---|---|
| `label` | 表示名（ユーザー一覧のバッジ、エラーメッセージなど）。必須 |
| `type` | `'form'`（ユーザー名＋パスワード）か `'redirect'`（外部の認証サーバーへ移動）。既定は `'form'` |
| `modes` | 使うサイトモード。既定は `['public']`（一般公開サイト）。会員限定サイトでも使うなら `['public', 'private']` |
| `lead` | ログイン画面の説明文（フォーム型） |
| `button` | ログイン画面のボタンの文字（リダイレクト型）。既定は「{label} でログイン」 |
| `username_hint` | 管理画面の事前登録で、ユーザー名の欄に出す説明。既定は「{label} でのユーザー名」 |
| `normalize` | `fn(string $username): ?string`。ユーザー名の正規化（例: `DOMAIN\taro` → `taro`）。形式が違えば `null`。管理画面の事前登録でも使われる |
| `authenticate` | フォーム型で必須。`fn(string $username, string $password): ?array` |
| `start` | リダイレクト型で必須。`fn(string $callbackUrl, string $state): never`。IdP へリダイレクトして終了する |
| `callback` | リダイレクト型で必須。`fn(string $state): ?array`。IdP から戻ってきたときに呼ばれる |
| `auto_register` | 初めてログインした人を自動で登録するか。既定は `true`。`false` なら管理者が事前登録した人だけがログインできる |
| `default_role` | 自動登録するときのロール。`'author'`（投稿者・既定）・`'editor'`（編集者）・`'viewer'`（閲覧者）。管理者にはできない |

`authenticate` / `callback` の戻り値:

- 成功 … `['username' => 'taro', 'display_name' => '山田 太郎', 'email' => 'taro@example.com']`（`username` 以外は省略可）
- ID・パスワード違い、拒否 … `null`（失敗回数に数えます）
- サーバーと通信できない … `RuntimeException` を投げる（「通信に失敗しました」と表示し、失敗回数には数えません）

### フォーム型の例（外部 API でパスワードを確認）

```php
<?php
declare(strict_types=1);

return [
    'name'        => '社内 API 認証',
    'version'     => '1.0.0',
    'description' => '社内の認証 API でログインします。',
    'boot' => static function (PluginApi $api): void {
        $endpoint = (string) $api->config('endpoint', '');   // config.php の plugins.api-auth.endpoint
        if ($endpoint === '') {
            return;                                           // 未設定なら登録しない
        }
        $api->authProvider('apiauth', [
            'label'        => '社内アカウント',
            'type'         => 'form',
            'modes'        => ['public'],
            'lead'         => '社内アカウントでログインしてください。',
            'normalize'    => static fn(string $u): ?string => preg_match('/^[a-z0-9._-]{1,64}$/i', $u) ? strtolower($u) : null,
            'authenticate' => static function (string $username, string $password) use ($endpoint): ?array {
                $ctx = stream_context_create(['http' => [
                    'method' => 'POST', 'timeout' => 5, 'ignore_errors' => true,
                    'header' => "Content-Type: application/json\r\n",
                    'content' => json_encode(['user' => $username, 'password' => $password]),
                ]]);
                $body = @file_get_contents($endpoint, false, $ctx);
                if ($body === false) {
                    throw new RuntimeException('認証 API に接続できません');
                }
                $res = json_decode($body, true);
                return !empty($res['ok'])
                    ? ['username' => $username, 'display_name' => (string) ($res['name'] ?? ''), 'email' => (string) ($res['mail'] ?? '')]
                    : null;
            },
        ]);
    },
];
```

### リダイレクト型の例（OAuth 2.0 / OpenID Connect の骨組み）

完成した例は `google-auth` プラグインの `GoogleAuth.php` を参照してください。

ログイン画面に「{button}」のボタンが出ます。押すと `/login/{key}` → `start()` → IdP → `/login/{key}/callback` → `callback()` の順に進みます。
`state` は本体が作ってセッションに保存し、コールバックで照合します（`state` か SAML の `RelayState` で受け取ります。有効期限は 10 分）。

```php
'boot' => static function (PluginApi $api): void {
    $cfg = (array) $api->config();   // client_id / client_secret / authorize_url / token_url / userinfo_url
    $api->authProvider('oidc', [
        'label'  => '外部アカウント',
        'type'   => 'redirect',
        'button' => '外部アカウントでログイン',
        'start'  => static function (string $callbackUrl, string $state) use ($cfg): never {
            $_SESSION['oidc_redirect_uri'] = $callbackUrl;
            header('Location: ' . $cfg['authorize_url'] . '?' . http_build_query([
                'response_type' => 'code', 'client_id' => $cfg['client_id'], 'redirect_uri' => $callbackUrl,
                'scope' => 'openid email profile', 'state' => $state,
            ]), true, 302);
            exit;
        },
        'callback' => static function (string $state) use ($cfg): ?array {
            $code = $_GET['code'] ?? '';
            if (!is_string($code) || $code === '') {
                return null;                      // キャンセルなど
            }
            // ここで token_url に code を送ってトークンを受け取り、userinfo_url（または ID トークンの検証）で利用者を確認する。
            // 通信できなければ RuntimeException を投げる。
            $info = /* ... */ [];
            return ['username' => (string) $info['sub'], 'display_name' => (string) ($info['name'] ?? ''), 'email' => (string) ($info['email'] ?? '')];
        },
    ]);
},
```

- コールバック URL は `config.php` の `base_url` があればそれを使い、なければアクセスされたホスト名（Host ヘッダー）から作ります。IdP に登録するのは `{サイトの URL}/login/{key}/callback` です。
  リダイレクト型を使うサイトでは `base_url` を設定してください。特に、リダイレクト URI を厳密に照合しない IdP では、未設定だと認可コードが別のホストに送られるおそれがあります。
- IdP から POST で戻る方式（SAML の HTTP-POST など）は、セッションの Cookie が `SameSite=Lax` のため別サイトからの POST では送られず、`state` を照合できません。GET で戻る方式（OAuth/OIDC の既定）を使ってください。
- プラグインを無効にすると、その方式のユーザーはログインできなくなり、ログイン中の人も次のアクセスでログアウトされます。ユーザーのデータは残ります。

秘密情報が必要な方式では、`config.php` の `plugins.{ID}` に書いて `$api->config()` で読むようにしてください。
接続先などの秘密でない設定は、`adminPage()` で設定画面を作り、`setting()` / `saveSetting()` で DB に保存できます。

## プラグインの管理

プラグインは 1 つずつ別のリポジトリで管理しています（GitHub では `PHPRESS/Plg_{ID}`）。
本体のリポジトリは `include/plugins/` の中を管理しない（この README だけを含める）ので、
プラグインのリポジトリは `include/plugins/{ID}/` に直接 clone できます。

```
cd include/plugins
git clone https://github.com/PHPRESS/Plg_puzzle.git puzzle
```

フォルダ名はプラグインの ID にしてください。プラグインの README には、使い方と必要な本体の機能を書いてください。

## 書き方の参考になるプラグイン

- `google-auth` … 認証プラグイン（リダイレクト型）。OpenID Connect の認可コードフロー + PKCE + nonce。管理画面での設定
- `puzzle`・`wsame`・`game2048` … 下の `MiniGame` を使うミニゲーム
- `phpeb` … 既存の PHP ゲームの移植（移植の要点はプラグインの README）

### ミニゲームのランキング（MiniGame）

ミニゲームのプラグインは、本体の `MiniGame` クラス（`include/lib/MiniGame.php`）を使えます。
ゲームの画面（`views/game.php`）と `assets/game.js` を用意し、ゲームが終わったら `score`・`stage`・`gametime`（秒）を
`{path}/end` に POST するだけで（フォームには `<?= $g->playField() ?>` を入れる。画面を開くたびに出す使い捨てのトークンで、1 回の表示につき結果を 1 回だけ送れる）、結果画面・今月／これまでのランキング・サイドバーのウィジェットが使えます。
ランキングには、ログインしていない人も名前を入れて記録できます。設定の項目は `MiniGame` のコメントを参照してください。
