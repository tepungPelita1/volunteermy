# DRAF: Tambahan selepas konsultasi (organisasi + email notifications)

> Status: **draf untuk dibaca**, belum ada kod. Keputusan terkini (2026-12-27) ada di Seksyen 6. Konsultasi hanya sentuh UI (dah siap) dan workflow (draf ini).

Lima tambahan:
1. **Workflow baru**: ada aktor ketiga, *Organisation*, selain Volunteer dan Admin.
2. **Organisasi daftar sendiri**: organisasi boleh register, admin luluskan, lepas tu organisasi boleh post listing sendiri (bukan scraped saja).
3. **Email notifications**: sistem hantar email bila ada benda penting berlaku.
4. **Add to calendar + Calendar volunteer**: butang di page details, page Calendar di sidebar, amaran bila tarikh clash.
5. **Loceng + reminder**: peringatan dalam sistem sehari sebelum aktiviti.

---

## 1. Workflow baru (3 aktor)

```mermaid
flowchart LR
    subgraph ORG[Organisation]
        O1[Register sebagai organisasi] --> O2[Tunggu kelulusan admin]
        O2 -->|diluluskan| O3[Login: /org]
        O3 --> O4[Tambah / edit listing sendiri]
        O4 --> O5[Submit: status pending]
    end

    subgraph ADM[Admin]
        A1[Senarai organisasi pending] --> A2{Approve / Reject}
        A3[Review listings: scraped + organisasi] --> A4{Approve / Reject}
    end

    subgraph SYS[Scraper sedia ada]
        S1[Scrape sources] --> S2[Listing pending]
    end

    subgraph VOL[Volunteer]
        V1[Dashboard Top 10] --> V2[Details] --> V3[Redirect ke site organiser]
    end

    O1 -. email ke admin .-> A1
    A2 -. email ke organisasi .-> O2
    O5 -. email ke admin .-> A3
    S2 --> A3
    A4 -. email ke organisasi .-> O3
    A4 -->|approved| V1
    A4 -. email 'listing baru dekat anda' .-> VOL
```

Garis putus-putus (`-.->`) = email notification.

Perbezaan dengan sekarang: listing datang dari **dua punca** (scraper ATAU organisasi), tapi dua-dua masuk ke **page review admin yang sama** (`admin.dashboard`). Volunteer tak nampak beza.

---

## 2. Organisasi daftar sendiri

### Prosedur di website sebenar (dibaca 2026-12-27)

