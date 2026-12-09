<a href="https://chatease.jp/"><img width="500" height="106" alt="ChatEase logo" src="./.github/assets/chatease_logo.svg" /></a>

# ChatEase Contact Form for WordPress

ChatEase のチャットボードと連携できる、WordPress 用お問い合わせフォームプラグインです。

- フロント：
  - 会社名 / お名前 / メールアドレス / 電話番号 / お問い合わせ内容 のシンプルなフォーム
  - 入力 → 確認 → 完了 の 3 ステップ
  - Cloudflare Turnstile / reCAPTCHA v2（チェックボックス）対応
  - フォームごとにプラグイン同梱CSSの適用 ON/OFF が可能
- バックエンド：
  - ChatEase API を使ってチャットボードを自動生成
  - フォームごとにチャットボードタイトルを設定可能（未設定時は「フォームからのお問い合わせ」）
  - ステータスは `scheduled_for_response`（返答予定）にセット
  - 「返答期限（日数）」をフォームごとに設定可能（デフォルト 1 日後）
  - 管理者へメール通知
    - フォームごとにラベル・通知先メールアドレスを設定可能

> ⚠ このプラグインは ChatEase 専用です。  
> ChatEase のワークスペース / API トークンが必要です。

---

## 必要条件

- PHP 8.1 以上
- WordPress 6.x 目安
- ChatEase ワークスペース（API トークン・ワークスペーススラッグ）
- Cloudflare Turnstile または reCAPTCHA v2（チェックボックス）の Site Key / Secret Key

---

## インストール方法

1. GitHub の Releases から `chatease-contact-form.zip` をダウンロード  
   または `dist/chatease-contact-form.zip` を取得
2. WordPress 管理画面 → プラグイン → 新規追加 → プラグインのアップロード
3. `chatease-contact-form.zip` をアップロードして有効化

---

## 初期設定

### 1. ChatEase API 設定

管理画面 → **ChatEase → 共通設定** で次の項目を設定します。

- ChatEase API トークン
- ワークスペーススラッグ
- 返答期限（日数）
- 通知先メールアドレス
- Cloudflare Turnstile Site Key
- Cloudflare Turnstile Secret Key
- reCAPTCHA v2 Site Key
- reCAPTCHA v2 Secret Key

> フォームごとに上書き設定が可能なので、ここは「全体の初期値」として使われます。

---

### 2. ChatEase フォームの作成

1. 管理画面左メニュー → **ChatEase → フォーム一覧** → 新規フォームを追加
2. フォームごとに以下を設定できます：
   - フォーム名（投稿タイトル）
   - ラベル類
     - 会社名ラベル
     - お名前ラベル
     - メールアドレスラベル
     - お問い合わせ内容ラベル
   - 電話番号入力欄の表示 ON/OFF
   - チャットボードタイトル（未設定時: `フォームからのお問い合わせ`）
   - プラグイン同梱スタイルを適用（ON/OFF）
   - フォーム固有の返答期限（日数）
   - フォーム固有の通知先メールアドレス
3. 共通設定と異なるワークスペースに連携する場合は、そのワークスペースの API トークン と ワークスペーススラッグ を入力します、

---

## フォームの設置方法

`ChatEase` → `フォーム一覧` に表示されたショートコードを、固定ページや投稿本文に埋め込みます：

```text
[chatease_contact_form id="123"]
```

これで：

- 入力画面
- 確認画面
- 完了画面

が表示されます。

---

## ChatEase との連携仕様

フォーム送信完了時に、ChatEase API を使ってチャットボードを自動生成します。

- 生成先：設定した Workspace Slug
- ゲスト情報：
    - 名前：フォームで入力された「お名前」
    - メールアドレス：フォームで入力されたメールアドレス
- メモ：
    - 電話番号欄が有効かつ入力されている場合、`memo` に `TEL: 000-0000-0000` の形式で連携
- ステータス：
    - `statusKey: scheduled_for_response`（返答予定）
    - timeLimit: YYYY-MM-DD（フォーム固有の「返答期限（日数）」分だけ未来の日付）
- 初回投稿内容：
    - お問い合わせ内容

