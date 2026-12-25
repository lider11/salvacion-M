#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
php -l crm-reset-password.php
read -rsp 'Nueva clave CRM (16 a 64 caracteres): ' SM_CRM_PASSWORD
echo
read -rsp 'Confirma nueva clave: ' CONFIRM
echo
if [[ "$SM_CRM_PASSWORD" != "$CONFIRM" ]]; then echo 'STOP: claves no coinciden'; exit 1; fi
unset CONFIRM
export SM_CRM_PASSWORD
trap 'unset SM_CRM_PASSWORD' EXIT
php crm-reset-password.php
