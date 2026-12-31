<?php
require __DIR__ . '/../src/db.php';
require_login();

$msg  = '';
$from = (int)$_SESSION['uid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $to     = v_int($_POST['to'] ?? null);
    $amount = v_amount($_POST['amount'] ?? null);

    if ($to === null || $amount === null || $to === $from) {
        $msg = 'Некоректні дані: вкажіть іншого отримувача та додатну суму (до 2 знаків після крапки).';
    } else {
        $pdo->beginTransaction();
        try {
            $lockStmt = $pdo->prepare('SELECT id, balance FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE');
            $lockStmt->execute([$from, $to]);
            $balances = array_column($lockStmt->fetchAll(), 'balance', 'id');

            if (!isset($balances[$to])) {
                throw new RuntimeException('Отримувача не знайдено.');
            }
            if (!isset($balances[$from]) || (float)$balances[$from] < (float)$amount) {
                throw new RuntimeException('Недостатньо коштів на рахунку.');
            }

            $upd = $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
            $upd->execute([-(float)$amount, $from]);
            $upd->execute([(float)$amount, $to]);
            $pdo->commit();

            $msg = 'Переказано ' . h($amount) . ' користувачу #' . $to;
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $msg = h($e->getMessage());
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

$balStmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
$balStmt->execute([$from]);
$currentBalance = (string)$balStmt->fetchColumn();

page_start('Переказ коштів');
if ($msg !== '') {
    echo '<p>' . $msg . '</p>';
}
echo '<p>Ваш баланс: ' . h($currentBalance) . '</p>';
?>
<form method="post" action="/transfer.php">
  <?= csrf_field() ?>
  Кому (ID): <input name="to" size="4">
  Сума: <input name="amount" size="8">
  <button type="submit">Надіслати</button>
</form>
<?php page_end();
