# Aura V1 — Go-Live Checklist

Use this checklist immediately before and after switching production traffic.

---

## Pre-launch (staging verification)

- [ ] `APP_ENV=production`, `APP_DEBUG=false` confirmed
- [ ] `APP_KEY` set and backed up securely
- [ ] `APP_URL` matches public HTTPS domain
- [ ] PostgreSQL reachable; `php artisan migrate --force` succeeded
- [ ] Redis reachable for session, cache, queue
- [ ] `npm run build` completed; `public/build/manifest.json` present
- [ ] `php artisan config:cache` && `route:cache` && `view:cache` run
- [ ] Queue worker running (`queue:work redis`)
- [ ] Scheduler process running (`schedule:work`)
- [ ] `composer audit` clean
- [ ] Health: `GET /health` returns `{status, service}`
- [ ] Health: `GET /up` (Laravel) responds

---

## Domain and SSL

- [ ] DNS A/AAAA record points to production load balancer/server
- [ ] TLS certificate valid (Let's Encrypt or commercial CA)
- [ ] HTTP → HTTPS redirect configured
- [ ] HSTS header verified on HTTPS responses
- [ ] Cookie `Secure` flag active over HTTPS

---

## Application smoke tests

- [ ] Store owner registration/login works
- [ ] Store settings save
- [ ] Product publish
- [ ] Telegram bot connection (encrypted token stored)
- [ ] Mini App boot: `https://<domain>/m/<store-slug>/`
- [ ] Mini App session open with valid `init_data`
- [ ] Catalog, cart, checkout, order placement
- [ ] Card-to-card payment evidence upload
- [ ] Platform admin payment review (approve/reject)
- [ ] Digital file download (paid order, Mini App)
- [ ] Notification appears after order (queue worker verified)
- [ ] Owner notification center lists order alert

---

## Telegram Mini App

- [ ] BotFather Mini App URL set to `https://<domain>/m/<store-slug>/`
- [ ] Menu button / WebApp link uses HTTPS
- [ ] Bot `connection_status` = Connected in manager UI
- [ ] Test customer session from real Telegram client

---

## Payment (V1 scope)

- [ ] Card-to-card flow end-to-end tested
- [ ] **Online gateway** acknowledged as unavailable until future adapter (`UnavailablePaymentGateway`)
- [ ] No production secrets in repository or logs

---

## Operations

- [ ] Database backup job configured (see `AURA_V1_BACKUP_AND_RESTORE.md`)
- [ ] Filesystem backup for `storage/app/private`
- [ ] Log rotation configured (`LOG_STACK=daily`)
- [ ] `failed_jobs` monitoring alert
- [ ] Disk space monitoring on DB and storage volumes
- [ ] Runbook: queue worker restart procedure documented

---

## Post-launch (first 24 hours)

- [ ] Monitor error logs for 5xx spikes
- [ ] Verify queue depth stays near zero
- [ ] Confirm first real customer order + notification
- [ ] Confirm backup restore drill scheduled within 7 days

---

## Sign-off

| Role | Name | Date | Signature |
|------|------|------|-----------|
| Deploy lead | | | |
| Store owner rep | | | |

**Go-live status:** Ready when all mandatory boxes checked.
