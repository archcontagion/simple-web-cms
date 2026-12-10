# Graph Report - simple-web-cms  (2026-12-10)

## Corpus Check
- 242 files · ~56,462 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 20 file(s) not represented in the graph (top: (none) 16, .example 1, .neon 1)

## Summary
- 1409 nodes · 2915 edges · 166 communities (41 shown, 125 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 245 edges (avg confidence: 0.85)
- Token cost: 122,453 input · 0 output

## Community Hubs (Navigation)
- Navigation Menu Model
- Page Types & Validation
- Page & Artwork Admin Tests
- Filter Options & Admin Routes
- Video Platforms & Cookie-Free Embeds
- Fortify Auth Actions
- Feature Test Base & Fixtures
- Public Page Rendering & Preview
- Localization, Sitemap & Sessions
- Video Groups & Navigation Admin
- Publication State
- Video Admin Controller
- Slug Scopes & Sitemap Builder
- Artwork Model
- Page Admin Controller
- Pending Changes (Draft Edits)
- Blog Post Admin
- Eloquent Model Relations
- npm Dev Dependencies
- Auth & Email Verification Tests
- Image Library
- npm Runtime Dependencies
- Locale & Sitemap Tests
- Profile & Security Settings Tests
- Artwork Admin Controller
- Unsaved Changes Guard (JS)
- Page Status Enum
- TipTap Rich Text Editor
- Composer Scripts
- Gallery Model Factories
- Core Laravel Migrations
- README Concepts
- Composer Package Metadata
- Masonry/Swiper Gallery JS
- Composer Runtime Packages
- Composer Dev Packages
- Admin JS Bootstrapping
- Navigation Tests
- Video Gallery Tests
- Page Factory States
- Password Reset Tests
- Public Gallery Tests
- Video Group Tests
- Meta Text & Excerpts
- Pages & Library Migrations
- Image Library Tests
- App Bootstrap
- User Factory
- Video Factory
- Passkeys & Media Migrations
- Admin Language Switch Tests
- Security Settings (Passkeys)
- Composer Config
- Logout Action
- Artwork Factory
- Navigation Item Factory
- Post Factory
- Page Types Migration
- Gallery Tables Migration
- Pending Changes Migration
- Video Groups Migration
- Video Gallery Sections
- Composer Autoload
- Composer Extra
- Cache Table Migration
- Two-Factor Migration
- Page Status Migration
- Page Root Migration
- Page Parent Migration
- Video Group Description Migration
- Database Seeder
- Two-Factor Setup Modal
- Posts Migration
- Navigation Items Migration
- Videos Migration
- Profile Settings View
- Public Layout
- Favicon
- Dashboard View
- Apple Touch Icon
- Recovery Codes View
- View: header.blade.php
- View: sidebar.blade.php
- View: card.blade.php
- View: simple.blade.php
- View: split.blade.php
- View: artworks/create.blade.php
- View: artworks/edit.blade.php
- View: cms/create.blade.php
- View: cms/edit.blade.php
- View: filter-options/create.blade.php
- View: filter-options/edit.blade.php
- View: posts/create.blade.php
- View: posts/edit.blade.php
- View: ⚡appearance.blade.php
- View: ⚡delete-user-form.blade.php
- View: video-groups/create.blade.php
- View: video-groups/edit.blade.php
- View: videos/create.blade.php
- View: videos/edit.blade.php

## God Nodes (most connected - your core abstractions)
1. `Page` - 140 edges
2. `Artwork` - 54 edges
3. `TestCase` - 53 edges
4. `Video` - 44 edges
5. `Post` - 39 edges
6. `User` - 38 edges
7. `PageManagementTest` - 33 edges
8. `HasPendingChanges` - 30 edges
9. `NavigationLocation` - 28 edges
10. `VideoPlatform` - 23 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `Page`  [EXTRACTED]
  app/Http/Controllers/Admin/PageController.php → app/Models/Page.php
- `{closure#3}()` --references--> `Page`  [EXTRACTED]
  app/Http/Controllers/Admin/PageController.php → app/Models/Page.php
- `{closure#4}()` --references--> `Artwork`  [EXTRACTED]
  app/Http/Controllers/Admin/PageController.php → app/Models/Artwork.php
- `{closure#5}()` --references--> `Video`  [EXTRACTED]
  app/Http/Controllers/Admin/PageController.php → app/Models/Video.php
- `{closure#2}()` --references--> `Page`  [EXTRACTED]
  app/Support/NavigationMenu.php → app/Models/Page.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Page CMS classical MVC components** — app_http_controllers_admin_pagecontroller, app_http_controllers_pagecontroller, app_http_requests_storepagerequest, app_http_requests_updatepagerequest, app_models_page, readme_cms_blade_views, routes_pages, routes_web [EXTRACTED 1.00]
- **Application tech stack** — readme_laravel_13, readme_livewire_flux, readme_fortify, readme_tiptap, readme_vite, readme_sqlite [EXTRACTED 1.00]

## Communities (166 total, 125 thin omitted)

### Community 0 - "Navigation Menu Model"
Cohesion: 0.06
Nodes (14): NavigationLinkType, Page, NavigationLocation, Footer, Header, UpdateNavigationRequest, NavigationDraft, NavigationItem (+6 more)

### Community 1 - "Page Types & Validation"
Cohesion: 0.06
Nodes (23): {closure#1}(), {closure#2}(), {closure#3}(), PageValidationRules, TranslatableValidationRules, PageType, Blog, Gallery (+15 more)

### Community 2 - "Page & Artwork Admin Tests"
Cohesion: 0.06
Nodes (3): ArtworkManagementTest, PageManagementTest, PublishingWorkflowTest

### Community 3 - "Filter Options & Admin Routes"
Cohesion: 0.06
Nodes (13): {closure#2}(), {closure#3}(), ArtworkMediumController, CategoryController, FilterOptionController, {closure#1}(), {closure#2}(), {closure#3}() (+5 more)

### Community 4 - "Video Platforms & Cookie-Free Embeds"
Cohesion: 0.05
Nodes (14): VideoPlatform, Vimeo, YouTube, {closure#1}(), {closure#7}(), {closure#1}(), {closure#3}(), {closure#2}() (+6 more)

### Community 5 - "Fortify Auth Actions"
Cohesion: 0.06
Nodes (11): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, AppServiceProvider, {closure#1}(), {closure#10}(), {closure#8}() (+3 more)

### Community 6 - "Feature Test Base & Fixtures"
Cohesion: 0.07
Nodes (9): PasswordConfirmationTest, RegistrationTest, TwoFactorChallengeTest, BlogPublicTest, PostManagementTest, DashboardTest, ExampleTest, FilterOptionManagementTest (+1 more)

### Community 7 - "Public Page Rendering & Preview"
Cohesion: 0.11
Nodes (5): {closure#1}(), {closure#2}(), PreviewController, PageController, GalleryFilter

### Community 8 - "Localization, Sitemap & Sessions"
Cohesion: 0.09
Nodes (10): SitemapController, SetLocaleFromUrl, {closure#1}(), StartSessionForReturningVisitors, {closure#1}(), LocalizedUrl, {closure#4}(), SitemapBuilder (+2 more)

### Community 9 - "Video Groups & Navigation Admin"
Cohesion: 0.13
Nodes (9): NavigationController, {closure#1}(), {closure#2}(), {closure#1}(), VideoGroupController, Controller, SaveVideoGroupRequest, VideoGroup (+1 more)

### Community 10 - "Publication State"
Cohesion: 0.09
Nodes (5): PublicationState, Draft, Modified, Published, User

### Community 11 - "Video Admin Controller"
Cohesion: 0.14
Nodes (3): VideoController, SaveVideoRequest, Video

### Community 12 - "Slug Scopes & Sitemap Builder"
Cohesion: 0.11
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 19 - "npm Dev Dependencies"
Cohesion: 0.12
Nodes (20): devDependencies, @rolldown/binding-win32-x64-msvc@^1.2.14, @tailwindcss/typography@^0.5.20, optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1 (+12 more)

### Community 21 - "Image Library"
Cohesion: 0.18
Nodes (4): {closure#1}(), LibraryImageController, StoreLibraryImageRequest, LibraryImage

### Community 22 - "npm Runtime Dependencies"
Cohesion: 0.12
Nodes (17): dependencies, concurrently@^10.0.3, @laravel/passkeys@^0.2.0, laravel-vite-plugin@^3.1, tailwindcss@^4.0.7, @tailwindcss/vite@^4.1.11, @tiptap/core@^3.32.0, vite@^8.0.0 (+9 more)

### Community 23 - "Locale & Sitemap Tests"
Cohesion: 0.14
Nodes (3): Url, LocaleTest, SitemapTest

### Community 26 - "Unsaved Changes Guard (JS)"
Cohesion: 0.30
Nodes (14): confirmLeaving(), formsWithUnsavedChanges(), hasUnsavedChanges(), isLivewireNavigateLink(), leaveAfterConfirmation(), onBeforeUnload(), onDocumentClick(), onDocumentSubmit() (+6 more)

### Community 27 - "Page Status Enum"
Cohesion: 0.14
Nodes (4): PageStatus, Draft, Published, HasPublicationStatus

### Community 28 - "TipTap Rich Text Editor"
Cohesion: 0.14
Nodes (11): @tiptap/extension-image@3.32.0, @tiptap/pm@^3.32.0, @tiptap/starter-kit@^3.32.0, @tiptap/extension-image, @tiptap/pm, @tiptap/starter-kit, DEFAULT_IMAGE_LAYOUT, IMAGE_ALIGNMENTS (+3 more)

### Community 29 - "Composer Scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 30 - "Gallery Model Factories"
Cohesion: 0.21
Nodes (4): ArtworkMediumFactory, CategoryFactory, LibraryImageFactory, VideoGroupFactory

### Community 31 - "Core Laravel Migrations"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 32 - "README Concepts"
Cohesion: 0.19
Nodes (11): Auth feature (register, login, verification, 2FA, passkeys), Fortify (authentication), Laravel 13, Laravel CMS Starter, Livewire 4 + Flux, Livewire Starter Kit, Page CMS (nested pages, draft/published), Seed data (test user + sample pages) (+3 more)

### Community 33 - "Composer Package Metadata"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 34 - "Masonry/Swiper Gallery JS"
Cohesion: 0.21
Nodes (10): imagesloaded@^5.0.0, masonry-layout@^4.2.2, swiper@12.1.2, imagesloaded, masonry-layout, swiper, FILTER_ORDER, registerArtworkGallery() (+2 more)

### Community 35 - "Composer Runtime Packages"
Cohesion: 0.18
Nodes (11): require, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, livewire/blaze, livewire/flux, livewire/livewire (+3 more)

### Community 36 - "Composer Dev Packages"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint, laravel/sail (+3 more)

### Community 37 - "Admin JS Bootstrapping"
Cohesion: 0.25
Nodes (5): registerEditorLanguageStore(), registerNavigationEditor(), registerRichTextEditor(), registerSlugFromTitle(), registerVideoGallery()

### Community 41 - "Password Reset Tests"
Cohesion: 0.20
Nodes (3): {closure#1}(), {closure#2}(), PasswordResetTest

### Community 47 - "App Bootstrap"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 53 - "Security Settings (Passkeys)"
Cohesion: 0.29
Nodes (6): closeDeleteModal, confirmDelete, deletePasskey, disable, pages, partials.settings-heading

### Community 54 - "Composer Config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 60 - "Gallery Tables Migration"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 61 - "Pending Changes Migration"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 62 - "Video Groups Migration"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 64 - "Composer Autoload"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 65 - "Composer Extra"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 74 - "Two-Factor Setup Modal"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 79 - "Profile Settings View"
Cohesion: 0.50
Nodes (3): resendVerificationNotification, pages, partials.settings-heading

### Community 82 - "Favicon"
Cohesion: 0.67
Nodes (3): favicon.svg (circle-square icon on dark rounded tile), Admin Logo (circle-square icon), Dark Mode Color Inversion (prefers-color-scheme)

## Knowledge Gaps
- **56 isolated node(s):** `Page`, `Header`, `Footer`, `Draft`, `Published` (+51 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 475 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **125 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Page` connect `Page Admin Controller` to `Navigation Menu Model`, `Page Types & Validation`, `Filter Options & Admin Routes`, `Video Platforms & Cookie-Free Embeds`, `Feature Test Base & Fixtures`, `Public Page Rendering & Preview`, `Video Groups & Navigation Admin`, `Publication State`, `Video Admin Controller`, `Slug Scopes & Sitemap Builder`, `Artwork Model`, `Pending Changes (Draft Edits)`, `Blog Post Admin`, `Eloquent Model Relations`, `Locale & Sitemap Tests`, `Artwork Admin Controller`, `Page Status Enum`, `Gallery Model Factories`, `Navigation Tests`, `Page Factory States`, `Page Factory Closures`, `Video Factory`, `Admin Language Switch Tests`, `Artwork Factory`, `Navigation Item Factory`, `Post Factory`, `Video Gallery Sections`, `Database Seeder`?**
  _High betweenness centrality (0.165) - this node is a cross-community bridge._
- **What connects `Page`, `Header`, `Footer` to the rest of the system?**
  _56 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Navigation Menu Model` be split into smaller, more focused modules?**
  _Cohesion score 0.058173076923076925 - nodes in this community are weakly interconnected._
- **Why does `HasPendingChanges` connect `Pending Changes (Draft Edits)` to `Public Page Rendering & Preview`, `Video Admin Controller`, `Slug Scopes & Sitemap Builder`, `Artwork Model`, `Page Admin Controller`, `Blog Post Admin`, `Eloquent Model Relations`, `Page Status Enum`?**
  _High betweenness centrality (0.040) - this node is a cross-community bridge._
- **Should `Page Types & Validation` be split into smaller, more focused modules?**
  _Cohesion score 0.06299603174603174 - nodes in this community are weakly interconnected._
- **Why does `User` connect `Publication State` to `Navigation Menu Model`, `Page Types & Validation`, `Video Platforms & Cookie-Free Embeds`, `Fortify Auth Actions`, `Feature Test Base & Fixtures`, `Database Seeder`, `Password Reset Tests`, `User Factory`, `Eloquent Model Relations`, `Admin Language Switch Tests`, `Auth & Email Verification Tests`, `Locale & Sitemap Tests`, `Profile & Security Settings Tests`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `Page & Artwork Admin Tests` be split into smaller, more focused modules?**
  _Cohesion score 0.0647307924984876 - nodes in this community are weakly interconnected._