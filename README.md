# Campus Events Portal — Lab 5 (Client-side Scripting)

SSW3308 Web Development · Lab 5: modern JavaScript integrated with Blade and Bootstrap.

Lab 4's server-rendered pages are unchanged for visitors without JavaScript. On top of them, four ES
modules add progressive filtering, live availability from a JSON endpoint, and form hints — all
attached with `data-*` hooks, `addEventListener` and no inline handlers.

---

## 1. Toolchain

| Component | Version |
| --- | --- |
| Node.js | 24.21.0 (any 22+ works) |
| pnpm | 11.7.0 (`npm` works too; the commands are the same) |
| Vite | 8.4.1 |
| laravel-vite-plugin | 3.2.1 |
| PHP / Laravel / MySQL | 8.4.27 / 13.38.0 / 8.4.6 (from Lab 4) |

## 2. Build and run

```bash
composer install
cp .env.example .env                 # fill DB_* and DB_MIGRATOR_*
php artisan key:generate
php artisan migrate:fresh --seed --database=mysql_migrator

pnpm install
pnpm run build                       # writes public/build/manifest.json

php artisan serve
```

`public/build` is in `.gitignore` (Laravel default), so a fresh clone needs `pnpm install && pnpm run
build` once. `pnpm run dev` runs the Vite dev server with hot reload instead of the built bundle.

`vite.config.js` declares exactly one entry — `resources/js/app.js`. Bootstrap's CSS and
`css/custom.css` stay plain files in `public/`, so there is no CSS build step and no second CSS
framework.

## 3. Module map

| File | Responsibility |
| --- | --- |
| `resources/js/app.js` | entry point: waits for the DOM, then calls the three `init*` functions |
| `resources/js/modules/event-filter.js` | filters the rendered cards by text, category and availability; updates the count and the polite live region |
| `resources/js/modules/availability.js` | live capacity for the selected event with loading / success / full / error states and `AbortController` |
| `resources/js/modules/events-api.js` | the only place that calls `fetch`; checks `response.ok`, guards `response.json()`, exports `ApiError` |
| `resources/js/modules/registration-form.js` | character counter, attendance detail reveal, email hint, focus to the server error summary |

No module declares a global variable; each exports a single `init` function. There are no `onclick`
attributes anywhere in `resources/views` or `public/`.

### The `data-*` contract

| Hook | Element | Consumer |
| --- | --- | --- |
| `data-filter-form` | the GET filter form | `event-filter.js` (intercepts submit) |
| `data-event-list` | the card container | `event-filter.js` |
| `data-event-card` + `data-title`, `data-venue`, `data-category`, `data-availability` | each event card | `event-filter.js` |
| `data-result-count` | "Showing x of y events." | `event-filter.js` |
| `data-filter-status` | visually hidden `role="status" aria-live="polite"` | `event-filter.js` |
| `data-filter-empty` | empty-state alert | `event-filter.js` |
| `data-filter-reset` | Reset link | `event-filter.js` (clears fields without navigating) |
| `data-registration-form` + `data-availability-url` | the registration form | `availability.js`, `registration-form.js` |
| `data-event-select` | the event `<select>` | `availability.js` |
| `data-availability-status` | hint line under the select; `data-state` = idle/loading/success/empty/error | `availability.js` |
| `data-counter-target` | name input, points at `#name-counter` | `registration-form.js` |
| `data-attendance-detail` | paragraph revealed for the chosen mode | `registration-form.js` |
| `data-email-hint` | hint line under the email field | `registration-form.js` |
| `data-error-summary` | the server error alert (`tabindex="-1"`) | `registration-form.js` |

## 4. The JSON endpoint

```http
GET /api/events/1/availability
Accept: application/json
```

```json
{
  "event_id": 1,
  "title": "Sunrise Hackathon",
  "capacity": 120,
  "taken": 48,
  "remaining": 72,
  "availability": "open",
  "starts_at": "2026-12-12T09:00:00+00:00"
}
```

- `Cache-Control: no-store`, so a cached reply cannot show stale capacity.
- Unknown id, non-numeric id and unpublished events answer **404** with a JSON body
  (`tests/Feature/EventAvailabilityTest.php`).
- The endpoint is read-only; the registration itself is still a Blade form POST with CSRF.

## 5. Task evidence