| Website | Cara organisasi masuk | Bukti | Semakan |
|---|---|---|---|
| [MIVA](https://www.mivaction.com/) (paling dekat dengan kita) | Buat akaun, isi maklumat, upload dokumen, submit | Berdaftar ROS/JPPM atau SSM. Dokumen: sijil, senarai jawatankuasa, bil utiliti 3 bulan, senarai residen | Akaun disemak, email bila lulus. **Setiap listing juga disemak**, dan edit = semak semula |
| [Idealist](https://www.idealist.org/en/help/how-do-i-add-my-organization-to-idealist) | Buat akaun individu, tambah organisasi | Bukti status non-profit, website, misi | Organisasi disemak, jawapan dalam 2 hari bekerja |
| [NGOBase](https://ngobase.org/suggest_ngo_options) | Daftar sebagai wakil NGO | Mesej dari Facebook / LinkedIn / WhatsApp rasmi NGO | Kaitan wakil dengan NGO disemak, lepas tu dapat dashboard |
| [Open NGO](https://openngo.my/submit) | Isi borang, tiada akaun | No. pendaftaran (tak ditanda wajib) | Disemak sebelum masuk direktori |
| [Hati.my](https://hati.my/register/) | Isi borang, tiada akaun | Tak diminta | Tak dinyatakan |

Tempoh semakan MIVA tak konsisten: [Partner User Guide](https://www.mivaction.com/storage/MIVA%20Partner%20USER%20GUIDE.pdf) kata 1-3 hari bekerja, [FAQ](https://www.mivaction.com/information/faqs/non_profit) kata 10 hari bekerja.

**Yang kita ambil (versi ringkas MIVA):** akaun + maklumat organisasi, no. ROS/SSM wajib, satu sijil pendaftaran di-upload, admin semak akaun, admin semak setiap listing, edit listing approved = pending semula. Dokumen lain (bil, senarai jawatankuasa, senarai residen) ditinggalkan.

### Database

```mermaid
erDiagram
    users ||--o| organisations : "owns (role = organisation)"
    organisations ||--o{ opportunities : posts
    sources ||--o{ opportunities : scrapes

    users {
        string role "admin / volunteer / organisation (BARU)"
    }
    organisations {
        id id
        foreignId user_id "unique, satu akaun satu organisasi"
        string name
        string registration_type "ros / ssm"
        string registration_no "wajib, unique"
        string certificate_path "sijil PDF / gambar, simpan private"
        string phone
        string website "nullable"
        string state
        text description "nullable"
        string status "pending / approved / rejected"
        string rejection_reason "nullable"
        timestamp approved_at "nullable"
    }
    opportunities {
        foreignId source_id "JADI nullable"
        foreignId organisation_id "BARU, nullable"
        string source_url "JADI nullable"
    }
```

Peraturan: satu listing ada **sama ada** `source_id` (scraped) **atau** `organisation_id` (post sendiri).

Migration baru (anggaran):
- `create_organisations_table`
- `add_organisation_id_to_opportunities_table` (tambah `organisation_id`, `source_id` dan `source_url` jadi `->nullable()->change()`)

Role `organisation` tak perlu migration: kolum `role` dah string.

### Fail yang terlibat

| Lapisan | Fail | Kerja |
|---|---|---|
| Model | `app/Models/Organisation.php` (baru) | `belongsTo(User)`, `hasMany(Opportunity)`, `STATUSES` |
| Model | `User.php` | `organisation()` hasOne, `isOrganisation()` |
| Model | `Opportunity.php` | `organisation()` belongsTo, accessor "dari mana" (scraped / organisasi) |
| Middleware | `EnsureUserIsOrganisation.php` (baru) | role organisation + status approved, kalau pending tunjuk page "menunggu kelulusan" |
| Controller | `Auth\OrganisationRegisterController` (baru) | form register organisasi (akaun + maklumat organisasi dalam satu form, `DB::transaction`) |
| Controller | `Org\OpportunityController` (baru) | CRUD listing **milik organisasi itu sahaja** (index, create, store, edit, update, destroy) |
| Controller | `Admin\OrganisationController` (baru) | senarai + tab status, approve / reject (dengan sebab) |
| Controller | `Admin\OpportunityController` | tambah filter "Asal: Scraped / Organisasi" |
| Login redirect | (tempat redirect role sedia ada dari Phase 1) | organisation pergi ke `/org` |
| Routes | `routes/web.php` | `/register/organisation`, group `org.*` (prefix `/org`), `admin.organisations.*` |
| Views | `auth/register-organisation`, `org/dashboard`, `org/opportunities/index\|form`, `org/pending`, `admin/organisations/index` | ikut design.md |
| Sidebar | `layouts/navigation.blade.php` | menu ketiga untuk role organisation |
| Seeder | `OrganisationSeeder` | 1 approved + 1 pending, akaun `org@...` password `password` |
| Test | `OrganisationRegistrationTest`, `OrganisationListingTest`, `Admin/OrganisationApprovalTest` | |

### Aliran data: organisasi post listing

```mermaid
sequenceDiagram
    actor O as Organisation
    participant R as routes/web.php
    participant M as EnsureUserIsOrganisation
    participant C as Org\OpportunityController
    participant DB as opportunities
    actor A as Admin

    O->>R: POST /org/opportunities
    R->>M: semak role + approved
    M->>C: store()
    C->>C: validate (title, start_at, lokasi, category, registration_url)
    C->>DB: create (organisation_id, status = pending, hash)
    C-->>O: redirect + toast "Dihantar untuk semakan"
    A->>DB: approve di admin.dashboard (page sedia ada)
```

Sijil: simpan dalam disk `local` (bukan `public`), hanya admin boleh buka melalui route admin. Validation `mimes:pdf,jpg,png|max:2048`.

Keselamatan: organisasi hanya boleh edit/padam listing sendiri (semak `$opportunity->organisation_id === auth org`, else `abort(403)`), dan listing yang dah approved kalau diedit jadi `pending` semula (supaya admin semak balik).

Lokasi (lat/lng): guna dropdown bandar `config/locations.php` yang sama macam form preferences. Takde geocoding API.

---

## 3. Email notifications

Guna **Laravel Notifications** (`php artisan make:notification`), channel `mail`. `User` dah ada trait `Notifiable`, jadi `$user->notify(new XxxNotification(...))` terus jalan.

| # | Bila | Kepada | Notification class |
|---|---|---|---|
| 1 | Organisasi baru register | Semua admin | `OrganisationRegistered` |
| 2 | Admin approve / reject organisasi | Organisasi itu | `OrganisationReviewed` |
| 3 | Organisasi submit listing | Semua admin | `OpportunitySubmitted` |
| 4 | Admin approve / reject listing organisasi | Organisasi pemilik | `OpportunityReviewed` |
| 5 | Listing baru approved yang padan preferences (radius + cause) | Volunteer yang padan + setuju terima | `NewMatchingOpportunity` |
| 6 | (pilihan) Volunteer baru register | Volunteer itu | `WelcomeVolunteer` |
| 7 | Aktiviti dalam Calendar esok | Volunteer itu | `EventReminder` (lihat 4b, juga masuk loceng) |

```mermaid
flowchart LR
    E[Controller action<br/>cth. updateStatus] -->|"$user->notify(...)"| N[Notification class<br/>toMail]
    N --> MM{MAIL_MAILER dalam .env}
    MM -->|log| L[storage/logs/laravel.log]
    MM -->|smtp Mailpit| P[Inbox Mailpit localhost:8025]
    MM -->|smtp Gmail / Resend| G[Email sebenar]
```

Nota:
- **#5 guna balik** `Opportunity::scopeWithinRadius()` dan filter cause dari Phase 5: cari volunteer yang listing baru ni masuk dalam radius dia. Tambah kolum `email_alerts` (boolean, default true) pada `volunteer_preferences` + satu toggle di page Preferences.
- **Demo sahaja** (diputuskan): guna **Mailpit** (inbox palsu dalam browser), tiada email sebenar dihantar. Perlu semak dulu sama ada Laragon 6 dah ada mail catcher sendiri; kalau Mailpit bermasalah, guna `MAIL_MAILER=log`.
- **Queue**: mula dengan hantar terus (sync). Kalau lambat, tambah `implements ShouldQueue` dan `QUEUE_CONNECTION=database` (table `jobs` dah ada) + `php artisan queue:work`.
- Email guna template Markdown Laravel (`MailMessage` dengan `->subject()->line()->action()`), tak perlu design sendiri.

---

## 4. Add to calendar + Calendar volunteer (elak clash)

Idea dari konsultasi: page details (`opportunities/{id}`) dapat butang **"Add to calendar"**, bawah butang "Register on organiser's site". Volunteer dapat menu sidebar baru **Calendar** yang tunjuk tarikh dia dah komited, dan sistem **halang / beri amaran kalau tarikh clash**.

### Rupa (kotak kanan page details)

```
┌──────────────────────────────────┐
│ Date      Thu, 17 Dec 2026 9:00  │
│ Location  Ampang, Selangor       │
│ Min age   38                     │
│ [ Register on organiser's site ↗]│
│ [ 📅 Add to calendar           ] │  <- BARU (atau "✓ In your calendar · Remove")
│ ⚠ Clash: "Beach cleanup" juga    │  <- BARU, hanya kalau tarikh sama
│   pada 17 Dec. Tambah juga?      │
│ [ Copy link ]  [ ♡ ]             │
└──────────────────────────────────┘
```

Guest tekan butang, dihantar ke login (sama macam heart).

### Database

```mermaid
erDiagram
    users ||--o{ calendar_entries : adds
    opportunities ||--o{ calendar_entries : "in calendar of"
    users ||--o{ unavailable_dates : marks

    calendar_entries {
        foreignId user_id
        foreignId opportunity_id
        unique user_id_opportunity_id
    }
    unavailable_dates {
        foreignId user_id
        date date
        string note "nullable, cth. 'kerja' / 'exam'"
        unique user_id_date
    }
```

- `calendar_entries` = pivot table, **sama corak dengan `saved_opportunities`** (belongsToMany, `syncWithoutDetaching`, `detach`). Senang terang sebab dah pernah buat.
- `unavailable_dates` (pilihan, lihat soalan) = tarikh volunteer sendiri tanda "tak free" (cth. exam), walaupun takde aktiviti.

### Logik clash

```mermaid
flowchart TD
    A[Volunteer tekan Add to calendar] --> B{Ada entri lain pada<br/>tarikh sama? whereDate start_at}
    B -->|tak| D[Simpan calendar_entries<br/>toast 'Ditambah ke calendar']
    B -->|ada| C{Tarikh dalam<br/>unavailable_dates?}
    C --> E[Tunjuk amaran clash<br/>nama aktiviti yang bertembung]
    E -->|Tambah juga| D
    E -->|Batal| F[Tak simpan]
```

- Clash dikira **ikut hari** (`whereDate`), sebab `opportunities` cuma ada `start_at`, takde masa tamat. Kalau nak ikut jam, kena tambah kolum `end_at`.
- Bonus yang selari dengan FYP: Top 10 di dashboard boleh **sembunyi / turunkan** listing yang jatuh pada hari volunteer dah sibuk (dalam `DashboardController`, sebelum `take(10)`).

### Page Calendar (sidebar)

- Route `calendar.index` (GET `/calendar`), `calendar.store` / `calendar.destroy` (POST/DELETE `/opportunities/{opportunity}/calendar`), semua dalam group `auth`.
- `CalendarController@index`: grid bulan dibina dengan **Carbon dalam Blade** (`?month=2026-12`, butang ‹ ›), tiada library JS. Setiap hari tunjuk:
  - kotak berwarna kategori = aktiviti dalam calendar (klik ke details),
  - kelabu berjalur = unavailable date,
  - merah = clash (2+ aktiviti hari sama).
- Bawah grid: senarai "Upcoming" ikut tarikh.
- ~~Export .ics~~ (diputuskan: tak perlu).

### Fail yang terlibat

| Lapisan | Fail |
|---|---|
| Migration | `create_calendar_entries_table`, (pilihan) `create_unavailable_dates_table` |
| Model | `User::calendarOpportunities()` belongsToMany, `User::inCalendar()`, `User::clashesWith($opportunity)` |
| Controller | `CalendarController` (index, store, destroy), (pilihan) `UnavailableDateController` |
| View | `components/calendar-button.blade.php`, `calendar/index.blade.php`, kemas kini `opportunities/show.blade.php` |
| Sidebar | `layouts/navigation.blade.php`: menu "Calendar" untuk volunteer |
| Test | `CalendarTest` (tambah, buang, clash dikesan, guest diredirect ke login) |

---

## 4b. Loceng notification + reminder (sambungan Calendar)

Idea: sebab Calendar dah tahu tarikh aktiviti volunteer, sistem boleh **ingatkan** dia. Butang **loceng 🔔** di atas sebelah kanan setiap page app layout (sebaris dengan "Good morning, Volunteer"), dengan badge nombor belum baca.

### Rupa

```
Good morning, Volunteer                                   🔔③
Top 10 near you                          ┌──────────────────────────────┐
                                         │ Notifications   Mark all read │
                                         │ ● Esok: Soup Kitchen Server   │
                                         │   Sat 19 Dec · 9:00 · Klang   │
                                         │ ● Esok: Food Bank ...         │
                                         │   Listing baru dekat anda:... │
                                         │ ─────────────────────────────  │
                                         │ View all                      │
                                         └──────────────────────────────┘
```

Klik satu notification: tanda dibaca + pergi ke page details listing itu. Dropdown guna Alpine (dah ada dalam projek).

Kenapa loceng, bukan ikon calendar: Calendar dah ada di sidebar (tempat tengok jadual). Loceng = tempat **benda baru** (reminder, listing baru padan, status kelulusan). Satu ikon, satu tugas.

### Cara jalan

```mermaid
flowchart LR
    S[Scheduler setiap pagi 8:00<br/>reminders:send] --> Q[Cari calendar_entries<br/>start_at = esok]
    Q --> N["$user->notify(new EventReminder)"]
    N --> D[(table notifications<br/>channel database)]
    N --> M[Email<br/>channel mail, Fasa 9]
    D --> B[Loceng 🔔 badge + dropdown]
```

- **Laravel database notifications**: `php artisan make:notifications-table` buat table `notifications` standard Laravel. `User` dah ada `Notifiable`, jadi dapat terus `$user->unreadNotifications`, `->markAsRead()`.
- **Satu notification class, dua saluran**: `via()` pulangkan `['database', 'mail']`. Jadi loceng dan email (Fasa 9) kongsi class yang sama, bukan buat dua kali.
- **Artisan command** `reminders:send` (daftar dalam `routes/console.php` dengan `->dailyAt('08:00')`). Elak hantar dua kali: semak dah ada notification untuk entri yang sama.
- **Demo localhost**: Laragon takde cron, jadi depan sir jalankan `php artisan reminders:send` sendiri (atau `php artisan schedule:work` dalam terminal), lepas tu refresh, badge loceng naik.
- Notification lain yang boleh masuk loceng juga (bila fasa itu siap): listing baru padan (#5), keputusan kelulusan organisasi/listing (#2, #4).

### Fail yang terlibat

| Lapisan | Fail |
|---|---|
| Migration | `create_notifications_table` (dijana Laravel) |
| Notification | `app/Notifications/EventReminder.php` (`toArray` untuk loceng, `toMail` untuk email) |
| Command | `app/Console/Commands/SendEventReminders.php` + jadual dalam `routes/console.php` |
| Controller | `NotificationController` (index "View all", `read` satu, `readAll`) |
| Routes | `notifications.index`, `notifications.read` (PATCH), `notifications.read-all` (PATCH), group `auth` |
| View | `components/notification-bell.blade.php` (dimasukkan dalam `layouts/app.blade.php`), `notifications/index.blade.php` |
| Test | `EventReminderTest` (command hantar untuk esok, tak hantar dua kali, loceng tunjuk kiraan betul) |

---

## 5. Pecahan fasa (satu chat satu fasa, macam biasa)

| Fasa | Apa | Apa yang kau nampak |
|---|---|---|
| 7. Organisasi daftar + kelulusan | table `organisations`, role baru, form register organisasi, middleware, page "menunggu kelulusan", admin approve/reject | Register akaun organisasi, login nampak "pending", admin approve, login semula masuk `/org` |
| 8. Listing organisasi | `organisation_id` pada `opportunities`, CRUD `/org/opportunities`, filter asal di admin | Organisasi post listing, admin approve, muncul di Top 10 volunteer |
| 9. Email notifications | 5-6 notification class, Mailpit/log, toggle `email_alerts` | Email masuk inbox Mailpit setiap langkah |
| 10. Calendar | `calendar_entries` (+ `unavailable_dates`), butang Add to calendar, amaran clash, page Calendar bulan | Tambah 2 aktiviti hari sama, nampak amaran clash, nampak dalam grid Calendar |
| 11. Loceng + reminder (1 hari sebelum) | table `notifications`, `EventReminder`, command `reminders:send`, loceng dropdown | Jalankan command, badge 🔔 naik, klik terus ke details |
| 12. Scraper sebenar | satu Artisan command per source (`Http` + DomCrawler), dedup guna `hash`, tulis `scrape_logs` | Jalankan command, listing baru masuk page review admin sebagai pending |

Fasa 11 perlu Fasa 10 siap dulu (reminder baca `calendar_entries`). Lepas Fasa 11, Fasa 9 (email) jadi lebih kecil: cuma tambah `'mail'` dalam `via()` class yang dah ada + notification organisasi.

Susunan: **10 → 11 → 12 → 7 → 8 → 9**. Calendar dan loceng dulu, lepas tu scraper sebab itu teras FYP, kemudian organisasi. Kedudukan scraper diputuskan 2026-12-27; email diletak terakhir (cadangan) sebab kebanyakan email datang dari fasa organisasi.

Fasa 10 tak bergantung pada fasa 7-9, jadi boleh buat bila-bila (paling kecil dan paling cepat nampak hasil; sesuai buat dulu kalau masa suntuk). Fasa 9 boleh buat dulu kalau nak cepat ada sesuatu untuk ditunjuk (notification #5 dan #2/#4 bergantung pada fasa 7-8, tapi #5 boleh jalan dengan listing scraped).

---

## 6. Keputusan

| Perkara | Keputusan |
|---|---|
| Clash | Amaran sahaja, boleh "Tambah juga". Dikira ikut hari (`whereDate`), tiada `end_at` |
| Export `.ics` | Tak perlu |
| Add to calendar | Volunteer tekan sendiri. Lepas klik "Register on organiser's site", butang diserlahkan dengan teks "Dah register? Simpan tarikh ni dalam calendar." Had ini masuk limitation laporan |
| Unavailable dates | Pilihan, hujung Fasa 10 kalau sempat |
| Reminder | **1 hari sebelum** sahaja |
| Email | **Demo sahaja** (Mailpit) |
| Scraper | Dibuat lepas loceng, sebelum organisasi |
| Organisasi | Ikut prosedur website sebenar (Seksyen 2) |

Cadangan ikut prosedur di atas, sahkan masa plan Fasa 7:
- Admin approve akaun organisasi **dan** setiap listing.
- No. ROS/SSM dan satu sijil wajib.
- Satu akaun = satu organisasi.

Masih terbuka:
- Loceng untuk admin dan organisasi juga? Cadangan: mula dengan volunteer.
- Email listing baru padan (#5): terus setiap kali approve, atau ringkasan mingguan? Cadangan: terus.
