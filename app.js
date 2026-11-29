const przycisk = document.querySelector(".menu-toggle");
const menu = document.querySelector(".menu");

przycisk.addEventListener("click", function() {
  const otwarte = menu.classList.toggle('menu--open');
  przycisk.setAttribute("aria-expanded", otwarte);
});

const statusInfo = document.getElementById('status');
const cennik = document.getElementById('cennik-body');

function pokazTabele(uslugi){
  cennik.replaceChildren();
  if (uslugi.length === 0) {
    statusInfo.textContent = 'Brak usług w cenniku.';
    return;
  }
  statusInfo.textContent = 'Cennik z API: ' + uslugi.length + ' usług.';
  uslugi.forEach(function (usluga) {
    const tr = document.createElement('tr');
    
    const tdNazwa = document.createElement('td');
    tdNazwa.className = 'service';
    tdNazwa.textContent = usluga.nazwa;

    const tdCzas = document.createElement('td');
    tdCzas.textContent = usluga.czas;

    const tdCena = document.createElement('td');
    tdCena.className = 'num';
    tdCena.textContent = usluga.cena + ' zł';

    tr.append(tdNazwa, tdCzas, tdCena);
    cennik.append(tr);
  });
}

const SVG_NS = 'http://www.w3.org/2000/svg';
const wykres = document.getElementById('wykres');
const wykresTytul = document.getElementById('wykres-tytul-tekst');
const poleMax = document.getElementById('max');

// Wykres popularności (pomysł 2): grubsze paski, wartość na końcu paska
// i animacja "rośnięcia" – każdy pasek startuje trochę później (animationDelay).
function rysujWykres(uslugi) {
  wykresTytul.textContent = 'Popularność usług';
  wykres.replaceChildren();
  const wiersz = 44;
  const szerokosc = 240;               // maksymalna długość paska
  wykres.setAttribute('viewBox', '0 0 280 ' + Math.max(uslugi.length * wiersz, wiersz));
  const najwieksza = Math.max(1, ...uslugi.map(u => Number(u.popularnosc)));

  uslugi.forEach(function (usluga, i) {
    const y = i * wiersz;
    const dlugosc = Math.max(4, Math.round(Number(usluga.popularnosc) / najwieksza * szerokosc));

    const podpis = document.createElementNS(SVG_NS, 'text');
    podpis.setAttribute('x', 0);
    podpis.setAttribute('y', y + 14);
    podpis.setAttribute('class', 'wykres-podpis');
    podpis.textContent = usluga.nazwa;

    const pasek = document.createElementNS(SVG_NS, 'rect');
    pasek.setAttribute('x', 0);
    pasek.setAttribute('y', y + 21);
    pasek.setAttribute('height', 14);
    pasek.setAttribute('rx', 4);
    pasek.setAttribute('width', dlugosc);
    pasek.setAttribute('class', 'wykres-pasek');
    pasek.style.animationDelay = (i * 90) + 'ms';

    const wartosc = document.createElementNS(SVG_NS, 'text');
    wartosc.setAttribute('x', dlugosc + 6);
    wartosc.setAttribute('y', y + 32);
    wartosc.setAttribute('class', 'wykres-wartosc');
    wartosc.textContent = usluga.popularnosc;

    wykres.append(podpis, pasek, wartosc);
  });
}

async function wczytajUslugi(max = '') {
  const adres = max === '' ? 'api.php' : 'api.php?max=' + encodeURIComponent(max);
  try {
    const odpowiedz = await fetch(adres);
    if (!odpowiedz.ok) throw new Error ('HTTP ' + odpowiedz.status);
    const uslugi = await odpowiedz.json();
    pokazTabele(uslugi);
    rysujWykres(uslugi);
  } catch(blad) {
    statusInfo.textContent = "Nie udało się wczytać cennika."
  }
}

// debounce: zapytanie dopiero po 300ms ciszy w polu
let opoznienie;
if (poleMax) {
  poleMax.addEventListener('input', function() {
    clearTimeout(opoznienie);
    opoznienie = setTimeout(function () {
      wczytajUslugi(poleMax.value.trim());
    }, 300);
  });
}

//index.html nie ma PHP ani tabeli #cennik-body, więc tam nie będzie zapytania o API
if (cennik) {
  wczytajUslugi();
}

// ===== Pomysł 1: tryb ciemny =====
// Klasa "ciemny" na <html> przełącza kolory w style.css.
// Wybór zapamiętujemy w localStorage, żeby był po odświeżeniu strony.
const przyciskMotywu = document.querySelector('.przelacz-motyw');
if (przyciskMotywu) {
  przyciskMotywu.addEventListener('click', function () {
    const ciemny = document.documentElement.classList.toggle('ciemny');
    try {
      localStorage.setItem('motyw', ciemny ? 'ciemny' : 'jasny');
    } catch (e) {}
  });
}

