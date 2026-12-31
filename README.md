# Spletna prodajalna
 
Seminarska naloga: model spletne prodajalne s spletnim vmesnikom in Android aplikacijo.
 
## Tehnologije
 
- **Linux** + **Apache** (strežnik)
- **MySQL** (podatkovna baza)
- **PHP** (zaledje)
- **SSL / certifikati X.509** (zavarovan kanal in overjanje uporabnikov)
- **Android** (mobilna aplikacija)
## Vloge uporabnikov
 
| Vloga | Atributi | Prijava |
|---|---|---|
| Administrator | ime, priimek, e-pošta, geslo | certifikat X.509 |
| Prodajalec | ime, priimek, e-pošta, geslo | certifikat X.509 |
| Stranka | ime, priimek, naslov (ulica, hišna št., pošta, poštna št.), e-pošta, geslo | e-pošta + geslo (HTTPS) |
| Anonimni odjemalec | / | brez prijave |
 
## Osnovne funkcionalnosti
 
### Administrator
- [ ] Prijava in odjava (certifikat X.509)
- [ ] Posodobitev lastnega gesla in atributov
- [ ] Ustvarjanje, aktiviranje, deaktiviranje in urejanje prodajalcev
### Prodajalec
- [ ] Prijava in odjava (certifikat X.509)
- [ ] Posodobitev lastnega gesla in atributov
- [ ] Pregled neobdelanih naročil, potrjevanje in preklic
- [ ] Zgodovina potrjenih naročil in storniranje
- [ ] Upravljanje artiklov (ustvarjanje, aktiviranje, deaktiviranje, urejanje)
- [ ] Upravljanje strank (ustvarjanje, aktiviranje, deaktiviranje, urejanje)
### Stranka
- [ ] Prijava in odjava
- [ ] Posodobitev lastnega gesla in atributov
- [ ] Pregled artiklov
- [ ] Košarica (dodajanje, odstranjevanje, spreminjanje količine)
- [ ] Zaključek nakupa s predračunom
- [ ] Seznam preteklih naročil
### Anonimni odjemalec
- [ ] Pregled artiklov
- [ ] Registracija (prek HTTPS)
### Android aplikacija
- [ ] Spletna storitev (API) za komunikacijo s prodajalno
- [ ] Zaslon s seznamom artiklov
- [ ] Zaslon s podrobnostmi artikla
### Statusi naročil
- **Neobdelano**: stranka je oddala naročilo
- **Potrjeno**: prodajalec ga je potrdil
- **Preklicano**: prodajalec ga je preklical
- **Stornirano**: potrjeno naročilo, ki je bilo naknadno stornirano
Končni Android projekt je v mapi `EPProjektSTrgovina/`. [Navodila za zagon](EPProjektSTrgovina/README.md).

## Ostale zahteve
 
- [ ] Lastna certifikatna agencija in strežniško potrdilo v Apachu
- [ ] Osebni certifikati, povezani z uporabniki v bazi
- [ ] Zaščita pred SQL injection in XSS
- [ ] Pravilna raba GET / POST
- [ ] Varna hramba gesel (hash)
- [ ] Baza normalizirana do 3NF
- [ ] Mehki izbris (deaktivacija namesto brisanja)
## Razširjene storitve
 
| Oznaka | Opis | Delež | Status |
|---|---|---|---|
| V1 | CAPTCHA pri registraciji | 5 % | ⬜ |
| V2 | Potrditveni e-mail pri registraciji | 5 % | ⬜ |
| UI1 | CSS/JS vmesnik z AJAX / Vue.js | do 6 % | ⬜ |
| UI2 | Slike artiklov (več slik na artikel) | 7 % | ⬜ |
| UI3 | Iskanje z binarnimi operatorji | 3 % | ⬜ |
| UI4 | Ocenjevanje artiklov | 4 % | ⬜ |
| A1 | Android: prijava in odjava | 5 % | ✅ |
| A2 | Android: pregled in urejanje profila | 5 % | ✅ |
| A3 | Android: prikaz slik artiklov | 3 % | ⬜ |
| A4 | Android: košarica in nakup | 7 % | ✅ |
| A5 | Android: sinhronizacija košarice | 3 % | ⬜ |
| A6 | Android: pretekli nakupi | 3 % | ✅ |
 
