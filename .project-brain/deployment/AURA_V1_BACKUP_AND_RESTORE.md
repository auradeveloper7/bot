# Aura V1 — Backup and Restore

Operational guide for PostgreSQL and private file storage. No application code changes required.

---

## 1. What to back up

| Asset | Path / scope | Priority |
|-------|--------------|----------|
| PostgreSQL database | All application tables | **Critical** |
| Private files | `storage/app/private/` (digital products, receipts) | **Critical** |
| Environment | `.env` (secrets store separately — vault, not git) | **Critical** |
| Public uploads | `storage/app/public/` (logos) | High |
| Redis | Session/cache/queue — **ephemeral**; do not rely on Redis backup for durability | Low |
| Built assets | `public/build/` | Medium — reproducible via `npm run build` |

---

## 2. PostgreSQL backup

### Manual dump (recommended baseline)

```bash
pg_dump -h <host> -U <user> -Fc -f aura_$(date +%Y%m%d_%H%M%S).dump <database>
```

### Docker Compose

```bash
docker compose -f docker-compose.prod.yml exec postgres \
  pg_dump -U aura -Fc aura > aura_backup.dump
```

### Schedule

- **Full backup:** daily (off-peak)
- **Retention:** 7 daily, 4 weekly (adjust per policy)
- **Storage:** encrypted object storage or separate backup server
- **Test restore:** monthly to staging

### Pre-migration snapshot

Always take a backup immediately before `php artisan migrate --force` on production.

---

## 3. Filesystem backup

```bash
tar -czf storage_private_$(date +%Y%m%d).tar.gz -C storage/app private
tar -czf storage_public_$(date +%Y%m%d).tar.gz -C storage/app public
```

Docker volume `storage` in `docker-compose.prod.yml` should be included in volume snapshots or rsync.

**Permissions after restore:** `chown -R www-data:www-data storage bootstrap/cache`

---

## 4. Restore procedure

### PostgreSQL restore

1. Stop queue worker and web traffic (maintenance mode: `php artisan down`)
2. Restore database:

```bash
pg_restore -h <host> -U <user> -d <database> --clean --if-exists aura_backup.dump
```

3. Run `php artisan migrate --force` if schema drift expected
4. `php artisan config:cache`
5. `php artisan up`

### Filesystem restore

1. Maintenance mode on
2. Extract archives to `storage/app/`
3. Fix ownership permissions
4. Verify sample digital file download and receipt access
5. Maintenance mode off

---

## 5. Disaster recovery checklist

- [ ] Latest DB dump available (< 24h old)
- [ ] Latest private storage archive available
- [ ] `.env` / secrets recoverable from vault
- [ ] Staging restore tested successfully
- [ ] RTO/RPO documented for business stakeholders

---

## 6. What NOT to back up in git

- `.env`, `.env.production`
- `storage/app/private/**`
- Database dumps containing PII
- Telegram bot tokens (recover via BotFather + reconnect if needed)

---

**Related:** `AURA_V1_PRODUCTION_CHECKLIST.md`, `AURA_V1_GO_LIVE_CHECKLIST.md`
