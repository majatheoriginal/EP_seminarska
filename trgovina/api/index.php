<?php
declare(strict_types=1);

function posljiJson(int $status, array $podatki): void
{
    $json = json_encode($podatki, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo $json;
    exit;
}

function cenaVCentih(string $cena): int
{
    // PDO vrne MySQL DECIMAL z dvema decimalkama.
    $centi = ltrim(str_replace('.', '', $cena), '0');
    $znesek = filter_var($centi === '' ? '0' : $centi, FILTER_VALIDATE_INT);
    if ($znesek === false) {
        throw new OverflowException('Cena je zunaj dovoljenega obsega.');
    }
    return $znesek;
}

function povzetekArtikla(array $artikel): array
{
    return [
        'id' => (string) $artikel['id'],
        'name' => $artikel['naziv'],
        'priceInCents' => cenaVCentih((string) $artikel['cena']),
    ];
}

function odpriSejoApi(): array
{
    $pot = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
    $cookie = ['path' => $pot, 'secure' => true, 'httponly' => true, 'samesite' => 'Strict'];
    session_name('EPAPISESSID');
    session_set_cookie_params($cookie);
    if (!session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cache_limiter' => ''])) {
        throw new RuntimeException('Session unavailable');
    }
    return $cookie;
}

function zahtevajAktivnoSejoApi(): int
{
    if (empty($_COOKIE['EPAPISESSID'])) {
        posljiJson(401, ['error' => 'Seja ni veljavna.']);
    }
    require_once __DIR__ . '/../model/UporabnikDB.php';
    odpriSejoApi();
    $strankaId = $_SESSION['stranka_id'] ?? null;
    if (!is_int($strankaId) || $strankaId < 1 || UporabnikDB::getProfil($strankaId, true) === null) {
        posljiJson(401, ['error' => 'Seja ni veljavna.']);
    }
    return $strankaId;
}

function sejaStranke(string $vir): void
{
    header('Cache-Control: no-store');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        posljiJson(405, ['error' => 'Dovoljena je samo metoda POST.']);
    }
    if (($_SERVER['HTTPS'] ?? '') !== 'on') {
        posljiJson(403, ['error' => 'Potreben je HTTPS.']);
    }
    if ($vir === 'prijava') {
        $podatki = json_decode(file_get_contents('php://input'));
        if (!is_object($podatki) || !is_string($podatki->eposta ?? null)
            || trim($podatki->eposta) === '' || !is_string($podatki->geslo ?? null) || $podatki->geslo === '') {
            posljiJson(400, ['error' => 'Potrebna sta e-pošta in geslo.']);
        }
        require_once __DIR__ . '/../model/UporabnikDB.php';
        $stranka = UporabnikDB::preveriPrijavo($podatki->eposta, $podatki->geslo);
        if ($stranka === null) {
            posljiJson(401, ['error' => 'Napačna e-pošta ali geslo.']);
        }
    }
    $cookie = odpriSejoApi();
    if ($vir === 'prijava') {
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Session unavailable');
        }
        $_SESSION = ['stranka_id' => $stranka['id'], 'stranka_ime' => $stranka['ime']];
        if (!session_write_close()) {
            throw new RuntimeException('Session unavailable');
        }
        posljiJson(200, ['stranka' => $stranka]);
    }
    $prijavljen = isset($_SESSION['stranka_id']);
    $_SESSION = [];
    if (!session_destroy()) {
        throw new RuntimeException('Session unavailable');
    }
    setcookie(session_name(), '', ['expires' => 1] + $cookie);
    if (!$prijavljen) {
        posljiJson(401, ['error' => 'Seja ni veljavna.']);
    }
    posljiJson(200, ['odjavljen' => true]);
}

