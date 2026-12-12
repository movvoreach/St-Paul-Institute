# LearnCore deployment

This repository deploys the Laravel API to Render with Supabase PostgreSQL. The Vue SPA is in the separate `movvoreach/St-Paul-Institute_app` repository and deploys to Vercel.

## Inspection findings

- Backend: Laravel 12.77, PHP requirement `^8.2`, Sanctum 4.3 bearer-token authentication, and Spatie Permission 6.25. Role/permission middleware is already used by the API. This setup keeps that architecture.
- Frontend: Vue 3.5.42, Vue Router 5.3.0, Vite 8.2.2, Axios 1.20.0, npm lockfile v3. The Vite 8 Node requirement (`^20.19.0 || >=22.12.0`) is encoded in `package.json`; local Node 26.13.1 meets it.
- API requests use one Axios instance and `Authorization: Bearer` tokens. Production builds read `VITE_API_BASE_URL`; no database credentials or Supabase service keys belong in Vercel.
- Laravel already provides `/up`. CORS is now restricted by `CORS_ALLOWED_ORIGINS` (and optional explicit regex patterns).
- Local uploads use Laravel storage. Homework attachments use the private default disk; avatars, lesson media, and event covers use the public disk. Both can use Supabase Storage's S3 API. Private file endpoints use expiring signed URLs; file downloads now stream or redirect through the configured storage disk instead of requiring a local absolute path.
- `calendar:send-reminders` is scheduled daily at 07:00 in the configured school timezone. No `ShouldQueue` job classes were found. The free Render plan does not provide persistent disks, background workers, cron jobs, or one-off jobs.
- The Supabase database currently contains 63 sample/demo users from an earlier requested seed, whose fixtures use the shared default password `password`. Review, disable, or rotate those accounts before inviting real users; deployment steps below do not change or delete records.
- The local backend database configuration already had a user change adding a named Supabase connection. That change is preserved.

## Deployment limitations

Render describes its free instances as unsuitable for production. A free web service sleeps after 15 minutes without traffic, takes about a minute to wake, and loses its local filesystem on restarts, redeploys, and spin-down. Free instances can restart at any time and do not include persistent disks, shell access, one-off jobs, workers, or cron jobs. External database and object-storage traffic also count toward Render's service-initiated traffic limits. Therefore this is a reproducible $0 hobby/demo deployment, not a production service with uptime, data durability, or scheduled-job guarantees. Keep database and student-file data in Supabase and retain independent backups.

Render blocks outbound SMTP on ports 25, 465, and 587. Password reset and notification email require an HTTPS mail API or a provider-supported alternate SMTP port. Verify delivery before relying on these flows.

## 1. Prepare Supabase

Use the existing Supabase PostgreSQL project. In Project Settings > Database, select the Session Pooler and copy its host, port, database, and username exactly. Session pooling is the straightforward option for Laravel/PDO; enable SSL with `sslmode=require` (the configured named `supabase` connection already requires SSL).

Set these as **Render backend environment variables**. Store the password as a secret; do not paste it into frontend variables, source files, GitHub, build arguments, or Docker layers.

```text
DB_CONNECTION=supabase
SUPABASE_DB_HOST=<session-pooler host>
SUPABASE_DB_PORT=<session-pooler port>
SUPABASE_DB_DATABASE=postgres
SUPABASE_DB_USERNAME=<session-pooler username>
SUPABASE_DB_PASSWORD=<secret>
```

Before applying migrations, take a database backup and inspect status and SQL against the existing database:

```sh
php artisan migrate:status --database=supabase
php artisan migrate --database=supabase --pretend
```

Review every pending migration and confirm it only performs the intended additive change. Several migration `down()` methods drop tables or columns; do not roll back production migrations casually. Never use `migrate:fresh` or `db:wipe`. No production migrations are run as part of this deployment preparation.

For a manual backup, use `pg_dump` with a Supabase connection string kept in a local secret manager or `.pgpass`, not in shell history:

```sh
pg_dump --format=custom --no-owner --no-acl --file=learncore-backup.dump "<private connection string>"
```