### Task 1 — Create JavaScript modules

- **Files:** `resources/js/app.js`, `modules/event-filter.js`, `modules/registration-form.js`,
  `modules/availability.js`, `modules/events-api.js`, built by `vite.config.js` into
  `public/build/assets/app-*.js`.
- **Success:** the page loads one `type="module"` script (`app.js`), and the counter initialises to
  `0/120`, proving the module ran.
- **Boundary case:** with JavaScript disabled no module runs and the counter keeps its static
  default (`evidence/screenshots/08-no-javascript-1280px.png`); nothing on the page depends on the
  bundle for reading or submitting.

### Task 2 — Add progressive filtering

- **File:** `resources/js/modules/event-filter.js` + the filter form in `events/index.blade.php`.
- **Success:** typing `robot` leaves 1 of 12 cards, the count reads "Showing 1 of 12 events." and the
  live region announces "1 of 12 events match the current filters."
- **Boundary case:** `category=culture` + `availability=full` leaves 0 cards and shows the empty-state
  alert; without JavaScript the same URL is filtered by the server and renders 3 culture cards
  (browser check 17). The server-side filter is covered by `EventPageTest`.

### Task 3 — Enhance the registration form

- **File:** `resources/js/modules/registration-form.js`.
- **Success:** `5/120` counter, attendance detail appears for "Online stream", email hint appears on
  blur, and after a failed submission focus lands on `#validation-summary`.
- **Boundary case:** native constraints are **not** removed (the form has no `novalidate`) and the
  Laravel rules are untouched; the browser run strips `required` with DevTools and the server still
  rejects the request, so the enhancement never becomes the authority.

### Task 4 — Fetch event availability

- **Files:** `modules/availability.js`, `modules/events-api.js`,
  `app/Http/Controllers/EventAvailabilityController.php`, route `events.availability`.
- **Success:** selecting an event shows "72 of 120 places left for Sunrise Hackathon."; a full event
  shows the full message, not an error.
- **Boundary cases:** 404 → "This event is no longer available."; 500 → "The server could not answer
  (500)."; with 2.5 s latency the loading state is visible immediately and is then replaced; two rapid
  selections leave only the newest message because the older request is aborted and a request counter
  discards any late reply.

### Task 5 — Test failure modes

`manual-test.md` holds the 18-row matrix (scenario, steps, expected, actual) with the observed values;
`evidence/screenshots/` hold the states that matter visually. The console recorded no uncaught
exception and no error during the whole run (`evidence/report.json`).

## 6. Tests

```text
Tests:    40 passed (137 assertions)
```

`tests/Feature/EventAvailabilityTest.php` adds six endpoint tests (shape, full event, no-store header,
404 unknown, 404 unpublished, non-numeric id) to Lab 4's 34.

## 7. Evidence index

| File | Content |
| --- | --- |
| `evidence/build-output.txt` | `pnpm run build` output and bundle size |
| `evidence/test-output.txt` | `php artisan test` |
| `evidence/route-list.txt` | named routes including the JSON endpoint |
| `evidence/report.json` | raw result of the browser matrix |
| `manual-test.md` | the matrix itself (repository root) |
| `evidence/screenshots/01…08` | filters, availability states, error focus, no-JS |
| `evidence/browser-check.cjs` | repeats the browser matrix |

## 8. Compatibility notes

- The filter and availability modules remove themselves silently when their hooks are missing, so they
  can be reused on the detail page (which has the form but no card list).
- `card.hidden` and `.d-none` are both set: the class wins for layout, the attribute keeps the card out
  of the accessibility tree.
- The live region text is short and only changes after user action, so it does not flood a screen
  reader.

## 9. Limits and next steps

- Lab 6 replaces the card list with a Vue component tree and turns this endpoint family into a
  paginated API.
- The availability reply is not cached at all; a production deployment would use a short TTL or an
  ETag.
- JavaScript is bundled only for modern browsers (Vite's default target); the page still works
  without it.

## 10. Submission checklist

- [x] Modular JavaScript source (`resources/js/app.js` + four modules)
- [x] JSON availability endpoint
- [x] Manual test matrix covering normal and failure states (`manual-test.md`)
- [ ] GitHub repository URL — **to be added**
- [ ] Screencast — **to be recorded** (filter as you type → availability states → slow network → JS off → error focus)
