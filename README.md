# Szprycha – serwis rowerowy

Strona pracowni rowerowej z Bydgoszczy, wykonana na zaliczenie przedmiotu „Technologie internetowe”.

Autor: Rafał Konarski

## Wersja online

Statyczna wersja strony (HTML, CSS, JavaScript): https://rafalkonarski.github.io/ti-lab-konarski/

GitHub Pages nie uruchamia PHP, dlatego cennik z bazy danych i panel administracyjny działają tylko po uruchomieniu projektu lokalnie (instrukcja niżej).

## Zakres projektu

| Laboratorium | Temat | Pliki |
| --- | --- | --- |
| Lab 1 | HTML, CSS i GitHub | `index.html`, `style.css` |
| Lab 2 | JavaScript, PHP i SVG | `app.js`, `index.php` |
| Lab 3 | PHP, baza danych i mini-CMS | `baza.php`, `setup.php`, `login.php`, `auth.php`, `admin.php`, `wyloguj.php` |
| Lab 4 | API i fetch (cennik na żywo) | `api.php`, `app.js`, `admin.js` |
| Rozszerzenia | tryb ciemny, animacje, status otwarcia, rezerwacje online | `style.css`, `app.js`, `rezerwacje.php`, `admin.php` |
| Poprawki | edycja usług (pełny CRUD), token CSRF, wylogowanie przez POST | `admin.php`, `auth.php`, `api.php`, `admin.js`, `wyloguj.php` |

## Uruchomienie w GitHub Codespaces (najszybciej)

Code → Codespaces → Create codespace on main. Baza zakłada się sama; w terminalu `php -S 0.0.0.0:8000`, potem zakładka **Ports** → port 8000. Panel: login `admin`, hasło `demo1234` (tylko baza testowa w Codespaces).

## Uruchomienie lokalne

Wymagane jest PHP 8.1+ z rozszerzeniami `pdo_sqlite` i `mbstring` (dostępne od razu w GitHub Codespaces; w XAMPP `pdo_sqlite` trzeba włączyć w `php.ini`; na Ubuntu: `sudo apt install php-cli php-sqlite3 php-mbstring`).

```
php setup.php 'twoje-haslo'
php -S localhost:8000
```

- strona: http://localhost:8000
- panel administracyjny: http://localhost:8000/admin.php (login `admin`, hasło podane przy `setup.php`)
- API: http://localhost:8000/api.php

`setup.php` zakłada tabele, wstawia przykładowe usługi i tworzy konto administratora. Uruchamia się go tylko z terminala, a ponowne uruchomienie nie dubluje danych. Plik bazy `szprycha.sqlite` nie trafia do repozytorium (`.gitignore`).

## API (Lab 4)

`api.php` zwraca dane w formacie JSON (`Content-Type: application/json`). Strona główna pobiera z niego cennik przez `fetch` i sama rysuje tabelę oraz wykres popularności (SVG), a panel dodaje usługi bez przeładowania strony.

| Żądanie | Opis | Kody odpowiedzi |
| --- | --- | --- |
| `GET api.php` | wszystkie usługi, posortowane po cenie | 200 |
| `GET api.php?max=60` | usługi z ceną do 60 zł (filtr na żywo z opóźnieniem 300 ms) | 200, 400 (max nie jest liczbą) |
| `POST api.php` z JSON `{"nazwa", "czas", "cena"}` | dodanie usługi (tylko po zalogowaniu, z nagłówkiem `X-CSRF-Token`) | 201, 401 (brak sesji), 403 (zły token), 415 (nie JSON), 400 (złe dane) |
| inna metoda (np. `PUT`) | nieobsługiwana | 405 |

## Rozszerzenia

- **Tryb ciemny** – przycisk 🌙/☀️ w nagłówku dodaje klasę `ciemny` do `<html>`; wybór zapisany w `localStorage`, domyślnie zgodnie z ustawieniem systemu (`prefers-color-scheme`).
- **Animowany wykres popularności** – paski SVG „rosną” (`@keyframes` + `transform: scaleX`), wartość wypisana na końcu paska.
- **Animacje przy przewijaniu** – `IntersectionObserver` dodaje klasę, gdy element pojawia się na ekranie; wyłączone przy `prefers-reduced-motion`.
- **Status „Otwarte teraz / Zamknięte”** – JavaScript porównuje bieżący czas (przeliczony na strefę `Europe/Warsaw`) z godzinami otwarcia, odświeżany co minutę.
- **Edycja usług** – przycisk „Edytuj” w panelu otwiera formularz z wypełnionymi danymi i zapisuje zmiany przez `UPDATE` (panel ma pełny CRUD: dodawanie, lista, edycja, usuwanie).
- **Rezerwacje online** – formularz wysyła JSON przez `fetch` do `rezerwacje.php` (POST bez logowania; GET tylko dla admina). Serwer sprawdza usługę, imię, telefon (9 cyfr) i datę (od dziś do 60 dni, bez niedziel). W panelu lista rezerwacji ze zmianą statusu: nowa → potwierdzona → zrealizowana.

| Żądanie | Opis | Kody odpowiedzi |
| --- | --- | --- |
| `POST rezerwacje.php` z JSON `{"usluga_id", "data", "imie", "telefon", "uwagi"}` | nowa rezerwacja | 201, 415, 400 |
| `GET rezerwacje.php` | lista rezerwacji (tylko po zalogowaniu) | 200, 401 |
| inna metoda | nieobsługiwana | 405 |

## Bezpieczeństwo

- zapytania do bazy przez `prepare()` i `execute()` (ochrona przed SQL injection)
- `htmlspecialchars()` przy każdym wypisaniu danych (ochrona przed XSS)
- hasła zapisywane jako skrót `password_hash()`, sprawdzane przez `password_verify()`
- panel chroniony strażnikiem `auth.php`, nowy identyfikator sesji po zalogowaniu
- zmiany w bazie tylko metodą POST, z przekierowaniem po zapisie (wzorzec Post/Redirect/Get)
- token CSRF: losowy ciąg w sesji (`random_bytes`), dołączany do każdego formularza panelu i wysyłany przez `fetch` w nagłówku `X-CSRF-Token`; serwer porównuje go przez `hash_equals()` i bez niego zwraca 403
- wylogowanie tylko przyciskiem (POST z tokenem), a nie linkiem
- usunięcie usługi nie ukrywa jej rezerwacji (`LEFT JOIN`, w panelu „(usługa usunięta)”)
- dane z API wstawiane do strony przez `textContent`, nigdy `innerHTML` (ochrona przed XSS po stronie JavaScriptu)
- zapis przez API sprawdza kolejno: sesję (401), format JSON (415, utrudnia CSRF) i poprawność danych (400); walidacja w przeglądarce (`min`, `required`) to tylko wygoda, właściwa walidacja jest na serwerze

## Technologie

HTML5, CSS3 (Flexbox, Grid), JavaScript (Fetch API, async/await, SVG), PHP 8, JSON, SQLite (PDO), Bootstrap 5.3 (panel administracyjny)
