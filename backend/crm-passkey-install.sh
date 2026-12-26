#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../../.."
root="$PWD"; repo="$root/private/sm-crm"; lib="$root/private/passkeys-php"
if [[ ! -d "$lib" ]]; then git clone --depth 1 --branch v2.0.1 https://github.com/report-uri/passkeys-php.git "$lib"; fi
[[ "$(git -C "$lib" rev-parse HEAD)" == f8cddbfe00f9ecff1eebeb6bcae18b111f6bc468 ]] || { echo 'STOP: version de biblioteca distinta'; exit 1; }
[[ -z "$(git -C "$lib" status --porcelain --untracked-files=all)" ]] || { echo 'STOP: biblioteca modificada'; exit 1; }
php -l "$repo/backend/crm-passkey.php"
php -l "$repo/backend/crm-passkey-enroll.php"
php -l "$repo/crm/index.php"
php "$repo/tests/crm-passkey-smoke.php" "$lib/src/WebAuthn.php"
# Validate deployed source before altering the public entry point.
src="$repo/crm/index.php"; dest="$root/public_html/crm/index.php"
if ! cmp -s "$src" "$dest"; then
 actual=$(git -C "$repo" hash-object --no-filters "$dest")
 [[ "$actual" == 2de5ececd915ec540d12a677b79b8ca9a95f8922 ]] || { echo "STOP: index activo distinto ($actual)"; exit 1; }
fi
for pair in 'backend/crm-passkey.php' 'crm/passkey.js'; do
 if [[ "$pair" == backend/* ]]; then target="$root/$pair"; else target="$root/public_html/$pair"; fi
 if [[ -e "$target" ]] && ! cmp -s "$repo/$pair" "$target"; then echo "STOP: componente existente distinto: $pair"; exit 1; fi
done
# Add private backend and JS, then replace only the authenticated CRM entry.
install -m 600 "$repo/backend/crm-passkey.php" "$root/backend/crm-passkey.php"
install -m 644 "$repo/crm/passkey.js" "$root/public_html/crm/passkey.js"
if ! cmp -s "$src" "$dest"; then
 backup=$(mktemp "$root/private/crm-index-pre-passkey.XXXXXXXX.php"); chmod 600 "$backup"; cp "$dest" "$backup"
 tmp=$(mktemp "$root/public_html/crm/.index-passkey.XXXXXXXX.php")
 trap 'rm -f "$tmp"' EXIT
 cat "$src" > "$tmp"; chmod 644 "$tmp"; php -l "$tmp"; mv "$tmp" "$dest"
fi
cmp -s "$src" "$dest"
php "$repo/backend/crm-passkey-enroll.php"
