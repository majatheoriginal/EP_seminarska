# REST API za Android katalog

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
