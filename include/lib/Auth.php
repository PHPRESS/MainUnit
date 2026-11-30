<?php
declare(strict_types=1);

/**
 * ログイン状態と権限の管理
 *
 * ロール: admin（管理者・ローカルアカウント） > editor（編集者） > author（投稿者） > viewer（閲覧者）
 * 閲覧者はログインしてサイトを見る・コメントするだけで、管理画面は自分のアカウントのページしか使えません。
 *
 * 認証方式:
 *   - ローカルアカウント（管理者）… 本体。プラグインが壊れていても必ずログインできる
 *   - それ以外 … 認証プラグイン（PluginApi::authProvider()）。AD（LDAP）はプラグイン ldap-auth
 * プラグインのユーザーは初回ログイン時に自動登録されます（auth_type = 認証方式のキー。ロールは方式の default_role、既定は投稿者）。
 */
final class Auth
{
    public const ROLES = ['admin' => 3, 'editor' => 2, 'author' => 1, 'viewer' => 0];
    /** 認証プラグインのユーザーに付けられるロール（管理者はローカルアカウントのみ） */
    public const EXTERNAL_ROLES = ['editor', 'author', 'viewer'];

    /** 入力値を認証プラグインのユーザーのロールに（不正な値は $default） */
    public static function externalRole(string $role, string $default = 'author'): string
    {
        return in_array($role, self::EXTERNAL_ROLES, true) ? $role : $default;
    }

    /** 同じユーザー名・同じ IP からの失敗の上限（他人の IP からの失敗では本人はロックされない） */
    private const MAX_FAIL_PER_USER_IP = 5;
    /** 同じ IP からの失敗の上限（ユーザー名を問わない） */
    private const MAX_FAIL_PER_IP = 20;
    /** 同じユーザー名への失敗の上限（IP を問わない）。多数の IP からの総当たりを止める最後の歯止め */
    private const MAX_FAIL_PER_USER = 100;
    private const LOCK_SECONDS = 900;
    /** redirect 型の認証で、IdP から戻るまでの制限時間 */
    private const STATE_TTL = 600;

