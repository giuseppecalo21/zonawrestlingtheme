"""Mette le immagini in assets/stili/img. Uso: python3 monta.py <cartella figurina+vinile+ring> <cartella picchiaduro>"""
import glob, os, shutil, sys
from PIL import Image
out = os.path.join(os.path.dirname(os.path.abspath(__file__)), '../assets/stili/img')
for st, src in (('figurina', sys.argv[1]), ('vinile', sys.argv[1]), ('picchiaduro', sys.argv[2])):
    os.makedirs(f'{out}/{st}', exist_ok=True)
    for f in glob.glob(f'{src}/{st}-*'):
        name = os.path.basename(f)[len(st) + 1:]
        if st == 'picchiaduro':
            im = Image.open(f).convert('RGBA'); im.quantize(64, dither=0).save(f'{out}/{st}/{name}', optimize=True)
            box = im.crop((30, 0, 90, 50)); top = box.getbbox()[1]; im.crop((30, top, 90, top + 50)).quantize(64, dither=0).save(f'{out}/{st}/{name[:-4]}-v.png', optimize=True)
        else:
            shutil.copy(f, f'{out}/{st}/{name}')
# Chi non ha ancora la scheda: sagoma piena nello stile scelto.
for st, ext in (('figurina', 'webp'), ('vinile', 'webp'), ('picchiaduro', 'png')):
    for v in ([''] if ext == 'webp' else ['', '-v']):
        im = Image.open(f'{out}/{st}/romeo-moreno{v}.{ext}').convert('RGBA'); s = Image.new('RGBA', im.size, '#3b2a66'); s.putalpha(im.getchannel('A')); s.save(f'{out}/{st}/_sagoma{v}.{ext}')
shutil.copy(f'{sys.argv[1]}/ring.webp', f'{out}/ring.webp')
