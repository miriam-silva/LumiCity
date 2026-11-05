#!/usr/bin/env bash
set -euo pipefail
BASE="${BASE:-http://127.0.0.1:8085}"
echo "Verificando API: $BASE"
curl -fsS "$BASE/api/index.php?action=health" | grep -q '"api":"ok"'
curl -fsS "$BASE/api/index.php?action=me" | grep -q '"usuario":null'
echo 'OK: API PHP acessível e sessão anônima verificada.'
