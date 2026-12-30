# Plugin: inventario per il passaggio al nuovo tema

Rilevato il 30 dicembre 2026 da API ed HTML pubblici di zonawrestling.net e dalle API del sito di prova.
Da fuori non si vedono i plugin che lavorano solo in bacheca: l'elenco va confermato da Giuseppe.

Il repository è **pubblico**: gli zip dei plugin non vanno caricati qui prima di aver controllato che non contengano chiavi.

## Plugin del sito non ancora sullo staging

| Plugin | Cosa si vede da fuori | Stato |
| --- | --- | --- |
| ZW Events Calendar | `zw_event`, `zw_federation`, parametro `zw_events`, widget `zw_upcoming_events`, blocco `zw-events-block` | codice da ricevere |
| Gemini/SEO | description, Open Graph, X e `NewsArticle` negli articoli | codice da ricevere |
| Controllo duplicati | `POST zw-ai-duplicate-check/v1/check` | codice da ricevere |
| Sottotitolo | `POST zw/v1/subtitle/{id}` | origine da chiarire |
| Articoli simili | `POST similar/v1/check` (titolo, testo, tag, giorni, soglia) | origine da chiarire: può essere di Giuseppe o di terzi |
| Riquadro Google (`zw-google-banner`) | «Banner Google - Zona Wrestling v2» in articoli ed eventi | da chiarire dove è inserito |

Già sullo staging: wp-wrestling-live, x-carousel-gallery, fantawrestling-pwa, zw-wwe-shop.
Il repository `zw-dirette-live` non contiene plugin: è il ponte che invia dirette e risultati alle API.

## ZW Events Calendar: differenze dal sostituto

Osservate sul sito pubblico; il codice non è ancora stato letto.

- **Filtra gli elenchi.** Senza parametri mostra solo gli eventi in programma, anche in API, sitemap e pagine delle federazioni. Con `?zw_events=past` dà quelli passati, con `?zw_events=all` tutti. Il sostituto non lo fa. Da controllare nel codice se il filtro tocca anche le query del tema: in quel caso «Eventi conclusi» resterebbe vuoto.
- Il riquadro «Dettagli evento» sta **prima** del testo, quello delle notizie dopo. Il tema li toglie entrambi, ovunque siano.
- Alcuni eventi hanno due federazioni (WWE e AAA, AEW e NJPW): il tema oggi mostra solo la prima.
- I campi esposti dall'API sono solo data, arena, città e tag collegati: **nessun campo per i risultati**. Potrebbe essercene uno non esposto.
- Eventi pubblici: 12 in programma e 97 passati. Tra i passati, 18 non hanno testo e 11 hanno già nel testo un titolo «Risultati di …», scritto dalla redazione.

## Problemi del tema già visibili

- `archive-zw_event.php` ignora `?zw_events=` e mostra solo gli ultimi 12 eventi passati, senza paginazione: gli altri non sarebbero più raggiungibili dal calendario.
- Le pagine `/federazione/…` usano le schede delle notizie, non quelle degli eventi.

## Rotte `zw/v1`

Il tema usa `zw/v1/feed` e `zw/v1/view/{id}`; in produzione c'è `zw/v1/subtitle/{id}`. I percorsi sono diversi, quindi non si scontrano. Restano da confrontare i nomi delle funzioni PHP (il tema usa il prefisso `zw_`, per esempio `zw_upcoming_events()`): due funzioni con lo stesso nome bloccherebbero il sito.
