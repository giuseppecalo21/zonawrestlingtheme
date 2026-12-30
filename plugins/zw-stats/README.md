# ZW Statistiche

Plugin separato dal tema. Legge i report della categoria **Risultati**, conta i match di WWE e AEW e mostra:

- un **box breve** in fondo agli articoli (non ai report), sul primo wrestler nominato nel titolo che sia anche un tag;
- una **scheda completa** in cima alla pagina del tag (prima pagina).

Nessuna AI: regole fisse per leggere le righe, modelli fissi per le frasi.

## Cosa conta

- Raw, SmackDown, NXT, Dynamite, Collision e i premium live event / pay-per-view (pre-show compresi). Fuori: live event, Main Event, Evolve, ROH, altre federazioni.
- Battle royal e Royal Rumble non entrano nel conto: i report dicono chi ha vinto, non tutti i partecipanti.
- No contest e pareggi sono match "senza vincitore". Nei match a più persone, tutti quelli battuti risultano sconfitti.

## Quando il box non esce

- Riga non capita, o gruppo citato senza componenti: si fermano solo i wrestler che potrebbero essere coinvolti.
- Manca il report di una puntata settimanale (due giorni di margine): i dati di quella federazione si fermano al giorno prima. Dopo 21 giorni il box sparisce.
- Risultati scritti dalle registrazioni ("spoiler"): i dati si fermano finché qualcuno conferma che l'elenco è completo.
- Meno di 3 match (modificabile).

Collision non è attesa nelle settimane dei pay-per-view AEW: al suo posto c'è il pre-show Tailgate Brawl, già nei risultati del pay-per-view (conferma di Giuseppe).

Si risolve da **Strumenti → Statistiche ZW**: riscrivere la riga (solo per il conteggio), non contarla, oppure segnare la puntata come non andata in onda.

## Limiti noti

- Un **premium live event** o pay-per-view senza report NON viene segnalato: solo gli show settimanali hanno un giorno fisso. Si potrà incrociare con il calendario eventi.
- Si leggono solo gli articoli in **Risultati** con titolo "RISULTATI: …". "Worlds Collide Doomsday, registrato stanotte, tutti i risultati" (16.12.2026) è nella categoria WWE e quindi non è contato né segnalato.
- Se un articolo dei risultati esiste ma **non elenca tutti i match**, il plugin non può saperlo. È successo a Dynamite/Collision dell'11.11.2026 (quattro match mancanti) e a Collision Grand Slam France (due): sullo staging le copie sono state completate con le analisi, in produzione no.
- Le analisi degli show non vengono lette: a volte si saltano.
- Le varianti dei nomi e le coppie fisse sono in `inc/parser.php` (`zw_stats_default_aliases`, `zw_stats_default_teams`).
- In produzione le pagine sono in cache (Varnish, WP Rocket): il box mostra la data di aggiornamento, ma le pagine vecchie si aggiornano solo quando la cache scade.

## Prove

```bash
php plugins/zw-stats/tests/report.php articoli.json   # righe da controllare
ALL=1 php plugins/zw-stats/tests/report.php articoli.json   # tutte le letture
WHO="Penta" php plugins/zw-stats/tests/report.php articoli.json   # i match di un wrestler
```

API (solo amministratori): `GET zw-stats/v1/status`, `GET zw-stats/v1/wrestler?name=…`, `POST zw-stats/v1/do/{rebuild,options,fix,unfix,noair,air}`.
