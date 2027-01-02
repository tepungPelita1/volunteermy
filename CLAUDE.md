# VolunteerMY: beta development (backend subject)

Talk to the user in **casual Malay**. Code, comments and identifiers in English.

## What this is
Beta of **VolunteerMY**, the web platform from the user's FYP proposal. It is also a **backend subject** assignment. The proposal vault is at `C:\Users\aizam\OneDrive\FYP` and is **READ-ONLY** here: read it for scope, objectives and Lit-Cards; never write development content into it.

System summary: scrape volunteering listings from 3 to 5 Malaysian sites, geocode and clean them, admin reviews and approves, volunteers set location/radius/categories/available days, geofencing (Haversine within radius) then fuzzy rule-based ranking, top 10 on the dashboard, registration via redirect link to the organiser's site.

## How we work (important)
Agreed 2026-12-12 (replaces the old "user types, Claude guides" rule, which was too slow for the deadline):
- **Claude writes the code; the user audits, learns it by reverse engineering, and drills.** The lecturer (sir) will ask for **live coding on localhost** (e.g. add a table or column), so the user must still understand every structure.
- **One phase per chat.** The user starts a new chat for each phase (see "Phases" below). Do only the phase asked for; do not start the next one.
- **Loop for every phase:**
  1. Claude explains the phase plan with a **visual diagram** (files touched, how data flows). No code yet.
  2. The user audits and approves. Change the plan first if they disagree.
  3. Claude writes the code, small and runnable.
  4. The user checks the result in the browser at `http://volunteermy.test`; Claude shows which files changed.
  5. Claude explains along Migration, Model, Route, Controller, View (focus on what sir may ask), then the user does a **small drill typed by hand** (e.g. add a column or field).
  6. **Commit + push to GitHub** (`origin` = `tepungPelita1/volunteermy`, branch `main`), one commit per phase, only after the user has audited it.
- Explanations short: structure first, the "why" in a sentence or two.
- Keep code easy to explain: Blade + Tailwind, Breeze starter kit, no Livewire/React, no heavy abstraction. A service class for Haversine and fuzzy is fine because it is isolated.
- Use the UI/UX skill for design decisions (palette, fonts, layout, mockups); Claude then writes the Blade/Tailwind to match.

## Sir's requirements
1. A **live system link** (deployment).
2. **Localhost** that sir checks, with a **live code test** (add table/column etc.).
3. **Deadline 2026-12-14**: show **localhost deployment** with the full workflow from account creation and login through to the process, plus UI. Live link is not needed that week.

