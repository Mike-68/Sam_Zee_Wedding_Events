#!/bin/sh
set -eu

if [ "${SAM_ZEE_AUTO_MIGRATE:-0}" = "1" ]; then
  php migrations/upgrade_admin_content.php
fi

exec "$@"
