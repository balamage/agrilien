# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Agrilien is a French-language marketplace linking farmers and buyers in Nord-Kivu (DRC). It is plain PHP 8.1+ with PDO, one CSS file and one vanilla JS file. There is no framework, Composer, build step, linter config or test suite. The app lives in the `agrilien/` subfolder, which is the web root.

## Commands

Run from the repository root:

```bash
# Start MariaDB and PHP at http://localhost:8000 (edits to agrilien/ are live)
docker compose up -d
docker compose logs -f web
docker compose down        # keeps the data; add -v to wipe it and re-import database.sql

# Database shell, and re-running the schema after editing it
docker compose exec db mariadb -uroot agrilien
docker compose exec -T db mariadb --default-character-set=utf8mb4 -uroot < database.sql

# Syntax check, the only automated check available
find agrilien -name '*.php' -print0 | xargs -0 -n1 -P8 php -l
```

- The README describes the XAMPP setup instead. Outside Docker, PHP needs `pdo_mysql`, `mbstring` and `fileinfo`, plus `upload_max_filesize` above 5 MB.
- Use MariaDB (what XAMPP ships). `database.sql` relies on `ADD COLUMN IF NOT EXISTS`, which MySQL rejects.
- `includes/database.php` reads `AGRILIEN_DB_HOST`, `_NAME`, `_USER` and `_PASSWORD` from the environment, defaulting to `root` without a password on `127.0.0.1`. PHP does not read `.env`; only Docker Compose does, and it passes the password on. With a password set, add `-p` to the `mariadb` commands above.
- The admin login is in `README.md`. Keep it, `database.sql` and `backups/` outside `agrilien/`, where anyone could download them.

## Git workflow

- `main` is production. Merge `dev` into it only when the project is production-ready and the user asks for it.
- `dev` is staging. Never commit to `main` or `dev` directly.
- Start each feature or fix on its own branch from an up-to-date `dev`: `feature/<name>`, `fix/<name>`, `docs/<name>`. When it is complete and tested, merge it into `dev` with `--no-ff`. Pull requests target `dev`.
- Commit progressively: one logical change per commit, made as the work advances, each leaving the app working. Do not pile everything into one final commit.
- Commits and pull requests must never carry AI attribution: no `Co-Authored-By`, no "Generated with", no bot author.
- PHP files, `README.md` and `database.sql` use CRLF line endings. Keep them, or the whole file shows up as changed.

## Architecture

Each top-level `.php` file is a page and its own controller, always in this order:

1. `require_once includes/bootstrap.php` (session, `db()`, helpers), then `require_login()` or `require_role(...)`.
2. Handle POST: `verify_csrf()`, validate, write, `flash()`, `redirect()`. On a validation error, fall through and re-render with `$error` and `$values`.
3. Query data, set `$pageTitle`, include `header.php`, output HTML, include `footer.php`.

**Two layouts, one header.** Setting `$workspaceLayout = true` before including `header.php` gives the logged-in sidebar layout; otherwise the public layout is used. The sidebar menus for each role are defined in `header.php`. `admin.php` and `tableau-de-bord.php` hold several screens selected by `?view=`, and each checks the value against its own whitelist. A new view needs both the whitelist and the `header.php` menu entry.

**Market search.** `app.js` fetches `index.php` again and swaps in `[data-market-results]` and `.category-strip` from the returned HTML. There is no JSON API, so keep those hooks when editing the page.

**Product lifecycle** (`products.status`): `pending` → `published` or `rejected` by the admin. The farmer can toggle `published` and `paused`. Editing a `rejected` product sends it back to `pending`; editing a published one does not trigger review again. The admin "delete" action sets `rejected` and removes the image, because deleting the row would cascade to its orders. A product is publicly visible only if it is `published`, its farmer is `active` and `quantity > 0`; that condition is repeated in several queries.

**Order lifecycle** (`orders.status`, in `commandes.php`): `pending` → `accepted` or `rejected` by the farmer, or `cancelled` by the buyer; `accepted` → `completed` by the buyer, who can then leave one review. Stock is checked and decremented when the farmer accepts, not when the order is placed, inside a transaction with `FOR UPDATE` locks. Orders store their own copy of the unit price. Payment and delivery are arranged outside the app, over WhatsApp.

**Schema changes.** `database.sql` is both the installer and the migration, and must stay safe to re-run on an existing database. Add a new column to the `CREATE TABLE` and to the matching `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`.

## Gotchas

- `PDOException` extends `RuntimeException`. Catch it first, or a `RuntimeException` block meant for user-facing messages will swallow database errors.
- Emulated prepares are off, so a named placeholder cannot be used twice in one query (see the three login parameters in `connexion.php`).
- `$_SESSION['user']` is a snapshot taken at login. `require_login()` rechecks only `status`, so code that changes a profile must also update the session, as `parametres.php` does.
- Phones are stored as `+243` plus 9 digits, while forms submit only the 9 digits. For self-registered users `username` is the phone number, so the two must change together.
- These lists are duplicated and must be kept in sync: categories (`index.php`, `publier.php`, `modifier-produit.php`, `product_icon()`), units (`publier.php`, `modifier-produit.php`), towns (`inscription.php`, `parametres.php`), report reasons (`signaler.php`, `admin.php`, the SQL enum).
- Store and delete uploads through the `store_*_image()` and `delete_*_image()` helpers. If the database write fails, delete the new file.
- `database_backup_path()` decides where the admin backup goes: `AGRILIEN_BACKUP_DIR` if set (`backups/` under Docker), else a per-OS default. It must stay outside the web root.
- Uncaught exceptions are logged and shown as a generic French message by the handler in `bootstrap.php`. Rethrow unexpected errors; never display `getMessage()` from a `PDOException`.
- User-facing text is in French, with typographic apostrophes (`’`). Escape output with `e()`.
