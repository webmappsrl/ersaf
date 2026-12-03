> Ticket: oc:9100
> Stato: approvata il 2026-12-03 (il dev ha chiesto di procedere senza domande)

# Allineamento di ersaf all'ultimo wm-package (Catasto Sentieri) e aggiornamento di UAT e DEV

## Cosa cambia

Lo shard ersaf passa all'ultimo `origin/develop` di wm-package, che contiene il dominio Catasto
Sentieri estendibile dagli shard (oc:8539) e i lavori successivi. Lo shard viene preparato al
Catasto ma non lo accende. L'UAT, che è la produzione di fatto, viene aggiornato a questo codice.
Il DEV, spento dal 23/10/2026, viene rimesso sullo shard quando si riaccende.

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
- <a id="r2"></a>**R2** — Il backoffice Nova funziona con il package nuovo: login, menu e indici di tutte le Resource dello shard e del package rispondono senza errori per un Administrator.
- <a id="r3"></a>**R3** — Lo shard è pronto per il Catasto Sentieri ma il dominio resta spento: le sottoclassi Nova richieste dal package esistono, a dominio spento le loro Resource non sono accessibili e il menu non mostra la sezione.
- <a id="r4"></a>**R4** — Il login API con JWT continua a emettere token senza scadenza, come oggi (`JWT_TTL` non impostato).
- <a id="r5"></a>**R5** — Il repo contiene il codice che gira sull'UAT: nessuna modifica locale sul server dopo il deploy.
- <a id="r6"></a>**R6** — L'UAT gira sul codice nuovo con il database migrato, senza perdita di dati, e con un backup del database fatto prima.
- <a id="r7"></a>**R7** — Il DEV, una volta riacceso, gira lo shard ersaf aggiornato al posto del prototipo.
- <a id="r8"></a>**R8** — I check della PR passano: test e PHPStan.

## Rischi

- **Migration sull'UAT fuori sincrono:** mitigato con una riconciliazione della tabella `migrations`
  (solo le migration il cui effetto è già presente, con lo stesso nome a meno del timestamp), provata
  su una copia del database dell'UAT e verificata confrontando schema e vincoli con un database
  costruito da zero. Backup prima di toccare l'UAT.
- **Laravel 11 con advisory aperti:** nessuna versione 11.x corregge tutti gli advisory; si sale
  all'ultima 11 (11.57.2), che ne corregge una parte. Il passaggio a Laravel ≥ 12.74 resta un follow-up.
- **Licenza Nova:** la licenza scarica la 5.7.6 ma non la 5.12.1; il lock resta su 5.7.6.

## Out of scope

- Accendere il Catasto Sentieri su ersaf (dati, import, configurazione per shard).
- Aggiornare Laravel a 12.

## Moduli toccati

Previsti, tutti nel repo ersaf: puntatore `wm-package`, `composer.json`, `composer.lock`,
`app/Providers/NovaServiceProvider.php`, `app/Nova/`, `resources/views/nova/footer.blade.php`,
`database/migrations/`, `phpstan-baseline.neon`, `tests/Feature/ExampleTest.php`, `.env-example`,
`.env-deploy`, `public/vendor/nova/`.
