"""Cornici a pixel per le interfacce in prova: scrive le variabili in assets/stili/stili.css, fra i due segnaposto.
   python3 stili/cornici.py"""
import pathlib, re, urllib.parse
N = 24
ROUND = [4, 2, 1, 1]          # quanti pixel mancano a ogni riga d'angolo
BIG = [5, 3, 2, 1, 1]
CUT = [5, 4, 3, 2, 1]
SQ = []

def inside(x, y, i, c):
    a, b = min(x, N - 1 - x) - i, min(y, N - 1 - y) - i
    return a >= 0 and b >= 0 and (b >= len(c) or a >= c[b])

def frame(layers, extra=()):
    g = [[None] * N for _ in range(N)]
    for i, c, col in layers:          # col = tinta, oppure (luce, tinta, ombra)
        for y in range(N):
            for x in range(N):
                if inside(x, y, i, c):
                    if isinstance(col, tuple):
                        nw = not (inside(x - 1, y, i, c) and inside(x, y - 1, i, c))
                        se = not (inside(x + 1, y, i, c) and inside(x, y + 1, i, c))
                        g[y][x] = col[2] if se else col[0] if nw else col[1]
                    else:
                        g[y][x] = col
    for x, y, w, h, col in extra:
        for sx in (x, N - x - w):
            for sy in (y, N - y - h):
                for a in range(w):
                    for b in range(h):
                        g[sy + b][sx + a] = col
    by = {}
    for y in range(N):
        x = 0
        while x < N:
            c = g[y][x]; x0 = x
            while x < N and g[y][x] == c: x += 1
            if c: by.setdefault(c, []).append(f'M{x0} {y}h{x - x0}v1h-{x - x0}z')
    p = ''.join(f"<path fill='{c}' d='{''.join(d)}'/>" for c, d in by.items())
    s = f"<svg xmlns='http://www.w3.org/2000/svg' width='{N}' height='{N}' shape-rendering='crispEdges'>{p}</svg>"
    return 'url("data:image/svg+xml,' + urllib.parse.quote(s, safe=" '=/:") + '")'

def css(name, d):
    return f'.g-{name} {{\n' + ''.join(f'\t--{k}: {v};\n' for k, v in d.items()) + '}\n'

def button(out, hi, mid, lo, c):
    return frame([(0, c, out), (1, c[1:] if c else c, (hi, mid, lo))])

T = {
 'diretta': dict(
    win=frame([(0, CUT, '#000000'), (1, CUT, ('#dfe8ec', '#82919a', '#39454c')), (3, CUT[1:], ('#1b2226', '#14191d', '#2a343a'))]),
    hot=frame([(0, CUT, '#000000'), (1, CUT, ('#ffe08a', '#d79a17', '#7a4a05')), (3, CUT[1:], '#a50d19')]),
    bt=button('#000000', '#ffffff', '#c3ced4', '#74838b', CUT[2:]), go=button('#000000', '#fff6c2', '#ffce3a', '#c07a08', CUT[2:]),
    dim=button('#000000', '#6c7b83', '#45525a', '#262f34', CUT[2:]), box=frame([(0, SQ, '#000000'), (1, SQ, ('#2a343a', '#0b0e10', '#4b585f'))])),
 'gdr': dict(
    win=frame([(0, CUT[3:], '#2f1b12'), (1, SQ, ('#d99a55', '#a5672f', '#6b3d1c')), (4, SQ, '#2f1b12'), (5, SQ, '#fff3cf'), (6, SQ, '#f2dfae')],
              [(1, 1, 5, 5, '#2f1b12'), (1, 1, 4, 4, '#f5c542'), (1, 1, 2, 2, '#fff3b0'), (4, 4, 1, 1, '#a86d12')]),
    hot=frame([(0, CUT[3:], '#2f1b12'), (1, SQ, ('#ffe28a', '#dca22a', '#8f5d10')), (4, SQ, '#2f1b12'), (5, SQ, '#fffbe6'), (6, SQ, '#ffeeb8')],
              [(1, 1, 5, 5, '#2f1b12'), (1, 1, 4, 4, '#c6453a'), (1, 1, 2, 2, '#ff9a84'), (4, 4, 1, 1, '#6e1a1c')]),
    bt=button('#2f1b12', '#e8b878', '#c48a4c', '#8a5629', ROUND[2:]), go=button('#2f1b12', '#f08a72', '#c6392f', '#7d1c1c', ROUND[2:]),
    dim=button('#2f1b12', '#a89a82', '#857761', '#5f5342', ROUND[2:]), box=frame([(0, SQ, '#2f1b12'), (1, SQ, ('#9c7a4c', '#d9bd84', '#fff3cf'))])),
 'tascabile': dict(
    win=frame([(0, BIG, '#4a3768'), (2, BIG[1:], '#ffffff')]),
    hot=frame([(0, BIG, '#4a3768'), (2, BIG[1:], '#fff0b8')]),
    bt=frame([(0, BIG, '#4a3768'), (2, BIG[1:], ('#ffffff', '#e6f6f2', '#a8d8cf'))]), go=frame([(0, BIG, '#4a3768'), (2, BIG[1:], ('#ffb3a3', '#ff7d6b', '#d9503f'))]),
    dim=frame([(0, BIG, '#4a3768'), (2, BIG[1:], ('#efe6f7', '#d9c8ec', '#b9a3d3'))]), box=frame([(0, BIG[1:], '#4a3768'), (1, BIG[2:], '#f4effa')])),
}
out = ''.join(css(k, {a: b for a, b in v.items()}) for k, v in T.items())
f = pathlib.Path(__file__).parent.parent / 'assets/stili/stili.css'
s = f.read_text()
f.write_text(re.sub(r'(/\* CORNICI \*/\n).*?(/\* FINE CORNICI \*/)', lambda m: m[1] + out + m[2], s, flags=re.S))
