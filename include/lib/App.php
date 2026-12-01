<?php
declare(strict_types=1);

/**
 * 設定・DB 接続・サイト設定値を保持するアプリケーションコンテナ
 */
final class App
{
    /** schema.sql を変更したら 1 増やす（既存 DB に自動で反映される） */
    private const SCHEMA_VERSION = 4;

    private static array $config = [];
    private static ?PDO $db = null;
    private static ?array $settings = null;

    public static function init(array $config): void
    {
        self::$config = $config;
        error_reporting(E_ALL);
        ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
        ini_set('log_errors', '1');
        $logDir = DATA . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0770, true);
        }
        ini_set('error_log', $logDir . '/php-error.log');
        set_exception_handler([self::class, 'handleException']);
    }

    /** ドット区切りで設定値を取得（例: "plugins.my-oidc.client_id"） */
    public static function config(string $key, mixed $default = null): mixed
    {
        $value = self::$config;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public static function isPrivate(): bool
    {
        return self::config('site_mode') === 'private';
    }

    public static function db(): PDO
    {
        if (self::$db === null) {
            $path = (string) self::config('db_path', DATA . '/blog.sqlite');
            $dir = dirname($path);
            if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
                throw new RuntimeException('データベースのフォルダを作成できません: ' . $dir);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');

            // スキーマの作成・更新（schema.sql はすべて IF NOT EXISTS なので、既存 DB にも安全に流せる）
            $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
            if ($version < self::SCHEMA_VERSION) {
                if ($version > 0 && $version < 4) {
                    self::migrateUsersTable($pdo);
                }
                $pdo->exec((string) file_get_contents(INC . '/schema.sql'));
                $pdo->exec('ANALYZE');
                $pdo->exec('PRAGMA user_version = ' . self::SCHEMA_VERSION);
            }
            self::$db = $pdo;
        }
        return self::$db;
    }

    /**
     * users テーブルの CHECK 制約を schema.sql の定義に合わせる。
     *   v3: auth_type の CHECK（'local' / 'ldap' のみ）を外し、認証プラグインのキーを入れられるようにする
     *   v4: role に 'viewer'（閲覧者）を追加
     * SQLite は制約を変更できないので、テーブルを作り直す（ID・データはそのまま）。
     */
    private static function migrateUsersTable(PDO $pdo): void
    {
        $sql = (string) $pdo->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'users'")->fetchColumn();
        if ($sql === '' || (!str_contains($sql, "IN ('local', 'ldap')") && str_contains($sql, "'viewer'"))) {
            return;
        }
        if (!preg_match('/CREATE TABLE IF NOT EXISTS users \((.*?)\R\);/s', (string) file_get_contents(INC . '/schema.sql'), $m)) {
            throw new RuntimeException('schema.sql から users テーブルの定義を読み取れません。');
        }
        $cols = 'id, username, display_name, email, role, auth_type, password_hash, is_active, last_login_at, created_at';
        $pdo->exec('PRAGMA foreign_keys = OFF');
        try {
            $pdo->beginTransaction();
            $pdo->exec('CREATE TABLE users_new (' . $m[1] . "\n)");
            $pdo->exec("INSERT INTO users_new ($cols) SELECT $cols FROM users");
            $pdo->exec('DROP TABLE users');
            $pdo->exec('ALTER TABLE users_new RENAME TO users');
            if ($pdo->query('PRAGMA foreign_key_check')->fetch()) {
                throw new RuntimeException('users テーブルの移行後に外部キーの不整合が見つかりました。');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }

    /** サイト設定（管理画面で変更可能な値）。未設定なら config.php の値 */
    public static function setting(string $key): string
    {
        if (self::$settings === null) {
            self::$settings = [];
            foreach (self::db()->query('SELECT name, value FROM settings') as $row) {
                self::$settings[$row['name']] = (string) $row['value'];
            }
        }
        if (array_key_exists($key, self::$settings)) {
            return self::$settings[$key];
        }
        return match ($key) {
            'site_name'          => (string) self::config('site_name', 'ブログ'),
            'site_description'   => (string) self::config('site_description', ''),
            'comment_moderation' => self::isPrivate() ? '0' : '1',
            'posts_per_page'     => (string) self::config('posts_per_page', 10),
            'blog_enabled'       => '1',
            default              => '',
        };
    }

    public static function saveSetting(string $key, string $value): void
    {
        db_exec(
            'INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET value = excluded.value',
            [$key, $value]
        );
        self::$settings = null;
    }

    public static function handleException(Throwable $e): void
    {
        error_log((string) $e);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }
        $detail = !empty(self::$config['debug'])
            ? '<pre style="white-space:pre-wrap">' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>'
            : '<p>しばらくしてから再度お試しください。</p>';
        echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8"><title>エラー</title></head>'
            . '<body><h1>サーバーエラーが発生しました</h1>' . $detail . '</body></html>';
    }
}
