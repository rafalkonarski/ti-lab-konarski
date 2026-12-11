<?php
require 'auth.php';
require 'baza.php';

$blad = '';
$edytowana = null;   // usługa, którą właśnie edytujemy (formularz po prawej)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // każdy formularz panelu musi przynieść token z sesji (ochrona przed CSRF)
    if (!csrf_poprawny($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Nieprawidłowy token formularza. Odśwież panel i spróbuj ponownie.');
    }

    $akcja = $_POST['akcja'] ?? '';

    if ($akcja === 'dodaj') {
        $nazwa = trim($_POST['nazwa'] ?? '');
        $czas = trim($_POST['czas'] ?? '');
        $cena = (int) ($_POST['cena'] ?? 0);

        if ($nazwa !== '' && mb_strlen($nazwa) <= 100 && mb_strlen($czas) <= 20 && $cena > 0) {
            $z = $pdo->prepare('INSERT INTO uslugi (nazwa, czas, cena) VALUES (:nazwa, :czas, :cena)');
            $z->execute(['nazwa' => $nazwa, 'czas' => $czas, 'cena' => $cena]);
            header('Location: admin.php?ok=dodano');
            exit;
        }

        $blad = 'Podaj nazwę (do 100 znaków) i cenę większą od zera.';
    }

    // edycja usługi (Update w CRUD)
    if ($akcja === 'edytuj') {
        $id = (int) ($_POST['id'] ?? 0);
        $nazwa = trim($_POST['nazwa'] ?? '');
        $czas = trim($_POST['czas'] ?? '');
        $cena = (int) ($_POST['cena'] ?? 0);

        if ($nazwa !== '' && mb_strlen($nazwa) <= 100 && mb_strlen($czas) <= 20 && $cena > 0) {
            $z = $pdo->prepare('UPDATE uslugi SET nazwa = :nazwa, czas = :czas, cena = :cena WHERE id = :id');
            $z->execute(['nazwa' => $nazwa, 'czas' => $czas, 'cena' => $cena, 'id' => $id]);
            header('Location: admin.php?ok=zmieniono');
            exit;
        }

        $blad = 'Podaj nazwę (do 100 znaków) i cenę większą od zera.';
        $edytowana = ['id' => $id, 'nazwa' => $nazwa, 'czas' => $czas, 'cena' => $cena];
    }

    // rezerwacje: zmiana statusu i usuwanie
    if ($akcja === 'status_rezerwacji') {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['nowa', 'potwierdzona', 'zrealizowana'], true)) {
            $z = $pdo->prepare('UPDATE rezerwacje SET status = :status WHERE id = :id');
            $z->execute(['status' => $status, 'id' => (int) ($_POST['id'] ?? 0)]);
        }
        header('Location: admin.php?ok=status#rezerwacje');
        exit;
    }

    if ($akcja === 'usun_rezerwacje') {
        $z = $pdo->prepare('DELETE FROM rezerwacje WHERE id = :id');
        $z->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        header('Location: admin.php?ok=usunieto_rez#rezerwacje');
        exit;
    }

    if ($akcja === 'usun') {
        $z = $pdo->prepare('DELETE FROM uslugi WHERE id = :id');
        $z->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        header('Location: admin.php?ok=usunieto');
        exit;
    }
}

$komunikaty = [
    'dodano' => 'Usługa dodana.',
    'zmieniono' => 'Zmiany zapisane.',
    'usunieto' => 'Usługa usunięta.',
    'status' => 'Zmieniono status rezerwacji.',
    'usunieto_rez' => 'Rezerwacja usunięta.',
];
$ok = $komunikaty[$_GET['ok'] ?? ''] ?? '';

$uslugi = $pdo->query('SELECT id, nazwa, czas, cena FROM uslugi ORDER BY nazwa')->fetchAll();

// admin.php?edytuj=3 – wczytaj usługę do formularza edycji
if ($edytowana === null && isset($_GET['edytuj'])) {
    $z = $pdo->prepare('SELECT id, nazwa, czas, cena FROM uslugi WHERE id = ?');
    $z->execute([(int) $_GET['edytuj']]);
    $edytowana = $z->fetch() ?: null;
}

// LEFT JOIN: rezerwacja nie znika z listy, gdy ktoś usunie jej usługę z cennika
$rezerwacje = $pdo->query('SELECT r.id, COALESCE(u.nazwa, \'(usługa usunięta)\') AS usluga, r.imie, r.telefon, r.data, r.uwagi, r.status
                           FROM rezerwacje r LEFT JOIN uslugi u ON u.id = r.usluga_id
                           ORDER BY r.status = \'zrealizowana\', r.data')->fetchAll();
