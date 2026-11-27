# Laravel CMS Starter

A Laravel application based on the Livewire starter kit, extended with a simple page CMS. Authentication and settings use Livewire + Flux; the page CMS uses classical MVC (controllers, form requests, and Blade).

## Stack

- PHP 8.3+, Laravel 13
- Livewire 4 + Flux (auth, settings, UI components)
- Fortify (authentication)
- TipTap (rich text for page bodies)
- Vite / Vite+ for frontend assets
- SQLite by default

## Features

- **Auth** — register, login, email verification, password reset, optional 2FA / passkeys (via starter kit feature installer)
- **Page CMS** — create, edit, delete nested pages with draft/published status
- **Public pages** — published pages at `/{slug}`; optional site root page served at `/`
- **Admin** — manage pages at `/admin/pages` (auth + verified required)

## Requirements

- PHP 8.3+ with extensions required by Laravel
- Composer
- Node.js 20+ and [pnpm](https://pnpm.io/)

## Setup

From the `site` directory:

```bash
composer install
copy .env.example .env   # Windows
# cp .env.example .env   # macOS / Linux

php artisan key:generate
# Ensure database/database.sqlite exists if using SQLite
php artisan migrate

pnpm install
pnpm run build
```

Optional seed data (test user + sample pages):

```bash
php artisan db:seed
```

Seeded login (if seeded):

- Email: `test@example.com`
- Password: `password` (factory default)

## Start the app

**Recommended** — start PHP, queue worker, and Vite together:

```bash
composer run dev
```

Then open **http://127.0.0.1:8000** (or `http://localhost:8000`).

| Process                   | URL / role                                                                              |
| ------------------------- | --------------------------------------------------------------------------------------- |
| Laravel (`artisan serve`) | App — **http://127.0.0.1:8000**                                                         |
| Vite (`pnpm run dev`)     | Assets — `http://localhost:5173` (used by the app; do not open this alone for browsing) |

### Common mistake

`pnpm run dev` / `pn dev` only starts Vite. Visiting `localhost:8000` then fails with **ERR_CONNECTION_REFUSED** because the PHP server is not running. Use `composer run dev` instead.

### Manual (two terminals)

```bash
php artisan serve
pnpm run dev
```

## Useful URLs

| Path           | Description                                      |
| -------------- | ------------------------------------------------ |
| `/`            | Home (published root page, or default home view) |
| `/login`       | Sign in                                          |
| `/dashboard`   | Authenticated dashboard                          |
| `/admin/pages` | Page CMS admin                                   |
| `/{slug}`      | Public published page                            |

## Tests

```bash
php artisan test
# or a subset:
php artisan test --filter=PageManagement
```

## Project layout (CMS)

| Path                                            | Role                             |
| ----------------------------------------------- | -------------------------------- |
| `app/Http/Controllers/Admin/PageController.php` | Admin CRUD                       |
| `app/Http/Controllers/PageController.php`       | Public home + show               |
| `app/Http/Requests/StorePageRequest.php`        | Create validation                |
| `app/Http/Requests/UpdatePageRequest.php`       | Update validation                |
| `app/Models/Page.php`                           | Page domain logic                |
| `resources/views/pages/cms/`                    | Admin + public Blade views       |
| `routes/pages.php`                              | Admin page routes                |
| `routes/web.php`                                | Home, dashboard, public `{slug}` |

## License

MIT (Laravel starter kit).
