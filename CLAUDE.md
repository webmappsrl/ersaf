# ersaf

Shard wm-package per ERSAF. La produzione di fatto è l'UAT (`ersaf.uat.maphub.it`).

## Regole del repo

- **Il deploy (merge su `main` → UAT, su `develop` → DEV) ricostruisce e ricrea solo `php` e
  `horizon`**: una modifica ai `ports` degli altri servizi dei compose resta manuale via SSH, e la
  verifica di un aggiornamento PHP è sempre `php -v` dentro ogni container PHP. Dettaglio in
  [docs/knowledge/8853-messa-in-sicurezza-php2shell-shard-ersaf.md](docs/knowledge/8853-messa-in-sicurezza-php2shell-shard-ersaf.md).

## Conoscenza

| Argomento | Cosa copre | Pagina |
|---|---|---|
| Immagine PHP dello shard | Pin dell'immagine, pool FPM, porte su localhost, cosa aggiorna il deploy | [docs/knowledge/8853-messa-in-sicurezza-php2shell-shard-ersaf.md](docs/knowledge/8853-messa-in-sicurezza-php2shell-shard-ersaf.md) |
| Aggiornare wm-package | Composer con advisory, Nova e JWT vincolati, Resource del package, Catasto acceso, deploy automatico, migration dell'UAT riconciliate | [docs/knowledge/9100-allineamento-di-ersaf-allultimo-wm-package-catasto-sentieri-e-aggiornamento-di-uat-e-dev.md](docs/knowledge/9100-allineamento-di-ersaf-allultimo-wm-package-catasto-sentieri-e-aggiornamento-di-uat-e-dev.md) |
