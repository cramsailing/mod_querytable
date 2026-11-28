#!/bin/sh
# Run the PHP tests with another machine's PHP over SSH: sh scripts/test-remote.sh HOST
# Copies only source, tests and scripts to a temporary folder, then removes it.
set -eu
cd "$(dirname "$0")/.."
host=${1:?usage: test-remote.sh HOST}
COPYFILE_DISABLE=1 tar --no-xattrs -cf - src tests scripts | ssh -o BatchMode=yes "$host" '
  d=$(mktemp -d) || exit 1
  trap "rm -rf \"$d\"" EXIT
  tar -xf - -C "$d" && cd "$d" || exit 1
  php -v | head -1
  find src tests scripts -name "*.php" -exec php -l {} \; | grep -v "^No syntax errors" || true
  php tests/run.php'
