<?php
session_start();

// wylogowanie tylko przyciskiem z panelu (POST + token CSRF),
// a nie zwykłym linkiem, który obca strona mogłaby "kliknąć" za admina
if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
    header('Location: admin.php');
    exit;
}

$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
?>
