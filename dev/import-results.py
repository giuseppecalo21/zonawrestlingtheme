#!/usr/bin/env python3
"""Copia sul sito di prova i report WWE e AEW dal 1° ottobre 2026 (servono al plugin ZW Statistiche)
e le ultime notizie WWE. Salta gli articoli già presenti: si può rilanciare."""
import html
import importlib.util
import pathlib
import re
import sys

spec = importlib.util.spec_from_file_location("ip", pathlib.Path(__file__).with_name("import-posts.py"))
ip = importlib.util.module_from_spec(spec)
spec.loader.exec_module(ip)

SKIP = r"(?i)live event|live tour|road to|evolve|wwe main event|\broh\b"
cat = ip.get_json(ip.src, f"{ip.SRC}/categories", slug="risultati")[0]["id"]
wwe = ip.get_json(ip.src, f"{ip.SRC}/categories", slug="wwe")[0]["id"]
posts, page = [], 1
while True:
    batch = ip.get_json(ip.src, f"{ip.SRC}/posts", categories=cat, after="2026-10-01T00:00:00", per_page=50, page=page, _embed=1)
    posts += batch
    if len(batch) < 50:
        break
    page += 1
posts = [p for p in posts if re.search("WWE|AEW", html.unescape(p["title"]["rendered"])) and not re.search(SKIP, html.unescape(p["title"]["rendered"]))]
posts += ip.get_json(ip.src, f"{ip.SRC}/posts", categories=wwe, categories_exclude=cat, per_page=15, _embed=1)
print(len(posts), "articoli")
# Facoltativo: "import-results.py 0 4" copia solo la prima di quattro parti (da lanciare in parallelo).
part, parts = (int(sys.argv[1]), int(sys.argv[2])) if len(sys.argv) > 2 else (0, 1)
for i, p in enumerate(posts, 1):
    if i % parts != part:
        continue
    for attempt in range(3):  # Due copie parallele possono creare lo stesso tag: si riprova.
        try:
            ip.import_post(p, f"{i}/{len(posts)}")
            break
        except Exception as e:  # noqa: BLE001
            print(f"[{i}] riprovo: {e}", file=sys.stderr)
