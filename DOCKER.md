# Docker

The Laravel application is at the repository root. The image uses the repository root as its build context and includes the Nginx and Supervisor configuration under `docker/`.

The root `.dockerignore` is used by this root-context build.

## Build

From the repository root:

```sh
docker build --file Dockerfile --tag learncore-api:local .
```

The image uses PHP 8.3 FPM, Nginx, and Supervisor. PHP extensions include PostgreSQL PDO, GD, Intl, mbstring, curl, ZIP, EXIF, OPcache, and PCNTL. Composer installs locked production dependencies only. PHP-FPM is limited to two workers to fit the small free instance memory budget. The image does not contain a `.env` file; runtime settings come from environment variables.

## Run locally

Create a local-only environment file for Docker from `.env.production.example`, fill in development values, and do not commit it. Start the container with:

```sh
docker run --rm --name learncore-api --env-file .env.docker -e PORT=10000 -p 10000:10000 learncore-api:local
```

PowerShell users can put the command on one line. Check `http://localhost:10000/up` for the Laravel health response. The production image requires `APP_KEY` at startup and does not run migrations automatically.

## Logs and lifecycle

Nginx access/error logs, PHP-FPM logs, and Laravel logs go to container stdout/stderr. View them with `docker logs -f learncore-api` locally or the Render service logs after deployment.

Supervisor runs Nginx and PHP-FPM. Nginx and PHP-FPM workers use `www-data`; Supervisor and the Nginx/PHP-FPM master processes start as root so they can bind the service port and spawn workers. Uploaded files are not persisted in the image or container. Configure Supabase Storage before accepting durable student uploads.

There is no local PostgreSQL container. Use the existing development database or a separate disposable test database.
