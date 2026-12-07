# Evidence index — Lab 4

Everything here was generated from the submitted project by the commands in `../README.md`.
Nothing was edited by hand.

| File | Produced by | Shows |
| --- | --- | --- |
| `migrate-status.txt` | `php artisan migrate:status` | all five migrations ran; the runtime account can read the migrations table |
| `migrate-fresh-seed.txt` | `php artisan migrate:fresh --seed --database=mysql_migrator` | schema rebuilt from scratch and seeded without manual SQL |
| `show-create-table.txt` | `SHOW CREATE TABLE events; SHOW CREATE TABLE registrations` | column types, `UNIQUE KEY registrations_event_id_email_unique`, `FOREIGN KEY ... ON DELETE CASCADE`, indexes |
| `mysql-integrity.txt` | `mysql` client as `campus_app` | duplicate registration → error 1062, orphan registration → error 1452, cascade delete inside a rolled-back transaction, `CREATE TABLE` denied with 1142 |
| `events-table.txt` | `SELECT id, title, capacity, status FROM events` | the 14 seeded events |
| `test-output.sqlite.txt` | `php artisan test` | 34 tests, 123 assertions |
| `test-output.mysql.txt` | `php artisan test` with `DB_CONNECTION=mysql` | the same 34 tests against MySQL 8.4 |
| `browser-report.json` | `node evidence/browser-check.cjs` | per-step results, HTTP statuses, console output |
| `route-list.txt` | `php artisan route:list --except-vendor` | 11 application routes |
| `screenshots/*.png` | `node evidence/browser-check.cjs` | public list, detail, confirmation, organizer index, validation, create, update, delete modal, delete, full event, phone width |

## Re-running the browser evidence

```bash
php artisan serve --port=8125
```

```powershell
$env:LAB4_BASE="http://127.0.0.1:8125"; node evidence/browser-check.cjs
```

The script drives a headless Edge/Chrome over the DevTools Protocol: it browses, registers, creates an
event, edits it, opens the delete modal, deletes it, and tries to register for a full event. It writes
the screenshots and `browser-report.json`; it exits non-zero if a step fails.

## Re-running the MySQL evidence

```powershell
$env:MYSQL_PWD="<app-password>"
mysql -h 127.0.0.1 -P 3307 -u campus_app campus_events -e "SHOW CREATE TABLE registrations;"
```

The duplicate and orphan inserts in `mysql-integrity.txt` are expected to fail; that is the point of
the constraint.