## Tech stack (fixed by the subject)
- **Laravel** (latest compatible with Laragon's PHP), **MySQL**, Blade + Tailwind, Breeze (auth + roles admin/volunteer), Pest for tests.
- Scraper: Laravel Artisan command per source, `Http` facade + Symfony DomCrawler, run by the scheduler.
- Local dev (Windows): **Laragon** (Apache, PHP, MySQL, Composer, Node; same setup as classmates and sir), **SQLyog** to inspect MySQL (127.0.0.1:3306), **Git + private GitHub repo**, VS Code. Switched from Herd + XAMPP on 2026-12-11. Herd and XAMPP MySQL must be stopped (and not auto-start) because they clash on ports 80 and 3306. Run php/composer/artisan from Laragon's Terminal so its PHP is used, not Herd's.
- **Project location: `C:\laragon\www\volunteermy`** (Laravel app + git repo root, served at `http://volunteermy.test`). Claude sessions run from this folder since 2026-12-12; the old `Desktop\VolunteerMY-Dev` folder is retired (older chats are filed under the "VolunteerMY" sidebar section). Laravel Boost is **not** installed: ignore the `<laravel-boost-guidelines>` bootstrap block at the end of this file unless the user asks for Boost. Laragon is v6.0 (no license popup) with PHP 8.4.28 TS and Node 22.24.0 added under `C:\laragon\bin`.
- Laragon 7+ is free for non-commercial use (license popup on start); FYP counts as non-commercial.
- Windows dynamic TCP port range was reset to 49152+ (it started at 1024 and another app grabbed 3306, giving MySQL error 2002). If 2002 comes back, check `netsh int ipv4 show dynamicport tcp` first.
- Write Haversine as plain SQL so it works on MySQL and MariaDB; avoid engine-specific spatial functions.

## Data model (draft)
- `users` (role: admin/volunteer)
- `volunteer_preferences`: location_name, lat, lng, radius_km, categories, available_days
- `sources`: name, base_url, selector config, active, last_scraped_at
- `opportunities`: title, organiser, date, location_text, lat, lng, category, registration_url, status (pending/approved/rejected), source_id, hash (dedup)
- `scrape_logs`: successes, failures, errors (feeds admin statistics)

## Workflows (agreed diagrams)
- **Volunteer:** register, log in, set preferences (location, radius, categories, days), dashboard top 10 (Haversine then fuzzy), opportunity details, redirect to organiser's site.
- **Admin:** log in, manage sources, scraper runs (scheduled), clean + dedup + geocode, review (edit/approve/reject), published to volunteer dashboard. Also: statistics, user management.

## Phases (locked 2026-12-12; target: all done 2026-12-12, demo 2026-12-14)
Already done before the phases: Laragon + Laravel 13 running at `volunteermy.test`, DB connected, Breeze (Blade + Pest), `role` column on `users` + admin/volunteer seeder (committed).

| Phase | What | What the user sees | Drill |
|---|---|---|---|
| 0. Design | Palette, fonts, layout; static mockup of landing, volunteer dashboard, preferences form, admin review (no Laravel code) | The look of the 4 pages | None; approve the look |
| 1. Roles | Finish admin middleware; after login admin goes to `/admin`, volunteer to `/dashboard` | Log in with both accounts, different pages | Add one admin-only route |
| 2. Database | Migrations + models + seeders for `sources`, `opportunities`, `volunteer_preferences`, `scrape_logs` | Tables with dummy data in SQLyog | Add a column to `opportunities` |
| 3. Preferences | Volunteer form: location (lat/lng), radius, categories, days | A form that saves | Add a new field to the form |
| 4. Admin review | Opportunities list, edit, approve/reject | Admin table with buttons | Add a filter or a column to the table |
| 5. Dashboard | Haversine (plain SQL) radius filter, then ranking, top 10 | Top 10 cards with distance | Change the order or add info to the cards |
| 6. Polish + demo | Tidy UI, short study notes, full run from register to redirect | The full flow as sir will see it | Full live-code practice |

If time runs short, keep Phase 6 notes brief; the full demo flow comes first. Scraper and hosting come after the localhost demo.

Status: Phase 0 done (commit 533a89b, pushed 2026-12-12): `docs/design.md` (approved v2: white, Swiss-minimal, Hanken Grotesk, category colour blocks) and `docs/research/volunteer-platform-fields.md`. That commit also already contains the admin middleware, its alias and the `/admin` route.
Phase 1 done (commit b4c42d7, pushed 2026-12-12): role redirect after login (admin `/admin`, volunteer `/dashboard`, admin on `/dashboard` redirected), design.md applied (Tailwind tokens + Hanken Grotesk, split-screen login/register, role-based sidebar with later-phase items disabled via `<x-nav-link :disabled="true">`, empty "Review listings" and "Top 10 near you" pages), drill route `admin.users`, `tests/Feature/Auth/RoleRedirectTest.php`. Every phase from now builds its views to match design.md directly. Landing page stays in Phase 6. Laragon's default Node is v18, which fails `npm run build`; use Node 22 (`C:\laragon\bin\nodejs\node-v22.24.0-win-x64`).
Phase 2 done (commit 4293608, pushed 2026-12-12): migrations `2026_12_12_10000{0..3}` for `sources`, `opportunities` (incl. `description`, `source_url`, unique sha1 `hash` via `Opportunity::makeHash`), `volunteer_preferences` (one per user, `categories`/`available_days` JSON cast to array), `scrape_logs`; models with relationships (`User::preference()` hasOne); `config/categories.php` (10 slugs); `SourceFactory` + `OpportunityFactory` (real MY coordinates, `approved()`/`rejected()` states); seeders give 3 sources, 25 opportunities (18 approved / 5 pending / 2 rejected), 3 scrape logs, volunteer preference (Shah Alam, 25 km). User's drill: `100004_add_min_age_to_opportunities_table`. Lesson: hand-named migration timestamps must stay earlier than real time, or later `make:migration` files sort before them. Seeded accounts use password `password`.
Phase 3 done (pushed 2026-12-12): migration `2026_12_12_100725_add_location_name_to_volunteer_preferences_table`; `config/locations.php` (17 MY towns with lat/lng); `PreferenceController` (`edit`, `update` with inline validation + `updateOrCreate`); routes `preferences.edit` (GET) and `preferences.update` (PUT) in the `auth` group; `resources/views/preferences/edit.blade.php` (Swiss two-column rows, Alpine: town dropdown fills lat/lng, live radius slider 5-50, category and day chips; "Use my location" button only renders when `window.isSecureContext`, because geolocation is blocked on `http://volunteermy.test`); sidebar Preferences link enabled; `tests/Feature/PreferenceTest.php`. User's drill: `101957_add_max_hours_to_volunteer_preferences_table` (`max_hours` 1-40, nullable) through model, validation and a form row. The browser pane cannot load the Vite dev server (`public/hot`), so the user checks the look in their own browser; stop `npm run dev` (or `npm run build`) to use built assets. A dev server started before a new Blade file existed misses its Tailwind classes: restart it. Buttons, inputs and chips switched from pills to `rounded-md` rectangles (user preference, design.md updated).
Phase 4 done (pushed 2026-12-12): `Admin\OpportunityController` (`index` with status tabs + counts via GROUP BY, search/source/category filters via `when()`, `paginate(15)->withQueryString()`; `edit`; `update` with validation; `updateStatus` approved/rejected only, returns `back()`); routes `admin.dashboard` (GET `/admin`), `admin.opportunities.edit|update|status`; `Opportunity::STATUSES`; views moved to `admin/opportunities/index|edit.blade.php`; `tests/Feature/Admin/OpportunityReviewTest.php`. No drills from Phase 4 on (user's choice): Claude builds everything, user gets explanations only.
Phase 5 done (pushed 2026-12-12): no migration. `Opportunity::scopeWithinRadius()` (true Haversine `2*6371*ASIN(SQRT(...))` in `selectRaw` as `distance_km` + `whereRaw <= radius`; works on MySQL and the SQLite test DB); `App\Services\FuzzyRanker` (zero-order Sugeno: distance ratio Near/Medium/Far × days left Soon/Upcoming/Later, 9 rules, min AND, outputs 90/75/60/30 (75 = Medium + Soon, changed 2026-12-27 so distance shows in the score), weighted average to 0-100); `DashboardController@index` (SQL filter, score, then PHP filter on causes + weekday, sort score desc/distance asc, take 10; tabs `?tab=top|nearby`, Past tab dropped); volunteer `OpportunityController@show` (`opportunities.show`, approved only else 404, "Register on organiser's site" opens `registration_url` in a new tab); admin controller aliased `AdminOpportunityController` in `routes/web.php`; `components/opportunity-card.blade.php` (category cover colours, rank badge, match bar); tests `Feature/DashboardTest.php` + `Unit/FuzzyRankerTest.php`. Seeded volunteer gets only 2 Top 10 matches (7 nearby) because of the cause/day filters.
Phase 6 done (pushed 2026-12-12): landing page `welcome.blade.php` (hero + mosaic with a static sample card, How it works, cause tiles from `config/categories.php`, "Go to dashboard" when logged in); read-only admin pages `Admin\SourceController` (`withCount`), `Admin\ScrapeLogController` (stats cards + runs on one page; the duplicate "Statistics" sidebar link was removed 2026-12-27), `Admin\UserController` (replaces the old closure), routes `admin.sources|scrape-logs|users`; sidebar has no disabled items left; `OpportunitySeeder` adds 7 weekend demo listings near Shah Alam (seeded volunteer now gets 7 Top 10 cards; seeded totals 32 / 25 approved); `docs/study-notes.md` + `docs/demo-script.md`; tests `Feature/LandingPageTest.php` + `Feature/Admin/AdminPagesTest.php` Then, at the user's request, public browsing (reverses the old "no public listing" note): `x-public-layout` component (top nav + footer) for guests; `Opportunity::scopePublished()` (approved + upcoming); `/` (`home`) = `OpportunityController@index`: the landing page itself lists every published listing with cause + state filters, paginate 12, links jump to `#opportunities` (no separate browse page and no "Browse" nav link, user's choice); `opportunities.show` moved out of the `auth` group (guests see no distance) and uses `<x-dynamic-component>` (app layout when logged in, public layout for guests); `opportunity-card` shows distance/match only when set; volunteer sidebar "Browse all" links to `/#opportunities`; `Feature/BrowseOpportunitiesTest.php` (68 passing).
UX upgrade + UI review done (commit 2402e15, pushed 2026-12-13; three local commits squashed into one at the user's request). Gaps found by comparing with app.unv.org and volunteerhq.org: landing keyword search `?q=` (title or organiser, OR grouped in an inner `where()`) and `?sort=` (`OpportunityController::SORTS`: soonest/newest/title), live hero stats; Save heart = pivot table `saved_opportunities` (unique user+opportunity), `User::savedOpportunities()` / `Opportunity::savedBy()` belongsToMany, `User::hasSaved()`, `SavedOpportunityController` (`index`, `store` via `syncWithoutDetaching`, `destroy` via `detach`), routes `saved.index|store|destroy` in the `auth` group, `components/save-button.blade.php`, `saved/index.blade.php`, sidebar "Saved"; cards show "Starts in X · Added X ago"; details page has breadcrumb, tag chips, Copy link (clipboard fallback because `http://volunteermy.test` is not a secure context) and a banner. Cover images ("cara 3"): migration `add_image_url_to_opportunities_table` (nullable), accessors `cover_image` (listing `image_url`, else `category_image` = `public/images/categories/{slug}.jpg`) with an `onerror` fallback to the cause photo then the colour, admin edit "Image" field (`nullable|url|max:500`), 3 seeded demo listings with photos in `public/images/opportunities/`; photos are Pexels (Malaysian where one fit), credits in `docs/image-credits.md`. `Opportunity::CATEGORY_COLOURS` is the one category colour map (card + preferences chips). Preferences regrouped into Where / What / When, one 28rem control column, lat/lng behind "Edit coordinates", causes in a 2-column grid, max hours under free days, sticky save bar with a live summary; `[x-cloak]` rule in `app.css`. UI review with the `ui-ux-pro-max` skill: hero buttons follow login state, global toast `components/flash.blade.php` in both layouts (replaces per-view status boxes; skips Breeze profile codes), custom `errors/404|403` via `components/error-page.blade.php` (message only, no buttons, user's choice), "Why this match" tags on Top 10 cards from `FuzzyRanker::explain()` + `DashboardController::WHY_DISTANCE|WHY_TIME`. Tests: `SavedOpportunityTest`, `CoverImageTest`, `UiReviewTest` (87 passing). Local branch `ui-review` (not pushed) is kept for future UI experiments: work there, the user checks, then merge into `main`; bring it up to date with `main` before starting.

Post-consultation plan (2026-12-27): `docs/plan-organisations-notifications.md`, order 10 Calendar, 11 Bell reminder (1 day before), 12 Real scraper, 7 Organisation sign-up, 8 Organisation listings, 9 Email (demo only); the user may reorder. New phases are tried in a worktree with its own database and port first, then merged into `main` once the user approves.
Phase 10 done (2026-12-27): pivot table `calendar_entries` (same pattern as `saved_opportunities`), `User::calendarOpportunities()|inCalendar()|clashesWith()` (same date via `whereDate`), `CalendarController` (`index` month grid built with CarbonPeriod, `store` refuses a clash unless `confirm=1`, `destroy`), routes `calendar.index|store|destroy`, `components/calendar-button.blade.php` on the details page, `calendar/index.blade.php` (free days from Preferences in green, today yellow, clash red, days of other months grey with month name), sidebar Calendar, `tests/Feature/CalendarTest.php`.
Phase 7 done (2026-12-27): third role `organisation`. Table `organisations` (one per user, `registration_type` ros/ssm, unique `registration_no`, private `certificate_path`, status pending/approved/rejected, `rejection_reason`); `User::isOrganisation()|isVolunteer()|homeRoute()|organisation()`; middleware alias `organisation`; `Org\OrganisationController` (`/register/organisation` makes user + organisation in one transaction, `/org` status page, `/org/edit` only after a rejection, resend = pending again); `Admin\OrganisationController` (tabs, email search, certificate view, approve/reject with a required reason); `OrganisationSeeder` (`org@` approved, `pending@` pending, password `password`, sample PDF in `database/seeders/files`). Certificates live on the `local` disk and only the admin route serves them. Admin Users page has role tabs + email search. Commits: one per big feature, small tweaks go inside the feature's commit (user's choice).
Phase 8 done (2026-12-27): approved organisations post their own listings. `opportunities` gets nullable `organisation_id` and `rejection_reason`; `source_id`/`source_url` are now nullable (a listing is either scraped or posted by an organisation); `Organisation::opportunities()`, `Opportunity::organisation()`, `makeHash()` takes a source id or `org-{id}`. `Org\OpportunityController` (resource routes `org.opportunities.*`, middleware `organisation:approved`, own listings only; new and edited listings are always pending; organiser name comes from the account; lat/lng = centre of the chosen town, `config/locations.php` now has `state`). Admin Review page: filter `?source=organisations`, rejecting an organisation's listing needs a reason. Rejecting an organisation sends its approved listings back to pending. Tests: `OrganisationListingTest`.
Phases 11 + 9 done (2026-12-27): bell and demo email share Laravel notification classes (`via()` = `['database', 'mail']`). `App\Notifications\EventReminder` (volunteer, 1 day before a calendar activity) sent by `php artisan reminders:send` (`SendEventReminders`, scheduled daily 08:00 Asia/Kuala_Lumpur in `routes/console.php`; safe to run twice, checks `opportunity_id` + `start_at` in the notification data; run it by hand for the demo) and `ListingReviewed` (organisation, when the admin approves or rejects its listing). Standard `notifications` table; `NotificationController` (`notifications.index|read|read-all`), `components/notification-bell|notification-item`, bell in `layouts/app` (desktop dropdown) and the mobile top bar, none for admins. `MAIL_MAILER=failover`: Mailpit (SMTP 1025, inbox `localhost:8025`, installed at `C:\laragon\bin\mailpit`), else `storage/logs/laravel.log`; no real email is sent. Tests: `NotificationTest`.