// ===== Pomysł 3: elementy wjeżdżają przy przewijaniu =====
// IntersectionObserver mówi nam, kiedy element pojawia się na ekranie.
// Klasę "odslon" dodaje JS – bez JavaScriptu wszystko jest po prostu widoczne.
const bezAnimacji = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if ('IntersectionObserver' in window && !bezAnimacji) {
  const doPokazania = document.querySelectorAll('main h2, .card, .tabela-ramka, .wykres, .rezerwacja-uklad');
  const obserwator = new IntersectionObserver(function (wpisy) {
    wpisy.forEach(function (wpis) {
      if (wpis.isIntersecting) {
        const element = wpis.target;
        element.classList.add('widoczny');
        obserwator.unobserve(element);       // animujemy tylko raz
        // po animacji sprzątamy, żeby nie psuć efektu najechania na kartę
        setTimeout(function () {
          element.classList.remove('odslon', 'widoczny');
          element.style.transitionDelay = '';
        }, 1200);
      }
    });
  }, { threshold: 0.15 });

  doPokazania.forEach(function (element, i) {
    element.classList.add('odslon');
    if (element.classList.contains('card')) {
      element.style.transitionDelay = (i % 4) * 80 + 'ms';   // karty jedna po drugiej
    }
    obserwator.observe(element);
  });
}

// ===== Pomysł 4: "Otwarte teraz / Zamknięte" =====
// Godziny otwarcia: indeks = dzień tygodnia z getDay() (0 = niedziela).
const GODZINY = [null, [9, 18], [9, 18], [9, 18], [9, 18], [9, 18], [10, 14]];
const NAZWY_DNI = ['w niedzielę', 'w poniedziałek', 'we wtorek', 'w środę', 'w czwartek', 'w piątek', 'w sobotę'];
const statusOtwarcia = document.getElementById('status-otwarcia');

// JavaScript bierze czas z komputera użytkownika (PHP – z serwera).
// Przeliczamy go na czas polski, żeby status był dobry też dla kogoś za granicą.
function czasWarszawa() {
  return new Date(new Date().toLocaleString('en-US', { timeZone: 'Europe/Warsaw' }));
}

function pokazStatusOtwarcia() {
  const teraz = czasWarszawa();
  const dzien = teraz.getDay();
  const godzina = teraz.getHours() + teraz.getMinutes() / 60;
  const dzis = GODZINY[dzien];
  let tekst;
  let otwarte = false;

  if (dzis && godzina >= dzis[0] && godzina < dzis[1]) {
    otwarte = true;
    tekst = 'Otwarte teraz · do ' + dzis[1] + ':00';
  } else if (dzis && godzina < dzis[0]) {
    tekst = 'Zamknięte · otwieramy dziś o ' + dzis[0] + ':00';
  } else {
    // szukamy najbliższego dnia, w którym warsztat jest czynny
    let kolejny = (dzien + 1) % 7;
    while (!GODZINY[kolejny]) kolejny = (kolejny + 1) % 7;
    const kiedy = kolejny === (dzien + 1) % 7 ? 'jutro' : NAZWY_DNI[kolejny];
    tekst = 'Zamknięte · otwieramy ' + kiedy + ' o ' + GODZINY[kolejny][0] + ':00';
  }

  statusOtwarcia.textContent = tekst;
  statusOtwarcia.classList.toggle('status-otwarcia--otwarte', otwarte);
  statusOtwarcia.hidden = false;
}

if (statusOtwarcia) {
  pokazStatusOtwarcia();
  setInterval(pokazStatusOtwarcia, 60000);   // odświeżaj co minutę
}

// ===== Pomysł 5: rezerwacja online =====
// Ten sam schemat co panel z Lab 4: fetch + POST + JSON, odpowiedź 201 albo błąd.
const formRezerwacja = document.getElementById('form-rezerwacja');
const rezerwacjaKomunikat = document.getElementById('rezerwacja-komunikat');

function komunikatRezerwacji(tekst, rodzaj) {
  rezerwacjaKomunikat.textContent = tekst;
  rezerwacjaKomunikat.className = 'komunikat pelna komunikat--' + rodzaj;
}

if (formRezerwacja) {
  formRezerwacja.addEventListener('submit', async function (event) {
    event.preventDefault();

    // szybka kontrola w przeglądarce – właściwa walidacja jest w rezerwacje.php
    if (!formRezerwacja.checkValidity()) {
      komunikatRezerwacji('Uzupełnij wszystkie wymagane pola.', 'blad');
      return;
    }

    const dane = {
      usluga_id: Number(formRezerwacja.usluga_id.value),
      data: formRezerwacja.data.value,
      imie: formRezerwacja.imie.value.trim(),
      telefon: formRezerwacja.telefon.value.trim(),
      uwagi: formRezerwacja.uwagi.value.trim(),
    };

    const przyciskWyslij = formRezerwacja.querySelector('button[type="submit"]');
    przyciskWyslij.disabled = true;   // blokada podwójnego kliknięcia

    try {
      const odpowiedz = await fetch('rezerwacje.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(dane),
      });
      const wynik = await odpowiedz.json();
      if (odpowiedz.status === 201) {
        komunikatRezerwacji('Dziękujemy! Rezerwacja nr ' + wynik.id + ': ' + wynik.usluga + ', ' + wynik.data + '. Oddzwonimy, żeby potwierdzić godzinę.', 'ok');
        formRezerwacja.reset();
      } else {
        komunikatRezerwacji(wynik.blad || ('Błąd HTTP ' + odpowiedz.status), 'blad');
      }
    } catch (blad) {
      komunikatRezerwacji('Brak połączenia z serwerem. Zadzwoń: 500 100 100.', 'blad');
    } finally {
      przyciskWyslij.disabled = false;
    }
  });
}
