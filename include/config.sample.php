<?php
/**
 * 設定ファイルのサンプル。
 * このファイルを config.php にコピーし、環境に合わせて書き換えてください。
 */
declare(strict_types=1);

return [
    // 'public'  : 誰でも閲覧できるサイト（ログインは管理者のローカルアカウントと、認証プラグインで追加した方式）
    // 'private' : ログインした人だけが閲覧できるサイト（AD などのログインは認証プラグインで追加）
    'site_mode' => 'public',

    // サイト名・説明の初期値（管理画面の「設定」で変更可能）
    'site_name'        => 'ブログ',
    'site_description' => '',

    // 1ページに表示する記事数の初期値（管理画面の「設定」で変更可能）
    'posts_per_page' => 10,

    'timezone' => 'Asia/Tokyo',

    // true にするとエラー内容を画面に表示します（本番では必ず false）
    'debug' => false,

    // 初回セットアップ（最初の管理者作成）時に入力するキー。
    // 推測されにくいランダムな文字列にしてください。セットアップ後は空にしても構いません。
	// echo bin2hex(random_bytes(16));
    'setup_key' => 'change-me',

    // データベース・バックアップ
    'db_path'     => DATA . '/blog.sqlite',
    'backup_dir'  => DATA . '/backup',
    'backup_keep' => 30,          // 保持するバックアップの世代数

    // アップロード
    'upload_dir'       => DATA . '/uploads',
    'upload_max_bytes' => 10 * 1024 * 1024,   // 10MB
    // 画像がこれより大きければ縮小して保存（[長辺, 短辺]。縦長の画像は縦横を入れ替えて当てはめる。[0, 0] で縮小しない）
    'image_max_size'   => [1920, 1080],

    // セッション
    'session_name'     => 'BLOGSESSID',
    'session_lifetime' => 60 * 60 * 8,         // 無操作で自動ログアウトするまでの秒数

    // サイトの URL（任意）。外部の認証サーバーに渡すコールバック URL に使います。
    // 空ならアクセスされたホスト名から作ります。リバースプロキシの内側などでは指定してください。
    // 例: 'https://blog.example.com'
    'base_url' => '',

    // AD（LDAP）認証の接続先は、管理画面の「AD（LDAP）認証」（プラグイン ldap-auth）で設定します。
    // 以前の 'ldap' => [...] が残っている場合は、プラグインの最初の起動時に一度だけ取り込まれます（取り込み後は消して構いません）。

    // プラグインの設定（クライアントシークレットなど、DB に保存したくない値）。
    // プラグインからは $api->config('client_id') のように読めます。
    // 'plugins' => [
    //     'my-oidc' => ['client_id' => '', 'client_secret' => ''],
    // ],
];
