<?php 
$pdo = new PDO('sqlite:' . __DIR__ . '/szprycha.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// tabela rezerwacji (nowa funkcja) – IF NOT EXISTS, więc istniejąca baza
// dostanie ją sama, bez ponownego uruchamiania setup.php
$pdo->exec('CREATE TABLE IF NOT EXISTS rezerwacje (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usluga_id INTEGER NOT NULL REFERENCES uslugi(id),
    imie TEXT NOT NULL,
    telefon TEXT NOT NULL,
    data TEXT NOT NULL,
    uwagi TEXT NOT NULL DEFAULT \'\',
    status TEXT NOT NULL DEFAULT \'nowa\',
    utworzono TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)');
?>