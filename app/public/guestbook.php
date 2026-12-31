<?php
require __DIR__ . '/../src/db.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $author = v_text((string)($_POST['author'] ?? ''), 2, 50);
    $body   = v_text((string)($_POST['body'] ?? ''), 1, 500);
    if ($author === null || $body === null) {
        $err = 'Ім\'я має містити від 2 до 50 символів, повідомлення - від 1 до 500 символів.';
    } else {
        $st = $pdo->prepare('INSERT INTO messages (author, body) VALUES (?, ?)');
        $st->execute([$author, $body]);
        header('Location: /guestbook.php');
        exit;
    }
}

page_start('Гостьова книга');
if ($err !== '') {
    echo '<p>' . h($err) . '</p>';
}
?>
<form method="post" action="/guestbook.php">
  <?= csrf_field() ?>
  Ім'я: <input name="author" maxlength="50"><br>
  <textarea name="body" rows="3" cols="40" maxlength="500"></textarea><br>
  <button type="submit">Надіслати</button>
</form>
<hr>
<?php
foreach ($pdo->query('SELECT author, body, created_at FROM messages ORDER BY id DESC LIMIT 50') as $m) {
    echo '<p><b>' . h((string)$m['author']) . '</b> (' . h((string)$m['created_at']) . '):<br>'
       . nl2br(h((string)$m['body'])) . '</p>';
}
page_end();