function profilAliGesloStranke(string $vir): void
{
    header('Cache-Control: no-store');
    $metoda = $_SERVER['REQUEST_METHOD'];
    if ($metoda !== 'POST' && !($vir === 'profil' && $metoda === 'GET')) {
        header($vir === 'profil' ? 'Allow: GET, POST' : 'Allow: POST');
        posljiJson(405, ['error' => 'Metoda za ta vir ni dovoljena.']);
    }
    if (($_SERVER['HTTPS'] ?? '') !== 'on') {
        posljiJson(403, ['error' => 'Potreben je HTTPS.']);
    }

    require_once __DIR__ . '/../model/UporabnikDB.php';
    odpriSejoApi();
    $id = filter_var($_SESSION['stranka_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $profil = $id === false ? null : UporabnikDB::getProfil($id, true);
    if ($profil === null) {
        posljiJson(401, ['error' => 'Seja ni veljavna.']);
    }

    if ($vir === 'geslo') {
        spremeniGesloStranke($id, preberiObjektJson());
    }

    $polja = [
        'ime' => 100, 'priimek' => 100, 'eposta' => 255, 'ulica' => 150,
        'hisna_stevilka' => 20, 'posta' => 100, 'postna_stevilka' => 10,
    ];
    if ($metoda === 'GET') {
        posljiJson(200, ['profil' => array_intersect_key($profil, $polja)]);
    }

    $vnos = preberiObjektJson();
    $podatki = [];
    foreach ($polja as $polje => $najvec) {
        $vrednost = $vnos->$polje ?? null;
        if (!is_string($vrednost) || trim($vrednost) === '') {
            posljiJson(422, ['error' => 'Izpolni vsa polja.']);
        }
        $vrednost = trim($vrednost);
        if (preg_match_all('/./us', $vrednost) > $najvec) {
            posljiJson(422, ['error' => 'Eno od polj je predolgo.']);
        }
        $podatki[$polje] = $vrednost;
    }
    if (!filter_var($podatki['eposta'], FILTER_VALIDATE_EMAIL)) {
        posljiJson(422, ['error' => 'E-pošta ni veljavna.']);
    }
    if (UporabnikDB::emailExist($podatki['eposta'], $id)) {
        posljiJson(409, ['error' => 'Ta e-pošta je že registrirana.']);
    }

    try {
        $posodobljen = UporabnikDB::updateProfil(
            $id, $podatki['ime'], $podatki['priimek'], $podatki['eposta'], $podatki['ulica'],
            $podatki['hisna_stevilka'], $podatki['posta'], $podatki['postna_stevilka'], true
        );
    } catch (PDOException $napaka) {
        // Unikatni indeks obravnava tudi sočasni zahtevek z isto e-pošto.
        if ((int) ($napaka->errorInfo[1] ?? 0) === 1062) {
            posljiJson(409, ['error' => 'Ta e-pošta je že registrirana.']);
        }
        throw $napaka;
    }
    if (!$posodobljen) {
        posljiJson(401, ['error' => 'Seja ni veljavna.']);
    }
    $_SESSION['stranka_ime'] = $podatki['ime'];
    posljiJson(200, ['profil' => $podatki]);
}

function preberiObjektJson(): stdClass
{
    $podatki = json_decode(file_get_contents('php://input'));
    if (!$podatki instanceof stdClass) {
        posljiJson(400, ['error' => 'Pričakovan je objekt JSON.']);
    }
    return $podatki;
}

function spremeniGesloStranke(int $id, stdClass $podatki): void
{
    $staro = $podatki->staro_geslo ?? null;
    $novo = $podatki->novo_geslo ?? null;
    $potrditev = $podatki->novo_geslo2 ?? null;
    if (!is_string($staro) || !is_string($novo) || !is_string($potrditev)
        || $staro === '' || $novo === '' || $potrditev === '') {
        posljiJson(422, ['error' => 'Izpolni vsa polja za geslo.']);
    }

    $zgoscevanje = UporabnikDB::getGeslo($id);
    if ($zgoscevanje === null || !password_verify($staro, $zgoscevanje)) {
        posljiJson(422, ['error' => 'Trenutno geslo ni pravilno.']);
    }
    if (strlen($novo) < 8) {
        posljiJson(422, ['error' => 'Novo geslo mora imeti vsaj 8 znakov.']);
    }
    if ($novo !== $potrditev) {
        posljiJson(422, ['error' => 'Novi gesli se ne ujemata.']);
    }
    if ($novo === $staro) {
        posljiJson(422, ['error' => 'Novo geslo mora biti drugačno od trenutnega.']);
    }
    if (str_contains($novo, "\0") || (PASSWORD_DEFAULT === PASSWORD_BCRYPT && strlen($novo) > 72)) {
        posljiJson(422, ['error' => 'Novo geslo vsebuje nedovoljen znak ali je predolgo.']);
    }
    if (!UporabnikDB::updateGeslo($id, $novo, $zgoscevanje)) {
        if (UporabnikDB::getProfil($id, true) === null) {
            posljiJson(401, ['error' => 'Seja ni veljavna.']);
        }
        posljiJson(409, ['error' => 'Geslo se je medtem spremenilo. Za spremembo vnesi trenutno geslo.']);
    }
    posljiJson(200, ['spremenjeno' => true]);
}

try {
    $vir = $_GET['vir'] ?? null;
    if ($vir === 'prijava' || $vir === 'odjava') {
        sejaStranke($vir);
    }
    if ($vir === 'kosarica' || $vir === 'nakup') {
        require_once __DIR__ . '/kosarica.php';
        kosaricaAliNakup($vir);
    }
    if ($vir === 'profil' || $vir === 'geslo') {
        profilAliGesloStranke($vir);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        posljiJson(405, ['error' => 'Dovoljena je samo metoda GET.']);
    }

    if ($vir === 'narocila') {
        require_once __DIR__ . '/narocila.php';
        posljiNarocila();
    }

    if ($vir !== 'artikli') {
        posljiJson(404, ['error' => 'Vir ne obstaja.']);
    }

    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        posljiJson(400, ['error' => 'ID artikla mora biti pozitivno celo število.']);
    }

    require_once __DIR__ . '/../model/ArtikelDB.php';

    if ($id === null) {
        posljiJson(200, array_map('povzetekArtikla', ArtikelDB::getAllActive()));
    }

    $artikel = ArtikelDB::getById($id);
    if ($artikel === null) {
        posljiJson(404, ['error' => 'Artikel ne obstaja.']);
    }

    $podatki = povzetekArtikla($artikel);
    $podatki['description'] = $artikel['opis'] ?? '';
    posljiJson(200, $podatki);
} catch (Throwable $napaka) {
    error_log('Napaka pri obdelavi zahtevka API.');
    posljiJson(500, ['error' => 'Prišlo je do napake na strežniku.']);
}
