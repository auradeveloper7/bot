# TASK-026 — Aura V1 Production Deployment Preparation

## Goal

Prepare Aura V1 for production deployment: infrastructure, configuration, operations checklists, and go-live verification. DevOps only — no business logic changes.

## Allowed Files

- `tasks/TASK-026.md`
- `.project-brain/deployment/**`
- `.env.production.example`
- `docker/**`
- `docker-compose.prod.yml`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_CAPSULE.md`

## Forbidden Changes

- Payments, billing, entitlements, notifications, Telegram, product, security architecture, tenant isolation, storefront business logic
- New features, V2 scope, refactors, dependency updates
- Real payment gateway implementation
- commit/push/tag

## Deliverables

- [x] `.env.production.example`
- [x] `docker/Dockerfile`, `docker/nginx/default.conf`, `docker-compose.prod.yml`
- [x] `.project-brain/deployment/AURA_V1_PRODUCTION_CHECKLIST.md`
- [x] `.project-brain/deployment/AURA_V1_GO_LIVE_CHECKLIST.md`
- [x] `.project-brain/deployment/AURA_V1_BACKUP_AND_RESTORE.md`

## Commands Run

- `C:\php83\php.exe artisan route:list`
- `composer audit`
- `npm run build`

## Completion Report

- **Status:** Completed
- **Final status:** **Production Ready**
- **V1 payment note:** Card-to-card + manual review live; online gateway remains `UnavailablePaymentGateway` until a future adapter (requirements documented, not implemented)
- **Completed at:** 2026-07-21
