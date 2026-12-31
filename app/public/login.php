<?php
require __DIR__ . '/../src/db.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = v_login((string)($_POST['login'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $user  = null;

    if ($login !== null && $pass !== '' && strlen($pass) <= 200) {
        $st = $pdo->prepare('SELECT id, login, password_hash FROM users WHERE login = ?');
        $st->execute([$login]);
        $user = $st->fetch() ?: null;
    }

    $dummyHash = '$2y$10$abcdefghijklmnopqrstuuYwQf0hXz8bq2kXf0q3b3Zz3sJ8y1q2K';
    $hashToCheck = $user['password_hash'] ?? $dummyHash;

    if (password_verify($pass, $hashToCheck) && $user !== null) {
        session_regenerate_id(true);
        $_SESSION['uid']   = (int)$user['id'];
        $_SESSION['login'] = (string)$user['login'];
        $_SESSION['csrf']  = bin2hex(random_bytes(32));
        $msg = 'Вітаю, ' . h((string)$user['login']) . '!';
    } else {
        $msg = 'Невірний логін або пароль';
    }
}

page_start('Вхід');
if ($msg !== '') {
    echo '<p>' . $msg . '</p>';
}
?>
<form method="post" action="/login.php">
  <?= csrf_field() ?>
  Логін: <input name="login" maxlength="30" autocomplete="username">
  Пароль: <input name="password" type="password" maxlength="200" autocomplete="current-password">
  <button type="submit">Увійти</button>
</form>
<?php page_end();
