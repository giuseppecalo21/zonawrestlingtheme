#!/usr/bin/env python3
"""Simulazioni di FANTA ZW sui risultati veri. Uso: python3 sim.py matches.json
matches.json si ottiene con export.php (stesso lettore di ZW Statistiche)."""
import hashlib, json, sys, re, random, collections, datetime as dt, statistics as st, itertools

ALIAS = {'kofi': 'kofi kingston', 'stacks': 'channing lorenzo'}
TITLE = re.compile(r'championship|titol|\btitle\b', re.I)
NOT_TITLE = re.compile(r'qualificazion|sfidant|contender|advantage', re.I)
BIG = re.compile(r'money in the bank ladder match|royal rumble|elimination chamber|(?:king|queen) of the ring|finale', re.I)

def week(d):
    y, w, _ = dt.date.fromisoformat(d).isocalendar()
    return f'{y}-W{w:02d}'

def load(path, feds=('WWE',)):
    """-> lista di (settimana, chiave, nome, fatti) con fatti = dict per match e wrestler."""
    out = []
    data = [m for m in json.load(open(path)) if m['fed'] in feds]
    last = {}
    for m in data:
        last[m['post']] = max(last.get(m['post'], 0), m['n'])
    for m in data:
        ple = m['type'] == 'ple'
        big = bool(BIG.search(m['raw'])) and not re.search(r'qualificazion|quart|semifinal|turno', m['raw'], re.I)
        if m['status'] == 'battle':
            who = re.search(r':\s*vince\s+([^,]+)', m['raw'])
            if who:
                n = who.group(1).strip()
                out.append((week(m['date']), n.lower(), n, dict(res='w', ple=ple, n=1, dq=False, title='', big=True, main=False, pin=False)))
            continue
        if m['status'] != 'ok':
            continue
        title = bool(TITLE.search(m['raw'])) and not NOT_TITLE.search(m['raw'])
        new = title and m['outcome'] == 'win' and not m['sides'][0]['c'] and (any(s['c'] for s in m['sides'][1:]) or re.search(r'conquist|nuov[oaie] campion', m['raw']))
        losers = [k for s in m['sides'][1:] for k in (s['p'] or {})]
        pin = random.Random(m['raw']).choice(losers) if losers else None
        for i, s in enumerate(m['sides']):
            for k, n in (s['p'] or {}).items():
                win = m['outcome'] == 'win' and i == 0
                out.append((week(m['date']), ALIAS.get(k, k), n, dict(
                    res='w' if win else ('l' if m['outcome'] == 'win' else 'd'), ple=ple, n=len(s['p']),
                    dq=m['how'] in ('squalifica', 'count-out', 'countout', 'count out'), big=big and win,
                    title='new' if win and new else ('def' if title and s['c'] and m['outcome'] != '' and (win or m['outcome'] == 'nc') else ''),
                    main=m['n'] == last[m['post']], pin=k == pin)))
    return out

def bozza(f):  # Regole della bozza, solo le voci che si ricavano dai report
    p = 3 + (5 if f['main'] else 0)
    if f['res'] == 'w': p += 5 if f['dq'] else 10
    if f['res'] == 'l' and f['pin']: p += -3 if f['dq'] else -5
    p += {'new': 20, 'def': 10, '': 0}[f['title']] + (25 if f['big'] else 0)
    return p * (2 if f['ple'] else 1)

def nuova(f):  # Regolamento proposto
    p = {'w': 10, 'd': 4, 'l': 2}[f['res']]
    p += {'new': 15, 'def': 5, '': 0}[f['title']] + (15 if f['big'] else 0)
    return p * (2 if f['ple'] else 1)

COST = {'O': 30, 'A': 20, 'B': 15, 'G': 10}
PACK = {'O': 8, 'A': 20, 'B': 32, 'G': 40}

