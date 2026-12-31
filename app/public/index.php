<?php
require __DIR__ . '/../src/db.php';
page_start('Навчальний захищений застосунок');
echo isset($_SESSION['login']) ? '<p>Ви увійшли як ' . h((string)$_SESSION['login']) . '</p>' : '<p>Ви не авторизовані</p>';
echo '<p>Лабораторна робота № 6. Захищений варіант веб-застосунку.</p>';
page_end();
