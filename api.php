<?php
require 'baza.php';

header('Content-Type: application/json; charset=utf-8');

function odpowiedz(int $kod, array $dane): never {
    http_response_code($kod);
    echo json_encode($dane, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $max = $_GET['max'] ?? '';
    if ($max === '') {
        $uslugi = $pdo->query('SELECT id, nazwa, czas, cena, popularnosc FROM uslugi ORDER BY cena')->fetchAll();
    } elseif (!is_numeric($max)) {
        odpowiedz(400, ['blad' => 'Parametr max musi być liczbą.']);
    } else {
        $zapytanie = $pdo->prepare('SELECT id, nazwa, czas, cena, popularnosc FROM uslugi WHERE cena <= ? ORDER BY cena');
        $zapytanie->execute([$max]);
        $uslugi = $zapytanie->fetchAll();
    }
    odpowiedz(200, $uslugi);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    session_start();
    if (empty($_SESSION['uzytkownik'])) {
        odpowiedz(401, ['blad' => 'Musisz być zalogowany.']);
    }
    // token CSRF z nagłówka X-CSRF-Token (admin.js bierze go z <meta name="csrf">)
    if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        odpowiedz(403, ['blad' => 'Nieprawidłowy token. Odśwież panel.']);
    }
    if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        odpowiedz(415, ['blad' => 'Wyślij dane jako JSON.']);
    }
    $dane = json_decode(file_get_contents('php://input'), true);
    if (!is_array($dane)) {
        odpowiedz(400, ['blad' => 'Niepoprawny JSON.']);
    }
    $nazwa = trim((string) ($dane['nazwa'] ?? ''));
    $czas = trim((string) ($dane['czas'] ?? ''));
    $cena = (int) ($dane['cena'] ?? 0);
    if ($nazwa === '' || mb_strlen($nazwa) > 100 || mb_strlen($czas) > 20 || $cena <= 0) {
        odpowiedz(400, ['blad' => 'Podaj nazwę (do 100 znaków) i cenę większą od zera.']);
    }
    $zapytanie = $pdo->prepare('INSERT INTO uslugi (nazwa, czas, cena) VALUES (?, ?, ?)');
    $zapytanie->execute([$nazwa, $czas, $cena]);
    odpowiedz(201, [
        'id' => (int) $pdo->lastInsertId(),
        'nazwa' => $nazwa,
        'czas' => $czas,
        'cena' => $cena,
    ]);
}

header('Allow: GET, POST');
odpowiedz(405, ['blad' => 'Metoda niedozwolona.']);