class World:
    def __init__(self, facts, rule, warm, play, shares=(.10, .20, .30)):
        self.names, self.pts, self.ple = {}, collections.defaultdict(dict), collections.defaultdict(set)
        cnt = collections.Counter()
        self.tv = collections.defaultdict(set)
        for w, k, n, f in facts:
            self.names[k] = n; cnt[k] += 1
            self.pts[w][k] = self.pts[w].get(k, 0) + rule(f)
            (self.ple if f['ple'] else self.tv)[w].add(k)
        self.roster = sorted(k for k in cnt if cnt[k] >= 2)
        self.warm, self.play, self.shares = warm, play, shares
        self.tier, self.form = {}, {}
        for i, w in enumerate(play):
            hist = (warm + play[:i])[-6:]
            avg = sum(sum(self.pts[h].get(k, 0) for k in self.roster) for h in hist) / len(hist) / len(self.roster)
            form = {k: (sum(self.pts[h].get(k, 0) for h in hist) + 2 * avg) / (len(hist) + 2) for k in self.roster}
            order = sorted(self.roster, key=lambda k: -form[k])
            n, a, b, c = len(order), shares[0], shares[0] + shares[1], sum(shares)
            self.tier[w] = {k: 'O' if j < a * n else 'A' if j < b * n else 'B' if j < c * n else 'G' for j, k in enumerate(order)}
            self.form[w] = form

def best(owned, value, tier, cap, n):
    """Rosa di n carte con valore stimato massimo sotto il tetto (4 fasce: si provano tutte le combinazioni)."""
    by = collections.defaultdict(list)
    for k in owned: by[tier[k]].append(k)
    for t in by: by[t].sort(key=lambda k: -value[k])
    top, pick = -1e9, []
    for o in range(min(n, 4) + 1):
        for a in range(n - o + 1):
            for b in range(n - o - a + 1):
                g = n - o - a - b
                if 30 * o + 20 * a + 15 * b + 10 * g > cap: continue
                if any(len(by[t]) < q for t, q in zip('OABG', (o, a, b, g))): continue
                p = by['O'][:o] + by['A'][:a] + by['B'][:b] + by['G'][:g]
                v = sum(value[k] for k in p)
                if v > top: top, pick = v, p
    return pick or sorted(owned, key=lambda k: COST[tier[k]])[:n]

def draw(rng, tier, n, floor=None):
    out = []
    by = collections.defaultdict(list)
    for k, t in tier.items(): by[t].append(k)
    for i in range(n):
        t = rng.choices('OABG', [PACK[x] for x in 'OABG'])[0]
        if floor and i == 0: t = rng.choices('OA', [3, 7])[0]
        out.append(rng.choice(by[t]))
    return out

def bestball(pts, team, cap_k, count, capx=2):
    """Schieri n carte, contano solo le migliori `count`."""
    v = sorted((pts.get(k, 0) * (capx if k == cap_k else 1) for k in team), reverse=True)[:count]
    return sum(v), count - sum(x > 0 for x in v), 0

def score(pts, team, cap_k, bench, capx=2):
    """Punti della settimana: le riserve entrano, in ordine, al posto di chi non ha lottato."""
    left = [b for b in bench if b in pts]
    tot = 0; zero = 0; used = 0
    for k in team:
        who = k
        if k not in pts and left: who = left.pop(0); used += 1
        if who in pts: tot += pts[who] * (capx if k == cap_k else 1)
        else: zero += 1
    return tot, zero, used

