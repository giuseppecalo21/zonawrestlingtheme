#!/usr/bin/env python3
"""Aggiunge alle copie sul sito di prova i match che mancano in due articoli dei risultati.
Esiti presi dalle analisi pubblicate su zonawrestling.net. Si può rilanciare."""
import requests

API = "https://test.giuseppe.rocks/zonawrestling/wp-json/wp/v2/posts"
ADD = {
    "risultati-aew-collision-grand-slam-france-spoiler-registrazioni-06-10-2026": [
        "Eight-Person Tornado Rules Match: i Death Riders (Claudio Castagnoli, Wheeler Yuta, Daniel Garcia e Marina Shafir) battono la Conglomeration (Roderick Strong, Orange Cassidy, Kyle O’Reilly e Willow Nightingale)",
        "Three-Way Match per decretare le sfidanti n.1 ai titoli di coppia femminili AEW: Kris Statlander e Harley Cameron battono Julia Hart e Skye Blue e Megan Bayne e Lena Kross",
    ],
    "risultati-aew-dynamite-11-11-2026": [
        "Gli Young Bucks (Matt Jackson e Nick Jackson) e Jack Perry battono Kevin Knight, Brian Cage ed El Clon",
        "Wardlow batte Nick Comoroto",
        "ROH World Tag Team Championship: Místico e Máscara Dorada (c) battono gli Swirl (Blake Christian e Lee Johnson) e mantengono i titoli",
        "TBS Championship, Three-Way Match: Queen Aminata (c) batte Skye Blue e Hyan e mantiene il titolo",
    ],
}
for slug, rows in ADD.items():
    p = requests.get(API, params={"slug": slug, "context": "edit"}, timeout=60).json()[0]
    c = p["content"]["raw"]
    new = "".join(f"<li>{r}</li>\n" for r in rows if r not in c)
    if new:
        requests.post(f"{API}/{p['id']}", json={"content": c.replace("</ul>", new + "</ul>", 1)}, timeout=120).raise_for_status()
    print(slug, p["id"], "aggiunti" if new else "già completo")
