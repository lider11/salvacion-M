#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../../.."
# checkout: <dominio>/private/sm-crm/backend
root="$PWD"
repo="$root/private/sm-crm"
php -l "$repo/backend/crm-install.php"
php -l "$repo/backend/crm-core.php"
php -l "$repo/crm/index.php"
php "$repo/tests/crm-smoke.php"
read -rsp 'Nueva clave CRM (16 a 64 caracteres): ' SM_CRM_PASSWORD
echo
export SM_CRM_PASSWORD
trap 'unset SM_CRM_PASSWORD' EXIT
php "$repo/backend/crm-install.php" --upgrade-qa "$root" "$root/private/respaldo-github-v2-20261225-192848/intake-v2.php"
