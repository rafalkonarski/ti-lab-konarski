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

async function wczytajUslugi() {
  try {
    const odpowiedz = await fetch('api.php');
    if (!odpowiedz.ok) throw new Error ('HTTP ' + odpowiedz.status);
    pokazTabele(await odpowiedz.json());
  } catch(blad) {
    statusInfo.textContent = 'Nie udało się wczytać cennika.';
  }
}

// index.html (GitHub Pages) nie ma PHP ani tabeli #cennik-body, więc tam nie pytamy API
if (cennik) {
  wczytajUslugi();
}