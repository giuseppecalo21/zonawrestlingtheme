# Tema Zona Wrestling — note per Claude

Tema WordPress classico (PHP + Tailwind compilato) che sostituirà tagDiv Newspaper su zonawrestling.net.
Leggi anche `README.md` (compatibilità con Newspaper, checklist del passaggio) e `dev/README.md` (sito di prova).

## Come lavorare con Giuseppe

- Scrivi sempre in italiano naturale: niente calchi dall'inglese, niente frasi da traduttore automatico.
- Criteri giornalistici: nessun fatto inventato, nessuna supposizione presentata come certezza. Se una cosa non è verificata, dillo.
- Prima di dire che qualcosa funziona, provalo sullo staging (HTML, screenshot, Lighthouse). Se non hai potuto provarlo, dillo chiaramente.
- Sul sito di produzione non si scrive nulla senza chiedere.

## Stato (1° gennaio 2027)

- Tema **1.4.0** e ZW Statistiche **1.0.4** sullo staging. Il branch principale contiene tutto: tema, eventi, dati strutturati, statistiche, WWE Shop.
- Branch principale su GitHub: `claude/compassionate-goldberg-e71zvm` (non esiste `main`). Gli altri branch `claude/...` e `ccr-...` sono già compresi.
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
- Il **plugin Gemini/SEO** («ZonaWrestling AI SEO & Discover», in produzione 4.0.4) stampa meta description, Open Graph, X e un `NewsArticle`. Newspaper aggiunge Open Graph doppi, microdata (le analisi con voto risultano **prodotti in vendita a 0 dollari**) e un BreadcrumbList. Con il tema nuovo vale la divisione descritta in «Dati strutturati».
- Disqus 3.1.6 (il tema ne fa partire gli script vicino ai commenti), consenso Clickio + ProjectADV, AdSense, Prebid.
- Giuseppe può dare accesso alla produzione: servirà per adattare il tema al plugin eventi vero (ZW Events Calendar), ai suoi campi e alle categorie reali. Dal 30/12/2026 lo staging usa il vero ZW Events Calendar 2.1 (sostituto eliminato). Il plugin filtra per data ogni elenco di `zw_event`: le query nuove del tema devono passare `ZW_EVENT_NO_FILTER`. Stato degli altri plugin: `dev/plugin-inventario.md`.

## Citabilità AI (chat dedicata)

