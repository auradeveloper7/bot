# Aura

Telegram-native SaaS shop builder (V1 foundation).

## Requirements

- **PHP 8.3+** (required) — recommended CLI: `C:\php83\php.exe` (side-by-side; XAMPP PHP left intact)
- Composer 2 (use the shim that calls PHP 8.3+)
- Node.js 18+ / npm
- PostgreSQL (target database)
- Redis (target cache / queue / session)

`composer.json` enforces `"php": "^8.3"`.

## Project root

Intended path: `C:\xampp\htdocs\aura`  
If the folder is still named `bot`, close Cursor/other lockers and rename:

```powershell
Set-Location C:\xampp\htdocs
Rename-Item -LiteralPath .\bot -NewName aura
```

Then reopen the workspace at `C:\xampp\htdocs\aura`.

## Stack

- Laravel 12
- React + TypeScript
- Inertia.js
- Tailwind CSS
- Vite

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
# Configure PostgreSQL + Redis in .env (see comments in .env.example)
php artisan migrate
npm install
npm run build
php artisan serve
```

## Health check

`GET /health` returns safe JSON: `{ "status": "ok", "service": "aura" }`.

## Project docs

See `.project-brain/` for scope, architecture, and task status. Do not commit `.env` or secrets.
