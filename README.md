# Tema Zona Wrestling

Tema WordPress di [ZonaWrestling.net](https://zonawrestling.net/). Tema classico (PHP), senza page builder e senza jQuery: un solo foglio di stile e un solo script, caricato in differita.

## Installazione

Per il passaggio sul sito vero si segue la checklist indicata in `CLAUDE.md`, «Passaggio in produzione».

1. Comprimi questa cartella in uno zip (senza `node_modules`) e caricala da **Aspetto → Temi → Aggiungi → Carica tema**, oppure copiala in `wp-content/themes/zonawrestling`.
2. Prova prima su una copia del sito (staging). Quando attivi il tema, Newspaper si disattiva: i contenuti non vengono toccati.
3. **Aspetto → Personalizza → Zona Wrestling**: controlla gli slug delle categorie usate dalle sezioni e i link social/Google (i valori predefiniti sono quelli attuali del sito).
4. **Aspetto → Personalizza → Identità del sito → Logo**: carica il logo (versione per sfondo scuro, come l'attuale bianco e rosso, possibilmente senza margini vuoti). Compare in header e footer; senza logo resta la scritta «ZONAWRESTLING.NET».
5. **Aspetto → Menu**: assegna un menu a «Menu principale (header)» e, se vuoi, a «Menu footer». Senza menu, l'header mostra le sezioni principali.
6. **Aspetto → Widget**: WordPress può spostare da solo i vecchi widget di Newspaper nelle due aree del tema («Sidebar articolo» e «Sidebar home»). Lascia solo quelli che servono (per esempio i banner).
7. **Aspetto → Stories in home**: crea un blocco per ogni cerchio delle stories (categoria, nome, immagine, eventuale periodo di visibilità) e mettili nell'ordine voluto. L'immagine può essere un logo PNG trasparente (resta intero) o una foto piena (ritagliata nel cerchio); il testo alternativo è sempre il nome della categoria. Gli stessi blocchi diventano i filtri di "Ultime notizie" e i link del footer. Finché non crei blocchi, si usano gli slug indicati in Personalizza e il logo caricato in **Articoli → Categorie**.

8. **Ricerca**: dopo l'attivazione l'indice si costruisce da solo in pochi minuti. Non serve fare nulla.
9. **Icona del sito**: caricala in Aspetto → Personalizza → Identità del sito (quadrata, almeno 512 px).
10. **Per tornare a Newspaper**: `dev/ritorno/RITORNO.md`. Da leggere prima del lancio.

## Cosa resta compatibile

| Funzione | Come |
| --- | --- |
| Valutazioni delle analisi | Lette e scritte negli stessi campi di tagDiv Newspaper: `td_post_theme_settings` (`has_review`, `p_review_stars` / `p_review_percents` / `p_review_points`, `review` per le considerazioni finali, il «Sommario» di Newspaper) e `td_review_key`. Nessuna migrazione. |
| Sottotitolo degli articoli | Campo `td_subtitle` di Newspaper. Se è vuoto non compare nulla (nessun ripiego sul riassunto). |
| Fonti e «In breve» | Campi del tema, facoltativi, nella schermata dell'articolo (`zw_fonti`, `zw_in_breve`). Compaiono nell'articolo e nel `NewsArticle`, anche quando lo stampa il plugin SEO del sito. |
| Eventi | Plugin ZW Events Calendar: tipo `zw_event`, tassonomia `zw_federation`, campi `_zw_event_date`, `_zw_event_venue`, `_zw_event_city`, `_zw_event_related_tags`. Nella pagina evento il tema impagina da sé scheda e notizie (i riquadri del plugin vengono tolti) e mette la guida all'evento prima dell'elenco delle notizie. Il calendario e le pagine delle federazioni hanno le schede In programma / Conclusi / Tutti (`?zw_events=past`, `?zw_events=all`, come nel plugin). Uno show può avere più federazioni. **Risultati**: se nel testo di un evento concluso c'è un titolo (H2 o H3) che comincia con «Risultati», in cima compare il pulsante «Risultati»; se in quel paragrafo c'è il link all'articolo dei risultati (con «risultati» nel titolo), l'articolo entra anche nei dati strutturati. Il tema non ricava risultati da nessun'altra parte. |
| Stelline dei singoli match | Plugin Universal Star Rating (shortcode nel testo): resta attivo com'è. |
| Commenti | Plugin Disqus: il tema chiama il normale modulo commenti, che Disqus sostituisce. I suoi script partono solo quando il lettore si avvicina ai commenti. |
| Profili social degli autori | Stessi campi del profilo utente usati da Newspaper. |

## Da sistemare al passaggio da Newspaper

- **Banner inseriti dal pannello di Newspaper** (es. il riquadro in mezzo al testo): spariscono con il tema. Vanno ricreati in Ad Inserter. Il tema offre questi agganci (`do_action`): `zw_ad_after_header`, `zw_ad_home_after_hero`, `zw_ad_before_content`, `zw_ad_after_content`, `zw_ad_archive_inline`.
- **Vecchio riquadro «Seguici su Google»** (`zw-google-banner`): il tema ha già i due pulsanti discreti a fine articolo, quindi il vecchio blocco va disattivato dove è inserito oggi.
- **Home**: il tema usa `front-page.php`, quindi la pagina costruita con tagDiv Composer non viene più mostrata.
- **Pagine di Composer** («Chi siamo», «Contatti»): il tema toglie i codici di Composer in lettura e tiene il testo. Conviene comunque riscriverle con l'editor normale. «The Feed» va tolta o rifatta.
- **Dirette**: riconosciute dal titolo che inizia con «DIRETTA LIVE» (prefisso modificabile; filtro `zw_is_live`).
- **SEO e dati strutturati**: meta description, Open Graph e X li stampa il tema **solo se mancano**, quindi con il plugin Gemini/SEO attivo non ci sono doppioni. I dati strutturati li scrive invece sempre il tema, che toglie il `NewsArticle` del plugin. In Google restano i titoli della redazione. Tabella e motivi in `CLAUDE.md`, «Dati strutturati». Logo per Google e firme collettive: Personalizza → Zona Wrestling → Social e Google.
- **Altezza riservata ai banner** (CLS): in Ad Inserter, nello stile di ogni blocco agganciato a `zw_ad_after_header` e `zw_ad_before_content` (sopra la piega), impostare un `min-height` pari all'altezza del formato più alto servito su quel dispositivo (es. 100px per 320×100, 250px per 300×250), con blocchi separati mobile/desktop.
- **Sidebar dell'articolo**: su mobile è nascosta. I banner messi nell'area «Sidebar articolo» vanno impostati in Ad Inserter come «solo desktop» con inserimento lato client (*client-side insert*, non *show/hide*), altrimenti vengono caricati anche su mobile senza essere visti.
- **Anteprima privata sul dominio vero**: il cookie usato per vedere il nuovo tema va escluso dalla cache di WP Rocket (*Never cache cookies*) **e** da Varnish dell'hosting (chiedere a managedserver.it), prima di condividere il link.
- **Cartella del tema**: `wp-content/themes/zonawrestling` (lo zip di `dev/build-zip.sh` ha già questo nome ed esclude i file di sviluppo). Cambiare nome alla cartella in futuro farebbe perdere menu, widget e impostazioni del Personalizza.
- **Tagli delle immagini**: il tema registra `zw-card` (560 px) e `zw-wide` (1200 px), senza ritaglio. Valgono per i nuovi caricamenti; rigenerare le miniature dell'archivio non è necessario (le immagini vecchie usano i tagli già presenti, compresi quelli di Newspaper).
- **Pagine istituzionali**: Giuseppe pubblica Redazione (`/staff/`), Chi siamo e Criteri editoriali; testi e punti da correggere in `CLAUDE.md`, sezione «Aperto».

## Sviluppo

Gli stili sono scritti con Tailwind e compilati in `assets/css/main.css` (il file compilato è nel repository: sul server non serve Node).

```bash
npm install
```

```bash
npm run build
```

`npm run watch` ricompila a ogni modifica. Se aggiungi classi Tailwind nuove nei file PHP, ricompila.

## Struttura

- `front-page.php` + `template-parts/home/` — sezioni della home
- `single.php` + `template-parts/single/` — articolo (blocco evento, autore, pulsanti Google)
- `single-zw_event.php`, `archive-zw_event.php` — eventi
- `archive.php`, `search.php`, `index.php`, `page.php`, `404.php`
- `fast.php` — risposte veloci per ricerca e contatore delle letture
- `inc/` — logica: ricerca, impostazioni, valutazioni, eventi, stories, più lette, feed, SEO e dati strutturati
- `assets/fonts/` — font del tema (Sofia Sans, Sofia Sans Condensed, Chivo; licenza SIL OFL), niente Google Fonts

## Regia dell'articolo e «La storia fin qui»

- `inc/layout.php` decide in un punto solo l'ordine dei riquadri (posizioni calcolate in `inc/layout-core.php`): «In breve» in cima; nel testo un banner e i prodotti WWE Shop, mai attaccati fra loro né a post, video e immagini; dopo il testo fonti, banner finale, storia e statistiche nello stesso riquadro, prodotti se nel testo non c'era posto, evento. I plugin WWE Shop e ZW Statistiche non sono stati modificati: si sposta il loro HTML.
- **Banner nel testo**: aggancio `zw_ad_in_text`. In Ad Inserter il blocco va messo su questo aggancio, non «dopo il paragrafo 1», altrimenti la regia non lo vede.
- `inc/thread.php` e `inc/thread-core.php`: le tappe sono titoli già pubblicati, scelti con regole fisse (niente AI, niente servizi esterni). Servono due nomi nel titolo, presenti anche fra i tag, e almeno tre articoli precedenti. Esclusi dichiarazioni, opinioni, quote, video, risultati; spento se c'è un lutto o una vicenda giudiziaria. In bacheca si tolgono singole tappe o tutto il riquadro.
- Prova da riga di comando: `php dev/prova-regia.php`.
