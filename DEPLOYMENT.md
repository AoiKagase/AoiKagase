# Latte版の配置手順

## 必要条件

- PHP 8.2以上（`pdo_sqlite`、`mbstring`、`openssl` を有効化）
- Webサーバーのドキュメントルートを、このリポジトリの `public/` に設定できること
- `storage/`、または `AOKAGASE_RUNTIME_DIR` で指定した公開外ディレクトリへPHPが書き込めること

## ローカルで行うこと

```powershell
composer install --no-dev --optimize-autoloader
```

`vendor/` を含めてアップロードする。`public/` 以外はWeb公開しない。

ブログ記事は `content/blog/posts/` に置く。これは `public/` の外に配置するため、記事Markdown・下書き・WordPress移行元XMLがURLから直接取得されない。ブログで公開する画像や配布ファイルは `public/uploads/` の用途別ディレクトリに配置する。

記事一覧は `/blog/{slug}` 形式のURLを使う。nginxの既存PHP設定と同じ `server` ブロック内に、次のリライトルールを追加する。

```nginx
location ~ ^/blog/([a-z0-9-]+)/?$ {
    rewrite ^/blog/([a-z0-9-]+)/?$ /blog/article.php?slug=$1 last;
}
```

設定反映後は `nginx -t` で確認してからnginxをreloadする。リライトルールを追加できない場合でも、`/blog/article.php?slug={slug}` で記事を表示できる。

### ブログのRSS

`.env` または環境変数に `AOKAGASE_PUBLIC_URL=https://本番ホスト名` を設定する。HTTP(S)のサイトURLのみ指定でき、パス・クエリ・認証情報は含めない。RSS内の記事URLをこの値から生成するため、アクセス時のHostヘッダーには依存しない。未設定または形式が不正な場合、RSSは503を返す。

購読URLは `/blog/rss.php`。追加のリライトルールは不要。公開済み記事の最新20件を、新しい順にタイトル・概要・記事URL・公開日付きでRSS 2.0配信する。下書き・未来日記事・本文は含めない。ブログ一覧の「RSSで購読」から開けるほか、ブログページのHTMLに自動検出用リンクを出力する。

配置後は `/blog/rss.php` が200と `Content-Type: application/rss+xml; charset=UTF-8` を返し、記事リンクが本番ドメインになっていることを確認する。ローカルの検証は `php tests/blog-rss-smoke.php` で実行する。

## nginxのセキュリティ設定

次を既存の `server` ブロックに統合する。`fastcgi_pass` は環境のPHP-FPM接続先へ置き換える。アップロード配下は常に静的ファイルとして扱うためである。一般PHPのlocationは、後述する管理画面専用locationの**後**に置く。

```nginx
# .envなどの隠しファイルを公開しない（Let's Encryptのwell-knownは除く）。
location ~ /\.(?!well-known/) {
    deny all;
}

# 管理画面から保存されるファイルをPHPとして実行しない。
# ^~ により下の一般PHP locationより先に確定する。
location ^~ /uploads/ {
    try_files $uri =404;
    add_header X-Content-Type-Options "nosniff" always;
}

```

`/uploads/` はPHP、HTML、JavaScript、SVGをアップロード可能形式に加えない。PDF・ZIP・7z・TXTを常にダウンロードにしたい場合は、配布URLを別オリジンに分離するか、対象拡張子に `Content-Disposition: attachment` を追加する。アプリケーション側も動的レスポンスにCSP、`nosniff`、リファラーポリシー、クリックジャッキング防止ヘッダーを付与するが、静的なアップロードには上記nginx設定が必要である。

## 本番環境の設定

環境変数を設定する。

```text
AOKAGASE_RUNTIME_DIR=/absolute/path/outside/public/aoi-kagase
AOKAGASE_COUNTER_SECRET=<32バイト以上のランダムな秘密値>
AOKAGASE_GOOD_SECRET=<32バイト以上のランダムな秘密値>
GA_MEASUREMENT_ID=G-S5PLWYXGSR
```

ブログ編集画面を使う場合は、`public/` と同階層の `.env` に管理用パスワードの**ハッシュ**を置く（`.env` はGit管理・Web公開しない）。

```text
AOKAGASE_ADMIN_PASSWORD_HASH='$2y$...'
AOKAGASE_ADMIN_PATH='writing-room-任意のランダム文字列'
```

