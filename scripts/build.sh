#!/bin/sh
# Build the installable zip: dist/mod_querytable-<version>.zip
set -eu
cd "$(dirname "$0")/.."
version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' src/mod_querytable/mod_querytable.xml)
mkdir -p dist
out="$PWD/dist/mod_querytable-$version.zip"
rm -f "$out"
(cd src/mod_querytable && zip -q -r -X "$out" . -x '*.DS_Store')
echo "$out"
