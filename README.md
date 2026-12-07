# Campus Events Portal — Lab 3 (Server Programming)

SSW3308 Web Development · Lab 3: PHP request handling inside a Laravel project.

The Lab 2 static prototype is now a Laravel application: the event list, the event detail page and a
validated registration form are all rendered by Blade, and every request goes through
**route → controller → view** instead of a static file.

---

## 1. Versions and requirements

| Component | Version used for this submission |
| --- | --- |
| PHP | 8.4.27 (the project requires `^8.3`) |
| Composer | 2.10.3 |
| Laravel | 13.38.0 (`laravel/framework ^13.17`) |
| PHPUnit | 12.5.40 (`php artisan test`) |
| Laravel Pint | 1.x (code style, `vendor/bin/pint`) |
| Bootstrap | 5.3.8, vendored from Lab 2 into `public/` |

No Node.js or Vite build is required: the stylesheets, the Bootstrap bundle and the images are plain
files under `public/`, so `composer install` is the only dependency step. Lab 3 stores nothing in a
database, so no MySQL server is needed yet.

## 2. Install and run

```bash
composer install
```

```bash
# Windows
copy .env.example .env
# macOS / Linux
cp .env.example .env
```

```bash
php artisan key:generate
php artisan serve          # http://127.0.0.1:8000
```

Run the test suite:

```bash
php artisan test
```

Optional: check code style with `vendor/bin/pint --test`.

`.env` is listed in `.gitignore` and must never be committed. `.env.example` contains placeholders
only. `database/database.sqlite` is ignored by `database/.gitignore`; Lab 3 does not use it.

## 3. Project structure

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── EventController.php              # index() and show()
│   │   └── RegistrationController.php       # store()
│   └── Requests/
│       └── StoreRegistrationRequest.php     # rules(), messages(), attributes()
└── Support/
    └── EventCatalog.php                     # fictional event array + schedule
resources/views/
├── layouts/app.blade.php                    # @extends target: head, navbar, footer
├── events/
│   ├── index.blade.php                      # @extends + @section + @foreach
│   ├── show.blade.php                       # one event, pre-filled registration form
│   ├── confirmation.blade.php               # success page
│   └── partials/
│       ├── registration-form.blade.php      # shared form, @csrf, old(), @error
│       └── status-badge.blade.php           # status → Bootstrap badge
└── errors/404.blade.php                     # friendly "event not found" page
routes/web.php                               # three named routes
tests/Feature/EventPageTest.php              # 14 feature tests
public/                                      # Bootstrap, images, css/custom.css
evidence/                                    # test output, route list, screenshots
```

## 4. Request flow

| Request | Route name | Handler | Response |
| --- | --- | --- | --- |
| `GET /` | `events.index` | `EventController@index` | `events.index` view, 200 |
| `GET /events/{event}` | `events.show` | `EventController@show` | `events.show` view, 200; friendly 404 when unknown |
| `POST /registrations` | `registrations.store` | `RegistrationController@store` | `events.confirmation` 200 when valid; 302 back with errors when invalid |

1. The browser requests a URL. Laravel's router matches `routes/web.php`.
2. The route's controller method runs. `EventController` reads the fictional array from
   `EventCatalog`; no business logic lives in closures.
3. For `POST /registrations`, `StoreRegistrationRequest` validates the input **before** the
   controller method is called. Invalid input throws a validation exception, which redirects back
   with old input and field errors.
4. A valid request reaches `RegistrationController@store`, which reads `$request->validated()` only
   and returns the confirmation view.
5. Blade composes `layouts/app.blade.php` with the child view and escapes every value it prints.

## 5. Task evidence

### Task 1 — Create and configure the Laravel project

- **Files:** `composer.json`, `.env.example`, `.gitignore`, this README.
- **Success:** `php artisan --version` prints `Laravel Framework 13.38.0`; `php artisan key:generate`
  wrote an `APP_KEY` into the local `.env`; `.env` is ignored by Git.
- **Boundary case:** `.env.example` holds `APP_KEY=` (empty) and no credentials, so a fresh clone
  cannot start without running `key:generate`.

### Task 2 — Define routes and controller actions

- **File:** `routes/web.php`.
- **Named routes:** `events.index`, `events.show`, `registrations.store`. The detail route uses
  `->whereNumber('event')`, so `/events/sunrise-hackathon` is rejected by the router with a 404
  before any controller runs.
- **Controllers:** `EventController@index`, `EventController@show`,
  `RegistrationController@store`. There are no route closures and no business logic in `web.php`.
- **Success:** `php artisan route:list --except-vendor` lists exactly three application routes
  (`evidence/route-list.txt`); Laravel's own health-check and local-storage routes are filtered out.
- **Boundary case:** `GET /registrations` returns **405 Method Not Allowed**, covered by
  `test_registration_endpoint_rejects_get_requests`.

### Task 3 — Render server data with Blade

- **Views:** `layouts/app.blade.php` plus child views using `@extends`, `@section('content')`,
  `@foreach`, `@if`, `@include` and `{{ }}` output.
- **Data:** the controller passes the fictional array (`EventCatalog::all()` / `find()`) to the view;
  the view never queries data itself.
- **Unknown event:** `EventController@show` calls `abort_if($record === null, 404)`, which renders
  `resources/views/errors/404.blade.php` — a styled page with a working "Browse all events" link, not
  a blank page or a stack trace.
- **Success:** `/events/2` renders "Autumn Careers Fair" with the registration form pre-selected to
  event 2 (`evidence/screenshots/02-event-detail-1280px.png`).
- **Boundary case:** `/events/999` returns 404 and the friendly page
  (`evidence/screenshots/03-unknown-event-404.png`); the terminal logs no exception.

### Task 4 — Validate a registration request

- **File:** `app/Http/Requests/StoreRegistrationRequest.php`.

  | Field | Rules |
  | --- | --- |
  | `name` | `required`, `string`, `min:2`, `max:120` |
  | `email` | `required`, `string`, `email:rfc`, `max:254` |
  | `event_id` | `required`, `integer`, `Rule::in(EventCatalog::ids())` |
  | `attendance_mode` | `required`, `Rule::in(['in_person', 'online'])` |
  | `terms` | `accepted` |

  Anything not in `rules()` is dropped by `$request->validated()`, and every message is written in
  the visitor's language through `messages()`.
- **Redirect back:** the failure path returns 302 to the previous URL with `old()` input restored and
  a field-level message under each control (`#validation-summary` plus `.is-invalid` + `.invalid-feedback`).
