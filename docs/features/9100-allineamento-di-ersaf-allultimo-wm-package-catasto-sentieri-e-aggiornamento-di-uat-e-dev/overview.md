> Ticket: oc:9100
> Stato: chiusa il 2026-12-03 · approvata il 2026-12-03 (il dev ha chiesto di procedere senza domande)

# Allineamento di ersaf all'ultimo wm-package (Catasto Sentieri) e aggiornamento di UAT e DEV

## Cosa cambia

Lo shard ersaf passa all'ultimo `origin/develop` di wm-package, che contiene il dominio Catasto
Sentieri estendibile dagli shard (oc:8539) e i lavori successivi, e accende il Catasto come
forestas. L'UAT, che è la produzione di fatto, viene aggiornato a questo codice e da allora si
aggiorna da solo a ogni merge su `main`. Il DEV, spento dal 23/10/2026 e riacceso il 2026-12-03,
viene rimesso sullo shard sul branch `develop`, con l'immagine PHP corretta per PHP2Shell.

## Perché

Ersaf era rimasto a wm-package `b649e5c7`, 209 commit indietro, e non poteva ricevere né il
Catasto né le correzioni del package. L'UAT girava su due file corretti a mano sul server
(`NovaServiceProvider`, `footer.blade.php` con i marcatori di conflitto committati nel repo), e la
sua tabella `migrations` non corrispondeva alle migration del repo: un `migrate` sarebbe fallito
anche senza aggiornamenti.

## Punto di partenza

- Submodule `wm-package` a `b649e5c7`; `composer.lock` con Laravel 11.41.3, Nova 5.2.1, Pest 3.7.4,
  PHPUnit 11.5.3 bloccato da un security advisory.
- `resources/views/nova/footer.blade.php` con i marcatori di conflitto; `app/Providers/NovaServiceProvider.php`
  con lo scheletro di Nova (gate vuoto, nessun menu), mentre l'UAT aveva una versione corretta a mano il 25/06.
- Sull'UAT la tabella `migrations` registra 57 migration con timestamp `2026_06_25_*`; il repo ne ha
  65 con timestamp `2026_06_22_*`. Mancano sull'UAT le tabelle `taxonomy_themes`, `taxonomy_wheres`,
  `feature_collections`, `tiles` e collegate.
- PHPStan non installato, benché il workflow `phpstan.yml` lo esegua sulle PR.
- DEV (`ersaf.dev.maphub.it`) spento, con un prototipo derivato da osm2cai2 al posto dello shard.

## Requisiti

- <a id="r1"></a>**R1** — Lo shard usa l'ultimo `origin/develop` di wm-package, e tutti gli stub di migration obbligatori del package risultano applicati (`wm-package:publish-missing-migrations --dry-run` senza stub mancanti).
  - Verifica: a mano — agente, 2026-12-03: `wm-package:publish-missing-migrations --dry-run` «tutti gli stub allineati» in locale, su un database da zero e sull'UAT; in CI lo step «Check wm-package stub vs schema DB» di [run-tests.yml](../../../.github/workflows/run-tests.yml)
- <a id="r2"></a>**R2** — Il backoffice Nova funziona con il package nuovo: login, menu e indici di tutte le Resource dello shard e del package rispondono senza errori per un Administrator.
  - Verifica: a mano — agente, 2026-12-03: in locale login Nova e indici di 15 Resource con risposta 200; sull'UAT, per `team@webmapp.it`, gate `viewNova`, permesso `access-nova` e `authorizedToViewAny` delle 15 Resource
- <a id="r3"></a>**R3** — Il Catasto Sentieri è acceso su UAT e DEV come su forestas (`WM_TRAIL_REGISTRY_ENABLED=true`): le sue migration sono pubblicate ed eseguite, le sottoclassi Nova richieste dal package esistono e il menu mostra la sezione `Trail registry`. I dati non fanno parte del ticket.
  - Verifica: a mano — agente, 2026-12-03: su UAT e DEV `wm-package:publish-missing-migrations --with=trail_registry --dry-run` «tutti gli stub allineati», nessuna migration pending; per `team@webmapp.it` le 4 Resource del Catasto autorizzate e la sezione `Trail registry` nel menu; in CI lo step «Check wm-package stub vs schema DB» di [run-tests.yml](../../../.github/workflows/run-tests.yml)
- <a id="r4"></a>**R4** — Il login API con JWT continua a emettere token senza scadenza, come oggi (`JWT_TTL` non impostato).
  - Verifica: a mano — agente, 2026-12-03: in locale un token emesso con `JWT_TTL` nullo non ha `exp` e autentica l'utente; [composer.json](../../../composer.json) › `tymon/jwt-auth`