※ 実際の API 呼び出しには、別途公開している PHP 用 ChatEase SDK を内部で利用しています。

---

## スパム対策について

このプラグインは Cloudflare Turnstile と reCAPTCHA v2（チェックボックス）に対応しています。

- Site Key / Secret Key の両方を設定すると、フォームに対応するウィジェットが表示されます
- Turnstile と reCAPTCHA の両方を設定した場合は、Turnstile が優先されます
- 送信時に選択されたサービスのレスポンストークンを検証し、失敗した場合は送信を拒否します

スパムが多いサイトでは、いずれかのサービスの設定を強く推奨します。

---

## セッションとサイトヘルス

- 管理画面、REST API、Ajax、Cronでは、このプラグインによるPHPセッションを開始しません。
- 公開ページでは、正しいnonceを持つフォームPOST、または既存のセッションCookieがある場合だけセッションを利用します。初回のフォーム表示ではセッションCookieを発行しません。
- POST処理は画面出力前に行い、入力の保存・取得後にセッションを閉じます。CAPTCHA検証、ChatEase API通信、通知メール送信、フォーム描画中には、このプラグインのセッションロックを保持しません。
- 確認済み入力は送信前に取り出して、同時送信での重複利用を防ぎます。APIエラー時は入力を復元します。処理中断・タイムアウトなどで復元できない場合は再入力が必要です。
- 他のプラグインが開始したセッションは終了しません。他の要因によるサイトヘルス異常は別途確認が必要です。

更新後はWordPress管理画面の「ツール → サイトヘルス」でPHPセッション、REST API、ループバックリクエストを再確認してください。

---

## 今後の拡張予定

- 任意項目の追加と、ChatEase 側へのメモ情報としての連携
- メールテンプレートのカスタマイズ（件名・本文のプレースホルダ対応）

---

## ライセンス

MIT

---

## 開発

ローカルで ZIP を作成する場合：

```bash
npm ci
npm run build:zip
```

`dist/chatease-contact-form.zip` が作成されます。

### 自動更新と配布

バージョン1.3.0以降はWordPressのプラグイン一覧で自動更新を有効にできます。1.2.1以前には更新機構がないため、最初に1.3.0以降を手動で導入してください。更新情報は `https://wp-plugins.hashimoto.dev/chatease-contact-form/latest.json` から取得し、ZIPのSHA-256を検証します。ハッシュは配布元の署名ではありません。

正式なGitHub Releaseの公開時、`.github/workflows/build-zip.yml` はタグとプラグイン・npmのバージョンの一致を確認し、ZIPをReleaseに添付した後、共通R2バケットへバージョン付きZIP、続いて `latest.json` を公開します。事前にActionsのSecret `CLOUDFLARE_API_TOKEN`, `CLOUDFLARE_ACCOUNT_ID`, `WP_PLUGIN_RELEASE_BUCKET` を設定し、トークンの権限を対象バケットに限定します。公開ドメインから対象パスにHTTPSでアクセスできる設定が必要です。Workersを経由する場合はR2のHTTPメタデータをレスポンスへ反映してください。公開済みバージョンを再利用せず、新しい版の正式リリースだけを順に公開してください。これらの設定と公開には別途承認が必要です。

更新情報の取得失敗、形式不正、配布元不一致、ハッシュ不一致では更新を中止します。公開版がダウンロードの途中で切り替わった場合は再試行してください。承認済みの検証用WordPressで手動更新・自動更新、および同一版・旧版配布時の自動更新切り替えを確認してください。


PHPの回帰テスト（WordPressと外部通信はテスト用の代替実装を使用）：

```bash
docker run --rm --network none --read-only --tmpfs /tmp \
  -v "$PWD:/app:ro" -w /app php:8.1-cli php tests/session-regression.php
docker run --rm --network none --read-only --tmpfs /tmp \
  -v "$PWD:/app:ro" -w /app php:8.1-cli php tests/update-fixture.php
```

管理画面・REST・Ajax・Cronのセッション非開始、入力→確認→戻る→送信、期限切れ、CAPTCHA、通信失敗後の復元、同時送信、テーマ出力後の描画を確認します。実際のWordPress環境でのサイトヘルスとフォーム送信の確認は別途行ってください。
