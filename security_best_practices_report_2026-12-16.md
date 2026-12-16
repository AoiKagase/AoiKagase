# ブログ脆弱性監査 2026-12-16

## 修正結果

3項目に対応済み。Composer の既知の勧告は20件から0件になった。ローカルで確認し、本番への反映は行っていない。

1. `league/commonmark` を 2.8.3 から 2.10.13 に更新した（`composer.lock:176–177`）。
2. `league/html-to-markdown` を 5.1.1 から 5.2.4 に更新した（`composer.lock:361–362`）。合わせて間接依存4件を更新した。固定版と導入版の一致を確認した。
3. `.gitignore:6` に `/app/SiteData.php.bak` を追加し、`git check-ignore -v` で除外を確認した。バックアップ本体は変更していない。

`composer audit --locked` と `composer audit` はともに終了コード0。Composer の設定検証、プラットフォーム要件確認、既存の PHP テスト11本がすべて成功した。ブラウザーでの表示確認と実データの移行は行っていない。

## 修正前の監査記録

以下の行番号と判定は更新前のもの。固定依存関係のうち2パッケージに既知の勧告が20件該当した。高9件、中10件、低1件。件数は Composer の勧告数であり、このサイトで悪用できると実証した件数ではない。

## 優先度 高

### 01 公開記事と管理プレビューの Markdown 変換

`league/commonmark` 2.8.3 に高9件、中5件、低1件。固定版（`composer.lock:176–177`）と導入版が一致した。`public/blog/article.php:54` と `public/admin/preview.php:2` で使用する。`app/MarkdownRenderer.php:12–14` で生 HTML を除去し、危険なリンクを無効にしている。処理負荷に関する勧告は別途対応が必要で、記事の内容によっては表示が遅くなるおそれがある。

BlogSystem で採用した 2.10.13 を更新候補とし、更新後に記事、プレビュー、画像、リンクの表示を確認する。

## 優先度 中

### 02 移行用 HTML 変換

`league/html-to-markdown` 5.1.1 に中5件。固定版（`composer.lock:365–366`）と導入版が一致した。`bin/import-wordpress.php:37,149` で移行データを変換する。次の取り込み前に BlogSystem で採用した 5.2.4 を候補として更新し、架空のデータでリンクとコードブロックの変換結果を確認する。

## 設定とバックアップ

### 03 設定バックアップは除外済み

`.gitignore:3–5` により `.env` と `.env.bak` は除外され、どちらも現在の Git インデックスにない。`.env.example` は除外の例外。別途 `app/SiteData.php.bak` は未追跡で登録可能なため、不要な登録を防ぐには当該パスを個別に除外する。バックアップの中身は確認しておらず、機密情報の有無や流出は判定していない。

## 確認結果と限界

1. `composer --no-plugins --no-scripts audit --locked` の JSON 出力を集計した。終了コードは1。個別勧告のウェブページは取得できず、重大度と件数には Composer の結果を用いた。更新候補は比較先の監査記録に基づく。更新後は固定版と導入版の両方で再監査する。
2. Composer の設定検証と実行環境の要件確認に成功。`tests/markdown-renderer-smoke.php` と `tests/blog-permalink-smoke.php` はともに終了コード0。既存機能の確認であり、勧告解消の証明にはならない。
3. 管理認証と CSRF（`app/AdminAuth.php:27–57`）、コメントの CSRF と投稿頻度の集計（`app/CommentService.php:64–70`）、Good の CSRF（`app/GoodService.php:47`）、アップロードの容量と MIME 判定（`app/BlogUploadService.php:19–20`）、管理画面の状態表示（`public/assets/js/admin-edit.js:14–23`）を抜き取り確認した。
4. PHP 専用のスキル資料がないため PHP は実装を直接確認した。既存監査の全項目の再判定、本番設定の確認、実データの移行、脆弱性の再現試験は行っていない。
