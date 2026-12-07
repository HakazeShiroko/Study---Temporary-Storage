# Evidence index — Lab 5

Generated from the submitted project by the commands in `../README.md`. Nothing was edited by hand.

| File | Produced by | Shows |
| --- | --- | --- |
| `build-output.txt` | `pnpm run build` | one entry, `app-*.js` 4.94 kB, manifest written |
| `test-output.txt` | `php artisan test` | 40 tests, 137 assertions |
| `test-output.mysql.txt` | `php artisan test` with `DB_CONNECTION=mysql` | the same 40 tests against MySQL 8.4 |
| `route-list.txt` | `php artisan route:list --except-vendor` | includes `GET api/events/{event}/availability` |
| `report.json` | `node evidence/browser-check.cjs` | every matrix row: filter counts, live-region text, availability states, 422 keys, no-JS result |
| `screenshots/01-filters-applied-1280px.png` | same script | category + availability filter with the empty state |
| `screenshots/02-availability-success-1280px.png` | same script | "72 of 120 places left for Sunrise Hackathon." |
| `screenshots/03-availability-full-1280px.png` | same script | full event message |
| `screenshots/04-availability-404-1280px.png` | same script | 404 error state |
| `screenshots/05-availability-loading-1280px.png` | same script | loading state while the network is throttled |
| `screenshots/06-error-summary-focus-1280px.png` | same script | focus on the server error summary |
| `screenshots/07-availability-500-1280px.png` | same script | staged 500 error state |
| `screenshots/08-no-javascript-1280px.png` | same script | server-side filter with scripts disabled |

## Re-running

```bash
php artisan serve --port=8126
```

```powershell
$env:LAB5_BASE="http://127.0.0.1:8126"; node evidence/browser-check.cjs
```

The script drives headless Edge/Chrome over the DevTools Protocol. It needs Node.js 22+ and a built
`public/build` (`pnpm run build`). It rewrites the screenshots and `report.json`, and exits non-zero
if a step fails.
