# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Agrilien is a French-language marketplace linking farmers and buyers in Nord-Kivu (DRC). It is plain PHP 8.1+ with PDO, one CSS file and one vanilla JS file. There is no framework, Composer, build step or linter config. Only `public/` is served; logic is in `src/`, shared markup in `templates/`.

## Commands

Run from the repository root:

```bash
# Start MariaDB and PHP at http://localhost:8000 (edits are live)
docker compose up -d
docker compose logs -f web
docker compose down        # keeps the data; add -v to wipe it and re-import the schema

# Database shell, and re-running the schema after editing it
docker compose exec db mariadb -uroot agrilien
docker compose exec -T db mariadb --default-character-set=utf8mb4 -uroot < database/schema.sql

# Optional sample listings (development only)
docker compose exec -T db mariadb -uroot < database/demo.sql

# Syntax check
find public src templates -name '*.php' -print0 | xargs -0 -n1 -P8 php -l

# End-to-end test in its own Docker project (about 20 s). Run it before every merge.
tests/smoke.sh
```

- The README describes the XAMPP setup instead. Outside Docker, PHP needs `pdo_mysql`, `mbstring` and `fileinfo`, plus `upload_max_filesize` above 5 MB.
- Use MariaDB (what XAMPP ships). `database/schema.sql` relies on `ADD COLUMN IF NOT EXISTS`, which MySQL rejects.
- `src/database.php` reads `AGRILIEN_DB_HOST`, `_NAME`, `_USER` and `_PASSWORD` from the environment, defaulting to `root` without a password on `127.0.0.1`. PHP does not read `.env`; only Docker Compose does, and it passes the password on. With a password set, add `-p` to the `mariadb` commands above.
- The admin login is in `README.md`.

## Git workflow

- `main` is production. Merge `dev` into it only when the project is production-ready and the user asks for it.
- `dev` is staging. Never commit to `main` or `dev` directly.
- Start each feature or fix on its own branch from an up-to-date `dev`: `feature/<name>`, `fix/<name>`, `docs/<name>`. When it is complete and tested, merge it into `dev` with `--no-ff`. Pull requests target `dev`.
- Commit progressively: one logical change per commit, made as the work advances, each leaving the app working. Do not pile everything into one final commit.
- Commits and pull requests must never carry AI attribution: no `Co-Authored-By`, no "Generated with", no bot author.

## Architecture

Each `public/*.php` file is a page and its own controller, always in this order:

1. `require_once ../src/bootstrap.php` (session, `db()`, helpers; `products.php`, `accounts.php` and `backup.php` are loaded only by the pages that need them), then `require_login()` or `require_role(...)`.
2. Handle POST: `verify_csrf()`, validate, write, `flash()`, `redirect()`. On a validation error, fall through and re-render with `$error` and `$values`.
3. Query data, set `$pageTitle`, include `header.php`, output HTML, include `footer.php`.

**Two layouts, one header.** Setting `$workspaceLayout = true` before including `header.php` gives the signed-in layout (sidebar, and a tab bar with the first four links on phones); otherwise the public layout is used. The menus for each role are defined in `header.php`. `admin.php` and `tableau-de-bord.php` hold several screens selected by `?view=`, checked against a whitelist. A new view needs both the whitelist and the menu entry. The look is described in `DESIGN.md`; `src/html.php` has the shared pieces (`icon()`, `post_button()`, `product_picture()`, `abort()` for error pages).

**Market search.** `app.js` fetches `index.php` again and swaps in `[data-market-results]` from the returned HTML. There is no JSON API, so keep that hook when editing the page.

**Product lifecycle** (`products.status`): a new listing is `published` at once. The farmer can switch it between `published`, `paused` (unavailable) and `sold`, or set it to `deleted`. The admin removal sets `rejected`; when the farmer edits a rejected listing it becomes `pending`, and only the admin can publish it again. Rows are never deleted, because that would cascade to their orders. A product is publicly visible only if it is `published`, its farmer is `active` and `quantity > 0`; that condition is repeated in several queries.

**Order lifecycle** (`orders.status`, in `commandes.php`): `pending` → `accepted` or `rejected` by the farmer, or `cancelled` by the buyer; `accepted` → `completed` by the buyer, who can then leave one review. Stock is checked and decremented when the farmer accepts, not when the order is placed, inside a transaction with `FOR UPDATE` locks. Orders store their own copy of the unit price. They also copy its currency (`CDF` or `USD`); the app knows no exchange rate, so never add or compare amounts across currencies. Users see `accepted` as « Confirmée » and `completed` as « Livrée ». Payment and delivery are arranged between the two parties.

**Contact.** Phone numbers and messaging are for signed-in members only. Buyers can write to any active farmer; a farmer can only answer a buyer who wrote or ordered first (`message_partner()`).

**Accounts.** `delete_account()` empties the row and sets `status = 'deleted'` instead of deleting it, so the other party keeps their orders.

**Schema changes.** `database/schema.sql` is both the installer and the migration, and must stay safe to re-run on an existing database. Add a new column to the `CREATE TABLE` and to the matching `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`.

## Gotchas

- `PDOException` extends `RuntimeException`. Catch it first, or a `RuntimeException` block meant for user-facing messages will swallow database errors.
- Emulated prepares are off, so a named placeholder cannot be used twice in one query (see the three login parameters in `connexion.php`).
- `$_SESSION['user']` is a snapshot taken at login. `require_login()` rechecks only `status`, so code that changes a profile must also update the session, as `parametres.php` does.
- Phones are stored as `+243` plus 9 digits, while forms submit only the 9 digits. For self-registered users `username` is the phone number, so the two must change together.
- Units, currencies, towns and report reasons live in `src/catalog.php`. Report reasons must also match the SQL enum. Categories are rows managed by the admin; `products.category` stores the name, so a rename updates both. A new drawing needs an entry in `CATEGORY_ART`, `recoltes/<key>.svg` and `#cat-<key>` in `icons.svg`.
- Store and delete uploads through the `store_*_image()` and `delete_*_image()` helpers. If the database write fails, delete the new file.
- `database_backup_path()` uses `AGRILIEN_BACKUP_DIR` if set, else `storage/backups`. It must stay outside `public/`.
- Uncaught exceptions are logged and shown as a generic French message by the handler in `bootstrap.php`. Rethrow unexpected errors; never display `getMessage()` from a `PDOException`.
- Dates are shown in Goma time (UTC+2), set in `src/database.php`, `src/backup.php` and the clock in `app.js`. Keep date columns `TIMESTAMP` so they convert.
- User-facing text is in French, with typographic apostrophes (`’`). Escape output with `e()`.
