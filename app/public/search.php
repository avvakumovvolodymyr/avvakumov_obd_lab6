<?php
require __DIR__ . '/../src/db.php';
page_start('Пошук студентів');

$raw = (string)($_GET['q'] ?? '');
?>
<form method="get" action="/search.php">
  <input name="q" maxlength="50" value="<?= h($raw) ?>">
  <button type="submit">Шукати</button>
</form>
<?php
if ($raw !== '') {
    $q = v_query($raw);
    if ($q === null) {
        echo '<p>Некоректний запит: дозволені лише літери, цифри, пробіл та дефіс (до 50 символів).</p>';
    } else {
        echo '<p>Результати для: ' . h($q) . '</p>';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $st = $pdo->prepare('SELECT id, full_name, group_name, email FROM students WHERE full_name LIKE ?');
        $st->execute([$like]);
        echo '<table border="1"><tr><th>ID</th><th>ПІБ</th><th>Група</th><th>Email</th></tr>';
        foreach ($st as $r) {
            echo '<tr><td>' . (int)$r['id'] . '</td>'
               . '<td>' . h((string)$r['full_name']) . '</td>'
               . '<td>' . h((string)$r['group_name']) . '</td>'
               . '<td>' . h((string)$r['email']) . '</td></tr>';
        }
        echo '</table>';
    }
}
page_end();
