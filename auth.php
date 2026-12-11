<?php
session_start();

if (empty($_SESSION['uzytkownik'])) {
    header('Location: login.php');
    exit;
}

// token CSRF: losowy ciąg zapisany w sesji i dołączany do każdego formularza panelu.
// Obca strona nie zna tego tokenu, więc nie wyśle formularza w imieniu admina.
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrf_pole(): string {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars($_SESSION['csrf']) . '" />';
}

function csrf_poprawny(?string $token): bool {
    return is_string($token) && hash_equals($_SESSION['csrf'], $token);
}
?>
