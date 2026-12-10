# Simple Web CMS

A multilingual content management system for an artist's portfolio site, built with Laravel 13. Editors manage pages, art galleries, blog posts and video galleries in an admin area. Changes to published content wait as drafts until they are published, and visitors browse a fast public site that sets no cookies.

## Features

### Content

- **Nested pages** of four types:
  - **Standard page**: a rich-text page.
  - **Gallery**: artworks with images, which visitors can filter by category and medium.
  - **Blog**: posts, paginated (10 per page by default).
  - **Video gallery**: YouTube and Vimeo videos, sorted into ordered groups. The title and thumbnail are fetched when a video is added and the thumbnail is stored locally. The video player loads only when a visitor clicks a video.
- **Start page**: any published page can serve as the site root at `/`.
- **Rich text** with the TipTap editor, including images from a shared **media library**. HTML is sanitized on save.
- **Navigation editor** for the header and footer menus, on the dashboard.

### Publishing workflow

- Pages, artworks, posts and videos are either *draft* or *published*.
- When an editor saves changes to published content, the changes are stored as *pending changes*. Visitors keep seeing the live version until the changes are published. Pending changes can be previewed or discarded. This includes a replaced artwork image.
- Navigation menus use the same draft/publish model.
- An unsaved-changes warning protects open forms.

### Languages

- All content can be translated. The supported languages are set in `config/cms.php` (default: English and German). The primary language is required, and it is shown when a translation is missing.
- Public URLs per language: the primary language has no prefix (`/about`) and the other languages have one (`/de/about`).
- The admin area has a language switch for editing translations.

### Public site and SEO

- The public site sets no session or CSRF cookie for ordinary visitors. Only logged-in browsers get a session.
- Meta and Open Graph tags are generated automatically: title, a description taken from the text, canonical and `hreflang` links, and a preview image where there is one (an artwork, a gallery's first artwork, a video thumbnail).
- **Search & sharing** (optional, per page and post, in a collapsed form section):
  - SEO title, meta description and share image, which override the automatic values. The texts are per language and don't fall back to the primary language.
  - "Hide from search engines" adds `<meta name="robots" content="noindex">` and leaves the page or post out of the sitemap.
  - These fields go through the draft/publish workflow like the rest of the content.
- Link preview images are JPEG versions (`share` conversion), because many sites don't read AVIF. Pages without any image use the site-wide default from `CMS_DEFAULT_SHARE_IMAGE` (`config/cms.php`).
- `/sitemap.xml` is generated from published content, with links for every language and image entries for artworks. `<lastmod>` changes only when the live version changes, not when drafts are saved.
- `/robots.txt` points to the sitemap.

### Accounts

- Registration, login, email verification and password reset, with optional two-factor authentication and passkeys, from the Laravel Livewire starter kit (Fortify).

## Stack

- PHP 8.6, Laravel 13
- Livewire 4 and Flux for authentication, settings and UI components
- Fortify for authentication
- spatie/laravel-medialibrary for images and conversions
- spatie/laravel-translatable for translated fields
- TipTap for rich text
- Vite and Tailwind CSS for front-end assets
- SQLite by default

The CMS itself uses **classic MVC, not Livewire**: controllers, form requests and Blade views.

## Requirements

- PHP 8.6 with the extensions Laravel needs, plus GD or Imagick for image conversions
- Composer
- Node.js 20+ and [pnpm](https://pnpm.io/)

## Setup

```bash
composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate         # creates database/database.sqlite if needed
php artisan storage:link    # serves uploaded images

pnpm install
pnpm run build
```

The JPEG share versions of images are generated on the queue. For images uploaded before this feature was added, generate them once:

```bash
php artisan media-library:regenerate --only-missing
```

Optional sample data:

```bash
php artisan db:seed
```

This creates a test user, `test@example.com` with the password `password`, along with sample pages.

## Development

```bash
composer run dev
```

This starts the Laravel server, the queue worker and Vite together. Open **http://127.0.0.1:8000**.

`pnpm run dev` starts only Vite, which serves the assets at `:5173`. Opening `:8000` then fails with *connection refused*, so use `composer run dev`.

### Quality checks

```bash
php artisan test                           # tests
php artisan test --filter=Sitemap          # a single test class
composer run lint                          # Pint (fix)
composer run lint:check                    # Pint (check only)
composer run types:check                   # PHPStan / Larastan
composer test                              # lint check + types + tests
```

## URLs

| Path | Description |
| --- | --- |
| `/` | Start page, or the default home view |
| `/{page}` | Published page |
| `/{page}/{entry}` | Artwork or blog post on its gallery or blog page |
| `/{locale}/…` | The same in a language other than the primary one |
| `/sitemap.xml`, `/robots.txt` | Generated for search engines |
| `/login` | Sign in |
| `/dashboard` | Navigation editor |
| `/admin/pages` | Page management, and from there artworks, posts and videos |
| `/admin/library-images` | Media library |
| `/admin/categories`, `/admin/artwork-mediums` | Gallery filter options |

Public pages are served by catch-all routes registered **last** in `routes/web.php`. The reserved first path segments in `app/Support/ReservedPathSegments.php` keep these routes from capturing application paths, and page validation rejects the same segments as slugs. When you add a new top-level route, add its first segment there; `ReservedPathSegmentsTest` fails if you forget.

## Project layout

| Path | Role |
| --- | --- |
| `app/Http/Controllers/Admin/` | Admin CRUD, publishing, previews, navigation, media library |
| `app/Http/Controllers/PageController.php` | Public home, pages and entries |
| `app/Http/Controllers/SitemapController.php` | Sitemap and robots.txt |
| `app/Http/Requests/` | Form requests (validation) |
| `app/Models/` | `Page`, `Artwork`, `Post`, `Video`, `VideoGroup`, `LibraryImage`, `NavigationItem`, … |
| `app/Models/Concerns/` | Shared publishing logic (`HasPublicationStatus`, `HasPendingChanges`) |
| `app/Enums/` | Page types, statuses, navigation locations, video platforms |
| `app/Support/` | HTML sanitizer, localized URLs, sitemap builder, gallery filter, video metadata, … |
| `config/cms.php` | Supported languages, posts per blog page, default share image |
| `lang/de.json` | German interface strings |
| `resources/views/pages/` | Admin and public Blade views |
| `routes/pages.php` | Admin routes (`/admin/...`) |
| `routes/web.php` | Dashboard, sitemap and localized public routes |

## License

MIT
