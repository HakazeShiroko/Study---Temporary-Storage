# Campus Events Portal — SSW3308 Web Development

Coursework repository for the SSW3308 / SSE3308 web development labs. Each laboratory lives on its
own branch, with that lab's project at the repository root.

| Branch | Laboratory | What it contains |
| --- | --- | --- |
| `lab2` | Visual styling | Static Campus Events Portal: semantic HTML, Bootstrap 5.3.8, responsive shell, accessible schedule table and registration form, evidence screenshots |
| `lab3` | Server programming | Laravel 13 application: named routes, controllers, Blade layouts, Form Request validation, friendly 404, feature tests |
| `lab4` | CRUD operations | MySQL 8.4 schema with constraints, Eloquent models, factories and seeders, organizer CRUD with pagination and filters, transactional registration, integrity tests |
| `lab5` | Client-side scripting | Vite + ES modules: progressive filtering, live availability from a JSON endpoint, form enhancements, failure-mode test matrix |

## Getting a branch

```bash
git clone https://github.com/HakazeShiroko/Study---Temporary-Storage.git
cd Study---Temporary-Storage
git switch lab5                 # or lab2 / lab3 / lab4
```

## Running each lab

- `lab2` — open `index.html`, or serve the folder with any static server.
- `lab3` / `lab4` / `lab5` — Laravel projects:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```

- `lab4` and `lab5` also need MySQL and the migration account described in their README
  (`php artisan migrate:fresh --seed --database=mysql_migrator`).
- `lab5` needs the front-end build once: `pnpm install && pnpm run build` (the built bundle is
  committed as well, so the page also works straight after cloning).

Every branch has its own README with versions, commands, task evidence and a test record.
Secrets are not committed: `.env` stays local and `.env.example` holds placeholders only.
