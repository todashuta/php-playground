<?php
// SQLite 簡易掲示板
// DBファイルが存在しない場合は自動で作成し、テーブルも初期化する

$dbFile = __DIR__ . '/../bbs.db';  // ワークスペース直下に置く
$isNew  = !file_exists($dbFile);
$error  = '';
$body   = '';

// ユーザー名は Tailscale Serve が付与する HTTP_TAILSCALE_USER_NAME を使う
// Tailscale を経由しない直アクセスでは空になる
$name = trim($_SERVER['HTTP_TAILSCALE_USER_NAME'] ?? '');
if ($name === '') {
    http_response_code(403);
    exit('認証されていません。');
}

function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    if ($isNew) {
        $pdo->exec('
            CREATE TABLE posts (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                name       TEXT NOT NULL,
                body       TEXT NOT NULL,
                created_at TEXT DEFAULT (datetime(\'now\', \'localtime\'))
            )
        ');
    }

    // 投稿処理
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = trim($_POST['body'] ?? '');

        if ($body === '') {
            $error = '本文を入力してください。';
        } elseif (mb_strlen($body) > 1000) {
            $error = '本文は1000文字以内で入力してください。';
        } else {
            $stmt = $pdo->prepare('INSERT INTO posts (name, body) VALUES (:name, :body)');
            $stmt->execute([':name' => mb_substr($name, 0, 50), ':body' => $body]);
            header('Location: ' . $_SERVER['PHP_SELF']);  // 二重投稿防止
            exit;
        }
    }

    // 投稿一覧（新しい順、最新100件）
    $posts = $pdo->query('SELECT * FROM posts ORDER BY id DESC LIMIT 100')->fetchAll();
    $total = $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();

} catch (PDOException $e) {
    $error = 'DBエラー: ' . $e->getMessage();
    $posts = [];
    $total = 0;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>簡易掲示板</title>
<style>
    body     { font-family: sans-serif; max-width: 720px; margin: 2em auto; padding: 0 1em; background: #f7f7f7; }
    h1       { font-size: 1.5em; }
    form     { background: #fff; padding: 1em; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 1.5em; }
    input, textarea { width: 100%; box-sizing: border-box; padding: 6px; margin-bottom: 8px; font-size: 1em; }
    textarea { height: 6em; resize: vertical; }
    button   { padding: 6px 20px; font-size: 1em; }
    .post    { background: #fff; border: 1px solid #ddd; border-radius: 6px; padding: .8em 1em; margin-bottom: .8em; }
    .meta    { font-size: .85em; color: #666; margin-bottom: .4em; }
    .meta b  { color: #2a7a2a; }
    .body    { white-space: pre-wrap; word-break: break-word; }
    .error   { color: #c00; }
</style>
</head>
<body>

<h1>簡易掲示板</h1>

<?php if ($error): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>

<form method="post">
    <div class="meta">投稿者: <b><?= h($name) ?></b></div>
    <textarea name="body" placeholder="本文" maxlength="1000" required><?= h($body) ?></textarea>
    <button type="submit">投稿する</button>
</form>

<p><?= (int)$total ?> 件の投稿</p>

<?php foreach ($posts as $p): ?>
    <div class="post">
        <div class="meta">No.<?= h($p['id']) ?>　<b><?= h($p['name']) ?></b>　<?= h($p['created_at']) ?></div>
        <div class="body"><?= h($p['body']) ?></div>
    </div>
<?php endforeach; ?>

<?php if (!$posts): ?>
    <p>まだ投稿がありません。</p>
<?php endif; ?>

</body>
</html>