ハッシュは `php -r "echo password_hash('任意のパスワード', PASSWORD_DEFAULT), PHP_EOL;"` で生成する。`AOKAGASE_ADMIN_PATH` は推測しにくい文字列にする。nginxでは実体の `/admin/` を外部から隠し、このパスだけを内部転送する。

```nginx
location ^~ /writing-room-任意のランダム文字列/ {
    rewrite ^/writing-room-任意のランダム文字列/(.*)$ /admin/$1 last;
}

# 直接の /admin/ は外部から到達させない。
# このPHP用locationは既存の一般的なPHP設定より先に置く。
location /admin/ { internal; }
location ~ ^/admin/.+\.php$ {
    internal;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_param HTTPS $https;
    fastcgi_pass unix:/run/php/php8.2-fpm.sock;
}

# 上記の /admin/ 専用locationより後に置く一般PHP設定。
# 存在しないPHPファイルをPHP-FPMへ渡さない。
location ~ \.php$ {
    try_files $uri =404;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_param HTTPS $https;
    fastcgi_pass unix:/run/php/php8.2-fpm.sock;
}
```

`writing-room-任意のランダム文字列` は `.env` の `AOKAGASE_ADMIN_PATH` と完全に一致させる。`fastcgi_pass` は既存のPHP-FPMソケットまたはTCP接続設定に合わせて変更する。

管理URLは公開ページに表示されない。運用端末では `php bin/admin-url.php` で設定済みのパスを確認できる。完全なURLを表示する場合は `.env` に `AOKAGASE_PUBLIC_URL` を設定する。nginx設定との一致確認は `php bin/admin-url.php --nginx /path/to/nginx.conf` を使う。ログインに5回失敗すると同じ接続元からの試行を15分間停止し、状態は `AOKAGASE_RUNTIME_DIR/admin-login-attempts.json` に保存される。

管理画面から画像・添付を送信する場合は、nginxの該当する `server` ブロックに上限を設定する。PHP側でも形式を検査し、20 MBを超えるファイルは拒否する。

```nginx
client_max_body_size 20m;
```

アップロード先は `public/uploads/blog/YYYY/MM/`。このディレクトリをPHP-FPMの実行ユーザーが作成・書き込みできるようにする。対応形式は画像（JPEG/PNG/GIF/WebP）、PDF、ZIP、7z、MP3/Ogg/WAV、TXTである。

`AOKAGASE_RUNTIME_DIR` を省略した場合は、`public/` の一つ上にある `storage/` を自動作成して使用する。ここにはLatteのコンパイルキャッシュ、`counter.sqlite`、Good票の `goods.sqlite` が保存される。`AOKAGASE_GOOD_SECRET` を省略した場合は同じ場所に `good-secret.key` が自動生成される。PHP実行ユーザーが書き込めるようにし、Git管理や公開ディレクトリには置かない。

Goodはブラウザの匿名Cookie単位で1記事1票として扱う。DBにはCookieの生値ではなくHMACだけを保存するが、Cookieを削除した場合や別ブラウザ・別端末は別訪問者となる。

## 旧カウンターの移行

旧ファイルを公開対象から外したうえで、一回だけ実行する。

```powershell
php bin/migrate-counter.php path\to\all.dat
```

スクリプトは最終行の累計値だけをSQLiteへ移す。IPを含む旧ログは新環境へ配置しない。

## 公開前チェック

- `SiteData.php` の代表作URLを、確認済みのリポジトリURLへ設定する。
- `/`、`/about.php`、`/links.php`、`/blog/` が新しい `public/` のページを返すことを確認する。
- 初回表示でGoogle Analyticsへの通信がなく、同意後だけ読み込まれることを確認する。
- モバイル幅、キーボード操作、アクセスカウンターの更新を確認する。
- ブログ記事末尾のGoodを登録・解除し、再読み込み後も件数と押下状態が保持されることを確認する。
- `curl -I https://<host>/` で `Content-Security-Policy`、`X-Content-Type-Options`、`Referrer-Policy`、`X-Frame-Options`、`Permissions-Policy` が返ることを確認する。
- `curl -I https://<host>/uploads/blog/<既存ファイル>` で `X-Content-Type-Options: nosniff` が返ることを確認する。
- `/.env`、`/storage/`、`/admin/`、存在しない`.php`を直接開き、公開されず404または403になることを確認する。
