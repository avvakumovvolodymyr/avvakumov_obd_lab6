<?php
require __DIR__ . '/../src/db.php';
require_login();

$dir = getenv('UPLOAD_DIR') ?: '/var/www/storage';
if (!is_dir($dir)) {
    @mkdir($dir, 0750, true);
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = $_FILES['f'] ?? null;
    $allowed = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
    ];

    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $f['size'] <= 0 || $f['size'] > 1024 * 1024) {
        $msg = 'Помилка завантаження: оберіть файл розміром до 1 МБ.';
    } else {
        $ext  = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);

        if (!isset($allowed[$ext]) || $allowed[$ext] !== $mime) {
            $msg = 'Дозволені лише файли JPG, PNG та PDF із відповідним вмістом.';
        } else {
            $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
            if (move_uploaded_file($f['tmp_name'], $dir . '/' . $safeName)) {
                $msg = 'Файл збережено: ' . h($safeName);
            } else {
                $msg = 'Не вдалося зберегти файл.';
            }
        }
    }
}

page_start('Завантаження файлів');
if ($msg !== '') {
    echo '<p>' . $msg . '</p>';
}
?>
<form method="post" action="/upload.php" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="file" name="f" accept=".jpg,.jpeg,.png,.pdf">
  <button type="submit">Завантажити</button>
</form>
<?php page_end();
