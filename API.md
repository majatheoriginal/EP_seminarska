# REST API za Android

## Seja stranke

Prijava in odjava zahtevata HTTPS in metodo POST. HTTP vrne 403, druga metoda 405.
Pošlji `POST /api/index.php?vir=prijava` z glavo `Content-Type: application/json`
in telesom `{"eposta":"stranka@example.com","geslo":"primer-gesla"}`.
Uspeh vrne 200, na primer `{"stranka":{"id":1,"ime":"Ana"}}`, in nov sejni
piškotek `EPAPISESSID` z omejitvami Secure, HttpOnly, SameSite=Strict ter potjo do API-ja.
Neveljaven JSON ali prazni/manjkajoči polji vrnejo 400. Napačno geslo, neznan
račun in neaktivna stranka vrnejo 401 z `{"error":"Napačna e-pošta ali geslo."}`.

Pri odjavi pošlji `POST /api/index.php?vir=odjava` z istim piškotkom.
Telo ni potrebno. Uspeh vrne 200 in `{"odjavljen":true}`. Strežnik izbriše sejo
in poteče piškotek. Pri že neveljavni seji vrne 401 in `{"error":"Seja ni veljavna."}`.
Odjemalec v obeh primerih odstrani lokalno sejo. Ob napaki povezave lahko odjavo ponovi.

## Profil stranke

Vsi zahtevki zahtevajo HTTPS in sejni piškotek `EPAPISESSID` iz prijave. ID
aktivne stranke se prebere iz seje. Pri neveljavni seji je odgovor `401` z
`{"error":"Seja ni veljavna."}`.

- `GET /api/index.php?vir=profil` vrne trenutne podatke.
- `POST /api/index.php?vir=profil` z glavo `Content-Type: application/json`
  shrani vseh sedem obveznih polj. Pošlji objekt brez ovoja `profil`:

```json
{"ime":"Ana","priimek":"Novak","eposta":"ana@example.com","ulica":"Cvetna ulica","hisna_stevilka":"3a","posta":"Ljubljana","postna_stevilka":"1000"}
```

Obe metodi ob uspehu vrneta `200` s podatki v ovoju `profil`:

```json
{"profil":{"ime":"Ana","priimek":"Novak","eposta":"ana@example.com","ulica":"Cvetna ulica","hisna_stevilka":"3a","posta":"Ljubljana","postna_stevilka":"1000"}}
```

Neveljavna polja vrnejo `422`, na primer `{"error":"E-pošta ni veljavna."}`.
E-pošta drugega računa vrne `409` z `{"error":"Ta e-pošta je že registrirana."}`.

### Sprememba gesla

Pošlji `POST /api/index.php?vir=geslo` z glavo `Content-Type: application/json`:

```json
{"staro_geslo":"trenutno-geslo","novo_geslo":"novo-geslo","novo_geslo2":"novo-geslo"}
```

Uspeh vrne `200` in `{"spremenjeno":true}`. Napačno trenutno geslo vrne
`422` z `{"error":"Trenutno geslo ni pravilno."}`. Novo geslo mora ustrezati
pravilom spletnega profila. Če se je geslo med zahtevkoma spremenilo, lahko API
vrne `409`. Neveljaven JSON pri obeh zahtevkih POST vrne `400`. Brez HTTPS je
odgovor `403`, za nedovoljeno metodo pa `405`.

## Košarica in nakup (A4)

Zahtevki uporabljajo HTTPS in sejni piškotek `EPAPISESSID`.
`GET /api/index.php?vir=kosarica` prebere stanje. Zahtevek
`POST /api/index.php?vir=kosarica` sprejme enega od teh JSON objektov.

```json
{"akcija":"dodaj","artikel_id":"1","kolicina":1}
```

```json
{"akcija":"kolicina","artikel_id":"1","kolicina":2}
```

```json
{"akcija":"odstrani","artikel_id":"1"}
```

Branje in sprememba vrneta `200` s trenutnim stanjem košarice. Pri prazni
košarici sta vrednosti `items: []` in `totalInCents: 0`.

```json
{"items":[{"id":"1","name":"Bombažna majica","priceInCents":1599,"quantity":2,"lineTotalInCents":3198}],"totalInCents":3198}
```

Za potrditveni dialog uporabi postavke in znesek košarice. Po potrditvi
pošlji `POST /api/index.php?vir=nakup` z JSON telesom `{}`. Strežnik odda
naročilo iz trenutne košarice in jo izprazni. Odgovor `201` je na primer
`{"orderId":"7","status":"neobdelano"}`.

Manjkajoča seja vrne `401`, prazen nakup `409`, neveljavni podatki `422`,
manjkajoč ali neaktiven artikel `404`. Pri zahtevkih POST uporabi glavo
`Content-Type: application/json`.

## Zgodovina naročil (A6)

Zahtevka uporabljata HTTPS in sejni piškotek `EPAPISESSID`. Vrneta samo
naročila prijavljene stranke, vključno z neobdelanimi, potrjenimi,
preklicanimi in storniranimi.

`GET /api/index.php?vir=narocila` vrne seznam s statusom `200` ali `[]`,
če stranka še nima naročil.

```json
[
  {"id":"1","orderedAt":"2026-12-01 10:00:00","status":"potrjeno","totalInCents":1499}
]
```

`GET /api/index.php?vir=narocila&id=1` vrne podrobnosti. Zneski so v
centih, cena artikla pa je cena ob nakupu.

```json
{
  "id":"1",
  "orderedAt":"2026-12-01 10:00:00",
  "status":"potrjeno",
  "totalInCents":1499,
  "items":[{"id":"1","name":"Bombažna majica","priceInCents":1499,"quantity":1,"lineTotalInCents":1499}]
}
```

Manjkajoča ali neveljavna seja vrne `401`, neveljaven ID `400`, tuje ali
neobstoječe naročilo pa `404`.

## Katalog

Poti so relativne na spletni koren `trgovina/`. Na virtualki z namestitvijo
v podmapi ohrani predpono namestitve. Android potrebuje dosegljiv HTTPS naslov
in javni certifikat certifikatne agencije, ki je podpisala strežniško potrdilo.

## Seznam aktivnih artiklov

`GET /api/index.php?vir=artikli`

```json
[
  {"id": "1", "name": "Čaj", "priceInCents": 499}
]
```

Odgovor ima status `200`. Če ni aktivnih artiklov, je odgovor `[]`.

## Podrobnosti aktivnega artikla

`GET /api/index.php?vir=artikli&id=1`

```json
{"id": "1", "name": "Čaj", "priceInCents": 499, "description": "Zeleni čaj."}
```

Odgovor ima status `200`. ID je niz, cena je celo število centov, manjkajoč
opis pa je prazen niz.

## Napake

| Status | Pomen |
| --- | --- |
| `400` | ID ni pozitivno celo število. |
| `404` | Vir ne obstaja ali pa je artikel neaktiven oziroma ga ni. |
| `405` | Zahtevek uporablja drugo metodo. Glava `Allow` vsebuje `GET`. |
| `500` | Strežniška napaka. |

Primer telesa napake je `{"error":"Artikel ne obstaja."}`.
