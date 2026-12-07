# infra — imprint.jerome-arfouche.ca

Production runs on the shared DigitalOcean droplet described in
`~/Code/util/infra/` (OS, nginx globals, backups, restore). This directory is
everything specific to this app. Facts as of 2026-10-23.

## Where it lives

| | |
|---|---|
| Domain | `imprint.jerome-arfouche.ca` (`www.` → apex, port 80 → https) |
| Stack | Laravel 13 on PHP 8.5-FPM (`/run/php/php8.5-fpm.sock`), Vite assets built in CI, PostgreSQL |
| Site root | `/home/forge/imprint/current/` → `releases/<id>/`, 4 releases kept; web root is `current/public` |
| Queue | `database` driver, one worker under supervisor (`worker-1061143`). Sessions and cache are also `database` |
| Scheduler | queue heartbeat every 5 minutes (`routes/console.php`); run by the `forge` crontab (`crontab`) |
| TLS | Let's Encrypt via Forge, renewed Sun 05:32 (`/root/.letsencrypt-renew/3563259`) — moves to certbot in the next step |
| Runs as | `forge` |

## Files here

| File | Purpose | Applied how |
|---|---|---|
| `deploy.conf`, `secrets.list` | Settings for `/usr/local/bin/deploy` (`/etc/deploy/apps/imprint.conf`), including migrate + cache; the keys of the DO secret `imprint` | By hand (root); `./snapshot.sh` flags drift |
| `crontab` | Laravel's scheduler line | `crontab -e` as `forge` (keep the other lines) |
| `nginx.conf` | The vhost (`/etc/nginx/sites-available/imprint.jerome-arfouche.ca`) | By hand; `./snapshot.sh` flags drift |
| `supervisord.conf` | The queue worker (`/etc/supervisor/conf.d/worker-1061143.conf`) | By hand (`supervisorctl reread && update`); `./snapshot.sh` flags drift |
| `postgres.sql` | One-time role/database grants for `imprintdb`/`imprintuser` (run as `postgres`) | By hand |
| `forge-conf/` | Forge-generated includes, read-only reference. `site.conf` holds the PHP location (`fastcgi_pass` + `forge_fastcgi_defaults`), headers, error log and the `.`-file deny rule | Refreshed by `./snapshot.sh` — except `before/ssl_redirect.conf`, hand-edited to `include snippets/http-redirect.conf` (bot rules before the 80 → 443 redirect), so it is a `check` file: Forge may regenerate it, re-apply if `./snapshot.sh` shows DRIFT |
| `env.example` | Names of the variables in the server-side `.env` | — |
| `manifest`, `snapshot.sh` | What to compare with the server, and the script | `./snapshot.sh` |

## Server layout

```
/home/forge/imprint/
  .env                          rendered by the deploy from the DO secret `imprint` (0600)
  storage/                      shared across releases: app, framework, logs
  current -> releases/<id>
  releases/<id>/                app code, production vendor/ and public/build, all from CI
    .env -> ../../.env
    storage -> /home/forge/imprint/storage
    public/storage -> /home/forge/imprint/storage/app/public
    public/fonts   -> /mnt/data-volume/imprintfonts
```

Postgres runs on the same box (`127.0.0.1:5432`). Mail goes out through Mailgun. Vector reads
`storage/logs` through an ACL (`util/infra/services.md`); a new directory needs it again.

Change a secret with `doctl secrets set imprint --region tor1 --value KEY=value` (never `update --replace`), then run
the CI workflow on `master` (Actions → CI → Run workflow). Flux credentials are build-time only: `FLUX_USERNAME` and
`FLUX_LICENSE_KEY` in the GitHub `Testing` environment.

## Deploy

1. Push to `master` → `.github/workflows/ci.yml`: `checks` (tests), `build` (production `composer install`, Vite
   build, upload), then `deploy` (environment `production`): fetch the DO secret, check it against `secrets.list`,
   render `.env`, pipe the release over SSH to the forced command `deploy imprint`.
2. `/usr/local/bin/deploy` (source `util/infra/deploy/`, settings `deploy.conf`): unpacks into `releases/<ts>`, links
   `.env`, `storage` and the fonts, runs `migrate --force` and `optimize`, swaps `current`, restarts the queue worker,
   reloads PHP-FPM, checks `/up` and rolls back if that fails. A rollback does not undo migrations.

`forge` may run `service php8.5-fpm reload` and `supervisorctl restart|start|stop|status|update` without a password
(`util/infra/droplet.md`).

## nginx

`nginx.conf` includes Forge's `forge-conf/3265168/{before,after}/*` at its ends and
`forge-conf/3265168/site.conf` inside the server block; shared pieces come from `~/Code/util/infra/nginx/`
(`snippets/bot-mitigation.conf`, the `imprint_api` zone — commented out). Gzip and long-lived caching for the
Vite `/build/` directory are set in the vhost.

## Leaving Forge — what is left

- **vhost includes** — inline `forge-conf/3265168/site.conf` and the redirects, drop the `# FORGE …` lines.
- **TLS** — Forge-managed `ssl_certificate` paths (`/etc/nginx/ssl/domains/1765309/<cert-id>/`), rewritten on every
  renewal; keep `/.well-known/acme-challenge/` served from `/home/forge/.letsencrypt/`.
