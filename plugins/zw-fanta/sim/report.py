#!/usr/bin/env python3
"""Tutti i numeri del rapporto: python3 report.py matches.json > report.json"""
import sys, json, statistics as st, collections
from sim import *

def finale(f):
    p = {'w': 10, 'd': 5, 'l': 3}[f['res']] + {'new': 15, 'def': 5, '': 0}[f['title']] + (15 if f['big'] else 0)
    return p * (2 if f['ple'] else 1)

KINDS = ['casuale', 'distratto', 'tifoso', 'attento', 'esperto']
MIX = ['esperto'] * 2 + ['attento'] * 3 + ['tifoso'] * 2 + ['distratto'] * 2 + ['casuale']
CASUAL = {'casuale', 'distratto', 'tifoso'}
pc = lambda v, q: sorted(v)[min(len(v) - 1, int(q * len(v)))]

def measure(W, N=60, **kw):
    o = {'giocatori': {}}
    for kind in KINDS:
        ps = [q for s in range(N // 4) for q in league(W, [kind] * 5, f'{kind}{s}', **kw)]
        wk = [x for p in ps for x in p.weeks]
        o['giocatori'][kind] = dict(media=round(st.mean(wk), 1), p95=round(pc(wk, .95)), max=round(max(wk)), zero=round(sum(x == 0 for x in wk) / len(wk) * 100, 1),
                                    assenti=round(st.mean(z for p in ps for z in p.zero), 2))
    belt, hold, wins, casual_w, lock, alive, late = [], [], collections.Counter(), 0, [], [], []
    for s in range(N):
        ps = league(W, MIX, s, **kw); h, seen, ch = None, set(), 0
        for i in range(len(W.play)):
            b = max(range(10), key=lambda j: (ps[j].weeks[i], j == h))
            casual_w += MIX[b] in CASUAL
            if b != h: ch += 1; h = b; seen.add(b)
        belt.append(ch - 1); hold.append(len(seen)); t = tension(ps); wins[MIX[t[3]]] += 1; lock.append(t[2])
        cum = [sum(p.weeks[:-1]) for p in ps]; alive.append(sum(max(cum) - c <= 60 for c in cum))
        # stagioni da 4 settimane
        late.append(sum(1 for a in (0, 4) for j in [max(range(10), key=lambda j: sum(ps[j].weeks[a:a + 4]))] if MIX[j] in CASUAL) / 2)
    o['lega'] = dict(cambi_cintura=round(st.mean(belt), 1), campioni_diversi=round(st.mean(hold), 1), settimane_vinte_da_occasionali=round(casual_w / N / len(W.play) * 100),
                     titolo_lungo=dict(wins), primo_definitivo=round(st.mean(lock), 1), ancora_in_corsa=round(st.mean(alive), 1), stagioni_corte_vinte_da_occasionali=round(st.mean(late) * 100))
    return o

if __name__ == '__main__':
    path = sys.argv[1]; F = load(path); R = {}
    wb, wf = World(F, bozza, WARM, PLAY), World(F, finale, WARM, PLAY)
    R['roster'] = len(wf.roster)
    R['azione'] = {w: round(len([k for k in wf.roster if k in wf.pts[w]]) / len(wf.roster) * 100) for w in PLAY}
    R['fasce'] = {t: dict(media=round(st.mean(v), 1), fermi=round(sum(x == 0 for x in v) / len(v) * 100)) for t in 'OABG' for v in [[wf.pts[w].get(k, 0) for w in PLAY for k in wf.roster if wf.tier[w][k] == t]]}
    R['bozza'] = measure(wb)
    R['bozza_contratti'] = measure(wb, contracts=6)
    R['base'] = measure(wf)
    R['special15'] = measure(wf, meter=(1, 1.5, 2))
    R['special'] = measure(wf, meter=(1, 2, 3))
    R['finale'] = measure(wf, meter=(1, 2, 3), duels=5)
    # Contratti: quante carte schierabili si perdono davvero
    ps = [q for s in range(20) for q in league(wb, ['attento'] * 5, f'c{s}', contracts=6)]
    R['contratti'] = dict(carte=round(st.mean(p.sizes[-1] for p in ps)), scadute=round(st.mean(sum(1 for k in p.own if p.contract[k] <= 0) for p in ps), 1))
    # Album: quota del roster posseduta, con 1, 2 o 3 carte al giorno e con accessi saltuari
    def album(packs, daily, days=90):
        out = []
        for s in range(60):
            r = random.Random(s); own = set(r.sample(wf.roster, 11)); c = []
            for d in range(days):
                if r.random() < daily: own |= set(draw(r, wf.tier[PLAY[0]], packs, floor=daily == 1 and d % 7 == 6))
                c.append(len(own) / len(wf.roster))
            out.append(c)
        return [round(st.mean(o[i] for o in out) * 100) for i in (0, 6, 13, 29, 59, 89)]
    R['album'] = {'3 al giorno': album(3, 1), '3, a giorni alterni': album(3, .5), '2 al giorno': album(2, 1)}
    # Chi arriva tardi, sulla media delle ultime 3 settimane
    def tail(start, catch): return st.mean(st.mean(p.weeks[-3:]) for s in range(40) for p in [Player(wf, 'attento', random.Random(s), start=start, meter=(1, 2, 3), catchup=catch)] for _ in [[p.play(i) for i in range(len(PLAY))]])
    R['ritardo'] = dict(dall_inizio=round(tail(0, 0), 1), dopo_6_settimane=round(tail(6, 0), 1), dopo_6_con_recupero=round(tail(6, 6), 1))
    print(json.dumps(R, ensure_ascii=False, indent=1))
