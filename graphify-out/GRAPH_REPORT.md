# Graph Report - simple-web-cms  (2026-12-14)

## Corpus Check
- 255 files · ~61,631 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 21 file(s) not represented in the graph (top: (none) 17, .example 1, .neon 1)

## Summary
- 1510 nodes · 3116 edges · 198 communities (47 shown, 151 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 277 edges (avg confidence: 0.85)
- Token cost: 175,784 input · 0 output

## Graph Freshness
- Built from commit: `0d431c5b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Form Validation Rules
- Admin Feature Tests
- Fortify Auth Actions
- TestCase
- .sanitize
- Localized URLs and Sitemap Tests
- Front-end Packages
- Gallery Filter Option Admin
- README Concepts and CMS Config
- PageController
- Illuminate\View\View
- Page
- Publication Status Scopes
- Public Routes and Middleware
- Pending Changes Workflow
- Video Groups
- Admin JavaScript Modules
- Blog Post Admin
- Artwork Images and Media
- Video
- Admin/PageController.php
- Content Models
- Navigation Drafts
- Navigation Items and Links
- Publication State Badges
- EmailVerificationTest
- Navigation Locations
- Artwork Controller
- Unsaved Changes Guard
- Search and Sharing Settings
- User Model and Auth Config
- Composer Scripts
- Illuminate\Database\Schema\Blueprint
- LibraryImage
- UpdateNavigationRequest
- Localized URL Helpers
- Composer Metadata
- Gallery Slider and Masonry
- Navigation Tests
- Composer Dependencies
- Composer Dev Dependencies
- Cookie-free Site Tests
- Video Gallery Tests
- Small Model Factories
- Page Factory States
- Illuminate\Http\Request
- PasswordResetTest
- Gallery Public Tests
- Meta Text Excerpts
- User Factory
- Pages and Videos Migrations
- Optional Native Packages
- Library Image Tests
- Live Content Change Tracking
- Application Bootstrap
- Video Factory
- Illuminate\Database\Migrations\Migration
- Admin Language Switch Tests
- Security Settings Page
- Composer Config
- Post Management Tests
- Logout Action
- Artwork Factory
- Navigation Item Factory
- Post Factory
- 2026_12_04_150000_add_type_and_translations_to_pages_table.php
- VideoPlatform
- Migration: add pending changes to content tables
- PageController
- Filter Option Tests
- Profile Update Tests
- PageStatus
- Navigation Link Value
- Composer Autoload
- Composer Extra
- Migration: create cache table
- Migration: add two factor columns to users table
- Migration: add status to pages table
- Migration: add is root to pages table
- Migration: add parent id to pages table
- Migration: add description to video groups table
- PublishingWorkflowTest
- Migration: add search and sharing settings to pages and posts
- Database Seeder
- Two-factor Setup Modal
- Migration: create posts table
- Migration: create navigation items table
- Migration: create library images table
- README Architecture Choices
- Profile Settings Page
- Public Layout
- Favicon
- Dashboard View
- Apple Touch Icon
- Recovery Codes
- View: app/header
- View: app/sidebar
- View: auth/card
- View: auth/simple
- View: auth/split
- View: artworks/create
- View: artworks/edit
- View: cms/create
- View: cms/edit
- View: filter-options/create
- View: filter-options/edit
- View: posts/create
- View: posts/edit
- View: settings/appearance
- View: settings/delete-user-form
- View: video-groups/create
- View: video-groups/edit
- View: videos/create
- View: videos/edit
- ArtworkManagementTest
- PageType
- PublicationState
- VideoController.php
- .renderArtwork
- VideoPlatformTest
- ReservedPathSegmentsTest.php
- SecurityTest
- TranslatedInput
- 0001_01_01_000002_create_jobs_table.php
- BlogPublicTest
- PasswordResetTest.php
- SearchAndSharingInput

## God Nodes (most connected - your core abstractions)
1. `Page` - 144 edges
2. `TestCase` - 59 edges
3. `Artwork` - 55 edges
4. `Video` - 45 edges
5. `Post` - 42 edges
6. `User` - 41 edges
7. `PageManagementTest` - 33 edges
8. `HasPendingChanges` - 32 edges
9. `NavigationLocation` - 28 edges
10. `LibraryImage` - 26 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `Page`  [EXTRACTED]
  app/Http/Controllers/Admin/PageController.php → app/Models/Page.php
- `{closure#3}()` --references--> `Page`  [EXTRACTED]
  app/Http/Controllers/Admin/PageController.php → app/Models/Page.php
- `{closure#4}()` --references--> `Artwork`  [EXTRACTED]
  app/Http/Controllers/Admin/PageController.php → app/Models/Artwork.php
- `{closure#5}()` --references--> `Video`  [EXTRACTED]
  app/Http/Controllers/Admin/PageController.php → app/Models/Video.php
- `{closure#2}()` --references--> `VideoGroup`  [EXTRACTED]
  app/Http/Controllers/Admin/VideoController.php → app/Models/VideoGroup.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Draft/Publish model across content and navigation** — readme_publishing_workflow, readme_pending_changes, readme_haspublicationstatus, readme_haspendingchanges, readme_navigation_editor, readme_search_and_sharing_settings [EXTRACTED 1.00]
- **Public site SEO output** — readme_meta_open_graph_tags, readme_search_and_sharing_settings, readme_share_conversion, readme_sitemap, readme_robots_txt [EXTRACTED 1.00]

## Communities (198 total, 151 thin omitted)

### Community 0 - "Form Validation Rules"
Cohesion: 0.10
Nodes (13): {closure#1}(), {closure#2}(), {closure#3}(), PageValidationRules, SearchAndSharingValidationRules, TranslatableValidationRules, SaveArtworkRequest, SaveVideoGroupRequest (+5 more)

### Community 2 - "Fortify Auth Actions"
Cohesion: 0.09
Nodes (8): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, AppServiceProvider, {closure#1}(), FortifyServiceProvider, {closure#3}()

### Community 3 - "TestCase"
Cohesion: 0.13
Nodes (5): PasswordConfirmationTest, DashboardTest, ExampleTest, NotFoundPageTest, TestCase

### Community 4 - ".sanitize"
Cohesion: 0.15
Nodes (6): {closure#1}(), {closure#7}(), {closure#1}(), HtmlSanitizer, ExampleTest, HtmlSanitizerTest

### Community 5 - "Localized URLs and Sitemap Tests"
Cohesion: 0.09
Nodes (4): Url, LocaleTest, SearchAndSharingTest, SitemapTest

### Community 6 - "Front-end Packages"
Cohesion: 0.08
Nodes (34): dependencies, concurrently@^10.0.3, @laravel/passkeys@^0.2.0, laravel-vite-plugin@^3.1, tailwindcss@^4.0.7, @tailwindcss/vite@^4.1.11, @tiptap/core@^3.32.0, @tiptap/extension-image@3.32.0 (+26 more)

### Community 7 - "Gallery Filter Option Admin"
Cohesion: 0.05
Nodes (13): {closure#2}(), {closure#3}(), ArtworkMediumController, CategoryController, FilterOptionController, {closure#1}(), {closure#2}(), {closure#3}() (+5 more)

### Community 8 - "README Concepts and CMS Config"
Cohesion: 0.07
Nodes (29): Admin Controllers (CRUD, publishing, previews, navigation, media library), Blog page type (paginated posts), composer run dev (server + queue + Vite), Gallery page type (artworks filtered by category and medium), HasPendingChanges concern, HasPublicationStatus concern, HTML Sanitizer (sanitize on save), Localized URLs (/de/about prefix for non-primary languages) (+21 more)

### Community 10 - "Illuminate\View\View"
Cohesion: 0.30
Nodes (3): {closure#1}(), {closure#2}(), PreviewController

### Community 12 - "Publication Status Scopes"
Cohesion: 0.11
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 13 - "Public Routes and Middleware"
Cohesion: 0.17
Nodes (4): SetLocaleFromUrl, {closure#1}(), StartSessionForReturningVisitors, ReservedPathSegments

### Community 16 - "Video Groups"
Cohesion: 0.26
Nodes (4): {closure#1}(), {closure#2}(), VideoGroupController, VideoGroup

### Community 17 - "Admin JavaScript Modules"
Cohesion: 0.14
Nodes (13): registerEditorLanguageStore(), fetchLibraryImages(), uploadLibraryImage(), registerNavigationEditor(), DEFAULT_IMAGE_LAYOUT, IMAGE_ALIGNMENTS, IMAGE_SIZES, registerRichTextEditor() (+5 more)

### Community 18 - "Blog Post Admin"
Cohesion: 0.17
Nodes (3): PostController, SavePostRequest, Post

### Community 20 - "Video"
Cohesion: 0.18
Nodes (3): Video, {closure#1}(), VideoGallerySections

### Community 21 - "Admin/PageController.php"
Cohesion: 0.25
Nodes (5): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 24 - "Navigation Items and Links"
Cohesion: 0.12
Nodes (7): NavigationLinkType, Page, NavigationItem, {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 26 - "EmailVerificationTest"
Cohesion: 0.09
Nodes (4): AuthenticationTest, EmailVerificationTest, RegistrationTest, TwoFactorChallengeTest

### Community 27 - "Navigation Locations"
Cohesion: 0.19
Nodes (5): NavigationLocation, Footer, Header, NavigationController, NavigationDraft

### Community 29 - "Unsaved Changes Guard"
Cohesion: 0.30
Nodes (14): confirmLeaving(), formsWithUnsavedChanges(), hasUnsavedChanges(), isLivewireNavigateLink(), leaveAfterConfirmation(), onBeforeUnload(), onDocumentClick(), onDocumentSubmit() (+6 more)

### Community 32 - "Composer Scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 33 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.16
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}() (+1 more)

### Community 34 - "LibraryImage"
Cohesion: 0.10
Nodes (7): {closure#1}(), LibraryImageController, Controller, SitemapController, StoreLibraryImageRequest, LibraryImage, SitemapBuilder

### Community 36 - "Localized URL Helpers"
Cohesion: 0.24
Nodes (4): {closure#1}(), LocalizedUrl, {closure#4}(), {closure#2}()

### Community 37 - "Composer Metadata"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 38 - "Gallery Slider and Masonry"
Cohesion: 0.21
Nodes (10): imagesloaded@^5.0.0, masonry-layout@^4.2.2, swiper@12.1.2, imagesloaded, masonry-layout, swiper, FILTER_ORDER, registerArtworkGallery() (+2 more)

### Community 40 - "Composer Dependencies"
Cohesion: 0.18
Nodes (11): require, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, livewire/blaze, livewire/flux, livewire/livewire (+3 more)

### Community 41 - "Composer Dev Dependencies"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint, laravel/sail (+3 more)

### Community 44 - "Small Model Factories"
Cohesion: 0.21
Nodes (4): ArtworkMediumFactory, CategoryFactory, LibraryImageFactory, VideoGroupFactory

### Community 46 - "Illuminate\Http\Request"
Cohesion: 0.16
Nodes (3): {closure#10}(), {closure#8}(), {closure#9}()

### Community 52 - "Optional Native Packages"
Cohesion: 0.22
Nodes (9): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @laravel/multiplex, lightningcss-linux-x64-gnu, @rollup/rollup-linux-x64-gnu (+1 more)

### Community 55 - "Application Bootstrap"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 60 - "Security Settings Page"
Cohesion: 0.29
Nodes (6): closeDeleteModal, confirmDelete, deletePasskey, disable, pages, partials.settings-heading

### Community 61 - "Composer Config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 67 - "2026_12_04_150000_add_type_and_translations_to_pages_table.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#1}(), {closure#2}()

### Community 68 - "VideoPlatform"
Cohesion: 0.23
Nodes (4): VideoPlatform, Vimeo, YouTube, VideoMetadataFetcher

### Community 69 - "Migration: add pending changes to content tables"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 73 - "PageStatus"
Cohesion: 0.18
Nodes (4): PageStatus, Draft, Published, HasPublicationStatus

### Community 75 - "Composer Autoload"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 76 - "Composer Extra"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 87 - "Two-factor Setup Modal"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 93 - "Profile Settings Page"
Cohesion: 0.50
Nodes (3): resendVerificationNotification, pages, partials.settings-heading

### Community 96 - "Favicon"
Cohesion: 0.67
Nodes (3): favicon.svg (circle-square icon on dark rounded tile), Admin Logo (circle-square icon), Dark Mode Color Inversion (prefers-color-scheme)

### Community 183 - "PageType"
Cohesion: 0.20
Nodes (5): PageType, Blog, Gallery, Standard, VideoGallery

### Community 184 - "PublicationState"
Cohesion: 0.25
Nodes (4): PublicationState, Draft, Modified, Published

### Community 185 - "VideoController.php"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 191 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **61 isolated node(s):** `Page`, `Header`, `Footer`, `Draft`, `Published` (+56 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 499 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **151 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Page` connect `Page` to `Form Validation Rules`, `TestCase`, `Gallery Filter Option Admin`, `PageController`, `Illuminate\View\View`, `Publication Status Scopes`, `Pending Changes Workflow`, `Video Groups`, `Blog Post Admin`, `Video`, `Admin/PageController.php`, `Content Models`, `Navigation Items and Links`, `Artwork Controller`, `Search and Sharing Settings`, `User Model and Auth Config`, `LibraryImage`, `Navigation Tests`, `Cookie-free Site Tests`, `Small Model Factories`, `Page Factory States`, `VideoGalleryTest.php`, `Page Factory Closures`, `VideoController.php`, `.renderArtwork`, `Video Factory`, `ReservedPathSegmentsTest.php`, `PublicationState`, `Artwork Factory`, `Navigation Item Factory`, `Post Factory`, `.discardPendingChanges`, `BlogPublicTest`, `PageController`, `PageStatus`, `Database Seeder`?**
  _High betweenness centrality (0.173) - this node is a cross-community bridge._
- **What connects `Page`, `Header`, `Footer` to the rest of the system?**
  _61 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Form Validation Rules` be split into smaller, more focused modules?**
  _Cohesion score 0.09990749306197964 - nodes in this community are weakly interconnected._
- **Why does `LocalizedUrl` connect `Localized URL Helpers` to `Admin Feature Tests`, `Gallery Filter Option Admin`, `Publication Status Scopes`, `Public Routes and Middleware`, `Content Models`?**
  _High betweenness centrality (0.058) - this node is a cross-community bridge._
- **Should `Admin Feature Tests` be split into smaller, more focused modules?**
  _Cohesion score 0.1 - nodes in this community are weakly interconnected._
- **Why does `Video` connect `Video` to `Form Validation Rules`, `PageStatus`, `Illuminate\View\View`, `Page`, `Publication Status Scopes`, `Cookie-free Site Tests`, `Pending Changes Workflow`, `Admin/PageController.php`, `Content Models`, `VideoGalleryTest.php`, `PublicationState`, `VideoController.php`, `User Model and Auth Config`, `Search and Sharing Settings`, `Video Factory`?**
  _High betweenness centrality (0.045) - this node is a cross-community bridge._
- **Should `Fortify Auth Actions` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._