<?php
require __DIR__ . '/../src/db.php';
require_login();

$currentUid = (int)$_SESSION['uid'];
$id = isset($_GET['id']) ? v_int($_GET['id']) : $currentUid;

$roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
$roleStmt->execute([$currentUid]);
$isAdmin = ($roleStmt->fetchColumn() === 'admin');

if ($id === null || ($id !== $currentUid && !$isAdmin)) {
    http_response_code(403);
    page_start('Профіль');
    echo '<p>Доступ заборонено.</p>';
    page_end();
    exit;
}

page_start('Профіль');
$st = $pdo->prepare('SELECT login, email, secret_note, balance FROM users WHERE id = ?');
$st->execute([$id]);
$row = $st->fetch();

if ($row) {
    echo '<p>Логін: ' . h((string)$row['login'])
       . '<br>Email: ' . h((string)$row['email'])
       . '<br>Баланс: ' . h((string)$row['balance'])
       . '<br>Нотатка: ' . h((string)$row['secret_note']) . '</p>';
} else {
    echo '<p>Користувача не знайдено.</p>';
}
page_end();
