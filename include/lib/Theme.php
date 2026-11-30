<?php
declare(strict_types=1);

/**
 * テーマ（閲覧側の見た目）の切り替え
 *
 * テーマは include/themes/{ID}/ に置き、管理画面の「サイト設定」→「テーマ」で選びます
 * （作り方は include/themes/README.md を参照）。
 *
 *   include/themes/{ID}/
 *   ├─ theme.json          必須：{"name": "表示名", "description": "...", "version": "1.0.0", "author": "..."}
 *   ├─ assets/             /theme-assets/{ID}/... で配信する静的ファイル（CSS・画像・フォントなど）
 *   │  └─ css/theme.css    あれば本体の CSS の後に読み込む（CSS 変数の上書きなど）
 *   └─ views/              本体の include/views/ と同じ名前のファイルを置くと、そちらが使われる
 *      └─ plugins/{プラグインID}/  プラグインのテンプレート（views/ 内）の差し替え
 *
 * テーマに無いビュー・アセットは、本体の既定（include/views/、public/assets/）を使います。
 * テーマを選んでいない（既定のテーマ）ときは、本体の既定だけで表示します。
 * PHP のビューを含むため、テーマはプラグインと同じく信頼できるものだけを置いてください。
 */
final class Theme
{
    private const ID_PATTERN = '/^[a-z0-9][a-z0-9_\-]{0,39}$/';
    private const TEMPLATE_PATTERN = '#^[A-Za-z0-9_\-]+(/[A-Za-z0-9_\-]+)*$#';
    /** テーマの CSS（theme.json の "styles" が無いときに読み込むファイル） */
    private const DEFAULT_STYLES = ['css/theme.css'];

    /** 有効なテーマの ID（'' は既定のテーマ）。null は未確定 */
    private static ?string $active = null;
    /** @var array<string, ?array> 読み込んだ theme.json */
    private static array $manifests = [];

    public static function dir(): string
    {
        return INC . '/themes';
    }

    public static function validId(string $id): bool
    {
        return (bool) preg_match(self::ID_PATTERN, $id);
    }

    /** theme.json の内容（無い・壊れている場合は null） */
    public static function manifest(string $id): ?array
    {
        if (!array_key_exists($id, self::$manifests)) {
            $m = null;
            $file = self::dir() . '/' . $id . '/theme.json';
            if (self::validId($id) && is_file($file)) {
                $json = json_decode((string) file_get_contents($file), true);
                if (is_array($json)) {
                    $str = static fn(string $k): string => is_scalar($json[$k] ?? null) ? trim((string) $json[$k]) : '';
                    $styles = isset($json['styles']) && is_array($json['styles'])
                        ? array_values(array_filter($json['styles'], 'is_string'))
                        : self::DEFAULT_STYLES;
                    $m = [
                        'id'          => $id,
                        'name'        => $str('name') !== '' ? $str('name') : $id,
                        'description' => $str('description'),
                        'version'     => $str('version'),
                        'author'      => $str('author'),
                        'styles'      => $styles,
                    ];
                }
            }
            self::$manifests[$id] = $m;
        }
        return self::$manifests[$id];
    }

    /**
     * 置かれているテーマの一覧（名前順）
     *
     * @return list<array{id:string,name:string,description:string,version:string,author:string,styles:list<string>}>
     */
    public static function all(): array
    {
        $list = [];
        foreach (glob(self::dir() . '/*', GLOB_ONLYDIR) ?: [] as $path) {
            $m = self::manifest(basename($path));
            if ($m !== null) {
                $list[] = $m;
            }
        }
        usort($list, static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));
        return $list;
    }

    /** 使用中のテーマの ID。既定のテーマ・設定したテーマが見つからない場合は '' */
    public static function active(): string
    {
        if (self::$active === null) {
            $id = App::setting('theme');
            self::$active = $id !== '' && self::manifest($id) !== null ? $id : '';
        }
        return self::$active;
    }

    /** サイト設定で選んだテーマを保存（'' で既定のテーマ）。存在しないテーマなら false */
    public static function select(string $id): bool
    {
        if ($id !== '' && self::manifest($id) === null) {
            return false;
        }
        App::saveSetting('theme', $id);
        self::$active = $id;
        return true;
    }

    /* ---------------------------------------------------------------
     * ビュー
     * --------------------------------------------------------------- */

    /**
     * 本体のテンプレートのファイル。テーマに同じ名前のビューがあればそちら。
     * 管理画面（admin/）はテーマの対象外。
     */
    public static function viewFile(string $template): string
    {
        $core = INC . '/views/' . $template . '.php';
        $id = self::active();
        if ($id === '' || str_starts_with($template, 'admin/') || !preg_match(self::TEMPLATE_PATTERN, $template)) {
            return $core;
        }
        $file = self::dir() . '/' . $id . '/views/' . $template . '.php';
        return is_file($file) ? $file : $core;
    }

    /** プラグインのテンプレートをテーマで差し替える場合のファイル（views/plugins/{プラグインID}/...）。無ければ null */
    public static function pluginViewFile(string $plugin, string $template): ?string
    {
        $id = self::active();
        if ($id === '' || !preg_match(self::TEMPLATE_PATTERN, $template)) {
            return null;
        }
        $file = self::dir() . '/' . $id . '/views/plugins/' . $plugin . '/' . $template . '.php';
        return is_file($file) ? $file : null;
    }

    /* ---------------------------------------------------------------
     * アセット
     * --------------------------------------------------------------- */

    /** アセットの URL。テーマの assets/ に同じパスのファイルがあればそちら、無ければ本体（public/assets/） */
    public static function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $id = self::active();
        if ($id !== '' && !str_contains($path, '..')) {
            $file = self::dir() . '/' . $id . '/assets/' . $path;
            if (is_file($file)) {
                return url('/theme-assets/' . $id . '/' . $path) . '?v=' . filemtime($file);
            }
        }
        return asset($path);
    }

    /** 本体の CSS の後に読み込む、使用中のテーマの CSS の URL */
    public static function styles(): array
    {
        $id = self::active();
        if ($id === '') {
            return [];
        }
        $urls = [];
        foreach (self::manifest($id)['styles'] ?? [] as $path) {
            $path = ltrim($path, '/');
            $file = self::dir() . '/' . $id . '/assets/' . $path;
            if (!str_contains($path, '..') && str_ends_with(strtolower($path), '.css') && is_file($file)) {
                $urls[] = url('/theme-assets/' . $id . '/' . $path) . '?v=' . filemtime($file);
            }
        }
        return $urls;
    }

    /**
     * /theme-assets/{ID}/{ファイル} を配信（public/assets と同じく誰でも取得可能）。
     * 配信するのは assets/ 内の、決まった種類のファイルだけ（views/ や theme.json は出さない）。
     */
    public static function serveAsset(string $path): never
    {
        if (!preg_match('#^/theme-assets/([a-z0-9][a-z0-9_\-]{0,39})/([A-Za-z0-9_\-./]+)$#', $path, $m)
            || str_contains($m[2], '..') || self::manifest($m[1]) === null) {
            abort(404);
        }
        $base = realpath(self::dir() . '/' . $m[1] . '/assets');
        $file = $base ? realpath($base . '/' . $m[2]) : false;
        $ext = strtolower(pathinfo((string) $file, PATHINFO_EXTENSION));
        if (!$file || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file) || !isset(Plugins::ASSET_TYPES[$ext])) {
            abort(404);
        }
        MediaService::send($file, Plugins::ASSET_TYPES[$ext], basename($file), true);
    }
}