$noweRezerwacje = count(array_filter($rezerwacje, fn($r) => $r['status'] === 'nowa'));
$kolorStatusu = ['nowa' => 'warning', 'potwierdzona' => 'primary', 'zrealizowana' => 'success'];
?>
<!doctype html>
<html lang="pl">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Panel · Szprycha</title>
    <meta name="csrf" content="<?= htmlspecialchars($_SESSION['csrf']) ?>" />
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous" />
  </head>
  <body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
      <div class="container">
        <span class="navbar-brand">Szprycha · panel</span>
        <div class="d-flex align-items-center gap-3">
          <span class="navbar-text">Zalogowany: <?= htmlspecialchars($_SESSION['uzytkownik']) ?></span>
          <a href="index.php" class="btn btn-sm btn-outline-light">Strona</a>
          <form method="post" action="wyloguj.php" class="m-0">
            <?= csrf_pole() ?>
            <button class="btn btn-sm btn-light">Wyloguj</button>
          </form>
        </div>
      </div>
    </nav>

    <main class="container py-4">
      <h1 class="h3 mb-4">Usługi w cenniku</h1>

      <?php if ($ok): ?>
        <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
      <?php endif; ?>
      <?php if ($blad): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($blad) ?></div>
      <?php endif; ?>

      <div class="row g-4">
        <div class="col-lg-8">
          <div class="table-responsive">
            <table class="table table-striped align-middle bg-white">
              <thead>
                <tr>
                  <th>Usługa</th>
                  <th>Czas</th>
                  <th class="text-end">Cena</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="lista-uslug">
                <?php foreach ($uslugi as $usluga): ?>
                  <tr>
                    <td><?= htmlspecialchars($usluga['nazwa']) ?></td>
                    <td><?= htmlspecialchars($usluga['czas']) ?></td>
                    <td class="text-end text-nowrap"><?= (int) $usluga['cena'] ?> zł</td>
                    <td class="text-end text-nowrap">
                      <a href="admin.php?edytuj=<?= (int) $usluga['id'] ?>" class="btn btn-sm btn-outline-primary">Edytuj</a>
                      <form method="post" class="d-inline" onsubmit="return confirm('Usunąć tę usługę?')">
                        <?= csrf_pole() ?>
                        <input type="hidden" name="akcja" value="usun" />
                        <input type="hidden" name="id" value="<?= (int) $usluga['id'] ?>" />
                        <button class="btn btn-sm btn-outline-danger">Usuń</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="col-lg-4">
          <?php if ($edytowana): ?>
          <form method="post" class="card card-body border-primary">
            <h2 class="h5 mb-3">Edytuj usługę</h2>
            <?= csrf_pole() ?>
            <input type="hidden" name="akcja" value="edytuj" />
            <input type="hidden" name="id" value="<?= (int) $edytowana['id'] ?>" />
            <div class="mb-3">
              <label for="e-nazwa" class="form-label">Nazwa</label>
              <input id="e-nazwa" name="nazwa" class="form-control" required maxlength="100"
                     value="<?= htmlspecialchars($edytowana['nazwa']) ?>" />
            </div>
            <div class="mb-3">
              <label for="e-czas" class="form-label">Czas realizacji</label>
              <input id="e-czas" name="czas" class="form-control" maxlength="20"
                     value="<?= htmlspecialchars($edytowana['czas']) ?>" />
            </div>
            <div class="mb-3">
              <label for="e-cena" class="form-label">Cena (zł)</label>
              <input id="e-cena" name="cena" type="number" min="1" class="form-control" required
                     value="<?= (int) $edytowana['cena'] ?>" />
            </div>
            <div class="d-flex gap-2">
              <button class="btn btn-primary flex-fill">Zapisz zmiany</button>
              <a href="admin.php" class="btn btn-outline-secondary">Anuluj</a>
            </div>
          </form>
          <?php else: ?>
          <form method="post" class="card card-body" id="form-usluga">
            <h2 class="h5 mb-3">Dodaj usługę</h2>
            <?= csrf_pole() ?>
            <input type="hidden" name="akcja" value="dodaj" />
            <div class="mb-3">
              <label for="nazwa" class="form-label">Nazwa</label>
              <input id="nazwa" name="nazwa" class="form-control" required maxlength="100" />
            </div>
            <div class="mb-3">
              <label for="czas" class="form-label">Czas realizacji</label>
              <input id="czas" name="czas" class="form-control" maxlength="20" placeholder="np. 2h" />
            </div>
            <div class="mb-3">
              <label for="cena" class="form-label">Cena (zł)</label>
              <input id="cena" name="cena" type="number" min="1" class="form-control" required />
            </div>
            <button class="btn btn-primary w-100">Dodaj</button>
            <div id="komunikat" class="mt-3" role="status"></div>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <h2 class="h3 mt-5 mb-3" id="rezerwacje">
        Rezerwacje
        <?php if ($noweRezerwacje): ?>
          <span class="badge bg-warning text-dark align-middle fs-6"><?= $noweRezerwacje ?> nowe</span>
        <?php endif; ?>
      </h2>

      <?php if (!$rezerwacje): ?>
        <p class="text-muted">Brak rezerwacji. Pojawią się tu po wysłaniu formularza na stronie.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle bg-white">
            <thead>
              <tr>
                <th>Dzień</th>
                <th>Usługa</th>
                <th>Klient</th>
                <th>Uwagi</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rezerwacje as $r): ?>
                <tr>
                  <td class="text-nowrap"><?= htmlspecialchars($r['data']) ?></td>
                  <td><?= htmlspecialchars($r['usluga']) ?></td>
                  <td>
                    <?= htmlspecialchars($r['imie']) ?><br>
                    <a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $r['telefon'])) ?>" class="small"><?= htmlspecialchars($r['telefon']) ?></a>
                  </td>
                  <td class="small text-muted"><?= htmlspecialchars($r['uwagi']) ?></td>
                  <td>
                    <form method="post" class="d-flex gap-2">
                      <?= csrf_pole() ?>
                      <input type="hidden" name="akcja" value="status_rezerwacji" />
                      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
                      <select name="status" class="form-select form-select-sm border-<?= $kolorStatusu[$r['status']] ?? 'secondary' ?>" onchange="this.form.submit()">
                        <?php foreach (['nowa', 'potwierdzona', 'zrealizowana'] as $s): ?>
                          <option value="<?= $s ?>" <?= $s === $r['status'] ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  </td>
                  <td class="text-end">
                    <form method="post" class="d-inline" onsubmit="return confirm('Usunąć tę rezerwację?')">
                      <?= csrf_pole() ?>
                      <input type="hidden" name="akcja" value="usun_rezerwacje" />
                      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
                      <button class="btn btn-sm btn-outline-danger">Usuń</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </main>
    <script src="admin.js" defer></script>
  </body>
</html>