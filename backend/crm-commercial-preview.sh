#!/usr/bin/env bash
set -euo pipefail
repo="$(cd "$(dirname "$0")/.." && pwd -P)"
root="$(cd "$repo/../.." && pwd -P)"
[[ "$repo" == "$root/private/"* && -d "$root/public_html/crm" && -d "$root/backend" ]] || { echo 'STOP: checkout privado requerido'; exit 1; }
core="$root/backend/crm-commercial.php"
view="$root/public_html/crm/comercial-qa.php"
for f in "$root/backend/crm-core.php" "$root/backend/crm-passkey.php" "$root/public_html/crm/index.php"; do [[ -f "$f" ]] || { echo 'STOP: CRM actual no identificado'; exit 1; }; done
for f in "$repo/backend/crm-commercial.php" "$repo/backend/crm-commercial-qa-seed.php" "$repo/crm/comercial.php"; do php -l "$f"; done
[[ ! -L "$core" && ! -L "$view" ]] || { echo 'STOP: ruta inesperada'; exit 1; }
if [[ -e "$core" ]] && ! cmp -s "$repo/backend/crm-commercial.php" "$core"; then echo 'STOP: modulo privado existente distinto'; exit 1; fi
if [[ -e "$view" ]] && ! cmp -s "$repo/crm/comercial.php" "$view"; then echo 'STOP: vista QA existente distinta'; exit 1; fi
php "$repo/backend/crm-commercial-qa-seed.php"
if [[ ! -e "$core" ]]; then tmp=$(mktemp "$root/backend/.crm-commercial.XXXXXXXX"); trap 'rm -f "$tmp"' EXIT; install -m 600 "$repo/backend/crm-commercial.php" "$tmp"; mv "$tmp" "$core"; trap - EXIT; fi
if [[ ! -e "$view" ]]; then tmp=$(mktemp "$root/public_html/crm/.comercial-qa.XXXXXXXX.php"); trap 'rm -f "$tmp"' EXIT; install -m 644 "$repo/crm/comercial.php" "$tmp"; mv "$tmp" "$view"; trap - EXIT; fi
cmp -s "$repo/backend/crm-commercial.php" "$core"
cmp -s "$repo/crm/comercial.php" "$view"
echo "QA_VISUAL_LISTA https://salvacionm.site/crm/comercial-qa.php"
