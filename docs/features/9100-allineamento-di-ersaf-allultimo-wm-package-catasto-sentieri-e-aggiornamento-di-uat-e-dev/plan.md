> Ticket: oc:9100
> Stato: seguito con divergenze minori (scritto durante l'esecuzione, su richiesta del dev di procedere senza domande); Task 7 e 8 aggiunti il 2026-12-03; ⚠️ Task 6: vedi sotto

# Piano — Allineamento di ersaf all'ultimo wm-package e aggiornamento di UAT e DEV

Repo: ersaf. Commit con scope `oc:9100`.

## Task 1 — Package e dipendenze ([R1](overview.md#r1))

- `wm-package` a `origin/develop` (`2b81228d`).
- `composer update wm/wm-package 'pestphp/*' phpunit/phpunit nunomaduro/collision laravel/framework --with-dependencies --no-blocking`
  (tutte le versioni di Laravel hanno advisory aperti: senza `--no-blocking` composer non risolve).
- Nova a 5.7.6 (`--with laravel/nova:5.7.6`), perché il package chiama `Resource::defaultAttributes()`.
- `tymon/jwt-auth` vincolato a `~2.2.1` ([R4](overview.md#r4)).

## Task 2 — Migration ([R1](overview.md#r1))

- `php artisan wm-package:publish-missing-migrations`, poi `migrate` in locale.

## Task 3 — Nova ([R2](overview.md#r2), [R3](overview.md#r3), [R5](overview.md#r5))

- Copiare nel repo `NovaServiceProvider.php` e `footer.blade.php` dall'UAT.
- Registrare le Resource del package con `Nova::resources([...])`.
- Menu: `Tile`, `FeatureCollection`, `TaxonomyTerm` e `TaxonomyTermsMenu`; sezione `Trail registry` solo a dominio acceso.
- Sottoclassi `App\Nova\TrailRegistryCode`, `TrailApplication`, `TrailRegistryAnomaly`, `TrailRegistryInconsistency`.
- `WM_TRAIL_REGISTRY_ENABLED=false` in `.env-example` e `.env-deploy` (poi `true`, Task 7).

## Task 4 — Check della PR ([R8](overview.md#r8))

- PHPStan come negli altri shard (larastan 3, phpstan 2.1), baseline rigenerata.
- `ExampleTest`: `/` reindirizza a `/nova`.

## Task 5 — UAT ([R5](overview.md#r5), [R6](overview.md#r6))

1. Backup: `pg_dump -Fc` in `/root/data/backups/ersaf-pre-oc9100-20261203.dump`.
2. Prova su copia locale: riconciliazione ([uat-reconcile-migrations.sql](uat-reconcile-migrations.sql)), `migrate`, confronto di schema e vincoli.
3. Dopo il merge: sul server scartare le due modifiche locali (ora nel repo), `git pull`, `git submodule update`,
   `composer install --no-dev`, riconciliazione, `migrate --force`, `optimize`, restart di `php` e `horizon`.
4. Verifica: login Nova, indici, log senza errori, `php -v`.

## Task 6 — DEV ([R7](overview.md#r7))

Il server è stato riacceso dal dev il 2026-12-03.

1. Copia delle prove per PHP2Shell (howto di wm-package): `docker commit` dei container PHP, log di
   Apache, dump del database, bundle del prototipo, in `/root/data/backups/oc9100-dev/`.
2. Fermare lo stack del prototipo; spostare la cartella del prototipo; clone dello shard sul branch
   `develop` con i submodule.
3. `.env` dal `.env-deploy`, con `APP_NAME=ersafdev` e le porte che usa il vhost Apache del server
   (`DOCKER_PHP_PORT=9108`, Kibana `5601`, MinIO `9002`/`9003`); `APP_KEY` nuova.
4. Database vuoto; build `--pull` e avvio con `develop.compose.yml`; `deploy.sh` (composer, `migrate`).
5. Verifica: `php -v` in `php-ersafdev` e `horizon-ersafdev` ≥ 8.4.27, porte su `127.0.0.1`,
   `/up` e `/nova/login` con risposta 200.

⚠️ Il `.env` è venuto da quello dell'UAT invece che dal `.env-deploy`, e utenti e ruoli sono stati
copiati dall'UAT: [notes.md](notes.md#2026-12-03--dev-ricostruito-da-zero-con-utenti-e-ruoli-delluat).

## Task 7 — Catasto acceso ([R3](overview.md#r3))

- `WM_TRAIL_REGISTRY_ENABLED=true` in `.env-example`, `.env-deploy`, `phpunit.xml` e nel `.env` di
  UAT e DEV.
- `php artisan wm-package:publish-missing-migrations --with=trail_registry`, `migrate` in locale e
  prova su una copia del database dell'UAT.
- `run-tests.yml`: controllo degli stub con `--with=trail_registry`.

## Task 8 — Deploy automatico ([R9](overview.md#r9))

- `deploy.yml`, `deploy-uat.yml`, `deploy-dev.yml`, `notify-slack.yml`, `scripts/deploy.sh`,
  `scripts/compose-args.sh` da forestas.
- Chiave di deploy dedicata negli `authorized_keys` dei server; secret `UAT_SSH_*` e `DEV_SSH_*`;
  variabile `DEPLOY_DEV_ENABLED=true`.
- Verifica: il primo run di `deploy-uat.yml` dopo il merge su `main` e di `deploy-dev.yml` dopo il
  merge su `develop` finiscono verdi.