- **Success:** a valid submission returns the confirmation page with the submitted values
  (`evidence/screenshots/05-confirmation-1280px.png`).
- **Boundary case:** client-side checks were removed with DevTools (as an attacker would) and
  `not-an-email` was posted; the server still rejected it, preserved the other fields and re-rendered
  the form (`evidence/screenshots/04-validation-errors-1280px.png`). An unknown `event_id` (99) and
  an unchecked `terms` box are rejected by the same rules.

### Task 5 — Test the server behaviour

- **File:** `tests/Feature/EventPageTest.php` — **14 tests, 47 assertions, all passing**
  (`evidence/test-output.txt`).
- The six cases named in the brief are covered, plus escaping, CSRF presence, route names, the
  numeric constraint and the 405 guard.

## 6. Test suite

```text
Tests:    14 passed (47 assertions)
Duration: ~1.2s
```

| Test | What it proves |
| --- | --- |
| `test_events_index_returns_200_and_lists_every_event` | Event list 200, all three events rendered |
| `test_known_event_detail_returns_200` | Known detail 200 with server data |
| `test_unknown_event_detail_returns_the_friendly_404_page` | Unknown detail 404, friendly page |
| `test_event_route_rejects_a_non_numeric_identifier` | `whereNumber` constraint |
| `test_named_routes_resolve_to_the_expected_urls` | Named routes produce the right URLs |
| `test_registration_form_posts_to_the_named_route_with_a_csrf_token` | `@csrf` and form action |
| `test_invalid_registration_redirects_back_with_field_errors` | 302 + errors for all five fields |
| `test_invalid_registration_never_reaches_the_confirmation_page` | 302 instead of 200 confirmation |
| `test_invalid_submission_preserves_old_input_and_shows_messages` | `old()` input + visible message |
| `test_registration_rejects_an_event_outside_the_catalogue` | `Rule::in` allowlist |
| `test_terms_must_be_accepted` | `accepted` rule |
| `test_valid_registration_shows_the_confirmation_page` | Valid path reaches confirmation |
| `test_confirmation_escapes_user_supplied_values` | `<script>` input is escaped, not executed |
| `test_registration_endpoint_rejects_get_requests` | 405 on the wrong method |

