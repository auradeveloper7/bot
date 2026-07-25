# Aura V1 — Backup, Restore, and Rollback

Operational guide for PostgreSQL/SQLite backups, private files, and release rollback.  
**Command:** `php artisan aura:backup` (scheduled daily at 02:15 via `schedule:work`).

---

## 1. What to back up

| Asset | Path / scope | Priority |
|-------|--------------|----------|
| Database | PostgreSQL dump or SQLite file copy | **Critical** |
| Private files | `storage/app/private/` (digital products, receipts) | **Critical** |
| Environment | `.env` in a vault — **never git** | **Critical** |
| Public uploads | `storage/app/public/` (logos) | High |
| Redis | Ephemeral — do not rely on for durability | Low |
| Built assets | Reproducible via `npm run build` | Medium |

---

## 2. `aura:backup` (preferred)

```bash
php artisan aura:backup
php artisan aura:backup --retention-days=7
```

| Setting | Default | Notes |
|---------|---------|-------|
| Output root | `storage/backups` | Override with `BACKUP_PATH` (must be **outside** `public/`) |
| Retention | `BACKUP_RETENTION_DAYS=7` | Deletes `aura_*` dirs older than N days |
| Layout | `storage/backups/aura_YYYYMMDD_HHMMSS/` | Contains `database.*` + `private_files.zip` |

**Rules:**

- Failure → non-zero exit + `aura.backup_failed` log (no secrets in message body beyond safe errors)
- Refuses to write backups under `public/`
- `storage/backups/**` is gitignored

### Docker

```bash
docker compose -f docker-compose.prod.yml exec app php artisan aura:backup
```

### Manual PostgreSQL (alternative)

```bash
pg_dump -h <host> -U <user> -Fc -f aura_$(date +%Y%m%d_%H%M%S).dump <database>
```

### Pre-migration snapshot

Always run `php artisan aura:backup` immediately before `php artisan migrate --force` / `aura:deploy` on production.

---

## 3. Restore procedure

### Database (PostgreSQL)

1. `php artisan down`
2. Stop queue worker (and ideally web traffic)
3. Restore:

```bash
pg_restore -h <host> -U <user> -d <database> --clean --if-exists path/to/database.dump
```

4. `php artisan migrate --force` only if needed for forward schema
5. `php artisan config:cache`
6. Restart queue/scheduler
7. `php artisan up`
8. Smoke: `/health`, login, one order path

### Database (SQLite file backups)

1. Maintenance mode on
2. Replace the configured SQLite file with `database.sqlite` from the backup dir
3. Fix permissions; `php artisan up`

### Private files

1. Maintenance mode on
2. Unzip `private_files.zip` into `storage/app/private/`
3. `chown -R www-data:www-data storage bootstrap/cache` (Linux)
4. Verify one receipt / digital download
5. Maintenance mode off

---

## 4. Rollback

### A) Application release rollback (code only)

1. `php artisan down`
2. Deploy previous known-good release/image/tag (git checkout or prior Docker image)
3. `npm run build` if assets not baked into image
4. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. Restart `queue` + `scheduler` + php-fpm/web
6. `php artisan up`
7. Confirm `/health`

**Do not** run new migrations when rolling code back past a migration that already ran — use DB restore (§B) instead.

### B) Failed / bad migration rollback

1. Keep app in `down` / stop queue
2. Restore DB from the **pre-migrate** `aura:backup` dump
3. Restore private files if migration/data scripts touched them
4. Redeploy the previous application revision
5. Re-cache config/routes/views
6. `php artisan up`
7. File an incident note; fix migration on staging before retry

### C) Docker image rollback

```bash
# tag/retain previous image as aura-app:previous before upgrading
docker compose -f docker-compose.prod.yml down
# set image to previous tag in compose or `docker tag`
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml exec app php artisan config:cache
```

---

## 5. Disaster recovery checklist

- [ ] Latest DB backup < 24h old
- [ ] Latest private zip available
- [ ] `.env` recoverable from vault
- [ ] Staging restore tested
- [ ] RTO/RPO agreed with stakeholders

---

## 6. What NOT to put in git

- `.env`, `.env.production`
- `storage/app/private/**`
- `storage/backups/**`
- Database dumps with PII
- Telegram bot tokens

---

**Related:** `AURA_V1_PRODUCTION_CHECKLIST.md`, `AURA_V1_GO_LIVE_CHECKLIST.md`
