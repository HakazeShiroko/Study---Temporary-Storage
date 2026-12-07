# Manual test matrix — Lab 5

Browser: Microsoft Edge 155 (Chromium 155), headless, driven over the DevTools Protocol so every
step below is repeatable. Application served by `php artisan serve` on `127.0.0.1:8126`, assets built
with `pnpm run build`. Raw results: `evidence/report.json`; screenshots: `evidence/screenshots/`.

Run the whole matrix with:

```bash
node evidence/browser-check.cjs
```

## Normal behaviour

| # | Scenario | Steps | Expected | Actual |
| --- | --- | --- | --- | --- |
| 1 | Modules boot | Open `/` | One module script loads, the character counter initialises | `app-CC6PtaY0.js` loaded, counter `0/120` |
| 2 | Search filter | Type `robot` in the search box | Only matching cards stay, count and live region update | 1 of 12 cards, "Showing 1 of 12 events.", live region "1 of 12 events match the current filters." |
| 3 | Combined filter | Category `culture` + availability `full` | No matches, visible empty-state message | 0 cards, "No events match those filters on this page.", live region "No events match the current filters." |
| 4 | Reset | Press Reset | All cards return, fields empty, count restored | 12 cards, all fields empty, "Showing 12 of 12 events." |
| 5 | Availability success | Select "Sunrise Hackathon" | Loading state, then remaining places | state `success`, "72 of 120 places left for Sunrise Hackathon." |
| 6 | Availability full | Select the event marked `(full)` | Full message, not an error | state `empty`, "Language Exchange Café is full. Email the organiser to join the waitlist." |
| 7 | Character counter | Type `Aisha` in the name field | Counter tracks the length against `maxlength` | `5/120` |
| 8 | Attendance reveal | Choose "Online stream" | Attendance detail appears | "The stream link is emailed 24 hours before the event…" |
| 9 | Immediate hint | Type `not-an-email`, leave the field | Hint without removing native validation | "Include an @ and a domain, for example name@campus.edu." |
| 10 | Error summary focus | Submit with an invalid email | Focus moves to the server summary | `document.activeElement` is `#validation-summary` |
| 11 | Phone width | Viewport 360 px | One card per row, no horizontal page scroll | 1 card per row, page overflow 0 |

## Failure modes

| # | Scenario | Steps | Expected | Actual |
| --- | --- | --- | --- | --- |
| 12 | Slow network | DevTools network throttle 2.5 s latency, then change the selected event | Loading state is visible immediately, then the result replaces it | state `loading` "Checking how many places are left…", then `success` "72 of 120 places left" |
| 13 | 404 | Add an option with value `999999`, select it | Error state, no uncaught error | state `error`, "This event is no longer available. Choose the event again to retry." |
| 14 | 422 | `fetch('/registrations', POST JSON invalid)` with the CSRF token | 422 with field errors | status 422, `errors` keys `name`, `email`, `attendance_mode`, `terms` |
| 15 | 500 | DevTools intercepts `*availability*` and answers 500 | Error state, no uncaught error | state `error`, "The server could not answer (500). Choose the event again to retry." |
| 16 | Stale reply | Throttle the network, select event 2 and immediately event 3 | Only the last selection may be displayed | Message ends on "138 of 150 places left for Courtyard Music Night." (event 3); the reply for event 2 was aborted |
| 17 | JavaScript disabled | DevTools disables scripts, open `/?category=culture` | Server-side filter still works, cards visible | 3 cards, all `category="culture"`, none hidden by the module, counter shows the static default |
| 18 | Console | Inspect the console for the whole run | No uncaught exception, no console error | none recorded (`exceptions: []`) |

## Notes

- The 500 case is staged with the DevTools `Fetch` domain (`Fetch.fulfillRequest`, status 500) so the
  matrix can run without stopping MySQL. The same code path is exercised by a real 500: stopping the
  database makes the endpoint answer 500 and the module shows the same message.
- The 422 case uses the JSON API shape that Lab 6 will rely on; the HTML form still receives a 302
  redirect with the errors in the session.
- With JavaScript disabled the availability text is absent, but the plain form still posts and the
  server validates it, so no functionality is lost.
