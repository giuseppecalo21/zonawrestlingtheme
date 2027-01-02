# ZW Fanta 0.1.0 (prova)

FANTA ZW, il fantawrestling a 16 bit. Plugin a parte, non incluso nel tema. Richiede **ZW Statistiche** attivo: i punti si calcolano da soli dai report in Risultati. Regole per i lettori: [REGOLAMENTO.md](REGOLAMENTO.md).

## Mettere in funzione

1. Carica `dist/zw-fanta.zip` (`./dev/build-zip.sh`) e attiva.
2. Crea una pagina con dentro solo `[zw_fanta]`.
3. Strumenti → FANTA ZW: **Spento**, **Anteprima** (solo la redazione) o **Aperto a tutti**; prima settimana che conta, federazioni, wrestler esclusi.

**Stagioni**: cambiando il nome della stagione nelle impostazioni la classifica riparte da zero. Album, gettoni e cinture restano.

Un solo appuntamento resta a mano, o all'MCP: la schedina dei PLE. Senza schedina il gioco va avanti con i tre duelli.

## Come funziona

| File | Che cosa fa |
| --- | --- |
| `inc/pixel.php`, `parts.php`, `draw.php` | disegnano i personaggi (48×64, tinte a 15 bit come la console) a partire da una scheda |
| `data/characters.json` | le schede di partenza: 128 wrestler |
| `inc/rules.php` | regole del gioco, senza WordPress. Prove: `php tests/rules.php` |
| `inc/world.php` | roster, prezzi, duelli e campioni ricavati da ZW Statistiche |
| `inc/game.php` | giocatori, pacchetti, squadre, conteggio, leghe, arcade |
| `inc/rest.php`, `inc/mcp.php` | API del gioco e server MCP |
| `inc/demo.php` | giocatori finti per le prove |

- **Nessun account e nessuna email.** Chi gioca riceve una password di 16 caratteri; nel database c'è solo la sua impronta. Chi la perde perde la partita.
- **Cache.** La pagina è uguale per tutti e può stare in Varnish e WP Rocket. I dati personali passano solo in POST.
- **Conteggio.** Ogni report pubblicato aggiorna i punti; in più c'è un controllo ogni ora. La settimana si chiude quando ZW Statistiche ha letto tutti gli show, al più tardi il giovedì dopo. Rifare il conto dà sempre lo stesso risultato.
- **Campioni.** La cintura in vita a un personaggio si deduce dai report dal 1° ottobre 2026: chi non ha ancora difeso il titolo in un report non la porta.
- **Esclusi.** Bronson Reed è escluso di base.

## Personaggi: l'MCP

Indirizzo: `https://<sito>/wp-json/zw-fanta/v1/mcp`, con la password per le applicazioni di un amministratore (autenticazione Basic). La password non va mai scritta nel codice.

Percorso: `personaggi_da_fare` → `catalogo_pezzi` → `foto_wrestler` → `anteprima_personaggio` → `salva_personaggio`. Le foto sono quelle già pubblicate sul sito. Altri strumenti: `personaggio`, `annulla_modifica` (ultime cinque versioni), `imposta_card_ple`, `stato_gioco`, `escludi_wrestler`.

Prompt pronto per un'attività programmata:

> Usa il server MCP di FANTA ZW. 1) Chiama `personaggi_da_fare`: per ogni wrestler con foto, leggi il catalogo, guarda le foto, prepara la scheda e confronta l'anteprima con le foto finché non si riconosce, poi salva. Se non sei certo di chi sia nella foto, lascia la sagoma. 2) Se nella settimana di gioco aperta c'è un PLE della WWE, scrivi la schedina con i soli match annunciati da WWE.com. 3) Riferisci che cosa hai fatto e che cosa hai lasciato in sospeso.

Chi cambia look si aggiorna allo stesso modo: «aggiorna il personaggio di X guardando le foto più recenti».

## Prove e simulazioni

- Tavola dei personaggi: `php tests/sheet.php tavola.png` (`BELT=1`, `P2=1`, `SHADOW=1`).
- Giocatori finti con le settimane passate: `POST zw-fanta/v1/admin/demo {"start":"2026-W45"}`; si tolgono con `{"via":1}`. Solo su siti di prova: azzera punteggi e cinture da quella settimana.
- Simulazioni: `php sim/export.php pagine.json > matches.json`, poi `python3 sim/report.py matches.json`. Nelle simulazioni le battle royal hanno il bonus dei grandi match; nel plugin no. Su 583 punteggi cambia un solo valore.

## Limiti noti

- Senza email si possono creare più iscrizioni: niente premi di valore.
- NXT e SmackDown possono essere registrati: chi legge gli spoiler parte avvantaggiato.
- Un report sbagliato dà punti sbagliati fino alla chiusura della settimana; dopo la chiusura i premi non si ricalcolano.

## Prova degli stili (2 gennaio 2027)

Giuseppe ha scelto i pupazzi a 16 bit: la prova confronta cinque varianti dello stesso disegno e quattro interfacce, tutte a 16 bit. Le regole non cambiano.

- Si accende con `POST zw-fanta/v1/admin/options {"stili":true}`. Di base è spenta: allora il gioco è quello di sempre e non carica nessun file in più.
- Indirizzi diretti: `?grafica=console|diretta|gdr|tascabile|cabinato&personaggi=pupazzi|sfumato|arena|tascabile|trentadue|liscio`.
- **Personaggi**: `inc/looks.php`. `draw.php` registra le forme in ordine (`'log' => true`) e qui ogni forma viene ridisegnata con altre ombre, contorni o definizione. Una correzione alla scheda vale quindi per tutti gli stili, con cintura e colori alternativi.
- Le immagini stanno in `uploads/zw-fanta/{stile}/`. Dopo aver modificato una scheda o il motore vanno ricreate: `POST zw-fanta/v1/admin/looks`, da ripetere finché `left` non è zero (20 secondi a chiamata). Finché un'immagine manca, il gioco mostra il pupazzo originale. Per lo stile scelto va agganciata al salvataggio delle schede.
- Per guardarli senza WordPress: `php tests/looks.php <cartella> "cody rhodes,penta" trentadue,liscio [n,belt,p2]`.
- **Interfacce**: `assets/stili/stili.js` (menu e fondali disegnati a pixel) e `stili.css`. Le cornici a pixel le scrive `stili/cornici.py`.
- I tre stili della prova precedente (picchiaduro, figurina, vinile 3D), con le loro grafiche, sono nel commit `97e5890`; il generatore è ancora in `stili/`, fuori dallo zip. A Giuseppe il 3D era piaciuto.
