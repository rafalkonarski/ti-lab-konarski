<?php
// API rezerwacji (pomysł 5)
//   POST rezerwacje.php  – klient wysyła formularz ze strony (JSON), bez logowania
//   GET  rezerwacje.php  – lista rezerwacji, tylko dla zalogowanego admina
require 'baza.php';

header('Content-Type: application/json; charset=utf-8');

function odpowiedz(int $kod, array $dane): never {
    http_response_code($kod);
    echo json_encode($dane, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    session_start();
    if (empty($_SESSION['uzytkownik'])) {
        odpowiedz(401, ['blad' => 'Musisz być zalogowany.']);
    }
    $lista = $pdo->query('SELECT r.id, COALESCE(u.nazwa, \'(usługa usunięta)\') AS usluga, r.imie, r.telefon, r.data, r.uwagi, r.status
                          FROM rezerwacje r LEFT JOIN uslugi u ON u.id = r.usluga_id
                          ORDER BY r.data')->fetchAll();
    odpowiedz(200, $lista);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        odpowiedz(415, ['blad' => 'Wyślij dane jako JSON.']);
    }
    $dane = json_decode(file_get_contents('php://input'), true);
    if (!is_array($dane)) {
        odpowiedz(400, ['blad' => 'Niepoprawny JSON.']);
    }

    $uslugaId = (int) ($dane['usluga_id'] ?? 0);
    $imie     = trim((string) ($dane['imie'] ?? ''));
    $telefon  = trim((string) ($dane['telefon'] ?? ''));
    $data     = trim((string) ($dane['data'] ?? ''));
    $uwagi    = trim((string) ($dane['uwagi'] ?? ''));

    // walidacja na serwerze – ta z przeglądarki (required, min) to tylko wygoda
    $z = $pdo->prepare('SELECT nazwa FROM uslugi WHERE id = ?');
    $z->execute([$uslugaId]);
    $usluga = $z->fetchColumn();
    if ($usluga === false) {
        odpowiedz(400, ['blad' => 'Wybierz usługę z listy.']);
    }
    if (mb_strlen($imie) < 2 || mb_strlen($imie) > 50) {
        odpowiedz(400, ['blad' => 'Podaj imię (2–50 znaków).']);
    }
    // 9 cyfr, opcjonalnie +48 i spacje/myślniki: 500 100 100, +48500100100
    if (!preg_match('/^(\+48)?[\s-]?(\d[\s-]?){9}$/', $telefon)) {
        odpowiedz(400, ['blad' => 'Podaj poprawny numer telefonu (9 cyfr).']);
    }
    $dzien = DateTimeImmutable::createFromFormat('!Y-m-d', $data, new DateTimeZone('Europe/Warsaw'));
    $dzisiaj = new DateTimeImmutable('today', new DateTimeZone('Europe/Warsaw'));
    if (!$dzien || $dzien->format('Y-m-d') !== $data) {
        odpowiedz(400, ['blad' => 'Niepoprawna data.']);
    }
    if ($dzien < $dzisiaj || $dzien > $dzisiaj->modify('+60 days')) {
        odpowiedz(400, ['blad' => 'Wybierz termin od dziś do 60 dni naprzód.']);
    }
    if ($dzien->format('N') === '7') {
        odpowiedz(400, ['blad' => 'W niedzielę warsztat jest zamknięty.']);
    }
    if (mb_strlen($uwagi) > 300) {
        odpowiedz(400, ['blad' => 'Uwagi mogą mieć najwyżej 300 znaków.']);
    }

    $z = $pdo->prepare('INSERT INTO rezerwacje (usluga_id, imie, telefon, data, uwagi) VALUES (?, ?, ?, ?, ?)');
    $z->execute([$uslugaId, $imie, $telefon, $data, $uwagi]);
    odpowiedz(201, [
        'id' => (int) $pdo->lastInsertId(),
        'usluga' => $usluga,
        'data' => $data,
    ]);
}

header('Allow: GET, POST');
odpowiedz(405, ['blad' => 'Metoda niedozwolona.']);
