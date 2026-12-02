#!/bin/sh
set -eu
mkdir -p var
php bin/console cache:clear --no-warmup
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:bootstrap
php bin/console app:accounts
chown -R www-data:www-data var
exec apache2-foreground
