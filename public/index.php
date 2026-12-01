<?php
/**
 * フロントコントローラー：すべてのリクエストはここを通ります。
 */
declare(strict_types=1);

require dirname(__DIR__) . '/include/bootstrap.php';

send_security_headers();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = request_path();
$GLOBALS['__path'] = $path;

// プラグインの静的ファイル（public/assets と同じく誰でも取得可能）
if (str_starts_with($path, '/plugin-assets/')) {
    Plugins::serveAsset($path);
}
// テーマの静的ファイル（同上。include/themes/{ID}/assets/ 内のみ）
if (str_starts_with($path, '/theme-assets/')) {
    Theme::serveAsset($path);
}

// 有効なプラグインを起動（ページ・ウィジェット・メニューの登録）
Plugins::boot();

// アクセス制御
if (str_starts_with($path, '/admin')) {
    require_login();
    header('Cache-Control: no-store');
    // 閲覧者が使えるのは自分のアカウントのページだけ
    if (!Auth::atLeast('author') && $path !== '/admin/account') {
        if ($path === '/admin' && $method === 'GET') {
            redirect('/');
        }
        abort(403);
    }
} elseif (App::isPrivate() && !in_array($path, ['/login', '/logout', '/setup'], true)
    && !str_starts_with($path, '/login/') && !current_user()) {
    if ($method === 'POST' || wants_json()) {
        abort(401);
    }
    redirect('/login', $path !== '/' ? ['next' => current_path()] : []);
}

$r = new Router();

// 閲覧
$r->get('/', [FrontController::class, 'home']);
// ブログ機能（サイト設定でオフにすると、記事・カテゴリー・タグ・検索のページは 404）
if (blog_enabled()) {
    $r->get('/post/{id}', [FrontController::class, 'post']);
    $r->post('/post/{id}/comment', [FrontController::class, 'comment']);
    $r->get('/category/{slug}', [FrontController::class, 'category']);
    $r->get('/tag/{name}', [FrontController::class, 'tag']);
    $r->get('/search', [FrontController::class, 'search']);
}
$r->get('/media/{id}', [FrontController::class, 'media']);
$r->get('/media/{id}/{size}', [FrontController::class, 'media']);

// 認証
$r->get('/login', [AuthController::class, 'showLogin']);
$r->post('/login', [AuthController::class, 'login']);
$r->get('/login/{provider}', [AuthController::class, 'startProvider']);
$r->get('/login/{provider}/callback', [AuthController::class, 'providerCallback']);
$r->add('POST', '/login/{provider}/callback', [AuthController::class, 'providerCallback'], false);   // SAML など。state で検証
$r->post('/logout', [AuthController::class, 'logout']);
$r->get('/setup', [AuthController::class, 'showSetup']);
$r->post('/setup', [AuthController::class, 'setup']);

// 管理画面
$r->get('/admin', [AdminController::class, 'dashboard']);
$r->get('/admin/settings', [AdminController::class, 'settings']);
$r->post('/admin/settings', [AdminController::class, 'saveSettings']);
$r->post('/admin/settings/sidebar', [AdminController::class, 'saveSidebar']);
$r->post('/admin/settings/nav', [AdminController::class, 'saveNav']);
$r->post('/admin/settings/theme', [AdminController::class, 'saveTheme']);
$r->post('/admin/settings/front', [AdminController::class, 'saveFront']);
$r->get('/admin/account', [AdminController::class, 'account']);
$r->post('/admin/account', [AdminController::class, 'saveAccount']);

if (blog_enabled()) {
    $r->get('/admin/posts', [AdminPostController::class, 'index']);
    $r->get('/admin/posts/new', [AdminPostController::class, 'create']);
    $r->post('/admin/posts/new', [AdminPostController::class, 'store']);
    $r->get('/admin/posts/{id}/edit', [AdminPostController::class, 'edit']);
    $r->post('/admin/posts/{id}/edit', [AdminPostController::class, 'update']);
    $r->post('/admin/posts/{id}/delete', [AdminPostController::class, 'destroy']);
}

// 本文のプレビュー（固定ページなどプラグインのエディターも使うので、ブログ機能がオフでも使える）
$r->post('/admin/posts/preview', [AdminPostController::class, 'preview']);

$r->get('/admin/media', [AdminMediaController::class, 'index']);
$r->get('/admin/media/list', [AdminMediaController::class, 'listJson']);
$r->post('/admin/media/upload', [AdminMediaController::class, 'upload']);
$r->post('/admin/media/{id}/delete', [AdminMediaController::class, 'destroy']);

if (blog_enabled()) {
    $r->get('/admin/categories', [AdminTermController::class, 'categories']);
    $r->post('/admin/categories', [AdminTermController::class, 'storeCategory']);
    $r->post('/admin/categories/{id}', [AdminTermController::class, 'updateCategory']);
    $r->post('/admin/categories/{id}/delete', [AdminTermController::class, 'destroyCategory']);
    $r->get('/admin/tags', [AdminTermController::class, 'tags']);
    $r->post('/admin/tags/prune', [AdminTermController::class, 'pruneTags']);
    $r->post('/admin/tags/{id}', [AdminTermController::class, 'updateTag']);
    $r->post('/admin/tags/{id}/delete', [AdminTermController::class, 'destroyTag']);

    $r->get('/admin/comments', [AdminCommentController::class, 'index']);
    $r->post('/admin/comments/{id}/approve', [AdminCommentController::class, 'approve']);
    $r->post('/admin/comments/{id}/delete', [AdminCommentController::class, 'destroy']);
}

$r->get('/admin/users', [AdminUserController::class, 'index']);
$r->post('/admin/users', [AdminUserController::class, 'store']);
$r->post('/admin/users/{id}', [AdminUserController::class, 'update']);
$r->post('/admin/users/{id}/delete', [AdminUserController::class, 'destroy']);

$r->get('/admin/plugins', [AdminPluginController::class, 'index']);
$r->post('/admin/plugins/{id}/enable', [AdminPluginController::class, 'enable']);
$r->post('/admin/plugins/{id}/disable', [AdminPluginController::class, 'disable']);

// プラグインのページ（本体のルートが優先される）
Plugins::registerRoutes($r);

$r->dispatch($method, $path);
