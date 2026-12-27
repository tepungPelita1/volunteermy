# VolunteerMY study notes

Short notes for the localhost demo and the live-code test. Every feature follows the same path:
**Migration → Model → Route → Controller → View.**

## 1. Map of the app

| Feature | Migration | Model | Route (name) | Controller | View |
|---|---|---|---|---|---|
| Accounts + roles | `create_users_table`, `add_role_to_users_table` | `User` (`isAdmin()`, `preference()`) | Breeze `auth.php` | Breeze `Auth\*` | `auth/*` |
| Admin guard | - | - | `admin` middleware alias | `Middleware\EnsureUserIsAdmin` (403 if not admin) | - |
| Role redirect | - | - | `login` | `AuthenticatedSessionController@store` (admin → `/admin`, volunteer → `/dashboard`) | - |
| Preferences | `create_volunteer_preferences`, `add_location_name`, `add_max_hours` | `VolunteerPreference` (JSON casts) | `preferences.edit` GET, `preferences.update` PUT | `PreferenceController` | `preferences/edit` |
| Admin review | `create_opportunities`, `add_min_age` | `Opportunity` (`STATUSES`) | `admin.dashboard`, `admin.opportunities.edit/update/status` | `Admin\OpportunityController` | `admin/opportunities/index`, `edit` |
| Top 10 | - | `Opportunity::scopeWithinRadius()` | `dashboard` | `DashboardController@index` + `Services\FuzzyRanker` | `dashboard`, `components/opportunity-card` |
| Details + redirect (public) | - | - | `opportunities.show` (no login) | `OpportunityController@show` (approved only, else 404; distance only when logged in) | `opportunities/show` |
| Sources | `create_sources` | `Source` (`hasMany` opportunities, scrapeLogs) | `admin.sources` | `Admin\SourceController` | `admin/sources/index` |
| Scrape logs + stats | `create_scrape_logs` | `ScrapeLog` (`belongsTo` source) | `admin.scrape-logs` | `Admin\ScrapeLogController` | `admin/scrape-logs/index` |
| Users | - | `User` | `admin.users` | `Admin\UserController` | `admin/users/index` |
| Landing + browse (public) | - | `Opportunity::scopePublished()` | `/` (`home`, no login) | `OpportunityController@index` (all published listings, cause + state filters, 12 per page) | `welcome`, `components/public-layout` |

Relationships: `User 1-1 VolunteerPreference`, `Source 1-n Opportunity`, `Source 1-n ScrapeLog`.

## 2. How the Top 10 is built (DashboardController)

1. **SQL filter (Haversine):** approved, still upcoming, and within `radius_km` of the volunteer.
   `scopeWithinRadius()` computes `distance_km` in plain SQL:
   `2 · 6371 · ASIN(√(sin²(Δlat/2) + cos(lat1)·cos(lat2)·sin²(Δlng/2)))`. 6371 = Earth radius in km.
2. **Fuzzy score (FuzzyRanker):** two inputs, distance ratio (`distance / radius`) and days left.
   Each is fuzzified into three sets (Near/Medium/Far, Soon/Upcoming/Later), 9 rules fire with AND = min,
   outputs are 90/75/60/30, weighted average gives a 0-100 score (zero-order Sugeno).
3. **PHP filter:** keep the volunteer's causes and free weekdays.
4. **Sort and cut:** score high to low, then nearest (to 0.1 km), then earliest start; a repeating activity
   (same title, organiser and place) keeps its best date only; `take(10)`.

"All nearby" tab = step 1 only, ordered by distance.

## 3. Words to know

- **Eloquent relationship:** `hasOne`, `hasMany`, `belongsTo`; lets you write `$user->preference`.
- **Eager loading:** `with('source')` loads related rows in one extra query instead of one per row (avoids N+1).
- **`withCount('opportunities')`:** adds an `opportunities_count` column with a COUNT subquery.
- **Query scope:** a model method `scopeX()` called as `->x()` on a query.
- **Mass assignment:** only columns in `#[Fillable([...])]` can be set with `create()` / `update()`.
- **Casts:** JSON column ↔ PHP array (`categories`, `available_days`), timestamps ↔ Carbon dates.
- **Route model binding:** `{opportunity}` in the URL becomes an `Opportunity` object (404 if missing).
- **CSRF:** every POST/PUT/PATCH form has `@csrf`; `@method('PUT')` fakes PUT on an HTML form.
- **Validation:** `$request->validate([...])` sends the user back with `$errors` and `old()` input on failure.
- **Middleware:** `auth` (must log in), `admin` (must be admin, else 403). Browse and details have no middleware, so guests can see them.
- **`<x-dynamic-component>`:** picks a component by name at runtime; used on the details page to give guests the public layout and logged-in users the sidebar layout.

## 4. Live-code cheat sheet

### Add a column (e.g. `contact_phone` on opportunities)

```bash
php artisan make:migration add_contact_phone_to_opportunities_table
```

```php
// up()
Schema::table('opportunities', function (Blueprint $table) {
    $table->string('contact_phone')->nullable()->after('organiser');
});
// down()
Schema::table('opportunities', function (Blueprint $table) {
    $table->dropColumn('contact_phone');
});
```

```bash
php artisan migrate
```

Then: add `'contact_phone'` to `#[Fillable]` in `Opportunity`, add a rule in `Admin\OpportunityController@update`
(`'contact_phone' => ['nullable', 'string', 'max:20']`), add an input row in `admin/opportunities/edit.blade.php`,
and show it in `opportunities/show.blade.php`. Check in SQLyog.

### Add a table with full CRUD (e.g. `announcements`)

```bash
php artisan make:model Announcement -mcr   # m = migration, c = controller, r = resource methods
```

1. Migration: `$table->string('title'); $table->text('body'); $table->timestamps();` → `php artisan migrate`
2. Model: `#[Fillable(['title', 'body'])]`
3. Route (inside the admin group): `Route::resource('announcements', AnnouncementController::class);`
   This gives 7 routes: index, create, store, show, edit, update, destroy (`php artisan route:list --path=admin`).
4. Controller:
   - `index`: `Announcement::latest()->get()` → view
   - `store`: `$data = $request->validate([...]); Announcement::create($data); return redirect()->route('admin.announcements.index');`
   - `update`: same with `$announcement->update($data)`
   - `destroy`: `$announcement->delete(); return back();`
5. Views: `admin/announcements/index.blade.php` (table + delete form with `@method('DELETE')`), `create`, `edit` (forms with `@csrf`).
6. Sidebar link in `layouts/navigation.blade.php` with `<x-nav-link :href="route('admin.announcements.index')">`.

### Edit a Blade page

- Text and layout: change the view; Tailwind classes follow `docs/design.md` tokens (`text-muted`, `border-line`, `bg-ink`).
- New Tailwind classes need `npm run dev` running (or `npm run build`) with Node 22.

## 5. Useful commands

```bash
php artisan migrate:fresh --seed   # rebuild DB with demo data
php artisan route:list             # every route, name, controller
php artisan test                   # Pest tests
php artisan tinker                 # try Eloquent queries
```

Seeded accounts (password `password`): `admin@volunteermy.test`, `volunteer@volunteermy.test`.
