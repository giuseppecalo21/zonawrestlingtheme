# ZW Statistiche 1.0.3

Plugin separato dal tema. Legge i report della categoria **Risultati**, conta i match di WWE e AEW e mostra:

- un **box breve** in fondo agli articoli (non ai report), sul primo wrestler nominato nel titolo che sia anche un tag;
- una **scheda completa** in cima alla pagina del tag (prima pagina).

Nessuna AI: regole fisse per leggere le righe, modelli fissi per le frasi.

## Cosa conta

- Si parte dal **1° ottobre 2026** (già impostato; si cambia nelle impostazioni).
- Gli speciali Worlds Collide, John Cena Classic e Saturday Night's Main Event valgono come match televisivi (scelta di Giuseppe): basta un articolo "RISULTATI: …". Non vanno in calendario (Giuseppe, 2/1/2027), quindi se l'articolo manca il plugin non può segnalarlo.
- Raw, SmackDown, NXT, Dynamite, Collision e i premium live event / pay-per-view (pre-show compresi). Fuori: live event, Main Event, Evolve, ROH, altre federazioni.
- Battle royal e Royal Rumble non entrano nel conto: i report dicono chi ha vinto, non tutti i partecipanti.
- No contest e pareggi sono match "senza vincitore". Nei match a più persone, tutti quelli battuti risultano sconfitti.

## Quando il box non esce

- Riga non capita, o gruppo citato senza componenti: si fermano solo i wrestler che potrebbero essere coinvolti.
- Manca il report di una puntata settimanale (due giorni di margine): i dati di quella federazione si fermano al giorno prima. Dopo 21 giorni il box sparisce.
- Un evento WWE o AEW è in calendario (`_zw_event_date`) ma dopo due giorni non ci sono i risultati: come per le puntate, i dati si fermano al giorno prima. Il confronto usa data e nome.
- Risultati scritti dalle registrazioni ("spoiler"): i dati si fermano finché qualcuno conferma che l'elenco è completo.
- La stessa persona risulta scritta in due modi (es. «Ricky Saints» e «Ricky Saint»): si fermano i due nomi finché non si dice se sono la stessa persona.
- Meno di 3 match (modificabile).

Solo avviso, senza fermare nulla: un report con meno della metà dei match abituali di quello show. Quando un gruppo è citato senza componenti e i due lati hanno lo stesso numero di persone, il plugin propone i nomi già visti: la proposta va sempre confermata a mano.

Collision non è attesa nelle settimane dei pay-per-view AEW: al suo posto c'è il pre-show Tailgate Brawl, già nei risultati del pay-per-view (conferma di Giuseppe).

Si risolve da **Strumenti → Statistiche ZW**: riscrivere la riga (solo per il conteggio), non contarla, oppure segnare la puntata come non andata in onda.

## Limiti noti

- I premium live event e i pay-per-view si controllano con il calendario (`zw_event`): se un evento non è in calendario, la sua assenza non viene segnalata. Per gli eventi in due serate basta che ci siano i risultati di una.
- Si leggono solo gli articoli in **Risultati** con titolo "RISULTATI: …". "Worlds Collide Doomsday, registrato stanotte, tutti i risultati" (16.12.2026) è nella categoria WWE e quindi non è contato né segnalato.
- Uno show che non è né in calendario né tra i Risultati resta invisibile. Vale per gli speciali TV, che in calendario non ci vanno.
- Se un articolo dei risultati esiste ma **non elenca tutti i match**, il plugin non può saperlo. È successo a Dynamite/Collision dell'11.11.2026 (quattro match mancanti) e a Collision Grand Slam France (due): sullo staging le copie sono state completate con le analisi, in produzione no.
- Le analisi degli show non vengono lette: a volte si saltano.
- Le varianti dei nomi e le coppie fisse sono in `inc/parser.php` (`zw_stats_default_aliases`, `zw_stats_default_teams`).
- In produzione le pagine sono in cache (Varnish, WP Rocket): il box mostra la data di aggiornamento, ma le pagine vecchie si aggiornano solo quando la cache scade.

## Prove

```bash
php plugins/zw-stats/tests/parser.php   # prove di lettura, da lanciare a ogni modifica di inc/parser.php
php plugins/zw-stats/tests/forme.php ../zw-dirette-live/RISULTATI-FORME.md   # le forme ammesse negli articoli si leggono tutte bene?
php plugins/zw-stats/tests/report.php articoli.json   # righe da controllare
ALL=1 php plugins/zw-stats/tests/report.php articoli.json   # tutte le letture
WHO="Penta" php plugins/zw-stats/tests/report.php articoli.json   # i match di un wrestler
```

API (solo amministratori): `GET zw-stats/v1/status`, `GET zw-stats/v1/wrestler?name=…`, `POST zw-stats/v1/do/{rebuild,options,fix,unfix,noair,air,same,notsame}`.
