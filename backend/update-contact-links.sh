#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
php -l update-contact-email.php
php -l update-facebook-link.php
php update-contact-email.php
php update-facebook-link.php
