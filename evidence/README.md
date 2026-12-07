# Evidence index — Lab 3

All files here were produced from the submitted project by the commands shown in
`../README.md`. Nothing was edited by hand.

| File | Produced by | What it shows |
| --- | --- | --- |
| `route-list.txt` | `php artisan route:list --except-vendor` | The three named application routes with their controller actions |
| `test-output.txt` | `php artisan test` | 14 feature tests, 47 assertions, all passing |
| `report.json` | `node evidence/browser-check.mjs` | HTTP status per navigation, console messages, exceptions, and the state of the form after a server rejection |
| `screenshots/01-events-index-1280px.png` | same script | Event list rendered from the server array |
| `screenshots/02-event-detail-1280px.png` | same script | `/events/2`, form pre-selected to that event |
| `screenshots/03-unknown-event-404.png` | same script | `/events/999`, friendly 404 page |
| `screenshots/04-validation-errors-1280px.png` | same script | Client checks removed, invalid email posted, server rejects and returns old input |
| `screenshots/05-confirmation-1280px.png` | same script | Valid submission confirmation |
| `screenshots/06-events-index-360px.png` | same script | Phone width, no horizontal overflow |

## Re-running

```bash
php artisan serve --port=8123
LAB3_BASE=http://127.0.0.1:8123 node evidence/browser-check.mjs
```

The script needs Node.js 22+ and Microsoft Edge or Google Chrome. It does not modify the
application: it drives a headless browser over the DevTools Protocol, submits the real form and
records what the server returned.
