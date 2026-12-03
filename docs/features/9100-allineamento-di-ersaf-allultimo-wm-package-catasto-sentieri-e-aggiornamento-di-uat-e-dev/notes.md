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

## Divergenze dal piano, task per task

Nessuna: il piano è stato scritto durante l'esecuzione e descrive quanto fatto.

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

## Decisioni

### 2026-12-03 — Catasto preparato ma spento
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

## Follow-up

- Laravel ≥ 12.74 su ersaf: gli advisory rimasti non hanno correzione nella serie 11.
- wm-package: dichiarare `laravel/nova: ^5.7` e correggere l'howto del Catasto su `TrailRegistryAnomaly`.
- wm-package: lo stub `create_users_table` chiama `float('balance', 0, 0)` con tre argomenti.
- Accendere il Catasto Sentieri su ersaf, quando ci saranno i dati.
- Rimettere il DEV sullo shard quando viene riacceso ([R7](overview.md#r7)).
- Sull'UAT `APP_DEBUG=true` con `APP_ENV=staging`, ma è la produzione di fatto: le pagine di
  errore mostrano dettagli interni.
- Sull'UAT `composer install` installa anche le dipendenze di sviluppo, come prima di oc:9100.
