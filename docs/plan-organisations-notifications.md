# DRAF: Tambahan selepas konsultasi (organisasi + email notifications)

> Status: **draf untuk dibaca**, belum ada kod. Bahagian "Soalan untuk kau" di hujung perlu dijawab dulu sebelum mula.

Tiga tambahan:
1. **Workflow baru**: ada aktor ketiga, *Organisation*, selain Volunteer dan Admin.
2. **Organisasi daftar sendiri**: organisasi boleh register, admin luluskan, lepas tu organisasi boleh post listing sendiri (bukan scraped saja).
3. **Email notifications**: sistem hantar email bila ada benda penting berlaku.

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
        string registration_no "no. ROS / SSM"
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
- **Localhost demo**: paling senang `MAIL_MAILER=log` (email keluar dalam log), tapi untuk tunjuk sir lebih cantik guna **Mailpit** (inbox palsu dalam browser). Perlu semak dulu sama ada Laragon 6 dah ada mail catcher sendiri.
- **Queue**: mula dengan hantar terus (sync). Kalau lambat, tambah `implements ShouldQueue` dan `QUEUE_CONNECTION=database` (table `jobs` dah ada) + `php artisan queue:work`.
- Email guna template Markdown Laravel (`MailMessage` dengan `->subject()->line()->action()`), tak perlu design sendiri.

---

## 4. Pecahan fasa (satu chat satu fasa, macam biasa)

| Fasa | Apa | Apa yang kau nampak |
|---|---|---|
| 7. Organisasi daftar + kelulusan | table `organisations`, role baru, form register organisasi, middleware, page "menunggu kelulusan", admin approve/reject | Register akaun organisasi, login nampak "pending", admin approve, login semula masuk `/org` |
| 8. Listing organisasi | `organisation_id` pada `opportunities`, CRUD `/org/opportunities`, filter asal di admin | Organisasi post listing, admin approve, muncul di Top 10 volunteer |
| 9. Email notifications | 5-6 notification class, Mailpit/log, toggle `email_alerts` | Email masuk inbox Mailpit setiap langkah |

Fasa 9 boleh buat dulu kalau nak cepat ada sesuatu untuk ditunjuk (notification #5 dan #2/#4 bergantung pada fasa 7-8, tapi #5 boleh jalan dengan listing scraped).

**Sebelum mula:** working tree sekarang ada kerja belum commit (Sources CRUD + toggle, filter/delete di admin opportunities, `SourceCrudTest`). Kena audit + commit itu dulu supaya fasa baru bermula dari keadaan bersih.

---

## 5. Soalan untuk kau (jawab sebelum Fasa 7)

1. **Kelulusan organisasi**: wajib admin approve dulu (cadangan aku), atau terus aktif lepas register?
2. **Listing organisasi**: masih perlu admin approve (cadangan aku, konsisten dengan scraped), atau terus published?
3. **Nombor pendaftaran (ROS/SSM)**: wajib atau pilihan? Nak upload dokumen sokongan (PDF) atau tak? (Upload tambah kerja: storage + validation fail.)
4. **Email #5 (listing baru padan)**: hantar terus setiap kali approve, atau ringkasan mingguan (perlu scheduler)?
5. **Email untuk demo**: Mailpit (inbox dalam browser), log file, atau email sebenar (Gmail SMTP / Resend)?
6. **Satu akaun banyak organisasi?** Cadangan aku: satu akaun = satu organisasi, lebih senang terang.
7. Apa lagi yang sir sebut masa konsultasi tentang "workflow" yang tak masuk dalam draf ni?
