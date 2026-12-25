#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../../.."
root="$PWD"
repo="$root/private/sm-crm"
dest="$root/public_html/crm/index.php"
src="$repo/crm/index.php"
php -l "$src"
if cmp -s "$src" "$dest"; then echo CRM_NAVEGADOR_YA_ACTUALIZADO; exit 0; fi
# Only update the exact previously validated V3 file.
if ! cmp -s "$dest" <(git -C "$repo" show 7af90dd6d1c865d68bf23f181f29687b92c89480:crm/index.php); then echo 'STOP: archivo activo no coincide; no sobrescribir'; exit 1; fi
backup="$(mktemp "$root/private/crm-index-pre-browser.XXXXXXXX.php")"
chmod 600 "$backup"
cp "$dest" "$backup"
tmp="$(mktemp "$root/public_html/crm/.index.XXXXXXXX.php")"
trap 'rm -f "$tmp"' EXIT
cat "$src" > "$tmp"
chmod 644 "$tmp"
php -l "$tmp"
mv "$tmp" "$dest"
cmp -s "$src" "$dest"
echo CRM_NAVEGADOR_CORREGIDO
