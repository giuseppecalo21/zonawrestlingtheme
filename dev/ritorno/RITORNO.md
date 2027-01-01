# Tornare a Newspaper

Due strade. La prima basta quasi sempre; la seconda serve se il sito o la bacheca non si aprono più, e richiede solo l'FTP.

## Prima del lancio (una volta sola)

1. **Non cancellare niente di Newspaper**: né la cartella `wp-content/themes/Newspaper`, né i plugin di tagDiv (cartelle `td-…`). Si possono disattivare, non eliminare.
2. Scarica via FTP sul computer `wp-content/themes/` e `wp-content/plugins/`.
3. Chiedi a managedserver.it un backup completo del giorno, **database compreso**: con l'FTP il database non si può copiare. Fatti dire anche in quanto tempo lo ripristinano.
4. Tieni sul computer `zw-torna-a-newspaper.php`. **Non caricarlo adesso**: si attiva appena arriva sul server.

## Strada 1: la bacheca si apre

1. **Plugin**: riattiva quelli di tagDiv, se li avevi disattivati.
2. **Aspetto → Temi → Newspaper → Attiva**.
3. **WP Rocket → Svuota la cache**.

Menu, widget e impostazioni di Newspaper tornano com'erano: WordPress li conserva quando si cambia tema.

## Strada 2: il sito dà errore e c'è solo l'FTP

1. Apri `wp-content/`. Se non c'è la cartella `mu-plugins`, creala con questo nome esatto.
2. Carica dentro `zw-torna-a-newspaper.php`.
3. Apri `https://zonawrestling.net/wp-login.php` (pagina che di solito non è in cache). Questo fa partire il ritorno.
4. Via FTP apri `wp-content/zw-ritorno-esito.txt`. L'ultima riga deve essere **FATTO**.
5. Il file cambia nome da solo in `.fatto` e non riparte. Se l'esito dice che non ci è riuscito, cancellalo tu.

Il file rimette il tema usato prima del cambio, riattiva i plugin di tagDiv che erano attivi e svuota WP Rocket. Non tocca articoli, commenti, menu o widget.

## Se qualcosa non torna

- **Alcune pagine mostrano ancora il tema nuovo**: è la copia di Varnish, che scade da sola. Per fare prima, chiedi a managedserver.it di svuotarla.
- **L'esito non compare**: la pagina aperta era una copia in cache. Apri `https://zonawrestling.net/wp-login.php?1`, poi `?2`.
- **Il sito dà ancora errore**: può dipendere da un plugin. In `wp-content/plugins/` cambia nome a `zw-stats` (per esempio `zw-stats-spento`), poi a `zw-wwe-shop`: WordPress smette di caricarli.
- **L'esito dice che non trova Newspaper**: ricarica la cartella dal computer e riapri la pagina del punto 3.
- **Da non fare**: cambiare nome alla cartella `zonawrestling` non basta a riavere Newspaper.

## Cosa resta dopo il ritorno

Gli articoli scritti nel frattempo restano, voti delle analisi compresi: sono negli stessi campi di Newspaper. Fonti e «In breve» restano salvati, ma Newspaper non li mostra.

## Se aggiorni WordPress prima del cambio di tema

Fallo qualche giorno prima, non insieme. Tornare al vecchio tema **non riporta indietro WordPress**: Newspaper deve quindi funzionare bene sulla versione nuova. Prima aggiorna Newspaper e i plugin di tagDiv, poi WordPress, e controlla home, un articolo e un'analisi con voto.

## Prova fatta

1° gennaio 2027, su una copia locale di WordPress 7.2 con un **finto** Newspaper (tema, menu, widget e un finto plugin tagDiv) e il tema nuovo rotto apposta: sito e bacheca in errore 500, poi di nuovo il tema vecchio, con menu, widget e plugin, dopo un solo caricamento. Non è stata provata con il vero Newspaper né sul server di produzione.
