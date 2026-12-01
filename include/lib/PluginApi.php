<?php
declare(strict_types=1);

/**
 * プラグインに渡される窓口。boot / install 関数の引数として受け取ります。
 *
 * アクセス権（$access / $role）に指定できる値:
 *   'public' … 誰でも（会員限定サイトではログインした人）
 *   'login'  … ログインした人（閲覧者を含む）
 *   'author' / 'editor' / 'admin' … そのロール以上
 */
final class PluginApi
{
    /** 本体が使っているため、プラグインが登録できないパス */
    /** 本体が使うパス（プラグインのページには使えない） */
    public const RESERVED = ['/admin', '/media', '/login', '/logout', '/setup', '/assets', '/plugin-assets', '/theme-assets',
        '/post', '/category', '/tag', '/search'];

    public function __construct(
        public readonly string $id,
        public readonly string $dir,
    ) {
    }

    /* ---------------- ページの追加 ---------------- */

    /** 閲覧側のページを追加。$path の {name} はハンドラの引数 $name として渡される */
    public function route(string $method, string $path, Closure $handler, string $access = 'public'): void
    {
        $method = strtoupper($method);
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new InvalidArgumentException("未対応のメソッドです: $method");
        }
        if (!preg_match('#^/[A-Za-z0-9_\-./{}]*$#', $path)) {
            throw new InvalidArgumentException("パスが正しくありません: $path");
        }
        foreach (self::RESERVED as $r) {
            if ($path === $r || str_starts_with($path, $r . '/') || $path === '/') {
                throw new InvalidArgumentException("このパスは本体で使われています: $path");
            }
        }
        $this->checkAccess($access);
        Plugins::addRoute($this->id, $method, $path, $handler, $access);
    }

    public function get(string $path, Closure $handler, string $access = 'public'): void
    {
        $this->route('GET', $path, $handler, $access);
    }

    public function post(string $path, Closure $handler, string $access = 'public'): void
    {
        $this->route('POST', $path, $handler, $access);
    }

    /**
     * 管理画面のページを追加（/admin/plugin/{ID}/{slug}）。メニューにも表示される。
     * GET と POST の両方でハンドラが呼ばれるので、$_SERVER['REQUEST_METHOD'] で分岐する。
     */
    public function adminPage(string $slug, string $label, Closure $handler, string $role = 'admin'): void
    {
        if ($slug !== '' && !preg_match('/^[a-z0-9][a-z0-9_\-]{0,39}$/', $slug)) {
            throw new InvalidArgumentException("slug が正しくありません: $slug");
        }
        $this->checkAccess($role);
        Plugins::addAdminPage($this->id, $slug, $label, $handler, $role === 'public' ? 'author' : $role);
    }

    /** サイドバーにウィジェットを追加。$render は HTML 文字列を返す（空文字なら表示しない） */
    public function widget(string $title, Closure $render, int $order = 50, string $access = 'public'): void
    {
        $this->checkAccess($access);
        Plugins::addWidget($this->id, $title, $render, $order, $access);
    }

    /** ヘッダーのメニューにリンクを追加 */
    public function navLink(string $label, string $path, string $access = 'public'): void
    {
        $this->checkAccess($access);
        Plugins::addNavLink($this->id, $label, $path, $access);
    }

    /**
     * 認証方式を追加する（書き方は include/plugins/README.md の「認証プラグイン」を参照）。
     *
     * $key はユーザーの auth_type に保存される値（半角英小文字・数字・_ で 20 文字以内。'local' は不可）。
     * $def の項目:
     *   'label'         表示名（ユーザー一覧のバッジなど）。必須
     *   'type'          'form'（ユーザー名＋パスワード）か 'redirect'（外部 IdP へ移動してコールバックで戻る）
     *   'modes'         使うサイトモード。既定は ['public']。会員限定サイトでも使うなら ['public', 'private']
     *   'lead'          ログイン画面の説明文（form 型）
     *   'button'        ログイン画面のボタンの文字（redirect 型）
     *   'normalize'     fn(string $username): ?string  入力されたユーザー名の正規化。形式が違えば null（任意）
     *   'username_hint' 管理画面の事前登録で、ユーザー名の欄に出す説明（例: 'Google アカウントのメールアドレス'）
     *   'authenticate'  fn(string $username, string $password): ?array  form 型。必須
     *   'start'         fn(string $callbackUrl, string $state): never     redirect 型。IdP へリダイレクトする。必須
     *   'callback'      fn(string $state): ?array                         redirect 型。IdP からの結果を確認する。必須
     *   'auto_register' 初めてログインした人を自動登録するか（既定 true）
     *   'default_role'  自動登録するときのロール。'author'（投稿者・既定）・'editor'（編集者）・'viewer'（閲覧者）
     *
     * authenticate / callback は成功時に ['username' => ..., 'display_name' => ..., 'email' => ...] を返す。
     * ID・パスワード違いなどは null、サーバーと通信できないときは RuntimeException を投げる。
     */
    public function authProvider(string $key, array $def): void
    {
        if (!preg_match('/^[a-z][a-z0-9_]{0,19}$/', $key) || $key === 'local') {
            throw new InvalidArgumentException("認証方式のキーが正しくありません: $key");
        }
        $type = $def['type'] ?? 'form';
        if (!in_array($type, ['form', 'redirect'], true)) {
            throw new InvalidArgumentException("認証方式の type が正しくありません: $type");
        }
        $need = $type === 'form' ? ['authenticate'] : ['start', 'callback'];
        foreach ($need as $fn) {
            if (!isset($def[$fn]) || !($def[$fn] instanceof Closure)) {
                throw new InvalidArgumentException("認証方式 $key には '$fn' 関数が必要です。");
            }
        }
        if (isset($def['normalize']) && !($def['normalize'] instanceof Closure)) {
            throw new InvalidArgumentException("認証方式 $key の 'normalize' は関数で指定してください。");
        }
        $role = $def['default_role'] ?? 'author';
        if (!in_array($role, Auth::EXTERNAL_ROLES, true)) {
            throw new InvalidArgumentException("認証方式 $key の 'default_role' は 'author'・'editor'・'viewer' のどれかにしてください。");
        }
        $modes = array_values(array_intersect((array) ($def['modes'] ?? ['public']), ['public', 'private']));
        if (!$modes) {
            throw new InvalidArgumentException("認証方式 $key の 'modes' が正しくありません。");
        }
        Plugins::addAuthProvider($this->id, $key, [
            'key'           => $key,
            'plugin'        => $this->id,
            'label'         => (string) ($def['label'] ?? $key),
            'type'          => $type,
            'modes'         => $modes,
            'lead'          => (string) ($def['lead'] ?? ''),
            'button'        => (string) ($def['button'] ?? (($def['label'] ?? $key) . ' でログイン')),
            'normalize'     => $def['normalize'] ?? null,
            'username_hint' => (string) ($def['username_hint'] ?? (($def['label'] ?? $key) . ' でのユーザー名')),
            'authenticate'  => $def['authenticate'] ?? null,
            'start'         => $def['start'] ?? null,
            'callback'      => $def['callback'] ?? null,
            'auto_register' => (bool) ($def['auto_register'] ?? true),
            'default_role'  => $role,
        ]);
    }

    /**
     * 管理者がユーザーを削除したときに呼ばれる関数を登録する（削除後に呼ばれる）。
     * $fn は fn(array $user): void。$user は削除したユーザーの行（id / username / auth_type など）。
     * プラグインがユーザーに結び付けて持っているデータの後片付けに使う。
     */
    public function onUserDeleted(Closure $fn): void
    {
        Plugins::addUserDeletedHook($this->id, $fn);
    }

    /**
     * トップページ（/）の候補を追加する。管理画面の「サイト設定 → トップページ」で選ばれると、
     * / を開いたときに $render が呼ばれる（view() などで画面を出す）。$key はプラグインの中で一意な名前。
     */
    public function frontPage(string $key, string $label, Closure $render): void
    {
        if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $key)) {
            throw new InvalidArgumentException("トップページのキーが正しくありません: $key");
        }
        Plugins::addFrontPage($this->id, $key, $label, $render);
    }

    /** トップページの候補のキー（サイト設定に保存される値）。frontPage() の $key から作る */
    public function frontPageKey(string $key): string
    {
        return 'plugin:' . $this->id . ':' . $key;
    }

    /**
     * 本体やプラグインのどのページにも当たらなかった GET を受け取る関数を登録する。
     * $handler は fn(string $path): bool。受け取るなら画面を出して終了し（view() など）、受け取らないなら false を返す。
     * 固定ページを /about のような直下の URL で出すときなどに使う（本体・プラグインのページが常に優先される）。
     */
    public function fallback(Closure $handler): void
    {
        Plugins::addFallback($this->id, $handler);
    }

    /** このリクエストのページに CSS / JS を読み込む（assets/ 内のファイル） */
    public function addStyle(string $file): void
    {
        Plugins::addStyle($this->asset($file));
    }

    public function addScript(string $file): void
    {
        Plugins::addScript($this->asset($file));
    }

    /* ---------------- 表示 ---------------- */

    /** 閲覧側のレイアウトで views/{$template}.php を表示して終了 */
    public function view(string $template, array $vars = [], string $title = ''): never
    {
        $vars += ['api' => $this, 'title' => $title];
        $vars['content'] = $this->render($template, $vars);
        echo render('front/layout', $vars);
        exit;
    }

    /** 管理画面のレイアウトで views/{$template}.php を表示して終了 */
    public function adminView(string $template, array $vars = [], string $title = ''): never
    {
        $vars += ['api' => $this, 'title' => $title];
        $vars['content'] = $this->render($template, $vars);
        echo render('admin/layout', $vars);
        exit;
    }

    /** views/{$template}.php を描画して文字列で返す（ウィジェットなど） */
    public function render(string $template, array $vars = []): string
    {
        if (!preg_match('#^[A-Za-z0-9_\-/]+$#', $template) || str_contains($template, '..')) {
            throw new InvalidArgumentException("テンプレート名が正しくありません: $template");
        }
        // 使用中のテーマに views/plugins/{ID}/{$template}.php があればそちら
        $file = Theme::pluginViewFile($this->id, $template) ?? $this->dir . '/views/' . $template . '.php';
        return render_file($file, $vars + ['api' => $this]);
    }

    /* ---------------- URL ---------------- */

    /** サイト内の URL（設置パス付き） */
    public function url(string $path = '/', array $query = []): string
    {
        return url($path, $query);
    }

    /** このプラグインの管理ページの URL */
    public function adminUrl(string $slug = '', array $query = []): string
    {
        return url('/admin/plugin/' . $this->id . ($slug !== '' ? '/' . $slug : ''), $query);
    }

    /** assets/ 内のファイルの URL */
    public function asset(string $file): string
    {
        $abs = $this->dir . '/assets/' . ltrim($file, '/');
        $ver = is_file($abs) ? (string) filemtime($abs) : '0';
        return url('/plugin-assets/' . $this->id . '/' . ltrim($file, '/')) . '?v=' . $ver;
    }

    /* ---------------- データ ---------------- */

    public function db(): PDO
    {
        return db();
    }

    /** このプラグイン用のテーブル名（plg_{ID}_{name}）。他と名前がぶつからないように使う */
    public function table(string $name): string
    {
        if (!preg_match('/^[a-z0-9_]+$/', $name)) {
            throw new InvalidArgumentException("テーブル名が正しくありません: $name");
        }
        return 'plg_' . str_replace('-', '_', $this->id) . '_' . $name;
    }

    /** このプラグイン用の設定値（settings テーブルに保存） */
    public function setting(string $key, string $default = ''): string
    {
        $v = App::setting('plugin.' . $this->id . '.' . $key);
        return $v !== '' ? $v : $default;
    }

    public function saveSetting(string $key, string $value): void
    {
        App::saveSetting('plugin.' . $this->id . '.' . $key, $value);
    }

    /**
     * config.php の 'plugins' => ['{ID}' => [...]] の値（ドット区切りで指定）。
     * 秘密情報（クライアントシークレットなど）は DB ではなくこちらに書く。
     */
    public function config(string $key = '', mixed $default = null): mixed
    {
        return App::config('plugins.' . $this->id . ($key !== '' ? '.' . $key : ''), $default);
    }

    /* ---------------- ユーザー ---------------- */

    public function user(): ?array
    {
        return current_user();
    }

    /** 'login' / 'author' / 'editor' / 'admin' の権限があるか */
    public function can(string $access): bool
    {
        return Plugins::canAccess($access);
    }

    private function checkAccess(string $access): void
    {
        if (!in_array($access, ['public', 'login', 'author', 'editor', 'admin'], true)) {
            throw new InvalidArgumentException("アクセス権の指定が正しくありません: $access");
        }
    }
}