## Struktura projekta

```
EP_seminarska/
├── apache/ep-trgovina.conf     Apache nastavitve (HTTP, HTTPS, certifikati)        [1]
├── baza/
│   ├── shema.sql               tabele                                             [1]
│   ├── podatki.sql             začetni in testni podatki                          [1+2]
│   └── ustvari_administratorja.php   CLI skripta za prvega administratorja        [1]
├── android/                    Android aplikacija                                 [3]
└── trgovina/                   spletna aplikacija (Document Root)
    ├── index.php               usmerjevalnik (?stran=...)                         [1+2]
    ├── config.php              nastavitve baze (privzeto VM)                      [1]
    ├── config.local.php        lokalne nastavitve, NI v gitu
    ├── model/                  dostop do baze, brez HTML (uporablja tudi API)
    │   ├── DBInit.php          povezava PDO                                       [1]
    │   ├── Auth.php            certifikat X.509, seja stranke                     [1+2]
    │   ├── ArtikelDB.php, UporabnikDB.php, SlikaDB.php                            [1+2]
    │   ├── KosaricaDB.php, NarociloDB.php, OcenaDB.php                            [2]
    │   └── AbstractDB.php                                                         [1]
    ├── controller/             obdelava zahtevkov
    │   ├── ArtikelController, UporabnikController, KosaricaController, NarociloController  [2]
    │   └── AdminController, ProdajalecController                                  [1]
    ├── view/                   HTML predloge
    │   ├── ViewHelper.php, layout/ (glava, noga)                                  [2]
    │   ├── trgovina/           strani za stranko                                  [2]
    │   ├── admin/, prodajalec/                                                    [1]
    ├── api/                    REST API (JSON)                                    [3]
    └── static/                 CSS, JS, slike artiklov                            [2]
```

Arhitektura sledi vzorcu MVC (vaja 8): `index.php` izbere kontroler, kontroler pokliče model in podatke preda pogledu prek `ViewHelper::render()`.

## Namestitev

### 1. Baza
```bash
mysql -u root -p < baza/shema.sql
```
Prvi administrator (v terminalu):
```bash
php baza/ustvari_administratorja.php
```

### 2. Nastavitve baze
`trgovina/config.php` ima privzete vrednosti za VM z vaj (`localhost:3306`, `root` / `ep`) in na VM deluje brez sprememb.

Če imaš drugačno okolje (npr. MAMP na macOS), ustvari `trgovina/config.local.php`, ki ni v gitu, in vpiši samo vrednosti, ki se razlikujejo:
```php
<?php
return [
    'port'  => 8889,
    'geslo' => 'root',
];
```
Ključi: `gostitelj`, `port`, `ime_baze`, `uporabnik`, `geslo`.

### 3. Spletni strežnik
- **VM (vaje):** repozitorij kloniraj v `~/NetBeansProjects/` in odpri `http://localhost/netbeans/EP_seminarska/trgovina/`
- **Produkcijska postavitev:** `apache/ep-trgovina.conf` kopiraj v `/etc/apache2/sites-available/`, vklopi z `a2ensite` in `systemctl reload apache2`
- **MAMP:** Document Root nastavi na mapo `trgovina/`

### 4. Uprava
Administrator in prodajalec dostopata na `https://.../index.php?stran=uprava` z osebnim certifikatom X.509 v brskalniku.

## Pravila za delo

- Vsak dela na svoji veji in jo združi v `main`, ko deluje.
- V `require` uporabljaj `__DIR__` in točne velike/male črke imen datotek (Linux jih razlikuje).
- SQL samo v `model/`, s prepared statements. Izpis v pogledih vedno skozi `htmlspecialchars`.
- Če spremeniš `baza/shema.sql`, obvesti ostale, da bazo ponovno uvozijo.

## Razdelitev dela

| Član | Področje |
|---|---|
| [1] | podatkovna baza, Apache, certifikati, administrator, prodajalec |
| [2] | spletna trgovina: katalog, registracija, prijava stranke, košarica, nakup, naročila, UI |
| [3] | REST API in Android aplikacija |
 
## Avtorji
 
- Ime Priimek
- Ime Priimek
- Ime Priimek
 