class Player:
    def __init__(self, W, kind, rng, start=0, daily=1.0, cap=100, nb=0, size=5, meter=None, duels=0, full=False, contracts=0, packs=3, catchup=0):
        self.W, self.kind, self.rng, self.start, self.daily, self.cap, self.nb, self.n, self.meter, self.duels, self.charge, self.seed = W, kind, rng, start, daily, cap, nb, size, meter, duels, {}, rng.random()
        t0 = W.tier[W.play[start]]
        self.own = set(W.roster) if full else set()
        self.contract = collections.Counter(); self.contracts = contracts; self.full = full; self.packs = packs
        self.total, self.weeks, self.zero, self.subs, self.expired, self.lineup = 0, [], [], [], 0, None
        if not full:
            while len(self.own) < 8:  # Kit iniziale: 1 oro, 2 argento, 2 bronzo, 3 grigio
                for t, q in zip('OABG', (1, 2, 2, 3)):
                    for k in rng.sample([x for x in W.roster if t0[x] == t], q): self.add(k)
            for k in draw(rng, t0, 3 + 3 * catchup): self.add(k)
        self.sizes = []
    def add(self, k):
        self.own.add(k); self.contract[k] += self.contracts
    def fav(self, k):  # Preferenze fisse del tifoso
        return int(hashlib.md5(f'{self.seed}{k}'.encode()).hexdigest()[:6], 16) / 0xffffff
    def value(self, w):
        W, r = self.W, self.rng
        if self.kind == 'casuale': return {k: r.random() for k in self.own}
        if self.kind == 'oracolo': return {k: W.pts[w].get(k, 0) for k in self.own}
        v = {}
        for k in self.own:
            x = W.form[w][k]
            if self.kind in ('esperto', 'attento') and k in W.ple[w] and r.random() < .85: x += 15  # La card del PLE è pubblica
            if self.kind == 'esperto':  # Conosce la card del PLE quasi tutta e una parte dei match annunciati in TV
                if k in W.tv[w] and r.random() < .35: x += 7
            if self.kind == 'tifoso': x = x * .5 + self.fav(k) * 12
            if self.meter: x *= self.meter[min(self.charge.get(k, 0), len(self.meter) - 1)]
            v[k] = x
        return v
    def play(self, i):
        W, w = self.W, self.W.play[i]
        if i < self.start: self.weeks.append(0); self.zero.append(None); return
        if i > self.start and not self.full:
            for d in range(7):
                if self.rng.random() < self.daily:
                    for k in draw(self.rng, W.tier[w], self.packs, floor=d == 6 and self.daily == 1): self.add(k)
        self.sizes.append(len(self.own))
        ok = [k for k in self.own if not self.contracts or self.contract[k] > 0]
        self.expired += len(self.own) - len(ok)
        if self.kind == 'distratto' and self.lineup: team, bench, c = self.lineup
        else:
            v = self.value(w); team = best(ok, v, W.tier[w], self.cap, self.n)
            c = max(team, key=lambda k: v[k])
            cheap = [k for k in ok if k not in team and W.tier[w][k] in 'BG']
            bench = sorted(cheap, key=lambda k: -v[k])[:self.nb]
            self.lineup = (team, bench, c)
        for k in team: self.contract[k] -= 1
        pts = W.pts[w]
        if self.meter:  # Barra SPECIAL: chi resta in squadra senza lottare carica il prossimo match
            pts = {k: pts[k] * self.meter[min(self.charge.get(k, 0), len(self.meter) - 1)] for k in team if k in pts}
            self.charge = {k: 0 if k in pts else self.charge.get(k, 0) + 1 for k in team}
        p, z, u = bestball(pts, team, c, 5) if self.n > 5 else score(pts, team, c, bench)
        if self.duels:
            skill = {'casuale': .5, 'distratto': .5, 'tifoso': .55, 'attento': .6, 'esperto': .65, 'oracolo': 1}[self.kind]
            p += self.duels * sum(self.rng.random() < skill for _ in range(3)) * (self.kind != 'distratto')
        self.total += p; self.weeks.append(p); self.zero.append(z); self.subs.append(u)

ALL = [f'2026-W{w}' for w in range(40, 53)]
WARM, PLAY = ALL[:3], ALL[3:]

def league(W, kinds, seed, **kw):
    ps = [Player(W, k, random.Random(f'{seed}-{i}'), **kw) for i, k in enumerate(kinds)]
    for i in range(len(W.play)):
        for p in ps: p.play(i)
    return ps

def tension(ps):
    """Cambi in testa, distacco finale, settimana dopo la quale chi vince resta primo."""
    cum = [list(itertools.accumulate(p.weeks)) for p in ps]
    lead = [max(range(len(ps)), key=lambda j: cum[j][i]) for i in range(len(cum[0]))]
    ch = sum(a != b for a, b in zip(lead, lead[1:]))
    fin = sorted((c[-1] for c in cum), reverse=True)
    lock = next(i for i in range(len(lead)) if all(x == lead[-1] for x in lead[i:])) + 1
    return ch, (fin[0] - fin[1]) / fin[0], lock, lead[-1]

