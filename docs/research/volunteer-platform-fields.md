# Volunteer platform fields: what other sites collect

Research for VolunteerMY (beta). It answers one question: what data do volunteering platforms collect from (a) volunteers, (b) organisers and (c) each opportunity listing, and what does that mean for VolunteerMY's tables and pages.

- **Date accessed for every source below:** 2026-12-12.
- **Method:** I read only public pages: home pages, listing pages, help/FAQ pages, public API docs, and the HTML/JS a public page sends to the browser. I created no accounts and submitted no forms. Where a sign-up form was public, I read its field names from the page HTML without submitting it.
- **Legend:** **[V]** = verified on the site's own page or API docs. **[2nd]** = taken from a secondary source (news article or search summary); treat it as weaker. **[NV]** = could not verify.

---

## 1. Site access summary

| Site | Reachable by script? | Notes |
|---|---|---|
| iVolunteer (ivolunteer.com.my) | **No**: DNS does not resolve (`ENOTFOUND`) | The domain seems to be gone. No current Malaysian platform by this name was found. **[NV]** |
| iM4U (im4u.my) | Page loads but is empty | Secondary sources say iM4U went dormant after 2018. **[2nd]** (https://wikimili.com/en/1Malaysia_for_Youth) |
| Malaysian Red Crescent (redcrescent.org.my) | **No**: reCAPTCHA "Bot Verification" page | Their volunteer matching now runs in the **MySukarela** mobile app (no web listing found). |
| MERCY Malaysia (mercy.org.my) | Yes (WordPress) | No public listing; registration goes to a login-protected VMS. |
| Kechara Soup Kitchen (kechara.com) | **No**: HTTP 403 | Kechara does post roles on Deedmob (see below). |
| JKM eKomuniti (komuniti.jkm.gov.my) | Yes | Government volunteer and welfare-NGO registry. Public sign-up form fields can be read. |
| **Deedmob** (volunteer.deedmob.com) | **Yes**: server-side HTML with embedded JSON | Hosts many Malaysian NGOs (MAD Movement, Kechara, World Vision MY, AWAM, MyBIM). **Best Malaysian scraping candidate found.** |
| World Vision Malaysia | Yes | No listing; email notification plus a Deedmob "General Volunteer Registration". |
| Time Auction (timeauction.org/opportunities/kuala-lumpur) | **No**: HTTP 403 | Has a KL listing page, but its fields could not be checked. **[NV]** |
| VolunteerMatch (volunteermatch.org) | **No**: connection timeout | Since early 2025 VolunteerMatch is "powered by Idealist", so Idealist was studied instead. |
| Idealist (idealist.org) | Partly: search results are JS-rendered (Algolia) | Filter labels and taxonomies were read from the public JS bundle. |
| Do-it.org (UK) | **No**: connection refused | It now appears as **Doit Life** (doit.life); help docs were readable. |
| Volunteer.gov | **No**: Salesforce page fails to render without JS | **[NV]** |
| AmeriCorps (americorps.gov) | **No**: HTTP 403 | **[NV]** |
| Points of Light Engage | Partly: search is JS-rendered | FAQ readable. |
| Golden (goldenvolunteer.com) | Marketing page only | No public field list. |
| Catchafire (catchafire.org) | **No**: HTTP 403 on site and help centre | Search summaries only **[2nd]**. |
| GoVolunteer (AU) / SEEK Volunteer (volunteer.com.au) | **No**: 403 / Cloudflare "Just a moment" challenge | **[NV]** |
| Benevity Spark API (developer docs) | Yes | Public API docs with a full opportunity object. Useful reference schema. |

---

## 2. Per-site findings

### 2.1 Deedmob (hosts many Malaysian NGO listings) [V]

Pages studied:
- https://www.volunteer.deedmob.com/o/The-Assembly-Soup-Kitchen-TASK/opportunities/Saturday-Soup-Kitchen/57003
- https://www.volunteer.deedmob.com/o/madmovement/opportunities/SELANGOR--PUTRAJAYA-Volunteer-Facilitators-Needed/116086
- https://www.volunteer.deedmob.com/o/World-Vision-Malaysia/opportunities/General-Volunteer-Registration/67531
- https://www.volunteer.deedmob.com/robots.txt

**Listing fields shown on the page:** title, organisation (name, logo, about, website URL), type ("Volunteering", "One-off" or "Organisation role"), start/end date and time, hours (e.g. "2–4 hrs"), full street address with city and postcode, "Open in Google Maps" link, venue/getting-there note, cause tags (e.g. "Community & family", "Education", "Refugees & minorities", "Zero hunger", "Youth work", "Children"), UN SDG tags, languages (e.g. "English, Malay"), skills/requirements (free text in the description), contact person name, and a registration-closed notice when expired.

**Fields in the embedded page JSON** (raw HTML of listing 57003): `date_starting`, `date_ending`, `address`, `coordinates {lat, lng}`, `city`, `postcode`, `country_code` ("my"), `timezone` ("Asia/Kuala_Lumpur"), `capacity` (20), `capacity_enforced`, `hours_min`, `hours_max`, `causes` (IDs), `sdgs` (IDs), `subtype` ("one_off"), `commitment_frequency` ("once"), `from_home` (remote flag), `flexible_location`, `suitable_for_groups`, `required_availability`, `application_flow` ("apply"), `external_url` (null here), `published`, `expired`, `organization {name, slug, url, about}`, `organizer {full_name}`.

**Registration method:** on-platform "apply" flow (`application_flow: "apply"`), with an `external_url` field for listings that send people elsewhere.

**Scraping notes:** the server sends the full HTML, plus JSON that already holds **lat/lng**, dates, capacity and cause IDs, so no geocoding is needed for these listings. robots.txt allows opportunity pages (it disallows `/users/`, `/admin`, `/profile` and so on) and sets `Crawl-delay: 10` for ClaudeBot. Many Malaysian listings found were expired (2022 to mid-2026), so the number of live listings may be small. **[V]**

### 2.2 JKM eKomuniti (Department of Social Welfare) [V]

Pages: https://komuniti.jkm.gov.my/ , https://komuniti.jkm.gov.my/register?jenis_pengguna=1 , https://komuniti.jkm.gov.my/soalan-lazim

**Sign-up form fields** (read from HTML, not submitted): `jenis_pengguna` (user type: "Pertubuhan Sukarela Kebajikan (PSK)" or "Sukarelawan"), `nama_psk` (organisation name as on registration certificate), `no_ros` (ROS / foundation registration number), `name` (full name as on IC), `no_kp` (IC number), `email`, `password`, `password_confirmation`, captcha.

**Volunteer eligibility (FAQ):** Malaysian citizen aged **18 and above**; willing and interested; physically and mentally fit; **no criminal record**. Duty times are "subject to need" and agreed with the district coordinator, so there is no availability field at sign-up. Transport is not provided.

**Organiser requirement:** only PSKs registered with ROS (Societies Act 1966) or under the Care Centres Act 1993 can create a profile.

**Activity types (FAQ):** community development, home help, institutional help, disaster management. The FAQ also lists 10 volunteer roles (facilitator, escort, carer, tutor, educator, motivator, and so on).

**Listings:** no public opportunity listing. It is a registry and needs-matching system, so it is **not a scraping source**.

### 2.3 MERCY Malaysia [V]

Pages: https://mercy.org.my/get-involved/ , https://hss.mercy.org.my/mercy-start/volunteer , https://vms.mercy.org.my/v2/

- Two volunteer types: **medical** and **non-medical** (get-involved page). The HSS page describes HQ/event admin work vs field missions.
- Requirements: **18 or older**; support the mission; code of conduct; physically and mentally fit; training before field deployment. MERCY reviews each application and can accept or reject it.
- Registration: "Register Now" leads to a login-protected Volunteer Management System (email + password login). The registration form fields were not visible without going further. **[NV]**
- No public listing of missions with dates or locations. Calls are posted as image banners (e.g. a 2026 "Call for medical volunteers – Gaza" banner on the home page). **Not a good scraping source** (images, no structured fields).

### 2.4 Malaysian Red Crescent / MySukarela

- The website returns a reCAPTCHA bot-check page (https://www.redcrescent.org.my/volunteer). **[V: blocked]**
- MRCS launched **MySukarela**, a mobile app that matches volunteers with NGO, corporate and event needs "based on preferred location and time" (news, 7 Dec 2021: https://www.thevibes.com/articles/lifestyles/49068/malaysian-red-crescent-society-launches-mysukarela-malaysias-first-volunteering-app). **[2nd]** It is app-only, with no web listing found, so it is **not a scraping source**.
- Note that location + time preference is the same matching idea as VolunteerMY.

### 2.5 World Vision Malaysia [V]

Page: https://content.worldvision.com.my/en/get-involved/as-volunteer

- Roles: office/admin (data entry, filing, packing; minimum 4 hours on weekdays) and events (photography, videography, logistics, set-up).
- Opportunities are announced by **email to registered volunteers**, with no public listing. A "General Volunteer Registration" also exists on Deedmob (expired, "Flexible location", "Flexible hours"; causes "Poverty reduction", "Community & family").

### 2.6 YMCA KL and other Malaysian NGO pages [V]

- YMCA KL (https://ymcakl.com/volunteer/): roles per programme, short/long term, "3 to 8 hours per session", "weekends preferred"; **18+** for most programmes; opportunities posted on the website/Facebook; contact by email.
- Kechara Soup Kitchen: own site blocked (403). A news summary says weekend food distribution in KL, booked online, minimum age 12. **[2nd]** (https://thestar.com.my/metro/metro-news/2023/08/19/volunteering-to-build-caring-communities)
- Government uniformed volunteering (RELA, APM Civil Defence, Rakan Muda ages 15–30) is listed on malaysia.gov.my, but that site returned 403 to scripts. **[2nd]** (https://www.malaysia.gov.my/en/personas/volunteers)
- KBS planned a "Volunteer Malaysia 2027" portal for SEA Games volunteers (27,000 needed), opening 5 Dec 2026. **[2nd, NV]** (https://says.com/my/seismik/peluang-jadi-sebahagian-sejarah-temasya-serantau-sukan-sea-2027-cari-27000-sukarelawan)

**Pattern on Malaysian NGO sites:** most NGOs do not publish structured listings. They use a general registration form (Google Form, own VMS, Deedmob) and then contact volunteers. Structured, dated, located listings mostly live on aggregators (Deedmob, Idealist, Time Auction).

### 2.7 Idealist (and VolunteerMatch, which it now powers) [V]

Pages: https://www.idealist.org/en/help/how-do-i-search-for-volunteer-opportunities-on-idealist , https://idealist.org/en/help/how-do-i-post-a-volunteer-opportunity , https://www.idealist.org/en/help/how-do-i-change-the-application-requirements-in-my-volunteer-listing , https://www.idealist.org/volunteermatch , https://idealist.org/en/open-network-api , public JS bundle `app-*.js` loaded by https://www.idealist.org/en/volunteer

- **VolunteerMatch merged into Idealist in "early 2025"**. VolunteerMatch listings now cover 56 cause areas (idealist.org/volunteermatch).
- **Volunteer search filters** (help page plus filter keys in the JS bundle): keyword ("Search by keyword, skill, or interest"); **Date** (single date or range, `actionDate`); **Location Type** (On-site / Hybrid / Remote); **Location + Radius** (5, 10, 15, 25, 60, 100 miles, or "Entire Country"; radius only after picking a city); **Cause Areas** (multi-select); **Skills** (multi-select, `functions`); **Good For** (`welcome`: Families, Teens, Public Groups, International Volunteers, Age 55+, Private Corporate Groups); **Recency** (Past 24 hours / week / month); **Show only Done in a Day**; Listing Language; Source.
- **Sorting:** "Best Match" (default; ranks by how well a listing fits the selected filters) or "Newest" (by posting date).
- **Posting a listing (organiser side):** time commitment, description, location, plus "Where should candidates apply?" which is either **on Idealist** (name + email required, plus optional screening questions: short text, file, URL, checkboxes, multiple choice, phone, acknowledgement) or **external** (organisation's own website or email). Optional end date auto-hides the listing. A notification contact is assigned.
- **Organiser requirements:** an approved organisation profile; admin access; for-profit types cannot post volunteer listings.
- **Cause Areas taxonomy (56, from the JS bundle):** Agriculture; Animals; Arts & Music; Children & Youth; Civic Engagement; Climate Change; Communications Access; Community Development; Conflict Resolution; Consumer Protection; Crime & Safety; Disability; Disaster Relief; Economic Development; Education; Energy; Entrepreneurship; Environment & Sustainability; Family; Financial Literacy & Personal Finance; Health & Medicine; Housing & Homelessness; Human Rights & Civil Liberties; Hunger, Food Security; Immigrants or Refugees; International Relations; Job & Workplace; Legal Assistance; LGBTQ; Media; Men; Mental Health; Microfinance; Philanthropy; Policy; Poverty; Prison Reform; Race & Ethnicity; Religion & Spirituality; Reproductive Health/Rights; Research & Social Science; Rural Areas; Science & Technology; Seniors & Retirement; Sexual Abuse & Human Trafficking; Sports & Recreation; Substance Use & Addiction; Travel & Hospitality; Transparency & Oversight; Transportation; Urban Areas; Veterans; Victim Support; Volunteering; Water & Sanitation; Women.
- **API:** a Listings API and Apply API exist, but the docs are behind a partner inquiry, so field names could not be checked. **[NV]**
- **Scraping:** search results are rendered by JS (Algolia). Not a target for VolunteerMY anyway (few Malaysian listings).

### 2.8 Doit Life (formerly Do-it.org, UK)

- do-it.org refused connections. doit.life describes itself as a UK volunteering database run by Doit Life and the Doit Foundation (https://doit.life/). Whether it is Do-it.org's successor is not stated on the page. **[NV]**
- **Filters** (help article https://intercom.help/doitlife/en/articles/9979381-finding-the-right-opportunities): keyword; **Activity Type** ("Events", "Team Events", "Actions", "Ongoing Opportunities"); **Causes** (examples: "Art and culture", "animals"); **Workspace & Location** ("In-person" / "From Home" plus a **distance slider**); **Time Frame** (date range). **[V]**
- **Profile:** skills and interests "to receive more relevant opportunity suggestions". **Event cards show distance from you.** **[V]**

### 2.9 Points of Light Engage (US) [V]

- Search by keyword, location, cause and interest; covers in-person, virtual and family-friendly; one-time, ongoing and family opportunities (https://www.pointsoflight.org/volunteer/). Search results are JS-rendered (https://engage.pointsoflight.org/search/i).
- **Catalogue is aggregated** ("volunteer opportunity aggregation services of All For Good"), which is similar to VolunteerMY's scrape-and-approve model (https://engage.pointsoflight.org/faqs).
- **Organiser requirements:** only registered 501(c)(3) nonprofits; found by name/city/street; may need the 9-digit EIN; magic-link email sign-in (no password).
- The Points of Light stories filter uses 16 cause areas: Youth Health & Well-Being; Youth Education; Seniors Health & Well-Being; Seniors Education; Military & Veterans Services; Immigrant & Refugee Services; Hunger & Food Insecurity; Homelessness & Poverty; Health; Environmental Services; Disaster Preparedness, Response, & Recovery; Community Building; Community; Arts & Culture; Animal Welfare; Adult Health & Well-Being (https://www.pointsoflight.org/).

### 2.10 Benevity Spark API (reference schema) [V]

Page: https://developer.benevity.org/guides/spark-api/search-volops.html

- **Search parameters:** `q`, `search_location` (lat,lng; used to rank by relevance), `filter[starts_before]`, `filter[ends_after]`, `filter[has_location]` (physical vs virtual), `filter[interests]`, `filter[skills]`, `filter[minimum_open_spots]`, `filter[temporal_type]` (`ongoing` / `time_bounded`).
- **Opportunity object:** `id`, `status`, `featured`, `start_timestamp`, `end_timestamp`, `time_zone`, `title`, `description`, `location_notes`, `cause_id`, `cause_name`, `image_url`, `address {name, street, city, state, postcode, country}`, `geo_coordinates {latitude, longitude}`, `interests`, `skills`, `characteristics`, `shifts[] {shift_name, signups_max, signups_remaining, start/end_timestamp, allow_guests, accept_waitlist}`, `score` (relevance).

### 2.11 Catchafire (skills-based, US) [2nd]

Its own site and help centre returned 403. From search summaries of its help pages (https://help.catchafire.org/en/articles/1963889-for-volunteers-completing-your-personal-bio , https://www.catchafire.org/howitworks/volunteers):
- The profile acts like a résumé: experience, skills, interests, LinkedIn. "Project Preferences" sets **default skills and cause areas**, which drive the "Find a Project" page.
- Marketing pages cite about 24 cause areas and 35 skill sets. Formats are a 1-hour call or a longer project. Suggestions are sent to the dashboard and by email. **[2nd]**

### 2.12 Australia: GoVolunteer / SEEK Volunteer [NV]

- Both blocked (403 / Cloudflare challenge). Volunteering Victoria says most platforms let you filter by **time commitment, area of interest/activity type, distance you are willing to travel, and time of day you are available** (https://www.volunteeringvictoria.org.au/for-volunteers/volunteering-platforms/). **[V for that page]**

### 2.13 VolunteerMatch, Volunteer.gov, AmeriCorps, Golden [NV]

- VolunteerMatch timed out. Its legacy API docs (impactonline wiki) returned 404. A search summary of the partner wiki mentions `location` (required), `virtual` boolean, radius in miles, and categories/`greatFor`/`keywords` inputs **[2nd, NV]**.
- Volunteer.gov is a Salesforce site that does not render without JS; AmeriCorps returned 403.
- Golden (https://www.goldenvolunteer.com/) is volunteer-management software (shifts, scheduling, waivers, background checks). The marketing page lists no public field set.

---

## 3. Comparison table

Legend: Y = present, N = absent/not offered, ? = not verifiable, free = only in free-text description.

### 3a. Volunteer sign-up and preference fields

| Field | JKM eKomuniti | MERCY | MySukarela | Idealist | Doit Life | Catchafire | Points of Light |
|---|---|---|---|---|---|---|---|
| Name + email + password | Y (+ IC no.) | Y (login) | ? | Y | Y | Y | ? |
| National ID / IC | **Y** | ? | ? | N | N | N | N |
| Age / age gate | 18+ citizen | 18+ | ? | "Good For: Teens / Age 55+" filter | N | N | family-friendly |
| Location | N (district office) | N | Y (preferred location) | Y (city + radius) | Y (distance slider) | N (remote) | Y |
| Radius / distance | N | N | ? | Y (5–100 mi) | Y | N | ? |
| Causes / categories | N | medical / non-medical | ? | Y (56) | Y | Y (~24) | Y |
| Skills | N | Y (skill sets used to place) | ? | Y | Y | Y (~35) | ? |
| Availability (days/times) | N (agreed later) | N | Y (preferred time) | date filter only | date range | call vs project | ? |
| Remote preference | N | N | ? | Y (On-site/Hybrid/Remote) | Y (In-person/From Home) | all remote | Y (virtual) |
| Languages | N | N | ? | listing language | N | N | N |

### 3b. Opportunity listing fields

| Field | Deedmob (MY NGOs) | Idealist | Benevity API | Doit Life | MERCY / WV / YMCA (MY NGO sites) |
|---|---|---|---|---|---|
| Title | Y | Y | Y | Y | free (banners/text) |
| Organiser + org URL | Y | Y | Y (cause_name) | Y | (self) |
| Start/end date-time | Y | Y | Y | Y | rarely |
| One-off vs recurring | Y (`subtype`, `commitment_frequency`) | "Done in a Day" | Y (`temporal_type`) | Y (Events vs Ongoing) | free |
| Hours / duration | Y (`hours_min/max`) | time commitment | shifts | ? | free (e.g. "min 4 hrs") |
| Location text / address | Y | Y | Y | Y | free |
| Coordinates (lat/lng) | **Y** (in page JSON) | ? (Algolia) | **Y** | distance shown | N |
| Remote / virtual flag | Y (`from_home`) | Y (location type) | Y (`has_location`) | Y | N |
| Category / cause | Y (causes + SDGs) | Y (56) | Y (cause + interests) | Y | medical / non-medical |
| Skills required | free | Y | Y | ? | free |
| Age minimum | N (not seen) | "Good For" | ? | ? | 18+ stated |
| Spots / capacity | Y (`capacity`) | N | Y (`signups_remaining`) | ? | N |
| Languages | Y | Y | N | N | N |
| Registration method | on-site apply or `external_url` | on-site or external URL/email | shifts sign-up | on-site | own form / VMS / email |
| Contact person | Y | Y (notification contact) | N | ? | email |
| Expiry / status | Y (`expired`, closed notice) | end date auto-hides | `status` | ? | N |

### 3c. Search filters offered

| Filter | Idealist | Doit Life | Points of Light | Benevity | AU platforms (generic) |
|---|---|---|---|---|---|
| Keyword | Y | Y | Y | Y | ? |
| Location + radius/distance | Y | Y | Y | ranks by lat,lng | Y |
| Cause / category | Y | Y | Y | Y (interests) | Y |
| Date / time frame | Y | Y | ? | Y | time of day |
| Remote / in-person | Y | Y | Y | Y | ? |
| Skills | Y | via profile | ? | Y | ? |
| Good for (age/family/groups) | Y | N | family-friendly | N | ? |
| One-off vs ongoing | Done in a Day | activity type | one-time / ongoing | temporal_type | time commitment |
| Sort | Best Match / Newest | (matching) | ? | relevance score | ? |

---

## 4. Synthesis for VolunteerMY

### 4.1 Key observations

1. **Location + radius + cause is the universal core.** Every platform with a search UI offers location with a radius or distance (Idealist 5–100 mi, Doit Life slider, Volunteering Victoria's generic list). VolunteerMY's `lat`, `lng`, `radius_km`, `categories` matches this.
2. **Availability is rarely a stored volunteer field.** Most sites filter by a date range at search time instead (Idealist, Doit Life). MySukarela matches on preferred time, and AU platforms filter by time of day. Storing `available_days` is still a reasonable, slightly ahead-of-the-pack choice, but it only works if each opportunity has a date (or weekday) to compare against.
3. **Remote/virtual is a standard flag** (Idealist, Deedmob `from_home`, Benevity `has_location`, Doit Life "From Home"). Remote listings have no lat/lng, so the Haversine filter must either skip them or let them through.
4. **Registration is either on-platform or an external link.** Idealist and Deedmob both support an "external URL" mode. VolunteerMY's redirect-only `registration_url` is a normal, accepted pattern.
5. **Aggregation is a real model:** Points of Light Engage is built on aggregated listings (All For Good), which supports VolunteerMY's scrape, approve, publish design.
6. **Malaysian NGOs mostly do not publish structured listings** (MERCY: banners plus VMS; World Vision: email; JKM: registry). Of the Malaysian sources found, **Deedmob is the only one with server-rendered, structured, geocoded listings**. Many of its listings are expired, so the scraper must handle a `date_ending` in the past.
7. **Age minimum matters in Malaysia:** 18+ for JKM, MERCY and most YMCA programmes; 12+ for Kechara [2nd]. It is worth capturing as an optional listing field later.

### 4.2 Recommended minimal field set

Kept consistent with the draft data model. "Must for demo" = needed for the 2026-12-14 localhost demo flow; "Later" = after the demo.

#### `users`
| Field | Status | Note |
|---|---|---|
| name, email, password | Must (Breeze) | |
| role (admin/volunteer) | Must (done) | |

#### `volunteer_preferences`
| Field | Status | Note |
|---|---|---|
| user_id | Must | FK, one row per volunteer |
| lat, lng | Must | from a map pick or a "use my location" button |
| radius_km | Must | offer preset choices (5, 10, 25, 50, 100); every platform uses presets or a slider |
| categories | Must | JSON array of category slugs (or a pivot table later) |
| available_days | Must | JSON array, e.g. `["sat","sun"]`; matched against the opportunity date's weekday |
| location_label (e.g. "Shah Alam") | Later | text shown back to the user; easier than showing raw coordinates |
| include_remote (bool) | Later | lets remote listings bypass the radius filter |
| skills | Later | Idealist / Catchafire style |
| min_age-related flags | Later | not a preference; see opportunity `min_age` |

#### `opportunities`
| Field | Status | Note |
|---|---|---|
| title | Must | |
| organiser | Must | text for now; an `organisers` table later |
| date | Must | use `start_at` (datetime); add `end_at` later |
| location_text | Must | raw address from source |
| lat, lng | Must | nullable (remote or not yet geocoded) |
| category | Must | one slug from the list in 4.3 |
| registration_url | Must | redirect target |
| status (pending/approved/rejected) | Must | admin review |
| source_id | Must | FK to sources |
| hash | Must | dedup, e.g. sha1(source_id + title + date + organiser) |
| description | Must (short) | the details page needs something to show; nullable |
| source_url | Must (cheap) | the page it was scraped from; admin needs it to check a listing |
| end_at | Later | multi-day events (Deedmob has start/end) |
| is_remote | Later | Deedmob `from_home`, Idealist location type |
| state / city | Later | useful filter in Malaysia (Selangor, KL, Penang...) |
| min_age | Later | 18+ is common in MY |
| capacity | Later | Deedmob/Benevity have it; rarely shown elsewhere |
| recurrence (one_off/recurring) | Later | Deedmob `subtype` / Benevity `temporal_type` |
| skills, languages | Later | |
| contact_name / contact_email | Later | |
| image_url | Later | nicer cards |
| expires_at / is_expired | Later | hide past events; can be computed from date for the demo |

#### `sources`
| Field | Status | Note |
|---|---|---|
| name, base_url | Must | |
| active (bool) | Must | |
| last_scraped_at | Must | |
| selector config (JSON) | Must | CSS selectors, or `"type":"json-embedded"` for Deedmob-style pages |
| scrape_type (html/json) | Later | Deedmob's data sits in embedded JSON, not only HTML |
| crawl_delay_seconds | Later | respect robots.txt (Deedmob asks for 10 s) |
| default_category | Later | for single-cause sources (e.g. a soup kitchen = Hunger) |

#### `scrape_logs`
| Field | Status | Note |
|---|---|---|
| source_id, started_at, finished_at | Must | |
| successes, failures | Must | counts (new / skipped as duplicate / failed) |
| errors (text/JSON) | Must | |

### 4.3 Recommended category list (10, suited to Malaysia)

Derived by merging Idealist's 56 cause areas, Deedmob's tags seen on Malaysian listings, Points of Light's 16, and the Malaysian NGO roles above (JKM welfare, MERCY disaster/medical, soup kitchens, refugee schools, animal shelters, MAD youth programmes).

| # | Slug | Label (EN / BM) | Maps from |
|---|---|---|---|
| 1 | `community` | Community & Welfare / Komuniti & Kebajikan | Community Development, Family, Poverty; JKM welfare |
| 2 | `education` | Education & Tutoring / Pendidikan | Education, refugee schools, Quality education |
| 3 | `children-youth` | Children & Youth / Kanak-kanak & Belia | Children & Youth; MAD Movement, YMCA |
| 4 | `elderly` | Elderly Care / Warga Emas | Seniors & Retirement; old folks' homes |
| 5 | `hunger` | Food & Hunger / Makanan & Kebuluran | Hunger, Food Security; soup kitchens, food banks |
| 6 | `health` | Health & Medical / Kesihatan & Perubatan | Health & Medicine, Mental Health; MERCY medical |
| 7 | `disaster` | Disaster Relief / Bantuan Bencana | Disaster Relief; floods (banjir), MERCY, MRCS |
| 8 | `environment` | Environment & Climate / Alam Sekitar | Environment & Sustainability, Climate Change; tree planting, beach clean-ups |
| 9 | `animals` | Animal Welfare / Kebajikan Haiwan | Animals; animal shelters |
| 10 | `disability-inclusion` | Disability & Inclusion / OKU & Keterangkuman | Disability, Immigrants or Refugees, Communications Access (e.g. MyBIM sign language) |
| (opt) 11 | `events` | Events & Fundraising / Acara | event crew, booths (World Vision, Kechara booth events) |
| (opt) 12 | `other` | Other / Lain-lain | catch-all for unmapped scraped tags; admin re-categorises during review |

Tip: keep categories in a small `categories` table (slug, name) or a PHP enum/config array so a scraped tag can be mapped to a slug at clean-up time. A seeded table is also a good live-code drill target.

### 4.4 Filters users commonly expect (ranked by how often they appeared)

1. **Location + radius/distance** (all platforms). VolunteerMY: preferences plus Haversine (Phase 5).
2. **Category/cause** (all platforms). VolunteerMY: preferences.
3. **Date / time frame** (Idealist, Doit Life, Benevity). VolunteerMY: `available_days` plus hiding past dates.
4. **Remote vs in-person** (Idealist, Doit Life, Points of Light, Benevity). Later.
5. **Keyword search** (Idealist, Doit Life, Points of Light, Benevity). Cheap `LIKE` search; later.
6. **One-off vs ongoing** (Doit Life, Benevity, Deedmob, Idealist "Done in a Day"). Later.
7. **Skills** and **Good for (age/family/groups)**. Later; lower priority.

Ranking: Idealist's default "Best Match" ranks by fit to filters, with "Newest" as the alternative; Benevity ranks by a relevance `score` with `search_location`; Doit Life shows distance on each card. This supports VolunteerMY's plan: **filter by radius first, then rank by a fit score (fuzzy), and show distance on each card.**

### 4.5 Scraping candidates (Malaysia)

| Candidate | Verdict | Why |
|---|---|---|
| Deedmob Malaysian org pages | **Good** | server-rendered HTML plus embedded JSON with lat/lng, dates, causes, capacity; robots.txt allows opportunity pages (10 s crawl delay). Watch for many expired listings. |
| Idealist (Malaysia filter) | Weak | JS/Algolia search, few MY listings; API needs a partner agreement. |
| Time Auction KL | Unknown | 403 to scripts. [NV] |
| MERCY / MRCS / Kechara / World Vision own sites | Poor | bot checks, 403, image banners, or no listing at all. |
| JKM eKomuniti | Not applicable | registry, no listings. |

**Not verified / open questions:** iVolunteer Malaysia's current status (domain dead); MySukarela fields (app-only); MERCY VMS registration fields; VolunteerMatch, Catchafire, GoVolunteer, SEEK Volunteer and AmeriCorps pages (blocked). The Idealist Listings API field names are not public.