Restore a backup into a separate staging project first. Do not use `pg_restore --clean` against the live database. Verify Supabase's plan-specific backup retention in its dashboard and keep an independent copy.

## 2. Configure Render

Create a Web Service from the GitHub repository:

- Runtime: Docker
- Root/build context: repository root (`.`)
- Dockerfile path: `Dockerfile`
- Health check path: `/up`
- Plan: Free for a hobby/demo deployment, with the limitations above
- Do not attach a local database or rely on a container disk

The Docker entrypoint reads Render's `PORT`, renders the Nginx listener, caches Laravel config, and starts Nginx and PHP-FPM. It never runs a migration or seeder. Set the environment values from `.env.production.example` in the Render dashboard. Generate an application key once with `php artisan key:generate --show` in a trusted local Laravel checkout, then save the result as Render's `APP_KEY` secret. Do not rotate it during routine deploys; existing encrypted data depends on it.

Required settings:

```text
APP_ENV=production
APP_DEBUG=false
APP_KEY=<generated key, secret>
APP_URL=https://<render-service>.onrender.com
TRUSTED_PROXIES=*
FRONTEND_URL=https://<vercel-project>.vercel.app
CORS_ALLOWED_ORIGINS=https://<vercel-project>.vercel.app
LOG_CHANNEL=stderr
SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Add the custom production domain to both `FRONTEND_URL` and `CORS_ALLOWED_ORIGINS` if you use one. Add Vercel preview origins only if required; prefer exact origins over broad patterns. The API uses bearer tokens and does not need credentialed browser cookies.

`QUEUE_CONNECTION=sync` runs any dispatched job inline in the web request; it does not provide asynchronous processing. No queued jobs currently implement `ShouldQueue`. The calendar reminder schedule will not run reliably on Render Free because cron and background services are not available there. Use a paid cron/worker or move scheduling to a reliable external scheduler before depending on reminders.

After setting variables, deploy and check the Render logs and `https://<render-service>.onrender.com/up`. For a release that requires schema changes, first back up the database, review the migration SQL, then run only the approved `php artisan migrate --database=supabase --force` command from a trusted environment. The free plan lacks a one-off job/shell feature; plan the migration execution path before enabling code that depends on a new column/table.

## 3. Optional durable uploads with Supabase Storage

The S3 filesystem adapter is included. In Supabase Storage, create two buckets:

1. `student-documents-private`, with public access disabled.
2. `learncore-public`, public only if you intend avatars, lesson media, and event/media images to be readable by anyone with the URL.

Enable S3 protocol access and create S3 credentials in Supabase Storage settings. The S3 access key pair bypasses Storage RLS and can operate across buckets, so keep both values only in Render's secret environment. Configure:

```text
FILESYSTEM_DISK=supabase
PUBLIC_FILESYSTEM_DRIVER=s3
FILESYSTEM_THROW=true
SUPABASE_STORAGE_ENDPOINT=https://<project-ref>.storage.supabase.co/storage/v1/s3
SUPABASE_STORAGE_REGION=<region from Supabase S3 settings>
SUPABASE_STORAGE_ACCESS_KEY_ID=<secret>
SUPABASE_STORAGE_SECRET_ACCESS_KEY=<secret>
SUPABASE_STORAGE_PRIVATE_BUCKET=student-documents-private
SUPABASE_STORAGE_PUBLIC_BUCKET=learncore-public
SUPABASE_STORAGE_PUBLIC_URL=https://<project-ref>.supabase.co/storage/v1/object/public/learncore-public
```

The Laravel default disk is private for homework attachments/submissions. The explicit `public` disk holds content intended to be public. Do not put student submissions or confidential records in the public bucket. The short-lived Laravel-signed file routes check the file record and stream private files; S3-backed media routes redirect to a temporary object URL after their existing API authentication/signature check. Test upload, download, delete, and video seeking with representative file sizes before launch.

Allow browser `GET`/`HEAD` requests from the Vercel production origin in the Storage bucket's CORS settings if video range requests or direct public asset URLs are blocked by the browser.

