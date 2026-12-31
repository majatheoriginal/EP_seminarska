# Zagon Android aplikacije

Končni Android projekt je v mapi `EPProjektSTrgovina/`. Odpri to mapo v
Android Studiu in uporabi Android SDK 37 ter Gradle Wrapper iz repozitorija.
PHP zahtevki so dokumentirani v [API.md](../API.md).

## Preizkus na virtualki

1. Na virtualki zaženi Apache z veljavnim HTTPS potrdilom in MySQL. Spletni
   koren Apache naj kaže na `trgovina/` iz trenutne veje. Uporabi testno bazo
   in podatke iz `baza/`. Skripta `podatki.sql` izprazni tabele.
2. V VirtualBoxu nastavi preusmeritev TCP z `127.0.0.1:8443` na vrata
   `443` v virtualki. Po zagonu Android emulatorja zaženi
   `adb reverse tcp:8443 tcp:8443`. Po ponovnem zagonu emulatorja ukaz ponovi.
3. Zaženi različico `debug`. Privzeti naslov je
   `https://localhost:8443/api/index.php`. Strežniško potrdilo mora veljati
   za `localhost`. Debug različica zaupa javnemu certifikatu `epca.crt`
   iz mape `app/src/debug/res/raw/`.

## Skupni strežnik

Nastavi `shopApiUrl` na poln HTTPS naslov datoteke API-ja v svojem
uporabniškem `gradle.properties` ali pa ga podaj pri gradnji:

```powershell
.\gradlew.bat :app:assembleDebug "-PshopApiUrl=https://trgovina.example.si/api/index.php"
```

Če skupni strežnik uporablja lastno CA, v debug nastavitvah
`app/src/debug/res/xml/network_security_config.xml` nastavi ime tega
strežnika in uporabi njegov javni certifikat v `app/src/debug/res/raw/`.
Ime mora ustrezati strežniškemu potrdilu. Pri potrdilu javne CA se uporabi
sistemsko zaupanje Androida.

## Ročni preizkus

- Odpri katalog brez prijave in odpri podrobnosti artikla.
- Prijavi se s testnim računom stranke. Odpri profil, shrani naslov in
  preveri, da se prikaže tudi v spletnem profilu. Preizkusi spremembo gesla.
- Dodaj artikel, spremeni količino in preveri skupni znesek. V predračunu
  preveri kupca, naslov in postavke. Prekliči predračun in preveri, da je
  košarica ostala. Nato potrdi nakup s testnim računom.
- Odpri zgodovino. Novo naročilo mora imeti status `neobdelano`. Pri
  starejšem naročilu preveri postavke, ceno ob nakupu in skupni znesek.
- Odjavi se in preveri, da je katalog še dostopen.
