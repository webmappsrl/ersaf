> Ticket: oc:9100
> Overview approvata il 2026-12-03 · impronta `d99c57923dcef0ada2767b9303e777ea3de104f7`

# Notes — Allineamento di ersaf all'ultimo wm-package e aggiornamento di UAT e DEV

## Modifiche ai requisiti

### 2026-12-03 — Il DEV non si può rimettere sullo shard in questo giro
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** non fatto
- **Decide:** dev (il server è spento dal 23/10/2026 e si riaccende solo dalla console Hetzner)
- **Perché:** la porta 22 di `ersaf.dev.maphub.it` (49.13.142.17) non risponde; la procedura è nel
  Task 6 di [plan.md](plan.md) e va eseguita quando il server è acceso.

### 2026-12-03 — Il Catasto si accende su UAT e DEV
- **Requisito:** [R3](overview.md#r3)
- **Effetto:** modificato
- **Testo nuovo:**
  > Il Catasto Sentieri è acceso su UAT e DEV come su forestas (`WM_TRAIL_REGISTRY_ENABLED=true`): le sue migration sono pubblicate ed eseguite, le sottoclassi Nova richieste dal package esistono e il menu mostra la sezione `Trail registry`. I dati non fanno parte del ticket.
- **Decide:** Giuseppe Bonfanti e Alessio Piccioli nello scrum del 2026-12-03 delle 11:00 (Giuseppe:
  «è un dominio opzionale […] se lo metti a true e lanci le migrazioni ti fa mettere tutte le
  migrazioni del catastro»; Alessio: «a parte i dati che quelli li metto a posto io»); il dev ha
  scelto UAT e DEV, «come su forestas»
- **Perché:** da «preparato e spento» ad «acceso». Alessio deve caricare i dati e mostrarli al cliente; forestas ha il dominio acceso su
  entrambi gli ambienti.

### 2026-12-03 — Il DEV si rimette sullo shard in questo ticket
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** modificato
- **Testo nuovo:**
  > Il DEV gira lo shard ersaf dal branch `develop` al posto del prototipo, con PHP ≥ 8.4.27 in ogni container PHP e le porte dei container su `127.0.0.1`.
- **Decide:** dev (ha riacceso il server il 2026-12-03 e ha chiesto di collegarlo a `develop`)
- **Perché:** il DEV va collegato a `develop` e portato a PHP ≥ 8.4.27. Sul DEV girava ancora PHP 8.4.7 (vulnerabile, oc:8853); il dev ha detto che i
  contenuti del prototipo si possono perdere.

### 2026-12-03 — Il DEV è sullo shard
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** fatto
- **Decide:** dev (il server è stato riacceso dal dev il 2026-12-03)
- **Perché:** la voce [precedente](#2026-12-03--il-dev-non-si-può-rimettere-sullo-shard-in-questo-giro)
  lo dava per non fatto perché il server era spento.

### 2026-12-03 — Deploy automatico di UAT e DEV
- **Requisito:** [R9](overview.md#r9)
- **Effetto:** aggiunto
- **Testo nuovo:**
  > Il merge su `main` aggiorna l'UAT e il merge su `develop` aggiorna il DEV, senza passi a mano: test, `git pull`, build di `php` e `horizon`, `composer install`, `migrate`, riavvio di Horizon e smoke test di `/up` e `/nova/login`.
- **Decide:** dev («il UAT deve essere come in forestas collegato al main del repository e deve
  esserci la CI che aggiorna»)
- **Perché:** `prod-deploy.yml` non aveva mai girato con successo; ogni aggiornamento dell'UAT era a
  mano via SSH.

## Divergenze dal piano, task per task

Il piano è stato scritto durante l'esecuzione e descrive quanto fatto, tranne:

- **Task 6:** il `.env` del DEV viene da quello dell'UAT invece che dal `.env-deploy`, perché quello
  dell'UAT gira già con lo shard (porte, MinIO, Elasticsearch); i segreti locali sono stati
  rigenerati. Utenti e ruoli copiati dall'UAT, per poter entrare in Nova.

## Bug trovati

- **2026-12-03 — Marcatori di conflitto committati** in `resources/views/nova/footer.blade.php`
  (commit `f5f051a`): sull'UAT il file era stato corretto a mano il 25/06 e mai committato, come
  `NovaServiceProvider.php`. Riportati nel repo.
- **2026-12-03 — Migration dell'UAT fuori sincrono:** il 25/06 sull'UAT sono state pubblicate ed
  eseguite migration con timestamp `2026_06_25_*`, mentre nel repo ne è stato committato un altro set
  (`2026_06_22_*`). 50 migration del repo risultavano «pending» ma con l'effetto già presente; 12 non
  erano mai state eseguite. Riconciliazione in [uat-reconcile-migrations.sql](uat-reconcile-migrations.sql).
- **2026-12-03 — `Nova::resourcesIn(base_path('wm-package/src/Nova'))` non registra nulla:** Nova
  ricava il nome della classe da `app_path()`. Con Nova 5.7.6 le Resource del package rispondevano
  404; ora sono elencate in `Nova::resources([...])`.
- **2026-12-03 — Howto del package incompleto:** `docs/howto/attivare-catasto-sentieri.md` di
  wm-package dice che le sottoclassi Nova possono essere vuote, ma `TrailRegistryAnomaly` del package
  è astratta (`noticeBody()`): la sottoclasse dello shard deve estendere `TrailRegistryImportAnomaly`,
  come fa forestas. Una sottoclasse vuota manda in errore fatale tutto Nova.
- **2026-12-03 — wm-package richiede Nova ≥ 5.7 senza dichiararlo:** chiama
  `Resource::defaultAttributes()`, che in Nova 5.2.1 non esiste, ma il `composer.json` del package
  dichiara `laravel/nova: ^5.0`.
- **2026-12-03 — `tymon/jwt-auth` 2.3.x rompe `JWT_TTL` nullo:** `Claims\Factory::setTTL()` fa
  `(int) $ttl`, quindi `getTTL() === null` non è mai vero e ogni token nasce con `exp = adesso`, già
  scaduto. Con la 2.2.1 il token non ha `exp`, come prima.
- **2026-12-03 — `ExampleTest` falliva già:** `/` reindirizza a `/nova` dal commit iniziale.
- **2026-12-03 — CI mai verde su ersaf:** il repo non aveva i secret `NOVA_USERNAME` e
  `NOVA_PASSWORD` (aggiunti dal dev il 2026-12-03); `run-tests.yml` passava `${DB_USERNAME}`
  letterale al container Postgres (nei `services` le variabili shell non si sostituiscono);
  `php-code-styling` usa Pint 1.32.3 mentre il repo aveva la 1.20.
- **2026-12-03 — Pint sulle migration pubblicate rompe il controllo degli stub:** il controllo di
  wm-package riconosce una migration pubblicata dal suo testo; riformattata, su un database da zero
  `create_apps_table` risultava da pubblicare. Ripristinate e escluse con `pint.json`, come su forestas.
- **2026-12-03 — Sull'UAT `git submodule update` si fermava** per «dubious ownership» di
  `wm-osmfeatures`: aggiunti i due submodule a `safe.directory` nella configurazione git di root.

- **2026-12-03 — Sul DEV il clone dello shard non era scrivibile dal container:** PHP gira come
  `www-data` (uid 33), il clone era di root; come sull'UAT, il repo è di `www-data` (tranne
  `docker/volumes/`) e i suoi percorsi sono in `safe.directory` di root.
- **2026-12-03 — Sul DEV Composer non scaricava Nova** (HTTP 403): mancava `auth.json`, che non è
  nel repo; copiato dall'UAT senza leggerlo.
- **2026-12-04 — Sul DEV Horizon non eseguiva nessun job:** il `.env` aveva `APP_ENV=develop`,
  ripreso dal prototipo, ma `config/wm-horizon.php` di wm-package dichiara i supervisor solo per
  `production`, `local` e `staging`. `horizon:status` diceva comunque «running», mentre
  `horizon:supervisors` non ne mostrava nessuno. Ora `APP_ENV=staging`, come sull'UAT. Trovato
  provando la creazione di un EcTrack da un'istanza.
- **2026-12-04 — Sul DEV mancava il bucket `wmfe` di MinIO:** il volume di MinIO era nuovo, e ogni
  caricamento di media falliva con `Disk named wmfe cannot be accessed`. Creato con lettura
  anonima (policy `download` di MinIO).
- **2026-12-04 — Il bucket `wmfe` dell'UAT era privato** da quando è stato creato, il 25/06/2026:
  ogni file servito da `/wmfe/`, compreso `ersafuat/json/icons.json` letto dal frontend,
  rispondeva 403. Ora ha la policy `download` su UAT e DEV: lettura anonima (200), scrittura
  anonima rifiutata (403). Non `public`: Apache inoltra a MinIO ogni metodo su `/wmfe/`, e `public`
  permetterebbe a chiunque di caricare e cancellare file. Segnalato dal dev.

## Decisioni

### 2026-12-03 — Catasto preparato ma spento (superata, vedi sotto)
- Il package lo lascia spento di default; accenderlo richiede scelte di prodotto (fonte dei codici
  storici, `source_url_property`, `source_label`, import e normalize) e ersaf non ha dati del catasto.
- **Scartato:** accenderlo in questo ticket e pubblicare le migration `trail_registry`: sarebbe un
  dominio vuoto in produzione senza una decisione su da dove arrivano i dati.

### 2026-12-03 — Laravel all'ultima 11.x con `--no-blocking`
- Composer 2.11 esclude ogni versione di `laravel/framework` per advisory aperti; senza
  `--no-blocking` nessun aggiornamento si risolve. 11.41.3 → 11.57.2 chiude gli advisory corretti
  nella serie 11 (TokenGuard, file validation); gli altri richiedono ≥ 12.74.
- **Scartato:** Laravel 12 in questo ticket (cambio di major sulla produzione, fuori dalla richiesta);
  `policy.advisories.ignore` nel `composer.json` (lo renderebbe permanente).

### 2026-12-03 — Nova fissato a 5.7.6
- La licenza scarica la 5.7.6 (quella di forestas) e non la 5.12.1 (HTTP 402). Il vincolo resta
  `^5.0` nel `composer.json`: è il lock a fissare la versione.

### 2026-12-03 — `tymon/jwt-auth` vincolato a `~2.2.1`
- **Scartato:** impostare `JWT_TTL` sui server: cambierebbe il comportamento delle app (token che
  scadono) per aggirare un bug di libreria.

### 2026-12-03 — Riconciliazione delle migration invece di `migrate:fresh` sull'UAT
- Il database dell'UAT è quasi vuoto (0 tracce, 0 app, 1 utente) ma ha ruoli e permessi.
- **Scartato:** `migrate:fresh` e ricreazione dell'utente: perde dati senza necessità.

### 2026-12-03 — PHPStan installato come negli altri shard
- Il workflow `phpstan.yml` gira su ogni PR che tocca file `.php` ma lo strumento non era installato.
  Baseline rigenerata: le tre voci nuove sono stub pubblicati dal package o debito già esistente.

### 2026-12-03 — UAT aggiornato dal branch della PR, prima del merge
- Per verificare sull'UAT e chiudere i documenti nello stesso branch, con un solo merge del ticket.
  Dopo il merge l'UAT torna su `main`, con lo stesso codice.
- Modifiche locali dell'UAT salvate in `/root/data/backups/oc9100/uat-local-mods-20261203.patch`,
  backup del database in `/root/data/backups/ersaf-pre-oc9100-20261203.dump`.

### 2026-12-03 — Catasto acceso, sorgente dei dati non configurata
- `WM_TRAIL_REGISTRY_ENABLED=true` in `.env-example`, `.env-deploy` e `phpunit.xml`; 8 migration
  `2026_12_03_144025_zz_*` pubblicate con `--with=trail_registry`, provate su una copia del database
  dell'UAT (tutte eseguite, utenti e ruoli intatti). Il controllo degli stub in CI usa
  `--with=trail_registry`, come forestas.
- **Scartato:** copiare `WM_TRAIL_SOURCE_URL_PROPERTY` e `WM_TRAIL_SOURCE_LABEL` da forestas: lì
  valgono `forestas.url` e `Drupal`, su ersaf dipendono dai dati che carica Alessio.

### 2026-12-03 — Deploy con i secret di repo e una chiave dedicata
- `deploy.yml` riusabile chiamato da `deploy-uat.yml` (push su `main`) e `deploy-dev.yml` (push su
  `develop`), come su forestas. Il deploy ricostruisce e ricrea solo `php` e `horizon`.
- **Scartato:** gli environment di GitHub come su forestas: crearli richiede i permessi di admin sul
  repo (HTTP 403). I secret sono di repo con prefisso `UAT_` e `DEV_`.
- Chiave ed25519 dedicata per ogni server, aggiunta agli `authorized_keys` di root; la chiave
  privata vive solo nei secret.
- `deploy-dev.yml` gira solo con la variabile di repo `DEPLOY_DEV_ENABLED=true`; Slack solo con
  `SLACK_NOTIFICATIONS_ENABLED=true`.
- Eliminati `prod-deploy.yml`, `scripts/deploy_prod.sh` e `scripts/deploy_dev.sh`.

### 2026-12-03 — DEV ricostruito da zero, con utenti e ruoli dell'UAT
- Il prototipo è spostato in `/root/data/backups/oc9100-dev/ersaf-prototype` (con il suo database,
  4,5 GB); prove PHP2Shell, dump e bundle in `/root/data/backups/oc9100-dev/`. Esito della verifica:
  9 file di sessione vuoti in `/tmp` del container FPM (21–23/10/2026), nessun processo o cron
  estraneo, come sull'UAT.
- `.env` dal `.env` dell'UAT con `APP_NAME=ersafdev`, URL del DEV, `DOCKER_KIBANA_PORT=5601`;
  `APP_KEY`, `JWT_SECRET`, `DB_PASSWORD` ed `ELASTICSEARCH_PASSWORD` nuove.
- Database vuoto con `migrate`; poi utenti, ruoli e permessi copiati dall'UAT (1 utente,
  `team@webmapp.it`), così in Nova si entra con le stesse credenziali.
- **Scartato:** tenere i contenuti del prototipo: il dev ha detto che si possono perdere.

## Follow-up

- Laravel ≥ 12.74 su ersaf: gli advisory rimasti non hanno correzione nella serie 11.
- wm-package: dichiarare `laravel/nova: ^5.7` e correggere l'howto del Catasto su `TrailRegistryAnomaly`.
- wm-package: lo stub `create_users_table` chiama `float('balance', 0, 0)` con tre argomenti.
- Catasto: `WM_TRAIL_SOURCE_URL_PROPERTY` e `WM_TRAIL_SOURCE_LABEL` sui server quando Alessio avrà definito la fonte dei dati.
- Sull'UAT `APP_DEBUG=true` con `APP_ENV=staging`, ma è la produzione di fatto: le pagine di
  errore mostrano dettagli interni.
- Sull'UAT `composer install` installa anche le dipendenze di sviluppo, come prima di oc:9100.
- Sul DEV `git pull` da GitHub usa la chiave SSH di root, che GitHub riconosce come l'utente
  personale `piccioli`: andrebbe sostituita con una deploy key del repo.
- Sul DEV, quando non serve più, cancellare `/root/data/backups/oc9100-dev/` (prototipo, prove e
  immagini `ersafdev-*:pre-oc9100`).
