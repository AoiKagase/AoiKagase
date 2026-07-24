# Blog content

公開記事は `posts/`、下書きは `drafts/` に保存します。`imports/` はWordPressのエクスポートXMLなど、移行時だけ使う非公開の作業領域です。

## 記事の書式

```markdown
---
title: 記事のタイトル
date: 2026-07-23
slug: article-slug
categories: Site, Development
summary: 一覧と検索結果に表示する短い説明です。
---

本文をMarkdownで書きます。
```

`draft: true` を指定した記事は公開されません。記事URLは `/blog/YYYY-MM-DD-xxxxxx` 形式で自動生成されます。旧slugのURLは新URLへ301リダイレクトされます。

## WordPressからの移行

WordPressのエクスポートXMLを入力にして、公開記事は `posts/`、下書きなどの非公開記事は `drafts/` へ変換する。承認済みコメントは、メールアドレスやIPアドレスを除いた形で `comments/` にアーカイブする（ブログ上にはまだ表示しない）。

```powershell
php bin/import-wordpress.php path\to\wordpress.xml
```

本文HTMLはMarkdownへ変換される。XMLには画像ファイル自体は含まれないため、検出された画像URLを `imports/media-urls.txt` に出力する。WordPressを停止する前に、その一覧にある画像を `public/uploads/blog/` へコピーしてURLを置換する。