- Anno di nascita del sito: **2004**, come sezione wrestling di Play.it USA (lo dicono Giuseppe e l'articolo https://zonawrestling.net/chiedilo-a-zona-wrestling-191/). La pagina «Chi siamo» in produzione dice ancora 2007.
- Fatto: campo «Fonti» (`zw_fonti`, una per riga: `Nome | URL`) a fine articolo; «Ultima modifica» sotto la firma se l'articolo è toccato oltre 10 minuti dopo l'uscita; «In breve» e fonti nel `NewsArticle` (`abstract`, `citation`).
- Da chiarire con managedserver.it: in produzione le richieste con user agent GPTBot, ChatGPT-User, ClaudeBot, CCBot, Amazonbot e Bytespider vengono interrotte (prova del 28/12 da un IP non ufficiale: può essere un filtro contro i crawler falsi).
- I plugin di Giuseppe non presenti sullo staging e le schede evento con i risultati sono seguiti in un'altra chat.

## Dati strutturati: decisioni (approvate da Giuseppe il 1° gennaio 2027)

Regole controllate sulla documentazione ufficiale di Google a dicembre 2026.

**Chi fa cosa.** Il tema scrive tutti i dati strutturati, in un solo blocco per pagina (`inc/schema.php`). Il plugin Gemini scrive solo descrizione e anteprime social: il suo `NewsArticle` viene tolto dalla pagina (se si cambia tema, torna da solo). Unica eccezione le dirette: il `LiveBlogPosting` resta a WP Wrestling Live, l'unico a conoscere gli aggiornamenti; il tema ne corregge testata e descrizione.

| Pagina | Dati | Note |
| --- | --- | --- |
| Home | `NewsMediaOrganization`, `WebSite` | nome, logo, 2004, social |
| Articoli e risultati | `NewsArticle`, percorso | nessun dato su wrestler o match |
| Analisi con voto | + `Review` di un `Episode` | programma e data presi dal titolo («Raw 23.09.2019 …»); se non tornano, niente recensione |
| Video | + `VideoObject` | canale e data veri; se YouTube non comunica la data, niente video |
| Tag, categorie, federazioni, calendario, pagine | solo percorso | |
| Autori | `ProfilePage`, percorso | nome, biografia, social, foto solo se caricata sul sito (Gravatar può essere una sagoma) |
| Eventi | `SportsEvent`, percorso | nome, data, luogo, federazioni; senza luogo niente evento |

**Da non rimettere**, perché possono diventare falsi senza che nessuno se ne accorga, o perché Google li vieta o li ignora:
- federazione, ruolo o scheda (`Person`, `ProfilePage`) di un wrestler: `ProfilePage` è per chi fa parte del sito, quindi gli autori;
- ruolo e `worksFor` degli autori; stato dell'evento (`eventStatus`);
- «Show italiani» come organizzatore: è una raccolta, non una federazione (opzione `not_feds`);
- `Product`, `FAQPage`, casella di ricerca, `ItemList` sulle liste di notizie;
- schemi «per le AI»: Google dice che non ne servono.

**Altre decisioni.**
- «Redazione di Zona Wrestling» è `Organization`, non `Person`: Personalizza → Social e Google → Firme collettive.
- Logo per Google leggibile su fondo bianco: di base il bollo nero (`assets/img/logo-testata.png`, 152 px), sostituibile in Personalizza → Social e Google.
- Canonical su tag, categorie, autori, calendario e federazioni; ogni pagina numerata rimanda a sé stessa.
- **Titoli in Google: quelli della redazione**, «Titolo | Zona Wrestling» come con Newspaper. Il tema blocca i titoli SEO del plugin; per provarli più avanti c'è il filtro `zw_use_ai_titles`. Mai insieme al cambio di tema.
- Pulsante di fine articolo: «preferiti» e non più «fonti preferite», come chiede Google.

**Plugin Gemini 4.1.0** (consegnato a Giuseppe, non è nel repository perché è pubblico): conta i caratteri, chiede una sola correzione e, se non basta, usa il titolo della redazione intero; descrizioni chiuse a fine frase o parola; titoli già tagliati sostituiti in lettura; nuovi tentativi dopo 1, 3, 30 minuti e 6 ore; motivo dell'errore nel riquadro dell'articolo. Provato sullo staging con risposte finte, non con Gemini vero.

## Fatto di recente

- **Affiliazione WWE Shop** (27/11/2026): plugin `plugins/zw-wwe-shop/`, **v1.0.0 definitiva: non toccarla se Giuseppe non lo chiede**. Plugin a parte, non incluso nel tema; sullo staging è attivo. Da installare in produzione quando lo decide Giuseppe. Prodotti a metà articolo scelti dai tag; catalogo da Impact (campagna WWE Shop, contratto attivo). Credenziali API Impact salvate nell'ambiente cloud (host `api.impact.com`), mai nel codice. Dettagli nel README del plugin.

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

## Ricerca e contatore delle letture (1° gennaio 2027)

- **Ricerca**: `inc/find-core.php` (motore), `inc/find.php` (indice, pagina `?s=`, rotte), `fast.php` (risposte veloci senza caricare tutto WordPress), finestra in `footer.php` + `assets/js/main.js`. L'indice sta in due tabelle (`zw_find`, `zw_find_cards`), si costruisce da solo con il cron dopo l'attivazione e si aggiorna a ogni modifica. Finché non è completo, la pagina dei risultati usa la ricerca di WordPress. Stato e ricostruzione: `zw/v1/find/index` (amministratori).
- In locale, con 108.000 articoli: 7-120 ms contro i 2 secondi della ricerca di prima. Cerca nei **titoli**, non nei testi; i refusi si correggono solo quando non c'è nessun risultato.
- **Contatore**: `POST fast.php?v=ID`, riserva `zw/v1/view/ID`. Non conta i bot dichiarati né le richieste da altri siti.
- Se il server blocca `fast.php`, ricerca e contatore passano da soli alle rotte REST (provato).
- Prova con gli indirizzi senza `/tag/` e `/category/`: pagine, canonical, pagine numerate e statistiche a posto. Provato con un'imitazione, non con il plugin vero di Giuseppe.

## FANTA ZW (prova, 1° gennaio 2027)

- Plugin a parte `plugins/zw-fanta/` **0.1.0**: leggi il suo README e `REGOLAMENTO.md`. Richiede ZW Statistiche. Attivo sullo staging alla pagina `/fanta/` (`[zw_fanta]`), **non in produzione**: lo decide Giuseppe, e mai insieme al cambio di tema.
- Regole scelte sui dati: via contratti, malus, promo, armi e main event (i report non li dicono); barra SPECIAL per chi resta fermo; cintura settimanale; tre duelli a settimana più la schedina PLE. Simulazioni e motivi: rapporto privato https://claude.ai/artifact/JqXCR9dvbC256pX729jX6B.
- Personaggi a pixel generati da schede JSON (128 wrestler WWE), aggiornabili con il server MCP `zw-fanta/v1/mcp` (foto dal sito → scheda → anteprima → salvataggio). Chi non è riconoscibile nelle foto resta in sagoma: non inventare.
- Sullo staging ci sono 12 giocatori finti («CPU …» e «Sfidante di prova»): si tolgono con `admin/demo {"via":1}`. Il vecchio «Fantawrestling PWA» è un altro plugin: non toccato.
- **Stili in prova (2/1/2027)**: a Giuseppe piacciono regole e gioco; per l'aspetto vuole **i pupazzi a 16 bit di partenza**, non stili diversi. Sullo staging due menu (opzione `stili`, spenta di base) abbinano cinque varianti dello stesso pupazzo e quattro interfacce a 16 bit nuove. Confronto: https://claude.ai/artifact/QjzPyFdvimN6wunspkCaT4. In attesa della sua scelta; poi togliere il resto e rendere automatiche le immagini dello stile scelto. Prima prova (picchiaduro, figurine, vinile 3D), accantonata: commit `97e5890`.
- Aperto: AEW sì o no; durata delle stagioni; attività programmata per personaggi e schedina; prova di una chiusura vera (lunedì 4 gennaio alle 20); parere legale su nomi, immagini e premi.

## Ritorno a Newspaper

`dev/ritorno/`: file di emergenza da caricare via FTP e guida (`RITORNO.md`). Lo zip è `dist/zw-ritorno.zip`. Provato in locale su WordPress 7.2 con un finto Newspaper.

## Plugin ZW Statistiche (1.0.4, requisito del lancio)

- `plugins/zw-stats/` (leggi il suo README), escluso dallo zip del tema. Attivo solo sullo staging, conta dal 1° ottobre 2026; stessa data in produzione (deciso da Giuseppe il 1/1/2027, già predefinita nel plugin). Appena installato è in anteprima, visibile solo a chi gestisce il sito: va acceso nelle impostazioni.
- Report di prova copiati con `dev/import-results.py`. Zip: `dist/zw-stats.zip` (`./dev/build-zip.sh`), si carica con `zw-deploy/v1/plugin?slug=zw-stats&activate=1`.
- Deciso: Worlds Collide, John Cena Classic e Saturday Night's Main Event contano come match televisivi. **Gli speciali TV non vanno in calendario** (Giuseppe, 2/1/2027): calendario e risultati non devono essere collegati, e il plugin li conta lo stesso. In produzione l’articolo del John Cena Classic c’è dal 2/1/2027 (388839, retrodatato al 15/12). Per Worlds Collide: Doomsday Giuseppe ha voluto modificare la news degli spoiler (387609) invece di farne un’altra: ora è «RISULTATI: …», con l’elenco, in Risultati, stesso indirizzo. Sullo staging li crea `dev/add-specials.py`.
- I risultati li scrive l'attività programmata "Risultati automatici" (quattro giri al giorno, fonte Fightful); PLE e speciali del main roster WWE li scrive Giuseppe. Il 30.12.2026 il prompt dell'attività è stato aggiornato con le regole sull'elenco dei match; le stesse, per gli articoli scritti a parte, sono in `plugins/zw-stats/PROMPT-RISULTATI.md`.
- **Forme ammesse nell'elenco dei match** (2/1/2027, chiesto da Giuseppe): un solo file, `RISULTATI-FORME.md` nel repository `zw-dirette-live` (branch `main`), con tutti i finali, i titoli, gli accompagnatori, l'articolo davanti a ogni gruppo e le grafie. L'attività lo legge e, prima di pubblicare, lancia `scripts/controlla_risultati.py`, che legge le stesse tabelle e ferma l'articolo se una riga è scritta in un altro modo. Un gruppo nuovo lo aggiunge l'attività stessa (`--aggiungi`), in una tabella a parte; non tocca le righe che ci sono già. Per cambiare un articolo basta modificare la tabella: lo decide Giuseppe (confermati il 2/1/2027: le Fatal Influence, i BirthRight, il Vanity Project, la Shane Taylor Promotions). Dopo ogni modifica: `php plugins/zw-stats/tests/forme.php <file>`, che controlla che il plugin legga bene tutti gli esempi. Il controllo riguarda la forma: gli esiti dipendono sempre dalle fonti.
- Prova a vuoto del prompt (30.12.2026, tre show): 24 match su 24 corretti; Fightful non riportava il main event dell'11.11, quindi ora per gli show settimanali WWE/AEW e i PPV di NXT e AEW è obbligatoria una seconda fonte. Dal 02.01.2027 sugli esiti decide la **fonte ufficiale** (WWE.com, allelitewrestling.com; poi Cagematch), anche contro due testate, e i resoconti delle registrazioni non contano: il 1° gennaio la regola «due su tre» aveva fatto scrivere «no contest» in Rhodes–Corbin, che era una squalifica. Attenzione: `fire_trigger` con un testo aggiunto esegue PRIMA un giro normale (che può pubblicare) e POI legge il testo.
- Avvisi via email attivi sullo staging (indirizzo nelle impostazioni del plugin, mai nel codice); prova immediata con `POST zw-stats/v1/mail`. In produzione l'indirizzo va reimpostato.
- Deciso: il plugin non svuota la cache; i numeri si aggiornano quando scade la copia della pagina (il box riporta la data dei dati).
- **Articoli dei risultati corretti in produzione il 02/01/2027**, con l’ok di Giuseppe (non toccarne altri senza chiedere). Esiti: Rhodes–Corbin (SmackDown 01/01), Williams–Priest (SmackDown 20/11) e Vaquer–Jayne (Raw 16/11), vittorie per squalifica secondo WWE.com; MFT–Bakusai (SmackDown 13/11), «no contest» secondo Cagematch perché WWE.com non risulta dichiarare l’esito.
  Nomi: Fatal Influence a Survivor Series 28/11, Dangerous New Level a Dynamite 16/12. Match aggiunti: quattro di Collision in Dynamite 11/11, due in Collision Grand Slam France. Confrontati con il sito AEW, Cagematch e le analisi di Zona Wrestling.
  Dynamite 04/11: confermato, solo i due Blood & Guts. In produzione resta da premere «L’elenco è completo» per Collision del 06/10: i match sono sette e ci sono tutti.

## Passaggio in produzione: la lista è una sola

**Checklist e guida passo passo**: https://claude.ai/artifact/8pR3Tr8KVrEKpjYJb5r8Hi (documento privato di Giuseppe, creato il 1/1/2027: le caselle le spunta lui). Cose da fare prima, giorno del passaggio, controlli, ritorno a Newspaper, settimane dopo.
- Prima di parlare del lancio, leggi il documento: lo stato vero è lì, non qui.
- Una cosa nuova da fare prima o durante il passaggio va aggiunta lì. Qui restano le note tecniche e i motivi.

## Aperto

- **Da ricordare a Giuseppe quando si va online** (le pubblica lui, l'ha chiesto il 31/12/2026): le tre pagine istituzionali, testi in https://claude.ai/artifact/LKuKg1Mkmob5PYjK865BSF.
  - Redazione → `/staff/`, sopra le schede degli autori; Chi siamo → `/chi-siamo/`, al posto del testo attuale (che dice 2007: è 2004); Criteri editoriali → pagina nuova `/criteri-editoriali/`.
  - Prima di pubblicare, due frasi da correggere: «ogni articolo viene ideato, scritto e pubblicato da una persona» (alcune notizie escono in automatico: «di norma gli articoli vengono…») e «giornalisti professionisti» al plurale (da rivedere con lui).
  - Da completare: quando si usa la firma «Redazione di Zona Wrestling»; la data in fondo ai Criteri.
  - Dopo la pubblicazione, nel tema: link ai Criteri nel footer; `publishingPrinciples` e `correctionsPolicy` in `inc/schema.php`.
- **WordPress si aggiorna prima del cambio di tema** (Giuseppe, 1/1/2027): dalla 7.0.9 alla 7.2, la stessa dello staging. Qualche giorno prima, aggiornando anche Newspaper (in produzione 12.7.1) e i plugin di tagDiv: se si torna indietro, Newspaper deve funzionare sulla 7.2. La sua compatibilità con la 7.2 non è verificata.
- **Al lancio, da non dimenticare**: favicon (Personalizza → Identità del sito → Icona del sito, quadrata, almeno 512 px: oggi la stampa Newspaper e con il tema nuovo sparirebbe); backup con il database chiesto all'hosting; `fast.php` raggiungibile; indice della ricerca completo; pagine vecchie da rivedere (Privacy del 2020, Pubblicità che cita Publy, The Feed, AMP); tag doppi con refusi («Seth Rolins», «Roman Reings»).
- **Non ci riguardano** (Giuseppe, 1/1/2027): banner e consenso li seguono i concessionari; gli indirizzi senza base li gestisce un suo plugin.
- **Al lancio, per i dati strutturati**: pagina «Chi siamo» con il 2004; un tag, un'analisi, un video, un evento e un autore nel Test dei risultati avanzati di Google; chiave YouTube in Personalizza (senza, alcuni video possono restare senza dati); Search Console nelle settimane dopo.
- Da correggere in produzione: la descrizione del tag Vince McMahon lo dà ancora presidente e CEO della WWE; `wwe-summerslam-2026-night-2` non ha la data.
- Da chiedere a Giuseppe: bollo del logo in alta definizione (oggi 152 px).
- WWE Shop: link verso EuroShop in inglese con euro (verificato da Giuseppe). Spedizione in Italia cara (circa 10 €, 10 giorni; circa 30 € espressa): chiedere a Fanatics eventuali promozioni sulla spedizione.

- Da verificare in produzione: banner Clickio con il reset CSS di Tailwind; che il preload LCP di WP Rocket usi la stessa variante del `srcset`; esclusione del cookie di anteprima da WP Rocket **e** da Varnish.
- Da decidere con Giuseppe: `noindex` sui tag con pochi articoli; copertina leggera anche per gli embed di X/Instagram; creazione di `main` e pulizia dei branch vecchi.
- Banner (Ad Inserter): `min-height` sugli slot sopra la piega e sidebar dell'articolo "solo desktop" con inserimento lato client (dettagli nel README).
