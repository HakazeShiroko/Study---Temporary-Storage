# Campus Events Portal — Lab 4 (CRUD Operations)

SSW3308 Web Development · Lab 4: Laravel Eloquent, migrations and MySQL 8.4.

The Lab 3 prototype now stores its data: events and registrations live in MySQL, an organizer can
create, read, update and delete events, and a public registration is written inside a transaction
that enforces capacity and duplicate rules.

---

## 1. Versions

| Component | Version |
| --- | --- |
| PHP | 8.4.27 (`pdo_mysql` enabled) |
| Laravel | 13.38.0 |
| MySQL | 8.4.6 (InnoDB, `utf8mb4`) |
| PHPUnit | 12.5.40 |
| Bootstrap | 5.3.8 (vendored in `public/`) |

## 2. Database setup

Two accounts are used on purpose:

| Account | Privileges | Used by |
| --- | --- | --- |
| `campus_app` | `SELECT, INSERT, UPDATE, DELETE` on `campus_events.*` | the running application |
| `campus_migrator` | the same plus `CREATE, ALTER, DROP, INDEX, REFERENCES` | `php artisan migrate` only |

The second connection is declared in `config/database.php` as `mysql_migrator` and reads
`DB_MIGRATOR_USERNAME` / `DB_MIGRATOR_PASSWORD`. Only `.env` holds the credentials; `.env.example`
holds placeholders.

Create the database and accounts (run once, as a MySQL admin):

```sql
CREATE DATABASE campus_events CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE campus_events_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE USER 'campus_app'@'localhost' IDENTIFIED BY '<app-password>';
CREATE USER 'campus_migrator'@'localhost' IDENTIFIED BY '<migrator-password>';

GRANT SELECT, INSERT, UPDATE, DELETE ON campus_events.* TO 'campus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON campus_events_test.* TO 'campus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
  ON campus_events.* TO 'campus_migrator'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
  ON campus_events_test.* TO 'campus_migrator'@'localhost';
```

