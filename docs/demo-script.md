# Localhost demo script (2026-12-14)

About 10 minutes. Run from Laragon's Terminal.

## Before sir arrives

1. Laragon: Start All (Apache + MySQL). Herd and XAMPP stopped.
2. Fresh data: `php artisan migrate:fresh --seed`
3. Built assets: `npm run build` with Node 22 (no `public/hot` file, so the site does not need `npm run dev`).
4. Open `http://volunteermy.test` and SQLyog (127.0.0.1:3306, database `volunteermy`).
5. Optional: `php artisan test` to show all tests pass.

## Part 1: new volunteer (register to organiser's site)

1. **Landing** `/` as a guest: explain the idea, scroll to **Upcoming opportunities** (every approved listing),
   try the cause/state filters, open one listing (no distance yet, organiser link works). Then **Sign up**.
2. **Register**: name, email, password → lands on `/dashboard`, which says "Set your preferences first".
   SQLyog: new row in `users` with `role = volunteer`.
3. **Preferences**: pick a town (lat/lng fill in), radius 25 km, causes (Food & Hunger, Education, Community),
   days Sat + Sun → Save. SQLyog: row in `volunteer_preferences`, JSON in `categories`.
4. **Top 10**: cards ranked by match score, each showing distance in km. Switch to **All nearby** to show the
   Haversine radius result before the cause/day filter and ranking.
5. **Details**: open a card → **Register on organiser's site** opens the organiser's link in a new tab.

## Part 2: admin

1. Log out, log in as `admin@volunteermy.test` / `password` → goes straight to `/admin` (role redirect).
   Try opening `/dashboard` as admin: redirected back to `/admin`.
2. **Review**: Pending tab with counts, search + source + category filters. **Edit** a listing (fix a title),
   then **Approve** it. Show it moves to the Approved tab.
3. Log back in as the volunteer (or keep a second browser open): the approved listing appears if it is inside the radius
   and matches causes/days.
4. **Sources**: the three real websites (On) and the sample listings (Off), with listing counts.
   Run `php artisan scrape:run` in the terminal (about 1 minute, needs internet), then refresh **Review**: the new
   listings are under Pending. Run it again: 0 new, because the hash stops duplicates.
5. **Scrape logs**: statistics cards (listings, approved, pending, volunteers, scraped OK, failures) and the runs table.
6. **Users**: the new volunteer from Part 1 shows with their preference summary.
7. Volunteer trying `/admin/users` gets **403** (admin middleware).

## Part 3: live code (if asked)

Follow `docs/study-notes.md` section 4: add a column, or add a table with CRUD. Show the result in SQLyog and the browser.

## If something breaks

- MySQL error 2002: check `netsh int ipv4 show dynamicport tcp` (range must start at 49152) and that nothing else owns port 3306.
- Page has no styling: run `npm run build` with Node 22, delete `public/hot` if it exists.
- New Tailwind class not applied: restart `npm run dev`.
