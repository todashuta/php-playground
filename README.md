# PHP Playgroud

## 必要なパッケージ

Ubuntu / Debian 系では次のパッケージを入れておきます。

```bash
sudo apt install php-cli php-sqlite3 php-mbstring
```

## テスト用サーバーの起動方法

```bash
( cd scripts && php -S localhost:8080 )
```

## 簡易掲示板（bbs.php）

- 投稿者名には Tailscale Serve が付与する `HTTP_TAILSCALE_USER_NAME` を使っています。Tailscale を経由しないアクセスは 403 になります。
- SQLite の DB ファイルはリポジトリ直下に `bbs.db` として作られ、`.gitignore` で除外されます。
