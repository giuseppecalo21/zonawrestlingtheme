# Plugin: inventario per il passaggio al nuovo tema

Rilevato il 30 dicembre 2026 da API ed HTML pubblici di zonawrestling.net e dalle API del sito di prova.
Da fuori non si vedono i plugin che lavorano solo in bacheca: l'elenco va confermato da Giuseppe.

Il repository è **pubblico**: gli zip dei plugin non vanno caricati qui prima di aver controllato che non contengano chiavi.

## Plugin del sito da provare

| Plugin | Cosa si vede da fuori | Stato |
| --- | --- | --- |
| ZW Events Calendar | `zw_event`, `zw_federation`, parametro `zw_events`, widget `zw_upcoming_events`, blocco `zw-events-block` | **provato, tema adattato** |
| Gemini/SEO 4.0.4 | description, Open Graph, X e `NewsArticle` negli articoli | **provato, tema adattato**; 4.1.0 consegnata a Giuseppe (attiva sullo staging senza chiave) |
| ZW REST Subtitle 1.0.1 | `POST zw/v1/subtitle/{id}` | **provato, funziona da sé** |
| Redazione dinamica 1.1.0 | `[zw_redazione]` nella pagina «Staff» | **provato, funziona da sé** |
| X Post Carousel Gallery 1.2.0 | caroselli `xcg-…` negli articoli | **provato, tema adattato** |
| YouTube Auto Publisher Pro 2.3.0 | articoli video | **provato, tema adattato** (spento sullo staging) |
| ZW AI Duplicate Check 1.1.0 | `POST zw-ai-duplicate-check/v1/check` | attivo senza chiave; analisi da provare in produzione |
| Timeline Redattori 1.2.1 | niente: lavora in bacheca | attivazione e riquadro provati (spento sullo staging) |
| WP Wrestling Live 2.5.0 | dirette | identico a quello già sullo staging (cambiano solo i fine riga) |
| Articoli simili | `POST similar/v1/check` (titolo, testo, tag, giorni, soglia) | origine da chiarire: può essere di Giuseppe o di terzi |
| Riquadro Google (`zw-google-banner`) | «Banner Google - Zona Wrestling v2» in articoli ed eventi | da chiarire dove è inserito |

Già sullo staging da prima: wp-wrestling-live, fantawrestling-pwa, zw-wwe-shop.
Il repository `zw-dirette-live` non contiene plugin: è il ponte che invia dirette e risultati alle API.

## ZW Events Calendar 2.1: provato sullo staging il 30 dicembre 2026

Codice letto per intero: nessuna chiave, nessuna email, nessuna richiesta verso l'esterno. Nessuna funzione con lo stesso nome di quelle del tema.

- **Filtro per data** (`pre_get_posts`): agisce su ogni elenco di `zw_event`, anche secondario. Con il tema di prima «Eventi conclusi» ripeteva quelli futuri e le pagine delle federazioni mostravano tutti gli eventi. Corretto: le query del tema usano `ignore_zw_events_date_filter`, previsto dal plugin.
- **Sitemap**: per lo stesso filtro in produzione ci sono 12 eventi su 109. Con il tema nuovo e XML Sitemap & Google News 5.7.7 sullo staging ci sono tutti e 109.
- **Riquadri nel testo**: il tema toglie la funzione del plugin, quindi scheda e notizie compaiono una volta sola.
- **Stile di `[zw_upcoming_events_grid]`**: caricato solo dove c'è lo shortcode.
- **Risultati**: il plugin non ha un campo. Il tema usa il paragrafo «Risultati di …» già presente nel testo (regole nel README).
- **Dato da correggere in produzione**: `wwe-summerslam-2026-night-2` non ha la data.
- **Da togliere dal server**: `zw-events-calendar-old`, copia vecchia nella cartella del plugin; senza estensione `.php` può essere letta come testo da chiunque conosca l'indirizzo. Non contiene chiavi.

## Altri plugin di Giuseppe: provati il 30 dicembre 2026

Nessuna chiave negli zip. Nessuno stampa meta tag o dati strutturati, né usa funzioni di Newspaper.

- **ZW REST Subtitle**: scrive `td_subtitle`, lo stesso campo che legge il tema. Provato con apostrofi e virgolette.
- **Redazione dinamica**: stile proprio, nessun conflitto su desktop e mobile. I social sono letti dal profilo utente.
- **X Post Carousel Gallery**: legge i post da fxtwitter, vxtwitter e X. Se le foto non arrivano stampava ai lettori un avviso tecnico: il tema mostra al suo posto il link al post (`inc/plugins.php`); chi scrive vede ancora l'avviso.
- **YouTube Auto Publisher Pro**: **pubblica da solo** ogni 30 minuti se c'è un flusso attivo. Assegna il formato «video» solo se il tema dichiara i formati: ora lo fa (`inc/setup.php`). Senza chiave API pubblica anche senza controllare se la diretta è cominciata (resta il controllo oEmbed). Non riattivarlo sullo staging con dei flussi.
- **ZW AI Duplicate Check**: manda titolo e prime righe a Gemini. Senza chiave risponde 503 e non esce nulla. Il limite nel codice è di 100 chiamate al giorno (il README del plugin dice ancora 30 in un punto).
- **Timeline Redattori**: **manda email** ogni volta che trova un turno saltato; sullo staging le notifiche sono disattivate. La 1.2.0 aveva due errori, riprodotti con un orologio simulato: dopo mezzanotte ripeteva l'avviso per lo stesso turno (6 email per le 23:30) e usava la colonna del giorno nuovo, segnalando la persona sbagliata tra venerdì e sabato e tra domenica e lunedì. Corretti nella **1.2.1** (consegnata a Giuseppe il 31/12/2026, da installare in produzione).

## Pagine fatte con tagDiv Composer

«Chi siamo», «Contatti» e «The Feed» usano Composer. Senza Newspaper i codici `[tdc_zone]`, `[vc_row]`… comparirebbero come testo: il tema li toglie in lettura, anche dalla description, e tiene il testo (`inc/plugins.php`). Provato con una pagina scritta a mano: il testo grezzo delle pagine vere da fuori non si legge. «The Feed» è fatta di blocchi di Newspaper e resterebbe quasi vuota.

## Plugin di terzi

- Installati ma spenti sullo staging: Ad Inserter 2.8.22, Disqus 3.1.6, Contact Form 7 6.2.7, XML Sitemap & Google News 5.7.7 (provato solo per gli eventi).
- Universal Star Rating non è installabile da wordpress.org, che lo dà come chiuso: serve la cartella dall'FTP.

## Rotte `zw/v1`

Il tema usa `zw/v1/feed` e `zw/v1/view/{id}`; in produzione c'è `zw/v1/subtitle/{id}`. I percorsi sono diversi, quindi non si scontrano. I nomi delle funzioni dei plugin provati non coincidono con quelli del tema (due funzioni uguali bloccherebbero il sito). `zw/v1/subtitle` è di ZW REST Subtitle.
