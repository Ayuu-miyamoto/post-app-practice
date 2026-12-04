# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## このリポジトリについて

投稿を一覧・編集・削除できる小さな Laravel 10 アプリ（画面上の名前は「つぶやき投稿アプリ」）。Tutorial 13〜15 の教材で、このアプリ 1 本を題材に設計（13）→ 実装（14）→ 仕組み化（15）を進める。

- `docs/` … 学習者自身が作る設計書（章ごとに `docs/13-N/`）。Markdown と draw.io（`.drawio` + 書き出した `.png`）。
- `answers/` … Tutorial 13 の解答例。**アプリのコードとは無関係**で、機能追加時に読む必要はない。`docs/` 側の成果物と見比べる答え合わせ用、または前章の成果物がないときに `cp answers/13-N/* docs/13-N/` で追いつく用。
- ファイル名の接頭辞が題材を表す: `post-` = この投稿アプリ、`cafe-` = 章末演習のカフェのモバイルオーダーアプリ、`register-` = 会員登録のテスト設計。
- コミットメッセージは日本語で、章番号を先頭に付ける（例: `13-3: 投稿編集画面の画面仕様を追加`）。

## コマンド

すべて Laravel Sail（Docker）経由で実行する。DB は MySQL コンテナ（`DB_HOST=mysql`）なので、ホストの `php artisan` では DB に繋がらない。

```bash
./vendor/bin/sail up -d                    # 起動
./vendor/bin/sail artisan migrate --seed   # テーブル作成 + 練習用データ
```

初回の `migrate` で「Connection refused」が出たら MySQL の起動待ちなので、少し待って再実行する。テストは `phpunit.xml` により `testing` データベースを使う。

## アーキテクチャ

- **認証は Laravel Fortify**（`config/fortify.php`、`app/Providers/FortifyServiceProvider.php`、`app/Actions/Fortify/`）。有効な機能は登録とパスワードリセットのみ。ログイン/登録のルートは Fortify が自動で生やすので `routes/web.php` には無い。ビューは `resources/views/auth/login.blade.php` / `register.blade.php`。ログイン後の遷移先（`home`）は `/posts`。
- **ルート**（`routes/web.php`）: `/` はトップ画面、`/posts` 系（index / show / edit / update / destroy）とリプライ（`POST /posts/{post}/replies`、`DELETE /replies/{reply}`、`ReplyController`）はすべて `auth` ミドルウェア内。投稿の新規作成ルートはまだ無い。
- **認可は `app/Policies/PostPolicy.php`**（`update` / `delete` = 投稿者本人のみ）と **`app/Policies/ReplyPolicy.php`**（`delete` = リプライを書いた本人のみ。ポストの投稿者でも他人のリプライは消せない）。`AuthServiceProvider` には登録しておらず、Laravel の命名規約による自動検出でモデルに紐づく。コントローラーで `$this->authorize()` を呼び、権限が無ければ 403。画面では同じポリシーを `@can` で使ってボタンの表示を切り替える。
- **バリデーション**は各コントローラー（`PostController::update` / `ReplyController::store`）内の `$request->validate()`（FormRequest は未使用）。本文の上限は `Post::CONTENT_MAX_LENGTH` / `Reply::CONTENT_MAX_LENGTH`（どちらも 140）。textarea の `\r\n` を `\n` にそろえてから数え、画面の残り文字数表示と合わせている。locale は `en` のままなので、日本語のエラーメッセージは `validate()` の第 2 引数で指定する。
- **データモデル**: `users` 1—* `posts` *—1 `categories`、`posts` 1—* `replies` *—1 `users`（`replies` はポスト・ユーザーの削除で cascade）。`Post` は `user()` / `category()` の belongsTo と `replies()` の hasMany を持ち、一覧は `with(['user', 'category'])` で eager load する。リプライ機能の設計は `docs/reply.md`。
- **シーダー**（`database/seeders/DatabaseSeeder.php`）: カテゴリ 3 件（お知らせ・技術メモ・雑記）、ユーザー `usera@example.com` / `userb@example.com`（パスワードは共に `password`）と各 2 件の投稿。`/posts/1`・`/posts/2` が User A、`/posts/3`・`/posts/4` が User B のもの。権限まわりの動作確認はこの 2 アカウントで行う。
- **フロントエンド**: Blade ビューはそれぞれ `<style>` を内包した単独の HTML で、共通レイアウトや Vite のアセットは使っていない（`npm` のビルドは不要）。

## 設計書とコードの対応

`docs/13-3/` の画面一覧では画面 ID（SC-01 トップ、SC-02 ログイン、SC-03 ユーザー登録、SC-04 投稿一覧、SC-05 投稿編集、SC-06 ポスト詳細）を定義しており、入力チェック表・メッセージ一覧も含めて、実装を変えるときはこれらの設計書と食い違わないようにする。