## 7. Manual browser check

Run against `php artisan serve` with Microsoft Edge 155 (Chromium), screenshots in
`evidence/screenshots/`.

| Step | Result |
| --- | --- |
| `GET /` | 200, three cards, badges, schedule table, form with a `_token` field |
| `GET /events/2` | 200, event detail with the form pre-selected to event 2 |
| `GET /events/999` | 404 with "We could not find that event" and two working links |
| Client checks removed, email `not-an-email` | 200 back on `/` with the error summary, `.is-invalid` on the email field, `aria-invalid="true"`, other fields preserved |
| Correct email, submit again | 200 on `/registrations`, "Registration confirmed" with every submitted value |
| 360 px viewport | No horizontal overflow, one card per row, form usable |

Console and server diagnostics: no JavaScript exceptions and no `storage/logs/laravel.log` entries
were produced by these runs. The only console message is the expected
`404 (Not Found)` for the deliberately invalid URL.

### Reproducing the browser checks

```bash
php artisan serve --port=8123
```

```bash
# second terminal
LAB3_BASE=http://127.0.0.1:8123 node evidence/browser-check.mjs
```

The script (Node.js 22+, Edge or Chrome) repeats every step above, rewrites
`evidence/screenshots/` and `evidence/report.json`, and exits non-zero if the validation or 404
behaviour is missing.

## 8. Security and correctness notes

- **CSRF:** every state-changing request is a `POST` with `@csrf`; a missing token is rejected by
  Laravel's `VerifyCsrfToken` middleware (disabled only inside the test suite, as in every Laravel
  project).
- **Escaping:** Blade's `{{ }}` escapes output; `test_confirmation_escapes_user_supplied_values`
  proves a `<script>` name renders as text. The codebase contains no `{!! !!}`.
- **Allowlisting:** the Form Request declares exactly five fields; `$request->validated()` is the only
  input the controller reads, so extra POST fields are discarded.
- **Server authority:** browser validation is kept on for quick feedback, but the server re-validates
  every submission — the DevTools bypass above shows the client is not trusted.

## 9. Limits and next steps

- Registrations are **not persisted**: Lab 3 keeps them in the response only (the brief defers
  persistence to Lab 4).
- Because of that, the success response is rendered directly from the POST. A refresh re-submits the
  form. Once Lab 4 stores the registration, the handler will switch to
  `redirect()->route('registrations.show', $registration)` and a GET confirmation route.
- `EventCatalog` is a stand-in for the database; Lab 4 replaces it with Eloquent models and migrations.
- Events are identified by numeric IDs (`/events/1`) as the brief requests; slugs can be added later
  with route-model binding.

## 10. Submission checklist

- [x] Runnable Laravel project without committed secrets (`.env` ignored, `.env.example` placeholders)
- [x] Named route list from `php artisan route:list` (`evidence/route-list.txt`)
- [x] Passing feature-test output (`evidence/test-output.txt`, 14 tests / 47 assertions)
- [x] Browser evidence for success, validation failure and 404 (`evidence/screenshots/`)
- [ ] GitHub repository URL accessible to the instructor — **to be added**
- [ ] Three-to-five-minute screencast — **to be recorded** (suggested flow: routes file → controller →
      Blade view → invalid submit with the network panel open → valid submit → `/events/999` →
      `php artisan test`)

## 11. Evidence index

| File | Content |
| --- | --- |
| `evidence/route-list.txt` | `php artisan route:list --except-vendor` output |
| `evidence/test-output.txt` | `php artisan test` output |
| `evidence/browser-check.mjs` | Repeats the manual browser checks and rewrites the screenshots |
| `evidence/report.json` | Structured result of the last browser run (statuses, console, form state) |
| `evidence/screenshots/01-events-index-1280px.png` | Event list rendered by Blade |
| `evidence/screenshots/02-event-detail-1280px.png` | Known event detail, pre-filled form |
| `evidence/screenshots/03-unknown-event-404.png` | Friendly 404 for `/events/999` |
| `evidence/screenshots/04-validation-errors-1280px.png` | Server rejection with old input |
| `evidence/screenshots/05-confirmation-1280px.png` | Valid submission confirmation |
| `evidence/screenshots/06-events-index-360px.png` | Phone width, no horizontal overflow |
