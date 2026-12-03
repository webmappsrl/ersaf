#!/bin/bash
# Deploy di UAT (e di DEV, quando sarà riacceso), dentro il container PHP dello shard.
# Lo lancia .github/workflows/deploy.yml dopo `git pull` e `git submodule update`
# sull'host; si può lanciare anche a mano: docker exec php-<APP_NAME> bash scripts/deploy.sh
# I submodule li aggiorna l'host: qui si gira come www-data e le cartelle in .git/modules
# sono di root (oc:9100, come su forestas).
set -e

echo "Deployment started ..."

(php artisan down --retry=60) || true

# Se uno dei passi fallisce, il sito non deve restare in manutenzione.
trap 'php artisan up || true' EXIT

# Composer 2.10+ blocca i pacchetti con security advisory, e oggi ogni versione di
# laravel/framework ne ha: senza questa variabile l'install dal lock si può fermare
# (docs/knowledge/9100-…).
COMPOSER_NO_SECURITY_BLOCKING=1 composer install --no-interaction --prefer-dist --optimize-autoloader

# --force perché in UAT migrate senza --force chiede conferma.
php artisan migrate --force

php artisan optimize:clear

# I worker di Horizon hanno il codice vecchio in memoria: terminati, il supervisore
# del container li riavvia con quello nuovo.
php artisan horizon:terminate

echo "Deployment finished!"
