#!/bin/sh
# I used AI explanations and suggestions to help with this part: stage the public CA for Apache's unprivileged PHP workers.
set -eu
certificate_source="${DB_SSLROOTCERT:-/etc/secrets/supabase-ca.crt}"
certificate_target=/var/www/estelley/storage/supabase-ca.crt
if [ ! -r "$certificate_source" ]; then
    echo '[Estelley] Startup failed: configured CA file is missing or unreadable.' >&2
    exit 1
fi
cp "$certificate_source" "$certificate_target"
chown www-data:www-data "$certificate_target"
chmod 600 "$certificate_target"
export DB_SSLROOTCERT="$certificate_target"
export PGSSLROOTCERT="$certificate_target"
if ! php -r 'exit(openssl_x509_read(file_get_contents(getenv("PGSSLROOTCERT"))) === false ? 1 : 0);' 2>/dev/null; then
    echo '[Estelley] Startup failed: configured CA file is not a valid certificate.' >&2
    exit 1
fi
echo '[Estelley] Database CA staged for PHP workers; certificate verification remains enabled.' >&2
exec apache2-foreground
