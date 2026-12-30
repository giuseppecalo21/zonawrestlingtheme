#!/usr/bin/env python3
"""Crea sul sito di prova i risultati di due speciali WWE che in produzione non sono nella categoria Risultati.
Esiti presi dagli articoli di zonawrestling.net. Si può rilanciare: salta ciò che esiste già."""
import requests

API = "https://test.giuseppe.rocks/zonawrestling/wp-json/wp/v2"
POSTS = [
    ("RISULTATI: WWE John Cena Classic 14.12.2026", "risultati-wwe-john-cena-classic-14-12-2026", "2026-12-15T08:00:00", [
        "Liv Morgan batte Kelani Jordan",
        "Je’Von Evans e Penta battono Noam Dar e Romeo Moreno",
        "Charlotte Flair batte Izzi Dame",
        "Kevin Owens batte Shiloh Hill",
        "Kendal Grey e Wren Sinclair battono le Fatal Influence (Fallon Henley e Lainey Reid)",
        "Cody Rhodes batte Zilla Fatu",
    ]),
    ("RISULTATI: WWE Worlds Collide: Doomsday 16.12.2026", "risultati-wwe-worlds-collide-doomsday-16-12-2026", "2026-12-17T08:00:00", [
        "Triple Threat Match: Kevin Owens batte La Parka e Myles Borne",
        "Four-Way Mixed Tag Team Match: Dominik Mysterio e Liv Morgan battono Finn Bálor e Charlotte Flair, Johnny Gargano e Candice LeRae, Jackson Drake e Myka Lockwood",
        "Triple Threat Tag Team Match: i Fraxiom (Nathan Frazer e Axiom) battono Penta e Je’Von Evans e Hank Walker e Tank Ledger",
        "Triple Threat Tag Team Match: Danhausen e Mr. Iguana battono l’Alpha Academy (Otis e Akira Tozawa) e Sean Legacy e Dorian Van Dux",
        "Triple Threat Tag Team Match: Zaria e Lizzy Rain battono le Fatal Influence (Fallon Henley e Lainey Reid) e Las Tóxicas (Flammer e La Hiedra)",
        "Triple Threat Match: Cody Rhodes batte El Grande Americano e Tony D’Angelo",
    ]),
]
cat = requests.get(f"{API}/categories", params={"slug": "risultati"}, timeout=60).json()[0]["id"]
for title, slug, date, rows in POSTS:
    if requests.get(f"{API}/posts", params={"slug": slug}, timeout=60).json():
        print("già presente:", slug)
        continue
    body = "<ul>\n" + "".join(f"<li>{r}</li>\n" for r in rows) + "</ul>"
    r = requests.post(f"{API}/posts", json={"title": title, "slug": slug, "date": date, "status": "publish", "categories": [cat], "content": body}, timeout=120)
    r.raise_for_status()
    print("creato", r.json()["id"], slug)
