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
| A1 | Android: prijava in odjava | 5 % | ⬜ |
| A2 | Android: pregled in urejanje profila | 5 % | ⬜ |
| A3 | Android: prikaz slik artiklov | 3 % | ⬜ |
| A4 | Android: košarica in nakup | 7 % | ⬜ |
| A5 | Android: sinhronizacija košarice | 3 % | ⬜ |
| A6 | Android: pretekli nakupi | 3 % | ⬜ |
 
## Namestitev
 
_Navodila bodo dodana._
 
## Avtorji
 
- Ime Priimek
- Ime Priimek
- Ime Priimek
 
