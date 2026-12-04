# Aggiornare wm-package su ersaf

## Come funziona oggi

- **Il submodule `wm-package` segue `origin/develop` del package** (`2b81228d` al 2026-12-03,
  oc:9100). Dopo lo spostamento serve `composer update wm/wm-package --with-dependencies`, poi
  `php artisan wm-package:publish-missing-migrations` e `migrate`.
- **Composer blocca ogni versione di Laravel** per advisory aperti (composer ≥ 2.9): un `update`
  che coinvolge `laravel/framework` si risolve solo con `--no-blocking`. Ersaf è sull'ultima 11.x
  (11.57.2); gli advisory rimasti si chiudono solo con Laravel ≥ 12.74.
- **Nova è fissato a 5.7.6 dal lock.** wm-package chiama `Resource::defaultAttributes()`, assente in
  Nova 5.2; la licenza del team scarica la 5.7.6 ma non la 5.12.1 (HTTP 402). Un `composer update`
  senza vincolo su Nova prova la versione più recente e fallisce.
- **`tymon/jwt-auth` è vincolato a `~2.2.1`** nel `composer.json`: `JWT_TTL` non è impostato (token
  senza scadenza per le app) e dalla 2.3 `setTTL()` converte `null` in `0`, emettendo token già scaduti.
- **Le Resource Nova del package si registrano a mano** in `NovaServiceProvider::resources()`:
  `Nova::resourcesIn()` ricava le classi da `app_path()` e su `wm-package/src/Nova` non registra nulla.
- **Catasto Sentieri acceso su UAT e DEV** (`WM_TRAIL_REGISTRY_ENABLED=true`, come forestas,
  oc:9100): le sue migration si pubblicano con
  `wm-package:publish-missing-migrations --with=trail_registry`, e con il flag a `false` il comando
  non le propone; anche il controllo degli stub in CI usa `--with=trail_registry`. Esistono le
  sottoclassi in `app/Nova/` (`TrailRegistryAnomaly` estende `TrailRegistryImportAnomaly`, perché la
  classe base è astratta); la sezione di menu `Trail registry` si dichiara solo a dominio acceso.
  La sorgente dei dati (`WM_TRAIL_SOURCE_URL_PROPERTY`, `WM_TRAIL_SOURCE_LABEL`) non è configurata:
  la definisce chi carica i dati.
- **Deploy automatico** (oc:9100): un merge su `main` aggiorna l'UAT (`deploy-uat.yml`), un merge
  su `develop` aggiorna il DEV (`deploy-dev.yml`, solo con la variabile di repo
  `DEPLOY_DEV_ENABLED=true`). Entrambi chiamano `deploy.yml`: `git pull`, submodule, build e
  ricreazione di `php` e `horizon`, `scripts/deploy.sh` (composer, `migrate`, `optimize:clear`,
  `horizon:terminate`), smoke test di `/up` e `/nova/login`. Secret di repo `UAT_SSH_*` e
  `DEV_SSH_*` con una chiave dedicata per server: non ci sono environment di GitHub perché
  crearli richiede i permessi di admin sul repo.
- **Sull'UAT la tabella `migrations` è stata riconciliata il 2026-12-03** con
  [uat-reconcile-migrations.sql](../features/9100-allineamento-di-ersaf-allultimo-wm-package-catasto-sentieri-e-aggiornamento-di-uat-e-dev/uat-reconcile-migrations.sql):
  le migration eseguite il 25/06 con timestamp `2026_06_25_*` corrispondono a quelle del repo con
  timestamp `2026_06_22_*`. Le migration vanno pubblicate in locale e committate, mai sul server.

- **Un server nuovo ha bisogno di due cose che il repo non porta** (DEV, 2026-12-04): `APP_ENV` deve
  essere uno degli ambienti di `config/wm-horizon.php` di wm-package (`production`, `local`,
  `staging`; UAT e DEV usano `staging`), altrimenti Horizon parte senza supervisor e nessun job
  viene eseguito; il bucket `wmfe` di MinIO va creato a mano, altrimenti nessun media si carica, e
  va aperto in lettura con `mc anonymous set download`, altrimenti i file serviti da `/wmfe/`
  (media, `icons.json`) rispondono 403. Mai `public`: Apache inoltra a MinIO anche `PUT` e
  `DELETE`, e `public` li accetta da chiunque. La verifica è `php artisan horizon:supervisors` nel container `horizon`, non
  `horizon:status`.

## Perché così

- **Laravel all'ultima 11.x invece di 12** (oc:9100): migliora la sicurezza senza cambiare major
  sulla produzione; Laravel 12 è un lavoro a parte.
- **Riconciliazione della tabella `migrations` invece di `migrate:fresh`** (oc:9100): conserva
  ruoli, permessi e utenti; provata su una copia del database dell'UAT con schema e vincoli identici
  a un database costruito da zero.
- **Vincolo su `tymon/jwt-auth` invece di impostare `JWT_TTL`** (oc:9100): non cambia il
  comportamento delle app per aggirare un bug di libreria.
- **Catasto acceso su UAT e DEV** (oc:9100): deciso nello scrum del 2026-12-03 (Giuseppe Bonfanti,
  Alessio Piccioli) e dal dev, per allineare ersaf a forestas; i dati li carica Alessio.

## Come ci siamo arrivati

- **Catasto preparato ma spento** (oc:9100, superata il giorno stesso): mancava una decisione
  sulla fonte dei dati, poi presa nello scrum del 2026-12-03.
- **`prod-deploy.yml`** (prima di oc:9100, superata): non ha mai girato con successo (nessuna
  variabile `HOSTPROD`); ogni aggiornamento dell'UAT era a mano via SSH.
- **Migration pubblicate direttamente sull'UAT** (25/06/2026, prima di oc:9100, superata): hanno
  prodotto nomi diversi da quelli committati e un `migrate` impossibile sul server.
- **Correzioni a mano sull'UAT** di `NovaServiceProvider.php` e `footer.blade.php` (25/06/2026,
  superata da oc:9100): il repo aveva i marcatori di conflitto nel footer e il server girava codice
  che non esisteva su GitHub.
