# GiftRoll

GiftRoll is a free, accountless gift exchange website. Hosts create an exchange, share an invite link, and use a private creator code to manage the exchange and close sign-ups. Participants use the same invite link to sign up and later reveal their recipient with a personal draw code, without creating accounts.

Maintained by [JoannaCodes](https://github.com/JoannaCodes). See [Releases](https://github.com/JoannaCodes/GiftRoll/releases) and [version tags](https://github.com/JoannaCodes/GiftRoll/tags) for the project history.

## Technology stack

- **Laravel 12 / PHP 8.2+** for pages, exchange logic, and protected creator actions.
- **Vite** for building the front-end assets used by Laravel.
- **Supabase Postgres** for hosted exchange data. Laravel connects to the database server-side; database credentials stay in environment variables and are never sent to browsers.
- **GitHub** for source control and collaboration.
- **A PHP-capable host** for the live website. GitHub Pages cannot execute Laravel/PHP, so it is not the web host for this stack.

The site does not require accounts for hosts or participants. The creator access code is an exchange-specific secret, and each participant receives a private draw code. GiftRoll looks up codes using hashes and keeps an encrypted copy for the host to resend privately.

## Local setup

Requirements: PHP 8.2+, Composer, and Node.js with npm.

```sh
composer install
copy .env.example .env
php artisan key:generate
npm install
npm run build
php artisan serve
```

Set the database connection values in `.env` before running migrations. Never commit `.env` or production database credentials.

## Deployment

### Render Free with Supabase Postgres

Create a Render **Web Service** from the GitHub repository. Choose the **Docker** runtime and **Free** instance type, and set the health check path to `/up`. The Dockerfile builds the Vite assets and serves Laravel from `public/` on port `10000`.

Set these variables in the Render service before deploying:

| Variable | Value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | The HTTPS URL shown for the Render service |
| `APP_KEY` | For a new database, generate once with `php artisan key:generate --show`. For existing exchange data, keep the key that encrypted it. |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | The Supabase **Session pooler** connection URL, with the URL-encoded database password and `sslmode=require` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `LOG_CHANNEL` | `stderr` |

Use a fresh Supabase database for a first public deployment. If reusing a database with exchange data, check pending migrations first. The December 3 draw-access migration requires empty exchange tables and will stop startup if it is pending and those tables contain rows. Keep `APP_KEY` and `DB_URL` in Render's environment settings. GiftRoll uses Postgres directly, so a dedicated Supabase project for GiftRoll can have its Data API disabled.

After deploying, check `/up`, then create a sample exchange and test joining, drawing, and revealing from separate browser sessions. Render Free sleeps after 15 minutes of inactivity, and Supabase Free can pause after a week of low database activity.