- <a id="r5"></a>**R5** — Il repo contiene il codice che gira sull'UAT: nessuna modifica locale sul server dopo il deploy.
  - Verifica: a mano — agente, 2026-12-03: sull'UAT `git status` dopo il deploy mostra solo `storage/debugbar/` non tracciata
- <a id="r6"></a>**R6** — L'UAT gira sul codice nuovo con il database migrato, senza perdita di dati, e con un backup del database fatto prima.
  - Verifica: a mano — agente, 2026-12-03: backup in `/root/data/backups/ersaf-pre-oc9100-20261203.dump`, 24 migration eseguite sull'UAT senza errori, dati presenti (1 utente), sito online e Horizon attivo
- <a id="r7"></a>**R7** — Il DEV gira lo shard ersaf dal branch `develop` al posto del prototipo, con PHP ≥ 8.4.27 in ogni container PHP e le porte dei container su `127.0.0.1`.
  - Verifica: a mano — agente, 2026-12-03: `php -v` 8.4.27 in `php-ersafdev` e `horizon-ersafdev`, `php-fpm -tt` con `session.upload_progress.enabled = 0`, nessuna porta su `0.0.0.0`, `/up` e `/nova/login` con risposta 200, Horizon attivo
- <a id="r8"></a>**R8** — I check della PR passano: test e PHPStan.
  - Verifica: a mano — agente, 2026-12-03: check `laravel-tests`, `phpstan` e `php-code-styling` verdi sulla PR #2; [ExampleTest.php](../../../tests/Feature/ExampleTest.php) › `redirects the home page to Nova`

- <a id="r9"></a>**R9** — Il merge su `main` aggiorna l'UAT e il merge su `develop` aggiorna il DEV, senza passi a mano: test, `git pull`, build di `php` e `horizon`, `composer install`, `migrate`, riavvio di Horizon e smoke test di `/up` e `/nova/login`.
  - Verifica: a mano — agente, 2026-12-03: run di `deploy-uat.yml` dal push su `main` (07a097c) e di `deploy-dev.yml` da `workflow_dispatch` su `develop` finiti verdi; [deploy.yml](../../../.github/workflows/deploy.yml)

## Rischi

- **Laravel 11 con advisory aperti:** nessuna versione 11.x corregge tutti gli advisory; si sale
  all'ultima 11 (11.57.2), che ne corregge una parte. Resta aperto: follow-up in [notes.md](notes.md#follow-up).
- **Licenza Nova:** la licenza scarica la 5.7.6 ma non la 5.12.1; il lock resta su 5.7.6. Resta
  aperto: annotato nella [pagina di conoscenza](../../knowledge/9100-allineamento-di-ersaf-allultimo-wm-package-catasto-sentieri-e-aggiornamento-di-uat-e-dev.md).

## Out of scope

- Caricare i dati del Catasto Sentieri (import, `WM_TRAIL_SOURCE_URL_PROPERTY`, `WM_TRAIL_SOURCE_LABEL`): li cura Alessio Piccioli.
- Aggiornare Laravel a 12.

## Moduli toccati

Tutti nel repo ersaf (`git diff --name-only` sul branch):

- puntatore `wm-package`; `composer.json`, `composer.lock`; `pint.json`; `phpstan-baseline.neon`
- `app/Providers/NovaServiceProvider.php`; `app/Nova/TrailApplication.php`, `TrailRegistryAnomaly.php`,
  `TrailRegistryCode.php`, `TrailRegistryInconsistency.php`
- `resources/views/nova/footer.blade.php`; `public/vendor/nova/` (12 file, asset di Nova 5.7.6)
- `database/migrations/2026_12_03_132202_*` (12 migration pubblicate)
- `tests/Feature/ExampleTest.php`; `.github/workflows/run-tests.yml`; `.env-example`, `.env-deploy`, `phpunit.xml`
- `database/migrations/2026_12_03_144025_zz_*` (8 migration del Catasto)
- `.github/workflows/deploy.yml`, `deploy-uat.yml`, `deploy-dev.yml`, `notify-slack.yml`;
  `scripts/deploy.sh`, `scripts/compose-args.sh`; eliminati `.github/workflows/prod-deploy.yml`,
  `scripts/deploy_prod.sh`, `scripts/deploy_dev.sh`
- solo formattazione Pint: `app/Models/User.php`, `app/Nova/Dashboards/Main.php`, `app/Nova/User.php`,
  `bootstrap/providers.php`, `config/auth.php`, `config/jwt.php`, `config/nova.php`,
  `database/factories/UserFactory.php`, `tests/Pest.php`
- documentazione: `docs/features/9100-…/`, `docs/knowledge/9100-….md`, `docs/knowledge/8853-….md`, `CLAUDE.md`
