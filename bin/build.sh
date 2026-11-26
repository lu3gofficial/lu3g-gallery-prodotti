#!/bin/sh
# Crea dist/lu3g-gallery-prodotti.zip (cartella lu3g-gallery-prodotti/ all'interno), il pacchetto che WordPress installa e aggiorna.
# Esclude i file che servono solo allo sviluppo (git, script, automazioni).
set -e
cd "$(dirname "$0")/.."
rm -rf dist && mkdir -p dist/lu3g-gallery-prodotti
cp -R lu3g-gallery-prodotti.php readme.txt includes assets languages dist/lu3g-gallery-prodotti/
(cd dist && zip -rq lu3g-gallery-prodotti.zip lu3g-gallery-prodotti -x '*.DS_Store')
rm -rf dist/lu3g-gallery-prodotti
echo "dist/lu3g-gallery-prodotti.zip"
