# 0016. The public demo on one AWS instance: Docker Compose, FrankenPHP behind Caddy, caches at start, deployed by hand

- Status: Accepted
- Date: 2026-12-16
- Issues: #149 (part of #147, under #13)

## Context

EletronTech v2 needs a public demo, a place where the portfolio links to the running application
(#147, under the release epic #13). Until now the only way to run it was `docker-compose.yml`, built
for development: `php artisan serve`, the code bind-mounted, pcov and Composer in the image, debug on,
MySQL and Mailpit published on the host.

The demo has little traffic and no data anyone depends on. What matters is that it costs little every
month, is safe to expose, and can be rebuilt from the repository by one person. The application needs
PHP 8.4 with `pdo_mysql`, `intl`, `bcmath`, `pcntl`, `gd` and `zip`, MySQL 8.4 (the database the tests
run on), a queue worker and the scheduler (`routes/console.php`), and a writable `storage/app` for the
uploaded files (ADR 0007).

## Decision

- **One instance.** The demo runs on a single ARM instance on AWS (Lightsail, or EC2 on Graviton), with
  Docker Compose: `docker-compose.prod.yml`. No RDS, no load balancer, no NAT gateway: each costs more
  per month than the instance and the demo needs none of them.
- **The image.** `docker/production/Dockerfile`, multi-stage: Composer dependencies with `--no-dev`
  and `dump-autoload --no-dev --classmap-authoritative` (which publishes Filament's assets), Vite's
  build on `node:22`, and a runtime on `dunglas/frankenphp:1-php8.4` with `pdo_mysql intl bcmath pcntl
  gd zip opcache`, `php.ini-production` and opcache without timestamp checks. No pcov, no Composer, no
  dev package. It runs as the unprivileged user `eletrontech` (uid 10001); the code belongs to root and
  only `storage/` and `bootstrap/cache/` are writable. FrankenPHP serves plain HTTP on :8080.
- **Caches at start.** `docker/production/entrypoint.sh` runs `php artisan optimize` (configuration,
  events, routes, views) when a container starts, not when the image is built, because the cached
  configuration is read from the container's environment. Only the `app` service sets
  `RUN_MIGRATIONS=true` and runs `migrate --force`; `queue` (`queue:work`) and `scheduler`
  (`schedule:work`) run the same image and wait for `app` to be healthy (`/up`).
- **TLS at the edge.** Caddy (`docker/production/Caddyfile`) is the only service that publishes ports
  (80, 443 and 443/udp for HTTP/3); it obtains the certificate of `APP_DOMAIN` by itself and proxies to
  `app:8080`. MySQL publishes no port. `bootstrap/app.php` trusts every proxy, because Caddy is the only
  thing that reaches the application's port, but only for `X-Forwarded-For`, `-Proto` and `-Host`: those
  are the headers Caddy replaces. It passes `X-Forwarded-Port` and `-Prefix` through from the client, so
  trusting them would let a client change the URLs the application builds, password-reset links among them.
- **Configuration.** The services read `.env` on the instance, filled from `.env.production.example`;
  `docker-compose.prod.yml` fixes `APP_ENV=production`, `APP_DEBUG=false`, `DB_HOST=mysql` and
  `LOG_CHANNEL=stderr` over it. The uploaded files live in the `app-storage` volume, the database in
  `mysql-data`, Caddy's certificates in `caddy-data`.
- **Deploy by hand.** On the instance: `git pull`, then `docker compose -f docker-compose.prod.yml up -d
  --build --wait`. CI builds and checks the image on every pull request (`production-image`, on an ARM
  runner like the instance) but pushes it nowhere.

## Alternatives considered

- **ECS on Fargate with RDS and a load balancer.** The managed way, but the load balancer, RDS and a NAT
  gateway together cost several times the instance every month, for a demo with no traffic to balance.
- **PHP-FPM with Nginx in the image.** Two processes to supervise in one container, or two containers
  sharing the code; FrankenPHP is one binary serving PHP over HTTP, and Caddy at the edge handles TLS.
- **FrankenPHP terminating TLS itself, without a separate Caddy.** The application container would need
  ports 80 and 443 and the certificate store; keeping the edge apart lets the app run unprivileged on
  :8080 and be restarted without touching the certificates.
- **Caches built into the image.** `config:cache` at build time would freeze an empty configuration or
  bake secrets into the image.
- **A registry and an automatic deploy.** A registry, credentials in CI and a deploy job are worth it
  when the deploys are frequent; for a demo, building on the instance is enough.

## Consequences

- The demo is one instance to pay for and to look after: no high availability, and a failed instance
  is rebuilt from the repository, `.env` and the volumes' backups.
- Every pull request proves the image builds and ships no dev tool; the `production-image` job must
  become a required check of `master`.
- A deploy is a person running two commands on the instance; automating it is a later decision.
- `bootstrap/app.php` trusts every proxy in every environment; a deployment that exposes the
  application's port without Caddy in front must restrict `trustProxies` first.
- The development environment (`docker/php/Dockerfile`, `docker-compose.yml`) stays as it is.
