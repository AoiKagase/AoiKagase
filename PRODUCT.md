# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

日本語で情報を探す訪問者。Aoi.Kagaseのゲーム、ソフトウェア、創作活動、運営先、連絡先をPCまたはスマートフォンから確認し、目的の作品や外部サービスへ移動する。

## Product Purpose

個人の開発・創作活動を、作品と活動先を中心に継続して公開するポートフォリオサイト。訪問者が代表作、プロフィール、運営サービス、ブログ記事へ迷わず到達でき、運営者自身もPHP/Latteで内容を保守できることを成功とする。

## Positioning

ゲーム、AMX Mod Xプラグイン、ソフトウェア・ライブラリ、未公開作品、Pixiv漫画を同じ個人の活動記録として扱い、作品の公開先・リポジトリ・活動先へ直接つなぐ。ブログはWordPressに依存せず、Markdownファイルを管理画面から更新する。

## Operating Context

- 公開DocumentRootは `public/`。PHP 8.2とLatteで動作する。
- 作品情報はPHPデータ、ブログ記事は `content/blog/posts/` のMarkdownで管理する。
- ブログの画像・配布ファイルは `public/uploads/blog/`、実行時データとLatteキャッシュは公開外の `storage/` に置く。
- 管理画面は推測しにくい設定済みパスから利用し、パスワードハッシュは公開外の `.env` で管理する。

## Capabilities and Constraints

- トップ、About、Works、Links、Blogを提供する。
- ブログは一覧、記事、下書き、プレビュー、Markdown編集、添付アップロード、外部リンクカードを扱う。
- 既存のWordPress記事資産をMarkdownへ移行している。新規ブログはMySQLを使わない。
- 公開ファイルと秘密情報・実行時データを分離し、`public/` 外の内容をURLから取得できないようにする。

## Brand Commitments

- 表記名は Aoi.Kagase Works。Aoi.Kagaseはハンドルネームであり、過度に大きく自己主張しない。
- 技術的で個人的な作り手らしさを保ちつつ、実用性と読みやすさを優先する。
- 大きな文字や過剰なカード・画像を避け、本文16px程度と小さな見出し差を基本とする。

## Evidence on Hand

- 作品・活動先の実データ: `app/SiteData.php`
- 公開ブログ記事: `content/blog/posts/`
- ブログ移行・運用実装: `app/`, `bin/import-wordpress.php`, `public/admin/`
- 公開用のブログ画像・添付: `public/uploads/blog/`

将来のデザイン・文章では、存在しない利用者実績、受賞歴、数値、顧客、機能を作り出さない。

## Product Principles

- 作品や活動先への到達を、経歴の説明より先に成立させる。
- 個人サイトらしい作り手の気配は残しつつ、古い操作性や読みにくさは再現しない。
- 更新頻度の高い情報は、運営者が理解できる単純なファイル構成へ集約する。
- セキュリティと公開範囲を明確にし、コンテンツ管理の都合で訪問者の安全を損なわない。

## Accessibility & Inclusion

WCAG 2.2 AAを目標とする。キーボード操作、明確なフォーカス表示、十分なコントラスト、モーション軽減、読みやすい日本語組版、モバイルでの再配置とタッチ操作を支援する。
