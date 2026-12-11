const formularz = document.getElementById('form-usluga');
const komunikat = document.getElementById('komunikat');
const lista = document.getElementById('lista-uslug');

function pokazKomunikat(tekst, rodzaj) {
    komunikat.className = 'alert alert-' + rodzaj + ' mt-3 mb-0';
    komunikat.textContent = tekst;
}

function dodajWiersz(usluga) {
    const tr = document.createElement('tr');

    const tdNazwa = document.createElement('td');
    tdNazwa.textContent = usluga.nazwa;

    const tdCzas = document.createElement('td');
    tdCzas.textContent = usluga.czas;

    const tdCena = document.createElement('td');
    tdCena.className = 'text-end text-nowrap';
    tdCena.textContent = usluga.cena + ' zł';

    const tdUsun = document.createElement('td');
    tdUsun.className = 'text-end text-muted small';
    tdUsun.textContent = 'nowa';

    tr.append(tdNazwa, tdCzas, tdCena, tdUsun);
    lista.append(tr);
}

// token CSRF z <meta name="csrf"> – serwer sprawdza go przy każdym POST do api.php
const tokenCsrf = document.querySelector('meta[name="csrf"]').content;

// formularz "Dodaj" nie istnieje, gdy po prawej jest formularz edycji
if (formularz) formularz.addEventListener('submit', async function(event) {
    event.preventDefault();

    const dane = {
        nazwa: formularz.nazwa.value.trim(),
        czas: formularz.czas.value.trim(),
        cena: Number(formularz.cena.value)
    };
    try {
        const odpowiedz = await fetch('api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-Token': tokenCsrf},
            body: JSON.stringify(dane),
        });
        const wynik = await odpowiedz.json();
        if (odpowiedz.status === 201) {
            dodajWiersz(wynik);
            pokazKomunikat('Dodano: ' + wynik.nazwa, 'success');
            formularz.reset();
        } else{
            pokazKomunikat(wynik.blad || ('Błąd HTTP ' + odpowiedz.status), 'danger');
        }
    } catch(blad){
        pokazKomunikat('Brak połączenia z serwerem.', 'danger');
    }
});