`.env` (never committed):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=campus_events
DB_USERNAME=campus_app
DB_PASSWORD=<app-password>
DB_MIGRATOR_USERNAME=campus_migrator
DB_MIGRATOR_PASSWORD=<migrator-password>
```

Build the schema and seed it:

```bash
php artisan migrate:fresh --seed --database=mysql_migrator
php artisan migrate:status            # reads the migrations table as campus_app
```

`migrate` without `--database` uses the runtime account and **fails on DDL by design** — that is the
least-privilege check (see `evidence/mysql-integrity.txt`).

## 3. Schema

`database/migrations/2026_12_07_000100_create_events_table.php`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | `bigint unsigned` | PK |
| `title` | `varchar(120)` | required |
| `slug` | `varchar(140)` | unique, generated once from the title |
| `description` | `text` | required, 20–2000 characters |
| `category` | `varchar(32)` | indexed, one of six values |
| `starts_at` | `datetime` | indexed |
| `venue` | `varchar(120)` | required |
| `capacity` | `smallint unsigned` | default 50 |
| `status` | `enum('draft','published','cancelled')` | indexed, default `draft` |
| `created_at`, `updated_at` | `timestamp` | |

`database/migrations/2026_12_07_000200_create_registrations_table.php`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | `bigint unsigned` | PK |
| `event_id` | `bigint unsigned` | FK → `events.id`, `ON DELETE CASCADE` |
| `name` | `varchar(120)` | |
| `email` | `varchar(254)` | indexed |
| `attendance_mode` | `enum('in_person','online')` | |
| `created_at`, `updated_at` | `timestamp` | |

Constraints enforced by MySQL itself (not only by PHP):

- `registrations_event_id_email_unique` — one registration per person per event (error 1062 on a duplicate insert).
- `registrations_event_id_foreign` — `ON DELETE CASCADE`, so deleting an event removes its registrations and an orphan insert fails with error 1452.

`evidence/show-create-table.txt` contains the full `SHOW CREATE TABLE` output.

The availability shown in the interface (`open`, `almost_full`, `full`, `cancelled`, `draft`) is
**derived** from the registrations count, never stored, so it cannot drift out of date.

## 4. Models, factories and seeders

| File | Responsibility |
| --- | --- |
| `app/Models/Event.php` | `fillable`, `starts_at`/`capacity` casts, `registrations()` hasMany, `places_taken` / `places_left` / `availability` accessors, `published`, `upcoming`, `search`, `category`, `availability` scopes, slug generation |
| `app/Models/Registration.php` | `fillable`, `event_id` cast, `event()` belongsTo |
| `database/factories/EventFactory.php` | random events plus `draft()`, `cancelled()`, `smallCapacity()` states |
| `database/factories/RegistrationFactory.php` | unique emails, `online()` / `inPerson()` states |
| `database/seeders/EventSeeder.php` | 12 published events, 1 draft, 1 cancelled |
| `database/seeders/RegistrationSeeder.php` | 957 registrations, capped by capacity |

After `migrate:fresh --seed`: 14 events, 957 registrations, one full event (Language Exchange Café
40/40) and two almost full (Autumn Careers Fair 190/200, Library Study Skills Workshop 49/50).

## 5. Routes and CRUD

```text
GET|HEAD  /                                   events.index
GET|HEAD  events/{event}                      events.show
POST      registrations                       registrations.store
GET|HEAD  registrations/confirmation          registrations.confirmation
GET|HEAD  organizer/events                    organizer.events.index      (paginated, filtered)
GET|HEAD  organizer/events/create             organizer.events.create
POST      organizer/events                    organizer.events.store
GET|HEAD  organizer/events/{event}            organizer.events.show
GET|HEAD  organizer/events/{event}/edit       organizer.events.edit
PUT|PATCH organizer/events/{event}            organizer.events.update
DELETE    organizer/events/{event}            organizer.events.destroy
```

`EventController` serves the public pages; `OrganizerEventController` is the resource controller.
They are separate because the public read model and the organizer write model have different rules
(only published events are public; drafts are hidden with a 404).

Interface details required by the brief:

- **Pagination** — 8 events per page, `withQueryString()` keeps `q`, `status` and `category`.
- **Filters** — title/venue search, status and category.
- **Success messages** — flashed `status` shown in the layout (`role="status"`).
- **Repopulated forms** — every field uses `old()` with the stored value as fallback.
- **Delete confirmation** — a Bootstrap modal per row, posting `DELETE` with `@method('DELETE')` and
  `@csrf`; no `confirm()` and no inline handlers.
- **Validation** — `StoreEventRequest` / `UpdateEventRequest`; capacity may not drop below the places
  already taken, and a changed start time must stay in the future.

## 6. Registration integrity

`app/Services/RegistrationService.php` wraps the whole operation in `DB::transaction()`:

1. `SELECT ... FOR UPDATE` on the event row, so concurrent requests serialise.
2. Reject when the event is not `published`.
3. Reject a duplicate `email` for that event.
4. Reject when the registrations count has reached `capacity`.
5. Insert the registration.
6. If the unique index still fires (two requests racing past step 3), the `QueryException` is turned
   into the same field error.

Rejections are thrown as `RegistrationRejected` and converted to validation errors, so the visitor
gets the message under the right field and never reaches the confirmation page.

**Rollback proof** — `RegistrationIntegrityTest::test_the_registration_transaction_rolls_back_when_a_later_step_fails`
registers a `Registration::created` listener that throws *after* the insert, then asserts the table
is still empty. The insert is rolled back with the rest of the transaction.

## 7. Tests

```text
Tests:    34 passed (123 assertions)     # SQLite in-memory, php artisan test
Tests:    34 passed (123 assertions)     # the same suite against MySQL 8.4
```

Run the MySQL variant:

```powershell
$env:DB_CONNECTION="mysql"; $env:DB_DATABASE="campus_events_test"
$env:DB_USERNAME="campus_migrator"; $env:DB_PASSWORD="<migrator-password>"
php artisan test
```

| File | Covers |
| --- | --- |
| `tests/Feature/EventPageTest.php` (11) | public list, search/category/availability filters, detail, hidden drafts, 404, route names |
| `tests/Feature/EventCrudTest.php` (13) | pagination, filters + query string, create, validation, old input, show, edit, update, capacity floor, delete cascade, GET safety |
| `tests/Feature/RegistrationIntegrityTest.php` (10) | valid registration, duplicate, same email other event, full event, cancelled event, rollback, DB unique, DB foreign key, JSON 422, confirmation without session |

## 8. Browser evidence

`evidence/screenshots/` (Edge 155 headless, against `php artisan serve`):

| File | Shows |
| --- | --- |
| `01-public-list-1280px.png` | 12 published events from MySQL, derived badges |
| `02-event-detail-1280px.png` | stored event plus "75 of 120" places |
| `03-confirmation-1280px.png` | post-redirect-get confirmation with a database reference |
| `04-organizer-index-1280px.png` | 8 of 14 events, filters, pagination, row actions |
| `05-create-validation-1280px.png` | browser constraints removed, server still rejects |
| `06-organizer-show-new-1280px.png` | created event with flash message |
| `07-organizer-updated-1280px.png` | updated capacity 55 and new title |
| `08-delete-confirmation-1280px.png` | delete modal before the destructive request |
| `09-deleted-1280px.png` | flash message after the cascade delete |
| `10-full-event-error-1280px.png` | full event rejected by the service |
| `11-public-list-360px.png` | phone width, no horizontal overflow |

No JavaScript exceptions and no console errors were recorded during the run
(`evidence/browser-report.json`).

## 9. Evidence index

| File | Content |
| --- | --- |
| `evidence/migrate-status.txt` | `php artisan migrate:status` |
| `evidence/migrate-fresh-seed.txt` | `migrate:fresh --seed` output |
| `evidence/show-create-table.txt` | `SHOW CREATE TABLE events` / `registrations` |
| `evidence/mysql-integrity.txt` | duplicate 1062, FK 1452, cascade, DDL denial for the runtime user |
| `evidence/events-table.txt` | seeded event rows |
| `evidence/test-output.sqlite.txt` / `.mysql.txt` | both test runs |
| `evidence/browser-report.json` | statuses, console and step results of the browser run |
| `evidence/route-list.txt` | named route list |
| `evidence/browser-check.cjs` | repeats the browser run and rewrites the screenshots |

## 10. Run it

```bash
composer install
cp .env.example .env          # then fill DB_* and DB_MIGRATOR_*
php artisan key:generate
php artisan migrate:fresh --seed --database=mysql_migrator
php artisan serve
```

## 11. Limits and next steps

- There is no authentication yet: the organizer area is open. Lab 7 adds login, roles and policies.
- Events have no image field of their own; the interface reuses the Lab 2 artwork.
- `starts_at` is stored as `datetime` in the server timezone; a production deployment would store UTC
  and convert per visitor.
- Queue, cache and sessions share the same database; a production deployment would split them.

## 12. Submission checklist

- [x] Migrations, factories and seeders
- [x] Complete organizer CRUD interface
- [x] Tests for success, invalid input, duplicate, capacity and rollback cases
- [ ] GitHub repository URL — **to be added**
- [ ] Screencast — **to be recorded** (list → filter → register → duplicate rejected → organizer CRUD → delete)