Phase 12 done (2026-12-27): real scraper, `Http` + Symfony DomCrawler. `php artisan scrape:run {name?}` (`ScrapeSources`, every Monday 02:00 Asia/Kuala_Lumpur; weekly since 2027-01-02, user's choice) runs every active source, one `scrape_logs` row each; host -> class map in `ScrapeSources::SCRAPERS`, classes in `app/Services/Scrapers` (`Scraper` base with `fetch()` and `nextSession()`, `KecharaScraper`, `FreeTreeScraper`, `SpcaPenangScraper`). A new site needs its own class. Listings are saved as pending via `firstOrCreate` on `hash`, so admin decisions are never overwritten; weekly activities become their next date (a day range like "Monday to Friday" gives one listing per day; the Top 10 shows a repeating activity once, on its best date). No migration. `SourceSeeder` = the 3 real sites (safe to rerun); sample listings sit under the inactive source "Sample listings". Backups: FINCO (no upcoming dates on 2026-12-27) and PAWS (terms forbid republishing, needs written permission). Rejected: Idealist and Eventbrite (terms forbid scraping), Time Auction (403), MIVA (JS-rendered). Tests: `ScraperTest` (fake HTML, never calls the real sites).
Geocoding done (2026-12-27): `App\Services\Geocoder` calls the OpenStreetMap Nominatim REST API (cache 30 days, 1 request per second for the whole site, settings in `config/services.php` `osm`), `GeocodeController` (`GET /geocode?q=`, JSON, `auth` + throttle), `components/map-picker.blade.php` + `resources/js/map-picker.js` (Leaflet, loaded only on pages with a map; reads and writes `name`, `lat`, `lng` of the form around it). Preferences: search, "Use my location" (HTTPS or localhost only), map pin with radius circle; the town dropdown appears only when the search fails. Organisation listings save the pin (else the town centre); town stays for the address and state filter. No migration. Tests: `GeocodeTest` (fake API). Netcentric elements to present: geocoding (REST, done), real-time bell (WebSocket, done on localhost), email (SMTP, Mailpit only so far).
Real-time bell done on localhost (2026-12-28): Laravel Reverb (WebSocket server, `php artisan reverb:start`, 127.0.0.1:8080) + `laravel-echo`/`pusher-js`. `SendBellUpdate` listens to `NotificationSent` (database channel only) and dispatches `BellUpdated` (`ShouldBroadcastNow`: no queue worker; `ShouldRescue`: Reverb off = logged, bell updates on refresh) on the private channel `App.Models.User.{id}` (`routes/channels.php`). `resources/js/bell.js` updates the count, shows `components/bell-toast` and fetches the list from `notifications.latest`. Settings reach the browser through `<meta name="bell">` in `layouts/app`, only when `BROADCAST_CONNECTION=reverb`, so nothing is baked into the build. No migration. Live site: still off, needs Reverb running on the homelab, a tunnel route and `REVERB_BROWSER_*` in its `.env`. The built-in browser pane blocks the WebSocket port; test in a normal browser. Tests: `BellBroadcastTest`.
Timezone (2026-12-27): `config/app.php` is `Asia/Kuala_Lumpur` (was UTC, which kept started listings visible for 8 more hours). Rows created before this have UTC `created_at` values, so "Added X ago" reads 8 hours too old for them.
Category images (2026-12-27): the 10 cause photos in `public/images/categories/` were replaced by flat illustrations that follow design.md (SVG sources in `docs/category-images/`); landing cause tiles use white text on every colour (user's choice).

Live-code drills to practise on each stage: add a column (migration, form field, list), add a table with full CRUD, edit a Blade page. Flow to master: Migration, Model, Route, Controller, View.

## Hosting (live since 2026-12-27)
Live at **https://volunteeer.my** (three e's), on the user's Azure VM `machines` (B2ats_v2: 2 vCPU, 1 GB RAM, 2 GB swap) since 2027-01-02: Docker behind a Cloudflare Tunnel. The homelab keeps a stopped standby copy; never run both tunnels at once, or visitors are split between two databases. This replaces the earlier hosting options (Oracle, free hosts, Laravel Cloud).
- **Every push to `main` that passes the tests goes live by itself**, so a push is a deploy: no manual pull, cache clear or build on the server. `.github/workflows/deploy.yml` builds and tests, then updates the `live` branch; the server (`~/volunteermy/deploy.sh`, cron) checks that branch every minute. Never commit to `live` by hand.
- **Zero-downtime goal (user's choice, 2026-12-28): deploys are blue/green.** The server tests the new version on `/up` and `/`, starts it next to the old one, moves visitors to it, then stops the old one. If the test fails, the old version stays live. First real push through this setup: `1c518a0` (2026-12-28), confirmed live. A VM reboot still takes the site down for a moment.
- **Migrations must also work with the previous version of the code**, because both run for a moment and a failed deploy does not undo migrations. Add columns (nullable or with a default) first; drop or rename in a later push.
- `/up` and `/` must answer 200 without logging in, or no deploy goes through.
- The server uses PHP 8.4, MariaDB 11.4 and `php artisan schedule:work`. The web container has 256 MB RAM and PHP `memory_limit` is 96 MB, so keep heavy work out of web requests.
- Uploads: 4 MB per file, 8 MB per request. Only `storage/` survives a deploy; do not save files anywhere else.
- New `.env` keys must also be added on the server by hand (`app.env`), then `deploy.sh --again`.
- Check a deploy: `gh run list --limit 3`, then `ssh machines "tail -30 ~/volunteermy/deploy.log"`.
- Backups: `machines` makes one daily at 03:30; the homelab copies it at 04:00 (`~/volunteermy/pull-backup.sh`, into `offsite/`, 30 days, log `offsite.log`) with a key that may only read that folder.
- Reverb is not running on the server yet. Server details: `CLAUDE.md` in the server's `volunteermy` folder.

## Rules
- Do not put thesis text here, and do not write anything about development into the OneDrive FYP vault.
- Check facts about free tiers before relying on them; they change often.

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
