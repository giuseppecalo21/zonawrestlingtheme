#!/usr/bin/env python3
"""Copia gli eventi (zw_event) dal sito vero al sito di prova.

Per ogni evento copia federazione, campi _zw_event_*, testo e immagine, e gli
ultimi articoli con i tag collegati, così sul sito di prova si vede anche il
blocco evento dentro gli articoli. Serve ZW Events Calendar sul sito di prova.
Il plugin mostra solo gli eventi futuri, anche nelle API: per averli tutti si usa zw_events=all. Si può rilanciare: aggiorna gli eventi e
salta gli articoli già presenti. Con --solo-eventi copia solo gli articoli dei risultati.
"""
import importlib.util
import os
import re
import sys
from concurrent.futures import ThreadPoolExecutor

spec = importlib.util.spec_from_file_location("ip", os.path.join(os.path.dirname(__file__), "import-posts.py"))
ip = importlib.util.module_from_spec(spec)
spec.loader.exec_module(ip)

POSTS_PER_TAG = 3
ONLY_EVENTS = "--solo-eventi" in sys.argv
SITE_SRC = ip.SRC.split("/wp-json")[0]
SITE_DST = ip.DST.split("/wp-json")[0]
fed_map = {}


def ensure_federation(src_id):
    if src_id in fed_map:
        return fed_map[src_id]
    t = ip.get_json(ip.src, f"{ip.SRC}/zw_federation/{src_id}")
    found = ip.get_json(ip.dst, f"{ip.DST}/zw_federation", slug=t["slug"])
    if found:
        fed_map[src_id] = found[0]["id"]
    else:
        r = ip.dst.post(f"{ip.DST}/zw_federation", json={"name": t["name"], "slug": t["slug"]}, timeout=60)
        r.raise_for_status()
        fed_map[src_id] = r.json()["id"]
    return fed_map[src_id]


def all_events():
    page, out = 1, []
    while True:
        r = ip.src.get(f"{ip.SRC}/zw_event", params={"per_page": 100, "page": page, "_embed": 1, "zw_events": "all"}, timeout=60)
        if r.status_code == 400:
            break
        r.raise_for_status()
        out += r.json()
        if page >= int(r.headers.get("X-WP-TotalPages", 1)):
            break
        page += 1
    return out


def import_event(e):
    meta = {k: v for k, v in (e.get("meta") or {}).items() if k.startswith("_zw_event_")}
    # I link interni puntano al sito di prova, così si provano come in produzione.
    body = {
        "title": e["title"]["rendered"], "content": e["content"]["rendered"].replace(SITE_SRC, SITE_DST),
        "excerpt": e["excerpt"]["rendered"], "meta": meta,
        "zw_federation": [ensure_federation(f) for f in e.get("zw_federation", [])],
    }
    found = ip.get_json(ip.dst, f"{ip.DST}/zw_event", slug=e["slug"], status="any", context="edit", zw_events="all")
    if found:
        url = f"{ip.DST}/zw_event/{found[0]['id']}"
    else:
        emb = e.get("_embedded", {})
        media = ip.ensure_media((emb.get("wp:featuredmedia") or [None])[0], 0)
        body.update({"slug": e["slug"], "status": "publish", "date": e["date"], "featured_media": media})
        url = f"{ip.DST}/zw_event"
    r = ip.dst.post(url, json=body, timeout=120)
    if not r.ok:
        print(f"ERRORE evento {e['slug']}: {r.status_code} {r.text[:200]}", file=sys.stderr)
    else:
        print(f"evento {'aggiornato' if found else 'creato'}: {e['slug']} ({meta.get('_zw_event_date')})", flush=True)


def import_related(e):
    # Articoli dei risultati collegati nel testo dell'evento.
    for slug in dict.fromkeys(re.findall(re.escape(SITE_SRC) + r"/([a-z0-9-]*risultati[a-z0-9-]*)/", e["content"]["rendered"])):
        for p in ip.get_json(ip.src, f"{ip.SRC}/posts", slug=slug, _embed=1):
            ip.import_post(p, slug)
    if ONLY_EVENTS:
        return
    # Articoli collegati tramite tag.
    for slug in [s.strip() for s in (e["meta"].get("_zw_event_related_tags") or "").split(",") if s.strip()]:
        tags = ip.get_json(ip.src, f"{ip.SRC}/tags", slug=slug)
        if not tags:
            continue
        for p in ip.get_json(ip.src, f"{ip.SRC}/posts", tags=tags[0]["id"], per_page=POSTS_PER_TAG, _embed=1):
            ip.import_post(p, slug)


def main():
    events = all_events()
    print(f"{len(events)} eventi")
    for e in events:  # Prima le federazioni, una alla volta: poi gli eventi in parallelo non le duplicano.
        for f in e.get("zw_federation", []):
            ensure_federation(f)
    with ThreadPoolExecutor(4) as pool:
        list(pool.map(import_event, events))
    for e in events:
        import_related(e)


if __name__ == "__main__":
    main()
