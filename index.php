<?php
$firma = 'Szprycha — Serwis Rowerowy';
$rok = date('Y');
$imie = $_GET['imie'] ?? 'Gościu';

require 'baza.php';
$cennik = $pdo->query('SELECT id, nazwa, czas, cena FROM uslugi ORDER BY cena')->fetchAll();
$dzisiaj = date('Y-m-d');

?>
<!doctype html>
<html lang="pl">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="style.css" />
    <title><?= htmlspecialchars($firma) ?></title>
    <script>
      // motyw ustawiany od razu w <head>, żeby strona nie "mrugała" jasnym kolorem
      try {
        const zapisany = localStorage.getItem('motyw');
        const systemCiemny = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (zapisany === 'ciemny' || (!zapisany && systemCiemny)) {
          document.documentElement.classList.add('ciemny');
        }
      } catch (e) {}
    </script>
    <script src="app.js" defer></script>
  </head>
  <body>
    <header class="site-header">
      <a class="logo" href="#">
        <svg viewBox="0 0 120 64" width="60" height="32" role="img" aria-labelledby="logo-tytul">
          <title id="logo-tytul">Szprycha</title>
          <circle cx="28" cy="42" r="18" fill="none" stroke="#0f766e" stroke-width="5"/>
          <circle cx="92" cy="42" r="18" fill="none" stroke="#0f766e" stroke-width="5"/>
          <polyline points="28,42 48,14 80,14 92,42" fill="none" stroke="#0f172a" stroke-width="5" stroke-linecap="round"/>
          <polyline points="48,14 60,42 80,14" fill="none" stroke="#0f172a" stroke-width="5" stroke-linecap="round"/>
        </svg>
        <span>Szprycha</span>
      </a>

      <div class="naglowek-akcje">
        <button class="przelacz-motyw" type="button" aria-label="Przełącz tryb ciemny" title="Tryb jasny / ciemny">
          <span class="ikona-ksiezyc" aria-hidden="true">🌙</span>
          <span class="ikona-slonce" aria-hidden="true">☀️</span>
        </button>
        <button class="menu-toggle" aria-expanded="false" aria-label="Przełącz nawigację">
        Menu
        </button>
      </div>

      <nav class="menu">
        <a href="#uslugi">Usługi</a>
        <a href="#cennik">Cennik</a>
        <a href="#rezerwacja">Rezerwacja</a>
        <a href="#kontakt">Kontakt</a>
      </nav>
    </header>
    <main>
      <section class="powitanie">
        <div class="powitanie-tekst">
          <span class="user-greeting">Cześć, <strong><?= htmlspecialchars($imie) ?></strong>!</span>
          <h1>Twoja pasja,<br>nasza precyzja.</h1>
          <p>
            Pracownia rowerowa w Bydgoszczy. Nie traktujemy rowerów taśmowo: każdy napęd myjemy ultradźwiękowo, a naciąg szprych badamy tensometrem.
          </p>
          <div class="powitanie-akcje">
            <a href="#rezerwacja" class="btn btn-primary">Zarezerwuj termin</a>
            <a href="#cennik" class="btn btn-secondary">Zobacz cennik</a>
          </div>
          <div class="powitanie-info">
            <div>
              <span>Godziny</span>
              <strong>Pn–Pt 9–18, Sob 10–14</strong>
              <em id="status-otwarcia" class="status-otwarcia" hidden></em>
            </div>
            <div>
              <span>Telefon</span>
              <strong><a href="tel:500100100">500 100 100</a></strong>
            </div>
            <div>
              <span>Adres</span>
              <strong>ul. Rowerowa 1, Bydgoszcz</strong>
            </div>
          </div>
        </div>

        <div class="powitanie-rower">
          <svg viewBox="0 0 120 64" aria-hidden="true">
            <circle cx="28" cy="42" r="18" fill="none" stroke="#0f766e" stroke-width="4"/>
            <circle cx="92" cy="42" r="18" fill="none" stroke="#0f766e" stroke-width="4"/>
            <polyline points="28,42 48,14 80,14 92,42" fill="none" stroke="#0f172a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            <polyline points="48,14 60,42 80,14" fill="none" stroke="#0f172a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
      </section>

      <section id="uslugi">
        <h2>Nasze usługi</h2>
        <div class="cards">
          <article class="card">
            <span class="card__number">01</span>
            <h3>Centrowanie kół</h3>
            <p>Precyzyjne wyważenie obręczy z mikrometryczną regulacją naciągu szprych na tensometrze cyfrowym.</p>
            <div class="card_price">od 50 zł</div>
          </article>

          <article class="card card--highlight">
            <span class="card__number">02 · Polecany</span>
            <h3>Przegląd Ogólny PRO</h3>
            <p>Kompletne czyszczenie ultradźwiękowe napędu, kasowanie luzów, smarowanie łożysk i regulacja.</p>
            <div class="card_price">od 250 zł</div>
          </article>

          <article class="card">
            <span class="card__number">03</span>
            <h3>Układ hamulcowy</h3>
            <p>Wymiana płynu hydraulicznego, montaż klocków i odtłuszczanie tarcz.</p>
            <div class="card_price">od 60 zł</div>
          </article>

          <article class="card">
            <span class="card__number">04</span>
            <h3>Regulacja przerzutek</h3>
            <p>Wyrównanie haka ramy miernikiem laserowym i precyzyjne strojenie indeksacji biegów.</p>
            <div class="card_price">od 50 zł</div>
          </article>
        </div>
      </section>

      <section id="cennik">
        <h2>Cennik stanowiskowy</h2>
        <p id="status" role="status"></p>
        <p class="filtr">
          <label for="max">Cena do (zł):</label>
          <input type="number" id="max" min="0" placeholder="np.60">
        </p>
        <div class="cennik-uklad">
          <div class="tabela-ramka">
            <table class="price-table">
              <thead>
                <tr>
                  <th class="service">Usługa</th>
                  <th>Czas</th>
                  <th class="num">Cena</th>
                </tr>
              </thead>
              <tbody id="cennik-body">
                <?php foreach ($cennik as $usluga): ?>
                  <tr>
                    <td class="service"><?= htmlspecialchars($usluga['nazwa']) ?></td>
                    <td><?= htmlspecialchars($usluga['czas']) ?></td>
                    <td class="num"><?= $usluga['cena'] ?> zł</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <figure class="wykres">
            <figcaption id="wykres-tytul-tekst">Wykres cen</figcaption>
            <?php
            $najdrozsza = $cennik ? max(array_column($cennik, 'cena')) : 1;
            $wysokoscWiersza = 40;
            $wysokoscWykresu = count($cennik) * $wysokoscWiersza;
            ?>
            <svg id="wykres" viewBox="0 0 280 <?= $wysokoscWykresu ?>" width="100%" class="chart-svg"
                 role="img" aria-labelledby="wykres-tytul">
              <title id="wykres-tytul">Porównanie cen usług</title>
              <?php foreach ($cennik as $i => $usluga): ?>
                <?php $y = $i * $wysokoscWiersza; ?>
                <text x="0" y="<?= $y + 13 ?>" font-size="12" fill="#0f172a"><?= htmlspecialchars($usluga['nazwa']) ?> (<?= $usluga['cena'] ?> zł)</text>
                <rect x="0" y="<?= $y + 18 ?>" height="10" rx="2" fill="#0f766e"
                      width="<?= round($usluga['cena'] / $najdrozsza * 270) ?>" />
              <?php endforeach; ?>
            </svg>
          </figure>
        </div>
      </section>

      <section id="rezerwacja">
        <h2>Zarezerwuj termin</h2>
        <div class="rezerwacja-uklad">
          <div class="rezerwacja-opis">
            <p>Wybierz usługę i dzień, w którym przywieziesz rower. Oddzwonimy, żeby potwierdzić godzinę.</p>
            <ul>
              <li>Pn–Pt 9:00–18:00, Sob 10:00–14:00</li>
              <li>Termin do 60 dni naprzód</li>
              <li>W niedzielę nieczynne</li>
            </ul>
          </div>
          <form id="form-rezerwacja" class="rezerwacja-form" novalidate>
            <label>Usługa
              <select name="usluga_id" required>
                <option value="">— wybierz —</option>
                <?php foreach ($cennik as $usluga): ?>
                  <option value="<?= (int) $usluga['id'] ?>"><?= htmlspecialchars($usluga['nazwa']) ?> (<?= (int) $usluga['cena'] ?> zł)</option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Dzień
              <input type="date" name="data" required min="<?= $dzisiaj ?>">
            </label>
            <label>Imię
              <input type="text" name="imie" required minlength="2" maxlength="50" autocomplete="given-name">
            </label>
            <label>Telefon
              <input type="tel" name="telefon" required placeholder="500 100 100" autocomplete="tel">
            </label>
            <label class="pelna">Uwagi (opcjonalnie)
              <textarea name="uwagi" rows="3" maxlength="300" placeholder="np. skrzypi suport"></textarea>
            </label>
            <button class="btn btn-primary pelna" type="submit">Wyślij rezerwację</button>
            <p id="rezerwacja-komunikat" class="komunikat pelna" role="status"></p>
          </form>
        </div>
      </section>
    </main>

    <footer id="kontakt">
      <div class="kontener">
        <h2>Kontakt i godziny otwarcia</h2>
        <div class="kontakt-kolumny">
          <div>
            <span>Warsztat</span>
            <p>ul. Rowerowa 1, Bydgoszcz</p>
          </div>
          <div>
            <span>Godziny</span>
            <p>Pn–Pt 09:00–18:00<br>Sob 10:00–14:00</p>
          </div>
          <div>
            <span>Telefon i e-mail</span>
            <p><a href="tel:500100100">500 100 100</a></p>
            <p><a href="mailto:kontakt@szprycha.pl">kontakt@szprycha.pl</a></p>
          </div>
        </div>
        <p class="copyright">&copy; <?= $rok ?> <?= htmlspecialchars($firma) ?></p>
      </div>
    </footer>
  </body>
</html>