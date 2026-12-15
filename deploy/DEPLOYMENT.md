# Deploy to a DigitalOcean droplet

The GitHub Actions workflow deploys pushes to `main`. You can also run **Deploy to DigitalOcean** from the Actions tab, selecting `main`. It connects with an SSH username and password; no DigitalOcean API token or droplet Git credentials are needed.

## Prepare the droplet once

- Install PHP 8.3 or newer with the extensions required by `composer.lock`, Composer 2, rsync, and a web server with PHP-FPM. Configure the web server document root as `/var/www/yite-lite-ad-server/public`.
- Create a deployment user with SSH password authentication enabled. Give that user write access to the application directory. Give the PHP-FPM user write access to `storage` and `bootstrap/cache` using a shared group or ACLs.
- Create `/var/www/yite-lite-ad-server` and place your production `.env` there before the first run. Use `.env.example` as a template, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, database credentials, and a permanent `APP_KEY`. Generate the key once with `php artisan key:generate` after the application is available, or generate one locally with `php artisan key:generate --show`. Never regenerate it on each deploy.
- If using SQLite, create `database/database.sqlite` before the first migration and make its directory writable by PHP-FPM. Set `DB_DATABASE` to its absolute path. Back up the database before deployments.
- Allow SSH access from the Actions runner. Configure the Laravel scheduler to run `php artisan schedule:run` every minute, and manage queue workers with Supervisor or systemd if used.
- If PHP OPcache timestamp validation is disabled, arrange a PHP-FPM reload as part of deployment before using this workflow. The script does not run sudo or reload services.

## Configure GitHub

Create a GitHub environment named `production` under **Settings → Environments**. Add these environment secrets:

| Secret | Value |
| --- | --- |
| `DO_HOST` | Droplet IPv4 address or DNS hostname |
| `DO_USERNAME` | SSH deployment username |
| `DO_PASSWORD` | SSH password |
| `DO_KNOWN_HOSTS` | Verified SSH known-hosts entry for this host and port |

Obtain the public host key through the trusted DigitalOcean console (`cat /etc/ssh/ssh_host_ed25519_key.pub`). For port 22, format the entry as `HOST ssh-ed25519 PUBLIC_KEY`; for another port use `[HOST]:PORT ssh-ed25519 PUBLIC_KEY`. Replace `HOST` with exactly `DO_HOST`. Store the complete entry in `DO_KNOWN_HOSTS`. SSH verifies it with [strict host key checking](https://man.openbsd.org/ssh_config#StrictHostKeyChecking).

Optional environment variables:

| Variable | Default |
| --- | --- |
| `DO_PORT` | `22` |
| `DO_DEPLOY_PATH` | `/var/www/yite-lite-ad-server` |

The path must be a dedicated absolute application directory using letters, digits, underscores, hyphens, and slashes. Configure environment deployment branch rules to allow only `main`.

## Deployment behavior

The workflow synchronizes code and deletes obsolete files within the application directory. It preserves `.env` files, `storage`, `vendor`, generated bootstrap caches, the public storage link, and `database/*.sqlite*`. These [rsync exclusions also protect files from deletion](https://www.samba.org/ftp/rsync/rsync.1.html). Keep any other persistent files outside this directory or add explicit exclusions before deploying.

The script installs production dependencies, clears caches, runs migrations, links public storage, rebuilds Laravel caches, and asks queue workers to restart. It deploys in place: requests may briefly encounter mixed code or caches during deployment, and a failed run does not automatically restore earlier code or reverse migrations. Use backward-compatible migrations and keep database backups. The existing Forge script is unchanged.
