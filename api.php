<?php 
require 'baza.php';

header('Content-Type: apllication/json; charset=utf-8');

function odpowiedz(int $kod, array $dane): never {
    http_response_code($kod);
    echo json_encode($dane, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $max =$_get['max'] ?? '';
    if ($max === '') {
        $uslugi = $pdo->query('SELECT id, nazwa, czas, cena, popularnosc FROM uslugi ORDER BY cena')->fetchAll();
    } elseif (!is_numeric($max)){
        odpowiedz(400, ['blad' => 'Parametr max musi być liczbą.']);
    } else {
        $zapytanie = $pdo->prepare('SELECT id, nazwa, czas, cena, popularnosc FROM uslugi WHERE cena <= ? ORDER BY cena');
        $zapytanie->execute([$max]);
        $uslugi = $zapytanie->fetchAll();
    }
    odpowiedz(200, $uslugi);
}

header('Allow: GET');
odpowiedz(405, ['blad' => 'Metoda niedozwolona.']);
?>