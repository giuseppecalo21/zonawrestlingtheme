#!/usr/bin/env bash
# Crea gli zip in dist/: zonawrestling (tema), zw-stats, zw-wwe-shop e zw-fanta (plugin), zw-ritorno (uscita di emergenza via FTP), zw-deploy (solo sito di prova).
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p dist && rm -rf dist/stage dist/zonawrestling.zip && mkdir -p dist/stage/zonawrestling
git ls-files --cached --others --exclude-standard | grep -vE '^(dev/|plugins/|src/|package(-lock)?\.json|tailwind\.config\.js|\.gitignore|README\.md|CLAUDE\.md)' \
  | while read -r f; do mkdir -p "dist/stage/zonawrestling/$(dirname "$f")"; cp "$f" "dist/stage/zonawrestling/$f"; done
(cd dist/stage && zip -qr ../zonawrestling.zip zonawrestling)
(cd dev && zip -qr ../dist/zw-deploy.zip zw-deploy)
rm -f dist/zw-stats.zip && (cd plugins && zip -qr ../dist/zw-stats.zip zw-stats -x "zw-stats/tests/*")
rm -f dist/zw-fanta.zip && (cd plugins && zip -qr ../dist/zw-fanta.zip zw-fanta -x "zw-fanta/tests/*" "zw-fanta/sim/*" "zw-fanta/stili/*")
(cd plugins && rm -f ../dist/zw-wwe-shop.zip && zip -qr ../dist/zw-wwe-shop.zip zw-wwe-shop)
(cd dev/ritorno && rm -f ../../dist/zw-ritorno.zip && zip -q ../../dist/zw-ritorno.zip zw-torna-a-newspaper.php RITORNO.md)
rm -rf dist/stage
ls -la dist
