# INVOA API

フリーランス・小規模事業者向けの見積書・請求書管理サービス「INVOA」のバックエンドAPIです。
[Laravel 13](https://laravel.com/)によるAPI専用サーバーとして構築しており、フロントエンドの
[invoa-web](../invoa-web)（Next.js）から利用されることを前提としています。

## 概要

クライアント（取引先）の管理、見積書・請求書の作成・編集、消費税を含む金額の自動計算、
日本語フォントを埋め込んだPDF出力までを一通り提供するAPIです。
モノリシックなBlade構成ではなく、Laravel APIとNext.jsフロントエンドを分離した
「decoupled構成」のポートフォリオとして作成しました。

## 主な機能

- **認証**: [Laravel Sanctum](https://laravel.com/docs/sanctum)によるトークン（Bearer）認証
- **クライアント管理**: 取引先の登録・編集・削除、名前による検索
- **見積書・請求書管理**: 明細行の追加・編集・削除、種別（見積書／請求書）・ステータス（下書き／送付済み／成立・入金済み／失効・取消）による絞り込み
- **金額の自動計算**: 明細の数量×単価から金額を算出し、小計・消費税額・合計を自動再計算
- **書類番号の自動採番**: `EST-2026-0001`のような形式で、種別・年ごとに欠番があっても衝突しない採番ロジック
- **PDF出力**: [dompdf](https://github.com/dompdf/dompdf)にNoto Sans JPフォントを埋め込み、日本語の見積書・請求書PDFをその場で生成
- **ダッシュボード集計**: 入金済み・請求中の金額、下書き件数、クライアント数などをまとめて取得するAPI

## 技術スタック

| 分類 | 技術 |
| --- | --- |
| フレームワーク | Laravel 13（PHP 8.3+） |
| 認証 | Laravel Sanctum（トークン認証） |
| DB | MySQL 8.4 |
| PDF生成 | barryvdh/laravel-dompdf + Noto Sans JP |
| テスト | Pest 4 |
| 開発環境 | Laravel Sail（Docker） |

## 設計のポイント

- **認可はPolicyに集約**: `ClientPolicy` / `InvoicePolicy`で「自分が作成したデータのみ操作できる」ことを保証し、他ユーザーのデータへのアクセスは403で拒否
- **金額はDB上のカラムとして非正規化**: 明細変更のたびに`Invoice::recalculateTotals()`で再計算し、一覧表示時に毎回集計しなくて済むようにしている
- **書類番号の採番はロックして安全に**: 単純な件数カウントではなく、既存番号の最大値+1を行ロック付きで求めることで、欠番があっても・同時アクセスがあっても番号が衝突しないようにしている
- **PDFの日本語対応**: dompdfはデフォルトで日本語（CJK）フォントを持たないため、Google Noto Sans JPをTTFとして埋め込み、フォントサブセット化を有効化して1通あたり数十KB程度に最適化

## セットアップ

[Laravel Sail](https://laravel.com/docs/sail)（Docker）を使用します。

```bash
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

シード実行後、以下のデモアカウントでログインできます。

- メールアドレス: `demo@invoa.app`
- パスワード: `password`

## テスト

```bash
./vendor/bin/sail artisan test
```

認証・クライアント/見積書・請求書のCRUD・他ユーザーのデータへのアクセス拒否・金額の再計算・
PDF生成のスモークテストなど、29件のFeatureテストで主要な挙動をカバーしています。

## 関連リポジトリ

- フロントエンド: [invoa-web](../invoa-web)（Next.js）
