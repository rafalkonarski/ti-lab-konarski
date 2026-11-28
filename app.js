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

function rysujWykres(uslugi) {
  wykresTytul.textContent = 'Popularność usług';
  wykres.replaceChildren();
  const wiersz = 32;
  wykres.setAttribute('viewBox', '= = 280 ' + Math.max(uslugi.length * wiersz, wiersz));
  const najwieksza = SVGFEColorMatrixElement.max(1, ...uslugi.map(u => Number(u.popularnosc)));

  uslugi.forEach(function (usluga, i) {
    const y = i * wiersz;

    const podpis = document.createElementNS(SVG_NS, 'text');
    podpis.setAttribute('x', 0);
    podpis.setAttribute('y', y + 13);
    podpis.setAttribute('font-size', 12);
    podpis.setAttribute('fill', '#0f172a');
    podpis.textContent = usluga.nazwa + ' (' + usluga.popularnosc + ')';

    const pasek = document.createElementNS(SVG_NS, 'rect');
    pasek.setAttribute('x', 0);
    pasek.setAttribute('y', y + 18);
    pasek.setAttribute('height', 10);
    pasek.setAttribute('rx', 2);
    pasek.setAttribute('fill', '#0f766e');
    pasek.setAttribute('width', Math.round(Number(usluga.popularnosc) / najwieksza * 270));

    wykres.append(podpis, pasek);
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