Without this configuration, Laravel uses container-local storage. Those files are temporary on Render Free and disappear when the container restarts, sleeps, or redeploys.

## 4. Configure Vercel

Import `movvoreach/St-Paul-Institute_app` as a separate Vercel project:

- Root Directory: `.` (repository root)
- Framework preset: Vite
- Install command: `npm ci`
- Build command: `npm run build`
- Output directory: `dist`
- Environment variable for Production: `VITE_API_BASE_URL=https://<render-service>.onrender.com/api`

The root `vercel.json` file configures those build settings and sends SPA history routes to `index.html`. `VITE_API_BASE_URL` is public browser configuration; it must contain only the API base URL. Never add database, Storage S3, service-role, or application keys to Vercel.

The included Vite fallback uses `/api` when no API variable is set, so the production variable must be set in Vercel before building. Redeploy after changing environment variables.

The separate Flutter client also uses this API. Its base URL defaults to localhost for development and can be changed in the app's profile/settings screen; set it to `https://<render-service>.onrender.com/api` in any production mobile build. No mobile app release is part of this deployment.

## 5. GitHub and secrets

Connect both Render and Vercel to the GitHub repository and enable deploy-on-push only after the deployment variables are configured. Keep `.env` files local. The frontend `.env` file is excluded from the frontend repository. Keep all `.env` files local and out of Git. Do not commit backend `.env`, local SQLite databases, dumps, APP_KEY values, DB passwords, or Supabase S3 credentials.

Never put a Supabase service-role key in Vue/Vite environment variables. Vite exposes every `VITE_*` variable to the browser bundle.

## 6. Logs and troubleshooting

- `502` or failed health check: inspect Render logs for Nginx/PHP-FPM startup, `APP_KEY`, and the `/up` response.
- Database connection error: compare the Render secret variables with Supabase's Session Pooler values and verify SSL/network availability.
- `419`/CORS/browser preflight error: check the exact frontend origin in `CORS_ALLOWED_ORIGINS`, then redeploy the API.
- Missing uploads after restart: verify that both filesystem variables point to Supabase Storage and that the bucket names/credentials are correct.
- Invalid signed video/download URL: verify `APP_URL`, HTTPS proxy handling, and the system clock; signed URLs expire.
- Slow first request: expected after a free service idles; Render says spin-up can take about a minute. The Axios timeout accounts for this, but the browser still waits.
- Email not delivered: use HTTPS email API integration or a supported non-blocked SMTP port; standard Gmail SMTP ports are blocked from Render.

Check application logs in the Render dashboard. Do not enable `APP_DEBUG` in production.

## Optional Telegram exception alerts

Add the Telegram bot to the target group with permission to send messages. Set `TELEGRAM_BOT_TOKEN` as a Render secret and `TELEGRAM_CHAT_ID` as the target group ID. For a forum topic, optionally set `TELEGRAM_MESSAGE_THREAD_ID`. Alerts are sent only when both the token and chat ID are configured. Alerts include the request URL and context; sensitive query values such as email, phone, password, and token are redacted. Repeated identical exceptions are suppressed for one minute.

## 7. Test and release checklist

Run the Vue production build and Laravel tests locally before release. Tests should use the SQLite in-memory test configuration in `phpunit.xml`, not the Supabase connection. Then validate the Docker build, API health route, login/token flow, role-protected routes, CORS preflight, file upload/download, and transcript export against a disposable staging database and Storage buckets.

Production deployment is not complete until demo accounts/passwords have been reviewed, email delivery is verified, Supabase backups are confirmed, and any required scheduler is moved to a reliable worker/cron service. The current locked production dependencies pass `composer audit --locked --no-dev` after compatible security patch updates.

## Provider references

- [Render free instance limitations](https://render.com/docs/free)
- [Render web services and port configuration](https://render.com/docs/web-services)
- [Vercel project configuration](https://vercel.com/docs/project-configuration/vercel-json)
- [Supabase S3 compatibility](https://supabase.com/docs/guides/storage/s3/compatibility)
- [Supabase S3 authentication and credentials](https://supabase.com/docs/guides/storage/s3/authentication)
