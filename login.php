<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = '表單驗證逾時，請重新整理後再試。';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT id, username, password, display_name FROM users WHERE username = :u LIMIT 1');
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch();

        if ($user && $password !== '' && hash_equals((string)$user['password'], $password)) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['display_name'] = $user['display_name'];
            header('Location: index.php');
            exit;
        }
        $error = '帳號或密碼錯誤。';
    }
}
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8">
  <title>登入｜瘋狗浪時序預警系統</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="wrap" style="max-width:420px;margin-top:80px;">
    <div class="card">
      <h2 style="margin-top:0;">帳號登入</h2>
      <p style="color:var(--muted);margin-top:0;font-size:14px;">帳號／密碼：1234 / 1234</p>
      <?php if ($error !== ''): ?>
        <div class="msg-err"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="row">
          <div>
            <label for="username">帳號</label>
            <input id="username" name="username" required autofocus>
          </div>
        </div>
        <div class="row">
          <div>
            <label for="password">密碼</label>
            <input id="password" type="password" name="password" required>
          </div>
        </div>
        <button type="submit" style="width:100%;">登入</button>
      </form>
    </div>
  </div>
</body>
</html>