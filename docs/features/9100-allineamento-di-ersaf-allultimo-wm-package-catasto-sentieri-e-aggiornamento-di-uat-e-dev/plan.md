> Ticket: oc:9100
> Stato: seguito senza divergenze (scritto durante l'esecuzione, su richiesta del dev di procedere senza domande); Task 6 non fatto, DEV spento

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
- `WM_TRAIL_REGISTRY_ENABLED=false` in `.env-example` e `.env-deploy`.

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

Quando il server è riacceso dalla console Hetzner: snapshot, sostituzione del prototipo con un clone
dello shard sul branch `develop`, `.env` dal `.env-deploy`, build e avvio con `develop.compose.yml`,
`migrate` su database vuoto.