    private const MSG_INVALID = 'ユーザー名またはパスワードが正しくありません。';
    private const MSG_LOCKED = 'ログインの失敗が続いたため一時的にロックしています。15 分ほど待ってから再度お試しください。';
    private const MSG_DISABLED = 'このアカウントは無効化されています。管理者にお問い合わせください。';

    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }

        $id = $_SESSION['uid'] ?? null;
        if (!$id) {
            self::$loaded = true;
            return null;
        }
        $lifetime = (int) App::config('session_lifetime', 28800);
        if (time() - (int) ($_SESSION['last_seen'] ?? 0) > $lifetime) {
            self::logout();
            return null;
        }
        $user = db_one('SELECT * FROM users WHERE id = ? AND is_active = 1', [(int) $id]);
        if ($user && $user['auth_type'] !== 'local' && !Plugins::booted()) {
            // プラグインの起動中（認証方式がまだ揃っていない）は判定を保留し、結果を覚えない
            return $user;
        }
        self::$loaded = true;
        // ローカルアカウント以外は、今のサイトモードで有効な認証方式のユーザーだけ
        if (!$user || ($user['auth_type'] !== 'local' && self::provider((string) $user['auth_type']) === null)) {
            self::logout();
            return null;
        }
        $_SESSION['last_seen'] = time();
        return self::$user = $user;
    }

    public static function atLeast(string $role): bool
    {
        $user = self::user();
        return $user !== null && (self::ROLES[$user['role']] ?? 0) >= (self::ROLES[$role] ?? PHP_INT_MAX);
    }

    public static function canEditPost(array $post): bool
    {
        $user = self::user();
        return $user !== null && (self::atLeast('editor') || (int) $post['author_id'] === (int) $user['id']);
    }

    public static function canDeleteMedia(array $media): bool
    {
        $user = self::user();
        return $user !== null && (self::atLeast('editor') || (int) $media['uploaded_by'] === (int) $user['id']);
    }

    /* ---------------------------------------------------------------
     * 認証方式
     * --------------------------------------------------------------- */

    /** 今のサイトモードで使える認証方式（プラグイン）。$type で 'form' / 'redirect' に絞れる */
    public static function providers(?string $type = null): array
    {
        $list = Plugins::authProviders();
        return $type === null ? $list : array_filter($list, static fn(array $p) => $p['type'] === $type);
    }

    public static function provider(string $key): ?array
    {
        return Plugins::authProviders()[$key] ?? null;
    }

    /** auth_type の表示名（無効なプラグインのものはキーをそのまま） */
    public static function typeLabel(string $authType): string
    {
        if ($authType === 'local') {
            return 'ローカル';
        }
        return (string) (Plugins::authProviders(false)[$authType]['label'] ?? $authType);
    }

    /** 認証方式のユーザー名の正規化（normalize が無ければ前後の空白を除くだけ） */
    public static function normalizeUsername(array $provider, string $username): ?string
    {
        $username = trim($username);
        if ($provider['normalize'] instanceof Closure) {
            $n = ($provider['normalize'])($username);
            return is_string($n) && $n !== '' ? $n : null;
        }
        return $username !== '' && mb_strlen($username) <= 190 ? $username : null;
    }

    /* ---------------------------------------------------------------
     * ログイン
     * --------------------------------------------------------------- */

    /** ユーザー名＋パスワードでログインを試みる。成功時 null、失敗時はエラーメッセージ */
    public static function attempt(string $username, string $password): ?string
    {
        $username = trim($username);
        $ip = self::ip();
        if ($username === '' || $password === '') {
            return 'ユーザー名とパスワードを入力してください。';
        }
        // ロックは、入力したままの名前と、各認証方式で正規化した名前（"EXAMPLE	aro" → "taro" など）のどれでも数える。
        // 書き方を変えて同じアカウントを何度も試せないようにするため
        $lockNames = self::lockNames($username);
        if (self::isLocked($lockNames, $ip)) {
            return self::MSG_LOCKED;
        }

        // 1. ローカルアカウント（管理者）。同じユーザー名があればプラグインには回さない
        $local = db_one("SELECT * FROM users WHERE auth_type = 'local' AND username = ?", [$username]);
        if ($local) {
            if ((int) $local['is_active'] === 1 && $local['password_hash']
                && password_verify($password, (string) $local['password_hash'])) {
                if (password_needs_rehash((string) $local['password_hash'], PASSWORD_DEFAULT)) {
                    db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $local['id']]);
                }
                self::login($local, $lockNames);
                return null;
            }
            self::recordFailure($lockNames[0], $ip);
            return self::MSG_INVALID;
        }
        // ローカルアカウントが無くても同じだけ時間をかけ、応答時間から管理者のユーザー名を推測されないようにする
        password_verify($password, self::dummyHash());

        // 2. 認証プラグイン（form 型）を登録順に
        $commError = null;
        foreach (self::providers('form') as $key => $p) {
            try {
                $name = self::normalizeUsername($p, $username);
                if ($name === null) {
                    continue;
                }
                $info = ($p['authenticate'])($name, $password);
            } catch (RuntimeException $e) {
                error_log("Auth [$key] error: " . $e->getMessage());
                $commError ??= $p['label'] . ' の認証サーバーとの通信に失敗しました。時間をおいて再度お試しください。';
                continue;
            } catch (Throwable $e) {
                // プラグインの不具合でもログイン画面ごと落とさない
                error_log("Auth [$key] failed: " . $e);
                continue;
            }
            if (is_array($info)) {
                return self::loginExternal($p, $info, $lockNames);
            }
        }
        if ($commError !== null) {
            return $commError;   // 通信エラーは失敗回数に数えない
        }
        self::recordFailure($lockNames[0], $ip);
        return self::MSG_INVALID;
    }

    /**
     * ロックの判定に使う名前（小文字）。先頭が失敗を記録する名前で、
     * 最初の認証方式で正規化できればその名前、できなければ入力したままの名前。
     *
     * @return non-empty-list<string>
     */
    private static function lockNames(string $username): array
    {
        $names = [];
        foreach (self::providers('form') as $p) {
            try {
                $n = self::normalizeUsername($p, $username);
            } catch (Throwable) {
                $n = null;
            }
            if ($n !== null) {
                $names[] = mb_strtolower($n);
            }
        }
        $names[] = mb_strtolower($username);
        return array_values(array_unique($names));
    }

    /**
     * 存在しないユーザーのときに照合するダミーのハッシュ（どのパスワードとも一致しない）。
     * 毎回 password_hash() で作ると、その分だけ遅くなって逆に差が出るので、作り置きを使う。
     */
    private static function dummyHash(): string
    {
        return '$2y$12$DSaeDfqJgPTwChImOogjY.aM8RPw8Rcftcy4MWbLADiUDkPsCAUIS';
    }

    /**
     * redirect 型：IdP へ移動する。戻り先（state）をセッションに保存して provider の start() を呼ぶ。
     * 失敗時はエラーメッセージを返す（成功時は start() がリダイレクトして終了する）。
     */
    public static function startRedirect(string $key, string $next): string
    {
        $p = self::provider($key);
        if ($p === null || $p['type'] !== 'redirect') {
            abort(404);
        }
        if (self::isIpLocked(self::ip())) {
            return self::MSG_LOCKED;
        }
        $state = bin2hex(random_bytes(16));
        $_SESSION['_auth_state'] = ['key' => $key, 'state' => $state, 'next' => $next, 'at' => time()];
        try {
            ($p['start'])(absolute_url('/login/' . $key . '/callback'), $state);
        } catch (Throwable $e) {
            error_log("Auth [$key] start failed: " . $e);
            unset($_SESSION['_auth_state']);
            return $p['label'] . ' のログイン画面に移動できませんでした。時間をおいて再度お試しください。';
        }
        error_log("Auth [$key] start() did not redirect.");
        return $p['label'] . ' のログイン画面に移動できませんでした。';
    }

    /**
     * redirect 型：IdP から戻ってきたときの処理。state を確認してから provider の callback() を呼ぶ。
     *
     * @return array{error:?string,next:string}
     */
    public static function finishRedirect(string $key): array
    {
        $p = self::provider($key);
        if ($p === null || $p['type'] !== 'redirect') {
            abort(404);
        }
        $saved = $_SESSION['_auth_state'] ?? null;
        unset($_SESSION['_auth_state']);
        $next = is_array($saved) ? (string) ($saved['next'] ?? '') : '';
        $ip = self::ip();
        if (self::isIpLocked($ip)) {
            return ['error' => self::MSG_LOCKED, 'next' => $next];
        }
        $given = $_GET['state'] ?? $_POST['state'] ?? $_POST['RelayState'] ?? '';
        if (!is_array($saved) || ($saved['key'] ?? '') !== $key || time() - (int) ($saved['at'] ?? 0) > self::STATE_TTL
            || !is_string($given) || !hash_equals((string) $saved['state'], $given)) {
            self::recordFailure('', $ip);
            return ['error' => 'ログインの有効期限が切れたか、不正なリクエストです。もう一度ログインしてください。', 'next' => $next];
        }
        try {
            $info = ($p['callback'])((string) $saved['state']);
        } catch (RuntimeException $e) {
            error_log("Auth [$key] error: " . $e->getMessage());
            return ['error' => $p['label'] . ' の認証サーバーとの通信に失敗しました。時間をおいて再度お試しください。', 'next' => $next];
        } catch (Throwable $e) {
            error_log("Auth [$key] callback failed: " . $e);
            return ['error' => $p['label'] . ' でのログインに失敗しました。', 'next' => $next];
        }
        if (!is_array($info)) {
            self::recordFailure('', $ip);
            return ['error' => $p['label'] . ' でのログインに失敗しました。', 'next' => $next];
        }
        return ['error' => self::loginExternal($p, $info, []), 'next' => $next];
    }

    /**
     * 認証プラグインで本人確認できたユーザーをログインさせる（共通処理）。
     * 無効ユーザーは拒否、既存ユーザーは表示名・メールを更新、未登録なら default_role のロールで自動登録。
     */
    /** @param list<string> $lockNames 成功したら失敗回数を消す名前（フォーム型のみ） */
    private static function loginExternal(array $p, array $info, array $lockNames): ?string
    {
        $username = is_string($info['username'] ?? null) ? self::normalizeUsername($p, $info['username']) : null;
        if ($username === null) {
            error_log("Auth [{$p['key']}] returned no username.");
            return self::MSG_INVALID;
        }
        $displayName = mb_substr(trim((string) ($info['display_name'] ?? '')), 0, 50);
        $displayName = $displayName !== '' ? $displayName : $username;
        $email = mb_substr(trim((string) ($info['email'] ?? '')), 0, 190);

        $user = db_one('SELECT * FROM users WHERE auth_type = ? AND username = ?', [$p['key'], $username]);
        if ($user) {
            if ((int) $user['is_active'] !== 1) {
                return self::MSG_DISABLED;
            }
            db_exec('UPDATE users SET display_name = ?, email = ? WHERE id = ?', [$displayName, $email, $user['id']]);
            $user['display_name'] = $displayName;
            $user['email'] = $email;
        } elseif ($p['auto_register']) {
            db_exec(
                "INSERT INTO users (username, display_name, email, role, auth_type, is_active, created_at)
                 VALUES (?, ?, ?, ?, ?, 1, ?)",
                [$username, $displayName, $email, $p['default_role'], $p['key'], now()]
            );
            $user = db_one('SELECT * FROM users WHERE id = ?', [(int) db()->lastInsertId()]);
        } else {
            return 'このアカウントは登録されていません。管理者にお問い合わせください。';
        }
        self::login($user, $lockNames);
        return null;
    }

    /** @param list<string> $lockNames 成功したので、この IP での失敗回数を消す名前 */
    public static function login(array $user, array $lockNames = []): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $user['id'];
        $_SESSION['last_seen'] = time();
        unset($_SESSION['_csrf'], $_SESSION['_auth_state']);
        db_exec('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $user['id']]);
        foreach ($lockNames as $name) {
            if ($name !== '') {
                // 消すのはこの IP の分だけ（ほかの IP からの総当たりの記録は残す）
                db_exec('DELETE FROM login_attempts WHERE username = ? AND ip = ?', [$name, self::ip()]);
            }
        }
        self::$user = $user;
        self::$loaded = true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$user = null;
        self::$loaded = true;
    }

    /* ---------------------------------------------------------------
     * ログイン失敗のロック（15 分間に、同じユーザー名・同じ IP で 5 回、同じ IP で 20 回、同じユーザー名で 100 回）。
     * ユーザー名だけで数えると、他人がわざと失敗するだけで本人（管理者など）をロックできてしまうので、
     * ふだんのロックはユーザー名と IP の組み合わせで数える。
     * --------------------------------------------------------------- */

    private static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /** @param list<string> $names lockNames() */
    private static function isLocked(array $names, string $ip): bool
    {
        $since = time() - self::LOCK_SECONDS;
        db_exec('DELETE FROM login_attempts WHERE attempted_at < ?', [$since]);
        $in = implode(',', array_fill(0, count($names), '?'));
        $byUserIp = (int) db_val("SELECT COUNT(*) FROM login_attempts WHERE username IN ($in) AND ip = ? AND attempted_at >= ?", [...$names, $ip, $since]);
        if ($byUserIp >= self::MAX_FAIL_PER_USER_IP || self::isIpLocked($ip)) {
            return true;
        }
        $byUser = (int) db_val("SELECT COUNT(*) FROM login_attempts WHERE username IN ($in) AND attempted_at >= ?", [...$names, $since]);
        return $byUser >= self::MAX_FAIL_PER_USER;
    }

    private static function isIpLocked(string $ip): bool
    {
        $since = time() - self::LOCK_SECONDS;
        return (int) db_val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at >= ?', [$ip, $since]) >= self::MAX_FAIL_PER_IP;
    }

    /** $username が空なら IP だけの記録（redirect 型の失敗） */
    private static function recordFailure(string $username, string $ip): void
    {
        db_exec('INSERT INTO login_attempts (username, ip, attempted_at) VALUES (?, ?, ?)', [mb_strtolower($username), $ip, time()]);
    }
}
