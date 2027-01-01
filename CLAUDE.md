# Tema Zona Wrestling — note per Claude

Tema WordPress classico (PHP + Tailwind compilato) che sostituirà tagDiv Newspaper su zonawrestling.net.
Leggi anche `README.md` (compatibilità con Newspaper, checklist del passaggio) e `dev/README.md` (sito di prova).

## Come lavorare con Giuseppe

- Scrivi sempre in italiano naturale: niente calchi dall'inglese, niente frasi da traduttore automatico.
- Criteri giornalistici: nessun fatto inventato, nessuna supposizione presentata come certezza. Se una cosa non è verificata, dillo.
- Prima di dire che qualcosa funziona, provalo sullo staging (HTML, screenshot, Lighthouse). Se non hai potuto provarlo, dillo chiaramente.
- Sul sito di produzione non si scrive nulla senza chiedere.

## Stato (30 dicembre 2026)

- Versione **1.2.0** più le modifiche per la citabilità AI, sullo staging (commit in `deployed.ref`, branch `claude/ecstatic-ramanujan-cn2jyl`).
- Branch principale su GitHub: `claude/compassionate-goldberg-e71zvm` (non esiste `main`). Contiene tutto il lavoro: i vecchi branch `claude/...` sono superati.
- **Prima di iniziare**: fai il merge del branch principale nel branch della sessione. **Prima di caricare sullo staging**: controlla con `GET https://test.giuseppe.rocks/zonawrestling/wp-json/zw-deploy/v1/theme` quale commit c'è (`deployed.ref`) e assicurati che il tuo branch lo contenga, per non sovrascrivere lavoro più recente.
- A fine lavoro: commit, push del branch della sessione e, se Giuseppe lo chiede, avanzamento (fast-forward, mai forzato) del branch principale.

## Staging

- https://test.giuseppe.rocks/zonawrestling/ (WordPress su cPanel, `noindex`). Credenziali già gestite dal proxy dell'ambiente cloud: non vanno mai scritte nel codice o in chat.
- `./dev/deploy.sh` controlla, carica e verifica il tema (ripristina l'ultima versione buona se qualcosa si rompe). `npm run build` prima, se cambiano classi Tailwind.
- La password per le applicazioni vale solo per le API REST: wp-admin non si apre. Per provare pagine di amministrazione si è usato un plugin temporaneo caricato con `zw-deploy/v1/plugin`, poi disattivato e cancellato con `/wp/v2/plugins`.
- Sullo staging la home è "ultimi articoli" e i commenti sono chiusi; Gravatar e Clickio non sono raggiungibili dall'ambiente cloud.

## Cosa si sa della produzione (dall'HTML pubblico)

- Hosting managedserver.it con nginx e **Varnish**, più WP Rocket. Le immagini `.jpg` vengono servite come WebP dal server (stesso indirizzo).
- Home = pagina statica. Avatar degli autori = file locali, non Gravatar.
- Il **plugin custom Gemini/SEO** stampa meta description, Open Graph, X e uno `NewsArticle`. Newspaper stampa Open Graph doppi (difettosi) e il BreadcrumbList. Il tema stampa questi tag solo se mancano nell'`<head>` (`inc/seo.php`, `inc/schema.php`).
- Disqus 3.1.6 (il tema ne fa partire gli script vicino ai commenti), consenso Clickio + ProjectADV, AdSense, Prebid.
- Giuseppe può dare accesso alla produzione: servirà per adattare il tema al plugin eventi vero (ZW Events Calendar), ai suoi campi e alle categorie reali. Dal 30/12/2026 lo staging usa il vero ZW Events Calendar 2.1 (sostituto eliminato). Il plugin filtra per data ogni elenco di `zw_event`: le query nuove del tema devono passare `ZW_EVENT_NO_FILTER`. Stato degli altri plugin: `dev/plugin-inventario.md`.

## Citabilità AI (chat dedicata)

- Anno di nascita del sito: **2004**, come sezione wrestling di Play.it USA (lo dicono Giuseppe e l'articolo https://zonawrestling.net/chiedilo-a-zona-wrestling-191/). La pagina «Chi siamo» in produzione dice ancora 2007.
- Fatto: campo «Fonti» (`zw_fonti`, una per riga: `Nome | URL`) a fine articolo; «Ultima modifica» sotto la firma se l'articolo è toccato oltre 10 minuti dopo l'uscita; «In breve» e fonti nel `NewsArticle` (`abstract`, `citation`). Se il `NewsArticle` è di un plugin, il tema lo completa invece di duplicarlo (`zw_schema_complete_article`): logo del publisher, lingua, entità nel titolo.
- Da chiarire con managedserver.it: in produzione le richieste con user agent GPTBot, ChatGPT-User, ClaudeBot, CCBot, Amazonbot e Bytespider vengono interrotte (prova del 28/12 da un IP non ufficiale: può essere un filtro contro i crawler falsi).
- I plugin di Giuseppe non presenti sullo staging e le schede evento con i risultati sono seguiti in un'altra chat.

## Fatto di recente

- Stories in home configurabili: Aspetto → Stories in home (`inc/stories.php`). Gli stessi blocchi guidano i filtri del feed e i link del footer.
- Audit pre-lancio:
  - LCP della home: il carosello delle analisi scattava al caricamento e bloccava la misura (`scroll-px-6` in `analyses.php`);
  - font locali in `assets/fonts`;
  - tagli immagine `zw-card` (560) e `zw-wide` (1200);
  - slide dell'hero caricate dopo la pagina;
  - niente blur pesanti;
  - `content-visibility` su gallery, video e footer;
  - copertina al posto degli iframe di YouTube nel testo;
  - pulizia dei transient.

## Aperto

- **Da ricordare a Giuseppe quando si va online** (le pubblica lui, l'ha chiesto il 31/12/2026): le tre pagine istituzionali, testi in https://claude.ai/artifact/LKuKg1Mkmob5PYjK865BSF.
  - Redazione → `/staff/`, sopra le schede degli autori; Chi siamo → `/chi-siamo/`, al posto del testo attuale (che dice 2007: è 2004); Criteri editoriali → pagina nuova `/criteri-editoriali/`.
  - Prima di pubblicare, due frasi da correggere: «ogni articolo viene ideato, scritto e pubblicato da una persona» (alcune notizie escono in automatico: «di norma gli articoli vengono…») e «giornalisti professionisti» al plurale (da rivedere con lui).
  - Da completare: quando si usa la firma «Redazione di Zona Wrestling»; la data in fondo ai Criteri.
  - Dopo la pubblicazione, nel tema: link ai Criteri nel footer; `publishingPrinciples` e `correctionsPolicy` in `inc/schema.php`.
- Da verificare in produzione: banner Clickio con il reset CSS di Tailwind; che il preload LCP di WP Rocket usi la stessa variante del `srcset`; esclusione del cookie di anteprima da WP Rocket **e** da Varnish.
- Da decidere con Giuseppe: `noindex` sui tag con pochi articoli; copertina leggera anche per gli embed di X/Instagram; creazione di `main` e pulizia dei branch vecchi.
- Segnalato, ma è del plugin Gemini: nello `NewsArticle` il titolo contiene `&#8217;` e il publisher non ha il logo.
- Banner (Ad Inserter): `min-height` sugli slot sopra la piega e sidebar dell'articolo "solo desktop" con inserimento lato client (dettagli nel README).
