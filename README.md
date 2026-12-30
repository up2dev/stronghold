<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/assets/logo-wordmark-dark.svg">
    <img src="docs/assets/logo-wordmark.svg" alt="Stronghold" width="320">
  </picture>
</p>

# Stronghold

English | [Français](README.fr.md)

A ready-to-use Laravel API starter, built on [Rivet](https://github.com/up2dev/rivet): login with two-factor
authentication, users, roles and permissions, files, emails.

PHP 8.4 or later (8.6 in the Docker image), Laravel 13, PostgreSQL.

## Installation

```bash
make install
make admin email=me@example.com
```

`make help` displays all the commands.

| Service | Address |
|---|---|
| API | http://localhost:8000/api |
| State of the API and of the database | http://localhost:8000/health |
| Development emails (Mailpit) | http://localhost:8025 |
| Documentation of the routes, always up to date | http://localhost:8000/docs/api |

The routes can be tried from the documentation. It keeps the tokens received: after the login, just type the
code of the second factor, the other routes then use the `token` by themselves.

## What Stronghold contains

| Routes | Purpose |
|---|---|
| `/api/auth` | Login, profile, forgotten password, two-factor authentication (provided by Rivet) |
| `/api/auth/notification` | Notifications of the logged-in user: list, reading (`PUT read`), deletion |
| `/api/user` | Users. `PUT {id}/pwd/renew` sends a password link, `DELETE {id}/2fa` removes the two-factor authentication |
| `/api/role`, `/api/permission` | Roles and permissions |
| `/api/route` | Routes of the API and their permission |
| `/api/storage/media`, `/api/storage/file` | Accepted file types, and files |

The filters, the sorting, the relations and the details of each route are in the
[Rivet reference](https://github.com/up2dev/rivet/blob/main/docs/USAGE.md).

Compared with Rivet alone:

- the email is the login, and the user has a name, a surname and a last login date (`logged_at`, empty after
  a logout);
- the messages and the emails follow the `Accept-Language` header, in French or in English;
- two-factor authentication is mandatory (`TWO_FACTOR_FORCE_ENROLLMENT`);
- the files are on a private disk.

## Adding a resource

Create the table, then generate the classes:

```bash
make migrate
make crud table=articles
```

The command displays the routes to copy into the `rivet.auth:sanctum` group of `routes/api.php`. Then:

```bash
make seed
```

`make seed` creates the permissions of the new routes and gives them to the `ADMIN` role. **Without a
permission, a route is open to any logged-in user**: run this command again after adding routes, in production
too. `AccessTest` checks that no route is public by mistake.

## Notifications

`$user->notify(new TwoFactorReset);` shows a notification in the bell of the front and on the devices of the user,
even with the application closed. Adding one, testing and going to production:
[docs/NOTIFICATIONS.md](docs/NOTIFICATIONS.md).

## Rules to follow with Rivet

- **Naming.** `ArticleController`, `ArticleRepository`, `ArticleValidator` and `Article` find each other by
  their name, in the same subfolder.
- **Relations.** A relation must declare its return type (`: BelongsTo`), otherwise `?with=` refuses it.
- **Writing.** Only the columns of `$fillable` are saved.
- **Owner.** With a `user_id` column, users only see and edit their own rows. To let an administrator manage
  them, see `$AUTH_UNLIMITED` in the reference.
- **`users` table.** It is created by Rivet: change it with a migration, like `add_names_to_users_table`.
- **Permissions without a route.** The pages of the front (`DUMMY_*`) are declared in
  `config/permissions.php`.

## Configuration

`.env.example` contains the useful settings, `config/` only what differs from Laravel and Rivet. To change
another file: `php artisan config:publish`.

**Logo and color.** To use those of your application, replace `public/images/logo.png` (square PNG) and change
`MAIL_BRAND_COLOR`. They are used by the emails, the documentation of the routes and the TOTP apps that display
logos.

**Journal of the changes.** It records the creations, updates and deletions in MongoDB. In `.env`:

```
IS_LOGGED=true
JOURNAL=1
COMPOSE_PROFILES=journal
```

Then `make up`, and `composer require mongodb/laravel-mongodb` in `make sh`.

## Tests

```bash
make test    # SQLite database in memory
make lint    # code style
make audit   # known CVEs of the dependencies
```

The CI runs these checks on each push, on SQLite and PostgreSQL, and every Monday for the new CVEs.

## Production

```bash
docker build --target prod -t stronghold .
```

The image serves the API with Apache on port 80, behind an HTTPS reverse proxy. Give it the variables of
`.env.example`, with at least:

| Variable | Value |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_KEY` | `php artisan key:generate --show`. Keep it: changing it requires new TOTP enrollments |
| `APP_URL`, `FRONTEND_URL` | Addresses of the API and of the front |
| `DB_*`, `MAIL_*` | Database and email server |
| `VAPID_*` | `php artisan webpush:vapid --show`. Empty: no notification on the devices |

Keep `storage/app` on a volume. At each update, run `php artisan migrate --seed --force`. The scheduled tasks
need a second container, with the command `php artisan schedule:work`.

## License

MIT
